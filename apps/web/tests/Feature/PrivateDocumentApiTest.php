<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\ResearchProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrivateDocumentApiTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) unlink($path);
        }
        parent::tearDown();
    }

    private function project(User $owner): ResearchProject
    {
        $project = ResearchProject::create(['owner_id' => $owner->id, 'title' => 'Private research']);
        $this->member($project, $owner, 'owner');
        return $project;
    }

    private function member(ResearchProject $project, User $user, string $role, bool $accepted = true): void
    {
        $project->members()->create(['user_id' => $user->id, 'role' => $role, 'joined_at' => $accepted ? now() : null]);
    }

    private function url(ResearchProject $project, ?Document $document = null): string
    {
        return '/api/projects/'.$project->uuid.'/documents'.($document ? '/'.$document->uuid : '');
    }

    private function upload(string $name = 'research.pdf', string $contents = self::PDF): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'researchmate-fixture-');
        $this->tempFiles[] = $path;
        file_put_contents($path, $contents);
        if ($contents === self::PDF) {
            $this->assertSame('application/pdf', (new \finfo(FILEINFO_MIME_TYPE))->file($path));
        }

        return new UploadedFile($path, $name, null, UPLOAD_ERR_OK, true);
    }

    private function postPdf(ResearchProject $project, ?UploadedFile $file = null)
    {
        return $this->post($this->url($project), ['file' => $file ?? $this->upload()], ['Accept' => 'application/json']);
    }

    private function seededDocument(ResearchProject $project, User $uploader): Document
    {
        $this->actingAs($uploader);
        $response = $this->postPdf($project)->assertCreated()->assertJsonStructure(['uuid']);
        return $project->documents()->where('uuid', $response->json('uuid'))->firstOrFail();
    }

    private function assertSafeDocument(array $data): void
    {
        foreach (['id', 'project_id', 'uploaded_by', 'storage_path', 'checksum', 'processing_error', 'url', 'download_url', 'metadata', 'versions', 'pages'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
        $this->assertArrayHasKey('uuid', $data);
        $this->assertArrayHasKey('processing_status', $data);
    }

    public function test_owner_uploads_private_pdf_and_can_download_identical_bytes(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);
        $response = $this->postPdf($project)->assertCreated()->assertJsonPath('processing_status', 'uploaded');
        $this->assertSafeDocument($response->json());
        $document = $project->documents()->where('uuid', $response->json('uuid'))->firstOrFail();
        $this->assertSame($owner->id, $document->uploaded_by);
        $this->assertSame('research.pdf', $document->original_filename);
        $this->assertSame('application/pdf', $document->mime_type);
        $this->assertSame(hash('sha256', self::PDF), $document->checksum);
        $this->assertSame(strlen(self::PDF), $document->file_size);
        $this->assertDatabaseHas('document_versions', ['document_id' => $document->id, 'version_number' => 1,
            'storage_path' => $document->storage_path, 'checksum' => $document->checksum, 'extraction_status' => 'uploaded']);
        $this->assertSame(1, $document->versions()->count());
        Storage::disk('private')->assertExists($document->storage_path);
        $this->assertSame(self::PDF, Storage::disk('private')->get($document->storage_path));
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSafeDocument($this->getJson($this->url($project))->assertOk()->assertJsonCount(1, 'data')->json('data.0'));
        $this->assertSafeDocument($this->getJson($this->url($project, $document))->assertOk()->json());
        $download = $this->get($this->url($project, $document).'/download')->assertOk()->assertDownload('research.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent(self::PDF);
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $this->get('/storage/'.$document->storage_path)->assertNotFound();
        $this->patchJson($this->url($project, $document), ['title' => 'Changed'])->assertStatus(405);
        $this->deleteJson($this->url($project, $document))->assertStatus(405);
        Storage::disk('private')->delete($document->storage_path);
        $this->getJson($this->url($project, $document).'/download')->assertNotFound();
    }

    #[DataProvider('roles')]
    public function test_permission_matrix(string $role, bool $read, bool $write): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->project($owner);
        $document = $this->seededDocument($project, $owner);
        if ($role !== 'stranger') $this->member($project, $member, $role === 'pending' ? 'editor' : $role, $role !== 'pending');
        $this->actingAs($member);
        foreach ([$this->url($project), $this->url($project, $document), $this->url($project, $document).'/download'] as $url) {
            $response = $this->getJson($url);
            if ($read) $response->assertOk();
            else $this->assertContains($response->status(), [403, 404]);
        }
        $response = $this->postPdf($project, $this->upload('second.pdf', self::PDF."\n% secondary fixture"));
        if ($write) $response->assertCreated();
        else $this->assertContains($response->status(), [403, 404]);
        $this->assertSame($write ? 2 : 1, $project->documents()->count());
    }

    public static function roles(): array
    {
        return [['editor', true, true], ['viewer', true, false], ['supervisor', true, false],
            ['owner', true, false], ['pending', false, false], ['unknown', false, false], ['stranger', false, false]];
    }

    public function test_guest_unverified_and_revoked_members_cannot_access_private_documents(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $project = $this->project($owner);
        $document = $this->seededDocument($project, $owner);
        $this->member($project, $reader, 'viewer');
        $this->member($project, $unverified, 'editor');
        $this->actingAs($reader)->getJson($this->url($project, $document))->assertOk();
        $project->members()->where('user_id', $reader->id)->delete();
        $this->assertContains($this->getJson($this->url($project, $document))->status(), [403, 404]);
        $this->assertContains($this->getJson($this->url($project, $document).'/download')->status(), [403, 404]);
        $this->assertContains($this->postPdf($project)->status(), [403, 404]);
        $this->actingAs($unverified);
        foreach ([$this->url($project), $this->url($project, $document), $this->url($project, $document).'/download'] as $url) $this->getJson($url)->assertForbidden();
        $this->postPdf($project)->assertForbidden();
        auth()->logout();
        foreach ([$this->url($project), $this->url($project, $document), $this->url($project, $document).'/download'] as $url) $this->getJson($url)->assertUnauthorized();
        $this->postPdf($project)->assertUnauthorized();
    }

    public function test_uuid_binding_is_scoped_and_archived_or_deleted_resources_are_hidden(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $other = $this->project($owner);
        $document = $this->seededDocument($other, $owner);
        $this->getJson($this->url($project, $document))->assertNotFound();
        $this->getJson($this->url($project, $document).'/download')->assertNotFound();
        $this->getJson($this->url($other).'/'.$document->id)->assertNotFound();
        $this->getJson('/api/projects/'.$other->id.'/documents')->assertNotFound();
        $other->update(['status' => 'archived']);
        $this->getJson($this->url($other))->assertNotFound();
        $this->getJson($this->url($other, $document))->assertNotFound();
        $this->getJson($this->url($other, $document).'/download')->assertNotFound();
        $this->postPdf($other)->assertNotFound();
        $other->update(['status' => 'draft']);
        $document->delete();
        $this->getJson($this->url($other, $document))->assertNotFound();
        $this->getJson($this->url($other, $document).'/download')->assertNotFound();
        $this->getJson($this->url($other))->assertOk()->assertJsonCount(0, 'data');
        $this->postPdf($other)->assertConflict();
        $other->delete();
        $this->getJson($this->url($other))->assertNotFound();
        $this->postPdf($other)->assertNotFound();
    }

    public function test_invalid_mime_extension_missing_or_oversized_uploads_are_rejected(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);
        $this->post($this->url($project), [], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');
        foreach ([$this->upload('wrong.pdf', 'Plain text, not PDF'), $this->upload('wrong.txt'),
            $this->upload('oversized.pdf', self::PDF.str_repeat('x', 26 * 1024 * 1024))] as $file) {
            $this->postPdf($project, $file)->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('document_versions', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_duplicate_is_generic_and_scoped_to_project(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $other = $this->project($owner);
        $document = $this->seededDocument($project, $owner);
        $this->postPdf($project, $this->upload('renamed.pdf'))->assertConflict()
            ->assertJsonMissingPath('document')->assertDontSee($document->uuid)->assertDontSee($document->checksum)->assertDontSee($document->storage_path);
        $this->assertSame(1, $project->documents()->count());
        $this->assertSame(1, $document->versions()->count());
        $this->postPdf($other)->assertCreated();
        $this->assertDatabaseCount('documents', 2);
        $this->assertCount(2, Storage::disk('private')->allFiles());
    }

    public function test_failed_version_creation_rolls_back_document_and_cleans_private_file(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        DocumentVersion::creating(fn () => throw new \RuntimeException('Synthetic version failure'));
        try {
            $this->actingAs($owner);
            $this->postPdf($project)->assertStatus(503)->assertDontSee('Synthetic version failure');
            $this->assertDatabaseCount('documents', 0);
            $this->assertDatabaseCount('document_versions', 0);
            $this->assertSame([], Storage::disk('private')->allFiles());
        } finally {
            DocumentVersion::flushEventListeners();
        }
    }

    public function test_failed_private_write_does_not_create_records(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $disk = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        $disk->shouldReceive('exists')->andReturn(false);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('private')->andReturn($disk);
        $this->actingAs($owner);
        $this->postPdf($project)->assertStatus(503)->assertDontSee('documents/');
        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('document_versions', 0);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ResearchProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateResearchAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_cannot_bypass_private_document_retention(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        $uploader = User::factory()->create();
        $project = ResearchProject::create(['owner_id' => $owner->id, 'title' => 'Private research']);
        $project->members()->create(['user_id' => $uploader->id, 'role' => 'editor', 'joined_at' => now()]);
        $contents = "%PDF-1.4\n%%EOF\n";
        $path = 'documents/private-retention-fixture.pdf';
        Storage::disk('private')->put($path, $contents);
        $document = $project->documents()->create([
            'uploaded_by' => $uploader->id, 'title' => 'Private fixture', 'original_filename' => 'fixture.pdf',
            'storage_path' => $path, 'mime_type' => 'application/pdf', 'file_size' => strlen($contents),
            'checksum' => hash('sha256', $contents), 'processing_status' => 'uploaded',
        ]);
        $document->versions()->create(['version_number' => 1, 'storage_path' => $path,
            'checksum' => $document->checksum, 'extraction_status' => 'uploaded']);

        foreach ([$owner, $uploader] as $user) {
            $this->actingAs($user)->deleteJson('/profile', ['password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->assertAuthenticatedAs($user);
            $this->assertModelExists($user);
            $this->assertNotSoftDeleted($project);
            $this->assertNotSoftDeleted($document);
            $this->assertDatabaseHas('document_versions', ['document_id' => $document->id, 'version_number' => 1]);
            Storage::disk('private')->assertExists($path);
            $this->assertSame($contents, Storage::disk('private')->get($path));
        }
        $document->delete();
        $this->actingAs($uploader)->deleteJson('/profile', ['password' => 'password'])->assertUnprocessable();
        $this->assertAuthenticatedAs($uploader);
        Storage::disk('private')->assertExists($path);
    }
}

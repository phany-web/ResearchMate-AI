<?php

namespace Tests\Feature;

use App\Models\ResearchProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResearchProjectApiTest extends TestCase
{
    use RefreshDatabase;

    private function project(User $owner, array $attributes = []): ResearchProject
    {
        $project = ResearchProject::create(array_merge([
            'owner_id' => $owner->id,
            'title' => 'Original project',
        ], $attributes));
        $this->member($project, $owner, 'owner');

        return $project;
    }

    private function member(ResearchProject $project, User $user, string $role, bool $accepted = true): void
    {
        $project->members()->create([
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => $accepted ? now() : null,
        ]);
    }

    private function url(ResearchProject $project): string
    {
        return '/api/projects/'.$project->uuid;
    }

    public function test_guest_and_unverified_users_cannot_access_project_endpoints(): void
    {
        $project = $this->project(User::factory()->create());
        $this->getJson('/api/projects')->assertUnauthorized();
        $this->postJson('/api/projects', ['title' => 'Attempt'])->assertUnauthorized();
        $this->getJson($this->url($project))->assertUnauthorized();
        $this->patchJson($this->url($project), ['title' => 'Attempt'])->assertUnauthorized();
        $this->deleteJson($this->url($project))->assertUnauthorized();

        $unverified = User::factory()->unverified()->create();
        $own = $this->project($unverified);
        $this->actingAs($unverified)->getJson('/api/projects')->assertForbidden();
        $this->postJson('/api/projects', ['title' => 'Attempt'])->assertForbidden();
        $this->getJson($this->url($own))->assertForbidden();
        $this->patchJson($this->url($own), ['title' => 'Attempt'])->assertForbidden();
        $this->deleteJson($this->url($own))->assertForbidden();
    }

    public function test_owner_can_create_private_project_and_owner_membership(): void
    {
        $owner = User::factory()->create();
        $response = $this->actingAs($owner)->postJson('/api/projects', ['title' => 'My thesis']);
        $response->assertCreated()->assertJsonPath('title', 'My thesis')
            ->assertJsonPath('visibility', 'private')->assertJsonPath('cloud_processing_allowed', false)
            ->assertJsonPath('language', 'en')->assertJsonStructure(['uuid']);
        $response->assertJsonMissingPath('id')->assertJsonMissingPath('owner_id')
            ->assertJsonMissingPath('storage_path')->assertJsonMissingPath('documents');
        $project = ResearchProject::where('uuid', $response->json('uuid'))->firstOrFail();
        $this->assertSame($owner->id, $project->owner_id);
        $this->assertDatabaseHas('project_members', ['project_id' => $project->id, 'user_id' => $owner->id, 'role' => 'owner']);
        $this->assertNotNull($project->members()->where('user_id', $owner->id)->firstOrFail()->joined_at);
        $this->assertSame(1, $project->members()->count());
        $this->postJson('/api/projects', ['title' => 'Explicit consent', 'language' => 'km', 'cloud_processing_allowed' => true])
            ->assertCreated()->assertJsonPath('language', 'km')->assertJsonPath('cloud_processing_allowed', true);
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_create_payload_is_rejected(array $payload, string $field): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/projects', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('research_projects', 0);
        $this->assertDatabaseCount('project_members', 0);
    }

    public static function invalidPayloads(): array
    {
        return [
            [[], 'title'],
            [['title' => str_repeat('x', 256)], 'title'],
            [['title' => 'Valid', 'language' => null], 'language'],
            [['title' => 'Valid', 'language' => 'fr'], 'language'],
            [['title' => 'Valid', 'cloud_processing_allowed' => null], 'cloud_processing_allowed'],
            [['title' => 'Valid', 'cloud_processing_allowed' => 'not-a-bool'], 'cloud_processing_allowed'],
            [['title' => 'Valid', 'owner_id' => 99], 'owner_id'],
            [['title' => 'Valid', 'visibility' => 'public'], 'visibility'],
            [['title' => 'Valid', 'status' => 'completed'], 'status'],
        ];
    }

    public function test_list_includes_only_owned_and_accepted_valid_memberships(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $owned = $this->project($user);
        $visible = [$owned->uuid];
        foreach (['owner', 'editor', 'viewer', 'supervisor'] as $role) {
            $project = $this->project($other);
            $this->member($project, $user, $role);
            $visible[] = $project->uuid;
        }
        $this->project($other);
        $pending = $this->project($other);
        $this->member($pending, $user, 'viewer', false);
        $invalid = $this->project($other);
        $this->member($invalid, $user, 'unknown');
        $deleted = $this->project($user);
        $deleted->delete();
        $this->project($user, ['status' => 'archived']);

        $response = $this->actingAs($user)->getJson('/api/projects')->assertOk()->assertJsonStructure(['data']);
        $this->assertEqualsCanonicalizing($visible, array_column($response->json('data'), 'uuid'));
        foreach ($response->json('data') as $row) {
            $this->assertArrayNotHasKey('id', $row);
            $this->assertArrayNotHasKey('owner_id', $row);
            $this->assertArrayNotHasKey('documents', $row);
        }
    }

    #[DataProvider('roles')]
    public function test_membership_permissions(string $role, bool $canRead, bool $canEdit): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $project = $this->project($owner);
        if ($role !== 'stranger') {
            $this->member($project, $user, $role === 'pending' ? 'viewer' : $role, $role !== 'pending');
        }
        $this->actingAs($user);
        $show = $this->getJson($this->url($project));
        if ($canRead) {
            $show->assertOk()->assertJsonPath('uuid', $project->uuid)->assertJsonMissingPath('id')
                ->assertJsonMissingPath('owner_id')->assertJsonMissingPath('documents');
        } else {
            $this->assertContains($show->status(), [403, 404]);
        }
        $update = $this->patchJson($this->url($project), ['title' => 'Edited']);
        if ($canEdit) {
            $update->assertOk()->assertJsonPath('title', 'Edited');
        } else {
            $this->assertContains($update->status(), [403, 404]);
        }
        $this->assertSame($canEdit ? 'Edited' : 'Original project', $project->fresh()->title);
        $consent = $this->patchJson($this->url($project), ['cloud_processing_allowed' => true]);
        $this->assertContains($consent->status(), [403, 404]);
        $this->assertFalse($project->fresh()->cloud_processing_allowed);
        $delete = $this->deleteJson($this->url($project));
        $this->assertContains($delete->status(), [403, 404]);
        $this->assertNotSoftDeleted($project);
    }

    public static function roles(): array
    {
        return [
            ['editor', true, true],
            ['viewer', true, false],
            ['supervisor', true, false],
            ['owner', true, false],
            ['stranger', false, false],
            ['pending', false, false],
            ['unknown', false, false],
        ];
    }

    public function test_owner_can_update_consent_and_delete_project(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner)->patchJson($this->url($project), ['title' => 'Revised', 'cloud_processing_allowed' => true])
            ->assertOk()->assertJsonPath('title', 'Revised')->assertJsonPath('cloud_processing_allowed', true);
        $this->patchJson($this->url($project), ['language' => null])->assertUnprocessable()->assertJsonValidationErrors('language');
        $this->patchJson($this->url($project), ['cloud_processing_allowed' => null])->assertUnprocessable()->assertJsonValidationErrors('cloud_processing_allowed');
        $this->patchJson($this->url($project), ['owner_id' => $other->id])->assertUnprocessable()->assertJsonValidationErrors('owner_id');
        $this->assertSame($owner->id, $project->fresh()->owner_id);
        $this->patchJson($this->url($project), ['cloud_processing_allowed' => false])
            ->assertOk()->assertJsonPath('cloud_processing_allowed', false);
        $this->deleteJson($this->url($project))->assertSuccessful();
        $this->assertSoftDeleted($project);
        $this->getJson($this->url($project))->assertNotFound();
        $this->patchJson($this->url($project), ['title' => 'Attempt'])->assertNotFound();
        $this->deleteJson($this->url($project))->assertNotFound();
    }

    public function test_revoked_and_archived_projects_are_inaccessible_and_numeric_ids_do_not_resolve(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $project = $this->project($owner);
        $this->member($project, $viewer, 'viewer');
        $this->actingAs($viewer)->getJson($this->url($project))->assertOk();
        $project->members()->where('user_id', $viewer->id)->delete();
        $this->assertContains($this->getJson($this->url($project))->status(), [403, 404]);
        $this->getJson('/api/projects')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($owner)->getJson('/api/projects/'.$project->id)->assertNotFound();
        $project->update(['status' => 'archived']);
        $this->getJson($this->url($project))->assertNotFound();
        $this->patchJson($this->url($project), ['title' => 'Attempt'])->assertNotFound();
        $this->deleteJson($this->url($project))->assertNotFound();
    }

    public function test_existing_private_document_is_not_disclosed_or_erased(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $document = $project->documents()->create([
            'uploaded_by' => $owner->id, 'title' => 'Private document',
            'original_filename' => 'private.pdf', 'storage_path' => 'private/fixture.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 10, 'checksum' => str_repeat('a', 64),
        ]);
        $this->actingAs($owner)->getJson($this->url($project))->assertOk()
            ->assertJsonMissingPath('documents')->assertDontSee('private/fixture.pdf');
        $this->deleteJson($this->url($project))->assertConflict();
        $this->assertNotSoftDeleted($project);
        $this->assertNotSoftDeleted($document);
        $this->getJson($this->url($project).'/documents')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.storage_path');
    }

    public function test_project_and_owner_membership_are_created_atomically(): void
    {
        $owner = User::factory()->create();
        \App\Models\ProjectMember::creating(fn () => throw new \RuntimeException('Synthetic membership failure'));
        try {
            $this->actingAs($owner)->postJson('/api/projects', ['title' => 'Rolled back'])->assertServerError();
            $this->assertDatabaseCount('research_projects', 0);
            $this->assertDatabaseCount('project_members', 0);
        } finally {
            \App\Models\ProjectMember::flushEventListeners();
        }
    }
}

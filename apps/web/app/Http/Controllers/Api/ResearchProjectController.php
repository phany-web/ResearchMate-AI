<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResearchProject;
use App\Models\Conversation;
use App\Policies\ResearchProjectPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ResearchProjectController extends Controller
{
    private const RESPONSE_FIELDS = [
        'uuid', 'title', 'description', 'topic', 'objectives', 'research_questions',
        'methodology', 'language', 'status', 'visibility', 'cloud_processing_allowed',
        'created_at', 'updated_at',
    ];

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ResearchProject::class);
        $userId = $request->user()->id;

        $projects = ResearchProject::query()
            ->where('status', '!=', 'archived')
            ->where(function (Builder $query) use ($userId): void {
                $query->where('owner_id', $userId)
                    ->orWhereHas('members', function (Builder $members) use ($userId): void {
                        $members->where('user_id', $userId)
                            ->whereNotNull('joined_at')
                            ->whereIn('role', ResearchProjectPolicy::READ_ROLES);
                    });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (ResearchProject $project): array => $this->serializeProject($project));

        return response()->json($projects)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', ResearchProject::class);
        $validated = $request->validate($this->rules(true));

        $project = DB::transaction(function () use ($request, $validated): ResearchProject {
            $project = $request->user()->ownedProjects()->create(array_merge([
                'language' => 'en',
                'status' => 'draft',
                'visibility' => 'private',
                'cloud_processing_allowed' => false,
            ], $validated));
            $project->members()->create([
                'user_id' => $request->user()->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            return $project->refresh();
        });

        return response()->json($this->serializeProject($project), 201)->header('Cache-Control', 'private, no-store');
    }

    public function show(ResearchProject $project): JsonResponse
    {
        abort_if($project->status === 'archived', 404);
        Gate::authorize('view', $project);

        return response()->json($this->serializeProject($project))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, ResearchProject $project): JsonResponse
    {
        abort_if($project->status === 'archived', 404);
        Gate::authorize('update', $project);
        if (array_key_exists('cloud_processing_allowed', $request->all())) {
            Gate::authorize('updateCloudConsent', $project);
        }

        $project->update($request->validate($this->rules(false)));

        return response()->json($this->serializeProject($project->refresh()))->header('Cache-Control', 'private, no-store');
    }

    public function destroy(ResearchProject $project): JsonResponse
    {
        DB::transaction(function () use ($project): void {
            $locked = ResearchProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'archived', 404);
            Gate::authorize('delete', $locked);

            // Coordinate with upload and preserve dependent research data.
            abort_if($locked->documents()->withTrashed()->exists()
                || Conversation::where('project_id', $locked->id)->exists(), 409,
                'Projects containing research data cannot be deleted yet.');
            $locked->delete();
        });

        return response()->json(['deleted' => true]);
    }

    private function rules(bool $creating): array
    {
        return [
            'title' => $creating ? ['required', 'string', 'max:255'] : ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'topic' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'objectives' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'research_questions' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'methodology' => ['sometimes', 'nullable', 'string', 'max:255'],
            'language' => ['sometimes', 'required', 'in:en,km'],
            'cloud_processing_allowed' => ['sometimes', 'required', 'boolean'],
            'owner_id' => ['missing'],
            'visibility' => ['missing'],
            'status' => ['missing'],
            'uuid' => ['missing'],
            'id' => ['missing'],
            'deleted_at' => ['missing'],
        ];
    }

    private function serializeProject(ResearchProject $project): array
    {
        return array_intersect_key($project->attributesToArray(), array_flip(self::RESPONSE_FIELDS));
    }
}

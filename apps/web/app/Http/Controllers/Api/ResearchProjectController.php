<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResearchProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ResearchProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $projects = ResearchProject::query()
            ->where('owner_id', request()->user()->id)
            ->orWhereHas('members', fn ($query) => $query->where('user_id', request()->user()->id))
            ->latest()
            ->paginate(20);
        return response()->json($projects);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'topic' => ['nullable', 'string', 'max:2000'],
            'research_questions' => ['nullable', 'string', 'max:5000'],
            'methodology' => ['nullable', 'string', 'max:255'],
            'language' => ['nullable', 'in:en,km'],
            'cloud_processing_allowed' => ['nullable', 'boolean'],
        ]);
        $project = $request->user()->ownedProjects()->create($validated);
        $project->members()->create(['user_id' => $request->user()->id, 'role' => 'owner', 'joined_at' => now()]);
        return response()->json($project, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ResearchProject $project)
    {
        Gate::authorize('view', $project);
        return response()->json($project->load(['documents:id,project_id,title,processing_status,page_count,uuid,created_at']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ResearchProject $project)
    {
        Gate::authorize('update', $project);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'topic' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'in:draft,planning,in_progress,under_review,revision_required,completed,archived'],
            'language' => ['sometimes', 'in:en,km'],
            'cloud_processing_allowed' => ['sometimes', 'boolean'],
        ]);
        $project->update($validated);
        return response()->json($project);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ResearchProject $project)
    {
        Gate::authorize('delete', $project);
        $project->delete();
        return response()->json(['deleted' => true]);
    }
}

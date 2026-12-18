<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\ResearchProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ResearchProject $project)
    {
        Gate::authorize('view', $project);
        return response()->json($project->documents()->latest()->paginate(20));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ResearchProject $project)
    {
        Gate::authorize('update', $project);
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,docx,txt,png,jpg,jpeg', 'max:' . (int) env('DOCUMENT_MAX_SIZE_MB', 25) * 1024],
        ]);
        $file = $request->file('file');
        $contents = $file->get();
        $checksum = hash('sha256', $contents);
        $existing = $project->documents()->withTrashed()->where('checksum', $checksum)->first();
        if ($existing) {
            return response()->json(['message' => 'This file is already in the project.', 'document' => $existing], 409);
        }
        $uuid = (string) Str::uuid();
        $path = $file->storeAs("documents/{$project->uuid}/{$uuid}", $file->hashName(), 'private');
        $document = $project->documents()->create([
            'uuid' => $uuid,
            'uploaded_by' => $request->user()->id,
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'checksum' => $checksum,
            'processing_status' => 'queued',
        ]);
        $document->versions()->create([
            'version_number' => 1,
            'storage_path' => $path,
            'checksum' => $checksum,
            'extraction_status' => 'queued',
        ]);
        return response()->json($document, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Document $document)
    {
        Gate::authorize('view', $document);
        return response()->json($document->load(['versions.pages']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Document $document)
    {
        Gate::authorize('delete', $document);
        Storage::disk('private')->deleteDirectory(dirname($document->storage_path));
        $document->versions()->delete();
        $document->delete();
        return response()->json(['deleted' => true]);
    }
}

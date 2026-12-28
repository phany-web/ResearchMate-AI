<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\ResearchProject;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    private const RESPONSE_FIELDS = [
        'uuid', 'title', 'original_filename', 'mime_type', 'file_size',
        'page_count', 'processing_status', 'created_at',
    ];

    public function index(ResearchProject $project): JsonResponse
    {
        abort_if($project->status === 'archived', 404);
        Gate::authorize('viewAny', [Document::class, $project]);

        $documents = $project->documents()->latest()->orderByDesc('id')->paginate(20)
            ->through(fn (Document $document): array => $this->serializeDocument($document));

        return $this->json($documents);
    }

    public function store(Request $request, ResearchProject $project): JsonResponse
    {
        abort_if($project->status === 'archived', 404);
        Gate::authorize('create', [Document::class, $project]);
        $maximum = min(25, max(1, (int) config('researchmate.document_max_size_mb', 25))) * 1024;
        $request->validate(['file' => ['required', 'file', 'mimetypes:application/pdf', 'extensions:pdf', 'max:'.$maximum]]);
        $file = $request->file('file');
        $name = $this->safeName($file->getClientOriginalName());
        if ($name === null) {
            throw ValidationException::withMessages(['file' => 'Use a valid PDF filename of at most 255 bytes.']);
        }
        $source = $file->getRealPath();
        if ($source === false) {
            return $this->unavailable();
        }
        if (@file_get_contents($source, false, null, 0, 5) !== '%PDF-') {
            throw ValidationException::withMessages(['file' => 'The file must have a PDF signature.']);
        }
        $checksum = @hash_file('sha256', $source);
        $size = $file->getSize();
        if ($checksum === false || ! is_int($size)) {
            return $this->unavailable();
        }

        $uuid = (string) Str::uuid();
        $path = $this->privatePath($project->uuid, $uuid);
        if ($path === null) {
            return $this->unavailable();
        }
        $attempted = false;
        try {
            return DB::transaction(function () use ($request, $project, $file, $name, $checksum, $size, $uuid, $path, &$attempted): JsonResponse {
                $lockedProject = ResearchProject::query()->whereKey($project->getKey())->lockForUpdate()->first();
                if ($lockedProject === null || $lockedProject->status === 'archived') {
                    return $this->json(['message' => 'Project not found.'], 404);
                }
                if (Gate::denies('create', [Document::class, $lockedProject])) {
                    return $this->json(['message' => 'Forbidden.'], 403);
                }
                if ($lockedProject->documents()->withTrashed()->where('checksum', $checksum)->exists()) {
                    return $this->duplicate();
                }
                $disk = Storage::disk('private');
                if ($disk->exists($path)) {
                    return $this->unavailable();
                }
                $attempted = true;
                if ($disk->putFileAs(dirname($path), $file, basename($path)) !== $path || ! $disk->exists($path)) {
                    throw new \RuntimeException('Private storage write failed.');
                }

                $document = $lockedProject->documents()->create([
                    'uuid' => $uuid,
                    'uploaded_by' => $request->user()->id,
                    'title' => pathinfo($name, PATHINFO_FILENAME),
                    'original_filename' => $name,
                    'storage_path' => $path,
                    'mime_type' => 'application/pdf',
                    'file_size' => $size,
                    'checksum' => $checksum,
                    'processing_status' => 'uploaded',
                ]);
                $document->versions()->create([
                    'version_number' => 1,
                    'storage_path' => $path,
                    'checksum' => $checksum,
                    'extraction_status' => 'uploaded',
                ]);

                return $this->json($this->serializeDocument($document->refresh()), 201);
            });
        } catch (UniqueConstraintViolationException) {
            $this->compensate($uuid, $path, $attempted);
            return $this->duplicate();
        } catch (Throwable) {
            $this->compensate($uuid, $path, $attempted);
            return $this->unavailable();
        }
    }

    public function show(ResearchProject $project, Document $document): JsonResponse
    {
        abort_unless($document->project_id === $project->id && $project->status !== 'archived', 404);
        Gate::authorize('view', $document);
        return $this->json($this->serializeDocument($document));
    }

    public function download(ResearchProject $project, Document $document): StreamedResponse
    {
        abort_unless($document->project_id === $project->id && $project->status !== 'archived', 404);
        Gate::authorize('view', $document);
        $path = $this->privatePath($project->uuid, $document->uuid);
        abort_unless($path !== null && $document->storage_path === $path && $document->mime_type === 'application/pdf', 404);
        $version = $document->versions()->where('version_number', 1)->first();
        abort_unless($version !== null && $version->storage_path === $path, 404);
        $name = $this->safeName($document->original_filename) ?? 'document.pdf';
        try {
            $stream = Storage::disk('private')->readStream($path);
        } catch (Throwable) {
            abort(404);
        }
        abort_unless(is_resource($stream), 404);

        return response()->streamDownload(function () use ($stream): void {
            try { fpassthru($stream); } finally { fclose($stream); }
        }, $name, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeName(string $original): ?string
    {
        $name = trim(basename(str_replace('\\', '/', $original)));
        if (! mb_check_encoding($name, 'UTF-8') || strlen($name) > 255 || preg_match('/[[:cntrl:]<>:"|?*]/u', $name) !== 0
            || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf' || trim(pathinfo($name, PATHINFO_FILENAME), '. ') === '') {
            return null;
        }

        return $name;
    }

    private function privatePath(string $projectUuid, string $documentUuid): ?string
    {
        if (! Str::isUuid($projectUuid) || ! Str::isUuid($documentUuid)) {
            return null;
        }

        return "documents/{$projectUuid}/{$documentUuid}/document.pdf";
    }

    private function compensate(string $uuid, string $path, bool $attempted): void
    {
        if (! $attempted) return;
        try {
            // If commit outcome is uncertain, check that no record references this path.
            if (Document::withTrashed()->where('uuid', $uuid)->orWhere('storage_path', $path)->exists()) {
                return;
            }
            $disk = Storage::disk('private');
            if ($disk->exists($path) && ! $disk->delete($path)) {
                Log::warning('Private upload cleanup could not be confirmed.');
            }
        } catch (Throwable) {
            Log::warning('Private upload cleanup deferred for reconciliation.');
        }
    }

    private function duplicate(): JsonResponse
    {
        return $this->json(['message' => 'This file is already in the project.'], 409);
    }

    private function unavailable(): JsonResponse
    {
        return $this->json(['message' => 'Document upload is temporarily unavailable.'], 503);
    }

    private function serializeDocument(Document $document): array
    {
        return array_intersect_key($document->attributesToArray(), array_flip(self::RESPONSE_FIELDS));
    }

    private function json(mixed $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status)->header('Cache-Control', 'private, no-store');
    }
}

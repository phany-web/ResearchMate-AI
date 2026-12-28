<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\ResearchProjectController;
use App\Http\Controllers\Api\DocumentController;
use App\Models\ResearchProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/projects/{project:uuid}/documents', function (Request $request, ResearchProject $project) {
    Gate::authorize('view', $project);

    return Inertia::render('Documents/Index', [
        'project' => ['uuid' => $project->uuid, 'title' => $project->title],
        'canUpload' => Gate::allows('update', $project),
    ])->toResponse($request)->header('Cache-Control', 'private, no-store');
})->whereUuid('project')->middleware(['auth', 'verified'])->name('projects.documents');

// Session-authenticated JSON endpoints retain the web group's CSRF protection.
Route::middleware(['auth', 'verified'])->prefix('api')->name('api.')->group(function () {
    Route::get('/projects', [ResearchProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ResearchProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project:uuid}', [ResearchProjectController::class, 'show'])->whereUuid('project')->name('projects.show');
    Route::patch('/projects/{project:uuid}', [ResearchProjectController::class, 'update'])->whereUuid('project')->name('projects.update');
    Route::delete('/projects/{project:uuid}', [ResearchProjectController::class, 'destroy'])->whereUuid('project')->name('projects.destroy');

    Route::get('/projects/{project:uuid}/documents', [DocumentController::class, 'index'])->whereUuid('project')->name('projects.documents.index');
    Route::post('/projects/{project:uuid}/documents', [DocumentController::class, 'store'])->whereUuid('project')->name('projects.documents.store');
    Route::get('/projects/{project:uuid}/documents/{document:uuid}', [DocumentController::class, 'show'])->whereUuid('project')->whereUuid('document')->scopeBindings()->name('projects.documents.show');
    Route::get('/projects/{project:uuid}/documents/{document:uuid}/download', [DocumentController::class, 'download'])->whereUuid('project')->whereUuid('document')->scopeBindings()->name('projects.documents.download');
});

require __DIR__.'/auth.php';

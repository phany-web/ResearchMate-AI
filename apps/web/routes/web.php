<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Api\ResearchProjectController;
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

// Session-authenticated JSON endpoints retain the web group's CSRF protection.
Route::middleware(['auth', 'verified'])->prefix('api')->name('api.')->group(function () {
    Route::get('/projects', [ResearchProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ResearchProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project:uuid}', [ResearchProjectController::class, 'show'])->whereUuid('project')->name('projects.show');
    Route::patch('/projects/{project:uuid}', [ResearchProjectController::class, 'update'])->whereUuid('project')->name('projects.update');
    Route::delete('/projects/{project:uuid}', [ResearchProjectController::class, 'destroy'])->whereUuid('project')->name('projects.destroy');
});

require __DIR__.'/auth.php';

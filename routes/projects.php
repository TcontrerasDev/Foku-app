<?php

use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('projects/trash', [ProjectController::class, 'trash'])->name('projects.trash');

    Route::resource('projects', ProjectController::class)->except(['show']);

    Route::patch('projects/{project}/restore', [ProjectController::class, 'restore'])
        ->withTrashed()
        ->name('projects.restore');

    Route::delete('projects/{project}/force', [ProjectController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('projects.force-destroy');
});

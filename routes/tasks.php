<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('tasks/trash', [TaskController::class, 'trash'])->name('tasks.trash');
    Route::get('tasks/kanban', [TaskController::class, 'kanban'])->name('tasks.kanban');
    Route::get('tasks/eisenhower', [TaskController::class, 'eisenhower'])->name('tasks.eisenhower');

    Route::resource('tasks', TaskController::class)->except(['show']);

    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');

    Route::patch('tasks/{task}/restore', [TaskController::class, 'restore'])
        ->withTrashed()
        ->name('tasks.restore');

    Route::delete('tasks/{task}/force', [TaskController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('tasks.force-destroy');
});

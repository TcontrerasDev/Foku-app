<?php

use App\Http\Controllers\TaskFlashController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('task-flashes/trash', [TaskFlashController::class, 'trash'])->name('task-flashes.trash');

    Route::resource('task-flashes', TaskFlashController::class)
        ->parameters(['task-flashes' => 'taskFlash'])
        ->except(['show']);

    Route::patch('task-flashes/{taskFlash}/status', [TaskFlashController::class, 'updateStatus'])
        ->name('task-flashes.status');

    Route::post('task-flashes/{taskFlash}/convert', [TaskFlashController::class, 'convert'])
        ->name('task-flashes.convert');

    Route::patch('task-flashes/{taskFlash}/restore', [TaskFlashController::class, 'restore'])
        ->withTrashed()
        ->name('task-flashes.restore');

    Route::delete('task-flashes/{taskFlash}/force', [TaskFlashController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('task-flashes.force-destroy');
});

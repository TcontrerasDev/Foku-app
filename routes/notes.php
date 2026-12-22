<?php

use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notes/trash', [NoteController::class, 'trash'])->name('notes.trash');

    Route::resource('notes', NoteController::class)->except(['show']);

    Route::patch('notes/{note}/restore', [NoteController::class, 'restore'])
        ->withTrashed()
        ->name('notes.restore');

    Route::delete('notes/{note}/force', [NoteController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('notes.force-destroy');
});

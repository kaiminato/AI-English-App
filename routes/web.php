<?php

use App\Http\Controllers\ThreadController;
use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

require __DIR__ . '/auth.php';

// Redirect root path to login page
Route::get('/', function () {
    // Always redirect to login regardless of authentication status
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    // Display dashboard with threads and activity calendar
    Route::get('/top', [ThreadController::class, 'index'])->name('top');
    // Show conversation thread with messages
    Route::get('/thread/{threadId}', [ThreadController::class, 'show'])->name('thread.show');
    // Create new conversation thread
    Route::get('/thread', [ThreadController::class, 'store'])->name('thread.store');
    // Store new message (audio transcription and AI response)
    Route::post('/thread/{threadId}/message', [MessageController::class, 'store'])
        ->name('message.store')->where('threadId', '[0-9]+');
    // Translate English message to Japanese
    Route::post('/thread/{threadId}/message/{messageId}/translate', [MessageController::class, 'translate'])
        ->name('message.translate')->where('threadId', '[0-9]+')->where('messageId', '[0-9]+');
    // Get all messages for a thread
    Route::get('/thread/{threadId}/messages', [MessageController::class, 'list'])
        ->name('message.list')->where('threadId', '[0-9]+');
    // Update thread title
    Route::put('/thread/{thread}', [ThreadController::class, 'update'])->name('thread.update');
    // Delete thread
    Route::delete('/thread/{thread}', [ThreadController::class, 'destroy'])->name('thread.destroy');
});

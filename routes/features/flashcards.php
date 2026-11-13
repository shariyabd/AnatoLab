<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\FlashcardController;
use App\Http\Controllers\Web\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Flashcards / spaced repetition — handover 18, contract C4
|-------------------------------------------------------------------------------
|
| Authenticated and personal throughout: no route takes a user parameter, and
| a card id that is not the student's own is a 404 (FlashcardController).
|
| Everything shares the per-user `throttle:api` limiter (120/min). A numeric
| `throttle:N,1` is deliberately not used: Laravel keys those by user alone, so
| they would share one counter with every other numeric throttle in the app.
| XP farming is bounded by the scheduler rather than the limiter — a card can
| only be graded when it is due (FlashcardService::review), and "again" puts it
| ten minutes away.
*/

Route::prefix('api/v1/flashcards')
    ->name('api.v1.flashcards.')
    ->middleware(['auth', 'throttle:api'])
    ->group(function (): void {
        Route::get('/due', [FlashcardController::class, 'due'])->name('due');

        Route::get('/stats', [FlashcardController::class, 'stats'])->name('stats');

        Route::post('/', [FlashcardController::class, 'store'])
            ->name('store');

        Route::post('/from-weak-areas', [FlashcardController::class, 'fromWeakAreas'])
            ->name('from-weak-areas');

        Route::post('/{card}/review', [FlashcardController::class, 'review'])
            ->whereNumber('card')
            ->name('review');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/review', ReviewController::class)->name('review.index');
});

<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\TourController as TourApiController;
use App\Http\Controllers\Web\TourController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Guided anatomy tours — Handover 31
|-------------------------------------------------------------------------------
|
| `{slug}` is the tour's own slug. Authenticated throughout: progress is per
| student, and the closing check is a practice session in their history.
| These files already sit inside the web group, so session auth and CSRF
| apply.
|
*/

Route::prefix('api/v1/tours')
    ->name('api.v1.tours.')
    ->middleware(['auth', 'throttle:api'])
    ->group(function (): void {
        Route::get('/', [TourApiController::class, 'index'])->name('index');

        Route::get('/{slug}', [TourApiController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('show');

        Route::put('/{slug}/progress', [TourApiController::class, 'progress'])
            ->where('slug', '[a-z0-9-]+')
            ->name('progress');

        Route::post('/{slug}/assessment', [TourApiController::class, 'assessment'])
            ->where('slug', '[a-z0-9-]+')
            ->name('assessment');

        Route::post('/{slug}/complete', [TourApiController::class, 'complete'])
            ->where('slug', '[a-z0-9-]+')
            ->name('complete');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/tours', [TourController::class, 'index'])->name('tours.index');

    Route::get('/tours/{slug}', [TourController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('tours.show');
});

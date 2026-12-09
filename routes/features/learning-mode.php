<?php

declare(strict_types=1);

use App\Http\Controllers\Web\LearningModeController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Learning modes — Handover 24
|-------------------------------------------------------------------------------
|
| A signed-in learner chooses Explorer / Student / Advanced and a narrator.
| Presentation and tutor tone only; never correctness or grading.
|
*/

Route::middleware('auth')->group(function (): void {
    Route::get('/settings/learning', [LearningModeController::class, 'edit'])->name('settings.learning');
    Route::put('/settings/learning', [LearningModeController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('settings.learning.update');
});

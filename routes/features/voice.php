<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\VoiceController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Voice tutor — Handover 23
|-------------------------------------------------------------------------------
|
| Browser Web Speech is the default (VOICE_PROVIDER=browser): then the two
| speech endpoints answer 409 `{data:{useBrowser:true}}` and nothing is
| uploaded. The `voice` limiter (20/min/user) is registered in
| VoiceServiceProvider. These files already sit inside the web group, so
| session auth and CSRF apply.
|
*/

Route::prefix('api/v1/voice')
    ->name('api.v1.voice.')
    ->middleware('auth')
    ->group(function (): void {
        Route::post('/transcribe', [VoiceController::class, 'transcribe'])
            ->middleware('throttle:voice')
            ->name('transcribe');

        Route::post('/speak', [VoiceController::class, 'speak'])
            ->middleware('throttle:voice')
            ->name('speak');

        Route::get('/preferences', [VoiceController::class, 'showPreferences'])
            ->middleware('throttle:api')
            ->name('preferences.show');

        Route::put('/preferences', [VoiceController::class, 'updatePreferences'])
            ->middleware('throttle:api')
            ->name('preferences.update');

        // Records `voice_turn` after a spoken question (server-recorded event).
        Route::post('/turns', [VoiceController::class, 'recordTurn'])
            ->middleware('throttle:api')
            ->name('turns.store');
    });

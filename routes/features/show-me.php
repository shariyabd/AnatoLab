<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ShowMeController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| "Show me" demonstrations — Handover 30
|-------------------------------------------------------------------------------
|
| Deterministic demonstrations built server-side from published pathways. The
| `show-me` limiter (30/min/user) is registered in DemoServiceProvider. These
| files already sit inside the web group, so session auth and CSRF apply.
|
*/

Route::prefix('api/v1/show-me')
    ->name('api.v1.show-me')
    ->middleware(['auth', 'throttle:show-me'])
    ->group(function (): void {
        Route::post('/', [ShowMeController::class, 'show']);

        Route::post('/match', [ShowMeController::class, 'match'])->name('.match');

        Route::get('/options', [ShowMeController::class, 'options'])->name('.options');

        Route::post('/complete', [ShowMeController::class, 'complete'])->name('.complete');
    });

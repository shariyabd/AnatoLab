<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AnatomyGraphController;
use App\Http\Controllers\Api\V1\PathwayController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Anatomy knowledge graph and pathways — Handover 20
|-------------------------------------------------------------------------------
|
| Read-only JSON in the request's locale. Authenticated for the same reason
| the anatomy API is (routes/features/anatomy.php); these files already sit
| inside the web group, so session auth works.
|
*/

Route::prefix('api/v1')
    ->name('api.v1.')
    ->middleware(['auth', 'throttle:api'])
    ->group(function (): void {
        Route::get('/structures/{structure}/graph', [AnatomyGraphController::class, 'structure'])
            ->whereNumber('structure')
            ->name('graph.structure');

        Route::get('/organs/{organ}/graph', [AnatomyGraphController::class, 'organ'])
            ->where('organ', '[a-z0-9-]+')
            ->name('graph.organ');

        Route::get('/pathways', [PathwayController::class, 'index'])
            ->name('pathways.index');

        Route::get('/pathways/{slug}', [PathwayController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('pathways.show');
    });

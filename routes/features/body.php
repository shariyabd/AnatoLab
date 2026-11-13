<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BodyStoryController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Body stories — Handover 19 (contract C4)
|-------------------------------------------------------------------------------
|
| How an organ works, what it needs, what harms it, how it talks to the rest of
| the body, and what its common conditions look like — in the request's locale
| (SetLocale runs in the web group these routes sit in).
|
| Authenticated for the same reason the anatomy API is (routes/features/
| anatomy.php). The slug is constrained so a malformed one is a router 404.
|
*/

Route::prefix('api/v1')
    ->name('api.v1.')
    ->middleware(['auth', 'throttle:api'])
    ->group(function (): void {
        Route::get('/organs/{organ}/story', BodyStoryController::class)
            ->where('organ', '[a-z0-9-]+')
            ->name('organs.story');
    });

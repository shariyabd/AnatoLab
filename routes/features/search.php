<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Global search — Handover 18, contract C7
|-------------------------------------------------------------------------------
|
| Backs the ⌘K command palette in the application shell. Authenticated for the
| same reason the anatomy API is: results link to organs whose model URLs are
| gated behind a login until the licence gate closes (docs/licence-log.md §3).
|
| `throttle:api` because the palette queries as the student types. The client
| debounces, but a debounce is a courtesy, not a limit.
|
*/

Route::get('/api/v1/search', SearchController::class)
    ->middleware(['auth', 'throttle:api'])
    ->name('api.v1.search');

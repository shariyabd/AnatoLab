<?php

declare(strict_types=1);

use App\Http\Controllers\Web\AtlasController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Body Atlas — Handover 18 (contract C6)
|-------------------------------------------------------------------------------
|
| Authenticated for the same reason Explore is: the payload carries model URLs,
| and until the licence gate closes (docs/licence-log.md §3) those must not be
| reachable without a login.
|
*/

Route::middleware('auth')->group(function (): void {
    Route::get('/atlas', [AtlasController::class, 'index'])->name('atlas.index');
});

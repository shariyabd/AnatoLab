<?php

declare(strict_types=1);

use App\Http\Controllers\Web\LivingBodyController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Living Body — Handover 19 (contract C6)
|-------------------------------------------------------------------------------
|
| Authenticated like the atlas and Explore: the page carries model URLs and
| the full-body layers. The drawer's stories come from the body-story API in
| routes/features/body.php.
|
*/

Route::middleware('auth')->group(function (): void {
    Route::get('/living-body', [LivingBodyController::class, 'index'])->name('living.index');
});

<?php

declare(strict_types=1);

use App\Http\Controllers\Web\LocaleController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Locale switch — Handover 19 (C3)
|-------------------------------------------------------------------------------
|
| Public: a guest reading the landing or login page must be able to switch to
| Bangla before they have an account. Runs inside the web stack the loader is
| required from (session, CSRF, SetLocale).
|
*/

Route::post('/locale', LocaleController::class)
    ->middleware('throttle:30,1')
    ->name('locale.update');

<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Health\HealthSourceAdminController;
use App\Http\Controllers\Admin\Health\HealthStatementAdminController;
use App\Http\Controllers\Admin\Health\RedFlagAdminController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Health content review — Handover 36
|-------------------------------------------------------------------------------
|
| `auth` then `admin`, like routes/features/admin.php: a non-admin gets the
| same 404 as for every other admin URL. Every route also authorizes against
| a policy (controller for reads and moves, FormRequest for writes).
|
| Statements are never created here — they come only from sourced data files
| (HealthContentSeeder). Approval is the human control of final PRD program
| §2 rule 8.
|
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin/health')
    ->name('admin.health.')
    ->group(function (): void {
        Route::get('/statements', [HealthStatementAdminController::class, 'index'])->name('statements.index');

        Route::prefix('/statements/{statement}')->where(['statement' => '[0-9]+'])->group(function (): void {
            Route::get('/', [HealthStatementAdminController::class, 'show'])->name('statements.show');
            Route::get('/edit', [HealthStatementAdminController::class, 'edit'])->name('statements.edit');
            Route::put('/', [HealthStatementAdminController::class, 'update'])->name('statements.update');
            Route::post('/submit', [HealthStatementAdminController::class, 'submit'])->name('statements.submit');
            Route::post('/approve', [HealthStatementAdminController::class, 'approve'])->name('statements.approve');
            Route::post('/reject', [HealthStatementAdminController::class, 'reject'])->name('statements.reject');
            Route::post('/retire', [HealthStatementAdminController::class, 'retire'])->name('statements.retire');
        });

        Route::get('/sources', [HealthSourceAdminController::class, 'index'])->name('sources.index');
        Route::get('/sources/create', [HealthSourceAdminController::class, 'create'])->name('sources.create');
        Route::post('/sources', [HealthSourceAdminController::class, 'store'])->name('sources.store');

        Route::prefix('/sources/{source}')->where(['source' => '[0-9]+'])->group(function (): void {
            Route::get('/edit', [HealthSourceAdminController::class, 'edit'])->name('sources.edit');
            Route::put('/', [HealthSourceAdminController::class, 'update'])->name('sources.update');
        });

        Route::get('/red-flags', [RedFlagAdminController::class, 'index'])->name('red-flags.index');

        Route::prefix('/red-flags/{redFlag}')->where(['redFlag' => '[0-9]+'])->group(function (): void {
            Route::get('/edit', [RedFlagAdminController::class, 'edit'])->name('red-flags.edit');
            Route::put('/', [RedFlagAdminController::class, 'update'])->name('red-flags.update');
            Route::post('/approve', [RedFlagAdminController::class, 'approve'])->name('red-flags.approve');
        });
    });

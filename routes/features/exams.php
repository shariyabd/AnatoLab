<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AssessmentSessionController;
use App\Http\Controllers\Web\CertificateController;
use App\Http\Controllers\Web\ExamController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Assessment sessions, exams and certificates — handover 18, C2
|-------------------------------------------------------------------------------
|
| `{session}` is the session's public UUID, constrained so anything else is a
| router 404. Ownership is checked in AssessmentSessionService: another
| student's session is a 404, not a 403.
|
| The integrity endpoint has its own, looser limiter — a proctored exam can
| legitimately report a burst of events — and the service de-duplicates and
| caps on top of it.
|
*/

$examSessionPattern = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::prefix('api/v1/assessments')
    ->name('api.v1.assessments.')
    ->middleware('auth')
    ->group(function () use ($examSessionPattern): void {
        Route::middleware('throttle:api')->group(function () use ($examSessionPattern): void {
            Route::get('/', [AssessmentSessionController::class, 'index'])->name('index');
            Route::post('/', [AssessmentSessionController::class, 'store'])->name('store');
            Route::get('/{session}', [AssessmentSessionController::class, 'show'])
                ->where('session', $examSessionPattern)
                ->name('show');
            Route::post('/{session}/begin', [AssessmentSessionController::class, 'begin'])
                ->where('session', $examSessionPattern)
                ->name('begin');
            Route::post('/{session}/answers', [AssessmentSessionController::class, 'answer'])
                ->where('session', $examSessionPattern)
                ->name('answer');
            Route::post('/{session}/submit', [AssessmentSessionController::class, 'submit'])
                ->where('session', $examSessionPattern)
                ->name('submit');
            Route::get('/{session}/result', [AssessmentSessionController::class, 'result'])
                ->where('session', $examSessionPattern)
                ->name('result');
        });

        Route::post('/{session}/integrity', [AssessmentSessionController::class, 'integrity'])
            ->where('session', $examSessionPattern)
            ->middleware('throttle:exam-integrity')
            ->name('integrity');
    });

Route::middleware('auth')->group(function () use ($examSessionPattern): void {
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/{session}', [ExamController::class, 'take'])
        ->where('session', $examSessionPattern)
        ->name('exams.take');
    Route::get('/exams/{session}/result', [ExamController::class, 'result'])
        ->where('session', $examSessionPattern)
        ->name('exams.result');
});

// Public: a certificate is verified by whoever holds its code.
Route::get('/certificates/{code}', [CertificateController::class, 'show'])
    ->where('code', '[A-Za-z0-9-]{1,32}')
    ->middleware('throttle:certificates')
    ->name('certificates.show');

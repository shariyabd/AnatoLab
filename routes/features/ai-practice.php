<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AiPracticeController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| AI agents × assessment sessions — handover 18 C3 (W2-AI-GLUE)
|-------------------------------------------------------------------------------
|
| Both endpoints may call the provider (the Quizmaster writes questions, the
| Examiner may phrase its summary), so both share the tutor's per-minute and
| daily budgets (named limiters from AiServiceProvider / config/ai.php).
|
| `{session}` is the assessment session's public UUID, constrained as in
| routes/features/exams.php; ownership is checked in the service (404).
|
*/

Route::middleware('auth')->group(function (): void {
    Route::post('/api/v1/ai/practice', [AiPracticeController::class, 'practice'])
        ->middleware(['throttle:ai-tutor', 'throttle:ai-tutor-daily', 'throttle:ai-practice'])
        ->name('api.v1.ai.practice');

    Route::post('/api/v1/assessments/{session}/debrief', [AiPracticeController::class, 'debrief'])
        ->where('session', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}')
        ->middleware(['throttle:ai-tutor', 'throttle:ai-tutor-daily'])
        ->name('api.v1.assessments.debrief');
});

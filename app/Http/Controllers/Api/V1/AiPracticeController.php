<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\DebriefRequest;
use App\Http\Requests\AI\StartPracticeRequest;
use App\Http\Resources\AI\DebriefResource;
use App\Http\Resources\AI\PracticeSessionResource;
use App\Services\AI\Practice\AgentSessionService;
use App\Services\Assessment\AssessmentSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * AI agents wired to assessment sessions (handover 18 C3).
 *
 *   POST /api/v1/ai/practice                  201 {sessionId, generated, source}
 *   POST /api/v1/assessments/{id}/debrief     200 Debrief (403 before submit, 404 not yours)
 *
 * Thin: FormRequest → service → Resource (invariant 7).
 */
final class AiPracticeController extends Controller
{
    public function __construct(
        private readonly AgentSessionService $agents,
        private readonly AssessmentSessionService $sessions,
    ) {}

    public function practice(StartPracticeRequest $request): JsonResponse
    {
        return (new PracticeSessionResource($this->agents->startPractice($request->student(), $request->toData(), App::getLocale())))
            ->response()
            ->setStatusCode(201);
    }

    public function debrief(DebriefRequest $request, string $session): DebriefResource
    {
        $student = $request->student();
        $found = $this->sessions->findForUser($student, $session)
            ?? throw new NotFoundHttpException('No assessment session matches that id.');

        return new DebriefResource($this->agents->debrief($student, $found, App::getLocale()));
    }
}

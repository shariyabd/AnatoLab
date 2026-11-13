<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\Assessment\QuestionNotInSessionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exams\AnswerSessionRequest;
use App\Http\Requests\Exams\ExamRequest;
use App\Http\Requests\Exams\RecordIntegrityEventRequest;
use App\Http\Requests\Exams\StartSessionRequest;
use App\Http\Resources\Assessment\AssessmentHistoryResource;
use App\Http\Resources\Assessment\AssessmentSessionResource;
use App\Http\Resources\Assessment\SessionAnswerResultResource;
use App\Http\Resources\Assessment\SessionResultResource;
use App\Models\AssessmentSession;
use App\Models\User;
use App\Services\Assessment\AssessmentSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The assessment-session API (handover 18, C2).
 *
 *   GET  /api/v1/assessments                 history
 *   POST /api/v1/assessments                 start → 201 Session
 *   GET  /api/v1/assessments/{id}            Session
 *   POST /api/v1/assessments/{id}/begin      Session (starts a proctored exam's clock)
 *   POST /api/v1/assessments/{id}/answers    practice feedback | {recorded}
 *   POST /api/v1/assessments/{id}/submit     Result
 *   GET  /api/v1/assessments/{id}/result     Result (403 before submit)
 *   POST /api/v1/assessments/{id}/integrity  204
 *
 * `{id}` is the session's public UUID. Thin: FormRequest → service → Resource
 * (invariant 7). Ownership, expiry and grading all live in the service;
 * another student's session is a 404 from there.
 */
final class AssessmentSessionController extends Controller
{
    private const HISTORY_LIMIT = 20;

    public function __construct(private readonly AssessmentSessionService $sessions) {}

    public function index(ExamRequest $request): AnonymousResourceCollection
    {
        return AssessmentHistoryResource::collection(
            $this->sessions->history($request->student(), self::HISTORY_LIMIT),
        );
    }

    public function store(StartSessionRequest $request): JsonResponse
    {
        $student = $request->student();
        $session = $this->sessions->start($student, $request->toOptions(), App::getLocale());

        return (new AssessmentSessionResource($this->sessions->view($student, $session, App::getLocale())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(ExamRequest $request, string $session): AssessmentSessionResource
    {
        $student = $request->student();

        return new AssessmentSessionResource(
            $this->sessions->view($student, $this->sessionOr404($student, $session), App::getLocale()),
        );
    }

    public function begin(ExamRequest $request, string $session): AssessmentSessionResource
    {
        $student = $request->student();
        $found = $this->sessions->begin($student, $this->sessionOr404($student, $session));

        return new AssessmentSessionResource($this->sessions->view($student, $found, App::getLocale()));
    }

    public function answer(AnswerSessionRequest $request, string $session): SessionAnswerResultResource
    {
        $student = $request->student();
        $found = $this->sessionOr404($student, $session);
        $question = $this->sessions->findSessionQuestion($found, $request->questionId());

        if ($question === null) {
            throw new QuestionNotInSessionException;
        }

        return new SessionAnswerResultResource(
            $this->sessions->answer($student, $found, $question, $request->toData(), $request->flagged()),
        );
    }

    public function submit(ExamRequest $request, string $session): SessionResultResource
    {
        $student = $request->student();

        return new SessionResultResource(
            $this->sessions->submit($student, $this->sessionOr404($student, $session), App::getLocale()),
        );
    }

    public function result(ExamRequest $request, string $session): SessionResultResource
    {
        $student = $request->student();

        return new SessionResultResource(
            $this->sessions->result($student, $this->sessionOr404($student, $session), App::getLocale()),
        );
    }

    public function integrity(RecordIntegrityEventRequest $request, string $session): Response
    {
        $student = $request->student();

        $this->sessions->recordIntegrityEvent(
            $student,
            $this->sessionOr404($student, $session),
            $request->eventType(),
            $request->detail(),
        );

        return response()->noContent();
    }

    private function sessionOr404(User $student, string $uuid): AssessmentSession
    {
        return $this->sessions->findForUser($student, $uuid)
            ?? throw new NotFoundHttpException('No assessment session matches that id.');
    }
}

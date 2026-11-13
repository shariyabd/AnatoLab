<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exams\ExamRequest;
use App\Http\Resources\Assessment\AssessmentHistoryResource;
use App\Http\Resources\Assessment\AssessmentSessionResource;
use App\Http\Resources\Assessment\ExamScopesResource;
use App\Http\Resources\Assessment\SessionResultResource;
use App\Models\AssessmentSession;
use App\Models\User;
use App\Services\Assessment\AssessmentSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The exam pages: the builder and history, the paper, the result.
 *
 * Every POST goes through the JSON API (Api\V1\AssessmentSessionController);
 * these only render. Props are the very Resources the API returns, encoded
 * and decoded to plain data so nested Resources are not `data`-wrapped by
 * Inertia and empty maps stay `{}` (the same reasoning as
 * QuizController::payload()).
 */
final class ExamController extends Controller
{
    public function __construct(private readonly AssessmentSessionService $sessions) {}

    public function index(ExamRequest $request): Response
    {
        $student = $request->student();
        $stats = $this->sessions->stats($student);

        return Inertia::render('Exams/Index', [
            'scopes' => fn (): mixed => self::payload(new ExamScopesResource($this->sessions->scopes(App::getLocale()))),
            'history' => fn (): mixed => self::payload(AssessmentHistoryResource::collection(
                $this->sessions->history($student, 20),
            )),
            'stats' => [
                'taken' => $stats->taken,
                'passed' => $stats->passed,
                'averagePercent' => $stats->averagePercent,
                'certificates' => $stats->certificates,
            ],
        ]);
    }

    public function take(ExamRequest $request, string $session): Response|RedirectResponse
    {
        $student = $request->student();
        $view = $this->sessions->view($student, $this->sessionOr404($student, $session), App::getLocale());

        if ($view->session->status !== AssessmentStatus::InProgress) {
            return redirect()->route('exams.result', ['session' => $view->session->uuid]);
        }

        return Inertia::render('Exams/Take', [
            'session' => self::payload(new AssessmentSessionResource($view)),
        ]);
    }

    public function result(ExamRequest $request, string $session): Response|RedirectResponse
    {
        $student = $request->student();
        $found = $this->sessions->settleExpiry($this->sessionOr404($student, $session), App::getLocale());

        if ($found->status === AssessmentStatus::InProgress) {
            return redirect()->route('exams.take', ['session' => $found->uuid]);
        }

        return Inertia::render('Exams/Result', [
            'result' => self::payload(new SessionResultResource($this->sessions->result($student, $found, App::getLocale()))),
        ]);
    }

    private function sessionOr404(User $student, string $uuid): AssessmentSession
    {
        return $this->sessions->findForUser($student, $uuid)
            ?? throw new NotFoundHttpException('No assessment session matches that id.');
    }

    /**
     * A Resource as plain JSON data; objects stay objects so `{}` survives.
     */
    private static function payload(JsonResource $resource): mixed
    {
        return json_decode(json_encode($resource, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
    }
}

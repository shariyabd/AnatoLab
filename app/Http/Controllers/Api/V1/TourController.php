<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tours\TourIndexRequest;
use App\Http\Requests\Tours\TourRequest;
use App\Http\Requests\Tours\UpdateTourProgressRequest;
use App\Http\Resources\Assessment\AssessmentSessionResource;
use App\Http\Resources\Tours\TourProgressResource;
use App\Http\Resources\Tours\TourResource;
use App\Http\Resources\Tours\TourSummaryResource;
use App\Models\TourProgress;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Tours\TourAssessmentService;
use App\Services\Tours\TourProgressService;
use App\Services\Tours\TourProgressView;
use App\Services\Tours\TourService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;

/**
 * Guided tours API (handover 31). Thin: FormRequest → service → Resource,
 * with the locale read here and passed in. The closing check is an ordinary
 * practice session: answers and submit go through the assessments API.
 */
final class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tours,
        private readonly TourProgressService $progress,
        private readonly TourAssessmentService $assessment,
        private readonly AssessmentSessionService $sessions,
    ) {}

    /**
     * @return AnonymousResourceCollection<int, TourSummaryResource>
     */
    public function index(TourIndexRequest $request): AnonymousResourceCollection
    {
        $organ = $request->organ();

        $list = $request->organSlug() !== null && $organ === null
            ? collect()
            : $this->tours->published($request->learner(), $organ, App::getLocale());

        return TourSummaryResource::collection($list);
    }

    public function show(TourRequest $request): TourResource
    {
        return new TourResource($this->tours->view($request->learner(), $request->tour(), App::getLocale()));
    }

    public function progress(UpdateTourProgressRequest $request): TourProgressResource
    {
        $user = $request->learner();
        $tour = $request->tour();
        $key = $request->stopKey();

        $row = match ($request->event()) {
            UpdateTourProgressRequest::EVENT_REACHED => $this->progress->reachStop($user, $tour, (string) $key),
            UpdateTourProgressRequest::EVENT_COMPLETED => $this->progress->completeStop($user, $tour, (string) $key),
            default => $this->progress->start($user, $tour),
        };

        return self::progressResource($row);
    }

    public function assessment(TourRequest $request): AssessmentSessionResource|Response
    {
        $user = $request->learner();
        $session = $this->assessment->start($user, $request->tour(), App::getLocale());

        if ($session === null) {
            return response()->noContent();
        }

        return new AssessmentSessionResource($this->sessions->view($user, $session, App::getLocale()));
    }

    public function complete(TourRequest $request): TourProgressResource
    {
        return self::progressResource(
            $this->progress->complete($request->learner(), $request->tour(), App::getLocale()),
        );
    }

    private static function progressResource(TourProgress $row): TourProgressResource
    {
        return new TourProgressResource(TourProgressView::fromModel($row->load('assessmentSession')));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tours\TourRequest;
use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Tours\TourResource;
use App\Http\Resources\Tours\TourSummaryResource;
use App\Services\Anatomy\AnatomyService;
use App\Services\Tours\TourService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The tour pages (handover 31): the list, and one tour on the viewer.
 *
 * `organ` is rendered the way ExploreController renders it — the cached
 * published organ through OrganResource, serialised to the plain `OrganDto`
 * the viewer takes.
 */
final class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tours,
        private readonly AnatomyService $anatomy,
    ) {}

    public function index(TourRequest $request): Response
    {
        $locale = App::getLocale();

        return Inertia::render('Tours/Index', [
            'tours' => self::payload(TourSummaryResource::collection(
                $this->tours->published($request->learner(), null, $locale),
            )),
        ]);
    }

    public function show(TourRequest $request): Response
    {
        $locale = App::getLocale();
        $tour = $request->tour();
        $organ = $this->anatomy->findPublishedOrganBySlug($tour->organ->slug, $locale)
            ?? throw new NotFoundHttpException('The tour\'s organ is not published.');

        return Inertia::render('Tours/Show', [
            'tour' => self::payload(new TourResource($this->tours->view($request->learner(), $tour, $locale))),
            'organ' => self::payload(new OrganResource($organ)),
        ]);
    }

    /**
     * A Resource as the plain array the client receives (see
     * ExploreController::payload for why nested Resources need this).
     *
     * @return array<int|string, mixed>
     */
    private static function payload(JsonResource $resource): array
    {
        /** @var array<int|string, mixed> $decoded */
        $decoded = json_decode(json_encode($resource, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}

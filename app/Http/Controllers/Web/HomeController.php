<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Anatomy\OrganSummaryResource;
use App\Http\Resources\Home\HomeStatsResource;
use App\Services\Anatomy\AnatomyService;
use App\Services\Content\HomeStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public landing page.
 *
 * Two read-only props: the published organ cards (the hero collage and the
 * organ strip draw their thumbnails from `thumbnailUrl`) and the real counts
 * behind the stats strip. Both are cached upstream, so the page costs nothing
 * on a warm cache. Whether the visitor is signed in comes from the shared
 * `auth` prop; this controller does not branch on it.
 */
final class HomeController extends Controller
{
    public function __construct(
        private readonly AnatomyService $anatomy,
        private readonly HomeStatsService $stats,
    ) {}

    public function __invoke(Request $request): Response
    {
        return Inertia::render('Home', [
            // ->resolve(): a plain list, not a `{data: [...]}` envelope.
            'organs' => OrganSummaryResource::collection($this->anatomy->listPublishedOrgans(App::getLocale()))
                ->resolve($request),
            'stats' => (new HomeStatsResource($this->stats->stats()))->resolve($request),
        ]);
    }
}

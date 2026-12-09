<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Anatomy\PathwayIndexRequest;
use App\Http\Resources\Anatomy\PathwayResource;
use App\Http\Resources\Anatomy\PathwaySummaryResource;
use App\Services\Anatomy\AnatomyGraphService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Published anatomy pathways (handover 20).
 */
final class PathwayController extends Controller
{
    public function __construct(private readonly AnatomyGraphService $graph) {}

    /**
     * All published pathways, or those visiting `?organ=`. An unknown or
     * unpublished organ lists nothing.
     *
     * @return AnonymousResourceCollection<int, PathwaySummaryResource>
     */
    public function index(PathwayIndexRequest $request): AnonymousResourceCollection
    {
        $locale = App::getLocale();
        $organSlug = $request->organSlug();

        if ($organSlug === null) {
            return PathwaySummaryResource::collection($this->graph->publishedPathways($locale));
        }

        $organ = $this->graph->findPublishedOrgan($organSlug);

        return PathwaySummaryResource::collection($organ === null ? [] : $this->graph->pathwaysFor($organ, $locale));
    }

    public function show(string $slug): PathwayResource
    {
        $pathway = $this->graph->pathway($slug, App::getLocale())
            ?? throw new NotFoundHttpException('No published pathway matches that slug.');

        return new PathwayResource($pathway);
    }
}

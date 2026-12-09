<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Anatomy\GraphRequest;
use App\Http\Resources\Anatomy\RelationGraphResource;
use App\Services\Anatomy\AnatomyGraphService;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Relation graphs around a structure or an organ (handover 20).
 *
 * Route model binding is not used: it would resolve drafts too, and the
 * service is the one place that decides what is published.
 */
final class AnatomyGraphController extends Controller
{
    public function __construct(private readonly AnatomyGraphService $graph) {}

    public function structure(GraphRequest $request, int $structure): RelationGraphResource
    {
        $found = $this->graph->findPublishedStructure($structure)
            ?? throw new NotFoundHttpException('No published structure matches that id.');

        return new RelationGraphResource($this->graph->neighbourhood($found, $request->depth(), App::getLocale()));
    }

    public function organ(string $organ): RelationGraphResource
    {
        $found = $this->graph->findPublishedOrgan($organ)
            ?? throw new NotFoundHttpException('No published organ matches that slug.');

        return new RelationGraphResource($this->graph->organTree($found, App::getLocale()));
    }
}

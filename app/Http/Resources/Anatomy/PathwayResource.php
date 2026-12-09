<?php

declare(strict_types=1);

namespace App\Http\Resources\Anatomy;

use App\Services\Anatomy\Graph\PathwayData;
use App\Services\Anatomy\Graph\PathwayStepData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors PathwayDto in resources/js/types/graph.ts.
 *
 * @property PathwayData $resource
 */
final class PathwayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pathway = $this->resource;

        return [
            'slug' => $pathway->slug,
            'name' => $pathway->name,
            'kind' => $pathway->kind->value,
            'steps' => array_map(static fn (PathwayStepData $step): array => [
                'position' => $step->position,
                'structureId' => $step->structureId,
                'organSlug' => $step->organSlug,
                'name' => $step->name,
                'caption' => $step->caption,
                'edgeLabel' => $step->edgeLabel,
            ], $pathway->steps),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Demo;

use App\Services\Demo\ShowMeOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `ShowMeOption` in resources/js/composables/useShowMe.ts.
 *
 * @property ShowMeOption $resource
 */
final class ShowMeOptionResource extends JsonResource
{
    /**
     * @return array{pathwaySlug: string, title: string, onStageSteps: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'pathwaySlug' => $this->resource->pathwaySlug,
            'title' => $this->resource->title,
            'onStageSteps' => $this->resource->onStageSteps,
        ];
    }
}

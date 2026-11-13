<?php

declare(strict_types=1);

namespace App\Http\Resources\AI;

use App\Services\AI\Agents\FocusArea;
use App\Services\AI\Agents\StudyPlan;
use App\Services\AI\Agents\StudyStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The Study Coach's plan, in the C3 shape plus an additive `source`.
 *
 * @property-read StudyPlan $resource
 */
final class StudyPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary' => $this->resource->summary,
            'focusAreas' => array_map(static fn (FocusArea $area): array => [
                'organSlug' => $area->organSlug,
                'structureId' => $area->structureId,
                'name' => $area->name,
                'reason' => $area->reason,
                'masteryPercent' => $area->masteryPercent,
            ], $this->resource->focusAreas),
            'steps' => array_map(static fn (StudyStep $step): array => [
                'kind' => $step->kind,
                'title' => $step->title,
                'detail' => $step->detail,
                'href' => $step->href,
            ], $this->resource->steps),
            'source' => $this->resource->source,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\AI;

use App\Services\AI\Agents\Debrief;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The Examiner's debrief, in the C3 shape plus an additive `source`.
 *
 * Built here so the glue lane's POST /api/v1/assessments/{id}/debrief only has
 * to return `new DebriefResource($agent->debrief($user, $result))`.
 *
 * @property-read Debrief $resource
 */
final class DebriefResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary' => $this->resource->summary,
            'strengths' => $this->resource->strengths,
            'focus' => $this->resource->focus,
            'nextSteps' => $this->resource->nextSteps,
            'source' => $this->resource->source,
        ];
    }
}

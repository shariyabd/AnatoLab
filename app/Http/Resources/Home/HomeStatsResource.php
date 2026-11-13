<?php

declare(strict_types=1);

namespace App\Http\Resources\Home;

use App\Services\Content\HomeStats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The landing page's stats strip.
 *
 * @property HomeStats $resource
 */
final class HomeStatsResource extends JsonResource
{
    /**
     * @return array{organs: int, structures: int, questions: int, lessons: int, systems: int, stories: int, conditions: int, banglaOrgans: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'organs' => $this->resource->organs,
            'structures' => $this->resource->structures,
            'questions' => $this->resource->questions,
            'lessons' => $this->resource->lessons,
            'systems' => $this->resource->systems,
            'stories' => $this->resource->stories,
            'conditions' => $this->resource->conditions,
            'banglaOrgans' => $this->resource->banglaOrgans,
        ];
    }
}

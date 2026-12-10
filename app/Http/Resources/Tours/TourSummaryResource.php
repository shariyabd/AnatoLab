<?php

declare(strict_types=1);

namespace App\Http\Resources\Tours;

use App\Services\Tours\TourView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `TourSummary` in resources/js/types/tours.ts (handover 31).
 *
 * @property TourView $resource
 */
final class TourSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return self::summary($this->resource);
    }

    /**
     * @return array<string, mixed>
     */
    public static function summary(TourView $tour): array
    {
        return [
            'slug' => $tour->slug,
            'title' => $tour->title,
            'summary' => $tour->summary,
            'organSlug' => $tour->organSlug,
            'estimatedSeconds' => $tour->estimatedSeconds,
            'stopCount' => $tour->stopCount,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources\Tours;

use App\Services\Tours\TourProgressView;
use App\Services\Tours\TourStopView;
use App\Services\Tours\TourView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `TourDto` in resources/js/types/tours.ts (handover 31). Carries no
 * answer key: an assessment stop reports only how many questions it has.
 *
 * @property TourView $resource
 */
final class TourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tour = $this->resource;

        return [
            ...TourSummaryResource::summary($tour),
            'stops' => array_map(
                static fn (TourStopView $stop): array => (new TourStopResource($stop))->toArray($request),
                $tour->stops ?? [],
            ),
            'progress' => TourProgressResource::shape($tour->progress ?? TourProgressView::none()),
        ];
    }
}

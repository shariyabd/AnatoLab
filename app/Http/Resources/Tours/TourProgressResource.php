<?php

declare(strict_types=1);

namespace App\Http\Resources\Tours;

use App\Services\Tours\TourProgressView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `TourProgressDto` in resources/js/types/tours.ts (handover 31).
 *
 * @property TourProgressView $resource
 */
final class TourProgressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return self::shape($this->resource);
    }

    /**
     * @return array<string, mixed>
     */
    public static function shape(TourProgressView $progress): array
    {
        return [
            'status' => $progress->status?->value,
            'currentStopKey' => $progress->currentStopKey,
            'completedStopKeys' => $progress->completedStopKeys,
            'assessmentSessionId' => $progress->assessmentSessionId,
            'completedAt' => $progress->completedAt,
        ];
    }
}

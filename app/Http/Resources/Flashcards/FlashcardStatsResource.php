<?php

declare(strict_types=1);

namespace App\Http\Resources\Flashcards;

use App\Services\Progress\FlashcardStats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `{due, total, reviewedToday, nextDueAt}` — C4's stats plus the next due time.
 *
 * @property-read FlashcardStats $resource
 */
final class FlashcardStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'due' => $this->resource->due,
            'total' => $this->resource->total,
            'reviewedToday' => $this->resource->reviewedToday,
            'nextDueAt' => $this->resource->nextDueAt?->toIso8601String(),
        ];
    }
}

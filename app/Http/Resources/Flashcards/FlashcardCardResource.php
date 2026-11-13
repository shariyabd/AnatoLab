<?php

declare(strict_types=1);

namespace App\Http\Resources\Flashcards;

use App\Models\FlashcardCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A card's schedule, without its content — the reply to adding or grading one.
 *
 * @mixin FlashcardCard
 */
final class FlashcardCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'structureId' => (string) $this->structure_id,
            'dueAt' => $this->due_at->toIso8601String(),
            'intervalDays' => $this->interval_days,
            'repetitions' => $this->repetitions,
            'lapses' => $this->lapses,
        ];
    }
}

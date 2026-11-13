<?php

declare(strict_types=1);

namespace App\Http\Resources\Flashcards;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Http\Resources\Progress\AchievementResource;
use App\Services\Progress\FlashcardReviewOutcome;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The reply to grading a card: its new schedule and what it did to XP.
 *
 * @property-read FlashcardReviewOutcome $resource
 */
final class FlashcardReviewResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        return [
            'card' => (new FlashcardCardResource($this->resource->card))->resolve($request),
            'xpAwarded' => $this->resource->xpAwarded,
            'xp' => $this->resource->xp,
            'level' => $this->resource->level,
            'streakDays' => $this->resource->streakDays,
            'newlyEarned' => AchievementResource::collection($this->resource->newlyEarned)->resolve($request),
        ];
    }
}

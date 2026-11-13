<?php

declare(strict_types=1);

namespace App\Http\Resources\Progress;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Http\Resources\Flashcards\FlashcardStatsResource;
use App\Services\Progress\DashboardInsights;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The dashboard's deferred tier. Mirrors `DashboardInsightsDto` in
 * resources/js/types/progress.ts.
 *
 * @property-read DashboardInsights $resource
 */
final class DashboardInsightsResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        return [
            'activity' => $this->resource->activity,
            'accuracy' => $this->resource->accuracy,
            'weakStructures' => WeakStructureResource::collection($this->resource->weakStructures)->resolve($request),
            'achievements' => AchievementStatusResource::collection($this->resource->achievements)->resolve($request),
            'flashcards' => (new FlashcardStatsResource($this->resource->flashcards))->resolve($request),
        ];
    }
}

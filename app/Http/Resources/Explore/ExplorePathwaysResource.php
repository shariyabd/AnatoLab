<?php

declare(strict_types=1);

namespace App\Http\Resources\Explore;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Assessment\MissionDefinition;
use App\Services\Explore\OrganPathways;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The Explore page's `pathways` prop — mirrors `OrganPathways` in
 * resources/js/types/explore.ts.
 *
 * Links only. A mission is named, typed and counted; its `configuration` — the
 * ordered target list that *is* its answer key — is never read here
 * (invariant 4).
 *
 * @property OrganPathways $resource
 */
final class ExplorePathwaysResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $lesson = $this->resource->firstLesson;

        return [
            'firstLesson' => $lesson === null ? null : [
                'slug' => $lesson->slug,
                'title' => $lesson->translated('title'),
                'estimatedMinutes' => $lesson->estimated_minutes,
            ],
            'lessonCount' => $this->resource->lessonCount,
            'missions' => $this->resource->missions
                ->map(static fn (MissionDefinition $definition): array => [
                    'slug' => $definition->mission->slug,
                    'title' => $definition->mission->translated('title'),
                    'type' => $definition->mission->type->value,
                    'typeLabel' => $definition->mission->type->label(),
                    'stepCount' => $definition->stepCount(),
                ])
                ->values()
                ->all(),
        ];
    }
}

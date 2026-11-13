<?php

declare(strict_types=1);

namespace App\Http\Resources\Body;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Anatomy\BodyStory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `GET /api/v1/organs/{slug}/story` — the same two things the Explore page
 * receives as its `story` and `conditions` props, for one organ.
 *
 * @property-read BodyStory $resource
 */
final class BodyStoryResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $story = $this->resource->story;

        return [
            'organ' => [
                'slug' => $this->resource->organ->slug,
                'name' => (string) $this->resource->organ->translated('name'),
            ],
            'story' => $story === null ? null : (new OrganStoryResource($story))->resolve($request),
            'conditions' => OrganConditionResource::collection($this->resource->conditions)->resolve($request),
        ];
    }
}

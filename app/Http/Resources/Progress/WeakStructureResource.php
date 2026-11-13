<?php

declare(strict_types=1);

namespace App\Http\Resources\Progress;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Progress\WeakStructure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One weak structure, with the hrefs its actions follow.
 *
 * Counts of graded answers only — never which ones (invariant 4).
 *
 * @property-read WeakStructure $resource
 */
final class WeakStructureResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $structure = $this->resource->structure;
        $organ = $structure->organ;
        $id = (string) $structure->getKey();

        return [
            'id' => $id,
            'name' => $structure->translated('name'),
            'organSlug' => $organ->slug,
            'organName' => $organ->translated('name'),
            'score' => $this->resource->score,
            'attempts' => $this->resource->attempts,
            'correctAttempts' => $this->resource->correctAttempts,
            'inDeck' => $this->resource->inDeck,
            'exploreHref' => "/explore/{$organ->slug}?structure={$id}",
            'tutorHref' => "/tutor?organ={$organ->slug}&structure={$id}",
        ];
    }
}

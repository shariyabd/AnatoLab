<?php

declare(strict_types=1);

namespace App\Http\Resources\Demo;

use App\Services\Demo\Offers\ShowMeOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `ShowMeOffer` in resources/js/composables/useShowMe.ts. Null keys
 * are omitted: a demonstration has no href, a link no pathwaySlug.
 *
 * @property ShowMeOffer $resource
 */
final class ShowMeOfferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $offer = $this->resource;

        return array_filter([
            'kind' => $offer->kind,
            'title' => $offer->title,
            'pathwaySlug' => $offer->pathwaySlug,
            'href' => $offer->href,
            'matchedBy' => $offer->matchedBy,
        ], static fn (mixed $value): bool => $value !== null);
    }
}

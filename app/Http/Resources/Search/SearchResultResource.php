<?php

declare(strict_types=1);

namespace App\Http\Resources\Search;

use App\Services\Search\SearchResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One command-palette row: `{type, title, subtitle, href}`.
 *
 * Mirrors `SearchResultDto` in resources/js/Components/Shell/CommandPalette.vue.
 *
 * @property-read SearchResult $resource
 */
final class SearchResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->resource->type,
            'title' => $this->resource->title,
            'subtitle' => $this->resource->subtitle,
            'href' => $this->resource->href,
        ];
    }
}

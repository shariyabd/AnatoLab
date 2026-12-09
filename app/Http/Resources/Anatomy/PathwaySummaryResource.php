<?php

declare(strict_types=1);

namespace App\Http\Resources\Anatomy;

use App\Services\Anatomy\Graph\PathwaySummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors PathwaySummaryDto in resources/js/types/graph.ts.
 *
 * @property PathwaySummary $resource
 */
final class PathwaySummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->resource;

        return [
            'slug' => $summary->slug,
            'name' => $summary->name,
            'kind' => $summary->kind->value,
            'stepCount' => $summary->stepCount,
            'organSlugs' => $summary->organSlugs,
        ];
    }
}

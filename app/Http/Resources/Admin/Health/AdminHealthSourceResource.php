<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Health;

use App\Models\HealthSource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One entry in the source register.
 *
 * @mixin HealthSource
 */
final class AdminHealthSourceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'publisher' => $this->publisher,
            'url' => $this->url,
            'sourceType' => $this->source_type->value,
            'sourceTypeLabel' => $this->source_type->label(),
            'trustTier' => $this->trust_tier,
            'accessedAt' => $this->accessed_at->toDateString(),
            'licenceNote' => $this->licence_note,
            'statementCount' => $this->whenCounted('statements'),
            'redFlagCount' => $this->whenCounted('redFlags'),
        ];
    }
}

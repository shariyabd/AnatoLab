<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Health;

use App\Models\RedFlag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One red flag in the admin listing and editor (English fields).
 *
 * @mixin RedFlag
 */
final class AdminRedFlagResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'slug' => $this->slug,
            'label' => $this->label,
            'description' => $this->description,
            'actionText' => $this->action_text,
            'bodySystemId' => $this->body_system_id === null ? null : (string) $this->body_system_id,
            'bodySystem' => $this->whenLoaded('bodySystem', fn (): ?string => $this->bodySystem?->name),
            'healthSourceId' => (string) $this->health_source_id,
            'source' => $this->whenLoaded('source', fn (): array => [
                'title' => $this->source->title,
                'publisher' => $this->source->publisher,
                'url' => $this->source->url,
                'trustTier' => $this->source->trust_tier,
            ]),
            'regions' => $this->regions,
            'reviewStatus' => $this->review_status->value,
            'reviewStatusLabel' => $this->review_status->label(),
        ];
    }
}

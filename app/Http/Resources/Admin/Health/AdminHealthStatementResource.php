<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\Health;

use App\Models\HealthStatement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One statement in the review queue and editor. English fields only: the
 * Bangla body is a separate editor prop.
 *
 * @mixin HealthStatement
 */
final class AdminHealthStatementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'key' => $this->key,
            'body' => $this->body,
            'approvedBody' => $this->approved_body,
            'nutritionRole' => $this->nutrition_role?->value,
            'ageBand' => $this->age_band->value,
            'ageBandLabel' => $this->age_band->label(),
            'regions' => $this->regions,
            'evidenceReference' => $this->evidence_reference,
            'contentVersion' => $this->content_version,
            'reviewStatus' => $this->review_status->value,
            'reviewStatusLabel' => $this->review_status->label(),
            'reviewedAt' => $this->reviewed_at?->toIso8601String(),
            'reviewNotes' => $this->review_notes,
            'reviewer' => $this->whenLoaded('reviewer', fn (): ?string => $this->reviewer?->name),
            'topic' => $this->whenLoaded('topic', fn (): array => [
                'id' => (string) $this->topic->id,
                'topic' => $this->topic->topic->value,
                'topicLabel' => $this->topic->topic->label(),
                'subjectType' => $this->topic->subject_type,
                // Look-up key into the page's `subjects` map (HealthEditorService::subjectNames).
                'subjectKey' => $this->topic->subject_type.':'.$this->topic->subject_id,
            ]),
            'source' => $this->whenLoaded('source', fn (): array => [
                'id' => (string) $this->source->id,
                'title' => $this->source->title,
                'publisher' => $this->source->publisher,
                'url' => $this->source->url,
                'trustTier' => $this->source->trust_tier,
            ]),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}

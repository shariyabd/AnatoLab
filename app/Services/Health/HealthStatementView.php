<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Models\HealthStatement;

/**
 * One health statement in one locale, as a learner-facing surface receives it.
 *
 * `reviewStatus` is always present so a preview build (`health.show_unreviewed`)
 * can flag anything that is not `approved`.
 */
final readonly class HealthStatementView
{
    public function __construct(
        public int $id,
        public string $body,
        public ?string $nutritionRole,
        public HealthSourceView $source,
        public string $evidenceReference,
        public ?string $reviewedAt,
        public string $reviewStatus,
        public int $contentVersion,
    ) {}

    public static function fromModel(HealthStatement $statement, string $locale): self
    {
        $body = $statement->translated('body', $locale);

        return new self(
            id: $statement->id,
            body: is_string($body) ? $body : $statement->body,
            nutritionRole: $statement->nutrition_role?->value,
            source: HealthSourceView::fromModel($statement->source),
            evidenceReference: $statement->evidence_reference,
            reviewedAt: $statement->reviewed_at?->toIso8601String(),
            reviewStatus: $statement->review_status->value,
            contentVersion: $statement->content_version,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'nutritionRole' => $this->nutritionRole,
            'source' => $this->source->toArray(),
            'evidenceReference' => $this->evidenceReference,
            'reviewedAt' => $this->reviewedAt,
            'reviewStatus' => $this->reviewStatus,
            'contentVersion' => $this->contentVersion,
        ];
    }
}

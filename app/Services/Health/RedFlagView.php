<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Models\RedFlag;

/**
 * One red flag in one locale.
 */
final readonly class RedFlagView
{
    public function __construct(
        public int $id,
        public string $slug,
        public ?int $bodySystemId,
        public string $label,
        public string $description,
        public string $actionText,
        public HealthSourceView $source,
        public string $reviewStatus,
    ) {}

    public static function fromModel(RedFlag $flag, string $locale): self
    {
        $text = static function (string $field) use ($flag, $locale): string {
            $value = $flag->translated($field, $locale);

            return is_string($value) ? $value : (string) $flag->getAttribute($field);
        };

        return new self(
            id: $flag->id,
            slug: $flag->slug,
            bodySystemId: $flag->body_system_id,
            label: $text('label'),
            description: $text('description'),
            actionText: $text('action_text'),
            source: HealthSourceView::fromModel($flag->source),
            reviewStatus: $flag->review_status->value,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'bodySystemId' => $this->bodySystemId,
            'label' => $this->label,
            'description' => $this->description,
            'actionText' => $this->actionText,
            'source' => $this->source->toArray(),
            'reviewStatus' => $this->reviewStatus,
        ];
    }
}

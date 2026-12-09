<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\HealthTopicType;

/**
 * One topic of a health hub, with the statements of the most specific subject
 * (structure, then organ, then body system) that has any visible.
 */
final readonly class HealthHubSection
{
    /**
     * @param  list<HealthStatementView>  $statements
     */
    public function __construct(
        public HealthTopicType $topic,
        public array $statements,
    ) {}

    /**
     * @return array{topic: string, statements: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'topic' => $this->topic->value,
            'statements' => array_map(static fn (HealthStatementView $s): array => $s->toArray(), $this->statements),
        ];
    }
}

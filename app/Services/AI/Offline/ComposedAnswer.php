<?php

declare(strict_types=1);

namespace App\Services\AI\Offline;

/**
 * A tutor reply written from curated data, before validation and persistence.
 */
final readonly class ComposedAnswer
{
    /**
     * @param  string  $answer  light Markdown: **bold**, *italic*, "- " bullets
     * @param  list<string>  $followUps  at most three
     * @param  list<array<string, mixed>>  $actions  raw 3D actions (handover 21),
     *                                               validated by the caller like a model's
     */
    public function __construct(
        public string $answer,
        public array $followUps = [],
        public array $actions = [],
    ) {}
}

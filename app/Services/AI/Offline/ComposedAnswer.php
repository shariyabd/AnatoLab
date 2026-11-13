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
     */
    public function __construct(
        public string $answer,
        public array $followUps = [],
    ) {}
}

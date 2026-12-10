<?php

declare(strict_types=1);

namespace App\Services\Demo;

/**
 * A published pathway that PathwayMatcher found in a student's words.
 *
 * @phpstan-type MatchedBy 'alias'|'keyword'
 */
final readonly class PathwayMatch
{
    /**
     * @param  string  $matchedBy  alias|keyword
     */
    public function __construct(
        public string $pathwaySlug,
        public string $name,
        public string $matchedBy,
        public int $onStageSteps,
    ) {}
}

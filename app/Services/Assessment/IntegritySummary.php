<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/**
 * What the proctor saw during a session, rolled up.
 *
 * `flagged` is advisory — it is shown on the result and never alters a score.
 */
final readonly class IntegritySummary
{
    /**
     * @param  array<string, int>  $byType  integrity type value => count
     */
    public function __construct(
        public int $eventCount,
        public array $byType,
        public bool $flagged,
    ) {}
}

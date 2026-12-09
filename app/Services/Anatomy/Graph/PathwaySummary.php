<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

use App\Enums\PathwayKind;

/**
 * A pathway for a list: no steps, just how many and which organs they touch.
 */
final readonly class PathwaySummary
{
    /**
     * @param  list<string>  $organSlugs  in first-visited order
     */
    public function __construct(
        public string $slug,
        public string $name,
        public PathwayKind $kind,
        public int $stepCount,
        public array $organSlugs,
    ) {}
}

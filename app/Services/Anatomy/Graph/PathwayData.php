<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

use App\Enums\PathwayKind;

/**
 * A published pathway with its steps in authored order.
 */
final readonly class PathwayData
{
    /**
     * @param  list<PathwayStepData>  $steps
     */
    public function __construct(
        public string $slug,
        public string $name,
        public PathwayKind $kind,
        public array $steps,
    ) {}
}

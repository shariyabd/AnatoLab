<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

/**
 * A directed edge. `type` is a StructureRelationType value, or `pathway`
 * for an edge between two consecutive pathway steps.
 */
final readonly class GraphEdge
{
    public const TYPE_PATHWAY = 'pathway';

    public function __construct(
        public string $from,
        public string $to,
        public string $type,
        public ?string $label,
    ) {}
}

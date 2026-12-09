<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

/**
 * A graph around one root node. `nodes` includes the root.
 */
final readonly class RelationGraph
{
    /**
     * @param  list<GraphNode>  $nodes
     * @param  list<GraphEdge>  $edges
     */
    public function __construct(
        public GraphNode $root,
        public array $nodes,
        public array $edges,
    ) {}
}

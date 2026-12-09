<?php

declare(strict_types=1);

namespace App\Http\Resources\Anatomy;

use App\Services\Anatomy\Graph\GraphEdge;
use App\Services\Anatomy\Graph\GraphNode;
use App\Services\Anatomy\Graph\RelationGraph;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors RelationGraphDto in resources/js/types/graph.ts. The DTO is
 * already translated by AnatomyGraphService.
 *
 * @property RelationGraph $resource
 */
final class RelationGraphResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $graph = $this->resource;

        return [
            'root' => [
                'id' => $graph->root->id,
                'name' => $graph->root->name,
                'organSlug' => $graph->root->organSlug,
            ],
            'nodes' => array_map(static fn (GraphNode $node): array => [
                'id' => $node->id,
                'name' => $node->name,
                'organSlug' => $node->organSlug,
                'kind' => $node->kind,
            ], $graph->nodes),
            'edges' => array_map(static fn (GraphEdge $edge): array => [
                'from' => $edge->from,
                'to' => $edge->to,
                'type' => $edge->type,
                'label' => $edge->label,
            ], $graph->edges),
        ];
    }
}

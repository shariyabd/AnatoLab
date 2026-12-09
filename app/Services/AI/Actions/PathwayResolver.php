<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Models\Organ;

/**
 * Turns a named pathway into the structure ids a `trace` action draws through.
 *
 * The seam between handover 21 and the knowledge graph (handover 20): bound to
 * NullPathwayResolver here, so `trace{pathwaySlug}` is dropped until handover
 * 22 binds the graph-backed resolver (final PRD program §8.1).
 */
interface PathwayResolver
{
    /**
     * @return list<int|string>|null the ordered structure ids, or null when
     *                               the pathway is unknown for this organ
     */
    public function structureIdsFor(string $pathwaySlug, ?Organ $organ): ?array;
}

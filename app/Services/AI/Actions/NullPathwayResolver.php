<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Models\Organ;

/**
 * No pathway data yet: every slug is unknown, so the validator drops
 * `trace{pathwaySlug}` rather than guessing a route.
 */
final class NullPathwayResolver implements PathwayResolver
{
    public function structureIdsFor(string $pathwaySlug, ?Organ $organ): ?array
    {
        return null;
    }
}

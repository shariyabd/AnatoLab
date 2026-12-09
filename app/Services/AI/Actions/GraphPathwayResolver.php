<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Models\Organ;
use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\Graph\PathwayData;

/**
 * `trace{pathwaySlug}` through the knowledge graph (handover 22, over
 * handover 20's AnatomyGraphService).
 *
 * Returns the pathway's structure steps in authored order. Whole-organ steps
 * have no structure to draw and are skipped; with an organ given, only steps
 * on that organ are kept, because a trace is drawn on the one model on screen.
 * TutorActionValidator still holds every id to the organ's published
 * structures — this class narrows, it never vouches.
 */
final class GraphPathwayResolver implements PathwayResolver
{
    /** Pathway structure order does not depend on language. */
    private const LOCALE = 'en';

    public function __construct(private readonly AnatomyGraphService $graph) {}

    public function structureIdsFor(string $pathwaySlug, ?Organ $organ): ?array
    {
        $pathway = $this->graph->pathway($pathwaySlug, self::LOCALE);

        if (! $pathway instanceof PathwayData) {
            return null;
        }

        $ids = [];

        foreach ($pathway->steps as $step) {
            if ($step->structureId === null) {
                continue;
            }

            if ($organ instanceof Organ && $step->organSlug !== $organ->slug) {
                continue;
            }

            $ids[] = $step->structureId;
        }

        return $ids === [] ? null : $ids;
    }
}

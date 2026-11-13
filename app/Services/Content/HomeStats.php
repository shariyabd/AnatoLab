<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The numbers on the landing page: the stats strip (organs, structures,
 * questions, lessons) and the handover 19 capability cards (body systems,
 * organs that tell their own story, illustrated conditions, and how many
 * published organs carry a Bangla name).
 *
 * Counts of what a student can actually reach — published rows only — so the
 * page never advertises a draft.
 */
final readonly class HomeStats
{
    public function __construct(
        public int $organs,
        public int $structures,
        public int $questions,
        public int $lessons,
        public int $systems = 0,
        public int $stories = 0,
        public int $conditions = 0,
        public int $banglaOrgans = 0,
    ) {}
}

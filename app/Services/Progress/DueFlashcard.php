<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Models\FlashcardCard;
use App\Models\Organ;

/**
 * One card ready for review, with everything the review screen draws.
 *
 * `organ` is the cached, published organ graph (App\Services\Anatomy\
 * AnatomyService) so the viewer can load the model and focus the structure.
 * `intervals` is the scheduler's own preview of every grade, in seconds, so
 * the "Good · 6d" hint under each button is the server's rule and never a
 * second copy of SM-2 in TypeScript.
 */
final readonly class DueFlashcard
{
    /**
     * @param  array<string, int>  $intervals  grade value → seconds until due
     */
    public function __construct(
        public FlashcardCard $card,
        public Organ $organ,
        public array $intervals,
    ) {}
}

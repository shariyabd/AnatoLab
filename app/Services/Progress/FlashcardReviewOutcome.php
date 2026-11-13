<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Models\Achievement;
use App\Models\FlashcardCard;

/**
 * What grading one card changed: its new schedule, and the student's XP.
 *
 * `xpAwarded` is the difference between two recomputed ledgers, never an
 * increment (App\Services\Progress\GamificationService), so it is exactly what
 * the session summary should add up.
 */
final readonly class FlashcardReviewOutcome
{
    /**
     * @param  list<Achievement>  $newlyEarned
     */
    public function __construct(
        public FlashcardCard $card,
        public int $xpAwarded,
        public int $xp,
        public int $level,
        public int $streakDays,
        public array $newlyEarned,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Models\AnatomicalStructure;

/**
 * One structure the student is weakest on, for the dashboard's "weak spots"
 * list and its Review / Explore / Ask-tutor actions.
 */
final readonly class WeakStructure
{
    public function __construct(
        public AnatomicalStructure $structure,
        /** 0–100, from `learning_mastery`. */
        public float $score,
        public int $attempts,
        public int $correctAttempts,
        public bool $inDeck,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Services\Progress;

use Carbon\CarbonImmutable;

/**
 * One card's SM-2 state, before or after a review.
 *
 * A value, not a model: Sm2Scheduler is pure and never sees Eloquent, which is
 * what lets its tests be a table of grades and expected intervals rather than
 * a database fixture — the same split MasteryCalculator / MasteryService use.
 */
final readonly class FlashcardSchedule
{
    public function __construct(
        public float $ease,
        public int $intervalDays,
        public int $repetitions,
        public int $lapses,
        public CarbonImmutable $dueAt,
    ) {}

    /** How long from `$from` until this schedule is due, in whole seconds (never negative). */
    public function secondsFrom(CarbonImmutable $from): int
    {
        return max(0, (int) round($from->diffInSeconds($this->dueAt, absolute: false)));
    }
}

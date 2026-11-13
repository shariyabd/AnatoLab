<?php

declare(strict_types=1);

namespace App\Services\Progress;

use Carbon\CarbonImmutable;

/**
 * The flashcard deck at a glance: the dashboard card and the review page's
 * "All caught up" state (contract C4, plus `nextDueAt`).
 */
final readonly class FlashcardStats
{
    public function __construct(
        public int $due,
        public int $total,
        public int $reviewedToday,
        /** The earliest card not yet due; null when nothing is scheduled. */
        public ?CarbonImmutable $nextDueAt,
    ) {}
}

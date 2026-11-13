<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Models\Achievement;
use Carbon\CarbonImmutable;

/**
 * One badge in the catalogue, as one student stands against it.
 *
 * Carries progress as two numbers — "12 of 50 reviews" — and never the raw
 * `criteria` JSON: the page shows how far along the student is, not the rule
 * the server evaluates (App\Http\Resources\Progress\AchievementResource).
 *
 * `target` is null when the criterion cannot be evaluated (an admin typo, an
 * organ slug that no longer exists). Such a badge is shown locked with no bar
 * rather than with a nonsensical "0 of ∞".
 */
final readonly class AchievementStatus
{
    public function __construct(
        public Achievement $achievement,
        public ?CarbonImmutable $earnedAt,
        public float $current,
        public ?float $target,
    ) {}

    public function earned(): bool
    {
        return $this->earnedAt !== null;
    }

    /** 0–100; 100 once earned, whatever the numbers say now (a streak can lapse). */
    public function percent(): int
    {
        if ($this->earned()) {
            return 100;
        }

        if ($this->target === null || $this->target <= 0) {
            return 0;
        }

        return (int) max(0, min(100, floor(100 * $this->current / $this->target)));
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\FlashcardGrade;
use Carbon\CarbonImmutable;

/**
 * SM-2 spaced-repetition scheduling (contract C4), and nothing else.
 *
 * **Pure.** No database, no clock, no user: the review moment is an argument.
 * That is what makes every rule below a row in a unit test
 * (tests/Unit/Progress/Sm2SchedulerTest.php).
 *
 * The classic SuperMemo-2 rules, with the three adjustments every modern
 * implementation makes so four buttons mean four different things:
 *
 *   again  lapse — repetitions reset to 0, interval 0, due again in 10 minutes,
 *          ease −0.20
 *   hard   passes — first 1 day, second 3 days, then interval × 1.2;
 *          ease −0.15
 *   good   passes — first 1 day, second 6 days, then interval × ease;
 *          ease unchanged (SM-2's q = 4 leaves EF where it is)
 *   easy   passes — first 4 days, second 6 days × 1.3, then interval × ease × 1.3;
 *          ease +0.15
 *
 * Ease never falls below 1.3 (SM-2's floor: below it a card would be shown so
 * often it stops being spaced) and is capped at 3.5 so one lucky streak of
 * "easy" does not push a card out of sight for a year.
 *
 * A passing grade never shortens the interval, and "good"/"easy" always grow
 * it by at least a day — rounding a small interval × 1.2 would otherwise keep
 * a card on a one-day loop forever.
 */
final class Sm2Scheduler
{
    public const DEFAULT_EASE = 2.5;

    public const MIN_EASE = 1.3;

    public const MAX_EASE = 3.5;

    /** Relearning step after a lapse. */
    public const AGAIN_DELAY_MINUTES = 10;

    public const HARD_MULTIPLIER = 1.2;

    public const EASY_BONUS = 1.3;

    /** A card that has never been reviewed. */
    public function initial(CarbonImmutable $dueAt): FlashcardSchedule
    {
        return new FlashcardSchedule(
            ease: self::DEFAULT_EASE,
            intervalDays: 0,
            repetitions: 0,
            lapses: 0,
            dueAt: $dueAt,
        );
    }

    public function review(FlashcardSchedule $current, FlashcardGrade $grade, CarbonImmutable $at): FlashcardSchedule
    {
        if ($grade === FlashcardGrade::Again) {
            return new FlashcardSchedule(
                ease: $this->clampEase($current->ease - 0.2),
                intervalDays: 0,
                repetitions: 0,
                lapses: $current->lapses + 1,
                dueAt: $at->addMinutes(self::AGAIN_DELAY_MINUTES),
            );
        }

        $ease = $this->clampEase(match ($grade) {
            FlashcardGrade::Hard => $current->ease - 0.15,
            FlashcardGrade::Easy => $current->ease + 0.15,
            default => $current->ease,
        });

        $interval = $this->nextInterval($current, $grade);

        return new FlashcardSchedule(
            ease: $ease,
            intervalDays: $interval,
            repetitions: $current->repetitions + 1,
            lapses: $current->lapses,
            dueAt: $at->addDays($interval),
        );
    }

    /**
     * Every grade's outcome from the same state — the preview under each button.
     *
     * @return array<string, FlashcardSchedule> grade value → schedule
     */
    public function preview(FlashcardSchedule $current, CarbonImmutable $at): array
    {
        $outcomes = [];

        foreach (FlashcardGrade::cases() as $grade) {
            $outcomes[$grade->value] = $this->review($current, $grade, $at);
        }

        return $outcomes;
    }

    private function nextInterval(FlashcardSchedule $current, FlashcardGrade $grade): int
    {
        $previous = max(0, $current->intervalDays);

        $interval = match ($current->repetitions) {
            0 => match ($grade) {
                FlashcardGrade::Easy => 4,
                default => 1,
            },
            1 => match ($grade) {
                FlashcardGrade::Hard => 3,
                FlashcardGrade::Easy => (int) round(6 * self::EASY_BONUS),
                default => 6,
            },
            default => match ($grade) {
                FlashcardGrade::Hard => (int) round($previous * self::HARD_MULTIPLIER),
                FlashcardGrade::Easy => (int) round($previous * $current->ease * self::EASY_BONUS),
                default => (int) round($previous * $current->ease),
            },
        };

        $floor = match ($grade) {
            FlashcardGrade::Hard => max(1, $previous),
            default => $previous + 1,
        };

        return max($interval, $floor);
    }

    private function clampEase(float $ease): float
    {
        return round(max(self::MIN_EASE, min(self::MAX_EASE, $ease)), 2);
    }
}

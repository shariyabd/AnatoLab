<?php

declare(strict_types=1);

namespace App\Services\Progress;

/**
 * The dashboard's second tier (handover 18): charts, weak spots, the full
 * badge catalogue and the flashcard deck.
 *
 * Separate from ProgressSummary so the page can defer it — the hero and KPI
 * row paint from the summary while these heavier reads load behind a skeleton
 * — and so `GET /api/v1/progress` keeps its shape.
 */
final readonly class DashboardInsights
{
    /**
     * @param  list<array{date: string, count: int}>  $activity  oldest first, Monday-aligned
     * @param  list<array{date: string, attempts: int, correct: int}>  $accuracy  oldest first
     * @param  list<WeakStructure>  $weakStructures  weakest first
     * @param  list<AchievementStatus>  $achievements
     */
    public function __construct(
        public array $activity,
        public array $accuracy,
        public array $weakStructures,
        public array $achievements,
        public FlashcardStats $flashcards,
    ) {}
}

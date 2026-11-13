<?php

declare(strict_types=1);

namespace App\Services\Progress;

/**
 * Everything the badge criteria are evaluated against, gathered once.
 *
 * A student may hold a dozen badges and the catalogue will grow; without this,
 * each criterion would issue its own query and awarding would be N queries per
 * attempt, on a queue, per student. Gathered once, the whole evaluation is a
 * handful of array lookups (App\Services\Progress\GamificationService).
 *
 * Nothing in here is client-assertable beyond "I looked at this". Mastery comes
 * from `learning_mastery`, lessons from `lesson_progress`, flashcard reviews
 * from server-written `flashcard_reviewed` events, exam verdicts and
 * certificates from the rows AssessmentSessionService grades and issues, and
 * the explored organ and structure sets from `organ_viewed` /
 * `structure_selected` events — which the browser does report, but which award nothing on their own beyond "you opened
 * this", exactly the claim a browser is entitled to make
 * (App\Enums\LearningEventType).
 */
final readonly class AchievementLedger
{
    /**
     * @param  array<string, float>  $masteryByTopic  "topic_type:topic_id" → score
     * @param  list<int>  $exploredOrganIds
     * @param  list<int>  $publishedOrganIds
     */
    public function __construct(
        public array $masteryByTopic,
        public int $structuresIdentified,
        public int $lessonsCompleted,
        public array $exploredOrganIds,
        public int $streakDays,
        public int $structuresExplored = 0,
        public array $publishedOrganIds = [],
        public int $flashcardReviews = 0,
        public int $examsPassed = 0,
        public int $perfectExams = 0,
        public int $certificatesEarned = 0,
    ) {}
}

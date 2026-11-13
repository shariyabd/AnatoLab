<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * The closed set of rules `achievements.criteria` may express (PRD §16).
 *
 * Badges are content — a row in `achievements` — but the rules they are
 * evaluated against are code, and this enum is the boundary between the two.
 * A seeded criterion naming a `type` outside this list evaluates to "not
 * earned" rather than throwing: an admin typo in Handover 13's editor must not
 * take a student's dashboard down.
 *
 * Each case documents the payload it reads. Every one of them is a count or a
 * threshold over data the student cannot assert about themselves — mastery,
 * correct attempts, completed lessons, `organ_viewed` events — so a badge
 * cannot be manufactured from the browser (see App\Enums\LearningEventType).
 */
enum AchievementCriterion: string
{
    use TranslatesLabel;

    /**
     * `{"type":"mastery_at_least","topic_type":"system","slug":"respiratory","score":70}`
     *
     * Mastery of one named topic reaches a score. `topic_type` is a
     * TopicType value; `slug` addresses the organ or body system by slug,
     * never by id, so the criterion survives a reseed.
     */
    case MasteryAtLeast = 'mastery_at_least';

    /**
     * `{"type":"organ_explored","slug":"heart"}`
     *
     * The student has opened one named organ in the viewer at least once.
     */
    case OrganExplored = 'organ_explored';

    /**
     * `{"type":"structures_identified","count":10}`
     *
     * Distinct structures the student has correctly identified — counted over
     * structures, not attempts, so drilling one structure ten times earns
     * nothing. The same principle as the unweighted rollup
     * (docs/architecture.md §10).
     */
    case StructuresIdentified = 'structures_identified';

    /** `{"type":"lessons_completed","count":3}` */
    case LessonsCompleted = 'lessons_completed';

    /** `{"type":"streak_days","days":3}` */
    case StreakDays = 'streak_days';

    /**
     * `{"type":"structures_explored","count":1}`
     *
     * Distinct structures the student has opened in the viewer
     * (`structure_selected` events). Like `organ_explored`, a claim the browser
     * is entitled to make — "I looked at this" — and nothing more.
     */
    case StructuresExplored = 'structures_explored';

    /**
     * `{"type":"all_organs_explored"}`
     *
     * Every currently published organ has been opened at least once. Evaluated
     * against the published set at the time, so publishing a new organ raises
     * the bar for those who have not earned it yet and takes nothing away from
     * those who have.
     */
    case AllOrgansExplored = 'all_organs_explored';

    /**
     * `{"type":"flashcard_reviews","count":50}`
     *
     * Flashcard reviews graded, counted from server-written
     * `flashcard_reviewed` events (handover 18, C4).
     */
    case FlashcardReviews = 'flashcard_reviews';

    /**
     * `{"type":"exams_passed","count":1}`
     *
     * Exam-mode assessment sessions the student has passed (handover 18, C2).
     * The verdict is written once, server-side, when the paper is graded.
     */
    case ExamsPassed = 'exams_passed';

    /**
     * `{"type":"perfect_exams","count":1}`
     *
     * Exam-mode sessions finished with every question right (100 %).
     */
    case PerfectExams = 'perfect_exams';

    /**
     * `{"type":"certificates_earned","count":1}`
     *
     * Certificates issued to the student — only AssessmentSessionService
     * issues one, for a passed exam of ten or more questions.
     */
    case CertificatesEarned = 'certificates_earned';

    public static function tryFromCriteria(mixed $criteria): ?self
    {
        if (! is_array($criteria)) {
            return null;
        }

        $type = $criteria['type'] ?? null;

        return is_string($type) ? self::tryFrom($type) : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\AchievementCriterion;
use App\Enums\AssessmentMode;
use App\Enums\LearningEventType;
use App\Enums\TopicType;
use App\Models\Achievement;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\Certificate;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * XP, levels, badges and streaks (PRD §16).
 *
 * Reinforcement, not competition: there is no leaderboard here and no method
 * that compares one student to another, which PRD §16 asks for explicitly.
 * Everything is a statement about one student's own history.
 *
 * **Everything is recomputed, nothing is incremented.** XP is derived from the
 * ledger — correct answers, completed lessons, badges held — every time the
 * job runs, so a retried job, a double dispatch, or a job that ran twice
 * because a queue worker died mid-ack cannot inflate a score. An `xp += 10`
 * anywhere in this class would make all three of those a bug that is invisible
 * until a student notices they are level 40.
 *
 * Badges are awarded through UNIQUE(user_id, achievement_id) rather than by
 * checking first: the criteria are re-evaluated on every run and the insert
 * either lands once or not at all.
 *
 * Takes the `User` as an argument and reads no request state (invariant 1).
 */
final class GamificationService
{
    /** A correct answer, unaided. */
    public const XP_PER_CORRECT = 10;

    /** A correct answer with the hint open. Still progress, worth less. */
    public const XP_PER_CORRECT_WITH_HINT = 5;

    public const XP_PER_LESSON = 50;

    public const XP_PER_ACHIEVEMENT = 25;

    /**
     * One graded flashcard review (handover 18, C4). Deliberately small: a
     * review is self-graded recall, not an assessed answer, so it is worth a
     * fifth of a correct quiz answer — enough to reward a daily habit, too
     * little to make clicking "again" a way to level up.
     */
    public const XP_PER_FLASHCARD_REVIEW = 2;

    /**
     * Level `n` begins at `100 × (n − 1)²` XP, so each level costs more than
     * the last: level 2 at 100, level 5 at 1,600, level 10 at 8,100. A linear
     * curve would have a diligent student at level 90 by the end of a term,
     * which says nothing.
     */
    public const XP_PER_LEVEL_BASE = 100;

    /**
     * How far back a streak is counted.
     *
     * A bound on the read, not a cap on the achievement: the log is unbounded
     * and a streak is displayed as a small number of days. Nothing in PRD §16
     * distinguishes a 90-day streak from a 60-day one.
     */
    public const STREAK_WINDOW_DAYS = 90;

    /**
     * Award anything newly earned, then recompute XP and level.
     *
     * In that order: a badge is worth XP, so awarding after the recompute
     * would leave the student a level behind until the next attempt.
     */
    public function sync(User $student, CarbonImmutable $asOf): GamificationSummary
    {
        $newlyEarned = $this->awardAchievements($student, $asOf);

        $xp = $this->calculateXp($student);
        $level = $this->levelFor($xp);

        // Assigned rather than mass-assigned: neither column is fillable on
        // App\Models\User, and both are derived here from data the student
        // cannot assert about themselves.
        $student->xp = $xp;
        $student->level = $level;
        $student->save();

        return $this->summarise($student, $asOf, $newlyEarned);
    }

    /**
     * Read the current state without changing it — the dashboard's path.
     *
     * @param  list<Achievement>  $newlyEarned
     */
    public function summarise(User $student, CarbonImmutable $asOf, array $newlyEarned = []): GamificationSummary
    {
        $xp = $student->xp;
        $level = $this->levelFor($xp);

        /** @var list<Achievement> $earned */
        $earned = UserAchievement::query()
            ->forUser($student)
            ->with('achievement')
            ->orderByDesc('earned_at')
            ->get()
            ->map(static fn (UserAchievement $row): Achievement => $row->achievement)
            ->all();

        return new GamificationSummary(
            xp: $xp,
            level: $level,
            xpIntoLevel: $xp - $this->xpAtLevel($level),
            xpForLevel: $this->xpAtLevel($level + 1) - $this->xpAtLevel($level),
            streakDays: $this->streakDays($student, $asOf),
            earned: $earned,
            newlyEarned: $newlyEarned,
        );
    }

    /**
     * Consecutive days with at least one recorded event, ending today.
     *
     * "Ending today or yesterday": a student who worked yesterday and has not
     * opened the app yet today still has their streak. Breaking it at midnight
     * would punish a timezone rather than a lapse.
     */
    public function streakDays(User $student, CarbonImmutable $asOf): int
    {
        $days = LearningEvent::query()
            ->forUser($student)
            ->where('occurred_at', '>=', $asOf->subDays(self::STREAK_WINDOW_DAYS))
            ->orderByDesc('occurred_at')
            ->pluck('occurred_at')
            ->map(static fn (mixed $at): string => CarbonImmutable::parse((string) $at)->toDateString())
            ->unique()
            ->values()
            ->all();

        if ($days === []) {
            return 0;
        }

        $today = $asOf->toDateString();
        $yesterday = $asOf->subDay()->toDateString();

        if ($days[0] !== $today && $days[0] !== $yesterday) {
            return 0;
        }

        $streak = 1;
        $cursor = CarbonImmutable::parse($days[0]);

        foreach (array_slice($days, 1) as $day) {
            if ($day !== $cursor->subDay()->toDateString()) {
                break;
            }

            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * The whole XP ledger, recomputed from scratch. See the class docblock.
     */
    public function calculateXp(User $student): int
    {
        $unaided = Attempt::query()
            ->forUser($student)
            ->where('is_correct', true)
            ->where('hint_used', false)
            ->count();

        $hinted = Attempt::query()
            ->forUser($student)
            ->where('is_correct', true)
            ->where('hint_used', true)
            ->count();

        // `lesson_progress` is read, never written (batch D ownership).
        $lessons = LessonProgress::query()
            ->where('user_id', $student->getKey())
            ->completed()
            ->count();

        $badges = UserAchievement::query()->forUser($student)->count();

        return $unaided * self::XP_PER_CORRECT
            + $this->flashcardReviews($student) * self::XP_PER_FLASHCARD_REVIEW
            + $hinted * self::XP_PER_CORRECT_WITH_HINT
            + $lessons * self::XP_PER_LESSON
            + $badges * self::XP_PER_ACHIEVEMENT;
    }

    public function levelFor(int $xp): int
    {
        return (int) floor(sqrt(max(0, $xp) / self::XP_PER_LEVEL_BASE)) + 1;
    }

    /** Total XP at which `$level` begins. */
    public function xpAtLevel(int $level): int
    {
        return self::XP_PER_LEVEL_BASE * (max(1, $level) - 1) ** 2;
    }

    /**
     * Every badge in the catalogue, earned or not, with progress toward it.
     *
     * The dashboard's achievements grid (handover 18). Earned badges carry the
     * moment they were earned; locked ones carry "current of target" so the
     * student can see how far there is to go — two numbers, never the rule
     * itself (App\Services\Progress\AchievementStatus).
     *
     * Earned first (newest first), then locked by how close they are.
     *
     * @return list<AchievementStatus>
     */
    public function catalogue(User $student, CarbonImmutable $asOf): array
    {
        $catalogue = Achievement::query()->orderBy('id')->get();

        if ($catalogue->isEmpty()) {
            return [];
        }

        $earnedAt = [];

        foreach (UserAchievement::query()->forUser($student)->get() as $row) {
            $earnedAt[(int) $row->achievement_id] = CarbonImmutable::instance($row->earned_at);
        }

        $ledger = $this->ledger($student, $asOf);
        $statuses = [];

        foreach ($catalogue as $achievement) {
            $progress = $this->progressFor($achievement, $ledger);

            $statuses[] = new AchievementStatus(
                achievement: $achievement,
                earnedAt: $earnedAt[(int) $achievement->getKey()] ?? null,
                current: $progress === null ? 0.0 : $progress[0],
                target: $progress === null ? null : $progress[1],
            );
        }

        usort($statuses, static function (AchievementStatus $a, AchievementStatus $b): int {
            if ($a->earned() !== $b->earned()) {
                return $a->earned() ? -1 : 1;
            }

            if ($a->earnedAt !== null && $b->earnedAt !== null) {
                return $b->earnedAt->getTimestamp() <=> $a->earnedAt->getTimestamp();
            }

            return $b->percent() <=> $a->percent();
        });

        return $statuses;
    }

    /**
     * Evaluate every criterion and insert what is newly met.
     *
     * @return list<Achievement>
     */
    private function awardAchievements(User $student, CarbonImmutable $asOf): array
    {
        $catalogue = Achievement::query()->orderBy('id')->get();

        if ($catalogue->isEmpty()) {
            return [];
        }

        $held = array_map(intval(...), UserAchievement::query()
            ->forUser($student)
            ->pluck('achievement_id')
            ->all());

        $ledger = $this->ledger($student, $asOf);

        $awarded = [];

        foreach ($catalogue as $achievement) {
            if (in_array((int) $achievement->getKey(), $held, strict: true)) {
                continue;
            }

            if (! $this->isEarned($achievement, $ledger)) {
                continue;
            }

            UserAchievement::query()->create([
                'user_id' => (int) $student->getKey(),
                'achievement_id' => (int) $achievement->getKey(),
                'earned_at' => $asOf,
            ]);

            $awarded[] = $achievement;
        }

        return $awarded;
    }

    private function ledger(User $student, CarbonImmutable $asOf): AchievementLedger
    {
        return new AchievementLedger(
            masteryByTopic: $this->masteryIndex($student),
            structuresIdentified: LearningMastery::query()
                ->forUser($student)
                ->ofType(TopicType::Structure)
                ->where('correct_attempts', '>', 0)
                ->count(),
            lessonsCompleted: LessonProgress::query()
                ->where('user_id', $student->getKey())
                ->completed()
                ->count(),
            exploredOrganIds: $this->exploredOrganIds($student),
            streakDays: $this->streakDays($student, $asOf),
            structuresExplored: LearningEvent::query()
                ->forUser($student)
                ->ofType(LearningEventType::StructureSelected)
                ->where('context_type', 'structure')
                ->whereNotNull('context_id')
                ->distinct()
                ->count('context_id'),
            publishedOrganIds: Organ::query()
                ->published()
                ->pluck('id')
                ->map(intval(...))
                ->values()
                ->all(),
            flashcardReviews: $this->flashcardReviews($student),
            examsPassed: $this->finishedExams($student)->where('passed', true)->count(),
            perfectExams: $this->finishedExams($student)
                ->whereColumn('score', 'max_score')
                ->where('max_score', '>', 0)
                ->count(),
            certificatesEarned: Certificate::query()->where('user_id', $student->getKey())->count(),
        );
    }

    /**
     * An unrecognised criterion is never earned, and never throws.
     *
     * Handover 13 will let an admin edit `criteria` as JSON. A typo there must
     * cost a badge nobody can win, not a 500 on every student's dashboard.
     */
    private function isEarned(Achievement $achievement, AchievementLedger $ledger): bool
    {
        $progress = $this->progressFor($achievement, $ledger);

        return $progress !== null && $progress[0] >= $progress[1];
    }

    /**
     * [current, target] for one badge, or null when it cannot be evaluated.
     *
     * Null is the fail-closed answer: a malformed or dangling criterion is
     * never earned and shows no progress bar.
     *
     * @return array{0: float, 1: float}|null
     */
    private function progressFor(Achievement $achievement, AchievementLedger $ledger): ?array
    {
        $criteria = $achievement->criteria;
        $criterion = AchievementCriterion::tryFromCriteria($criteria);

        if ($criterion === null) {
            return null;
        }

        return match ($criterion) {
            AchievementCriterion::MasteryAtLeast => $this->masteryProgress($criteria, $ledger),
            AchievementCriterion::OrganExplored => $this->organExploredProgress($criteria, $ledger),
            AchievementCriterion::StructuresIdentified => $this->countProgress(
                $ledger->structuresIdentified,
                $criteria,
                'count',
            ),
            AchievementCriterion::LessonsCompleted => $this->countProgress($ledger->lessonsCompleted, $criteria, 'count'),
            AchievementCriterion::StreakDays => $this->countProgress($ledger->streakDays, $criteria, 'days'),
            AchievementCriterion::StructuresExplored => $this->countProgress(
                $ledger->structuresExplored,
                $criteria,
                'count',
            ),
            AchievementCriterion::AllOrgansExplored => $ledger->publishedOrganIds === []
                ? null
                : [
                    (float) count(array_intersect($ledger->publishedOrganIds, $ledger->exploredOrganIds)),
                    (float) count($ledger->publishedOrganIds),
                ],
            AchievementCriterion::FlashcardReviews => $this->countProgress($ledger->flashcardReviews, $criteria, 'count'),
            AchievementCriterion::ExamsPassed => $this->countProgress($ledger->examsPassed, $criteria, 'count'),
            AchievementCriterion::PerfectExams => $this->countProgress($ledger->perfectExams, $criteria, 'count'),
            AchievementCriterion::CertificatesEarned => $this->countProgress($ledger->certificatesEarned, $criteria, 'count'),
        };
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @return array{0: float, 1: float}|null
     */
    private function countProgress(int $current, array $criteria, string $key): ?array
    {
        $value = $criteria[$key] ?? null;

        // Missing or malformed → unevaluable, never "0 of 0 = earned".
        if (! is_numeric($value) || (int) $value < 1) {
            return null;
        }

        return [(float) $current, (float) (int) $value];
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @return array{0: float, 1: float}|null
     */
    private function masteryProgress(array $criteria, AchievementLedger $ledger): ?array
    {
        $type = is_string($criteria['topic_type'] ?? null)
            ? TopicType::tryFrom($criteria['topic_type'])
            : null;

        $slug = is_string($criteria['slug'] ?? null) ? $criteria['slug'] : null;
        $threshold = $criteria['score'] ?? null;

        // Structure slugs are unique per organ, not globally
        // (database/seeders/AnatomySeeder.php), so they cannot address a topic
        // on their own. A structure-scoped badge would need an organ too, and
        // no seeded badge asks for one. A missing or malformed threshold fails
        // closed: an admin typo must not hand the badge to everybody.
        if ($slug === null
            || ! is_numeric($threshold)
            || ! in_array($type, [TopicType::Organ, TopicType::System], strict: true)) {
            return null;
        }

        $topicId = $type === TopicType::Organ
            ? Organ::query()->where('slug', $slug)->value('id')
            : BodySystem::query()->where('slug', $slug)->value('id');

        if ($topicId === null) {
            return null;
        }

        return [$ledger->masteryByTopic["{$type->value}:{$topicId}"] ?? 0.0, (float) $threshold];
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @return array{0: float, 1: float}|null
     */
    private function organExploredProgress(array $criteria, AchievementLedger $ledger): ?array
    {
        $slug = is_string($criteria['slug'] ?? null) ? $criteria['slug'] : null;

        if ($slug === null) {
            return null;
        }

        $organId = Organ::query()->where('slug', $slug)->value('id');

        if ($organId === null) {
            return null;
        }

        return [in_array((int) $organId, $ledger->exploredOrganIds, strict: true) ? 1.0 : 0.0, 1.0];
    }

    /**
     * Graded exam-mode sessions (submitted or auto-submitted on expiry): the
     * score columns are written once, at grading, and never by the client.
     *
     * @return Builder<AssessmentSession>
     */
    private function finishedExams(User $student): Builder
    {
        return AssessmentSession::query()
            ->where('user_id', $student->getKey())
            ->where('mode', AssessmentMode::Exam)
            ->whereNotNull('submitted_at');
    }

    private function flashcardReviews(User $student): int
    {
        return LearningEvent::query()
            ->forUser($student)
            ->ofType(LearningEventType::FlashcardReviewed)
            ->count();
    }

    /**
     * "topic_type:topic_id" → score, so a criterion is one array lookup.
     *
     * @return array<string, float>
     */
    private function masteryIndex(User $student): array
    {
        $index = [];

        foreach (LearningMastery::query()->forUser($student)->get() as $row) {
            $index["{$row->topic_type->value}:{$row->topic_id}"] = $row->score();
        }

        return $index;
    }

    /**
     * @return list<int>
     */
    private function exploredOrganIds(User $student): array
    {
        return LearningEvent::query()
            ->forUser($student)
            ->ofType(LearningEventType::OrganViewed)
            ->where('context_type', 'organ')
            ->whereNotNull('context_id')
            ->pluck('context_id')
            ->map(intval(...))
            ->unique()
            ->values()
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\LearningEventType;
use App\Enums\OrganStatus;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use App\Support\I18n\Phrase;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Assembles the progress dashboard (PRD §18).
 *
 * **Reads only.** Nothing here computes a mastery score — every number comes
 * from `learning_mastery` rows that `RecalculateMastery` has already written
 * in a queued job. That is acceptance criterion 5 of
 * docs/handovers/10-progress-mastery.md and docs/architecture.md §10's "never
 * in the request", and it is the reason this class holds a
 * `RecommendationService` but not a `MasteryCalculator`.
 *
 * Scoped to the `User` it is handed, which the controller takes from the
 * authenticated request (invariant 1). There is no method here that can read
 * another student's progress, and none that takes a user id.
 *
 * Never cached. docs/architecture.md §11: personalised progress is not cached
 * across users, and a per-user cache would only make the number stale straight
 * after an answer.
 */
final class ProgressService
{
    /** PRD §18's "recent activity" is a glance, not a log. */
    private const ACTIVITY_LIMIT = 12;

    /** Kinds of event a run of which is one counted line, whatever their context. */
    private const ACTIVITY_COUNTED = [
        LearningEventType::QuestionAnswered,
        LearningEventType::FlashcardReviewed,
        LearningEventType::HintRequested,
        LearningEventType::AiQuestionAsked,
    ];

    /** How many events deep the feed reads, per line it shows. */
    private const ACTIVITY_WINDOW_FACTOR = 8;

    /** How many weak structures the dashboard lists. */
    public const WEAK_STRUCTURE_LIMIT = 5;

    public function __construct(
        private readonly GamificationService $gamification,
        private readonly RecommendationService $recommendations,
        private readonly AnalyticsService $analytics,
        private readonly FlashcardService $flashcards,
    ) {}

    /**
     * The dashboard's charts, weak spots, badge catalogue and deck (handover 18).
     *
     * Reads only, like everything else here.
     */
    public function insightsFor(User $student, CarbonImmutable $asOf): DashboardInsights
    {
        return new DashboardInsights(
            activity: $this->analytics->activityHeatmap($student, $asOf),
            accuracy: $this->analytics->accuracyTrend($student, $asOf),
            weakStructures: $this->weakStructures($student),
            achievements: $this->gamification->catalogue($student, $asOf),
            flashcards: $this->flashcards->stats($student, $asOf),
        );
    }

    /**
     * The structures this student is weakest on, among those attempted.
     *
     * Attempted only: a structure never tried is unknown, not weak, and the
     * list is "what to fix", not "what is left" (that is the system table's
     * job). Published structures of published organs only, so every row's
     * Explore link lands somewhere.
     *
     * @return list<WeakStructure>
     */
    public function weakStructures(User $student, int $limit = self::WEAK_STRUCTURE_LIMIT): array
    {
        $rows = LearningMastery::query()
            ->forUser($student)
            ->ofType(TopicType::Structure)
            ->where('attempts', '>', 0)
            ->orderBy('mastery_score')
            ->orderBy('topic_id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $structures = AnatomicalStructure::query()
            ->whereKey($rows->pluck('topic_id')->all())
            ->where('is_published', true)
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where(
                'status',
                OrganStatus::Published,
            ))
            ->with('organ')
            ->get()
            ->keyBy(static fn (AnatomicalStructure $structure): int => (int) $structure->getKey());

        $inDeck = FlashcardCard::query()
            ->forUser($student)
            ->whereIn('structure_id', $structures->keys()->all())
            ->pluck('structure_id')
            ->map(intval(...))
            ->all();

        $weak = [];

        foreach ($rows as $row) {
            $structure = $structures->get($row->topic_id);

            if (! $structure instanceof AnatomicalStructure) {
                continue;
            }

            $weak[] = new WeakStructure(
                structure: $structure,
                score: $row->score(),
                attempts: $row->attempts,
                correctAttempts: $row->correct_attempts,
                inDeck: in_array((int) $structure->getKey(), $inDeck, strict: true),
            );

            if (count($weak) >= $limit) {
                break;
            }
        }

        return $weak;
    }

    /**
     * @param  string  $locale  the language of the activity lines and the recommendation (handover 19)
     */
    public function summaryFor(
        User $student,
        CarbonImmutable $asOf,
        ?string $currentOrganSlug = null,
        string $locale = 'en',
    ): ProgressSummary {
        $systems = $this->systemMastery($student);

        $attempted = array_values(array_filter(
            $systems,
            static fn (SystemMastery $system): bool => $system->attempted(),
        ));

        // The mean over systems the student has actually worked in. Averaging
        // in the untouched ones would make "overall mastery" fall every time
        // an admin publishes a new body system, which is not something the
        // student did.
        $overall = $attempted === []
            ? 0.0
            : round(array_sum(array_map(
                static fn (SystemMastery $system): float => $system->score,
                $attempted,
            )) / count($attempted), 2);

        $strongest = null;
        $weakest = null;

        foreach ($attempted as $system) {
            if ($strongest === null || $system->score > $strongest->score) {
                $strongest = $system;
            }

            if ($weakest === null || $system->score < $weakest->score) {
                $weakest = $system;
            }
        }

        return new ProgressSummary(
            overallScore: $overall,
            systems: $systems,
            strongest: $strongest,
            needsPractice: $weakest,
            lessonsCompleted: LessonProgress::query()
                ->where('user_id', $student->getKey())
                ->completed()
                ->count(),
            attempts: Attempt::query()->forUser($student)->count(),
            correctAttempts: Attempt::query()->forUser($student)->where('is_correct', true)->count(),
            recentActivity: $this->recentActivity($student, $locale),
            gamification: $this->gamification->summarise($student, $asOf),
            recommendation: $this->recommendations->recommend($student, $asOf, $currentOrganSlug, $locale),
        );
    }

    /**
     * The next activity on its own, for the endpoint that asks for only that.
     *
     * A one-line delegation, and worth it: the controller depends on one
     * service rather than two, so "the dashboard's data" has a single entry
     * point and a later cache or reordering has one place to live.
     */
    public function recommendFor(
        User $student,
        CarbonImmutable $asOf,
        ?string $currentOrganSlug = null,
        string $locale = 'en',
    ): ?Recommendation {
        return $this->recommendations->recommend($student, $asOf, $currentOrganSlug, $locale);
    }

    /**
     * PRD §15's per-system table: every published system, scored.
     *
     * Every system, not only the attempted ones — a system missing from the
     * list is indistinguishable from one that does not exist, and "Nervous
     * System 0%" is the row that makes a student click it.
     *
     * Systems with no published organ are left out. They have no content
     * behind them, so a score would be a statement about nothing.
     *
     * @return list<SystemMastery>
     */
    public function systemMastery(User $student): array
    {
        /** @var Collection<int, BodySystem> $systems */
        $systems = BodySystem::query()
            // Published organs only: a system whose content is all draft has
            // nothing behind its percentage.
            // Compared against the enum rather than through Organ's own
            // `published()` scope: `whereHas` hands the closure an untyped
            // builder, and a scope call on it is unverifiable.
            ->whereHas('organs', static fn (Builder $query): Builder => $query->where(
                'status',
                OrganStatus::Published,
            ))
            ->orderBy('name')
            ->get();

        if ($systems->isEmpty()) {
            return [];
        }

        $rows = LearningMastery::query()
            ->forUser($student)
            ->ofType(TopicType::System)
            ->get()
            ->keyBy(static fn (LearningMastery $row): int => $row->topic_id);

        $result = [];

        foreach ($systems as $system) {
            $row = $rows->get((int) $system->getKey());

            $result[] = $row instanceof LearningMastery
                ? new SystemMastery(
                    system: $system,
                    score: $row->score(),
                    attempts: $row->attempts,
                    correctAttempts: $row->correct_attempts,
                    coveredStructures: $row->covered_structures,
                    totalStructures: $row->total_structures,
                    lastActivityAt: $row->last_activity_at === null
                        ? null
                        : CarbonImmutable::instance($row->last_activity_at),
                )
                : new SystemMastery(
                    system: $system,
                    score: 0.0,
                    attempts: 0,
                    correctAttempts: 0,
                    coveredStructures: 0,
                    totalStructures: 0,
                    lastActivityAt: null,
                );
        }

        return $result;
    }

    /**
     * The last few things this student did, as finished sentences.
     *
     * Context labels are resolved in three batched reads — one per context
     * table the window actually references — rather than one per row. A
     * dashboard that N+1s over an activity feed is exactly the slow demo
     * docs/engineering.md §10 warns about, and `Model::shouldBeStrict` would
     * not catch it because these are separate queries, not lazy relations.
     *
     * @return list<ActivityEntry>
     */
    private function recentActivity(User $student, string $locale): array
    {
        // Read a deeper window than is shown: a run of identical events (ten
        // answers in a row) collapses into one line, and the feed should still
        // have ACTIVITY_LIMIT lines to show afterwards.
        $events = LearningEvent::query()
            ->forUser($student)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(self::ACTIVITY_LIMIT * self::ACTIVITY_WINDOW_FACTOR)
            ->get();

        if ($events->isEmpty()) {
            return [];
        }

        $labels = $this->contextLabels($events, $locale);

        /** @var list<array{type: LearningEventType, context: ?string, at: CarbonImmutable, count: int}> $runs */
        $runs = [];

        foreach ($events as $event) {
            $context = $event->context_type === null || $event->context_id === null
                ? null
                : ($labels["{$event->context_type}:{$event->context_id}"] ?? null);

            $last = array_key_last($runs);

            // Consecutive events of one type collapse into one line: "Answered
            // 8 questions", not eight identical rows. Different contexts stay
            // separate lines, except for the kinds that are simply counted.
            if ($last !== null
                && $runs[$last]['type'] === $event->event_type
                && ($runs[$last]['context'] === $context || in_array($event->event_type, self::ACTIVITY_COUNTED, true))
            ) {
                $runs[$last]['count']++;

                continue;
            }

            if (count($runs) === self::ACTIVITY_LIMIT) {
                break;
            }

            $runs[] = [
                'type' => $event->event_type,
                'context' => $context,
                'at' => CarbonImmutable::instance($event->occurred_at),
                'count' => 1,
            ];
        }

        return array_map(
            fn (array $run): ActivityEntry => new ActivityEntry(
                type: $run['type'],
                label: $this->describe($run['type'], $run['context'], $locale, $run['count']),
                occurredAt: $run['at'],
            ),
            $runs,
        );
    }

    /**
     * "type:id" → a human name, for the contexts this window references.
     *
     * Questions are deliberately absent. A question's text is its prose, and
     * echoing it into an activity feed would put "Which chamber pumps blood
     * into the aorta?" on a page the student can screenshot next to the
     * answer they gave. The feed says "Answered a question" instead.
     *
     * @param  Collection<int, LearningEvent>  $events
     * @return array<string, string>
     */
    private function contextLabels(Collection $events, string $locale): array
    {
        $ids = ['organ' => [], 'structure' => [], 'lesson' => []];

        foreach ($events as $event) {
            if ($event->context_type !== null
                && $event->context_id !== null
                && array_key_exists($event->context_type, $ids)) {
                $ids[$event->context_type][$event->context_id] = true;
            }
        }

        $labels = [];

        // Names in the student's language: withTranslations() adds one eager
        // read per table for a non-English locale and nothing for English.
        if ($ids['organ'] !== []) {
            foreach (Organ::query()->withTranslations($locale)->whereKey(array_keys($ids['organ']))->get() as $organ) {
                $labels["organ:{$organ->getKey()}"] = (string) $organ->translated('name', $locale);
            }
        }

        if ($ids['structure'] !== []) {
            foreach (AnatomicalStructure::query()->withTranslations($locale)->whereKey(array_keys($ids['structure']))->get() as $structure) {
                $labels["structure:{$structure->getKey()}"] = (string) $structure->translated('name', $locale);
            }
        }

        if ($ids['lesson'] !== []) {
            foreach (Lesson::query()->withTranslations($locale)->whereKey(array_keys($ids['lesson']))->get() as $lesson) {
                $labels["lesson:{$lesson->getKey()}"] = (string) $lesson->translated('title', $locale);
            }
        }

        return $labels;
    }

    /**
     * One line of prose per event type.
     *
     * Reports learning outcomes rather than page views (PRD §30): "Answered a
     * question" and "Finished a lesson" are things a student did, where
     * "viewed /explore/heart" would be a thing a browser did.
     */
    private function describe(LearningEventType $type, ?string $context, string $locale, int $count = 1): string
    {
        if ($count > 1) {
            $many = match ($type) {
                LearningEventType::QuestionAnswered,
                LearningEventType::FlashcardReviewed,
                LearningEventType::HintRequested,
                LearningEventType::AiQuestionAsked => "progress.activity.many.{$type->value}",
                default => null,
            };

            if ($many !== null) {
                return Phrase::get($many, ['count' => $count], $locale);
            }

            return Phrase::get('progress.activity.repeated', [
                'line' => $this->describe($type, $context, $locale),
                'count' => $count,
            ], $locale);
        }

        $line = Phrase::get("progress.activity.one.{$type->value}", [], $locale);

        // Only the events whose context names something worth reading carry
        // it: "Opened an organ · Heart", but never a question's own text.
        $named = match ($type) {
            LearningEventType::OrganViewed,
            LearningEventType::StructureSelected,
            LearningEventType::StructureIsolated,
            LearningEventType::LessonStarted,
            LearningEventType::LessonCompleted,
            LearningEventType::FlashcardReviewed => true,
            LearningEventType::LayerChanged,
            LearningEventType::QuestionAnswered,
            LearningEventType::HintRequested,
            LearningEventType::MissionStarted,
            LearningEventType::MissionCompleted,
            LearningEventType::AiQuestionAsked,
            LearningEventType::SimulationStarted,
            LearningEventType::SimulationCompleted => false,
            // Final PRD program cases: their owning handovers decide whether
            // the context is worth naming; until then it is not shown.
            default => false,
        };

        return $named && $context !== null
            ? Phrase::get('progress.activity.with_context', ['line' => $line, 'context' => $context], $locale)
            : $line;
    }
}

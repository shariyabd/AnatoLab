<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\FlashcardGrade;
use App\Enums\LearningEventType;
use App\Enums\OrganStatus;
use App\Enums\TopicType;
use App\Jobs\RecordLearningEvents;
use App\Models\AnatomicalStructure;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\Organ;
use App\Models\User;
use App\Services\Anatomy\AnatomyService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Spaced-repetition flashcards (handover 18, contract C4).
 *
 * Reads and writes `flashcard_cards`; the scheduling arithmetic is entirely in
 * the pure Sm2Scheduler. Takes the User and the moment as arguments and reads
 * no request state (invariant 1), so every method is testable against a fixed
 * clock.
 *
 * **A card is only ever the student's own.** Every read is scoped by
 * `forUser`, and `findOwned` returns null — which the controller turns into a
 * 404 — for another student's id, so a card's existence is not confirmable by
 * guessing ids.
 *
 * **Flashcards never touch mastery.** A grade is self-reported recall, not an
 * assessed answer; mastery stays a function of graded `attempts` only
 * (docs/architecture.md §10). A review writes a `flashcard_reviewed` event and
 * is worth a little XP (GamificationService::XP_PER_FLASHCARD_REVIEW).
 */
final class FlashcardService
{
    public const DEFAULT_DUE_LIMIT = 20;

    public const MAX_DUE_LIMIT = 50;

    public const WEAK_AREAS_LIMIT = 10;

    /**
     * A card may be graded this long before it is due. Covers the gap between
     * fetching the queue and pressing a button, and nothing more: reviewing
     * far ahead would defeat the spacing and turn XP into a click count.
     */
    public const EARLY_GRACE_SECONDS = 60;

    public function __construct(
        private readonly Sm2Scheduler $scheduler,
        private readonly AnatomyService $anatomy,
        private readonly GamificationService $gamification,
    ) {}

    /**
     * Due cards, most overdue first, each with its organ and grade preview.
     *
     * Cards whose structure or organ has since been unpublished are skipped
     * rather than shown: the review screen would have no model to draw.
     *
     * @return list<DueFlashcard>
     */
    public function due(User $student, CarbonImmutable $asOf, int $limit = self::DEFAULT_DUE_LIMIT): array
    {
        $limit = max(1, min(self::MAX_DUE_LIMIT, $limit));

        $cards = $this->reviewable($student)
            ->dueBy($asOf)
            ->with('structure.organ')
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $due = [];

        foreach ($cards as $card) {
            $organ = $this->anatomy->findPublishedOrganBySlug($card->structure->organ->slug);

            if (! $organ instanceof Organ) {
                continue;
            }

            $due[] = new DueFlashcard(
                card: $card,
                organ: $organ,
                intervals: $this->intervals($card, $asOf),
            );
        }

        return $due;
    }

    public function findOwned(User $student, int $cardId): ?FlashcardCard
    {
        return FlashcardCard::query()->forUser($student)->whereKey($cardId)->first();
    }

    /**
     * Put one structure in the deck, due now. Idempotent per structure.
     *
     * The structure must already be validated as published within a published
     * organ (App\Http\Requests\Flashcards\StoreFlashcardRequest).
     *
     * @return array{0: FlashcardCard, 1: bool} the card, and whether it is new
     */
    public function add(User $student, int $structureId, CarbonImmutable $asOf): array
    {
        $card = FlashcardCard::query()->firstOrCreate(
            ['user_id' => (int) $student->getKey(), 'structure_id' => $structureId],
            $this->freshCard($asOf),
        );

        return [$card, $card->wasRecentlyCreated];
    }

    /**
     * Add up to ten of the student's weakest structures that are not yet cards.
     *
     * Weakest first by structure mastery among those actually attempted. When
     * that runs short — a new student has attempted nothing — the rest come
     * from published structures never attempted, introductory ones first:
     * "weak areas" for someone who has not started is "everything", and an
     * empty result from a button labelled "Add my weak areas" would read as
     * broken.
     *
     * @return int how many cards were added
     */
    public function addWeakAreas(User $student, CarbonImmutable $asOf, int $limit = self::WEAK_AREAS_LIMIT): int
    {
        $existing = FlashcardCard::query()
            ->forUser($student)
            ->pluck('structure_id')
            ->map(intval(...))
            ->all();

        $publishable = static fn (Builder $query): Builder => $query
            ->where('is_published', true)
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where(
                'status',
                OrganStatus::Published,
            ));

        /** @var list<int> $weakest */
        $weakest = LearningMastery::query()
            ->forUser($student)
            ->ofType(TopicType::Structure)
            ->where('attempts', '>', 0)
            ->when($existing !== [], static fn (Builder $query): Builder => $query->whereNotIn('topic_id', $existing))
            ->orderBy('mastery_score')
            ->orderBy('topic_id')
            ->pluck('topic_id')
            ->map(intval(...))
            ->all();

        $chosen = $weakest === []
            ? []
            : AnatomicalStructure::query()
                ->whereKey($weakest)
                ->where($publishable)
                ->pluck('id')
                ->map(intval(...))
                ->all();

        // Keep the mastery order, which whereKey does not preserve.
        $chosen = array_values(array_intersect($weakest, $chosen));
        $chosen = array_slice($chosen, 0, $limit);

        if (count($chosen) < $limit) {
            $attempted = LearningMastery::query()
                ->forUser($student)
                ->ofType(TopicType::Structure)
                ->pluck('topic_id')
                ->map(intval(...))
                ->all();

            $exclude = array_values(array_unique([...$existing, ...$chosen, ...$attempted]));

            $fill = AnatomicalStructure::query()
                ->where($publishable)
                ->when($exclude !== [], static fn (Builder $query): Builder => $query->whereKeyNot($exclude))
                ->orderBy('difficulty')
                ->orderBy('organ_id')
                ->orderBy('id')
                ->limit($limit - count($chosen))
                ->pluck('id')
                ->map(intval(...))
                ->all();

            $chosen = [...$chosen, ...$fill];
        }

        $added = 0;

        DB::transaction(function () use ($student, $chosen, $asOf, &$added): void {
            foreach ($chosen as $structureId) {
                [, $created] = $this->add($student, $structureId, $asOf);

                if ($created) {
                    $added++;
                }
            }
        });

        return $added;
    }

    /**
     * Grade a card, reschedule it, log the review and recompute XP.
     *
     * Returns null when the card is not due yet (beyond a minute's grace) —
     * the controller answers 409. Everything else about the card was checked
     * by `findOwned`.
     */
    public function review(
        User $student,
        FlashcardCard $card,
        FlashcardGrade $grade,
        CarbonImmutable $asOf,
    ): ?FlashcardReviewOutcome {
        if (CarbonImmutable::instance($card->due_at)->greaterThan($asOf->addSeconds(self::EARLY_GRACE_SECONDS))) {
            return null;
        }

        $before = $student->xp;

        $next = $this->scheduler->review($this->scheduleOf($card), $grade, $asOf);

        $card->ease = $next->ease;
        $card->interval_days = $next->intervalDays;
        $card->repetitions = $next->repetitions;
        $card->lapses = $next->lapses;
        $card->due_at = Carbon::instance($next->dueAt);
        $card->last_reviewed_at = Carbon::instance($asOf);
        $card->save();

        // Synchronously, through the log's one writer: the XP recompute and
        // the Flash Fluent badge just below count these rows, so the row has
        // to exist before they run (App\Jobs\RecordLearningEvents).
        RecordLearningEvents::dispatchSync((int) $student->getKey(), [
            new LearningEventData(
                type: LearningEventType::FlashcardReviewed,
                occurredAt: $asOf,
                contextType: 'structure',
                contextId: (int) $card->structure_id,
                payload: ['grade' => $grade->value],
            ),
        ]);

        $summary = $this->gamification->sync($student, $asOf);

        return new FlashcardReviewOutcome(
            card: $card,
            xpAwarded: max(0, $summary->xp - $before),
            xp: $summary->xp,
            level: $summary->level,
            streakDays: $summary->streakDays,
            newlyEarned: $summary->newlyEarned,
        );
    }

    public function stats(User $student, CarbonImmutable $asOf): FlashcardStats
    {
        $nextDue = $this->reviewable($student)
            ->where('due_at', '>', $asOf)
            ->orderBy('due_at')
            ->value('due_at');

        return new FlashcardStats(
            due: $this->reviewable($student)->dueBy($asOf)->count(),
            total: $this->reviewable($student)->count(),
            reviewedToday: LearningEvent::query()
                ->forUser($student)
                ->ofType(LearningEventType::FlashcardReviewed)
                ->whereBetween('occurred_at', [$asOf->startOfDay(), $asOf->endOfDay()])
                ->count(),
            nextDueAt: $nextDue === null ? null : CarbonImmutable::parse((string) $nextDue),
        );
    }

    /**
     * Grade value → seconds until due, for each of the four buttons.
     *
     * @return array<string, int>
     */
    public function intervals(FlashcardCard $card, CarbonImmutable $asOf): array
    {
        $preview = [];

        foreach ($this->scheduler->preview($this->scheduleOf($card), $asOf) as $grade => $schedule) {
            $preview[$grade] = $schedule->secondsFrom($asOf);
        }

        return $preview;
    }

    /**
     * The student's cards whose structure and organ are both still published.
     *
     * @return Builder<FlashcardCard>
     */
    private function reviewable(User $student): Builder
    {
        return FlashcardCard::query()
            ->forUser($student)
            ->whereHas('structure', static fn (Builder $structure): Builder => $structure
                ->where('is_published', true)
                ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where(
                    'status',
                    OrganStatus::Published,
                )));
    }

    private function scheduleOf(FlashcardCard $card): FlashcardSchedule
    {
        return new FlashcardSchedule(
            ease: (float) $card->ease,
            intervalDays: $card->interval_days,
            repetitions: $card->repetitions,
            lapses: $card->lapses,
            dueAt: CarbonImmutable::instance($card->due_at),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function freshCard(CarbonImmutable $asOf): array
    {
        $initial = $this->scheduler->initial($asOf);

        return [
            'ease' => $initial->ease,
            'interval_days' => $initial->intervalDays,
            'repetitions' => $initial->repetitions,
            'lapses' => $initial->lapses,
            'due_at' => $initial->dueAt,
        ];
    }
}

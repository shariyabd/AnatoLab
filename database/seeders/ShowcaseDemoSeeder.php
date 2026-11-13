<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\DifficultyPreference;
use App\Enums\EducationLevel;
use App\Enums\FlashcardGrade;
use App\Enums\LearningEventType;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Jobs\RecordLearningEvents;
use App\Models\AnatomicalStructure;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\Assessment\AssessmentService;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\AttemptData;
use App\Services\Assessment\SessionOptions;
use App\Services\Lessons\LessonService;
use App\Services\Progress\FlashcardService;
use App\Services\Progress\GamificationService;
use App\Services\Progress\LearningEventData;
use App\Services\Progress\MasteryService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The showcase learner (handover 18, wave 3).
 *
 * `student@anatolab.test` ("Demo Student") becomes someone who has been
 * studying for about five weeks, so every card on the dashboard, the exam
 * history, the certificate page and the review deck has something true to
 * show: completed lessons and one in progress, a few hundred answers across
 * most organs with accuracy that improves over time and two structures that
 * stay stubbornly weak, a lively twelve-week heatmap, a six-day streak ending
 * today, a flashcard deck with cards due, and three submitted sessions — a
 * practice round, an AI practice round, and a passed proctored exam with a
 * certificate and a few integrity events.
 *
 * **Through the real services, on a moving clock.** Every row is written by
 * the code that writes it in production — AssessmentService grades each
 * answer, AssessmentSessionService runs the sessions, LessonService completes
 * the lessons, FlashcardService schedules the deck, MasteryService and
 * GamificationService derive mastery, XP, level and badges — with the clock
 * set to the moment each thing "happened" (Carbon::setTestNow, restored in a
 * finally). Nothing here writes a verdict, a mastery score or an XP total by
 * hand, so the dashboard is consistent by construction.
 *
 * **Deterministic.** Every choice comes from a seeded Mt19937, and all dates
 * are relative to today. Two things are not ours to fix: certificate codes and
 * session UUIDs are random by design.
 *
 * **Idempotent.** A student who already holds a certificate has been seeded;
 * the run is skipped. Otherwise the demo student's learning state is cleared
 * first, so a database with stray QA clicks still tells one coherent story.
 *
 * Also creates `new@anatolab.test`, an account with no activity at all, for
 * demonstrating first-run onboarding.
 */
final class ShowcaseDemoSeeder extends Seeder
{
    public const STUDENT_EMAIL = 'student@anatolab.test';

    public const NEW_STUDENT_EMAIL = 'new@anatolab.test';

    private const SEED = 20_260_926;

    /** Days before today (0 = today) the student studied in earnest. */
    private const STUDY_DAYS = [
        -35, -34, -32, -31, -30, -29, -28, -27, -26, -25, -24,
        -22, -21, -19, -18, -17, -15, -14, -12, -11, -10, -9, -8, -7,
        -5, -4, -3, -2, -1, 0,
    ];

    /** Earlier, lighter days: the first weeks of poking around the models. */
    private const BROWSING_DAYS = [-80, -76, -71, -66, -61, -57, -52, -47, -44, -40, -38];

    /** Lesson slug => day it was completed. */
    private const COMPLETED_LESSONS = [
        'blood-circulation' => -34,
        'chambers-and-valves' => -30,
        'airway-to-the-lungs' => -26,
        'lobes-of-the-cerebrum' => -21,
        'heart-wall-and-pressure' => -15,
    ];

    private const IN_PROGRESS_LESSON = 'the-cardiac-cycle';

    /** Organs (by slug) whose first spatial question stays hard for this student. */
    private const WEAK_ORGANS = ['kidneys', 'lungs'];

    private Randomizer $rng;

    private CarbonImmutable $today;

    private CarbonImmutable $realNow;

    public function __construct(
        private readonly AssessmentService $assessment,
        private readonly AssessmentSessionService $sessions,
        private readonly LessonService $lessons,
        private readonly FlashcardService $flashcards,
        private readonly MasteryService $mastery,
        private readonly GamificationService $gamification,
    ) {}

    public function run(): void
    {
        $this->seedNewStudent();

        $student = User::query()->where('email', self::STUDENT_EMAIL)->first();

        if (! $student instanceof User) {
            return;
        }

        if (Certificate::query()->where('user_id', $student->getKey())->exists()) {
            return;
        }

        $this->rng = new Randomizer(new Mt19937(self::SEED));
        $this->realNow = CarbonImmutable::now();
        $this->today = $this->realNow->startOfDay();

        $previousCarbon = Carbon::getTestNow();
        $previousImmutable = CarbonImmutable::getTestNow();
        $queue = config('queue.default');

        // Mastery, events and badges are queued jobs in production; run them
        // in-process so the seeder returns with a finished student.
        config(['queue.default' => 'sync']);

        try {
            $this->reset($student);
            $this->build($student);
        } finally {
            Carbon::setTestNow($previousCarbon);
            CarbonImmutable::setTestNow($previousImmutable);
            config(['queue.default' => $queue]);
        }

        // One last pass at the real "now", so recency-weighted mastery and the
        // streak are as of the moment the seed finished.
        $student->refresh();
        $this->mastery->recalculate($student, CarbonImmutable::now());
        $this->gamification->sync($student, CarbonImmutable::now());
    }

    private function seedNewStudent(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => self::NEW_STUDENT_EMAIL],
            [
                'name' => 'Maya Patel',
                'password' => Hash::make('password'),
                'education_level' => EducationLevel::HighSchool,
                'difficulty_preference' => DifficultyPreference::Beginner,
            ],
        );

        if ($user->wasRecentlyCreated) {
            $user->role = UserRole::Student;
            $user->email_verified_at = now();
            $user->save();
        }
    }

    /**
     * Clear the demo student's learning state so the story starts clean.
     */
    private function reset(User $student): void
    {
        $id = (int) $student->getKey();

        Certificate::query()->where('user_id', $id)->delete();
        AssessmentSession::query()->where('user_id', $id)->delete();
        Attempt::query()->where('user_id', $id)->delete();
        LessonProgress::query()->where('user_id', $id)->delete();
        LearningEvent::query()->where('user_id', $id)->delete();
        LearningMastery::query()->where('user_id', $id)->delete();
        FlashcardCard::query()->where('user_id', $id)->delete();
        UserAchievement::query()->where('user_id', $id)->delete();

        $student->xp = 0;
        $student->level = 1;
        $student->save();
    }

    private function build(User $student): void
    {
        /** @var Collection<int, Organ> $organs */
        $organs = Organ::query()->published()->orderBy('id')->get();

        /** @var Collection<int, Question> $questions */
        $questions = $this->assessment->answerableQuestionsQuery()
            ->whereIn('organ_id', $organs->modelKeys())
            ->with(['options', 'correctStructure', 'organ'])
            ->orderBy('id')
            ->get();

        if ($organs->isEmpty() || $questions->isEmpty()) {
            return;
        }

        $weakQuestionIds = $this->weakQuestionIds($questions);

        foreach (self::BROWSING_DAYS as $day) {
            $this->browse($student, $organs, $day, light: true);
        }

        $last = count(self::STUDY_DAYS) - 1;

        foreach (self::STUDY_DAYS as $position => $day) {
            // 0 on the first day, 1 today: the accuracy trend climbs with it.
            $progress = $position / $last;

            // The first days of real study open the whole body, one organ a day.
            $this->browse($student, $organs, $day, light: false, first: $organs->get($position));
            $this->lessonsOn($student, $day);
            $this->answerQuestions($student, $questions, $weakQuestionIds, $day, $progress);
            $this->sessionsOn($student, $questions, $day);
            $this->flashcardsOn($student, $questions, $weakQuestionIds, $day);
            $this->closeDay($student, $day);
        }
    }

    /*
    |---------------------------------------------------------------------------
    | The clock
    |---------------------------------------------------------------------------
    */

    /**
     * A moment on `$day`, `$minutes` after the day's study session began.
     *
     * Sessions start in the early evening; today's is placed in the hour
     * before the seed runs, so nothing is dated in the future.
     */
    private function moment(int $day, int $minutes): CarbonImmutable
    {
        if ($day === 0) {
            $start = $this->realNow->subMinutes(70);
            $start = $start->lessThan($this->today) ? $this->today : $start;

            return CarbonImmutable::createFromTimestamp(
                min($start->addMinutes($minutes)->getTimestamp(), $this->realNow->subMinute()->getTimestamp()),
                $this->realNow->getTimezone(),
            );
        }

        $hour = 17 + (abs($day) % 4);

        return $this->today->addDays($day)->setTime($hour, 0)->addMinutes($minutes);
    }

    private function travelTo(CarbonImmutable $moment): void
    {
        Carbon::setTestNow(Carbon::instance($moment));
        CarbonImmutable::setTestNow($moment);
    }

    /*
    |---------------------------------------------------------------------------
    | A day of study
    |---------------------------------------------------------------------------
    */

    /**
     * Open organs and look at structures, as the 3D viewer would log it.
     *
     * `$first` is always among them: the first study days pass one organ each,
     * so the whole body is opened at least once (the Cartographer badge).
     *
     * @param  Collection<int, Organ>  $organs
     */
    private function browse(User $student, Collection $organs, int $day, bool $light, ?Organ $first = null): void
    {
        $count = $light ? $this->rng->getInt(1, 2) : $this->rng->getInt(2, 3);
        $picked = $this->pick($organs->all(), $count);

        if ($first instanceof Organ) {
            $picked = [$first, ...array_filter($picked, static fn (Organ $organ): bool => ! $organ->is($first))];
        }

        $events = [];
        $minute = 0;

        foreach ($picked as $organ) {
            $at = $this->moment($day, $minute);
            $events[] = new LearningEventData(
                type: LearningEventType::OrganViewed,
                occurredAt: $at,
                contextType: 'organ',
                contextId: (int) $organ->getKey(),
            );

            /** @var list<AnatomicalStructure> $structures */
            $structures = $organ->structures()->where('is_published', true)->orderBy('id')->get()->all();

            foreach ($this->pick($structures, $this->rng->getInt(1, $light ? 2 : 4)) as $structure) {
                $minute++;
                $events[] = new LearningEventData(
                    type: LearningEventType::StructureSelected,
                    occurredAt: $this->moment($day, $minute),
                    contextType: 'structure',
                    contextId: (int) $structure->getKey(),
                );
            }

            $minute += 2;
        }

        $this->travelTo($this->moment($day, $minute));
        RecordLearningEvents::dispatchSync((int) $student->getKey(), $events);
    }

    private function lessonsOn(User $student, int $day): void
    {
        foreach (self::COMPLETED_LESSONS as $slug => $completedOn) {
            if ($completedOn !== $day) {
                continue;
            }

            $lesson = Lesson::query()->published()->where('slug', $slug)->first();

            if (! $lesson instanceof Lesson) {
                continue;
            }

            $steps = max(1, $this->lessons->countSteps($lesson));

            for ($step = 0; $step < $steps; $step++) {
                $this->travelTo($this->moment($day, 8 + $step * 2));
                $this->lessons->recordStepProgress($student, $lesson, $step);
            }

            $this->travelTo($this->moment($day, 9 + $steps * 2));
            $this->lessons->complete($student, $lesson);
        }

        if ($day === -2) {
            $lesson = Lesson::query()->published()->where('slug', self::IN_PROGRESS_LESSON)->first();

            if ($lesson instanceof Lesson) {
                $steps = max(1, $this->lessons->countSteps($lesson));
                $reached = max(0, (int) floor($steps * 0.6) - 1);

                for ($step = 0; $step <= $reached; $step++) {
                    $this->travelTo($this->moment($day, 40 + $step * 2));
                    $this->lessons->recordStepProgress($student, $lesson, $step);
                }
            }
        }
    }

    /**
     * A round of quiz answers, graded by AssessmentService.
     *
     * The chance of a right answer climbs from about 55 % on the first day to
     * about 88 % today, except on the two weak structures, which stay near
     * 20 % and turn up often — the student keeps getting them wrong.
     *
     * @param  Collection<int, Question>  $questions
     * @param  list<int>  $weakQuestionIds
     */
    private function answerQuestions(
        User $student,
        Collection $questions,
        array $weakQuestionIds,
        int $day,
        float $progress,
    ): void {
        $count = $this->rng->getInt(7, 13);
        $chosen = $this->pick($questions->all(), $count);

        foreach ($weakQuestionIds as $weakId) {
            if ($this->chance(0.45)) {
                $weak = $questions->firstWhere('id', $weakId);

                if ($weak instanceof Question) {
                    $chosen[] = $weak;
                }
            }
        }

        foreach ($chosen as $index => $question) {
            $isWeak = in_array((int) $question->getKey(), $weakQuestionIds, true);
            $right = $this->chance($isWeak ? 0.2 : 0.55 + 0.33 * $progress);

            $this->travelTo($this->moment($day, 20 + $index * 2));
            $this->assessment->recordAttempt(
                $student,
                $question,
                $this->answerFor($question, $right),
                recalculateMastery: false,
            );
        }
    }

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function sessionsOn(User $student, Collection $questions, int $day): void
    {
        match ($day) {
            -19 => $this->practiceSession($student, $questions),
            -9 => $this->aiPracticeSession($student, $questions),
            -2 => $this->proctoredExam($student, $questions),
            default => null,
        };
    }

    /**
     * About 25 cards: six due again today, two added today and never seen,
     * the rest scheduled days ahead. 47 graded reviews in all, three short of
     * the Flash Fluent badge.
     *
     * @param  Collection<int, Question>  $questions
     * @param  list<int>  $weakQuestionIds
     */
    private function flashcardsOn(User $student, Collection $questions, array $weakQuestionIds, int $day): void
    {
        if (! in_array($day, [-9, -8, -7, -4, -3, 0], true)) {
            return;
        }

        $structureIds = $this->deckStructureIds($questions, $weakQuestionIds);
        $groupA = array_slice($structureIds, 0, 6);
        $groupB = array_slice($structureIds, 6, 17);
        $groupC = array_slice($structureIds, 23, 2);

        if ($day === -9) {
            foreach ([...$groupA, ...$groupB] as $i => $structureId) {
                $this->travelTo($this->moment($day, 50 + $i));
                $this->flashcards->add($student, $structureId, CarbonImmutable::now());
            }

            return;
        }

        if ($day === 0) {
            foreach ($groupC as $i => $structureId) {
                $this->travelTo($this->moment($day, 5 + $i));
                $this->flashcards->add($student, $structureId, CarbonImmutable::now());
            }

            return;
        }

        // Day -3 is the only one left: the second pass over group B.
        $plan = match ($day) {
            // Group A: good, then good again six days out — due yesterday.
            -8, -7 => array_map(static fn (int $id): array => [$id, FlashcardGrade::Good], $groupA),
            // Group B: good, then good or easy — due later this week and next.
            -4 => array_map(static fn (int $id): array => [$id, FlashcardGrade::Good], $groupB),
            default => array_map(
                fn (int $id, int $i): array => [$id, $i % 3 === 0 ? FlashcardGrade::Easy : FlashcardGrade::Good],
                $groupB,
                array_keys($groupB),
            ),
        };

        if ($day === -4 && $groupB !== []) {
            // One lapse: forgotten, then recalled ten minutes later.
            array_unshift($plan, [$groupB[0], FlashcardGrade::Again]);
            $plan[1] = [$groupB[0], FlashcardGrade::Good];
        }

        $minute = 60;

        foreach ($plan as [$structureId, $grade]) {
            $card = FlashcardCard::query()->forUser($student)->where('structure_id', $structureId)->first();

            if (! $card instanceof FlashcardCard) {
                continue;
            }

            $at = CarbonImmutable::instance($card->due_at)->max($this->moment($day, $minute));
            $this->travelTo($at);
            $this->flashcards->review($student, $card, $grade, $at);
            $minute = max($minute + 1, (int) $this->moment($day, 0)->diffInMinutes($at) + 1);
        }
    }

    /**
     * End of a study day: mastery and badges as they stood that evening, so
     * each badge carries the date it was really earned.
     */
    private function closeDay(User $student, int $day): void
    {
        $at = $day === 0 ? $this->realNow->subSeconds(30) : $this->moment($day, 150);
        $this->travelTo($at);
        $student->refresh();
        $this->mastery->recalculate($student, $at);
        $this->gamification->sync($student, $at);
    }

    /*
    |---------------------------------------------------------------------------
    | Sessions
    |---------------------------------------------------------------------------
    */

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function practiceSession(User $student, Collection $questions): void
    {
        $paper = $this->paperFor($questions, 'heart', 10);

        if ($paper === []) {
            return;
        }

        $this->travelTo($this->moment(-19, 70));
        $session = $this->sessions->startWithQuestions($student, $paper, new SessionOptions(
            mode: AssessmentMode::Practice,
            scopeType: AssessmentScope::Organ,
            scopeSlug: 'heart',
            questionCount: count($paper),
        ));

        $this->sitSession($student, $session, -19, 71, rightOutOf: [7, 10]);
    }

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function aiPracticeSession(User $student, Collection $questions): void
    {
        $paper = $this->paperFor($questions, 'lungs', 6);

        if ($paper === []) {
            return;
        }

        $this->travelTo($this->moment(-9, 90));
        $session = $this->sessions->startWithQuestions($student, $paper, new SessionOptions(
            mode: AssessmentMode::Practice,
            scopeType: AssessmentScope::Ai,
            scopeSlug: 'lungs',
            questionCount: count($paper),
        ));

        $this->sitSession($student, $session, -9, 91, rightOutOf: [5, 6]);
    }

    /**
     * The certificate: a proctored heart exam, passed, with a few integrity
     * events that are logged but do not flag it.
     *
     * @param  Collection<int, Question>  $questions
     */
    private function proctoredExam(User $student, Collection $questions): void
    {
        $paper = $this->paperFor($questions, 'heart', 12);

        if (count($paper) < AssessmentSessionService::CERTIFICATE_MIN_QUESTIONS) {
            return;
        }

        $this->travelTo($this->moment(-2, 80));
        $session = $this->sessions->startWithQuestions($student, $paper, new SessionOptions(
            mode: AssessmentMode::Exam,
            scopeType: AssessmentScope::Organ,
            scopeSlug: 'heart',
            questionCount: count($paper),
            timed: true,
            proctored: true,
        ));

        $this->travelTo($this->moment(-2, 82));
        $session = $this->sessions->begin($student, $session);

        $integrity = [3 => 'window_blur', 6 => 'tab_hidden', 9 => 'copy_attempt'];

        $this->sitSession($student, $session, -2, 83, rightOutOf: [11, 12], integrity: $integrity);
    }

    /**
     * Answer every question of a session, then submit it.
     *
     * @param  array{0: int, 1: int}  $rightOutOf  how many to get right, of how many
     * @param  array<int, string>  $integrity  question index => integrity event type
     */
    private function sitSession(
        User $student,
        AssessmentSession $session,
        int $day,
        int $startMinute,
        array $rightOutOf,
        array $integrity = [],
    ): void {
        $view = $this->sessions->view($student, $session);
        $slots = $view->slots->values();
        [$right, $of] = $rightOutOf;
        $wrongIndexes = $this->pick(range(0, max(0, $slots->count() - 1)), max(0, $of - $right));
        $second = 0;

        foreach ($slots as $index => $slot) {
            $question = $this->sessions->findSessionQuestion($session, (int) $slot->question_id);

            if (! $question instanceof Question) {
                continue;
            }

            $second += $this->rng->getInt(25, 55);
            $this->travelTo($this->moment($day, $startMinute)->addSeconds($second));

            if (isset($integrity[$index])) {
                $this->sessions->recordIntegrityEvent($student, $session, $integrity[$index], ['count' => 1]);
                $second += 8;
                $this->travelTo($this->moment($day, $startMinute)->addSeconds($second));
            }

            $this->sessions->answer(
                $student,
                $session,
                $question,
                $this->answerFor($question, ! in_array($index, $wrongIndexes, true)),
                false,
            );
        }

        $this->travelTo($this->moment($day, $startMinute)->addSeconds($second + 40));
        $this->sessions->submit($student, $session->refresh());
    }

    /*
    |---------------------------------------------------------------------------
    | Choosing
    |---------------------------------------------------------------------------
    */

    /**
     * The first spatial question on each weak organ.
     *
     * @param  Collection<int, Question>  $questions
     * @return list<int>
     */
    private function weakQuestionIds(Collection $questions): array
    {
        $ids = [];

        foreach (self::WEAK_ORGANS as $slug) {
            $question = $questions->first(
                static fn (Question $q): bool => $q->organ->slug === $slug && $q->type === QuestionType::Spatial,
            );

            if ($question instanceof Question) {
                $ids[] = (int) $question->getKey();
            }
        }

        return $ids;
    }

    /**
     * Structures for the deck: the weak ones first, then other spatial
     * answers, then any published structure — 25 in a fixed order.
     *
     * @param  Collection<int, Question>  $questions
     * @param  list<int>  $weakQuestionIds
     * @return list<int>
     */
    private function deckStructureIds(Collection $questions, array $weakQuestionIds): array
    {
        $ids = [];

        foreach ($weakQuestionIds as $questionId) {
            $id = $questions->firstWhere('id', $questionId)?->correct_structure_id;

            if ($id !== null) {
                $ids[] = (int) $id;
            }
        }

        foreach ($questions as $question) {
            if ($question->type === QuestionType::Spatial && $question->correct_structure_id !== null) {
                $ids[] = (int) $question->correct_structure_id;
            }
        }

        $ids = array_values(array_unique($ids));

        if (count($ids) < 25) {
            $more = AnatomicalStructure::query()
                ->where('is_published', true)
                ->whereNotIn('id', $ids)
                ->orderBy('id')
                ->limit(25 - count($ids))
                ->pluck('id')
                ->map(intval(...))
                ->all();

            $ids = [...$ids, ...$more];
        }

        return array_slice($ids, 0, 25);
    }

    /**
     * @param  Collection<int, Question>  $questions
     * @return list<int>
     */
    private function paperFor(Collection $questions, string $organSlug, int $count): array
    {
        $pool = $questions->filter(static fn (Question $q): bool => $q->organ->slug === $organSlug)->values()->all();

        return array_map(
            static fn (Question $q): int => (int) $q->getKey(),
            $this->pick($pool, min($count, count($pool))),
        );
    }

    /**
     * The answer a student who knows (or does not know) it would give.
     *
     * The seeder reads the key to *choose* what to answer; AssessmentService
     * still decides whether it was right.
     */
    private function answerFor(Question $question, bool $right): AttemptData
    {
        $time = $this->rng->getInt(6_000, 38_000);
        $id = (int) $question->getKey();

        return match ($question->type) {
            QuestionType::Mcq => new AttemptData(
                questionId: $id,
                selectedOptionId: (int) ($question->options->first(
                    static fn ($option): bool => (bool) $option->is_correct === $right,
                ) ?? $question->options->first())?->getKey(),
                timeSpentMs: $time,
            ),
            QuestionType::Spatial => new AttemptData(
                questionId: $id,
                selectedStructureId: $right
                    ? (int) $question->correct_structure_id
                    : $this->wrongStructureId($question),
                timeSpentMs: $time,
            ),
            QuestionType::ShortAnswer => new AttemptData(
                questionId: $id,
                answerText: $right ? $this->assessment->correctAnswerLabel($question) : 'not sure',
                timeSpentMs: $time,
            ),
        };
    }

    private function wrongStructureId(Question $question): ?int
    {
        $id = AnatomicalStructure::query()
            ->where('organ_id', $question->organ_id)
            ->where('is_published', true)
            ->where('id', '!=', $question->correct_structure_id)
            ->orderBy('id')
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return list<T>
     */
    private function pick(array $items, int $count): array
    {
        $items = array_values($items);

        if ($items === [] || $count <= 0) {
            return [];
        }

        $keys = $this->rng->pickArrayKeys($items, min($count, count($items)));
        $picked = array_map(static fn (int $key): mixed => $items[$key], $keys);

        return array_values($this->rng->shuffleArray($picked));
    }

    private function chance(float $probability): bool
    {
        return $this->rng->nextFloat() < $probability;
    }
}

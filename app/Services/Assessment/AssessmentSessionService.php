<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Enums\IntegrityEventType;
use App\Enums\OrganStatus;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Enums\TopicType;
use App\Exceptions\Assessment\NoQuestionsAvailableException;
use App\Exceptions\Assessment\QuestionNotInSessionException;
use App\Exceptions\Assessment\ResultNotReadyException;
use App\Exceptions\Assessment\SessionClosedException;
use App\Jobs\AwardAchievements;
use App\Jobs\RecalculateMastery;
use App\Models\AnatomicalStructure;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionAnswer;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\Certificate;
use App\Models\ExamIntegrityEvent;
use App\Models\LearningMastery;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\Anatomy\AnatomyService;
use App\Support\I18n\Phrase;
use App\Support\I18n\TranslationPreloader;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Assessment sessions: practice rounds and exams (handover 18, C2).
 *
 * Built *on top of* the per-question pipeline, not beside it. Every graded
 * answer still becomes an `attempts` row written by
 * AssessmentService::recordAttempt() — immediately in practice mode, at submit
 * in exam mode — so mastery, XP and achievements keep working unchanged and
 * the answer key is still read in exactly one class.
 *
 * Takes the User as an argument everywhere and never reads the request, the
 * session or the auth helper (invariant 1). Ownership is enforced here rather
 * than in a policy: another student's session is indistinguishable from one
 * that does not exist (a 404), which a policy's 403 would not give.
 */
final class AssessmentSessionService
{
    public const PASS_MARK = 70;

    public const EXAM_SECONDS_PER_QUESTION = 60;

    public const CERTIFICATE_MIN_QUESTIONS = 10;

    /** Tab switches plus window blurs at which a session is flagged. */
    public const FOCUS_LOSS_FLAG_THRESHOLD = 3;

    /** A repeat of the same event type inside this window is the same event. */
    public const INTEGRITY_DEDUPE_SECONDS = 2;

    /** Beyond this, a session's log is noise; further events are dropped. */
    public const INTEGRITY_MAX_EVENTS = 300;

    /** Network slack on the deadline, so an answer sent at 0:00 still lands. */
    public const EXPIRY_GRACE_SECONDS = 5;

    /** How far back a wrong answer still pulls a question into a mixed session. */
    private const RECENT_MISS_DAYS = 30;

    /** Unambiguous: no 0/O, 1/I/L. */
    private const CERTIFICATE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function __construct(
        private readonly AssessmentService $assessment,
        private readonly AnatomyService $anatomy,
    ) {}

    /*
    |---------------------------------------------------------------------------
    | Starting
    |---------------------------------------------------------------------------
    */

    /**
     * Start a session from a random, server-side selection.
     *
     * The generated title is written once, in `$locale` (handover 19), and
     * stored: a session keeps the name it was started under.
     *
     * @throws NoQuestionsAvailableException when the scope has nothing to ask
     */
    public function start(User $user, SessionOptions $options, string $locale = 'en'): AssessmentSession
    {
        if ($options->scopeType === AssessmentScope::Ai) {
            throw new InvalidArgumentException('AI sessions are started from a question list via startWithQuestions().');
        }

        $pool = $this->servableQuestions();

        // Never a question another open exam of this student already holds:
        // its answer key stays sealed until that exam is submitted, so this
        // session could neither grade it (practice) nor submit it (exam).
        $held = $this->assessment->openExamQuestionIds($user);
        if ($held !== []) {
            $pool->whereKeyNot($held);
        }

        $scopeLabel = $this->applyScope($pool, $options, $locale);

        /** @var Collection<int, Question> $everything */
        $everything = $pool->get(['id', 'organ_id', 'type', 'correct_structure_id', 'difficulty']);

        $candidates = $options->difficulty === null
            ? $everything
            : $everything->filter(static fn (Question $q): bool => (int) $q->difficulty === $options->difficulty)->values();

        if ($everything->isEmpty()) {
            throw new NoQuestionsAvailableException;
        }

        $chosen = $candidates->isEmpty() ? [] : ($options->scopeType === AssessmentScope::Mixed
            ? $this->weightedSample($user, $candidates, $options->questionCount)
            : $candidates->shuffle()->take($options->questionCount)->pluck('id')->map(
                static fn (mixed $id): int => (int) $id,
            )->values()->all());

        if ($options->difficulty !== null && count($chosen) < $options->questionCount) {
            $chosen = $this->topUpFromNeighbouringLevels($everything, $chosen, $options);
        }

        return $this->create($user, $options, $chosen, $scopeLabel, $locale);
    }

    /**
     * Fill a short difficulty-filtered selection from the nearest levels.
     *
     * A strict filter could leave an organ below the ten questions a
     * certificate needs, so the requested length wins over the filter: the
     * closest level first (Advanced tops up from Intermediate before
     * Foundation), random within a level, and the paper is shuffled so the
     * extra questions are not bunched at the end. SessionView tells the
     * student how many came from other levels.
     *
     * @param  Collection<int, Question>  $everything  the scope, unfiltered
     * @param  list<int>  $chosen
     * @return list<int>
     */
    private function topUpFromNeighbouringLevels(Collection $everything, array $chosen, SessionOptions $options): array
    {
        $wanted = (int) $options->difficulty;
        $taken = array_flip($chosen);

        $extra = $everything
            ->reject(static fn (Question $q): bool => isset($taken[(int) $q->getKey()]))
            ->shuffle()
            ->sortBy(static fn (Question $q): int => abs((int) $q->difficulty - $wanted))
            ->take($options->questionCount - count($chosen))
            ->map(static fn (Question $q): int => (int) $q->getKey())
            ->values()
            ->all();

        $paper = array_merge($chosen, $extra);
        shuffle($paper);

        return $paper;
    }

    /**
     * Start a session over a given question list — AI practice (C3).
     *
     * Order is preserved and duplicates dropped. A question is kept only if a
     * student may be served it: published and answerable, or — the one
     * exception — in review *and* generated for this very user
     * (`metadata.generated_for_user_id`), which is how AI practice reaches a
     * student before a human has approved it for everyone else.
     *
     * @param  array<int, int|string>  $questionIds
     * @param  string  $locale  the language the generated title is written in
     *
     * @throws NoQuestionsAvailableException when none of the ids survive
     */
    public function startWithQuestions(
        User $user,
        array $questionIds,
        SessionOptions $options,
        string $locale = 'en',
    ): AssessmentSession {
        $ids = array_values(array_unique(array_map(static fn (int|string $id): int => (int) $id, $questionIds)));
        $ids = array_slice($ids, 0, SessionOptions::MAX_QUESTIONS);

        if ($ids === []) {
            throw new NoQuestionsAvailableException;
        }

        /** @var Collection<int, Question> $found */
        $found = Question::query()
            ->whereIn('id', $ids)
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published))
            ->with('correctStructure')
            ->get()
            ->filter(fn (Question $question): bool => $this->servableTo($user, $question))
            ->keyBy('id');

        $kept = array_values(array_filter($ids, static fn (int $id): bool => $found->has($id)));

        if ($kept === []) {
            throw new NoQuestionsAvailableException;
        }

        $organ = $options->scopeSlug !== null
            ? Organ::query()->where('slug', $options->scopeSlug)->first()
            : null;

        $label = $organ instanceof Organ
            ? (string) $organ->translated('name', $locale)
            : AssessmentScope::Ai->label($locale);

        return $this->create($user, $options, $kept, $label, $locale);
    }

    /*
    |---------------------------------------------------------------------------
    | Reading
    |---------------------------------------------------------------------------
    */

    /**
     * The student's own session by public id, or null — for someone else's too.
     */
    public function findForUser(User $user, string $uuid): ?AssessmentSession
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        return AssessmentSession::query()->forUser($user)->where('uuid', $uuid)->first();
    }

    /**
     * A question this session asked, or null.
     */
    public function findSessionQuestion(AssessmentSession $session, int $questionId): ?Question
    {
        $inSession = AssessmentSessionAnswer::query()
            ->where('assessment_session_id', $session->getKey())
            ->where('question_id', $questionId)
            ->exists();

        return $inSession ? Question::query()->with(['options', 'correctStructure'])->find($questionId) : null;
    }

    /**
     * Everything the Session payload needs, after settling an expired clock.
     */
    public function view(User $user, AssessmentSession $session, string $locale = 'en'): SessionView
    {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session, $locale);

        /** @var Collection<int, AssessmentSessionAnswer> $slots */
        $slots = $session->answers()->with(['question.options', 'question.organ'])->get();

        /** @var Collection<string, Organ> $organs */
        $organs = collect();

        $organIds = $slots->map(static fn (AssessmentSessionAnswer $slot): int => $slot->question->organ_id)->unique();
        $slugs = Organ::query()->whereIn('id', $organIds->all())->pluck('slug');

        foreach ($slugs as $slug) {
            $organ = $this->anatomy->findPublishedOrganBySlug((string) $slug, $locale);

            if ($organ !== null) {
                $organs->put($organ->slug, $organ);
            }
        }

        // Questions and options in the student's locale, one query.
        TranslationPreloader::load($locale, $slots);

        return new SessionView($session, $slots, $organs, self::difficultyNotice($session, $slots, $locale));
    }

    /**
     * Start a proctored exam's clock.
     *
     * A proctored exam's countdown waits for the consent check: the session
     * is created with its time limit but no deadline, and the deadline is set
     * here, when the student presses Begin. Idempotent — a reload that shows
     * the check again does not restart a clock that is already running.
     *
     * @throws SessionClosedException when submitted or past its deadline
     */
    public function begin(User $user, AssessmentSession $session): AssessmentSession
    {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session);

        if ($session->status->isFinished()) {
            throw new SessionClosedException;
        }

        return $this->startClock($session);
    }

    /** Whether the countdown is still waiting for the student to begin. */
    public static function awaitingStart(AssessmentSession $session): bool
    {
        return $session->status === AssessmentStatus::InProgress
            && $session->time_limit_seconds !== null
            && $session->expires_at === null;
    }

    private function startClock(AssessmentSession $session): AssessmentSession
    {
        if (! self::awaitingStart($session)) {
            return $session;
        }

        $now = now();
        $session->started_at = $now;
        $session->expires_at = $now->copy()->addSeconds((int) $session->time_limit_seconds);
        $session->save();

        return $session;
    }

    /**
     * Say so when a difficulty filter had to be topped up from other levels.
     *
     * @param  Collection<int, AssessmentSessionAnswer>  $slots
     */
    private static function difficultyNotice(AssessmentSession $session, Collection $slots, string $locale = 'en'): ?string
    {
        if ($session->difficulty === null) {
            return null;
        }

        $other = $slots->filter(
            static fn (AssessmentSessionAnswer $slot): bool => (int) $slot->question->difficulty !== $session->difficulty,
        )->count();

        if ($other === 0) {
            return null;
        }

        $level = Phrase::get(match ($session->difficulty) {
            1 => 'exams.difficulty.foundation',
            2 => 'exams.difficulty.intermediate',
            default => 'exams.difficulty.advanced',
        }, [], $locale);
        $matching = $slots->count() - $other;

        return Phrase::get('exams.difficulty_notice.sentence', [
            'available' => Phrase::choice('exams.difficulty_notice.available', $matching, ['level' => $level], $locale),
            'topped_up' => Phrase::choice('exams.difficulty_notice.topped_up', $other, [], $locale),
        ], $locale);
    }

    /**
     * The student's sessions, newest first.
     *
     * @return Collection<int, AssessmentSession>
     */
    public function history(User $user, int $limit = 20): Collection
    {
        /** @var Collection<int, AssessmentSession> $sessions */
        $sessions = AssessmentSession::query()
            ->forUser($user)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get();

        return $sessions;
    }

    public function stats(User $user): ExamStats
    {
        $finished = AssessmentSession::query()->forUser($user)->finished();

        $taken = (clone $finished)->count();
        $average = (clone $finished)->avg('percent');

        return new ExamStats(
            taken: $taken,
            passed: (clone $finished)->where('passed', true)->count(),
            averagePercent: $average === null ? null : round((float) $average, 1),
            certificates: Certificate::query()->where('user_id', $user->getKey())->count(),
        );
    }

    /**
     * Organs and body systems the exam builder may offer.
     *
     * Built from the quiz picker's own query, so a card can never offer a
     * scope that start() would refuse.
     */
    public function scopes(string $locale = 'en'): ExamScopes
    {
        $organs = $this->assessment->listQuizzes($locale);

        $organRows = new EloquentCollection(
            $organs->map(static fn (QuizSummary $summary): Organ => $summary->organ)->all()
        );
        $organRows->load('bodySystem');
        TranslationPreloader::load($locale, $organRows);

        /** @var array<string, array{system: BodySystem, organs: int, questions: int}> $bySystem */
        $bySystem = [];

        foreach ($organs as $summary) {
            $system = $summary->organ->bodySystem;
            $bySystem[$system->slug] ??= ['system' => $system, 'organs' => 0, 'questions' => 0];
            $bySystem[$system->slug]['organs']++;
            $bySystem[$system->slug]['questions'] += $summary->questionCount;
        }

        $systems = array_values(array_map(
            static fn (array $row): SystemScope => new SystemScope(
                slug: $row['system']->slug,
                name: (string) $row['system']->translated('name', $locale),
                organCount: $row['organs'],
                questionCount: $row['questions'],
            ),
            $bySystem,
        ));

        usort($systems, static fn (SystemScope $a, SystemScope $b): int => strcmp($a->name, $b->name));

        return new ExamScopes($organs, $systems);
    }

    /**
     * A certificate by its public code, for the verification page.
     */
    public function findCertificate(string $code): ?Certificate
    {
        $normalised = strtoupper(trim($code));

        if (preg_match('/^ANAT-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $normalised) !== 1) {
            return null;
        }

        return Certificate::query()->where('code', $normalised)->first();
    }

    /*
    |---------------------------------------------------------------------------
    | Answering
    |---------------------------------------------------------------------------
    */

    /**
     * Answer (or re-answer, in exam mode) one question of the session.
     *
     * Practice: graded and recorded now, feedback returned. Answering the same
     * question again returns the stored feedback without a second attempt —
     * the answer was already revealed, so there is nothing left to probe.
     *
     * Exam: stored, changeable until submit, nothing revealed. A request with
     * no selection at all only updates the flag.
     *
     * `$flagged = null` leaves the question's flag as it was, so a client that
     * omits the field does not silently unflag a question.
     *
     * @throws SessionClosedException when submitted or past its deadline
     * @throws QuestionNotInSessionException
     */
    public function answer(
        User $user,
        AssessmentSession $session,
        Question $question,
        AttemptData $data,
        ?bool $flagged = false,
    ): SessionAnswerResult {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session, $data->locale);

        if ($session->status->isFinished()) {
            throw new SessionClosedException;
        }

        $slot = AssessmentSessionAnswer::query()
            ->where('assessment_session_id', $session->getKey())
            ->where('question_id', $question->getKey())
            ->first();

        if ($slot === null) {
            throw new QuestionNotInSessionException;
        }

        $question->loadMissing(['options', 'correctStructure']);
        $flagged ??= $slot->flagged;

        if ($session->mode === AssessmentMode::Practice) {
            return $this->answerPractice($user, $session, $question, $slot, $data, $flagged);
        }

        // An answer means the student is past the consent check, whatever the
        // client said: the clock cannot be dodged by never pressing Begin.
        $this->startClock($session);

        $slot->flagged = $flagged;

        if (self::hasSelection($data)) {
            $clean = $this->assessment->normaliseSelection($question, $data);

            $slot->fill([
                'selected_option_id' => $clean->selectedOptionId,
                'selected_structure_id' => $clean->selectedStructureId,
                'answer_text' => $clean->answerText === '' ? null : $clean->answerText,
                'time_spent_ms' => $clean->timeSpentMs,
                'hint_used' => $slot->hint_used || $clean->hintUsed,
                'answered_at' => now(),
            ]);
        }

        $slot->save();

        return new SessionAnswerResult(recorded: true);
    }

    private function answerPractice(
        User $user,
        AssessmentSession $session,
        Question $question,
        AssessmentSessionAnswer $slot,
        AttemptData $data,
        bool $flagged,
    ): SessionAnswerResult {
        // Locked, so two concurrent answers to one slot cannot both be graded
        // (and both earn XP): the second waits, then sees the first's attempt.
        return DB::transaction(function () use ($user, $session, $question, $slot, $data, $flagged): SessionAnswerResult {
            /** @var AssessmentSessionAnswer $locked */
            $locked = AssessmentSessionAnswer::query()->whereKey($slot->getKey())->lockForUpdate()->firstOrFail();

            return $this->answerPracticeSlot($user, $session, $question, $locked, $data, $flagged);
        });
    }

    private function answerPracticeSlot(
        User $user,
        AssessmentSession $session,
        Question $question,
        AssessmentSessionAnswer $slot,
        AttemptData $data,
        bool $flagged,
    ): SessionAnswerResult {
        if ($slot->attempt_id !== null && $slot->was_correct !== null) {
            if ($slot->flagged !== $flagged) {
                $slot->flagged = $flagged;
                $slot->save();
            }

            return new SessionAnswerResult(true, $this->feedbackFor($question, $slot->was_correct, $data->locale));
        }

        $result = $this->assessment->recordAttempt($user, $question, $data, $session);

        /** @var Attempt $attempt */
        $attempt = Attempt::query()->findOrFail($result->attemptId);

        $slot->fill([
            'selected_option_id' => $attempt->selected_option_id,
            'selected_structure_id' => $attempt->selected_structure_id,
            'answer_text' => $attempt->answer_text,
            'time_spent_ms' => $attempt->time_spent_ms,
            'hint_used' => $attempt->hint_used,
            'answered_at' => now(),
            'flagged' => $flagged,
        ]);
        $slot->was_correct = $result->isCorrect;
        $slot->attempt_id = $result->attemptId;
        $slot->save();

        return new SessionAnswerResult(true, $this->feedbackFor($question, $result->isCorrect, $data->locale));
    }

    private function feedbackFor(Question $question, bool $wasCorrect, string $locale = 'en'): AnswerFeedback
    {
        $explanation = $question->translated('explanation', $locale);

        return new AnswerFeedback(
            wasCorrect: $wasCorrect,
            correctLabel: $this->assessment->correctAnswerLabel($question, $locale),
            correctStructureId: $question->type === QuestionType::Spatial ? $question->correct_structure_id : null,
            explanation: is_string($explanation) ? $explanation : null,
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Submitting and results
    |---------------------------------------------------------------------------
    */

    /**
     * Grade and close the session. Idempotent: a finished session returns its result.
     */
    public function submit(User $user, AssessmentSession $session, string $locale = 'en'): SessionResult
    {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session, $locale);

        if (! $session->status->isFinished()) {
            $session = $this->finalise($session, AssessmentStatus::Submitted, $locale);
        }

        return $this->buildResult($session, $locale);
    }

    /**
     * The result of a finished session.
     *
     * Public by contract (C2): the Examiner debrief reads it.
     *
     * @throws ResultNotReadyException while the session is still in progress
     */
    public function result(User $user, AssessmentSession $session, string $locale = 'en'): SessionResult
    {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session, $locale);

        if (! $session->status->isFinished()) {
            throw new ResultNotReadyException;
        }

        return $this->buildResult($session, $locale);
    }

    /**
     * Close a timed session whose deadline has passed, and return it fresh.
     *
     * Called on every access, so an abandoned exam is graded the next time
     * anyone — the student, the result page — looks at it.
     *
     * `$locale` is the language a certificate issued by this close is titled
     * in; null falls back to the holder's saved language (see finalise()).
     */
    public function settleExpiry(AssessmentSession $session, ?string $locale = null): AssessmentSession
    {
        if ($session->status !== AssessmentStatus::InProgress || $session->expires_at === null) {
            return $session;
        }

        if (now()->lessThanOrEqualTo($session->expires_at->copy()->addSeconds(self::EXPIRY_GRACE_SECONDS))) {
            return $session;
        }

        return $this->finalise($session, AssessmentStatus::Expired, $locale);
    }

    private function finalise(AssessmentSession $session, AssessmentStatus $status, ?string $locale = null): AssessmentSession
    {
        $lastAttemptId = null;

        $finished = DB::transaction(function () use ($session, $status, $locale, &$lastAttemptId): AssessmentSession {
            /** @var AssessmentSession $locked */
            $locked = AssessmentSession::query()->whereKey($session->getKey())->lockForUpdate()->firstOrFail();

            // Someone else closed it between our read and the lock.
            if ($locked->status->isFinished()) {
                return $locked;
            }

            $user = $locked->user;

            /** @var Collection<int, AssessmentSessionAnswer> $slots */
            $slots = $locked->answers()->with(['question.options', 'question.correctStructure'])->get();

            foreach ($slots as $slot) {
                if ($slot->attempt_id !== null && $slot->was_correct !== null) {
                    continue;
                }

                if ($slot->answered_at === null) {
                    // Unanswered is wrong in the score, but writes no attempt:
                    // mastery is a record of answers, and there was none.
                    $slot->was_correct = false;
                    $slot->save();

                    continue;
                }

                $result = $this->assessment->recordAttempt(
                    $user,
                    $slot->question,
                    new AttemptData(
                        questionId: $slot->question_id,
                        selectedStructureId: $slot->selected_structure_id,
                        selectedOptionId: $slot->selected_option_id,
                        answerText: (string) $slot->answer_text,
                        timeSpentMs: $slot->time_spent_ms,
                        hintUsed: $slot->hint_used,
                    ),
                    $locked,
                    recalculateMastery: false,
                );

                $slot->was_correct = $result->isCorrect;
                $slot->attempt_id = $result->attemptId;
                $slot->save();

                $lastAttemptId = $result->attemptId;
            }

            $max = $slots->count();
            $score = $slots->filter(static fn (AssessmentSessionAnswer $slot): bool => $slot->was_correct === true)->count();
            $percent = $max === 0 ? 0.0 : round($score / $max * 100, 2);

            $locked->status = $status;
            $locked->submitted_at = now();
            $locked->score = $score;
            $locked->max_score = $max;
            $locked->percent = (string) $percent;
            $locked->passed = $percent >= $locked->pass_mark;
            $locked->flagged = $this->integritySummary($locked)->flagged;
            $locked->save();

            if ($locked->mode === AssessmentMode::Exam
                && $locked->passed
                && $max >= self::CERTIFICATE_MIN_QUESTIONS
            ) {
                // Issued in the language of the close that earned it, or the
                // holder's saved language when the clock closed it unseen.
                $this->issueCertificate($locked, $user, $percent, $locale ?? $user->locale->value ?? 'en');
            }

            return $locked;
        });

        // After commit: the job reads the attempts this transaction wrote.
        // RecalculateMastery chains AwardAchievements, which evaluates the exam
        // badges (exams_passed, perfect_exams, certificates_earned). A paper
        // that wrote no attempt still has a verdict, so award directly then.
        if ($lastAttemptId !== null) {
            RecalculateMastery::dispatch(
                userId: (int) $finished->user_id,
                attemptId: $lastAttemptId,
            );
        } elseif ($finished->mode === AssessmentMode::Exam && $finished->submitted_at !== null) {
            AwardAchievements::dispatch((int) $finished->user_id);
        }

        return $finished->refresh();
    }

    private function buildResult(AssessmentSession $session, string $locale = 'en'): SessionResult
    {
        /** @var Collection<int, AssessmentSessionAnswer> $slots */
        $slots = $session->answers()
            ->with(['question.options', 'question.correctStructure', 'question.organ'])
            ->get();

        // The structures students picked, once for the whole paper.
        /** @var Collection<int, AnatomicalStructure> $picked */
        $picked = AnatomicalStructure::query()
            ->whereIn('id', $slots->pluck('selected_structure_id')->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        // Question text, options, organ and structure names in the student's
        // locale, one query; the review below reads them from memory.
        TranslationPreloader::load($locale, $slots, $picked);

        /** @var array<string, OrganScore> $byOrgan */
        $byOrgan = [];
        /** @var array<int, WeakStructure> $weak */
        $weak = [];
        $review = [];

        foreach ($slots as $slot) {
            $question = $slot->question;
            $organ = $question->organ;
            $correct = $slot->was_correct === true;

            $organName = (string) $organ->translated('name', $locale);
            $current = $byOrgan[$organ->slug] ?? new OrganScore($organ->slug, $organName, 0, 0);
            $byOrgan[$organ->slug] = new OrganScore(
                $organ->slug,
                $organName,
                $current->correct + ($correct ? 1 : 0),
                $current->total + 1,
            );

            // Any missed question attributed to a published structure: spatial
            // ones by their answer, MCQs by the structure they ask about (the
            // same attribution mastery uses), so a missed MCQ is not invisible here.
            if (! $correct && $question->correctStructure !== null && $question->correctStructure->is_published) {
                $structure = $question->correctStructure;
                $id = (int) $structure->getKey();
                $weak[$id] = new WeakStructure(
                    id: $id,
                    name: (string) $structure->translated('name', $locale),
                    organSlug: $organ->slug,
                    missed: ($weak[$id]->missed ?? 0) + 1,
                );
            }

            $review[] = new ReviewItem(
                questionId: (int) $question->getKey(),
                question: (string) $question->translated('question', $locale),
                type: $question->type,
                yourAnswer: $this->assessment->answerLabel(
                    $question,
                    $slot->selected_option_id,
                    $slot->selected_structure_id,
                    $slot->answer_text,
                    $locale,
                    $picked,
                ),
                correctLabel: $this->assessment->correctAnswerLabel($question, $locale),
                wasCorrect: $correct,
                explanation: self::nullableText($question->translated('explanation', $locale)),
            );
        }

        $weakList = array_values($weak);
        usort($weakList, static fn (WeakStructure $a, WeakStructure $b): int => [$b->missed, $a->name] <=> [$a->missed, $b->name]);

        $end = $session->submitted_at ?? now();
        $duration = max(0, (int) $session->started_at->diffInSeconds($end, true));

        if ($session->time_limit_seconds !== null) {
            $duration = min($duration, $session->time_limit_seconds);
        }

        return new SessionResult(
            session: $session,
            score: (int) $session->score,
            maxScore: (int) $session->max_score,
            percent: (float) $session->percent,
            passed: (bool) $session->passed,
            durationSeconds: $duration,
            byOrgan: array_values($byOrgan),
            weakStructures: $weakList,
            integrity: $this->integritySummary($session),
            review: $review,
            certificate: $session->certificate()->first(),
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Integrity
    |---------------------------------------------------------------------------
    */

    /**
     * Log one proctor observation.
     *
     * Throttled server-side on top of the route limiter: a repeat of the same
     * type within INTEGRITY_DEDUPE_SECONDS is dropped (a blur usually arrives
     * with a visibility change and a focus bounce), and a session stops
     * accepting events at INTEGRITY_MAX_EVENTS. Events on a finished session
     * are ignored — the proctor may still fire while the result page loads.
     *
     * @param  array<array-key, mixed>  $detail
     */
    public function recordIntegrityEvent(User $user, AssessmentSession $session, string $type, array $detail = []): void
    {
        $this->ensureOwner($user, $session);
        $session = $this->settleExpiry($session);

        if ($session->status->isFinished()) {
            return;
        }

        $kind = IntegrityEventType::from($type);
        $now = now();

        $recentDuplicate = ExamIntegrityEvent::query()
            ->where('assessment_session_id', $session->getKey())
            ->where('type', $kind)
            ->where('occurred_at', '>=', $now->copy()->subSeconds(self::INTEGRITY_DEDUPE_SECONDS))
            ->exists();

        if ($recentDuplicate) {
            return;
        }

        $count = ExamIntegrityEvent::query()->where('assessment_session_id', $session->getKey())->count();

        if ($count >= self::INTEGRITY_MAX_EVENTS) {
            return;
        }

        $event = new ExamIntegrityEvent([
            'type' => $kind,
            'detail' => self::sanitiseDetail($detail),
            'occurred_at' => $now,
        ]);
        $event->assessment_session_id = (int) $session->getKey();
        $event->save();

        if (! $session->flagged && $this->integritySummary($session)->flagged) {
            $session->flagged = true;
            $session->save();
        }
    }

    public function integritySummary(AssessmentSession $session): IntegritySummary
    {
        /** @var array<string, int> $byType */
        $byType = ExamIntegrityEvent::query()
            ->where('assessment_session_id', $session->getKey())
            ->get(['type'])
            ->countBy(static fn (ExamIntegrityEvent $event): string => $event->type->value)
            ->all();

        $focusLoss = ($byType[IntegrityEventType::TabHidden->value] ?? 0)
            + ($byType[IntegrityEventType::WindowBlur->value] ?? 0);

        $flagged = $focusLoss >= self::FOCUS_LOSS_FLAG_THRESHOLD
            || ($session->proctored && ($byType[IntegrityEventType::FullscreenExit->value] ?? 0) > 0);

        return new IntegritySummary(
            eventCount: array_sum($byType),
            byType: $byType,
            flagged: $flagged,
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Internals
    |---------------------------------------------------------------------------
    */

    /**
     * Another student's session is a 404, never a 403: its existence is not
     * something a guessed id should confirm.
     */
    private function ensureOwner(User $user, AssessmentSession $session): void
    {
        if ((int) $session->user_id !== (int) $user->getKey()) {
            throw (new ModelNotFoundException)->setModel(AssessmentSession::class);
        }
    }

    /**
     * Published, answerable questions on a published organ.
     *
     * @return Builder<Question>
     */
    private function servableQuestions(): Builder
    {
        return $this->assessment->answerableQuestionsQuery()
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published));
    }

    /**
     * Narrow the pool to the scope; returns the human label for it.
     *
     * @param  Builder<Question>  $pool
     */
    private function applyScope(Builder $pool, SessionOptions $options, string $locale = 'en'): string
    {
        switch ($options->scopeType) {
            case AssessmentScope::Organ:
                $organ = $options->scopeSlug === null
                    ? null
                    : $this->anatomy->findPublishedOrganBySlug($options->scopeSlug);

                if ($organ === null) {
                    throw new NoQuestionsAvailableException('That organ has no questions yet.');
                }

                $pool->where('organ_id', $organ->getKey());

                return (string) $organ->translated('name', $locale);

            case AssessmentScope::System:
                $system = $options->scopeSlug === null
                    ? null
                    : BodySystem::query()->where('slug', $options->scopeSlug)->first();

                if ($system === null) {
                    throw new NoQuestionsAvailableException('That body system has no questions yet.');
                }

                $pool->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('body_system_id', $system->getKey()));

                return (string) $system->translated('name', $locale);

            default:
                return Phrase::get('exams.scope.all_organs', [], $locale);
        }
    }

    /**
     * Pick `count` questions, leaning toward the student's weakest material.
     *
     * Weight = 1, plus up to 4 for a low-mastery target structure, up to 2 for
     * a low-mastery organ, plus up to 3 for recent wrong answers to the same
     * question. Weighted sampling without replacement (Efraimidis–Spirakis):
     * each candidate draws key = u^(1/w) and the largest keys win, so a weak
     * question is likelier — never certain — to appear, and every question
     * stays reachable.
     *
     * @param  Collection<int, Question>  $candidates
     * @return list<int>
     */
    private function weightedSample(User $user, Collection $candidates, int $count): array
    {
        /** @var Collection<int, float> $structureScores */
        $structureScores = LearningMastery::query()
            ->forUser($user)
            ->ofType(TopicType::Structure)
            ->get(['topic_id', 'mastery_score'])
            ->mapWithKeys(static fn (LearningMastery $row): array => [$row->topic_id => $row->score()]);

        /** @var Collection<int, float> $organScores */
        $organScores = LearningMastery::query()
            ->forUser($user)
            ->ofType(TopicType::Organ)
            ->get(['topic_id', 'mastery_score'])
            ->mapWithKeys(static fn (LearningMastery $row): array => [$row->topic_id => $row->score()]);

        /** @var Collection<int|string, int> $misses */
        $misses = Attempt::query()
            ->forUser($user)
            ->where('is_correct', false)
            ->whereNotNull('question_id')
            ->where('created_at', '>=', now()->subDays(self::RECENT_MISS_DAYS))
            ->pluck('question_id')
            ->countBy();

        $keys = [];

        foreach ($candidates as $question) {
            $weight = 1.0;

            if ($question->correct_structure_id !== null && $structureScores->has($question->correct_structure_id)) {
                $weight += (100 - (float) $structureScores->get($question->correct_structure_id)) / 25;
            }

            if ($organScores->has($question->organ_id)) {
                $weight += (100 - (float) $organScores->get($question->organ_id)) / 50;
            }

            $weight += min(3, (int) $misses->get((int) $question->getKey(), 0));

            $u = random_int(1, PHP_INT_MAX) / PHP_INT_MAX;
            $keys[(int) $question->getKey()] = $u ** (1 / max(0.01, $weight));
        }

        arsort($keys);

        return array_map(static fn (int|string $id): int => (int) $id, array_slice(array_keys($keys), 0, $count));
    }

    /**
     * @param  list<int>  $questionIds  ordered
     */
    private function create(
        User $user,
        SessionOptions $options,
        array $questionIds,
        string $scopeLabel,
        string $locale = 'en',
    ): AssessmentSession {
        return DB::transaction(function () use ($user, $options, $questionIds, $scopeLabel, $locale): AssessmentSession {
            $count = count($questionIds);
            $startedAt = now();
            $limit = $options->timed ? $count * self::EXAM_SECONDS_PER_QUESTION : null;
            // A proctored exam opens behind a consent check; its clock starts
            // at begin(), not while the student is still reading the rules.
            $deferClock = $options->proctored && $options->mode === AssessmentMode::Exam;

            $session = new AssessmentSession([
                'mode' => $options->mode,
                'scope_type' => $options->scopeType,
                'scope_slug' => $options->scopeSlug,
                'title' => $options->title ?? self::defaultTitle($options, $scopeLabel, $locale),
                'difficulty' => $options->difficulty,
                'question_count' => $count,
                'pass_mark' => self::PASS_MARK,
                'time_limit_seconds' => $limit,
                'proctored' => $options->proctored,
                'started_at' => $startedAt,
                'expires_at' => $limit === null || $deferClock ? null : $startedAt->copy()->addSeconds($limit),
            ]);
            $session->uuid = (string) Str::uuid();
            $session->user_id = (int) $user->getKey();
            $session->status = AssessmentStatus::InProgress;
            $session->save();

            foreach ($questionIds as $position => $questionId) {
                $session->answers()->create([
                    'question_id' => $questionId,
                    'position' => $position + 1,
                ]);
            }

            return $session;
        });
    }

    private static function defaultTitle(SessionOptions $options, string $scopeLabel, string $locale = 'en'): string
    {
        $mode = $options->mode === AssessmentMode::Exam ? 'exam' : 'practice';

        return match ($options->scopeType) {
            AssessmentScope::Mixed => Phrase::get("exams.title.mixed_{$mode}", [], $locale),
            AssessmentScope::Ai => Phrase::get('exams.title.ai', ['scope' => $scopeLabel], $locale),
            default => Phrase::get("exams.title.{$mode}", ['scope' => $scopeLabel], $locale),
        };
    }

    private function servableTo(User $user, Question $question): bool
    {
        if ($question->type === QuestionType::Spatial
            && ($question->correctStructure === null || ! $question->correctStructure->is_published)
        ) {
            return false;
        }

        if ($question->status === QuestionStatus::Published) {
            return true;
        }

        $owner = $question->metadata['generated_for_user_id'] ?? null;

        return $question->status === QuestionStatus::Review
            && is_numeric($owner)
            && (int) $owner === (int) $user->getKey();
    }

    private static function hasSelection(AttemptData $data): bool
    {
        return $data->selectedOptionId !== null
            || $data->selectedStructureId !== null
            || trim($data->answerText) !== '';
    }

    /**
     * @param  string  $locale  the certificate's issued language: its title and
     *                          scope label are written in it once and stored
     */
    private function issueCertificate(AssessmentSession $session, User $user, float $percent, string $locale): Certificate
    {
        $existing = $session->certificate()->first();

        if ($existing !== null) {
            return $existing;
        }

        $certificate = new Certificate;
        $certificate->code = $this->uniqueCertificateCode();
        $certificate->user_id = (int) $user->getKey();
        $certificate->assessment_session_id = (int) $session->getKey();
        $scopeLabel = $this->scopeLabel($session, $locale);
        // Derived from the scope, never copied from the session title: the
        // certificate page says "verified", so it may only name what was examined.
        $certificate->title = $session->scope_type === AssessmentScope::Mixed
            ? Phrase::get('exams.certificate.mixed_title', [], $locale)
            : Phrase::get('exams.certificate.title', ['scope' => $scopeLabel], $locale);
        $certificate->scope_label = $scopeLabel;
        $certificate->percent = (string) $percent;
        $certificate->holder_name = $user->name;
        $certificate->issued_at = $session->submitted_at ?? now();
        $certificate->save();

        return $certificate;
    }

    private function scopeLabel(AssessmentSession $session, string $locale = 'en'): string
    {
        return match ($session->scope_type) {
            AssessmentScope::Organ => (string) (Organ::query()->where('slug', $session->scope_slug)->first()?->translated('name', $locale)
                ?? AssessmentScope::Organ->label($locale)),
            AssessmentScope::System => (string) (BodySystem::query()->where('slug', $session->scope_slug)->first()?->translated('name', $locale)
                ?? AssessmentScope::System->label($locale)),
            AssessmentScope::Mixed => Phrase::get('exams.scope.all_organs', [], $locale),
            AssessmentScope::Ai => AssessmentScope::Ai->label($locale),
        };
    }

    private function uniqueCertificateCode(): string
    {
        do {
            $code = 'ANAT-'.self::randomBlock().'-'.self::randomBlock();
        } while (Certificate::query()->where('code', $code)->exists());

        return $code;
    }

    private static function randomBlock(): string
    {
        $alphabet = self::CERTIFICATE_ALPHABET;
        $block = '';

        for ($i = 0; $i < 4; $i++) {
            $block .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $block;
    }

    /**
     * Keep a proctor's detail small and scalar: it is display context, and an
     * unbounded client-supplied JSON blob is a storage vector.
     *
     * @param  array<array-key, mixed>  $detail
     * @return array<string, scalar|null>|null
     */
    private static function sanitiseDetail(array $detail): ?array
    {
        $clean = [];

        foreach (array_slice($detail, 0, 10, true) as $key => $value) {
            if (! is_string($key) || strlen($key) > 40) {
                continue;
            }

            if (is_string($value)) {
                $clean[$key] = mb_substr($value, 0, 200);
            } elseif (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * Seconds left on a timed session, or null when untimed or finished.
     */
    public static function remainingSeconds(AssessmentSession $session, ?CarbonInterface $now = null): ?int
    {
        if (self::awaitingStart($session)) {
            return (int) $session->time_limit_seconds;
        }

        if ($session->expires_at === null || $session->status->isFinished()) {
            return null;
        }

        return max(0, (int) ($now ?? now())->diffInSeconds($session->expires_at, false));
    }

    private static function nullableText(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}

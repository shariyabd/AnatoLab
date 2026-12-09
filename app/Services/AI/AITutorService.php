<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\AIProviderInterface;
use App\Contracts\LearningContext;
use App\Contracts\RetrievedChunk;
use App\Enums\ConversationContextType;
use App\Enums\LearningEventType;
use App\Enums\MessageRole;
use App\Enums\OrganStatus;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\AI\Actions\TutorAction;
use App\Services\AI\Actions\TutorActionParser;
use App\Services\AI\Actions\TutorActionValidator;
use App\Services\AI\Offline\CorpusExcerptFinder;
use App\Services\AI\Prompt\PromptContext;
use App\Services\Anatomy\AnatomyService;
use App\Services\Assessment\AssessmentService;
use App\Services\Progress\AnalyticsService;
use App\Services\Progress\LearningEventData;
use App\Services\Rag\RetrievalService;
use App\Support\I18n\TranslationPreloader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The tutor pipeline (docs/architecture.md §8.2).
 *
 *   context → [retrieval seam] → prompt → provider → validator → persist
 *
 * Takes the User as an argument and reads nothing from the request, the
 * session, or the authenticated-user helper (invariant 1): every step here has
 * to be runnable from a queued job, and conversation ownership has to come from
 * the caller rather than from ambient state. It depends on AIProviderInterface and never on a concrete provider
 * (invariant 2), which is what makes AI_PROVIDER an environment change.
 *
 * It decides nothing about correctness. Scoring is Handover 07's and Handover
 * 10's; a tutor that grades is a tutor a student can argue with.
 */
final class AITutorService
{
    public function __construct(
        private readonly AIProviderInterface $provider,
        private readonly AnatomyService $anatomy,
        private readonly AIContextBuilder $contextBuilder,
        private readonly PromptBuilder $prompts,
        private readonly AIResponseValidator $validator,
        // Handover 11, at the seam below and nowhere else.
        private readonly RetrievalService $retrieval,
        private readonly CorpusExcerptFinder $excerpts,
        private readonly OfflineTutorComposer $offline,
        private readonly AssessmentService $assessment,
        // Handover 21: the tutor requests 3D actions; these decide what survives.
        private readonly TutorActionParser $actionParser,
        private readonly TutorActionValidator $actionValidator,
        private readonly AnalyticsService $analytics,
    ) {}

    /**
     * Answer one question and record the turn.
     *
     * A provider failure is not caught here. AIProviderException carries the
     * provider name and upstream status, and bootstrap/app.php already logs it
     * against a correlation id and renders an educational-tone message with
     * neither (docs/architecture.md §14). Catching it here to build a second,
     * parallel error path would be the thing that eventually leaks one.
     */
    public function respond(User $user, TutorRequestData $data, string $locale = 'en'): TutorReply
    {
        $quiz = $this->quizQuestionFor($user, $data, $locale);
        [$organ, $structure] = $this->resolveSubject($data, $quiz['organ'] ?? null, $locale);

        // Handover 22 closes handover 08's lesson SEAM: the lesson comes from a
        // validated slug or the student's own in-progress lesson, and only its
        // database title reaches the prompt — never client text.
        $lesson = $this->contextBuilder->lessonFor($user, $data->lessonSlug, $organ);

        $context = $this->contextBuilder->build(
            user: $user,
            organ: $organ,
            structure: $structure,
            lessonTitle: $this->contextBuilder->lessonTitle($lesson, $locale),
            locale: $locale,
        );

        // Body system, view and intent travel beside the frozen LearningContext.
        $point = $this->contextBuilder->pointContext(
            user: $user,
            organ: $organ,
            structure: $structure,
            lesson: $lesson,
            view: $data->view,
            intent: $data->intent,
            locale: $locale,
        );

        $quizContext = $quiz['context'] ?? null;
        $question = $this->questionFor($data, $context, $quizContext, $locale);
        $curatedNotes = $this->contextBuilder->curatedNotesFor($organ, $structure, $locale);

        // A quiz hint is grounded in nothing but the question on screen: a
        // retrieved passage about the topic could state the answer outright.
        $sources = $quizContext instanceof QuizQuestionContext
            ? []
            : $this->retrieveGrounding($context, $question, $organ, $structure, $data->question, $locale);

        // Resolved, not created: a thread is only started once there is an
        // answer to put in it. Creating it first would leave an empty titled
        // conversation behind every time a provider call fails.
        $conversation = $this->findConversation($user, $data->conversationId);

        $response = $this->provider->chat(
            messages: $this->prompts->messages(
                context: $context,
                task: $data->task,
                question: $question,
                curatedNotes: $curatedNotes,
                sources: $sources,
                history: $this->historyFor($conversation),
                quiz: $quizContext,
                locale: $locale,
            ),
            options: $this->prompts->chatOptions(
                context: $context,
                task: $data->task,
                locale: $locale,
                prompt: new PromptContext(
                    user: $user,
                    task: $data->task,
                    locale: $locale,
                    organ: $organ,
                    structure: $structure,
                    intent: $data->intent?->value,
                    point: $point,
                ),
            ),
        );

        if ($response->offline) {
            // No model behind the provider (AI_PROVIDER=null): answer from the
            // database rather than show placeholder text (handover 18 §2.4).
            $composed = $this->offline->compose(
                task: $data->task,
                question: $question,
                studentAsked: $data->question !== '',
                context: $context,
                organ: $organ,
                structure: $structure,
                sources: $sources,
                quiz: $quizContext,
                locale: $locale,
                intent: $data->intent,
                user: $user,
            );

            if (Phrasebook::isBangla($locale)) {
                // The Bangla composer quotes only Bangla passages (handover
                // 19, C8); citing an English fallback passage under the
                // answer would claim a source it did not use.
                $sources = OfflineTutorComposer::quotableIn($sources, $locale);
            }

            $split = ['answer' => $composed->answer, 'followUps' => $composed->followUps];
            $rawActions = $composed->actions;
            $source = TutorReply::SOURCE_OFFLINE;
            $model = TutorReply::SOURCE_OFFLINE;
        } else {
            // The actions block comes out before anything else reads the
            // reply, so a student never sees JSON in an answer.
            $extracted = $this->actionParser->extract($response->content);
            $split = $this->prompts->splitFollowUps($extracted['content']);
            $rawActions = $extracted['raw'];
            $source = TutorReply::SOURCE_AI;
            $model = $response->model;
        }

        $validated = $this->validator->validate($split['answer'], $context, $response->offline ? false : $response->truncated, $locale);

        // A rejected answer keeps no follow-ups: they were generated alongside
        // the text the validator just threw away.
        $followUps = $validated->replaced ? [] : $split['followUps'];

        // Hints never carry actions, and neither does a rejected answer: the
        // actions illustrated the text the validator just threw away.
        $actions = $data->task === TutorTask::Hint || $validated->replaced
            ? []
            : $this->actionValidator->validate($rawActions, $organ);

        $conversation ??= $this->startConversation($user, $organ, $structure, $question);

        $this->recordTurn($conversation, $question, $validated, $model, $sources, $followUps, $source);
        $this->recordActionRun($user, $actions, $organ, $structure);
        $this->recordPointAsk($user, $data->intent, $organ, $structure);

        return new TutorReply(
            answer: $validated->answer,
            followUpQuestions: $followUps,
            sources: $sources,
            sourceNote: $this->sourceNoteFor($sources, $curatedNotes, $structure, $locale, $source === TutorReply::SOURCE_OFFLINE),
            conversationId: (int) $conversation->getKey(),
            source: $source,
            actions: $actions,
        );
    }

    /**
     * `tutor_action_run`, once per reply that carries actions (handover 21).
     *
     * Recorded here rather than by the browser: the events endpoint accepts
     * only `LearningEventType::clientReportable()`, which does not include it.
     *
     * @param  list<TutorAction>  $actions
     */
    private function recordActionRun(User $user, array $actions, ?Organ $organ, ?AnatomicalStructure $structure): void
    {
        if ($actions === []) {
            return;
        }

        [$contextType, $contextId] = match (true) {
            $structure instanceof AnatomicalStructure => ['structure', (int) $structure->getKey()],
            $organ instanceof Organ => ['organ', (int) $organ->getKey()],
            default => [null, null],
        };

        $this->analytics->record($user, [new LearningEventData(
            type: LearningEventType::TutorActionRun,
            occurredAt: CarbonImmutable::now(),
            contextType: $contextType,
            contextId: $contextId,
            payload: ['count' => (string) count($actions)],
        )]);
    }

    /**
     * `point_ask`, once per Point-and-Ask question (handover 22).
     *
     * Recorded here for the same reason as `tutor_action_run`: the events
     * endpoint does not accept it from the browser.
     */
    private function recordPointAsk(User $user, ?TutorIntent $intent, ?Organ $organ, ?AnatomicalStructure $structure): void
    {
        if (! $intent instanceof TutorIntent) {
            return;
        }

        [$contextType, $contextId] = match (true) {
            $structure instanceof AnatomicalStructure => ['structure', (int) $structure->getKey()],
            $organ instanceof Organ => ['organ', (int) $organ->getKey()],
            default => [null, null],
        };

        $this->analytics->record($user, [new LearningEventData(
            type: LearningEventType::PointAsk,
            occurredAt: CarbonImmutable::now(),
            contextType: $contextType,
            contextId: $contextId,
            payload: ['intent' => $intent->value],
        )]);
    }

    /*
    |---------------------------------------------------------------------------
    | RETRIEVAL SEAM — Handover 11 inserts here, and only here
    |---------------------------------------------------------------------------
    */

    /**
     * Fetch knowledge-base passages relevant to this question.
     *
     * **This method is the seam.** Handover 11 landed here and changed nothing
     * else in this file: everything downstream — the prompt, the sources array,
     * the source note, the message metadata, the API Resource, and the panel
     * that renders citations — was already written against a non-empty
     * `list<RetrievedChunk>` and needed no change when one arrived.
     *
     * The relevance threshold is applied inside RetrievalService, not here, so
     * an empty return keeps meaning "nothing was relevant" rather than "nothing
     * was indexed" — the distinction sourceNoteFor() depends on. A retrieval
     * outage also returns empty rather than throwing: the student still gets
     * taught, and the tutor still says the answer was not sourced
     * (docs/handovers/08-retrieval-seam.md §2).
     *
     * The organ and structure are passed in because the frozen
     * `LearningContext::retrievalFilters()` returns only `education_level`, and
     * docs/architecture.md §8.2 specifies `organ_id` and `structure_id` as
     * filters too. Reading them off the resolved models keeps the frozen
     * contract frozen.
     *
     * @return list<RetrievedChunk>
     */
    private function retrieveGrounding(
        LearningContext $context,
        string $question,
        ?Organ $organ,
        ?AnatomicalStructure $structure,
        string $studentQuestion = '',
        string $locale = 'en',
    ): array {
        $topK = (int) config('ai.retrieval.top_k', 5);

        foreach ($this->retrievalTiers($context, $organ, $structure) as $filters) {
            // The reader's language first, English when it has nothing
            // (handover 19, C8).
            $chunks = $this->retrieval->search(query: $question, topK: $topK, filters: $filters, locale: $locale);

            if ($chunks !== []) {
                return $chunks;
            }
        }

        // Lexical fallback over the indexed corpus. With VECTOR_STORE=null the
        // vector index starts every request empty, and NullProvider's hash
        // embeddings rank nothing above the threshold — but the corpus itself
        // is in knowledge_chunks, and a keyword match against it is real,
        // citable grounding.
        // The subject is narrowed from the question's own words first: with
        // nothing on screen, "where is the liver?" searches the liver guide.
        [$subjectOrgan, $subjectStructure] = $this->offline->subjectFrom($question, $organ, $structure, $locale);
        $limit = min(2, max(1, $topK));

        if ($locale !== RetrievalService::FALLBACK_LOCALE) {
            // The reader's own-language guide first: a Bangla question shares
            // its words with the Bangla corpus.
            $local = $this->excerpts->find(
                question: $studentQuestion,
                organ: $subjectOrgan,
                structure: $subjectStructure,
                limit: $limit,
                locale: $locale,
            );

            if ($local !== []) {
                return $local;
            }
        }

        return $this->excerpts->find(
            // The service's own default wording ("Explain the X.") carries no
            // words of the student's; searching on it would rank any sentence
            // that says "left" as relevant. A Bangla question has no words the
            // English corpus shares, so it searches on the subject alone.
            question: BanglaText::isBangla($studentQuestion) ? '' : $studentQuestion,
            organ: $subjectOrgan,
            structure: $subjectStructure,
            limit: $limit,
        );
    }

    /**
     * Strict first, then progressively relaxed (handover 18, W2-AI-BE item 3).
     *
     * The seeded knowledge corpus is tagged per organ (`structure_id` null) and
     * at one education level, so an exact organ + structure + level match
     * misses it for every selected structure and for every student not at that
     * level. Each tier keeps the organ filter — relaxing across organs would
     * cite a lung passage under a heart question.
     *
     * @return list<array<string, scalar|null>>
     */
    private function retrievalTiers(LearningContext $context, ?Organ $organ, ?AnatomicalStructure $structure): array
    {
        $level = $context->retrievalFilters();
        $organFilter = $organ instanceof Organ ? ['organ_id' => $organ->getKey()] : [];

        $tiers = [];

        if ($structure instanceof AnatomicalStructure) {
            $tiers[] = [...$level, ...$organFilter, 'structure_id' => $structure->getKey()];
            // Organ-level passages: an explicit null, which both stores treat
            // as "not tagged to any one structure".
            $tiers[] = [...$level, ...$organFilter, 'structure_id' => null];
            $tiers[] = [...$organFilter, 'structure_id' => null];
        } else {
            $tiers[] = [...$level, ...$organFilter];
            $tiers[] = $organFilter;
        }

        // Identical tiers would repeat the same search for nothing.
        $unique = [];

        foreach ($tiers as $tier) {
            if (! in_array($tier, $unique, true)) {
                $unique[] = $tier;
            }
        }

        return $unique;
    }

    /*
    |---------------------------------------------------------------------------
    | Pipeline internals
    |---------------------------------------------------------------------------
    */

    /**
     * @return array{0: ?Organ, 1: ?AnatomicalStructure}
     */
    private function resolveSubject(TutorRequestData $data, ?Organ $quizOrgan = null, string $locale = 'en'): array
    {
        if ($data->structureId !== null) {
            $structure = $this->anatomy->findPublishedStructure($data->structureId, $locale);

            // Published structures arrive with their organ already loaded, so
            // the organ costs nothing and an explicit slug is redundant.
            if ($structure instanceof AnatomicalStructure) {
                return [$structure->organ, $structure];
            }
        }

        if ($data->organSlug !== null) {
            $organ = $this->anatomy->findPublishedOrganBySlug($data->organSlug, $locale);

            if ($organ instanceof Organ) {
                return [$organ, null];
            }
        }

        if ($quizOrgan instanceof Organ) {
            // A hint for a quiz question is about that question's organ even
            // when nothing is selected on screen.
            return [$quizOrgan, null];
        }

        // An unpublished or unknown id is treated as no selection rather than as
        // an error: the student still asked a real question, and refusing it
        // because the editor unpublished a structure mid-session would be a
        // worse experience than answering it without an anchor.
        return [null, null];
    }

    private function questionFor(TutorRequestData $data, LearningContext $context, ?QuizQuestionContext $quiz = null, string $locale = 'en'): string
    {
        if ($data->question !== '') {
            return $data->question;
        }

        if ($quiz instanceof QuizQuestionContext && $data->task === TutorTask::Hint) {
            return Phrasebook::text('service.q_hint_quiz', $locale);
        }

        // A tapped chip with no text of its own asks its own question.
        if ($data->intent instanceof TutorIntent && $data->intent !== TutorIntent::Free && $data->task !== TutorTask::Hint) {
            return $data->intent->defaultQuestion($locale);
        }

        $subject = $context->structureName ?? $context->organName ?? Phrasebook::text('service.this_structure', $locale);

        return Phrasebook::text(match ($data->task) {
            TutorTask::Explain => 'service.q_explain',
            TutorTask::Hint => 'service.q_hint',
            TutorTask::Ask => 'service.q_ask',
        }, $locale, ['subject' => $subject]);
    }

    /**
     * The quiz question a hint is for, reduced to what the student can see.
     *
     * Visible means published, or an AI practice question generated for this
     * student and still awaiting review (handover 18 C2). Anything else is
     * treated as no question at all rather than an error, so the response
     * cannot be used to probe which ids exist.
     *
     * Only the stem, the option labels and the already client-visible authored
     * hint leave this method. The explanation, the rubric, `is_correct` and
     * `correct_structure_id` are never copied (invariant 4).
     *
     * @return array{context: QuizQuestionContext, organ: ?Organ}|null
     */
    private function quizQuestionFor(User $user, TutorRequestData $data, string $locale = 'en'): ?array
    {
        if ($data->questionId === null || $data->task !== TutorTask::Hint) {
            return null;
        }

        $question = Question::query()
            ->whereKey($data->questionId)
            ->with(['options:id,question_id,label', 'organ'])
            ->first();

        if (! $question instanceof Question || ! $this->studentMaySee($user, $question)) {
            return null;
        }

        // No coaching on a question the student is answering in an open exam.
        if ($this->assessment->inOpenExam($user, (int) $question->getKey())) {
            return null;
        }

        TranslationPreloader::load($locale, $question, $question->options);

        $metadata = is_array($question->metadata) ? $question->metadata : [];
        // The hint shown beside the question, in the student's language —
        // the same client-visible hint the quiz page already renders.
        $hint = $this->authoredHint($metadata, $locale);
        $organ = $question->organ;
        $stem = $question->translated('question', $locale);

        return [
            'context' => new QuizQuestionContext(
                stem: is_string($stem) && $stem !== '' ? $stem : $question->question,
                type: $question->type->value,
                optionLabels: $question->type === QuestionType::Mcq
                    ? $question->options
                        ->map(static fn (QuestionOption $option): string => (string) $option->translated('label', $locale))
                        ->values()
                        ->all()
                    : [],
                authoredHint: $hint,
            ),
            'organ' => $organ->status === OrganStatus::Published ? $organ : null,
        ];
    }

    /**
     * The authored hint in the student's language (`hint_bn`), else the
     * English one — the pair the quiz page already shows the student.
     *
     * @param  array<mixed>  $metadata
     */
    private function authoredHint(array $metadata, string $locale): ?string
    {
        foreach (["hint_{$locale}", 'hint'] as $key) {
            $hint = $metadata[$key] ?? null;

            if (is_string($hint) && trim($hint) !== '') {
                return $hint;
            }
        }

        return null;
    }

    private function studentMaySee(User $user, Question $question): bool
    {
        if ($question->status === QuestionStatus::Published) {
            return true;
        }

        $metadata = is_array($question->metadata) ? $question->metadata : [];

        return $question->status === QuestionStatus::Review
            && (int) ($metadata['generated_for_user_id'] ?? 0) === (int) $user->getKey();
    }

    /**
     * The thread this question continues, if the student owns one.
     *
     * Scoped to the passed-in user, so a `conversationId` naming someone else's
     * thread resolves to null and a new thread is started instead of appending
     * to it (docs/engineering.md §10: ownership is never trusted from a request
     * parameter).
     */
    private function findConversation(User $user, ?int $conversationId): ?Conversation
    {
        if ($conversationId === null) {
            return null;
        }

        return Conversation::query()
            ->where('user_id', $user->getKey())
            ->whereKey($conversationId)
            ->first();
    }

    /**
     * Open a new thread, anchored to whatever the student had selected.
     */
    private function startConversation(
        User $user,
        ?Organ $organ,
        ?AnatomicalStructure $structure,
        string $question,
    ): Conversation {
        [$contextType, $contextId] = match (true) {
            $structure instanceof AnatomicalStructure => [ConversationContextType::Structure, (int) $structure->getKey()],
            $organ instanceof Organ => [ConversationContextType::Organ, (int) $organ->getKey()],
            default => [ConversationContextType::General, null],
        };

        $conversation = new Conversation([
            'context_type' => $contextType,
            'context_id' => $contextId,
            'title' => Str::limit($question, 60),
        ]);

        $conversation->user()->associate($user);
        $conversation->save();

        return $conversation;
    }

    /**
     * Earlier turns, so a follow-up question makes sense.
     *
     * Capped by config: a long thread would otherwise grow every prompt until
     * most of it is history and the student's actual question is a footnote.
     *
     * @return list<array{role: string, content: string}>
     */
    private function historyFor(?Conversation $conversation): array
    {
        if (! $conversation instanceof Conversation) {
            return [];
        }

        $turns = (int) config('ai.tutor.history_turns', 6);

        $messages = ConversationMessage::query()
            ->where('conversation_id', $conversation->getKey())
            ->orderByDesc('id')
            ->limit($turns)
            ->get()
            ->reverse()
            ->values();

        return $messages
            ->map(static fn (ConversationMessage $message): array => [
                'role' => $message->role->value,
                'content' => $message->content,
            ])
            ->all();
    }

    /**
     * Persist the student's turn and the tutor's, in that order.
     *
     * Message metadata carries what a later audit needs — model, token usage,
     * whether the validator intervened, and the retrieved source ids — and
     * never the prompt, which contains student data.
     *
     * @param  list<RetrievedChunk>  $sources
     * @param  list<string>  $followUps
     */
    private function recordTurn(
        Conversation $conversation,
        string $question,
        ValidatedAnswer $validated,
        string $model,
        array $sources,
        array $followUps,
        string $source = TutorReply::SOURCE_AI,
    ): void {
        $conversation->messages()->create([
            'role' => MessageRole::User,
            'content' => $question,
        ]);

        $conversation->messages()->create([
            'role' => MessageRole::Assistant,
            'content' => $validated->answer,
            'metadata' => [
                'model' => $model,
                'source' => $source,
                'validator_replaced' => $validated->replaced,
                'validator_trimmed' => $validated->trimmed,
                'violation' => $validated->violation,
                'source_ids' => array_map(
                    static fn (RetrievedChunk $chunk): string => $chunk->id,
                    $sources,
                ),
                'follow_up_questions' => $followUps,
            ],
        ]);

        // Bump updated_at so the history list orders by real activity rather
        // than by when the thread was opened.
        $conversation->touch();
    }

    /**
     * The honest sentence that goes under an uncited answer.
     *
     * Generated here rather than asked of the model, so that "the tutor says
     * when it had no sources" is a property of this application and not a hope
     * about instruction-following. Returns null once real sources are cited —
     * the citation list is the statement at that point.
     *
     * @param  list<RetrievedChunk>  $sources
     * @param  list<string>  $curatedNotes
     */
    private function sourceNoteFor(
        array $sources,
        array $curatedNotes,
        ?AnatomicalStructure $structure,
        string $locale = 'en',
        bool $offline = false,
    ): ?string {
        if ($sources !== []) {
            return null;
        }

        if ($offline && Phrasebook::isBangla($locale)) {
            // Composed from the translated course notes, with the English
            // corpus deliberately left out (see respond()).
            return Phrasebook::text('service.note_offline', $locale);
        }

        if ($curatedNotes !== [] && $structure instanceof AnatomicalStructure) {
            $name = $structure->translated('name', $locale);

            return Phrasebook::text('service.note_curated', $locale, [
                'name' => is_string($name) && $name !== '' ? $name : $structure->name,
            ]);
        }

        return Phrasebook::text('service.note_general', $locale);
    }
}

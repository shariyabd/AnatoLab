<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Contracts\AIProviderInterface;
use App\Contracts\LearningContext;
use App\Enums\OrganStatus;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Exceptions\AIProviderException;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\AI\AIContextBuilder;
use App\Services\AI\Phrasebook;
use App\Services\AI\PromptBuilder;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Writes practice questions for one student (handover 18 §2.5, C3).
 *
 * With a real provider the model is asked for strict JSON and every item is
 * validated hard (McqValidator); invalid items are dropped, never repaired, and
 * the batch is topped up from the database templates. Offline — or when the
 * provider fails — every question comes from OfflineMcqGenerator.
 *
 * Output is stored, not returned: questions go into the bank with status
 * `review`, `generated_by_ai = true` and `metadata.generated_for_user_id`, so an
 * editor can promote good ones and an assessment session may serve them to the
 * student they were written for (C2). The answer key stays in `question_options`
 * where every other question keeps it; nothing here returns it.
 *
 * Takes the User and the models as arguments (invariant 1) and depends on
 * AIProviderInterface only (invariant 2).
 */
final class QuizmasterAgent
{
    private const OPTION_VALUES = ['a', 'b', 'c', 'd'];

    public function __construct(
        private readonly AIProviderInterface $provider,
        private readonly AIContextBuilder $contextBuilder,
        private readonly McqValidator $validator,
        private readonly OfflineMcqGenerator $offline,
    ) {}

    /**
     * Generate and store up to $count questions; returns their ids.
     *
     * @return list<int>
     */
    public function generate(
        User $user,
        Organ $organ,
        ?AnatomicalStructure $structure = null,
        int $count = 5,
        ?int $seed = null,
        string $locale = 'en',
    ): array {
        return $this->generateBatch($user, $organ, $structure, $count, $seed, $locale)->questionIds;
    }

    /**
     * As generate(), but also says whether a model wrote them.
     */
    public function generateBatch(
        User $user,
        Organ $organ,
        ?AnatomicalStructure $structure = null,
        int $count = 5,
        ?int $seed = null,
        string $locale = 'en',
    ): QuizBatch {
        $count = max(1, min($count, (int) config('ai.agents.quizmaster.max_count', 10)));

        if ($structure instanceof AnatomicalStructure && (int) $structure->organ_id !== (int) $organ->getKey()) {
            // A structure from another organ is a caller error; ignoring it is
            // safer than generating a heart quiz "about" the kidney cortex.
            $structure = null;
        }

        $structures = $organ->publishedStructures()->get();
        $seed ??= $this->defaultSeed($user, $organ, $structure);
        $seenStems = $this->bankStems($organ);
        $context = $this->contextBuilder->build($user, $organ, $structure, locale: $locale);
        $outsiders = $this->outsiders($organ);

        // Bangla is written whenever this organ's content has been translated,
        // whatever the requesting locale: a stored question then reads in
        // Bangla for any student who switches language later (handover 19).
        TranslationPreloader::load('bn', $organ, $structures, $outsiders);
        $translated = $organ->translated('name', 'bn') !== $organ->name;
        $bangla = Phrasebook::isBangla($locale);

        [$drafts, $rejected, $fromModel] = $this->fromModel($organ, $structure, $structures, $count, $seed, $seenStems, $context, $bangla);

        if (count($drafts) < $count) {
            $drafts = [...$drafts, ...$this->offline->generate(
                organ: $organ,
                structures: $structures,
                outsiders: $outsiders,
                focus: $structure,
                count: $count - count($drafts),
                seed: $seed,
                seenStems: $seenStems,
                validator: $this->validator,
                withBangla: $translated,
            )];
        }

        $ids = $this->store($user, $organ, $drafts, $seed);

        return new QuizBatch(
            questionIds: $ids,
            source: $fromModel > 0 ? QuizBatch::SOURCE_AI : QuizBatch::SOURCE_OFFLINE,
            rejected: $rejected,
        );
    }

    /**
     * Ask the model; keep only what validates.
     *
     * @param  Collection<int, AnatomicalStructure>  $structures
     * @param  array<string, true>  $seenStems
     * @return array{0: list<McqDraft>, 1: int, 2: int}
     */
    private function fromModel(
        Organ $organ,
        ?AnatomicalStructure $focus,
        Collection $structures,
        int $count,
        int $seed,
        array &$seenStems,
        LearningContext $context,
        bool $bangla = false,
    ): array {
        try {
            $response = $this->provider->chat(
                messages: [['role' => 'user', 'content' => $this->prompt($organ, $focus, $structures, $count, $bangla)]],
                options: [
                    'system' => $this->systemPrompt($bangla),
                    'max_tokens' => (int) config('ai.agents.quizmaster.max_tokens', 2000),
                    'temperature' => (float) config('ai.agents.quizmaster.temperature', 0.4),
                ],
            );
        } catch (AIProviderException $exception) {
            // Practice must not depend on the provider being up: fall back to
            // the database templates and log the outage for operators.
            Log::warning('Quizmaster fell back to offline generation.', ['reason' => $exception->getMessage()]);

            return [[], 0, 0];
        }

        if ($response->offline) {
            return [[], 0, 0];
        }

        $structureIds = [];

        foreach ($structures as $item) {
            $structureIds[mb_strtolower($item->name)] = (int) $item->getKey();
        }

        $accepted = [];
        $rejected = 0;
        $index = 0;

        foreach ($this->validator->itemsFrom($response->content) as $item) {
            if (count($accepted) >= $count) {
                break;
            }

            $draft = $this->validator->validate($item, $structureIds, $seenStems, $context, requireBangla: $bangla);

            if ($draft === null) {
                $rejected++;

                continue;
            }

            if ($draft->structureId === null && $focus instanceof AnatomicalStructure) {
                $draft = new McqDraft(
                    stem: $draft->stem,
                    options: $draft->options,
                    correctIndex: $draft->correctIndex,
                    explanation: $draft->explanation,
                    structureId: (int) $focus->getKey(),
                    difficulty: $draft->difficulty,
                    kind: $draft->kind,
                    translations: $draft->translations,
                );
            }

            // Models put the right answer first far more often than a quarter
            // of the time; a seeded rotation removes that tell.
            $accepted[] = $this->rotated($draft, ($seed + $index++) % 4);
        }

        return [$accepted, $rejected, count($accepted)];
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $structures
     */
    private function prompt(Organ $organ, ?AnatomicalStructure $focus, Collection $structures, int $count, bool $bangla = false): string
    {
        $notes = $structures->map(static function (AnatomicalStructure $structure) use ($bangla): string {
            $line = "- {$structure->name}";

            if ($bangla) {
                // The Bangla name the course uses, so the model does not coin
                // its own translation.
                $local = $structure->translated('name', 'bn');

                if (is_string($local) && $local !== $structure->name) {
                    $line .= " (বাংলা: {$local})";
                }
            }

            if (is_string($structure->function) && $structure->function !== '') {
                $line .= ": {$structure->function}";
            }

            if (is_string($structure->location) && $structure->location !== '') {
                $line .= " Location: {$structure->location}";
            }

            return $line;
        })->implode("\n");

        $scope = $focus instanceof AnatomicalStructure
            ? "Focus every question on the {$focus->name} of the {$organ->name}."
            : "Cover different parts of the {$organ->name}.";

        $blocks = [
            "Write {$count} multiple-choice anatomy questions about the {$organ->name}. {$scope}",
            "Use only facts from these curated notes:\n{$notes}",
            'Return JSON only, no prose, in exactly this shape: '
                .'{"questions":[{"stem":"...","options":["...","...","...","..."],"correct_index":0,'
                .'"explanation":"one sentence","structure":"the structure name from the notes, or null","difficulty":1'
                .($bangla ? ',"stem_bn":"...","options_bn":["...","...","...","..."],"explanation_bn":"..."' : '')
                .'}]}',
            'Rules: exactly 4 distinct options; exactly one correct; distractors are other real parts or facts '
                .'from the notes; the stem must not contain the correct option; difficulty is 1, 2 or 3.',
        ];

        if ($bangla) {
            $blocks[] = 'Also write every item in Bangla for a Bangladeshi secondary-school student: stem_bn, '
                .'options_bn (the same four options translated, in exactly the same order, so correct_index is right '
                .'for both) and explanation_bn. '.PromptBuilder::BANGLA_INSTRUCTION.' Use the Bangla names given '
                .'in the notes. Keep "structure" as the English name from the notes.';
        }

        return implode("\n\n", $blocks);
    }

    private function systemPrompt(bool $bangla = false): string
    {
        return 'You write multiple-choice anatomy questions for students aged 13 to 18. Educational anatomy and '
            .'physiology only; never diagnosis, symptoms, treatment or doses. Never invent a fact that is not in the '
            .'supplied notes. Output valid JSON and nothing else.'
            .($bangla ? ' Each item carries an English and a Bangla version.' : '');
    }

    /**
     * @param  list<McqDraft>  $drafts
     * @return list<int>
     */
    private function store(User $user, Organ $organ, array $drafts, int $seed): array
    {
        if ($drafts === []) {
            return [];
        }

        return DB::transaction(function () use ($user, $organ, $drafts, $seed): array {
            $ids = [];

            foreach ($drafts as $draft) {
                $question = Question::query()->create([
                    'organ_id' => $organ->getKey(),
                    'lesson_id' => null,
                    'type' => QuestionType::Mcq,
                    'question' => $draft->stem,
                    'difficulty' => $draft->difficulty,
                    'explanation' => $draft->explanation,
                    // Attribution for mastery (MasteryService reads it); an MCQ
                    // is graded by its options, never by this column.
                    'correct_structure_id' => $draft->structureId,
                    'metadata' => [
                        'generated_for_user_id' => (int) $user->getKey(),
                        'generator' => $draft->kind === 'ai' ? 'quizmaster:ai' : 'quizmaster:offline',
                        'template' => $draft->kind,
                        'seed' => $seed,
                    ],
                    'status' => QuestionStatus::Review,
                    'generated_by_ai' => true,
                ]);

                $bangla = $draft->translations['bn'] ?? null;

                if ($bangla !== null) {
                    // Stored as translations of the English row (C3): the
                    // answer key stays on the options, shared by both.
                    $question->setTranslations('bn', array_filter([
                        'question' => $bangla['stem'],
                        'explanation' => $bangla['explanation'],
                    ], static fn (string $value): bool => $value !== ''));
                }

                foreach ($draft->options as $index => $label) {
                    $option = $question->options()->create([
                        'label' => $label,
                        'value' => self::OPTION_VALUES[$index],
                        'is_correct' => $index === $draft->correctIndex,
                    ]);

                    if ($bangla !== null && isset($bangla['options'][$index])) {
                        $option->setTranslation('bn', 'label', $bangla['options'][$index]);
                    }
                }

                $ids[] = (int) $question->getKey();
            }

            return $ids;
        });
    }

    private function rotated(McqDraft $draft, int $shift): McqDraft
    {
        if ($shift === 0) {
            return $draft;
        }

        $rotate = static fn (array $options): array => [...array_slice($options, $shift), ...array_slice($options, 0, $shift)];
        $translations = [];

        foreach ($draft->translations as $locale => $translation) {
            $translations[$locale] = [...$translation, 'options' => $rotate($translation['options'])];
        }

        return new McqDraft(
            stem: $draft->stem,
            options: $rotate($draft->options),
            correctIndex: ($draft->correctIndex - $shift + 4) % 4,
            explanation: $draft->explanation,
            structureId: $draft->structureId,
            difficulty: $draft->difficulty,
            kind: $draft->kind,
            translations: $translations,
        );
    }

    /**
     * Stems already in this organ's published bank, so a practice set never
     * repeats a question the student can meet in a real exam.
     *
     * @return array<string, true>
     */
    private function bankStems(Organ $organ): array
    {
        $stems = [];

        foreach (Question::query()->published()->where('organ_id', $organ->getKey())->pluck('question') as $stem) {
            $stems[$this->validator->normalise((string) $stem)] = true;
        }

        return $stems;
    }

    /**
     * @return Collection<int, AnatomicalStructure>
     */
    private function outsiders(Organ $organ): Collection
    {
        return AnatomicalStructure::query()
            ->published()
            ->where('organ_id', '!=', $organ->getKey())
            ->whereHas('organ', static fn (Builder $query): Builder => $query->where('status', OrganStatus::Published))
            ->orderBy('id')
            ->get(['id', 'organ_id', 'name']);
    }

    /**
     * A fresh set per request that is still reproducible: the seed moves on
     * with every practice question already generated for this organ.
     */
    private function defaultSeed(User $user, Organ $organ, ?AnatomicalStructure $structure): int
    {
        $previous = Question::query()
            ->where('generated_by_ai', true)
            ->where('organ_id', $organ->getKey())
            ->where('status', QuestionStatus::Review)
            ->count();

        return (int) sprintf('%u', crc32(implode(':', [
            $user->getKey(),
            $organ->getKey(),
            $structure?->getKey() ?? 0,
            $previous,
        ])));
    }
}

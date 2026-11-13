<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ConditionCategory;
use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Enums\ModelFormat;
use App\Enums\OrganStatus;
use App\Enums\PathologyPreset;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Achievement;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Lesson;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Simulation;
use App\Services\Anatomy\AnatomyService;
use App\Services\Anatomy\AtlasService;
use App\Services\Lessons\LessonService;
use Database\Seeders\BodyContent\BodyContentValidator;
use Illuminate\Console\Command;
use Illuminate\Database\Seeder;
use JsonException;
use RuntimeException;

/**
 * Loads every organ's content from `database/seeders/data/body/<organ-slug>/`
 * (handover 19, contracts C2 and C4). The file format, its limits and the
 * checklist are in database/seeders/data/body/README.md.
 *
 * Per directory:
 *
 * - `en.php` — the English source. For a **new** organ it carries the organ's
 *   copy, its structures (with their model node names), its story, its
 *   conditions, its lessons and its question bank. For one of the nine organs
 *   AnatomySeeder already publishes it may add only `story` and `conditions`.
 * - `bn.php` — Bangla translations only, keyed by the English identifiers
 *   (structure slug, condition slug, lesson slug, question key or English
 *   stem, mission slug, simulation slug). Written to `content_translations`.
 *
 * **Publishing is gated on the model.** A new organ is published — status,
 * `models/bp3d/organs/<slug>.glb`, thumbnail, atlas placement and structure
 * anchors from `public/models/bp3d/manifest.json` when present — only when its
 * en.php exists **and** its GLB exists. Otherwise its taxonomy row is left as
 * the draft it is, untouched, and nothing else of it is written: content for
 * an organ a student cannot open is content nobody can check.
 *
 * `data/body/_shared/bn.php` translates what belongs to no one organ: body
 * systems and achievements.
 *
 * Idempotent: rows are matched on their identifiers and updated in place,
 * translations are upserts, and a second run produces the same database.
 * Every file is validated before anything is written, and an invalid file
 * fails the seed with every problem listed — never a half-seeded organ.
 */
final class BodyContentSeeder extends Seeder
{
    /**
     * Organs AnatomySeeder publishes with their own Tripo models (decision
     * D3). Their copy, structures, lessons and questions are owned elsewhere;
     * body content only adds a story and conditions, and translates.
     *
     * @var list<string>
     */
    public const EXISTING_ORGANS = [
        'heart', 'lungs', 'brain', 'liver', 'kidneys',
        'pancreas', 'intestine', 'eyeball', 'skin',
    ];

    public const SHARED_DIRECTORY = '_shared';

    private const DEFAULT_ACCENT = '#b5654a';

    /** @var array<string, array<string, mixed>>|null organ slug => manifest row */
    private ?array $manifest = null;

    /** @var list<Organ> */
    private array $touchedOrgans = [];

    private ?Command $console = null;

    /** @var list<Lesson> */
    private array $touchedLessons = [];

    /**
     * Both paths are overridable so a test can seed from fixtures instead of
     * the shipped data and the real public directory — the same pattern as
     * MeshIdentitySeeder. The container fills a nullable primitive with its
     * default, so `db:seed` needs no binding.
     */
    public function __construct(
        private readonly ?string $dataPath = null,
        private readonly ?string $publicPath = null,
    ) {}

    public function run(): void
    {
        foreach ($this->organDirectories() as $slug => $directory) {
            $en = self::load($directory.'/en.php');
            $bn = self::load($directory.'/bn.php') ?? [];
            $existing = in_array($slug, self::EXISTING_ORGANS, strict: true);

            BodyContentValidator::validate($slug, $en, $bn, $existing);

            $existing
                ? $this->seedExistingOrgan($slug, $en ?? [], $bn)
                : $this->seedNewOrgan($slug, $en ?? [], $bn);
        }

        $shared = self::load($this->dataPath().'/'.self::SHARED_DIRECTORY.'/bn.php');

        if ($shared !== null) {
            $this->seedShared($shared);
        }

        $this->forgetCaches();
    }

    /**
     * The node-identified GLB a new organ is published with.
     */
    public static function modelPathFor(string $slug): string
    {
        return "models/bp3d/organs/{$slug}.glb";
    }

    /*
    |---------------------------------------------------------------------------
    | Organs
    |---------------------------------------------------------------------------
    */

    /**
     * @param  array<array-key, mixed>  $en
     * @param  array<array-key, mixed>  $bn
     */
    private function seedExistingOrgan(string $slug, array $en, array $bn): void
    {
        $organ = Organ::query()->where('slug', $slug)->first();

        if (! $organ instanceof Organ) {
            $this->warn("Body content: [{$slug}] has not been seeded by AnatomySeeder; skipped.");

            return;
        }

        if (is_array($en['story'] ?? null)) {
            $this->seedStory($organ, $en['story']);
        }

        if (is_array($en['conditions'] ?? null)) {
            $this->seedConditions($organ, $en['conditions']);
        }

        $this->translate($organ, $bn);
        $this->touchedOrgans[] = $organ;
    }

    /**
     * @param  array<array-key, mixed>  $en
     * @param  array<array-key, mixed>  $bn
     */
    private function seedNewOrgan(string $slug, array $en, array $bn): void
    {
        if (! is_file($this->publicPath().'/'.self::modelPathFor($slug))) {
            $this->warn("Body content: [{$slug}] has content but no model at ".self::modelPathFor($slug).'; left as a draft.');

            return;
        }

        /** @var array<string, mixed> $copy */
        $copy = $en['organ'];
        $systemSlug = (string) $copy['system'];
        $system = BodySystem::query()->where('slug', $systemSlug)->first();

        if (! $system instanceof BodySystem) {
            throw new RuntimeException("Body content for [{$slug}] names body system [{$systemSlug}], which does not exist.");
        }

        $manifest = $this->manifestFor($slug);
        $organ = Organ::query()->where('slug', $slug)->first() ?? new Organ(['slug' => $slug]);

        $organ->fill([
            'body_system_id' => $system->getKey(),
            'name' => $copy['name'],
            'scientific_name' => $copy['scientific_name'] ?? $organ->scientific_name,
            'description' => $copy['description'],
            'tagline' => $copy['tagline'],
            'key_facts' => $copy['key_facts'],
            'did_you_know' => $copy['did_you_know'],
            'medical_importance' => $copy['medical_importance'],
            'model_path' => self::modelPathFor($slug),
            'model_format' => ModelFormat::Glb,
            'thumbnail_path' => "images/organs/{$slug}.webp",
            'accent_color' => $copy['accent_color'] ?? ($organ->exists ? $organ->accent_color : self::DEFAULT_ACCENT),
            'status' => OrganStatus::Published,
        ]);

        $placement = self::placementFrom($manifest);

        if ($placement !== null) {
            $organ->atlas_placement = $placement;
        }

        $organ->save();

        /** @var list<array<string, mixed>> $structures */
        $structures = $en['structures'];
        $this->seedStructures($organ, $structures, $manifest);

        /** @var array<string, mixed> $story */
        $story = $en['story'];
        $this->seedStory($organ, $story);

        /** @var list<array<string, mixed>> $conditions */
        $conditions = $en['conditions'];
        $this->seedConditions($organ, $conditions);

        /** @var list<array<string, mixed>> $lessons */
        $lessons = $en['lessons'];

        foreach ($lessons as $lesson) {
            $this->seedLesson($organ, $lesson);
        }

        /** @var list<array<string, mixed>> $questions */
        $questions = $en['questions'];

        foreach ($questions as $question) {
            $this->seedQuestion($organ, $question);
        }

        $this->translate($organ, $bn);
        $this->touchedOrgans[] = $organ;
    }

    /**
     * Upsert the authored structures; unpublish any the file no longer names.
     *
     * A structure is published when the model is known to contain its node:
     * the manifest lists it, or there is no manifest row to check against (the
     * GLB is on disk and C1 names every node `<organ>__<structure>`). A node the
     * manifest does not list would be a hotspot on nothing, so it stays hidden.
     *
     * @param  list<array<string, mixed>>  $structures
     * @param  array<string, mixed>|null  $manifest
     */
    private function seedStructures(Organ $organ, array $structures, ?array $manifest): void
    {
        $anchors = self::anchorsFrom($manifest);
        $slugs = [];

        foreach ($structures as $definition) {
            $slug = (string) $definition['slug'];
            $node = (string) $definition['node'];
            $slugs[] = $slug;

            $structure = AnatomicalStructure::query()
                ->where('organ_id', $organ->getKey())
                ->where('slug', $slug)
                ->first() ?? new AnatomicalStructure(['slug' => $slug]);

            $structure->organ_id = (int) $organ->getKey();

            /** @var array<string, mixed> $metadata */
            $metadata = $structure->metadata ?? [];
            $metadata['source'] = 'body-content';

            $structure->fill([
                'ta_term' => $definition['taTerm'] ?? null,
                'name' => $definition['name'],
                'description' => $definition['description'],
                'function' => $definition['function'],
                'location' => $definition['location'],
                'difficulty' => $definition['difficulty'],
                'anchor_position' => $anchors[$node] ?? self::vector($definition['anchor'] ?? null),
                'model_object_name' => $node,
                'metadata' => $metadata,
                'is_published' => $manifest === null || array_key_exists($node, $anchors),
            ]);

            if ($manifest !== null && ! array_key_exists($node, $anchors)) {
                $this->warn("Body content: [{$node}] is not in the manifest; the structure stays unpublished.");
            }

            $structure->save();
        }

        AnatomicalStructure::query()
            ->where('organ_id', $organ->getKey())
            ->whereNotIn('slug', $slugs)
            ->where('is_published', true)
            ->get()
            ->each(static function (AnatomicalStructure $stale): void {
                $stale->is_published = false;
                $stale->save();
            });
    }

    /**
     * @param  array<array-key, mixed>  $story
     */
    private function seedStory(Organ $organ, array $story): void
    {
        OrganStory::query()->updateOrCreate(
            ['organ_id' => $organ->getKey()],
            [
                'how_it_works' => $story['how_it_works'],
                'needs' => $story['needs'],
                'harms' => $story['harms'],
                'communication' => array_map(
                    static fn (array $link): array => [
                        'partner' => $link['partner'],
                        'organ' => $link['organ'] ?? null,
                        'channel' => $link['channel'],
                        'message' => $link['message'],
                    ],
                    $story['communication'],
                ),
                'narration' => $story['narration'],
                'daily_numbers' => $story['daily_numbers'] ?? [],
            ],
        );
    }

    /**
     * Make the organ's conditions exactly the authored set, in authored order.
     *
     * @param  array<array-key, mixed>  $conditions
     */
    private function seedConditions(Organ $organ, array $conditions): void
    {
        $slugs = [];

        foreach (array_values($conditions) as $position => $condition) {
            $slugs[] = $condition['slug'];

            OrganCondition::query()->updateOrCreate(
                ['organ_id' => $organ->getKey(), 'slug' => $condition['slug']],
                [
                    'name' => $condition['name'],
                    'category' => ConditionCategory::from($condition['category']),
                    'visual_preset' => PathologyPreset::from($condition['visual_preset']),
                    'intensity' => (float) ($condition['intensity'] ?? 0.6),
                    'target_structure' => $condition['target_structure'] ?? null,
                    'summary' => $condition['summary'],
                    'causes' => array_values($condition['causes']),
                    'signs' => array_values($condition['signs']),
                    'prevention' => array_values($condition['prevention']),
                    'is_published' => true,
                    'position' => $position,
                ],
            );
        }

        OrganCondition::query()
            ->where('organ_id', $organ->getKey())
            ->whereNotIn('slug', $slugs)
            ->get()
            ->each(static fn (OrganCondition $stale) => $stale->delete());
    }

    /*
    |---------------------------------------------------------------------------
    | Lessons and questions (new organs)
    |---------------------------------------------------------------------------
    |
    | The same shapes OrganLessonSeeder and QuestionBankSeeder read, so a
    | content lane writes one kind of lesson and one kind of question
    | wherever the organ lives. Knowledge checks become lesson-bound MCQs and
    | the step keeps only `{prompt, reference}` (invariant 4).
    */

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedLesson(Organ $organ, array $definition): void
    {
        $difficulty = $definition['difficulty'] instanceof DifficultyPreference
            ? $definition['difficulty']
            : DifficultyPreference::from((string) $definition['difficulty']);

        $steps = [];
        $checks = [];

        /** @var list<array<string, mixed>> $authored */
        $authored = $definition['steps'];

        foreach ($authored as $step) {
            if (($step['type'] ?? null) === LessonStepType::KnowledgeCheck->value) {
                $checks[] = [$step['payload'], $step['question']];
            }

            unset($step['question']);
            $steps[] = $step;
        }

        $existing = Lesson::query()->where('slug', $definition['slug'])->first();

        if ($existing instanceof Lesson && $existing->organ_id !== (int) $organ->getKey()) {
            throw new RuntimeException("Lesson slug [{$definition['slug']}] already belongs to another organ.");
        }

        $lesson = Lesson::query()->updateOrCreate(
            ['slug' => $definition['slug']],
            [
                'organ_id' => $organ->getKey(),
                'title' => $definition['title'],
                'description' => $definition['description'],
                'objective' => $definition['objective'],
                'difficulty' => $difficulty,
                'estimated_minutes' => $definition['estimated_minutes'],
                'content' => ['steps' => $steps],
                'status' => LessonStatus::Published,
            ],
        );

        foreach ($checks as [$payload, $question]) {
            $row = Question::query()->updateOrCreate(
                ['organ_id' => $organ->getKey(), 'question' => $payload['prompt']],
                [
                    'lesson_id' => $lesson->getKey(),
                    'type' => QuestionType::Mcq,
                    'difficulty' => match ($difficulty) {
                        DifficultyPreference::Beginner => 1,
                        DifficultyPreference::Intermediate => 2,
                        DifficultyPreference::Advanced => 3,
                    },
                    'explanation' => $question['explanation'],
                    'correct_structure_id' => null,
                    'metadata' => [
                        'reference' => $payload['reference'],
                        'lesson_slug' => $lesson->slug,
                        'key' => $payload['reference'],
                    ],
                    'status' => QuestionStatus::Published,
                    'generated_by_ai' => false,
                ],
            );

            $this->replaceOptions($row, $question['options']);
        }

        $this->touchedLessons[] = $lesson;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedQuestion(Organ $organ, array $definition): void
    {
        $type = QuestionType::from((string) $definition['type']);
        $key = (string) $definition['key'];
        $correctStructureId = null;

        if ($type === QuestionType::Spatial) {
            $correctStructureId = AnatomicalStructure::query()
                ->where('organ_id', $organ->getKey())
                ->where('slug', $definition['answer'])
                ->value('id');

            if ($correctStructureId === null) {
                return;
            }
        }

        /** @var array<string, mixed> $authored */
        $authored = is_array($definition['metadata'] ?? null) ? $definition['metadata'] : [];
        $metadata = ['key' => $key] + $authored;

        $question = $this->findQuestion($organ, $key, (string) $definition['question']) ?? new Question;

        // Translations written on a previous run live in `metadata` beside the
        // English rubric and hint; the English definition must not erase them.
        $previous = $question->metadata ?? [];

        foreach (['rubric_bn', 'hint_bn'] as $kept) {
            if (array_key_exists($kept, $previous)) {
                $metadata[$kept] = $previous[$kept];
            }
        }

        $question->fill([
            'organ_id' => $organ->getKey(),
            'lesson_id' => null,
            'type' => $type,
            'question' => $definition['question'],
            'difficulty' => $definition['difficulty'],
            'explanation' => $definition['explanation'],
            'correct_structure_id' => $correctStructureId,
            'metadata' => $metadata,
            'status' => QuestionStatus::Published,
            'generated_by_ai' => false,
        ]);
        $question->save();

        /** @var list<array{value: string, label: string, correct?: bool}> $options */
        $options = $type === QuestionType::Mcq ? $definition['options'] : [];
        $this->replaceOptions($question, $options);
    }

    /**
     * @param  list<array{value: string, label: string, correct?: bool}>  $options
     */
    private function replaceOptions(Question $question, array $options): void
    {
        $values = array_map(static fn (array $option): string => $option['value'], $options);

        QuestionOption::query()
            ->where('question_id', $question->getKey())
            ->whereNotIn('value', $values)
            ->delete();

        foreach ($options as $option) {
            QuestionOption::query()->updateOrCreate(
                ['question_id' => $question->getKey(), 'value' => $option['value']],
                ['label' => $option['label'], 'is_correct' => $option['correct'] ?? false],
            );
        }
    }

    /**
     * A question by its stable key, or by its English stem — which is the only
     * identity the questions QuestionBankSeeder and the lesson seeders wrote
     * before keys existed.
     */
    private function findQuestion(Organ $organ, string $key, ?string $stem = null): ?Question
    {
        return Question::query()
            ->where('organ_id', $organ->getKey())
            ->where('metadata->key', $key)
            ->first()
            ?? Question::query()
                ->where('organ_id', $organ->getKey())
                ->where('metadata->reference', $key)
                ->first()
            ?? Question::query()
                ->where('organ_id', $organ->getKey())
                ->where('question', $stem ?? $key)
                ->first();
    }

    /*
    |---------------------------------------------------------------------------
    | Translations (bn.php)
    |---------------------------------------------------------------------------
    */

    /**
     * @param  array<array-key, mixed>  $bn
     */
    private function translate(Organ $organ, array $bn): void
    {
        $locale = 'bn';

        if (is_array($bn['organ'] ?? null)) {
            $organ->setTranslations($locale, self::filled($bn['organ']));
        }

        foreach (self::map($bn['structures'] ?? null) as $slug => $fields) {
            $structure = AnatomicalStructure::query()
                ->where('organ_id', $organ->getKey())
                ->where('slug', $slug)
                ->first();

            if (! $structure instanceof AnatomicalStructure) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates structure [{$slug}], which the organ does not have.");
            }

            $structure->setTranslations($locale, self::filled($fields));
        }

        if (is_array($bn['story'] ?? null)) {
            $story = OrganStory::query()->where('organ_id', $organ->getKey())->first();

            if (! $story instanceof OrganStory) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates a story, and the organ has none in en.php.");
            }

            $story->setTranslations($locale, self::filled($bn['story']));
        }

        foreach (self::map($bn['conditions'] ?? null) as $slug => $fields) {
            $condition = OrganCondition::query()
                ->where('organ_id', $organ->getKey())
                ->where('slug', $slug)
                ->first();

            if (! $condition instanceof OrganCondition) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates condition [{$slug}], which is not in en.php.");
            }

            $condition->setTranslations($locale, self::filled($fields));
        }

        foreach (self::map($bn['lessons'] ?? null) as $slug => $fields) {
            $this->translateLesson($organ, $slug, $fields, $locale);
        }

        foreach (self::map($bn['questions'] ?? null) as $key => $fields) {
            $question = $this->findQuestion($organ, $key);

            if (! $question instanceof Question) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates question [{$key}], which matches no question key or English stem.");
            }

            $this->translateQuestion($question, $fields, $locale);
        }

        foreach (self::map($bn['missions'] ?? null) as $slug => $fields) {
            $mission = Mission::query()->where('slug', $slug)->where('organ_id', $organ->getKey())->first();

            if (! $mission instanceof Mission) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates mission [{$slug}], which is not one of its missions.");
            }

            $translation = self::filled(array_intersect_key($fields, ['title' => true, 'description' => true]));

            if (is_array($fields['steps'] ?? null)) {
                $translation['configuration'] = ['steps' => array_values($fields['steps'])];
            }

            $mission->setTranslations($locale, $translation);
        }

        foreach (self::map($bn['simulations'] ?? null) as $slug => $fields) {
            $simulation = Simulation::query()->where('slug', $slug)->where('organ_id', $organ->getKey())->first();

            if (! $simulation instanceof Simulation) {
                throw new RuntimeException("bn.php for [{$organ->slug}] translates simulation [{$slug}], which is not one of its simulations.");
            }

            $simulation->setTranslations($locale, self::filled($fields));
        }
    }

    /**
     * @param  array<array-key, mixed>  $fields
     */
    private function translateLesson(Organ $organ, string $slug, array $fields, string $locale): void
    {
        $lesson = Lesson::query()->where('slug', $slug)->first();

        if (! $lesson instanceof Lesson || $lesson->organ_id !== (int) $organ->getKey()) {
            throw new RuntimeException("bn.php for [{$organ->slug}] translates lesson [{$slug}], which is not one of its lessons.");
        }

        $translation = self::filled(array_intersect_key($fields, ['title' => true, 'description' => true, 'objective' => true]));

        /** @var array<array-key, mixed> $englishSteps */
        $englishSteps = is_array($lesson->content['steps'] ?? null) ? $lesson->content['steps'] : [];

        if (is_array($fields['steps'] ?? null)) {
            $steps = [];

            foreach ($englishSteps as $index => $englishStep) {
                $step = $fields['steps'][$index] ?? null;

                if (! is_array($step)) {
                    $steps[$index] = [];

                    continue;
                }

                $question = $step['question'] ?? null;
                unset($step['question']);
                $steps[$index] = $step;

                if (is_array($englishStep) && ($englishStep['type'] ?? null) === LessonStepType::KnowledgeCheck->value) {
                    $this->translateCheckpoint($lesson, $englishStep, $step, is_array($question) ? $question : [], $locale);
                }
            }

            $translation['content'] = ['steps' => array_values($steps)];
        }

        $lesson->setTranslations($locale, $translation);
        $this->touchedLessons[] = $lesson;
    }

    /**
     * The graded MCQ behind a knowledge check: its stem is the step's prompt.
     *
     * @param  array<array-key, mixed>  $englishStep
     * @param  array<array-key, mixed>  $step
     * @param  array<array-key, mixed>  $question
     */
    private function translateCheckpoint(Lesson $lesson, array $englishStep, array $step, array $question, string $locale): void
    {
        $reference = $englishStep['payload']['reference'] ?? null;
        $prompt = $englishStep['payload']['prompt'] ?? null;

        $row = Question::query()
            ->where('lesson_id', $lesson->getKey())
            ->where(static fn ($query) => $query
                ->where('metadata->reference', $reference)
                ->orWhere('question', $prompt))
            ->first();

        if (! $row instanceof Question) {
            return;
        }

        $fields = [];

        if (is_string($step['payload']['prompt'] ?? null)) {
            $fields['question'] = $step['payload']['prompt'];
        }

        if (is_string($question['explanation'] ?? null)) {
            $fields['explanation'] = $question['explanation'];
        }

        if (is_array($question['options'] ?? null)) {
            $fields['options'] = $question['options'];
        }

        $this->translateQuestion($row, $fields, $locale);
    }

    /**
     * @param  array<array-key, mixed>  $fields
     */
    private function translateQuestion(Question $question, array $fields, string $locale): void
    {
        $question->setTranslations($locale, self::filled(array_intersect_key($fields, ['question' => true, 'explanation' => true])));

        /** @var array<string, mixed> $metadata */
        $metadata = $question->metadata ?? [];
        $dirty = false;

        if (is_string($fields['hint'] ?? null) && trim($fields['hint']) !== '') {
            $metadata['hint_'.$locale] = $fields['hint'];
            $dirty = true;
        }

        if (is_array($fields['rubric'] ?? null)) {
            // Beside the English rubric, never in content_translations: it is
            // an answer key and stays with the rest of `metadata`, which no
            // student-facing Resource serialises (invariant 4).
            $metadata['rubric_'.$locale] = $fields['rubric'];
            $dirty = true;
        }

        if ($dirty) {
            $question->metadata = $metadata;
            $question->save();
        }

        foreach (self::map($fields['options'] ?? null) as $value => $label) {
            if (! is_string($label) || trim($label) === '') {
                continue;
            }

            $option = QuestionOption::query()
                ->where('question_id', $question->getKey())
                ->where('value', $value)
                ->first();

            if (! $option instanceof QuestionOption) {
                throw new RuntimeException("Translation names option [{$value}] of question [{$question->getKey()}], which has no such option.");
            }

            $option->setTranslation($locale, 'label', $label);
        }
    }

    /**
     * @param  array<array-key, mixed>  $shared
     */
    private function seedShared(array $shared): void
    {
        foreach (self::map($shared['systems'] ?? null) as $slug => $fields) {
            $system = BodySystem::query()->where('slug', $slug)->first();

            if ($system instanceof BodySystem) {
                $system->setTranslations('bn', self::filled(array_intersect_key($fields, ['name' => true, 'description' => true])));
            }
        }

        foreach (self::map($shared['achievements'] ?? null) as $slug => $fields) {
            $achievement = Achievement::query()->where('slug', $slug)->first();

            if ($achievement instanceof Achievement) {
                $achievement->setTranslations('bn', self::filled(array_intersect_key($fields, ['name' => true, 'description' => true])));
            }
        }

        foreach (Organ::query()->get() as $organ) {
            $this->touchedOrgans[] = $organ;
        }
    }

    /*
    |---------------------------------------------------------------------------
    | Files, manifest, caches
    |---------------------------------------------------------------------------
    */

    /**
     * @return array<string, string> organ slug => directory, sorted
     */
    private function organDirectories(): array
    {
        $directories = glob($this->dataPath().'/*', GLOB_ONLYDIR);
        $found = [];

        foreach ($directories === false ? [] : $directories as $directory) {
            $slug = basename($directory);

            if (! str_starts_with($slug, '_')) {
                $found[$slug] = $directory;
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private static function load(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $data = require $path;

        if (! is_array($data)) {
            throw new RuntimeException("{$path} must return an array.");
        }

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function manifestFor(string $slug): ?array
    {
        if ($this->manifest === null) {
            $this->manifest = [];
            $path = $this->publicPath().'/models/bp3d/manifest.json';

            if (is_file($path)) {
                try {
                    $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException $exception) {
                    throw new RuntimeException("{$path} is not valid JSON: {$exception->getMessage()}");
                }

                foreach (is_array($decoded['organs'] ?? null) ? $decoded['organs'] : [] as $row) {
                    if (is_array($row) && is_string($row['slug'] ?? null)) {
                        $this->manifest[$row['slug']] = $row;
                    }
                }
            }
        }

        return $this->manifest[$slug] ?? null;
    }

    /**
     * @param  array<string, mixed>|null  $manifest
     * @return array<string, mixed>|null
     */
    private static function placementFrom(?array $manifest): ?array
    {
        $placement = $manifest['placement'] ?? null;

        if (! is_array($placement)) {
            return null;
        }

        $clean = [
            'position' => self::vector($placement['position'] ?? null),
            'size' => is_int($placement['size'] ?? null) || is_float($placement['size'] ?? null) ? (float) $placement['size'] : 0.0,
            'rotation' => self::vector($placement['rotation'] ?? null),
        ];

        if (($placement['mirror'] ?? false) === true) {
            $clean['mirror'] = true;
        }

        return AtlasService::isValidPlacement($clean) ? $clean : null;
    }

    /**
     * @param  array<string, mixed>|null  $manifest
     * @return array<string, list<float>> node => anchor in FIT_SIZE space
     */
    private static function anchorsFrom(?array $manifest): array
    {
        $anchors = [];

        foreach (is_array($manifest['structures'] ?? null) ? $manifest['structures'] : [] as $structure) {
            if (is_array($structure) && is_string($structure['node'] ?? null)) {
                $anchors[$structure['node']] = self::vector($structure['anchor'] ?? null);
            }
        }

        return $anchors;
    }

    /**
     * @return list<float>
     */
    private static function vector(mixed $value): array
    {
        if (! is_array($value) || count($value) !== 3) {
            return [0.0, 0.0, 0.0];
        }

        return array_map(
            static fn (mixed $component): float => is_int($component) || is_float($component) ? (float) $component : 0.0,
            array_values($value),
        );
    }

    /**
     * Drop empty strings and nulls: an untranslated field falls back to
     * English, so writing a blank would only hide that it is missing.
     *
     * @param  array<array-key, mixed>  $fields
     * @return array<string, mixed>
     */
    private static function filled(array $fields): array
    {
        $filled = [];

        foreach ($fields as $field => $value) {
            if ($value === null || (is_string($value) && trim($value) === '')) {
                continue;
            }

            $filled[(string) $field] = $value;
        }

        return $filled;
    }

    /**
     * @return array<string, mixed>
     */
    private static function map(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $map = [];

        foreach ($value as $key => $item) {
            $map[(string) $key] = $item;
        }

        return $map;
    }

    /**
     * Translations are written beside rows, so no model observer saw them.
     */
    private function forgetCaches(): void
    {
        $anatomy = app(AnatomyService::class);
        $lessons = app(LessonService::class);

        foreach ($this->touchedOrgans as $organ) {
            $anatomy->forgetOrganContent($organ);
        }

        foreach ($this->touchedLessons as $lesson) {
            $lessons->forgetLesson($lesson);
        }
    }

    /**
     * A console line when run by `db:seed`; silent when a test runs the seeder
     * directly. Nothing here is an error — an organ waiting for its model is
     * the normal state of the roadmap.
     */
    private function warn(string $message): void
    {
        $this->console?->warn($message);
    }

    /**
     * Keep our own nullable handle on the console: the parent's `$command` is
     * typed as always set, and it is not when a test runs the seeder directly.
     *
     * @return $this
     */
    public function setCommand(Command $command)
    {
        $this->console = $command;

        return parent::setCommand($command);
    }

    private function dataPath(): string
    {
        return rtrim($this->dataPath ?? __DIR__.'/data/body', '/');
    }

    private function publicPath(): string
    {
        return rtrim($this->publicPath ?? public_path(), '/');
    }
}

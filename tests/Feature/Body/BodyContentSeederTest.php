<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use Database\Seeders\BodyContent\BodyContentValidator;
use Illuminate\Support\Facades\File;
use Tests\Support\BodyContentFixture;

/*
| BodyContentSeeder (handover 19, contracts C2 and C4): publish gating,
| idempotency, translations, and the shipped files' validity.
*/

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('leaves a new organ as its draft row when its model is missing', function (): void {
    $draft = BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach');

    $this->fixture->seeder()->run();

    $draft->refresh();
    expect($draft->status)->toBe(OrganStatus::Draft)
        ->and($draft->model_path)->toBe('models/pending/stomach.glb')
        ->and(AnatomicalStructure::query()->where('organ_id', $draft->id)->count())->toBe(0)
        ->and(OrganStory::query()->count())->toBe(0)
        ->and(Lesson::query()->count())->toBe(0)
        ->and(Question::query()->count())->toBe(0)
        ->and(ContentTranslation::query()->count())->toBe(0);
});

it('publishes a new organ once both its content and its model exist', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')
        ->withModel('stomach')
        ->withManifest([BodyContentFixture::stomachManifestRow()]);

    $this->fixture->seeder()->run();

    $organ = Organ::query()->where('slug', 'stomach')->sole();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe('models/bp3d/organs/stomach.glb')
        ->and($organ->thumbnail_path)->toBe('images/organs/stomach.webp')
        ->and($organ->tagline)->toBe('The body’s mixing bowl')
        ->and($organ->key_facts)->toHaveCount(6)
        ->and($organ->atlas_placement)->toMatchArray(['size' => 0.7824])
        ->and($organ->atlas_placement['position'])->toBe([0.2265, 1.842, 0.2164]);

    $fundus = AnatomicalStructure::query()->where('organ_id', $organ->id)->where('slug', 'fundus')->sole();

    expect($fundus->is_published)->toBeTrue()
        ->and($fundus->model_object_name)->toBe('stomach__fundus')
        ->and($fundus->ta_term)->toBe('Fundus gastricus')
        ->and($fundus->anchor_position)->toBe([0.9625, 1.5869, -0.652])
        ->and(AnatomicalStructure::query()->where('organ_id', $organ->id)->published()->count())->toBe(8);

    expect(OrganStory::query()->where('organ_id', $organ->id)->exists())->toBeTrue()
        ->and(OrganCondition::query()->where('organ_id', $organ->id)->orderBy('position')->pluck('slug')->all())
        ->toBe(['gastritis', 'peptic-ulcer', 'stomach-cancer', 'atrophic-gastritis'])
        ->and(Lesson::query()->where('organ_id', $organ->id)->published()->count())->toBe(2)
        ->and(Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->count())->toBeGreaterThanOrEqual(12)
        ->and(Question::query()->where('organ_id', $organ->id)->whereNotNull('lesson_id')->count())->toBe(2);
});

it('keeps a structure whose node the manifest does not list unpublished', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')
        ->withModel('stomach')
        ->withManifest([BodyContentFixture::stomachManifestRow(['stomach__fundus', 'stomach__body'])]);

    $this->fixture->seeder()->run();

    $published = AnatomicalStructure::query()->published()->pluck('slug')->sort()->values()->all();

    expect($published)->toBe(['body', 'fundus']);
});

it('publishes without a manifest, trusting the C1 node names', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')->withModel('stomach');

    $this->fixture->seeder()->run();

    $organ = Organ::query()->where('slug', 'stomach')->sole();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and(AnatomicalStructure::query()->published()->count())->toBe(8);
});

it('is idempotent', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')
        ->withModel('stomach')
        ->withManifest([BodyContentFixture::stomachManifestRow()]);

    $counts = static fn (): array => [
        'organs' => Organ::query()->count(),
        'structures' => AnatomicalStructure::query()->count(),
        'stories' => OrganStory::query()->count(),
        'conditions' => OrganCondition::query()->count(),
        'lessons' => Lesson::query()->count(),
        'questions' => Question::query()->count(),
        'options' => QuestionOption::query()->count(),
        'translations' => ContentTranslation::query()->count(),
    ];

    $this->fixture->seeder()->run();
    $first = $counts();
    $firstStem = Question::query()->where('metadata->key', 'stomach.short.acid')->sole()->metadata;

    $this->fixture->seeder()->run();

    expect($counts())->toBe($first)
        ->and($first['translations'])->toBeGreaterThan(100)
        ->and(Question::query()->where('metadata->key', 'stomach.short.acid')->sole()->metadata)->toBe($firstStem);
});

it('writes the Bangla translations beside the English rows', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')->withModel('stomach');

    $this->fixture->seeder()->run();

    $organ = Organ::query()->where('slug', 'stomach')->sole();
    $question = Question::query()->where('metadata->key', 'stomach.short.acid')->sole();
    $checkpoint = Question::query()->where('metadata->reference', 'stomach-regions-and-a-meal.pylorus')->sole();
    $option = QuestionOption::query()->where('question_id', $checkpoint->id)->where('value', 'pylorus')->sole();
    $lesson = Lesson::query()->where('slug', 'stomach-regions-and-a-meal')->sole();

    expect($organ->name)->toBe('Stomach')
        ->and($organ->translated('name', 'bn'))->toBe('পাকস্থলী')
        ->and($organ->translated('key_facts', 'bn')[0]['label'])->toBe('অবস্থান')
        ->and($question->metadata['rubric_bn']['accepted'])->toContain('হাইড্রোক্লোরিক')
        ->and($question->metadata['rubric']['accepted'])->toContain('hydrochloric')
        ->and($checkpoint->translated('question', 'bn'))->toBe('পাকস্থলীর কোন অংশ নিয়ন্ত্রণ করে কাইম কত দ্রুত ডিওডেনামে যাবে?')
        ->and($option->translated('label', 'bn'))->toBe('পাইলোরাস')
        ->and($option->is_correct)->toBeTrue()
        ->and($lesson->translated('title', 'bn'))->toBe('পাকস্থলী: খাবার কোথায় যায়');
});

it('only lets an existing organ add a story and conditions', function (): void {
    $this->fixture->withFiles('heart', ['organ' => ['name' => 'Heart'], 'story' => []]);

    expect(fn () => $this->fixture->seeder()->run())
        ->toThrow(RuntimeException::class, 'may only add `story` and `conditions`');
});

it('adds a story and conditions to an existing organ and translates its content', function (): void {
    $organ = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $structure = AnatomicalStructure::factory()->published()->for($organ)->create(['slug' => 'aorta', 'name' => 'Aorta']);
    $question = Question::factory()->published()->for($organ)->create(['question' => 'Which chamber pumps to the body?']);

    $en = require database_path('seeders/data/body/stomach/en.php');
    $story = $en['story'];
    $story['communication'][0]['organ'] = 'brain';
    $conditions = array_map(static function (array $condition): array {
        $condition['target_structure'] = null;

        return $condition;
    }, array_slice($en['conditions'], 0, 2));

    $this->fixture->withFiles('heart', ['story' => $story, 'conditions' => $conditions], [
        'organ' => ['name' => 'হৃৎপিণ্ড'],
        'structures' => ['aorta' => ['name' => 'মহাধমনি']],
        'questions' => ['Which chamber pumps to the body?' => ['question' => 'কোন প্রকোষ্ঠ শরীরে রক্ত পাম্প করে?']],
    ]);

    $this->fixture->seeder()->run();

    expect(OrganStory::query()->where('organ_id', $organ->id)->exists())->toBeTrue()
        ->and(OrganCondition::query()->where('organ_id', $organ->id)->count())->toBe(2)
        ->and($organ->fresh()?->translated('name', 'bn'))->toBe('হৃৎপিণ্ড')
        ->and($structure->fresh()?->translated('name', 'bn'))->toBe('মহাধমনি')
        ->and($question->fresh()?->translated('question', 'bn'))->toBe('কোন প্রকোষ্ঠ শরীরে রক্ত পাম্প করে?');
});

it('fails loudly on a translation that names nothing', function (): void {
    Organ::factory()->published()->create(['slug' => 'heart']);
    $this->fixture->withFiles('heart', null, ['structures' => ['no-such-structure' => ['name' => 'কিছু না']]]);

    expect(fn () => $this->fixture->seeder()->run())
        ->toThrow(RuntimeException::class, 'no-such-structure');
});

it('refuses a condition that names a preset the viewer cannot draw', function (): void {
    $en = require database_path('seeders/data/body/stomach/en.php');
    $en['conditions'][0]['visual_preset'] = 'glowing-green';

    expect(fn () => BodyContentValidator::validate('stomach', $en, [], false))
        ->toThrow(RuntimeException::class, 'C5 preset');
});

it('refuses a narration outside 80–140 words', function (): void {
    $en = require database_path('seeders/data/body/stomach/en.php');
    $en['story']['narration'] = 'I am your stomach.';

    expect(fn () => BodyContentValidator::validate('stomach', $en, [], false))
        ->toThrow(RuntimeException::class, 'must be 80–140 words');
});

it('ships only body content that validates', function (): void {
    $directories = File::directories(database_path('seeders/data/body'));

    expect($directories)->not->toBeEmpty();

    foreach ($directories as $directory) {
        $slug = basename($directory);

        if (str_starts_with($slug, '_')) {
            continue;
        }

        $en = is_file("{$directory}/en.php") ? require "{$directory}/en.php" : null;
        $bn = is_file("{$directory}/bn.php") ? require "{$directory}/bn.php" : [];

        BodyContentValidator::validate($slug, $en, $bn, in_array($slug, Database\Seeders\BodyContentSeeder::EXISTING_ORGANS, true));
    }
});

it('seeds every question type the stomach bank declares', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')->withModel('stomach');

    $this->fixture->seeder()->run();

    $types = Question::query()->whereNull('lesson_id')->get()->countBy(fn (Question $q): string => $q->type->value)->all();

    // Counted from the shipped file rather than hard-coded, so content lanes
    // can grow the bank without editing this test.
    $declared = collect((require database_path('seeders/data/body/stomach/en.php'))['questions'])
        ->countBy(fn (array $question): string => $question['type'])
        ->all();

    ksort($types);
    ksort($declared);

    expect($types)->toBe($declared)
        ->and(array_keys($types))->toEqualCanonicalizing([
            QuestionType::Spatial->value,
            QuestionType::Mcq->value,
            QuestionType::ShortAnswer->value,
        ]);
});

it('gives a new organ enough questions for a ten-question exam at any difficulty', function (): void {
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')->withModel('stomach');
    $this->fixture->seeder()->run();

    foreach ([1, 2, 3] as $difficulty) {
        // A fresh student per paper: one student's open exam holds its
        // questions, so a second concurrent paper would draw from the rest
        // (AssessmentSessionService). The bank, not the overlap, is under test.
        $this->actingAs(App\Models\User::factory()->create());
        $this->postJson('/api/v1/assessments', Tests\Support\ExamFixture::startBody([
            'scope_slug' => 'stomach',
            'mode' => 'exam',
            'timed' => true,
            'question_count' => 10,
            'difficulty' => $difficulty,
        ]))->assertCreated()->assertJsonCount(10, 'data.questions');
    }
});

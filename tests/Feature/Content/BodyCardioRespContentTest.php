<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Assessment\ShortAnswerGrader;
use Illuminate\Database\Eloquent\Model;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BodyContentFixture;

/*
| Lane B1-CARDIO-RESP (handover 19): the English and Bangla body content for
| vascular-system, larynx, diaphragm and nose, seeded by BodyContentSeeder
| into the in-memory database against the real BodyParts3D manifest rows.
*/

const CARDIO_RESP_ORGANS = [
    'vascular-system' => ['system' => 'cardiovascular', 'name' => 'Vascular System'],
    'larynx' => ['system' => 'respiratory', 'name' => 'Larynx'],
    'diaphragm' => ['system' => 'respiratory', 'name' => 'Diaphragm'],
    'nose' => ['system' => 'sensory', 'name' => 'Nose'],
];

/** Keys that decide correctness and must never reach the browser (invariant 4). */
const CARDIO_RESP_ANSWER_KEYS = [
    'is_correct', 'isCorrect', 'correct_structure_id', 'correctStructureId', 'correct_option_id',
    'correctOptionId', 'correct_sequence', 'correctSequence', 'rubric', 'rubric_bn', '"answer"',
];

/** A right answer in each language for every short-answer question the lane ships. */
const CARDIO_RESP_SHORT_ANSWERS = [
    'vascular-system.short.capillaries' => ['Capillaries', 'কৈশিকনালি'],
    'vascular-system.short.aorta' => ['The aorta', 'মহাধমনি'],
    'larynx.short.adams-apple' => ['Adam’s apple', 'কণ্ঠমণি'],
    'larynx.short.epiglottis' => ['epiglottis', 'এপিগ্লটিস'],
    'diaphragm.short.nerve' => ['the phrenic nerve', 'ফ্রেনিক স্নায়ু'],
    'diaphragm.short.direction' => ['It moves downwards', 'নিচের দিকে নামে'],
    'nose.short.cilia' => ['cilia', 'সিলিয়া'],
    'nose.short.sense' => ['Smell', 'ঘ্রাণ'],
];

/**
 * @return array<string, array<string, mixed>>
 */
function cardioRespManifestRows(): array
{
    /** @var array{organs: list<array<string, mixed>>} $manifest */
    $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    $rows = [];

    foreach ($manifest['organs'] as $row) {
        if (array_key_exists((string) $row['slug'], CARDIO_RESP_ORGANS)) {
            $rows[(string) $row['slug']] = $row;
        }
    }

    return $rows;
}

function cardioRespIsBangla(mixed $value): bool
{
    return is_string($value) && preg_match('/\p{Bengali}/u', $value) === 1;
}

/**
 * Every string leaf of a translated value, for checking it is Bangla.
 *
 * @return list<string>
 */
function cardioRespStrings(mixed $value): array
{
    if (is_string($value)) {
        return [$value];
    }

    $strings = [];

    foreach (is_array($value) ? $value : [] as $item) {
        array_push($strings, ...cardioRespStrings($item));
    }

    return $strings;
}

/**
 * Assert a model carries a Bangla translation for every translatable field
 * that has English content.
 */
function cardioRespAssertTranslated(Model $model, string $label): void
{
    /** @var Organ $model */
    foreach ($model->translatable() as $field) {
        $english = $model->getAttribute($field);

        if ($english === null || $english === '' || $english === []) {
            continue;
        }

        $row = ContentTranslation::query()
            ->where('translatable_type', $model->getMorphClass())
            ->where('translatable_id', $model->getKey())
            ->where('locale', 'bn')
            ->where('field', $field)
            ->first();

        expect($row)->not->toBeNull("{$label}.{$field} has no Bangla translation");

        $strings = cardioRespStrings($model->translated($field, 'bn'));

        expect($strings)->not->toBeEmpty("{$label}.{$field} is empty in Bangla");
        expect(array_filter($strings, 'cardioRespIsBangla'))->not->toBeEmpty("{$label}.{$field} is not Bangla");
    }
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
    $this->manifest = cardioRespManifestRows();

    foreach (CARDIO_RESP_ORGANS as $slug => $taxonomy) {
        $system = BodySystem::query()->firstOrCreate(
            ['slug' => $taxonomy['system']],
            ['name' => ucfirst($taxonomy['system']).' system', 'description' => 'A body system.'],
        );

        Organ::factory()->create([
            'slug' => $slug,
            'name' => $taxonomy['name'],
            'body_system_id' => $system->getKey(),
            'model_path' => "models/pending/{$slug}.glb",
            'thumbnail_path' => null,
        ]);

        $this->fixture->withShippedOrgan($slug);

        if (is_file(public_path("models/bp3d/organs/{$slug}.glb"))) {
            $this->fixture->withModel($slug);
        }
    }

    $this->fixture->withManifest(array_values($this->manifest));
    $this->fixture->seeder()->run();

    $this->actingAs(User::factory()->create());
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships every organ in the lane with a model and a manifest row', function (): void {
    foreach (array_keys(CARDIO_RESP_ORGANS) as $slug) {
        expect(is_file(public_path("models/bp3d/organs/{$slug}.glb")))->toBeTrue("{$slug}.glb is missing")
            ->and($this->manifest)->toHaveKey($slug);
    }
});

it('publishes each organ with exactly the manifest structures', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe("models/bp3d/organs/{$slug}.glb");

    $nodes = array_column($this->manifest[$slug]['structures'], 'node');
    sort($nodes);

    $structures = AnatomicalStructure::query()->where('organ_id', $organ->id)->get();
    $published = $structures->where('is_published', true)->pluck('model_object_name')->sort()->values()->all();

    expect($structures)->toHaveCount(count($nodes))
        ->and($published)->toBe($nodes);

    foreach ($structures as $structure) {
        expect($structure->slug)->toBe(substr((string) $structure->model_object_name, strlen($slug) + 2))
            ->and($structure->difficulty)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(3);
    }
})->with(array_keys(CARDIO_RESP_ORGANS));

it('tells a complete story in English and Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();

    expect($story->how_it_works)->toBeString()->not->toBeEmpty()
        ->and(str_word_count($story->how_it_works))->toBeGreaterThanOrEqual(120)->toBeLessThanOrEqual(200)
        ->and($story->narration)->toStartWith('I am your')
        ->and(count($story->needs))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->harms))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->communication))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6)
        ->and(count($story->daily_numbers))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5);

    foreach ($story->communication as $link) {
        expect($link['channel'])->toBeIn(['nerve', 'hormone', 'blood', 'lymph', 'mechanical']);

        if ($link['organ'] !== null) {
            expect($link['organ'])->not->toBe($slug);
        }
    }

    expect($story->translated('narration', 'bn'))->toStartWith('আমি আপনার')
        ->and(cardioRespIsBangla($story->translated('how_it_works', 'bn')))->toBeTrue();

    foreach (['needs' => ['title', 'detail'], 'harms' => ['title', 'detail'], 'communication' => ['partner', 'message'], 'daily_numbers' => ['label', 'value']] as $field => $keys) {
        $bangla = $story->translated($field, 'bn');

        expect($bangla)->toBeArray()->toHaveCount(count($story->getAttribute($field)));

        foreach ($bangla as $index => $item) {
            foreach ($keys as $key) {
                expect(cardioRespIsBangla($item[$key] ?? null))->toBeTrue("{$slug} story.{$field}.{$index}.{$key} is not Bangla");
            }
        }
    }
})->with(array_keys(CARDIO_RESP_ORGANS));

it('draws its conditions only with C5 presets and real nodes', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->get();
    $nodes = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('model_object_name')->all();

    expect($conditions->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4);

    foreach ($conditions as $condition) {
        expect(PathologyPreset::tryFrom($condition->getRawOriginal('visual_preset')))->not->toBeNull()
            ->and((float) $condition->intensity)->toBeGreaterThan(0.0)->toBeLessThanOrEqual(1.0)
            ->and($condition->causes)->not->toBeEmpty()
            ->and($condition->signs)->not->toBeEmpty()
            ->and($condition->prevention)->not->toBeEmpty();

        if ($condition->target_structure !== null) {
            expect($condition->target_structure)->toBeIn($nodes);
        }
    }
})->with(array_keys(CARDIO_RESP_ORGANS));

it('seeds a lesson and a full, varied question bank', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->get();
    $types = $bank->countBy(fn (Question $question): string => $question->type->value);

    expect(Lesson::query()->where('organ_id', $organ->id)->published()->count())->toBeGreaterThanOrEqual(1)
        ->and($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3]);

    $slugs = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('slug')->all();

    foreach (Lesson::query()->where('organ_id', $organ->id)->get() as $lesson) {
        foreach ($lesson->content['steps'] as $step) {
            foreach ($step['payload']['structures'] ?? [] as $structure) {
                expect($structure)->toBeIn($slugs);
            }
        }
    }
})->with(array_keys(CARDIO_RESP_ORGANS));

it('translates every text field into Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    cardioRespAssertTranslated($organ, $slug);

    foreach (AnatomicalStructure::query()->where('organ_id', $organ->id)->get() as $structure) {
        cardioRespAssertTranslated($structure, "{$slug}.structures.{$structure->slug}");
    }

    cardioRespAssertTranslated(OrganStory::query()->where('organ_id', $organ->id)->sole(), "{$slug}.story");

    foreach (OrganCondition::query()->where('organ_id', $organ->id)->get() as $condition) {
        cardioRespAssertTranslated($condition, "{$slug}.conditions.{$condition->slug}");
    }

    foreach (Lesson::query()->where('organ_id', $organ->id)->get() as $lesson) {
        cardioRespAssertTranslated($lesson, "{$slug}.lessons.{$lesson->slug}");
    }

    $questions = Question::query()->where('organ_id', $organ->id)->get();

    foreach ($questions as $question) {
        $key = $question->metadata['key'] ?? $question->metadata['reference'] ?? $question->id;
        cardioRespAssertTranslated($question, "{$slug}.questions.{$key}");

        if (is_string($question->metadata['hint'] ?? null)) {
            expect(cardioRespIsBangla($question->metadata['hint_bn'] ?? null))->toBeTrue("{$key} has no Bangla hint");
        }

        if ($question->type === QuestionType::ShortAnswer) {
            expect($question->metadata['rubric_bn']['accepted'] ?? [])->not->toBeEmpty("{$key} has no Bangla rubric");
        }
    }

    foreach (QuestionOption::query()->whereIn('question_id', $questions->modelKeys())->get() as $option) {
        cardioRespAssertTranslated($option, "{$slug}.options.{$option->value}");
    }
})->with(array_keys(CARDIO_RESP_ORGANS));

it('grades its short answers in English and Bangla', function (): void {
    $grader = app(ShortAnswerGrader::class);
    $organIds = Organ::query()->whereIn('slug', array_keys(CARDIO_RESP_ORGANS))->pluck('id');
    $shortAnswers = Question::query()
        ->whereIn('organ_id', $organIds)
        ->where('type', QuestionType::ShortAnswer->value)
        ->get();

    expect($shortAnswers)->toHaveCount(count(CARDIO_RESP_SHORT_ANSWERS));

    foreach ($shortAnswers as $question) {
        $key = (string) $question->metadata['key'];
        [$english, $bangla] = CARDIO_RESP_SHORT_ANSWERS[$key];

        expect($grader->grade($question, $english, 'en'))->toBeTrue("{$key} rejects [{$english}]")
            ->and($grader->grade($question, $bangla, 'bn'))->toBeTrue("{$key} rejects [{$bangla}]")
            ->and($grader->grade($question, 'banana', 'en'))->toBeFalse("{$key} accepts a wrong answer")
            ->and($grader->grade($question, 'কলা', 'bn'))->toBeFalse("{$key} accepts a wrong Bangla answer");
    }
});

it('never sends an answer key in the Explore props or the story API', function (string $slug, string $locale): void {
    $response = $this->withHeader('Accept-Language', $locale)
        ->get("/explore/{$slug}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Explore')
            ->where('organ.slug', $slug)
            ->has('story.howItWorks')
            ->has('story.narration')
            ->where('conditions', fn ($conditions): bool => count($conditions) >= 2));

    $page = $response->viewData('page');
    $props = json_encode($page['props'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $story = json_encode(
        $this->withHeader('Accept-Language', $locale)->getJson("/api/v1/organs/{$slug}/story")->assertOk()->json(),
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    );

    foreach (CARDIO_RESP_ANSWER_KEYS as $forbidden) {
        expect($props)->not->toContain($forbidden)
            ->and($story)->not->toContain($forbidden);
    }

    if ($locale === 'bn') {
        expect(cardioRespIsBangla($page['props']['organ']['name']))->toBeTrue()
            ->and(cardioRespIsBangla($page['props']['story']['narration']))->toBeTrue()
            ->and(cardioRespIsBangla($page['props']['conditions'][0]['name']))->toBeTrue();
    }
})->with(array_keys(CARDIO_RESP_ORGANS))->with(['en', 'bn']);

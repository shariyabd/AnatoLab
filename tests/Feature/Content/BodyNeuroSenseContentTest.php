<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Assessment\ShortAnswerGrader;
use Database\Seeders\BodyContent\BodyContentValidator;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BodyContentFixture;

/*
| Lane B2-NEURO-SENSE (handover 19): the spinal cord, peripheral nerves, ear
| and tongue content in database/seeders/data/body/<slug>/{en,bn}.php, seeded
| by the real BodyContentSeeder against the real manifest rows, in memory.
*/

const NEURO_SENSE_ORGANS = [
    'spinal-cord' => 'nervous',
    'peripheral-nerves' => 'nervous',
    'ear' => 'sensory',
    'tongue' => 'sensory',
];

/**
 * @return array<string, array<string, mixed>> organ slug => manifest row
 */
function neuroSenseManifestRows(): array
{
    /** @var array{organs: list<array<string, mixed>>} $manifest */
    $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
    $rows = [];

    foreach ($manifest['organs'] as $row) {
        if (array_key_exists((string) $row['slug'], NEURO_SENSE_ORGANS)) {
            $rows[(string) $row['slug']] = $row;
        }
    }

    return $rows;
}

function neuroSenseHasBangla(mixed $value): bool
{
    $encoded = is_string($value) ? $value : json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    return preg_match('/\p{Bengali}/u', $encoded) === 1;
}

/**
 * Every string leaf of a translated JSON field, for "is all of it Bangla".
 *
 * @return list<string>
 */
function neuroSenseProse(mixed $value, array $skipKeys = ['icon', 'channel', 'organ']): array
{
    if (is_string($value)) {
        return [$value];
    }

    if (! is_array($value)) {
        return [];
    }

    $leaves = [];

    foreach ($value as $key => $item) {
        if (is_string($key) && in_array($key, $skipKeys, true)) {
            continue;
        }

        array_push($leaves, ...neuroSenseProse($item, $skipKeys));
    }

    return $leaves;
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
    $rows = neuroSenseManifestRows();

    foreach (NEURO_SENSE_ORGANS as $slug => $systemSlug) {
        $system = BodySystem::query()->firstOrCreate(
            ['slug' => $systemSlug],
            ['name' => ucfirst($systemSlug).' System', 'description' => 'A body system.'],
        );

        Organ::factory()->create([
            'slug' => $slug,
            'name' => $slug,
            'body_system_id' => $system->getKey(),
            'model_path' => "models/pending/{$slug}.glb",
            'thumbnail_path' => null,
        ]);

        $this->fixture->withShippedOrgan($slug)->withModel($slug);
    }

    $this->fixture->withManifest(array_values($rows));
    $this->fixture->seeder()->run();

    $this->manifestRows = $rows;
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('publishes the organ with one published structure per manifest node', function (string $slug): void {
    expect($this->manifestRows)->toHaveKey($slug);

    $organ = Organ::query()->where('slug', $slug)->sole();
    $nodes = array_column($this->manifestRows[$slug]['structures'], 'node');
    sort($nodes);

    $structures = AnatomicalStructure::query()->where('organ_id', $organ->id)->get();
    $published = $structures->where('is_published', true)->pluck('model_object_name')->sort()->values()->all();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe("models/bp3d/organs/{$slug}.glb")
        ->and(is_file(public_path("models/bp3d/organs/{$slug}.glb")))->toBeTrue()
        ->and($organ->atlas_placement)->not->toBeNull()
        ->and($structures)->toHaveCount(count($nodes))
        ->and($published)->toBe($nodes);

    foreach ($structures as $structure) {
        $anchor = collect($this->manifestRows[$slug]['structures'])->firstWhere('node', $structure->model_object_name)['anchor'];

        expect($structure->anchor_position)->toEqual($anchor)
            ->and($structure->difficulty)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(3);
    }
})->with(array_keys(NEURO_SENSE_ORGANS));

it('ships a complete story in English and Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();

    expect(BodyContentValidator::wordCount($story->how_it_works))->toBeGreaterThanOrEqual(120)->toBeLessThanOrEqual(200)
        ->and(BodyContentValidator::wordCount($story->narration))->toBeGreaterThanOrEqual(80)->toBeLessThanOrEqual(140)
        ->and($story->narration)->toStartWith('I am your')
        ->and(count($story->needs))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->harms))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->communication))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6)
        ->and(count($story->daily_numbers))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5);

    foreach ($story->communication as $link) {
        expect($link['channel'])->toBeIn(['nerve', 'hormone', 'blood', 'lymph', 'mechanical'])
            ->and($link['message'])->not->toBeEmpty();
    }

    foreach (['how_it_works', 'needs', 'harms', 'communication', 'narration', 'daily_numbers'] as $field) {
        $bangla = $story->translated($field, 'bn');

        expect(neuroSenseHasBangla($bangla))->toBeTrue("story.{$field} has no Bangla");

        foreach (neuroSenseProse($bangla) as $leaf) {
            expect(neuroSenseHasBangla($leaf))->toBeTrue("story.{$field} leaf is not Bangla: {$leaf}");
        }
    }

    expect($story->translated('narration', 'bn'))->toStartWith('আমি আপনার')
        ->and(count($story->translated('needs', 'bn')))->toBe(count($story->needs))
        ->and(count($story->translated('communication', 'bn')))->toBe(count($story->communication));
})->with(array_keys(NEURO_SENSE_ORGANS));

it('uses only C5 presets and real nodes for its conditions', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->get();
    $nodes = array_column($this->manifestRows[$slug]['structures'], 'node');

    expect($conditions->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4);

    foreach ($conditions as $condition) {
        expect($condition->visual_preset)->toBeInstanceOf(PathologyPreset::class)
            ->and($condition->intensity)->toBeGreaterThan(0.0)->toBeLessThanOrEqual(1.0)
            ->and($condition->causes)->not->toBeEmpty()
            ->and($condition->signs)->not->toBeEmpty()
            ->and($condition->prevention)->not->toBeEmpty();

        if ($condition->target_structure !== null) {
            expect($condition->target_structure)->toBeIn($nodes);
        }

        foreach (['name', 'summary', 'causes', 'signs', 'prevention'] as $field) {
            foreach (neuroSenseProse($condition->translated($field, 'bn')) as $leaf) {
                expect(neuroSenseHasBangla($leaf))->toBeTrue("condition {$condition->slug}.{$field} is not Bangla: {$leaf}");
            }
        }
    }
})->with(array_keys(NEURO_SENSE_ORGANS));

it('ships a lesson and a question bank of at least twelve', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $lessons = Lesson::query()->where('organ_id', $organ->id)->published()->get();
    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->get();
    $types = $bank->countBy(fn (Question $question): string => $question->type->value)->all();
    $structureIds = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('id')->all();

    expect($lessons->count())->toBeGreaterThanOrEqual(1)
        ->and($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3]);

    foreach ($lessons as $lesson) {
        $steps = $lesson->content['steps'];

        expect(count($steps))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(7)
            ->and(collect($steps)->pluck('type')->all())->toContain('knowledge_check')
            ->and(Question::query()->where('lesson_id', $lesson->id)->count())->toBe(1);

        $slugs = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('slug')->all();

        foreach ($steps as $step) {
            foreach ($step['payload']['structures'] ?? [] as $structure) {
                expect($structure)->toBeIn($slugs);
            }

            expect($step['payload'])->not->toHaveKey('question');
        }
    }

    foreach ($bank as $question) {
        if ($question->type === QuestionType::Spatial) {
            expect($question->correct_structure_id)->toBeIn($structureIds);
        }

        if ($question->type === QuestionType::Mcq) {
            expect(QuestionOption::query()->where('question_id', $question->id)->where('is_correct', true)->count())->toBe(1);
        }
    }
})->with(array_keys(NEURO_SENSE_ORGANS));

it('translates every text field into Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    foreach (['name', 'tagline', 'description', 'key_facts', 'did_you_know', 'medical_importance'] as $field) {
        foreach (neuroSenseProse($organ->translated($field, 'bn')) as $leaf) {
            expect(neuroSenseHasBangla($leaf))->toBeTrue("organ.{$field} is not Bangla: {$leaf}");
        }
    }

    foreach (AnatomicalStructure::query()->where('organ_id', $organ->id)->get() as $structure) {
        foreach (['name', 'description', 'function', 'location'] as $field) {
            expect(neuroSenseHasBangla($structure->translated($field, 'bn')))->toBeTrue("structure {$structure->slug}.{$field}");
        }
    }

    foreach (Lesson::query()->where('organ_id', $organ->id)->get() as $lesson) {
        foreach (['title', 'description', 'objective'] as $field) {
            expect(neuroSenseHasBangla($lesson->translated($field, 'bn')))->toBeTrue("lesson.{$field}");
        }

        $steps = $lesson->translated('content', 'bn')['steps'];

        expect($steps)->toHaveCount(count($lesson->content['steps']));

        foreach ($steps as $index => $step) {
            expect(neuroSenseHasBangla($step['title'] ?? null))->toBeTrue("lesson step {$index} title");

            foreach (neuroSenseProse($step['payload'] ?? [], ['structures', 'reference']) as $leaf) {
                expect(neuroSenseHasBangla($leaf))->toBeTrue("lesson step {$index} is not Bangla: {$leaf}");
            }
        }
    }

    foreach (Question::query()->where('organ_id', $organ->id)->get() as $question) {
        expect(neuroSenseHasBangla($question->translated('question', 'bn')))->toBeTrue("question {$question->id}")
            ->and(neuroSenseHasBangla($question->translated('explanation', 'bn')))->toBeTrue("explanation {$question->id}");

        if (is_string($question->metadata['hint'] ?? null)) {
            expect(neuroSenseHasBangla($question->metadata['hint_bn'] ?? null))->toBeTrue("hint {$question->id}");
        }

        if ($question->type === QuestionType::ShortAnswer) {
            expect($question->metadata['rubric_bn']['accepted'] ?? [])->not->toBeEmpty();
        }

        foreach (QuestionOption::query()->where('question_id', $question->id)->get() as $option) {
            expect(neuroSenseHasBangla($option->translated('label', 'bn')))->toBeTrue("option {$option->value} of {$question->id}");
        }
    }
})->with(array_keys(NEURO_SENSE_ORGANS));

it('grades English and Bangla short answers against their rubrics', function (string $key, string $english, string $bangla, string $wrong): void {
    $question = Question::query()->where('metadata->key', $key)->sole();
    $grader = app(ShortAnswerGrader::class);

    expect($grader->grade($question, $english, 'en'))->toBeTrue()
        ->and($grader->grade($question, $bangla, 'bn'))->toBeTrue()
        ->and($grader->grade($question, $wrong, 'bn'))->toBeFalse();
})->with([
    ['spinal-cord.short.reflex', 'A reflex', 'প্রতিবর্ত ক্রিয়া', 'ঐচ্ছিক ক্রিয়া'],
    ['spinal-cord.short.csf', 'Cerebrospinal fluid', 'সেরিব্রোস্পাইনাল তরল', 'রক্ত'],
    ['peripheral-nerves.short.sciatic', 'The sciatic nerve', 'সায়াটিক স্নায়ু', 'ভেগাস স্নায়ু'],
    ['peripheral-nerves.short.plexus', 'A plexus', 'স্নায়ুজালক', 'সিন্যাপস'],
    ['ear.short.smallest-bone', 'Stapes', 'স্টেপিস', 'ফিমার'],
    ['ear.short.cranial-nerve', 'Vestibulocochlear nerve', 'ভেস্টিবিউলোককলিয়ার স্নায়ু', 'অপটিক স্নায়ু'],
    ['tongue.short.hyoid', 'The hyoid bone', 'হাইঅয়েড অস্থি', 'চোয়ালের হাড়'],
    ['tongue.short.saliva', 'Saliva', 'লালা', 'রক্ত'],
]);

it('serves Explore with the story and conditions and no answer key, in both locales', function (string $slug, string $locale): void {
    $this->actingAs(User::factory()->create());

    $response = $this->withHeader('Accept-Language', $locale)->get("/explore/{$slug}");

    $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Explore')
        ->where('organ.slug', $slug)
        ->has('organ.structures', count($this->manifestRows[$slug]['structures']))
        ->has('story')
        ->has('conditions'));

    $props = $response->viewData('page')['props'];
    $encoded = json_encode([$props['organ'], $props['story'], $props['conditions']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    expect([$props['organ'], $props['story'], $props['conditions']])->toCarryNoAnswerKey()
        ->and($encoded)->not->toContain('rubric')
        ->and($encoded)->not->toContain('"correct"')
        ->and(neuroSenseHasBangla($props['story']['howItWorks']))->toBe($locale === 'bn')
        ->and(neuroSenseHasBangla($props['organ']['name']))->toBe($locale === 'bn');
})->with(array_keys(NEURO_SENSE_ORGANS))->with(['en', 'bn']);

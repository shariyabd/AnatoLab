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
use App\Models\User;
use Tests\Support\BodyContentFixture;

/*
| Lane B5-LYMPH-IMMUNE (handover 19): the spleen, thymus, tonsils and
| lymphatic system content in database/seeders/data/body/<slug>/, seeded by
| the real BodyContentSeeder against the real manifest rows, in English and
| Bangla — and never an answer key on the page, in either language.
*/

const LYMPH_IMMUNE_ORGANS = ['spleen', 'thymus', 'tonsils', 'lymphatic-system'];

/**
 * The shipped manifest row for one organ.
 *
 * @return array<string, mixed>
 */
function lymphImmuneManifestRow(string $slug): array
{
    /** @var array{organs: list<array<string, mixed>>} $manifest */
    $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['organs'] as $row) {
        if ($row['slug'] === $slug) {
            return $row;
        }
    }

    throw new RuntimeException("No manifest row for [{$slug}].");
}

function lymphImmuneIsBangla(mixed $value): bool
{
    return is_string($value) && preg_match('/\p{Bengali}/u', $value) === 1;
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;

    $system = BodySystem::query()->firstOrCreate(
        ['slug' => 'lymphatic'],
        ['name' => 'Lymphatic and Immune System', 'description' => 'Drains tissue fluid and defends the body.'],
    );

    $rows = [];

    foreach (LYMPH_IMMUNE_ORGANS as $slug) {
        Organ::factory()->create([
            'slug' => $slug,
            'body_system_id' => $system->getKey(),
            'model_path' => "models/pending/{$slug}.glb",
            'thumbnail_path' => null,
        ]);

        $this->fixture->withShippedOrgan($slug)->withModel($slug);
        $rows[] = lymphImmuneManifestRow($slug);
    }

    $this->fixture->withManifest($rows);
    $this->fixture->seeder()->run();

    $this->actingAs(User::factory()->create());
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('publishes every organ whose GLB exists', function (string $slug): void {
    expect(is_file(public_path("models/bp3d/organs/{$slug}.glb")))->toBeTrue();

    $organ = Organ::query()->where('slug', $slug)->sole();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe("models/bp3d/organs/{$slug}.glb")
        ->and($organ->atlas_placement)->not->toBeNull();
})->with(LYMPH_IMMUNE_ORGANS);

it('has exactly one published structure per manifest node', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $manifestNodes = collect(lymphImmuneManifestRow($slug)['structures'])->pluck('node')->sort()->values()->all();

    $published = AnatomicalStructure::query()
        ->where('organ_id', $organ->id)
        ->published()
        ->pluck('model_object_name')
        ->sort()
        ->values()
        ->all();

    expect($published)->toBe($manifestNodes)
        ->and(AnatomicalStructure::query()->where('organ_id', $organ->id)->count())->toBe(count($manifestNodes));

    AnatomicalStructure::query()->where('organ_id', $organ->id)->get()->each(function (AnatomicalStructure $structure): void {
        expect($structure->anchor_position)->toHaveCount(3)
            ->and($structure->difficulty)->toBeGreaterThanOrEqual(1)
            ->and($structure->difficulty)->toBeLessThanOrEqual(3);
    });
})->with(LYMPH_IMMUNE_ORGANS);

it('tells a complete story in English and Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();

    expect($story->how_it_works)->not->toBeEmpty()
        ->and(str_word_count($story->how_it_works))->toBeGreaterThanOrEqual(120)
        ->and(str_word_count($story->how_it_works))->toBeLessThanOrEqual(200)
        ->and(count($story->needs))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->harms))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->communication))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6)
        ->and(count($story->daily_numbers))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5);

    expect(lymphImmuneIsBangla($story->translated('how_it_works', 'bn')))->toBeTrue()
        ->and(lymphImmuneIsBangla($story->translated('narration', 'bn')))->toBeTrue()
        ->and(preg_match('/^(আমি|আমরা)/u', (string) $story->translated('narration', 'bn')))->toBe(1);

    foreach (['needs' => ['title', 'detail'], 'harms' => ['title', 'detail'], 'communication' => ['partner', 'message'], 'daily_numbers' => ['label', 'value']] as $field => $keys) {
        $english = $story->{$field};
        $bangla = $story->translated($field, 'bn');

        expect($bangla)->toHaveCount(count($english));

        foreach ($bangla as $index => $row) {
            foreach ($keys as $key) {
                expect(lymphImmuneIsBangla($row[$key] ?? null))->toBeTrue("story.{$field}.{$index}.{$key} is not Bangla");
            }
        }
    }
})->with(LYMPH_IMMUNE_ORGANS);

it('draws its conditions only with C5 presets and its own nodes', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->get();
    $nodes = collect(lymphImmuneManifestRow($slug)['structures'])->pluck('node')->all();

    expect($conditions->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4);

    foreach ($conditions as $condition) {
        expect($condition->visual_preset)->toBeInstanceOf(PathologyPreset::class);

        if ($condition->target_structure !== null) {
            expect($nodes)->toContain($condition->target_structure);
        }

        expect(lymphImmuneIsBangla($condition->translated('name', 'bn')))->toBeTrue()
            ->and(lymphImmuneIsBangla($condition->translated('summary', 'bn')))->toBeTrue();

        foreach (['causes', 'signs', 'prevention'] as $list) {
            $bangla = $condition->translated($list, 'bn');

            expect($bangla)->toHaveCount(count($condition->{$list}));

            foreach ($bangla as $line) {
                expect(lymphImmuneIsBangla($line))->toBeTrue("{$condition->slug}.{$list} has an untranslated line");
            }
        }
    }
})->with(LYMPH_IMMUNE_ORGANS);

it('ships at least 12 questions and a translated guided lesson', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->with('options')->get();
    $types = $bank->countBy(fn (Question $question): string => $question->type->value)->all();

    expect($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3]);

    foreach ($bank as $question) {
        expect(lymphImmuneIsBangla($question->translated('question', 'bn')))->toBeTrue("{$question->metadata['key']} question")
            ->and(lymphImmuneIsBangla($question->translated('explanation', 'bn')))->toBeTrue("{$question->metadata['key']} explanation");

        if ($question->type === QuestionType::Spatial) {
            expect($question->correct_structure_id)->not->toBeNull();
        }

        if ($question->type === QuestionType::ShortAnswer) {
            expect($question->metadata['rubric_bn']['accepted'] ?? [])->not->toBeEmpty();
        }

        if (array_key_exists('hint', $question->metadata ?? [])) {
            expect(lymphImmuneIsBangla($question->metadata['hint_bn'] ?? null))->toBeTrue("{$question->metadata['key']} hint");
        }

        foreach ($question->options as $option) {
            expect($option->translations()->where('locale', 'bn')->where('field', 'label')->exists())
                ->toBeTrue("{$question->metadata['key']} option {$option->value}");
        }
    }

    $lessons = Lesson::query()->where('organ_id', $organ->id)->published()->get();

    expect($lessons)->not->toBeEmpty();

    foreach ($lessons as $lesson) {
        $steps = $lesson->content['steps'];
        $banglaSteps = $lesson->translated('content', 'bn')['steps'] ?? [];

        expect(count($steps))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(7)
            ->and(lymphImmuneIsBangla($lesson->translated('title', 'bn')))->toBeTrue()
            ->and(lymphImmuneIsBangla($lesson->translated('description', 'bn')))->toBeTrue()
            ->and(lymphImmuneIsBangla($lesson->translated('objective', 'bn')))->toBeTrue()
            ->and($banglaSteps)->toHaveCount(count($steps));

        foreach ($banglaSteps as $index => $step) {
            expect(lymphImmuneIsBangla($step['title'] ?? null))->toBeTrue("{$lesson->slug} step {$index} title");
        }

        $structureSlugs = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('slug')->all();

        foreach ($steps as $step) {
            foreach ($step['payload']['structures'] ?? [] as $structure) {
                expect($structureSlugs)->toContain($structure);
            }
        }

        $check = Question::query()->where('lesson_id', $lesson->id)->with('options')->sole();

        expect(lymphImmuneIsBangla($check->translated('question', 'bn')))->toBeTrue()
            ->and($check->options->where('is_correct', true))->toHaveCount(1);
    }
})->with(LYMPH_IMMUNE_ORGANS);

it('grades every short answer in Bangla against its Bangla rubric', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $shortAnswers = Question::query()
        ->where('organ_id', $organ->id)
        ->where('type', QuestionType::ShortAnswer)
        ->whereNull('lesson_id')
        ->get();

    foreach ($shortAnswers as $question) {
        foreach ($question->metadata['rubric_bn']['accepted'] as $phrase) {
            $this->withHeader('Accept-Language', 'bn')
                ->postJson("/api/v1/quizzes/{$slug}/attempt", [
                    'questionId' => $question->id,
                    'answerText' => "উত্তর: {$phrase}।",
                ])
                ->assertOk()
                ->assertJsonPath('data.isCorrect', true);
        }

        $this->withHeader('Accept-Language', 'bn')
            ->postJson("/api/v1/quizzes/{$slug}/attempt", [
                'questionId' => $question->id,
                'answerText' => 'অগ্ন্যাশয়',
            ])
            ->assertOk()
            ->assertJsonPath('data.isCorrect', false);
    }
})->with(LYMPH_IMMUNE_ORGANS);

it('never puts an answer key in the Explore props, in either language', function (string $slug, string $locale): void {
    $response = $this->withHeader('Accept-Language', $locale)->get("/explore/{$slug}")->assertOk();
    $props = $response->viewData('page')['props'];
    $encoded = json_encode($props, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    expect($response->viewData('page')['component'])->toBe('Explore')
        ->and($props)->toCarryNoAnswerKey()
        ->and($encoded)->not->toContain('rubric')
        ->and($props['organ']['structures'])->not->toBeEmpty()
        ->and($props['conditions'])->not->toBeEmpty();

    if ($locale === 'bn') {
        expect(lymphImmuneIsBangla($props['organ']['name']))->toBeTrue()
            ->and(lymphImmuneIsBangla($props['story']['narration']))->toBeTrue();
    }
})->with(LYMPH_IMMUNE_ORGANS)->with(['en', 'bn']);

it('never puts an answer key in the quiz payload, in either language', function (string $slug, string $locale): void {
    $payload = $this->withHeader('Accept-Language', $locale)->getJson("/api/v1/quizzes/{$slug}")->assertOk()->json();
    $encoded = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    expect($payload)->toCarryNoAnswerKey()
        ->and($encoded)->not->toContain('rubric')
        ->and($encoded)->not->toContain('explanation');
})->with(LYMPH_IMMUNE_ORGANS)->with(['en', 'bn']);

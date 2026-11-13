<?php

declare(strict_types=1);

use App\Enums\CommunicationChannel;
use App\Enums\OrganStatus;
use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\BodyContentSeeder;
use Database\Seeders\BodyTaxonomySeeder;
use Illuminate\Support\Facades\File;
use Tests\Support\BodyContentFixture;

/*
| Lane B6-SKELETAL-MUSCLE (handover 19, contracts C2–C5): the shipped EN + BN
| content for the skull, rib cage, vertebral column, pelvis, hand, knee joint
| and biceps brachii, seeded in memory by BodyContentSeeder from a scratch copy
| of the lane's directories and the real manifest rows. Nothing here reads or
| writes public/ except the manifest, which is only read.
*/

/** @return list<string> */
function b6Organs(): array
{
    return ['skull', 'rib-cage', 'vertebral-column', 'pelvis', 'hand', 'knee-joint', 'biceps-brachii'];
}

/**
 * The organ's row in the shipped C1 manifest.
 *
 * @return array<string, mixed>
 */
function b6ManifestRow(string $slug): array
{
    /** @var array{organs: list<array<string, mixed>>} $manifest */
    $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['organs'] as $row) {
        if ($row['slug'] === $slug) {
            return $row;
        }
    }

    throw new RuntimeException("[{$slug}] is not in the manifest.");
}

/** @return list<string> */
function b6ManifestNodes(string $slug): array
{
    /** @var list<array{node: string}> $structures */
    $structures = b6ManifestRow($slug)['structures'];
    $nodes = array_map(static fn (array $structure): string => $structure['node'], $structures);
    sort($nodes);

    return $nodes;
}

/**
 * A translation that exists and is real Bangla, not an English fallback.
 */
function b6IsBangla(mixed $value): bool
{
    return is_string($value) && preg_match('/\p{Bengali}/u', $value) === 1;
}

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);
    $this->seed(BodyTaxonomySeeder::class);

    $this->fixture = new BodyContentFixture;
    $rows = [];

    foreach (b6Organs() as $slug) {
        $this->fixture->withShippedOrgan($slug)->withModel($slug);
        $rows[] = b6ManifestRow($slug);
    }

    $this->fixture->withManifest($rows);
    $this->fixture->seeder()->run();
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships a real BodyParts3D model for every organ in the lane', function (string $slug): void {
    expect(File::exists(public_path(BodyContentSeeder::modelPathFor($slug))))->toBeTrue();
})->with(b6Organs());

it('publishes the organ with every manifest node as a published structure', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe(BodyContentSeeder::modelPathFor($slug))
        ->and($organ->bodySystem->slug)->toBe('musculoskeletal');

    $published = AnatomicalStructure::query()
        ->where('organ_id', $organ->id)
        ->published()
        ->pluck('model_object_name')
        ->sort()
        ->values()
        ->all();

    expect($published)->toBe(b6ManifestNodes($slug));

    $manifestAnchors = [];

    foreach (b6ManifestRow($slug)['structures'] as $structure) {
        $manifestAnchors[$structure['node']] = $structure['anchor'];
    }

    AnatomicalStructure::query()->where('organ_id', $organ->id)->get()
        ->each(function (AnatomicalStructure $structure) use ($manifestAnchors): void {
            expect($structure->anchor_position)->toBe($manifestAnchors[$structure->model_object_name])
                ->and($structure->difficulty)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(3);
        });
})->with(b6Organs());

it('tells a complete story in English and Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();

    expect($story->how_it_works)->not->toBeEmpty()
        ->and(count($story->needs))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->harms))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6)
        ->and(count($story->communication))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6)
        ->and(count($story->daily_numbers))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5)
        ->and(str_word_count($story->narration))->toBeGreaterThanOrEqual(80)->toBeLessThanOrEqual(140)
        ->and($story->narration)->toStartWith('I am your');

    foreach ($story->communication as $link) {
        expect(CommunicationChannel::tryFrom($link['channel']))->not->toBeNull();

        if ($link['organ'] !== null) {
            expect(Organ::query()->where('slug', $link['organ'])->exists())->toBeTrue();
        }
    }

    expect(b6IsBangla($story->translated('how_it_works', 'bn')))->toBeTrue()
        ->and(b6IsBangla($story->translated('narration', 'bn')))->toBeTrue()
        ->and($story->translated('narration', 'bn'))->toStartWith('আমি আপনার');

    foreach (['needs' => ['title', 'detail'], 'harms' => ['title', 'detail'], 'communication' => ['partner', 'message'], 'daily_numbers' => ['label', 'value']] as $field => $keys) {
        $bangla = $story->translated($field, 'bn');

        expect($bangla)->toHaveCount(count($story->{$field}));

        foreach ($bangla as $index => $row) {
            foreach ($keys as $key) {
                expect(b6IsBangla($row[$key]))->toBeTrue("{$slug} story.{$field}.{$index}.{$key} is not Bangla");
            }
        }
    }
})->with(b6Organs());

it('draws its conditions only with C5 presets on its own structures', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->get();
    $nodes = b6ManifestNodes($slug);

    expect($conditions->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4);

    $conditions->each(function (OrganCondition $condition) use ($nodes, $slug): void {
        expect($condition->visual_preset)->toBeInstanceOf(PathologyPreset::class)
            ->and($condition->intensity)->toBeGreaterThan(0.0)->toBeLessThanOrEqual(1.0)
            ->and($condition->causes)->not->toBeEmpty()
            ->and($condition->signs)->not->toBeEmpty()
            ->and($condition->prevention)->not->toBeEmpty();

        if ($condition->target_structure !== null) {
            expect($nodes)->toContain($condition->target_structure);
        }

        expect(b6IsBangla($condition->translated('name', 'bn')))->toBeTrue("{$slug} {$condition->slug} name")
            ->and(b6IsBangla($condition->translated('summary', 'bn')))->toBeTrue("{$slug} {$condition->slug} summary");

        foreach (['causes', 'signs', 'prevention'] as $field) {
            $bangla = $condition->translated($field, 'bn');

            expect($bangla)->toHaveCount(count($condition->{$field}));

            foreach ($bangla as $line) {
                expect(b6IsBangla($line))->toBeTrue("{$slug} {$condition->slug}.{$field}");
            }
        }
    });
})->with(b6Organs());

it('ships a guided lesson and a question bank of at least twelve, all in Bangla too', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    $lessons = Lesson::query()->where('organ_id', $organ->id)->published()->get();
    expect($lessons)->not->toBeEmpty();

    $lessons->each(function (Lesson $lesson) use ($slug): void {
        foreach (['title', 'description', 'objective'] as $field) {
            expect(b6IsBangla($lesson->translated($field, 'bn')))->toBeTrue("{$slug} lesson {$field}");
        }

        $steps = $lesson->content['steps'];
        $banglaSteps = $lesson->translated('content', 'bn')['steps'];

        expect(count($steps))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(7)
            ->and($banglaSteps)->toHaveCount(count($steps));

        foreach ($banglaSteps as $index => $step) {
            expect(b6IsBangla($step['title'] ?? null))->toBeTrue("{$slug} lesson step {$index} title");
        }
    });

    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->get();
    $types = $bank->countBy(fn (Question $question): string => $question->type->value)->all();

    expect($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3]);

    $questions = Question::query()->where('organ_id', $organ->id)->with('options')->get();

    $questions->each(function (Question $question) use ($slug): void {
        $key = $question->metadata['key'] ?? $question->id;

        expect(b6IsBangla($question->translated('question', 'bn')))->toBeTrue("{$slug} {$key} question")
            ->and(b6IsBangla($question->translated('explanation', 'bn')))->toBeTrue("{$slug} {$key} explanation");

        if ($question->type === QuestionType::Spatial) {
            expect($question->correct_structure_id)->not->toBeNull();
        }

        if ($question->type === QuestionType::Mcq) {
            expect($question->options->where('is_correct', true))->toHaveCount(1);

            $question->options->each(function (QuestionOption $option) use ($slug, $key): void {
                expect(b6IsBangla($option->translated('label', 'bn')))->toBeTrue("{$slug} {$key} option {$option->value}");
            });
        }

        if ($question->type === QuestionType::ShortAnswer) {
            expect($question->metadata['rubric']['accepted'] ?? [])->not->toBeEmpty()
                ->and($question->metadata['rubric_bn']['accepted'] ?? [])->not->toBeEmpty();
        }
    });
})->with(b6Organs());

it('translates the organ and every structure into Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();

    foreach (['name', 'tagline', 'description', 'did_you_know', 'medical_importance'] as $field) {
        expect(b6IsBangla($organ->translated($field, 'bn')))->toBeTrue("{$slug} organ.{$field}");
    }

    $facts = $organ->translated('key_facts', 'bn');
    expect($facts)->toHaveCount(count($organ->key_facts));

    foreach ($facts as $fact) {
        expect(b6IsBangla($fact['label']))->toBeTrue("{$slug} key fact label");
    }

    AnatomicalStructure::query()->where('organ_id', $organ->id)->get()
        ->each(function (AnatomicalStructure $structure) use ($slug): void {
            foreach (['name', 'description', 'function', 'location'] as $field) {
                expect(b6IsBangla($structure->translated($field, 'bn')))->toBeTrue("{$slug} {$structure->slug}.{$field}");
            }
        });
})->with(b6Organs());

it('grades a Bangla short answer against the Bangla rubric', function (): void {
    $question = Question::query()->where('metadata->key', 'knee-joint.short.patella')->sole();

    $grader = app(App\Services\Assessment\ShortAnswerGrader::class);

    expect($grader->grade($question, 'এটি প্যাটেলা', 'bn'))->toBeTrue()
        ->and($grader->grade($question, 'patella', 'bn'))->toBeTrue()
        ->and($grader->grade($question, 'ফিমার', 'bn'))->toBeFalse();
});

it('keeps every answer key out of the Explore props in both locales', function (string $slug, string $locale): void {
    $this->actingAs(User::factory()->create());

    $response = $this->withHeader('Accept-Language', $locale)->get("/explore/{$slug}")->assertOk();
    $props = $response->viewData('page')['props'];

    expect($props)->toCarryNoAnswerKey()
        ->and(json_encode($props, JSON_THROW_ON_ERROR))->not->toContain('"rubric')
        ->and($props['organ']['slug'])->toBe($slug)
        ->and($props['story'])->not->toBeNull()
        ->and($props['conditions'])->not->toBeEmpty();

    if ($locale === 'bn') {
        expect(b6IsBangla($props['organ']['name']))->toBeTrue()
            ->and(b6IsBangla($props['story']['howItWorks']))->toBeTrue()
            ->and(b6IsBangla($props['conditions'][0]['name']))->toBeTrue();
    } else {
        expect(b6IsBangla($props['organ']['name']))->toBeFalse();
    }
})->with(b6Organs())->with(['en', 'bn']);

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
use App\Services\Assessment\ShortAnswerGrader;
use App\Support\I18n\Locale;
use Database\Seeders\BodyContent\BodyContentValidator;
use Database\Seeders\BodyContentSeeder;
use Tests\Support\BodyContentFixture;
use Tests\Support\ExamFixture;

/*
| Lane B4-ENDOCRINE (handover 19): the shipped EN + BN body content for the
| thyroid, adrenal, pituitary, parathyroid and pineal glands.
|
| Seeds the real data/body directories through BodyContentSeeder in memory,
| against a scratch copy of these organs' rows from the real BodyParts3D
| manifest (never against public/, which other lanes write concurrently), and
| checks each organ end to end: published, one structure per manifest node,
| a complete story in both languages, valid condition presets, a full
| question bank with gradeable rubrics in both languages, a lesson, and no
| answer key in the Explore props in either locale.
*/

const B4E_ORGANS = [
    'thyroid-gland',
    'adrenal-glands',
    'pituitary-gland',
    'parathyroid-glands',
    'pineal-gland',
];

/** Keys that would hand the client an answer (invariant 4). */
const B4E_ANSWER_KEYS = [
    'is_correct', 'isCorrect', 'correct', 'correct_structure_id', 'correctStructureId',
    'correct_option_id', 'correctOptionId', 'correct_sequence', 'correctSequence',
    'rubric', 'rubric_bn', 'rubricBn', 'answer', 'answerKey',
];

/** A realistic student answer per short-answer question, in each language. */
const B4E_SHORT_ANSWERS = [
    'thyroid-gland.short.thyroxine' => ['Thyroxine (T4)', 'থাইরক্সিন'],
    'thyroid-gland.short.goitre' => ['a goiter', 'গলগণ্ড'],
    'adrenal-glands.short.cortisol' => ['Cortisol.', 'কর্টিসল'],
    'adrenal-glands.short.medulla' => ['The adrenal medulla', 'অ্যাড্রিনাল মেডুলা'],
    'pituitary-gland.short.hypothalamus' => ['the hypothalamus', 'হাইপোথ্যালামাস'],
    'pituitary-gland.short.growth-hormone' => ['Growth hormone', 'বৃদ্ধি হরমোন'],
    'parathyroid-glands.short.hormone' => ['PTH', 'প্যারাথাইরয়েড হরমোন'],
    'parathyroid-glands.short.kidney' => ['The kidneys', 'বৃক্ক'],
    'pineal-gland.short.melatonin' => ['Melatonin', 'মেলাটোনিন'],
    'pineal-gland.short.light-sensor' => ['the retina of the eye', 'চোখের রেটিনা'],
];

/** A tempting wrong answer per short-answer question, in each language. */
const B4E_WRONG_ANSWERS = [
    'adrenal-glands.short.medulla' => ['the cortex', 'কর্টেক্স'],
    'pituitary-gland.short.hypothalamus' => ['the thalamus', 'থ্যালামাস'],
    'parathyroid-glands.short.hormone' => ['thyroxine', 'থাইরক্সিন'],
    'thyroid-gland.short.thyroxine' => ['calcitonin', 'ক্যালসিটোনিন'],
];

/**
 * @return array<string, mixed> this organ's row in the real manifest
 */
function b4eManifestRow(string $slug): array
{
    static $rows = null;

    if ($rows === null) {
        $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, 512, JSON_THROW_ON_ERROR);
        $rows = collect($manifest['organs'])->keyBy('slug')->all();
    }

    expect($rows)->toHaveKey($slug);

    return $rows[$slug];
}

/**
 * @return list<string> the organ's node names in the real manifest, sorted
 */
function b4eManifestNodes(string $slug): array
{
    $nodes = array_map(static fn (array $s): string => $s['node'], b4eManifestRow($slug)['structures']);
    sort($nodes);

    return $nodes;
}

/**
 * @return array{0: array<string, mixed>, 1: array<string, mixed>}
 */
function b4eFiles(string $slug): array
{
    return [
        require database_path("seeders/data/body/{$slug}/en.php"),
        require database_path("seeders/data/body/{$slug}/bn.php"),
    ];
}

function b4eIsBangla(mixed $value): bool
{
    return is_string($value) && preg_match('/\p{Bengali}/u', $value) === 1;
}

/**
 * Every array key anywhere in a decoded payload.
 *
 * @return list<string>
 */
function b4eKeys(mixed $value): array
{
    if (! is_array($value)) {
        return [];
    }

    $keys = [];

    foreach ($value as $key => $item) {
        if (is_string($key)) {
            $keys[] = $key;
        }

        array_push($keys, ...b4eKeys($item));
    }

    return $keys;
}

/**
 * The prose keys of a lesson step payload (everything except identifiers).
 *
 * @param  array<string, mixed>  $payload
 * @return list<string>
 */
function b4eProseKeys(array $payload): array
{
    return array_values(array_diff(array_keys($payload), ['structures', 'reference']));
}

/**
 * Assert every English text field has a Bangla counterpart in bn.php, list
 * lengths match, and every Bangla string is actually Bangla.
 *
 * @param  array<string, mixed>  $en
 * @param  array<string, mixed>  $bn
 */
function b4eAssertBanglaCoverage(string $slug, array $en, array $bn): void
{
    $bangla = static function (mixed $value, string $path) use ($slug): void {
        expect(b4eIsBangla($value))->toBeTrue("{$slug} bn.{$path} must be Bangla text");
    };

    foreach (['name', 'tagline', 'description', 'did_you_know', 'medical_importance'] as $field) {
        $bangla($bn['organ'][$field] ?? null, "organ.{$field}");
    }

    expect($bn['organ']['key_facts'])->toHaveCount(count($en['organ']['key_facts']));

    foreach ($bn['organ']['key_facts'] as $i => $fact) {
        $bangla($fact['label'] ?? null, "organ.key_facts.{$i}.label");
        $bangla($fact['value'] ?? null, "organ.key_facts.{$i}.value");
    }

    foreach ($en['structures'] as $structure) {
        foreach (['name', 'description', 'function', 'location'] as $field) {
            $bangla($bn['structures'][$structure['slug']][$field] ?? null, "structures.{$structure['slug']}.{$field}");
        }
    }

    $bangla($bn['story']['how_it_works'] ?? null, 'story.how_it_works');
    $bangla($bn['story']['narration'] ?? null, 'story.narration');

    foreach (['needs' => ['title', 'detail'], 'harms' => ['title', 'detail'], 'communication' => ['partner', 'message'], 'daily_numbers' => ['label', 'value']] as $list => $fields) {
        expect($bn['story'][$list] ?? [])->toHaveCount(count($en['story'][$list] ?? []));

        foreach ($bn['story'][$list] ?? [] as $i => $row) {
            foreach ($fields as $field) {
                $bangla($row[$field] ?? null, "story.{$list}.{$i}.{$field}");
            }
        }
    }

    foreach ($en['conditions'] as $condition) {
        $translation = $bn['conditions'][$condition['slug']] ?? [];
        $bangla($translation['name'] ?? null, "conditions.{$condition['slug']}.name");
        $bangla($translation['summary'] ?? null, "conditions.{$condition['slug']}.summary");

        foreach (['causes', 'signs', 'prevention'] as $list) {
            expect($translation[$list] ?? [])->toHaveCount(count($condition[$list]));

            foreach ($translation[$list] ?? [] as $i => $line) {
                $bangla($line, "conditions.{$condition['slug']}.{$list}.{$i}");
            }
        }
    }

    foreach ($en['lessons'] as $lesson) {
        $translation = $bn['lessons'][$lesson['slug']] ?? [];

        foreach (['title', 'description', 'objective'] as $field) {
            $bangla($translation[$field] ?? null, "lessons.{$lesson['slug']}.{$field}");
        }

        expect($translation['steps'] ?? [])->toHaveCount(count($lesson['steps']));

        foreach ($lesson['steps'] as $i => $step) {
            $bnStep = $translation['steps'][$i] ?? [];
            $bangla($bnStep['title'] ?? null, "lessons.{$lesson['slug']}.steps.{$i}.title");
            expect(array_keys($bnStep['payload'] ?? []))->toEqualCanonicalizing(b4eProseKeys($step['payload']));

            array_walk_recursive($bnStep['payload'], static function (mixed $value) use ($bangla, $lesson, $i): void {
                $bangla($value, "lessons.{$lesson['slug']}.steps.{$i}.payload");
            });

            if (isset($step['question'])) {
                $bangla($bnStep['question']['explanation'] ?? null, "lessons.{$lesson['slug']}.steps.{$i}.question.explanation");
                expect(array_keys($bnStep['question']['options'] ?? []))
                    ->toEqualCanonicalizing(array_column($step['question']['options'], 'value'));

                foreach ($bnStep['question']['options'] as $label) {
                    $bangla($label, "lessons.{$lesson['slug']}.steps.{$i}.question.options");
                }
            }
        }
    }

    foreach ($en['questions'] as $question) {
        $translation = $bn['questions'][$question['key']] ?? [];
        $bangla($translation['question'] ?? null, "questions.{$question['key']}.question");
        $bangla($translation['explanation'] ?? null, "questions.{$question['key']}.explanation");

        if (isset($question['metadata']['hint'])) {
            $bangla($translation['hint'] ?? null, "questions.{$question['key']}.hint");
        }

        if ($question['type'] === 'mcq') {
            expect(array_keys($translation['options'] ?? []))
                ->toEqualCanonicalizing(array_column($question['options'], 'value'));

            foreach ($translation['options'] as $label) {
                // A label may be an acronym shared by both languages (TSH, ACTH).
                expect(is_string($label) && trim($label) !== '')->toBeTrue("{$slug} questions.{$question['key']}.options");
            }
        }

        if ($question['type'] === 'short_answer') {
            expect($translation['rubric']['accepted'] ?? [])->not->toBeEmpty();

            foreach ($translation['rubric']['accepted'] as $phrase) {
                $bangla($phrase, "questions.{$question['key']}.rubric");
            }
        }
    }
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
    $rows = [];

    $system = BodySystem::query()->firstOrCreate(
        ['slug' => 'endocrine'],
        ['name' => 'Endocrine System', 'description' => 'Glands that send hormones through the blood.'],
    );

    foreach (B4E_ORGANS as $slug) {
        // The GLB must really exist in public/ for the organ to publish in
        // production; the fixture then stands in for it.
        expect(is_file(public_path(BodyContentSeeder::modelPathFor($slug))))->toBeTrue("{$slug}.glb is missing");

        Organ::factory()->create([
            'slug' => $slug,
            'name' => $slug,
            'body_system_id' => $system->getKey(),
            'model_path' => "models/pending/{$slug}.glb",
            'thumbnail_path' => null,
        ]);

        $this->fixture->withShippedOrgan($slug)->withModel($slug);
        $rows[] = b4eManifestRow($slug);
    }

    $this->fixture->withManifest($rows);
    $this->fixture->seeder()->run();
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships files that pass the body content validator', function (string $slug): void {
    [$en, $bn] = b4eFiles($slug);

    BodyContentValidator::validate($slug, $en, $bn, false);

    expect($en['organ']['system'])->toBe('endocrine');
})->with(B4E_ORGANS);

it('publishes the organ with one published structure per manifest node', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    [$en] = b4eFiles($slug);

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe("models/bp3d/organs/{$slug}.glb")
        ->and($organ->atlas_placement)->not->toBeNull();

    $authored = array_column($en['structures'], 'node');
    sort($authored);

    $published = AnatomicalStructure::query()
        ->where('organ_id', $organ->id)
        ->published()
        ->pluck('model_object_name')
        ->sort()
        ->values()
        ->all();

    expect($authored)->toBe(b4eManifestNodes($slug))
        ->and($published)->toBe(b4eManifestNodes($slug));

    $anchors = collect(b4eManifestRow($slug)['structures'])->mapWithKeys(
        static fn (array $s): array => [$s['node'] => array_map('floatval', $s['anchor'])],
    );

    AnatomicalStructure::query()->where('organ_id', $organ->id)->get()->each(
        static function (AnatomicalStructure $structure) use ($anchors): void {
            expect($structure->anchor_position)->toBe($anchors[$structure->model_object_name])
                ->and($structure->difficulty)->toBeBetween(1, 3)
                ->and(b4eIsBangla($structure->translated('name', 'bn')))->toBeTrue();
        },
    );
})->with(B4E_ORGANS);

it('tells a complete story in English and Bangla', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();

    $words = BodyContentValidator::wordCount(...);

    expect($words($story->how_it_works))->toBeBetween(120, 200)
        ->and($words($story->narration))->toBeBetween(80, 140)
        ->and($story->narration)->toStartWith($slug === 'parathyroid-glands' ? 'We are your' : 'I am your')
        ->and(count($story->needs))->toBeBetween(4, 6)
        ->and(count($story->harms))->toBeBetween(4, 6)
        ->and(count($story->communication))->toBeBetween(3, 6)
        ->and(count($story->daily_numbers))->toBeBetween(3, 5);

    foreach ($story->communication as $link) {
        expect($link['channel'])->toBeIn(['nerve', 'hormone', 'blood', 'lymph', 'mechanical']);

        if ($link['organ'] !== null) {
            expect($link['organ'])->toMatch('/^[a-z0-9]+(-[a-z0-9]+)*$/');
        }
    }

    foreach (['how_it_works', 'narration'] as $field) {
        expect(b4eIsBangla($story->translated($field, 'bn')))->toBeTrue("{$slug} story.{$field} (bn)");
    }

    expect($story->translated('narration', 'bn'))->toStartWith($slug === 'parathyroid-glands' ? 'আমরা আপনার' : 'আমি আপনার');

    foreach (['needs', 'harms', 'communication', 'daily_numbers'] as $list) {
        $translated = $story->translated($list, 'bn');

        expect($translated)->toHaveCount(count($story->{$list}));

        foreach ($translated as $row) {
            $prose = array_intersect_key($row, array_flip(['title', 'detail', 'partner', 'message', 'label', 'value']));
            expect($prose)->not->toBeEmpty();

            foreach ($prose as $value) {
                expect(b4eIsBangla($value))->toBeTrue("{$slug} story.{$list} (bn)");
            }
        }
    }
})->with(B4E_ORGANS);

it('uses only C5 presets and real nodes for its conditions', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->orderBy('position')->get();

    expect($conditions->count())->toBeBetween(2, 4);

    foreach ($conditions as $condition) {
        expect(PathologyPreset::values())->toContain($condition->visual_preset->value)
            ->and($condition->intensity)->toBeGreaterThan(0.0)->toBeLessThanOrEqual(1.0)
            ->and(b4eIsBangla($condition->translated('name', 'bn')))->toBeTrue()
            ->and(b4eIsBangla($condition->translated('summary', 'bn')))->toBeTrue();

        if ($condition->target_structure !== null) {
            expect(b4eManifestNodes($slug))->toContain($condition->target_structure);
        }
    }
})->with(B4E_ORGANS);

it('ships a full question bank and a guided lesson', function (string $slug): void {
    $organ = Organ::query()->where('slug', $slug)->sole();
    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->published()->get();
    $types = $bank->countBy(static fn (Question $q): string => $q->type->value);

    expect($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3]);

    [$en] = b4eFiles($slug);
    $scenarios = array_filter(
        $en['questions'],
        static fn (array $q): bool => $q['type'] === 'mcq' && str_contains($q['key'], '.scenario-'),
    );
    expect(count($scenarios))->toBeGreaterThanOrEqual(2);

    $structureSlugs = AnatomicalStructure::query()->where('organ_id', $organ->id)->pluck('slug')->all();

    $bank->where('type', QuestionType::Spatial)->each(static function (Question $q) use ($organ): void {
        expect($q->correct_structure_id)->not->toBeNull()
            ->and(AnatomicalStructure::query()->find($q->correct_structure_id)?->organ_id)->toBe($organ->id);
    });

    $bank->where('type', QuestionType::Mcq)->each(static function (Question $q): void {
        expect($q->options()->where('is_correct', true)->count())->toBe(1);
    });

    $lessons = Lesson::query()->where('organ_id', $organ->id)->published()->get();
    expect($lessons)->not->toBeEmpty();

    foreach ($lessons as $lesson) {
        $steps = $lesson->content['steps'];
        expect(count($steps))->toBeBetween(5, 7)
            ->and(collect($steps)->pluck('type'))->toContain('knowledge_check')
            ->and(b4eIsBangla($lesson->translated('title', 'bn')))->toBeTrue()
            ->and(Question::query()->where('lesson_id', $lesson->id)->count())->toBeGreaterThanOrEqual(1);

        foreach ($steps as $step) {
            foreach ($step['payload']['structures'] ?? [] as $structure) {
                expect($structureSlugs)->toContain($structure);
            }

            expect($step)->not->toHaveKey('question');
        }
    }
})->with(B4E_ORGANS);

it('translates every text field into Bangla', function (string $slug): void {
    [$en, $bn] = b4eFiles($slug);

    b4eAssertBanglaCoverage($slug, $en, $bn);

    $organ = Organ::query()->where('slug', $slug)->sole();
    expect(b4eIsBangla($organ->translated('name', 'bn')))->toBeTrue()
        ->and($organ->translated('key_facts', 'bn'))->toHaveCount(count($organ->key_facts));

    Question::query()->with('options')->where('organ_id', $organ->id)->get()->each(static function (Question $q) use ($slug): void {
        expect(b4eIsBangla($q->translated('question', 'bn')))->toBeTrue("{$slug} question {$q->id} (bn)")
            ->and(b4eIsBangla($q->translated('explanation', 'bn')))->toBeTrue("{$slug} explanation {$q->id} (bn)");

        $q->options->each(static function ($option) use ($slug): void {
            expect(trim((string) $option->translated('label', 'bn')))->not->toBe('', "{$slug} option {$option->value} (bn)");
        });
    });
})->with(B4E_ORGANS);

it('grades the short answers in English and Bangla', function (): void {
    $grader = app(ShortAnswerGrader::class);

    foreach (B4E_SHORT_ANSWERS as $key => [$english, $bangla]) {
        $question = Question::query()->where('metadata->key', $key)->sole();

        expect($grader->grade($question, $english, 'en'))->toBeTrue("{$key}: {$english}")
            ->and($grader->grade($question, $bangla, 'bn'))->toBeTrue("{$key}: {$bangla}")
            ->and($grader->grade($question, 'I do not know', 'en'))->toBeFalse()
            ->and($grader->grade($question, 'জানি না', 'bn'))->toBeFalse();
    }

    foreach (B4E_WRONG_ANSWERS as $key => [$english, $bangla]) {
        $question = Question::query()->where('metadata->key', $key)->sole();

        expect($grader->grade($question, $english, 'en'))->toBeFalse("{$key} must reject: {$english}")
            ->and($grader->grade($question, $bangla, 'bn'))->toBeFalse("{$key} must reject: {$bangla}");
    }

    $shortKeys = Question::query()
        ->whereIn('organ_id', Organ::query()->whereIn('slug', B4E_ORGANS)->select('id'))
        ->where('type', QuestionType::ShortAnswer)
        ->get()
        ->map(static fn (Question $q): string => $q->metadata['key'])
        ->sort()
        ->values()
        ->all();

    $expected = array_keys(B4E_SHORT_ANSWERS);
    sort($expected);

    expect($shortKeys)->toBe($expected);
});

it('gives each organ a ten-question exam at every difficulty', function (): void {
    foreach (B4E_ORGANS as $slug) {
        foreach ([1, 2, 3] as $difficulty) {
            // A fresh student per paper: one student's open exam holds its
            // questions, so a second concurrent paper would draw from the rest
            // (AssessmentSessionService). The bank, not the overlap, is under test.
            $this->actingAs(User::factory()->create());
            $this->postJson('/api/v1/assessments', ExamFixture::startBody([
                'scope_slug' => $slug,
                'mode' => 'exam',
                'timed' => true,
                'question_count' => 10,
                'difficulty' => $difficulty,
            ]))->assertCreated()->assertJsonCount(10, 'data.questions');
        }
    }
});

it('sends no answer key in the Explore props, in either locale', function (string $slug, string $locale): void {
    $user = User::factory()->create(['locale' => Locale::from($locale)]);

    $props = $this->actingAs($user)
        ->get("/explore/{$slug}")
        ->assertOk()
        ->viewData('page')['props'];

    expect($props['locale'])->toBe($locale)
        ->and($props['organ']['slug'] ?? null)->toBe($slug)
        ->and($props['story'])->not->toBeNull()
        ->and($props['conditions'])->not->toBeEmpty()
        ->and(array_intersect(b4eKeys($props), B4E_ANSWER_KEYS))->toBe([]);

    if ($locale === 'bn') {
        expect(b4eIsBangla($props['organ']['name']))->toBeTrue()
            ->and(b4eIsBangla($props['story']['narration']))->toBeTrue()
            ->and(b4eIsBangla($props['conditions'][0]['name']))->toBeTrue();
    } else {
        expect(b4eIsBangla($props['story']['narration']))->toBeFalse();
    }
})->with(B4E_ORGANS)->with(['en', 'bn']);

<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Http\Middleware\SetLocale;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\User;
use App\Services\Assessment\ShortAnswerGrader;
use Database\Seeders\BodyContent\BodyContentValidator;
use Database\Seeders\BodyContentSeeder;
use Illuminate\Support\Facades\File;
use Tests\Support\BodyContentFixture;
use Tests\Support\ExamFixture;

/*
| Lane B7-REPRODUCTIVE (handover 19): the English and Bangla body content for
| the seven reproductive organs, seeded in memory through BodyContentSeeder
| against the real manifest rows and a scratch copy of the model folder.
*/

const B7_ORGANS = ['uterus', 'ovaries', 'uterine-tubes', 'vagina', 'testes', 'prostate-gland', 'penis'];

/**
 * A realistic student answer in each language for every short answer, so the
 * rubrics are proven against the grader rather than against themselves.
 *
 * @var array<string, array{en: string, bn: string}>
 */
const B7_MODEL_ANSWERS = [
    'uterus.short.endometrium' => ['en' => 'It is the endometrium', 'bn' => 'এন্ডোমেট্রিয়াম'],
    'uterus.short.hpv' => ['en' => 'Human papillomavirus', 'bn' => 'হিউম্যান প্যাপিলোমাভাইরাস'],
    'ovaries.short.ovulation' => ['en' => 'Ovulation', 'bn' => 'ডিম্বস্ফোটন'],
    'ovaries.short.corpus-luteum' => ['en' => 'the corpus luteum', 'bn' => 'কর্পাস লুটিয়াম'],
    'uterine-tubes.short.fimbriae' => ['en' => 'Fimbriae', 'bn' => 'ফিমব্রিয়া'],
    'uterine-tubes.short.ectopic' => ['en' => 'An ectopic pregnancy', 'bn' => 'একটোপিক গর্ভধারণ'],
    'vagina.short.lactobacilli' => ['en' => 'Lactobacilli', 'bn' => 'ল্যাকটোব্যাসিলাস ব্যাকটেরিয়া'],
    'vagina.short.cervix' => ['en' => 'The cervix', 'bn' => 'জরায়ুগ্রীবা'],
    'testes.short.epididymis' => ['en' => 'The epididymis', 'bn' => 'এপিডিডাইমিস'],
    'testes.short.testosterone' => ['en' => 'Testosterone', 'bn' => 'টেস্টোস্টেরন'],
    'prostate-gland.short.bph' => ['en' => 'Benign prostatic hyperplasia', 'bn' => 'প্রোস্টেট গ্রন্থির নিরীহ বৃদ্ধি'],
    'prostate-gland.short.seminal-vesicles' => ['en' => 'The seminal vesicles', 'bn' => 'শুক্রথলি'],
    'penis.short.corpora-cavernosa' => ['en' => 'Corpora cavernosa', 'bn' => 'কর্পাস ক্যাভার্নোসাম'],
    'penis.short.urethra' => ['en' => 'The urethra', 'bn' => 'মূত্রপথ'],
];

/** Keys that would reveal an answer if they reached the client (invariant 4). */
const B7_ANSWER_KEYS = ['is_correct', 'correct_structure_id', 'correct_option_id', 'correct_sequence', 'rubric', 'rubric_bn', 'accepted'];

/**
 * @return array<string, mixed>
 */
function b7ManifestRow(string $slug): array
{
    $manifest = json_decode((string) file_get_contents(public_path('models/bp3d/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['organs'] as $row) {
        if ($row['slug'] === $slug) {
            return $row;
        }
    }

    throw new RuntimeException("No manifest row for [{$slug}].");
}

/**
 * @return list<string> the structure slugs behind the manifest's nodes
 */
function b7ManifestSlugs(string $slug): array
{
    return array_map(
        static fn (array $structure): string => substr((string) $structure['node'], strlen($slug) + 2),
        b7ManifestRow($slug)['structures'],
    );
}

/**
 * @return array{0: array<string, mixed>, 1: array<string, mixed>}
 */
function b7Files(string $slug): array
{
    return [
        require database_path("seeders/data/body/{$slug}/en.php"),
        require database_path("seeders/data/body/{$slug}/bn.php"),
    ];
}

function b7Seed(BodyContentFixture $fixture, string ...$slugs): void
{
    $system = BodySystem::query()->firstOrCreate(
        ['slug' => 'reproductive'],
        ['name' => 'Reproductive System', 'description' => 'Makes sex cells and hormones.'],
    );

    $rows = [];

    foreach ($slugs as $slug) {
        Organ::factory()->create([
            'slug' => $slug,
            'body_system_id' => $system->getKey(),
            'model_path' => "models/pending/{$slug}.glb",
            'thumbnail_path' => null,
        ]);

        $fixture->withShippedOrgan($slug);

        if (is_file(public_path(BodyContentSeeder::modelPathFor($slug)))) {
            $fixture->withModel($slug);
        }

        $rows[] = b7ManifestRow($slug);
    }

    $fixture->withManifest($rows);
    $fixture->seeder()->run();
}

/**
 * Assert a Bangla string is present, is written in Bangla, and keeps its
 * quantities in Bangla digits (a Latin digit is allowed only inside a name
 * such as S2, B12 or CO₂, where it follows a Latin letter).
 */
function b7AssertBangla(mixed $value, string $path): void
{
    expect($value)->toBeString("{$path} is missing")
        ->and(trim((string) $value))->not->toBe('', "{$path} is empty")
        ->and(preg_match('/\p{Bengali}/u', (string) $value))->toBe(1, "{$path} is not Bangla");

    expect(preg_match('/(?<![A-Za-z])[0-9]/', (string) $value))->toBe(0, "{$path} uses a Latin digit: {$value}");
}

/**
 * @param  array<array-key, mixed>  $en
 * @param  list<string|null>  $fields  null checks each list item itself
 */
function b7AssertTranslatedList(array $en, mixed $bn, array $fields, string $path): void
{
    expect($bn)->toBeArray("{$path} is missing")->toHaveCount(count($en), "{$path} has a different length");

    foreach (array_keys($en) as $index) {
        foreach ($fields as $field) {
            if ($field === null) {
                b7AssertBangla($bn[$index] ?? null, "{$path}.{$index}");
            } else {
                b7AssertBangla($bn[$index][$field] ?? null, "{$path}.{$index}.{$field}");
            }
        }
    }
}

/**
 * Every prose field of one lesson step payload, recursively, must be in the
 * Bangla copy at the same position. `structures` and `reference` are ids.
 *
 * @param  array<array-key, mixed>  $en
 */
function b7AssertPayload(array $en, mixed $bn, string $path): void
{
    expect($bn)->toBeArray("{$path} is missing");

    foreach ($en as $key => $value) {
        if (in_array($key, ['structures', 'reference'], true)) {
            continue;
        }

        if (is_array($value)) {
            b7AssertPayload($value, $bn[$key] ?? null, "{$path}.{$key}");
        } else {
            b7AssertBangla($bn[$key] ?? null, "{$path}.{$key}");
        }
    }
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships valid English and Bangla files for every reproductive organ', function (string $slug): void {
    [$en, $bn] = b7Files($slug);

    BodyContentValidator::validate($slug, $en, $bn, false);

    expect(array_column($en['structures'], 'slug'))->toEqualCanonicalizing(b7ManifestSlugs($slug))
        ->and(count($en['questions']))->toBeGreaterThanOrEqual(12)
        ->and($en['story']['how_it_works'])->toBeString();

    $words = BodyContentValidator::wordCount($en['story']['how_it_works']);
    expect($words)->toBeGreaterThanOrEqual(120)->toBeLessThanOrEqual(200);

    $types = array_count_values(array_column($en['questions'], 'type'));
    expect($types['mcq'] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types['spatial'] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types['short_answer'] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and(array_unique(array_column($en['questions'], 'difficulty')))->toEqualCanonicalizing([1, 2, 3]);

    foreach ($en['conditions'] as $condition) {
        expect(PathologyPreset::tryFrom($condition['visual_preset']))->not->toBeNull();
    }

    foreach ($en['lessons'] as $lesson) {
        expect(count($lesson['steps']))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(7);

        foreach ($lesson['steps'] as $step) {
            foreach ($step['payload']['structures'] ?? [] as $structure) {
                expect(array_column($en['structures'], 'slug'))->toContain($structure);
            }
        }
    }
})->with(B7_ORGANS);

it('translates every English text field into Bangla', function (string $slug): void {
    [$en, $bn] = b7Files($slug);

    foreach (['name', 'tagline', 'description', 'did_you_know', 'medical_importance'] as $field) {
        b7AssertBangla($bn['organ'][$field] ?? null, "organ.{$field}");
    }
    b7AssertTranslatedList($en['organ']['key_facts'], $bn['organ']['key_facts'] ?? null, ['label', 'value'], 'organ.key_facts');

    foreach ($en['structures'] as $structure) {
        foreach (['name', 'description', 'function', 'location'] as $field) {
            b7AssertBangla($bn['structures'][$structure['slug']][$field] ?? null, "structures.{$structure['slug']}.{$field}");
        }
    }

    b7AssertBangla($bn['story']['how_it_works'] ?? null, 'story.how_it_works');
    b7AssertBangla($bn['story']['narration'] ?? null, 'story.narration');
    expect($bn['story']['narration'])->toContain('আমি আপনার');
    b7AssertTranslatedList($en['story']['needs'], $bn['story']['needs'] ?? null, ['title', 'detail'], 'story.needs');
    b7AssertTranslatedList($en['story']['harms'], $bn['story']['harms'] ?? null, ['title', 'detail'], 'story.harms');
    b7AssertTranslatedList($en['story']['communication'], $bn['story']['communication'] ?? null, ['partner', 'message'], 'story.communication');
    b7AssertTranslatedList($en['story']['daily_numbers'], $bn['story']['daily_numbers'] ?? null, ['label', 'value'], 'story.daily_numbers');

    foreach ($en['conditions'] as $condition) {
        $translated = $bn['conditions'][$condition['slug']] ?? null;
        $path = "conditions.{$condition['slug']}";
        b7AssertBangla($translated['name'] ?? null, "{$path}.name");
        b7AssertBangla($translated['summary'] ?? null, "{$path}.summary");

        foreach (['causes', 'signs', 'prevention'] as $list) {
            b7AssertTranslatedList($condition[$list], $translated[$list] ?? null, [null], "{$path}.{$list}");
        }
    }

    foreach ($en['lessons'] as $lesson) {
        $translated = $bn['lessons'][$lesson['slug']] ?? null;
        $path = "lessons.{$lesson['slug']}";

        foreach (['title', 'description', 'objective'] as $field) {
            b7AssertBangla($translated[$field] ?? null, "{$path}.{$field}");
        }

        expect($translated['steps'] ?? null)->toHaveCount(count($lesson['steps']));

        foreach ($lesson['steps'] as $index => $step) {
            b7AssertBangla($translated['steps'][$index]['title'] ?? null, "{$path}.steps.{$index}.title");
            b7AssertPayload($step['payload'], $translated['steps'][$index]['payload'] ?? null, "{$path}.steps.{$index}.payload");

            if (isset($step['question'])) {
                b7AssertBangla($translated['steps'][$index]['question']['explanation'] ?? null, "{$path}.steps.{$index}.question.explanation");
                expect(array_keys($translated['steps'][$index]['question']['options'] ?? []))
                    ->toEqualCanonicalizing(array_column($step['question']['options'], 'value'));

                foreach ($translated['steps'][$index]['question']['options'] as $value => $label) {
                    b7AssertBangla($label, "{$path}.steps.{$index}.question.options.{$value}");
                }
            }
        }
    }

    foreach ($en['questions'] as $question) {
        $translated = $bn['questions'][$question['key']] ?? null;
        $path = "questions.{$question['key']}";
        b7AssertBangla($translated['question'] ?? null, "{$path}.question");
        b7AssertBangla($translated['explanation'] ?? null, "{$path}.explanation");

        if (isset($question['metadata']['hint'])) {
            b7AssertBangla($translated['hint'] ?? null, "{$path}.hint");
        }

        if ($question['type'] === 'mcq') {
            expect(array_keys($translated['options'] ?? []))->toEqualCanonicalizing(array_column($question['options'], 'value'));

            foreach ($translated['options'] as $value => $label) {
                b7AssertBangla($label, "{$path}.options.{$value}");
            }
        }

        if ($question['type'] === 'short_answer') {
            expect($translated['rubric']['accepted'] ?? $translated['rubric']['required'] ?? [])->not->toBeEmpty("{$path} has no Bangla rubric");
            expect(B7_MODEL_ANSWERS)->toHaveKey($question['key']);
        }
    }
})->with(B7_ORGANS);

it('publishes the organ with every manifest structure, its story, conditions, lessons and questions', function (string $slug): void {
    expect(is_file(public_path(BodyContentSeeder::modelPathFor($slug))))->toBeTrue("the {$slug} GLB is missing");

    b7Seed($this->fixture, $slug);

    $organ = Organ::query()->where('slug', $slug)->sole();
    [$en, $bn] = b7Files($slug);

    expect($organ->status)->toBe(OrganStatus::Published)
        ->and($organ->model_path)->toBe("models/bp3d/organs/{$slug}.glb")
        ->and($organ->translated('name', 'bn'))->toBe($bn['organ']['name']);

    $published = AnatomicalStructure::query()->where('organ_id', $organ->id)->published()->get();
    expect($published->pluck('slug')->all())->toEqualCanonicalizing(b7ManifestSlugs($slug))
        ->and($published->pluck('model_object_name')->all())
        ->toEqualCanonicalizing(array_column(b7ManifestRow($slug)['structures'], 'node'));

    foreach ($published as $structure) {
        expect($structure->translated('name', 'bn'))->toBe($bn['structures'][$structure->slug]['name']);
    }

    $story = OrganStory::query()->where('organ_id', $organ->id)->sole();
    expect($story->how_it_works)->toBe($en['story']['how_it_works'])
        ->and($story->translated('how_it_works', 'bn'))->toBe($bn['story']['how_it_works'])
        ->and($story->translated('narration', 'bn'))->toBe($bn['story']['narration'])
        ->and(count($story->needs))->toBeGreaterThanOrEqual(4)
        ->and(count($story->harms))->toBeGreaterThanOrEqual(4)
        ->and(count($story->communication))->toBeGreaterThanOrEqual(3)
        ->and(count($story->daily_numbers))->toBeGreaterThanOrEqual(3);

    $conditions = OrganCondition::query()->where('organ_id', $organ->id)->get();
    $nodes = array_column(b7ManifestRow($slug)['structures'], 'node');
    expect($conditions->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4);

    foreach ($conditions as $condition) {
        expect($condition->visual_preset)->toBeInstanceOf(PathologyPreset::class)
            ->and($condition->translated('name', 'bn'))->toBe($bn['conditions'][$condition->slug]['name']);

        if ($condition->target_structure !== null) {
            expect($nodes)->toContain($condition->target_structure);
        }
    }

    expect(Lesson::query()->where('organ_id', $organ->id)->published()->count())->toBeGreaterThanOrEqual(1);

    $bank = Question::query()->where('organ_id', $organ->id)->whereNull('lesson_id')->get();
    $types = $bank->countBy(fn (Question $q): string => $q->type->value)->all();
    expect($bank->count())->toBeGreaterThanOrEqual(12)
        ->and($types[QuestionType::Mcq->value] ?? 0)->toBeGreaterThanOrEqual(6)
        ->and($types[QuestionType::Spatial->value] ?? 0)->toBeGreaterThanOrEqual(4)
        ->and($types[QuestionType::ShortAnswer->value] ?? 0)->toBeGreaterThanOrEqual(2)
        ->and($bank->whereNotNull('correct_structure_id')->count())->toBe($types[QuestionType::Spatial->value]);
})->with(B7_ORGANS);

it('grades a short answer written in either language against the shipped rubrics', function (string $slug): void {
    b7Seed($this->fixture, $slug);

    $grader = app(ShortAnswerGrader::class);
    $organ = Organ::query()->where('slug', $slug)->sole();
    $shorts = Question::query()->where('organ_id', $organ->id)->where('type', QuestionType::ShortAnswer)->get();

    expect($shorts->count())->toBeGreaterThanOrEqual(2);

    foreach ($shorts as $question) {
        $key = $question->metadata['key'];
        expect($question->metadata)->toHaveKey('rubric_bn')
            ->and($grader->grade($question, B7_MODEL_ANSWERS[$key]['en'], 'en'))->toBeTrue("{$key} rejects its English answer")
            ->and($grader->grade($question, B7_MODEL_ANSWERS[$key]['bn'], 'bn'))->toBeTrue("{$key} rejects its Bangla answer")
            ->and($grader->grade($question, 'I do not know', 'en'))->toBeFalse()
            ->and($grader->grade($question, 'আমি জানি না', 'bn'))->toBeFalse();
    }
})->with(B7_ORGANS);

it('sends no answer key in the Explore props, in English or in Bangla', function (string $slug): void {
    b7Seed($this->fixture, $slug);
    [$en, $bn] = b7Files($slug);

    $this->actingAs(User::factory()->create());

    foreach (['en' => $en, 'bn' => $bn] as $locale => $copy) {
        $response = $this->withCookie(SetLocale::COOKIE, $locale)
            ->get("/explore/{$slug}")
            ->assertOk();

        $props = $response->viewData('page')['props'];

        expect($props['organ']['name'])->toBe($copy['organ']['name'])
            ->and($props['story'])->not->toBeNull()
            ->and($props['conditions'])->toHaveCount(count($en['conditions']));

        if ($locale === 'bn') {
            expect($props['story']['narration'])->toBe($bn['story']['narration'])
                ->and($props['conditions'][0]['name'])->toBe($bn['conditions'][$en['conditions'][0]['slug']]['name']);
        }

        $json = json_encode($props, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach (B7_ANSWER_KEYS as $forbidden) {
            expect($json)->not->toContain("\"{$forbidden}\"");
        }

        expect($json)->not->toContain('"correct":');
    }
})->with(B7_ORGANS);

it('supports a ten-question exam at every difficulty', function (string $slug): void {
    b7Seed($this->fixture, $slug);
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
})->with(B7_ORGANS);

it('seeds all seven organs together idempotently', function (): void {
    b7Seed($this->fixture, ...B7_ORGANS);
    $first = [Question::query()->count(), AnatomicalStructure::query()->count(), OrganCondition::query()->count()];

    $this->fixture->seeder()->run();

    expect([Question::query()->count(), AnatomicalStructure::query()->count(), OrganCondition::query()->count()])->toBe($first)
        ->and(Organ::query()->whereIn('slug', B7_ORGANS)->where('status', OrganStatus::Published)->count())->toBe(7)
        ->and(File::isDirectory($this->fixture->dataPath))->toBeTrue();
});

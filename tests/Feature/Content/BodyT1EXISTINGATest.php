<?php

declare(strict_types=1);

use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Simulation;
use App\Services\Assessment\ShortAnswerGrader;
use App\Support\I18n\LocalizedJson;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\AssessmentSeeder;
use Database\Seeders\BodyContent\BodyContentValidator;
use Database\Seeders\LessonCheckpointSeeder;
use Database\Seeders\LessonSeeder;
use Database\Seeders\MissionSeeder;
use Database\Seeders\OrganEditorialSeeder;
use Database\Seeders\OrganLessonSeeder;
use Database\Seeders\OrganMissionSeeder;
use Database\Seeders\PlatformSeeder;
use Database\Seeders\QuestionBankSeeder;
use Database\Seeders\SimulationSeeder;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\BodyContentFixture;

/*
| Lane T1-EXISTING-A (handover 19): the story, conditions and complete Bangla
| translation of five organs AnatomySeeder already publishes with their Tripo
| models — heart, lungs, brain, eyeball and skin.
|
| The real content seeders run in memory, then BodyContentSeeder loads only
| these five directories (from a scratch copy, so another lane's unfinished
| directory cannot fail this test). The coverage helper walks every
| translatable row those seeders wrote for the five organs and lists each
| (model, field) — down to each prose leaf of a JSON field — that has no
| Bangla. The list must be empty.
*/

const T1A_ORGANS = ['heart', 'lungs', 'brain', 'eyeball', 'skin'];

/**
 * A realistic Bangla student answer for every short-answer question, keyed by
 * the English stem, so each rubric_bn is proven against the real grader.
 *
 * @var array<string, string>
 */
const T1A_BANGLA_ANSWERS = [
    'Name the chamber whose wall is thickest, and say why.' => 'বাম নিলয়, কারণ একে সারা দেহে রক্ত পাঠাতে হয়',
    'Which chamber of the heart receives blood returning from the body through the venae cavae?' => 'ডান অলিন্দ',
    'Name the vessel that carries deoxygenated blood away from the heart to the lungs.' => 'ফুসফুসীয় ধমনিকাণ্ড',
    'What is the name of the tube that carries air from the larynx down to the bronchi?' => 'শ্বাসনালি',
    'Name the gas that the lungs remove from the blood and breathe out as waste.' => 'কার্বন ডাইঅক্সাইড',
    'Which lung has only two lobes, and which organ takes up the space where a third lobe would be?' => 'বাম ফুসফুস, আর জায়গাটি নেয় হৃৎপিণ্ড',
    'Which lobe would you expect to be affected if someone could no longer understand speech?' => 'টেম্পোরাল খণ্ড',
    'Which part of the brain coordinates balance and smooth movement?' => 'লঘুমস্তিষ্ক',
    'What name is given to the folded outer layer of grey matter covering the cerebrum?' => 'সেরিব্রাল কর্টেক্স',
    'Name the layer at the back of the eye that contains the light-sensitive cells.' => 'রেটিনা',
    'What is the black opening in the centre of the iris called?' => 'তারারন্ধ্র',
    'Which nerve carries signals from the retina to the brain?' => 'অপটিক স্নায়ু',
    'What is the oily substance made by sebaceous glands called?' => 'সেবাম',
    'From what structure in the skin does a hair grow?' => 'লোমকূপ থেকে',
    'Explain how sweating cools the body.' => 'ঘাম বাষ্পীভূত হওয়ার সময় ত্বক থেকে তাপ নিয়ে যায়',
];

/**
 * The seeders that write the five organs' existing content, then
 * BodyContentSeeder over a scratch copy of just the five directories.
 */
function t1aSeed(BodyContentFixture $fixture): void
{
    test()->seed([
        PlatformSeeder::class,
        AnatomySeeder::class,
        OrganEditorialSeeder::class,
        LessonSeeder::class,
        OrganLessonSeeder::class,
        LessonCheckpointSeeder::class,
        AssessmentSeeder::class,
        QuestionBankSeeder::class,
        MissionSeeder::class,
        OrganMissionSeeder::class,
        SimulationSeeder::class,
    ]);

    foreach (T1A_ORGANS as $slug) {
        $fixture->withShippedOrgan($slug);
    }

    $fixture->seeder()->run();
}

/**
 * Every (model, field) of the five organs' translatable rows that has no
 * Bangla, as readable "Model#id field.path" strings. JSON fields are walked
 * leaf by leaf with LocalizedJson's own rule for what counts as prose, so a
 * half-translated lesson step shows up as the exact leaf it is missing.
 *
 * @return list<string>
 */
function t1aMissingTranslations(Organ $organ): array
{
    $missing = [];
    $organId = $organ->getKey();

    $rows = collect([$organ])
        ->concat(AnatomicalStructure::query()->where('organ_id', $organId)->get())
        ->concat(OrganStory::query()->where('organ_id', $organId)->get())
        ->concat(OrganCondition::query()->where('organ_id', $organId)->get())
        ->concat(Lesson::query()->where('organ_id', $organId)->get())
        ->concat(Question::query()->where('organ_id', $organId)->get())
        ->concat(QuestionOption::query()->whereIn('question_id', Question::query()->where('organ_id', $organId)->select('id'))->get())
        ->concat(Mission::query()->where('organ_id', $organId)->get())
        ->concat(Simulation::query()->where('organ_id', $organId)->get());

    foreach ($rows as $row) {
        /** @var Model $row */
        $label = class_basename($row).'#'.$row->getKey();

        $translations = ContentTranslation::query()
            ->where('translatable_type', $row->getMorphClass())
            ->where('translatable_id', $row->getKey())
            ->where('locale', 'bn')
            ->pluck('value', 'field');

        /** @var list<string> $fields */
        $fields = method_exists($row, 'translatable') ? $row->translatable() : [];

        foreach ($fields as $field) {
            $base = $row->getAttribute($field);

            if ($base === null || $base === '' || $base === []) {
                continue;
            }

            $raw = $translations[$field] ?? null;

            if (! is_string($raw) || trim($raw) === '') {
                $missing[] = "{$label} {$field}";

                continue;
            }

            if (is_array($base)) {
                $allText = $row instanceof OrganCondition && in_array($field, ['causes', 'signs', 'prevention'], true);
                $translated = json_decode($raw, true);

                foreach (t1aMissingLeaves($base, $translated, $allText, $field) as $leaf) {
                    $missing[] = "{$label} {$leaf}";
                }
            }
        }

        if ($row instanceof Question) {
            $metadata = $row->metadata ?? [];

            if (is_string($metadata['hint'] ?? null) && trim((string) ($metadata['hint_bn'] ?? '')) === '') {
                $missing[] = "{$label} metadata.hint_bn";
            }

            if (is_array($metadata['rubric'] ?? null) && ! is_array($metadata['rubric_bn'] ?? null)) {
                $missing[] = "{$label} metadata.rubric_bn";
            }
        }
    }

    return $missing;
}

/**
 * The prose leaves of `$base` with no non-empty string at the same path in
 * `$translated` — LocalizedJson::overlay's rule, reported instead of applied.
 *
 * @return list<string>
 */
function t1aMissingLeaves(mixed $base, mixed $translated, bool $inText, string $path): array
{
    if (is_string($base)) {
        return $inText && (! is_string($translated) || trim($translated) === '') ? [$path] : [];
    }

    if (! is_array($base)) {
        return [];
    }

    $missing = [];

    foreach ($base as $key => $value) {
        $childInText = $inText || (is_string($key) && in_array($key, LocalizedJson::TEXT_KEYS, true));
        $child = is_array($translated) ? ($translated[$key] ?? null) : null;

        array_push($missing, ...t1aMissingLeaves($value, $child, $childInText, "{$path}.{$key}"));
    }

    return $missing;
}

/**
 * Every string leaf of a bn.php file, with its path.
 *
 * @return array<string, string>
 */
function t1aStrings(mixed $value, string $path = 'bn'): array
{
    if (is_string($value)) {
        return [$path => $value];
    }

    $strings = [];

    foreach (is_array($value) ? $value : [] as $key => $child) {
        $strings += t1aStrings($child, "{$path}.{$key}");
    }

    return $strings;
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships valid story and condition files for the five existing organs', function (string $slug): void {
    $directory = database_path("seeders/data/body/{$slug}");
    $en = require "{$directory}/en.php";
    $bn = require "{$directory}/bn.php";

    BodyContentValidator::validate($slug, $en, $bn, true);

    expect(array_keys($en))->toEqualCanonicalizing(['story', 'conditions'])
        ->and(BodyContentValidator::wordCount($en['story']['how_it_works']))->toBeGreaterThanOrEqual(120)->toBeLessThanOrEqual(200)
        ->and(count($en['story']['daily_numbers']))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5)
        ->and($en['story']['narration'])->toMatch('/^(I am|We are) your /');

    foreach ($en['conditions'] as $condition) {
        expect(PathologyPreset::tryFrom($condition['visual_preset']))->not->toBeNull();

        if ($condition['target_structure'] !== null) {
            expect($condition['target_structure'])->toStartWith("{$slug}__");
        }
    }
})->with(T1A_ORGANS);

it('writes Bangla with Bangla digits', function (string $slug): void {
    $bn = require database_path("seeders/data/body/{$slug}/bn.php");

    foreach (t1aStrings($bn) as $path => $value) {
        if (str_contains($path, '.rubric.')) {
            continue;
        }

        expect(preg_match('/\p{Bengali}/u', $value))->toBe(1, "{$path} is not Bangla: {$value}")
            // A Latin digit is allowed only inside a name such as CO₂ or B12.
            ->and(preg_match('/(?<![A-Za-z])[0-9]/', $value))->toBe(0, "{$path} uses a Latin digit: {$value}");
    }
})->with(T1A_ORGANS);

it('translates every translatable row of the five organs into Bangla', function (): void {
    t1aSeed($this->fixture);

    foreach (T1A_ORGANS as $slug) {
        $organ = Organ::query()->where('slug', $slug)->firstOrFail();

        expect(OrganStory::query()->where('organ_id', $organ->getKey())->exists())->toBeTrue("{$slug} has no story")
            ->and(OrganCondition::query()->where('organ_id', $organ->getKey())->count())->toBeGreaterThanOrEqual(2)
            ->and(Question::query()->where('organ_id', $organ->getKey())->count())->toBeGreaterThan(10)
            ->and(t1aMissingTranslations($organ))->toBe([], "{$slug} is missing Bangla");
    }
});

it('reads the organs back in Bangla through the models', function (): void {
    t1aSeed($this->fixture);

    $heart = Organ::query()->where('slug', 'heart')->firstOrFail();
    $cataract = OrganCondition::query()->where('slug', 'cataract')->firstOrFail();
    $mission = Mission::query()->where('slug', 'trace-the-blood')->firstOrFail();

    expect($heart->translated('name', 'bn'))->toBe('হৃৎপিণ্ড')
        ->and($heart->translated('name', 'en'))->toBe('Heart')
        ->and($cataract->translated('name', 'bn'))->toBe('ছানি')
        ->and($cataract->target_structure)->toBe('eyeball__cornea')
        ->and(LocalizedJson::field($mission, 'configuration', 'bn')['steps'][0]['structure_id'])
        ->toBe($mission->configuration['steps'][0]['structure_id']);
});

it('grades a Bangla answer to every short-answer question', function (): void {
    t1aSeed($this->fixture);

    $grader = new ShortAnswerGrader;
    $questions = Question::query()
        ->whereIn('organ_id', Organ::query()->whereIn('slug', T1A_ORGANS)->select('id'))
        ->where('type', QuestionType::ShortAnswer)
        ->get();

    expect($questions->pluck('question')->all())->toEqualCanonicalizing(array_keys(T1A_BANGLA_ANSWERS));

    foreach ($questions as $question) {
        $answer = T1A_BANGLA_ANSWERS[$question->question];

        expect($question->metadata['rubric_bn'] ?? null)->toBeArray()
            ->and($grader->grade($question, $answer, 'bn'))->toBeTrue("[{$question->question}] rejects [{$answer}]")
            ->and($grader->grade($question, 'আমি জানি না', 'bn'))->toBeFalse();
    }
});

it('is idempotent', function (): void {
    t1aSeed($this->fixture);
    $count = ContentTranslation::query()->count();

    $this->fixture->seeder()->run();

    expect(ContentTranslation::query()->count())->toBe($count);
});

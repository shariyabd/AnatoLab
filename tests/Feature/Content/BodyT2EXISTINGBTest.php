<?php

declare(strict_types=1);

use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use App\Models\Achievement;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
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
use Database\Seeders\AchievementSeeder;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\AssessmentSeeder;
use Database\Seeders\BodyContent\BodyContentValidator;
use Database\Seeders\BodyContentSeeder;
use Database\Seeders\BodyTaxonomySeeder;
use Database\Seeders\ExamAchievementSeeder;
use Database\Seeders\ExtendedAchievementSeeder;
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
| Lane T2-EXISTING-B (handover 19): the story, conditions and complete Bangla
| translation of four organs AnatomySeeder already publishes with their Tripo
| models — liver, pancreas, intestine and kidneys — plus `_shared/bn.php`
| (body systems and achievements).
|
| The real content seeders run in memory, then BodyContentSeeder loads only
| these four directories and `_shared` (from a scratch copy, so another lane's
| unfinished directory cannot fail this test). The coverage helper walks every
| translatable row those seeders wrote for the four organs and lists each
| (model, field) — down to each prose leaf of a JSON field — that has no
| Bangla. The list must be empty.
*/

const T2B_ORGANS = ['liver', 'pancreas', 'intestine', 'kidneys'];

/**
 * A realistic Bangla student answer for every short-answer question, keyed by
 * the English stem, so each rubric_bn is proven against the real grader.
 *
 * @var array<string, string>
 */
const T2B_BANGLA_ANSWERS = [
    'Which organ stores the bile made by the liver?' => 'পিত্তথলি',
    'Name the vein that carries blood from the stomach and intestines to the liver.' => 'হেপাটিক পোর্টাল শিরা',
    'What does bile do to fats in the small intestine?' => 'বড় চর্বির দানাকে ছোট ছোট ফোঁটায় ভেঙে দেয়',
    'Name the pancreatic hormone that lowers blood glucose.' => 'ইনসুলিন',
    'Into which part of the small intestine does the pancreatic duct empty?' => 'ডিওডেনাম',
    'What do the islets of Langerhans release, and where do they release it?' => 'ইনসুলিন ও গ্লুকাগন হরমোন, সরাসরি রক্তে',
    'Name the first part of the small intestine.' => 'ডিওডেনাম',
    'What does the large intestine mainly absorb?' => 'পানি ও লবণ',
    'Which vitamin is absorbed only in the ileum?' => 'ভিটামিন বি১২',
    'Name the liquid waste that the kidneys produce.' => 'মূত্র',
    'Which tube carries urine from each kidney to the bladder?' => 'মূত্রনালি',
    'Why is there normally no protein in urine?' => 'আমিষের অণু অনেক বড়, তাই ছাঁকনি দিয়ে পার হতে পারে না',
];

function t2bSeed(BodyContentFixture $fixture): void
{
    test()->seed([
        PlatformSeeder::class,
        AnatomySeeder::class,
        BodyTaxonomySeeder::class,
        OrganEditorialSeeder::class,
        LessonSeeder::class,
        OrganLessonSeeder::class,
        LessonCheckpointSeeder::class,
        AssessmentSeeder::class,
        QuestionBankSeeder::class,
        MissionSeeder::class,
        OrganMissionSeeder::class,
        SimulationSeeder::class,
        AchievementSeeder::class,
        ExamAchievementSeeder::class,
        ExtendedAchievementSeeder::class,
    ]);

    foreach ([...T2B_ORGANS, BodyContentSeeder::SHARED_DIRECTORY] as $directory) {
        $fixture->withShippedOrgan($directory);
    }

    $fixture->seeder()->run();
}

/**
 * The Bangla rows of one model, field => stored value.
 *
 * @return array<string, string>
 */
function t2bTranslations(Model $row): array
{
    /** @var array<string, string> $values */
    $values = ContentTranslation::query()
        ->where('translatable_type', $row->getMorphClass())
        ->where('translatable_id', $row->getKey())
        ->where('locale', 'bn')
        ->pluck('value', 'field')
        ->all();

    return $values;
}

/**
 * Every (model, field) of the given rows that has no Bangla, as readable
 * "Model#id field.path" strings. JSON fields are walked leaf by leaf with
 * LocalizedJson's own rule for what counts as prose, so a half-translated
 * lesson step shows up as the exact leaf it is missing.
 *
 * @param  iterable<Model>  $rows
 * @return list<string>
 */
function t2bMissingIn(iterable $rows): array
{
    $missing = [];

    foreach ($rows as $row) {
        /** @var Model&object{translatable: callable} $row */
        $label = class_basename($row).'#'.$row->getKey();
        $translations = t2bTranslations($row);

        foreach ($row->translatable() as $field) {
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

                foreach (t2bMissingLeaves($base, json_decode($raw, true), $allText, $field) as $leaf) {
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
 * Every translatable row of one organ that is missing Bangla.
 *
 * @return list<string>
 */
function t2bMissingTranslations(Organ $organ): array
{
    $organId = $organ->getKey();
    $questionIds = Question::query()->where('organ_id', $organId)->select('id');

    return t2bMissingIn(collect([$organ])
        ->concat(AnatomicalStructure::query()->where('organ_id', $organId)->get())
        ->concat(OrganStory::query()->where('organ_id', $organId)->get())
        ->concat(OrganCondition::query()->where('organ_id', $organId)->get())
        ->concat(Lesson::query()->where('organ_id', $organId)->get())
        ->concat(Question::query()->where('organ_id', $organId)->get())
        ->concat(QuestionOption::query()->whereIn('question_id', $questionIds)->get())
        ->concat(Mission::query()->where('organ_id', $organId)->get())
        ->concat(Simulation::query()->where('organ_id', $organId)->get()));
}

/**
 * The prose leaves of `$base` with no non-empty string at the same path in
 * `$translated` — LocalizedJson::overlay's rule, reported instead of applied.
 *
 * @return list<string>
 */
function t2bMissingLeaves(mixed $base, mixed $translated, bool $inText, string $path): array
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

        array_push($missing, ...t2bMissingLeaves($value, $child, $childInText, "{$path}.{$key}"));
    }

    return $missing;
}

/**
 * Every string leaf of a bn.php file, with its path.
 *
 * @return array<string, string>
 */
function t2bStrings(mixed $value, string $path = 'bn'): array
{
    if (is_string($value)) {
        return [$path => $value];
    }

    $strings = [];

    foreach (is_array($value) ? $value : [] as $key => $child) {
        $strings += t2bStrings($child, "{$path}.{$key}");
    }

    return $strings;
}

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

it('ships valid story and condition files for the four existing organs', function (string $slug): void {
    $directory = database_path("seeders/data/body/{$slug}");
    $en = require "{$directory}/en.php";
    $bn = require "{$directory}/bn.php";

    BodyContentValidator::validate($slug, $en, $bn, true);

    expect(array_keys($en))->toEqualCanonicalizing(['story', 'conditions'])
        ->and(BodyContentValidator::wordCount($en['story']['how_it_works']))->toBeGreaterThanOrEqual(120)->toBeLessThanOrEqual(200)
        ->and(count($en['story']['daily_numbers']))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5)
        ->and($en['story']['narration'])->toMatch('/^(I am|We are) your /')
        ->and(count($bn['story']['needs']))->toBe(count($en['story']['needs']))
        ->and(count($bn['story']['harms']))->toBe(count($en['story']['harms']))
        ->and(count($bn['story']['communication']))->toBe(count($en['story']['communication']))
        ->and(count($bn['story']['daily_numbers']))->toBe(count($en['story']['daily_numbers']))
        ->and(array_keys($bn['conditions']))->toEqual(array_column($en['conditions'], 'slug'));

    foreach ($en['conditions'] as $condition) {
        expect(PathologyPreset::tryFrom($condition['visual_preset']))->not->toBeNull();

        if ($condition['target_structure'] !== null) {
            expect($condition['target_structure'])->toStartWith("{$slug}__");
        }

        foreach (['causes', 'signs', 'prevention'] as $list) {
            expect(count($bn['conditions'][$condition['slug']][$list]))->toBe(count($condition[$list]), "{$condition['slug']}.{$list}");
        }
    }
})->with(T2B_ORGANS);

it('writes Bangla with Bangla digits', function (string $file): void {
    $bn = require database_path("seeders/data/body/{$file}/bn.php");

    foreach (t2bStrings($bn) as $path => $value) {
        if (str_contains($path, '.rubric.')) {
            continue;
        }

        expect(preg_match('/\p{Bengali}/u', $value))->toBe(1, "{$path} is not Bangla: {$value}")
            // A Latin digit is allowed only inside a code such as T12 or L3.
            ->and(preg_match('/(?<![A-Za-z0-9])[0-9]/', $value))->toBe(0, "{$path} uses a Latin digit: {$value}");
    }
})->with([...T2B_ORGANS, BodyContentSeeder::SHARED_DIRECTORY]);

it('translates every translatable row of the four organs into Bangla', function (): void {
    t2bSeed($this->fixture);

    foreach (T2B_ORGANS as $slug) {
        $organ = Organ::query()->where('slug', $slug)->firstOrFail();

        expect(OrganStory::query()->where('organ_id', $organ->getKey())->exists())->toBeTrue("{$slug} has no story")
            ->and(OrganCondition::query()->where('organ_id', $organ->getKey())->count())->toBeGreaterThanOrEqual(2)
            ->and(Question::query()->where('organ_id', $organ->getKey())->count())->toBeGreaterThan(10)
            ->and(Mission::query()->where('organ_id', $organ->getKey())->count())->toBeGreaterThan(0)
            ->and(t2bMissingTranslations($organ))->toBe([], "{$slug} is missing Bangla");
    }
});

it('translates every body system and achievement into Bangla', function (): void {
    t2bSeed($this->fixture);

    $systems = BodySystem::query()->get();
    $achievements = Achievement::query()->get();

    expect($systems)->not->toBeEmpty()
        ->and($achievements)->not->toBeEmpty()
        ->and(t2bMissingIn($systems->concat($achievements)))->toBe([]);
});

it('targets conditions at structures the Tripo organs really have', function (): void {
    t2bSeed($this->fixture);

    $conditions = OrganCondition::query()
        ->whereIn('organ_id', Organ::query()->whereIn('slug', T2B_ORGANS)->select('id'))
        ->whereNotNull('target_structure')
        ->with('organ')
        ->get();

    expect($conditions)->not->toBeEmpty();

    foreach ($conditions as $condition) {
        $structureSlug = substr((string) $condition->target_structure, strlen($condition->organ->slug.'__'));

        expect(AnatomicalStructure::query()
            ->where('organ_id', $condition->organ_id)
            ->where('slug', $structureSlug)
            ->where('is_published', true)
            ->exists())->toBeTrue("{$condition->target_structure} names no published structure");
    }
});

it('reads the organs back in Bangla through the models', function (): void {
    t2bSeed($this->fixture);

    $liver = Organ::query()->where('slug', 'liver')->firstOrFail();
    $gallstones = OrganCondition::query()->where('organ_id', $liver->getKey())->where('slug', 'gallstones')->firstOrFail();
    $mission = Mission::query()->where('slug', 'make-urine')->firstOrFail();
    $digestive = BodySystem::query()->where('slug', 'digestive')->firstOrFail();
    $colonRole = Question::query()->where('question', 'What is the main job of the colon?')->firstOrFail();

    expect($liver->translated('name', 'bn'))->toBe('যকৃৎ')
        ->and($liver->translated('name', 'en'))->toBe('Liver')
        ->and($gallstones->translated('name', 'bn'))->toBe('পিত্তথলির পাথর')
        ->and($gallstones->target_structure)->toBe('liver__gallbladder')
        ->and($digestive->translated('name', 'bn'))->toBe('পরিপাকতন্ত্র')
        ->and($colonRole->translated('question', 'bn'))->toBe('কোলনের প্রধান কাজ কী?')
        ->and(LocalizedJson::field($mission, 'configuration', 'bn')['steps'][0]['structure_id'])
        ->toBe($mission->configuration['steps'][0]['structure_id'])
        ->and(LocalizedJson::field($mission, 'configuration', 'bn')['steps'][0]['prompt'])
        ->toStartWith('রক্তচাপ');

    // Option labels are translated; which option is correct still comes from English.
    $option = QuestionOption::query()
        ->where('question_id', $colonRole->getKey())
        ->where('value', 'water')
        ->firstOrFail();

    expect($option->translated('label', 'bn'))->toBe('পানি ও লবণ শোষণ করা')
        ->and($option->is_correct)->toBeTrue();
});

it('grades a Bangla answer to every short-answer question', function (): void {
    t2bSeed($this->fixture);

    $grader = new ShortAnswerGrader;
    $questions = Question::query()
        ->whereIn('organ_id', Organ::query()->whereIn('slug', T2B_ORGANS)->select('id'))
        ->where('type', QuestionType::ShortAnswer)
        ->get();

    expect($questions->pluck('question')->all())->toEqualCanonicalizing(array_keys(T2B_BANGLA_ANSWERS));

    foreach ($questions as $question) {
        $answer = T2B_BANGLA_ANSWERS[$question->question];

        expect($question->metadata['rubric_bn'] ?? null)->toBeArray()
            ->and($grader->grade($question, $answer, 'bn'))->toBeTrue("[{$question->question}] rejects [{$answer}]")
            ->and($grader->grade($question, 'আমি জানি না', 'bn'))->toBeFalse();
    }

    // The urethra (মূত্রপথ) is the classic wrong answer for the ureter.
    $ureter = $questions->firstWhere('question', 'Which tube carries urine from each kidney to the bladder?');

    expect($grader->grade($ureter, 'মূত্রপথ', 'bn'))->toBeFalse();
});

it('is idempotent', function (): void {
    t2bSeed($this->fixture);
    $count = ContentTranslation::query()->count();

    $this->fixture->seeder()->run();

    expect(ContentTranslation::query()->count())->toBe($count);
});

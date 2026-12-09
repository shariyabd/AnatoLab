<?php

declare(strict_types=1);

use App\Enums\ReviewStatus;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\RedFlag;
use Database\Seeders\HealthContentSeeder;
use Illuminate\Support\Facades\File;

/*
| Handover 36, phase 4: content enters only through sourced data files.
| Fixture text is placeholder, never a health claim.
*/

beforeEach(function (): void {
    $this->organ = Organ::factory()->create(['slug' => 'fixture-organ']);
    $this->dir = sys_get_temp_dir().'/health-seed-'.uniqid();
    File::makeDirectory($this->dir.'/fixture-organ', 0755, true);
});

afterEach(function (): void {
    File::deleteDirectory($this->dir);
});

function healthFixture(string $dir, array $en, ?array $bn = null): void
{
    file_put_contents("{$dir}/fixture-organ/en.php", '<?php return '.var_export($en, true).';');

    if ($bn !== null) {
        file_put_contents("{$dir}/fixture-organ/bn.php", '<?php return '.var_export($bn, true).';');
    }

    // The seeder `require`s the file; make sure a rewrite is re-read.
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate("{$dir}/fixture-organ/en.php", true);
        opcache_invalidate("{$dir}/fixture-organ/bn.php", true);
    }
}

function fixtureData(array $statementOverrides = [], array $extra = []): array
{
    return [
        'sources' => [[
            'slug' => 'fixture-source',
            'title' => 'Fixture source',
            'publisher' => 'Fixture publisher',
            'url' => 'https://example.org/fixture',
            'source_type' => 'public_health_org',
            'trust_tier' => 1,
            'accessed_at' => '2026-12-01',
        ]],
        'topics' => [[
            'subject' => 'organ:fixture-organ',
            'topic' => 'healthy_habits',
            'statements' => [[
                'key' => 'fixture-one',
                'body' => 'Fixture statement one',
                'age_band' => 'all',
                'source' => 'fixture-source',
                'evidence_reference' => 'section 1',
                'review' => null,
                ...$statementOverrides,
            ]],
        ]],
        'red_flags' => [[
            'slug' => 'fixture-flag',
            'label' => 'Fixture flag',
            'description' => 'Fixture description',
            'action_text' => 'Fixture action',
            'body_system' => null,
            'source' => 'fixture-source',
            'review' => null,
        ]],
        ...$extra,
    ];
}

function seedHealth(string $dir): void
{
    (new HealthContentSeeder($dir))->run();
}

it('seeds sources, topics, statements and red flags as drafts', function (): void {
    healthFixture($this->dir, fixtureData(), ['statements' => ['fixture-one' => 'ফিক্সচার'], 'red_flags' => ['fixture-flag' => ['label' => 'ফ্ল্যাগ']]]);

    seedHealth($this->dir);

    $statement = HealthStatement::query()->where('key', 'fixture-one')->firstOrFail();

    expect(HealthSource::query()->count())->toBe(1)
        ->and(HealthTopic::query()->count())->toBe(1)
        ->and($statement->review_status)->toBe(ReviewStatus::Draft)
        ->and($statement->reviewed_by)->toBeNull()
        ->and($statement->translated('body', 'bn'))->toBe('ফিক্সচার')
        ->and(RedFlag::query()->firstOrFail()->review_status)->toBe(ReviewStatus::Draft);
});

it('is idempotent', function (): void {
    healthFixture($this->dir, fixtureData(), ['statements' => ['fixture-one' => 'ফিক্সচার']]);

    seedHealth($this->dir);
    $counts = fn (): array => [
        HealthSource::query()->count(),
        HealthTopic::query()->count(),
        HealthStatement::query()->count(),
        RedFlag::query()->count(),
        App\Models\ContentTranslation::query()->count(),
    ];
    $first = $counts();

    seedHealth($this->dir);

    expect($counts())->toBe($first)
        ->and(HealthStatement::query()->firstOrFail()->content_version)->toBe(1);
});

it('refuses a statement without a source, with a clear message', function (): void {
    healthFixture($this->dir, fixtureData(['source' => null]));

    expect(fn () => seedHealth($this->dir))
        ->toThrow(RuntimeException::class, 'has no source');

    expect(HealthStatement::query()->count())->toBe(0);
});

it('refuses an unresolvable source', function (): void {
    healthFixture($this->dir, fixtureData(['source' => 'missing-source']));

    expect(fn () => seedHealth($this->dir))->toThrow(RuntimeException::class, 'source [missing-source]');
});

it('refuses unknown keys, topics and age bands', function (array $overrides, string $message): void {
    healthFixture($this->dir, fixtureData($overrides));

    expect(fn () => seedHealth($this->dir))->toThrow(RuntimeException::class, $message);
})->with([
    [['is_approved' => true], 'unknown key'],
    [['age_band' => 'toddlers'], 'unknown age_band'],
]);

it('refuses an unknown topic and an unknown subject', function (): void {
    $data = fixtureData();
    $data['topics'][0]['topic'] = 'gossip';
    healthFixture($this->dir, $data);

    expect(fn () => seedHealth($this->dir))->toThrow(RuntimeException::class, 'unknown topic');

    $data = fixtureData();
    $data['topics'][0]['subject'] = 'organ:nope';
    healthFixture($this->dir, $data);

    expect(fn () => seedHealth($this->dir))->toThrow(RuntimeException::class, 'does not exist');
});

it('approves only rows carrying a human review block', function (): void {
    healthFixture($this->dir, fixtureData(['review' => ['by' => 'Named Reviewer', 'at' => '2026-12-01', 'notes' => 'Checked section 1']]));

    seedHealth($this->dir);

    $statement = HealthStatement::query()->with('reviewer')->firstOrFail();

    expect($statement->review_status)->toBe(ReviewStatus::Approved)
        ->and($statement->reviewer?->email)->toBe(HealthContentSeeder::REVIEWER_EMAIL)
        ->and($statement->reviewer?->isAdmin())->toBeFalse()
        ->and($statement->review_notes)->toContain('Named Reviewer')
        ->and(RedFlag::query()->firstOrFail()->review_status)->toBe(ReviewStatus::Draft);
});

it('keeps an admin approval when the file is unchanged and drops it when the text changes', function (): void {
    healthFixture($this->dir, fixtureData());
    seedHealth($this->dir);

    HealthStatement::query()->firstOrFail()->forceFill(['review_status' => ReviewStatus::Approved])->save();

    seedHealth($this->dir);
    expect(HealthStatement::query()->firstOrFail()->review_status)->toBe(ReviewStatus::Approved);

    healthFixture($this->dir, fixtureData(['body' => 'Fixture statement one, edited']));
    seedHealth($this->dir);

    $statement = HealthStatement::query()->firstOrFail();

    expect($statement->review_status)->toBe(ReviewStatus::Draft)
        ->and($statement->content_version)->toBe(2);
});

it('refuses Bangla for a key the English file does not define', function (): void {
    healthFixture($this->dir, fixtureData(), ['statements' => ['nope' => 'x']]);

    expect(fn () => seedHealth($this->dir))->toThrow(RuntimeException::class, 'translates statement [nope]');
});

it('seeds the shipped heart and lungs scaffold with nothing approved', function (): void {
    Organ::factory()->create(['slug' => 'heart']);
    Organ::factory()->create(['slug' => 'lungs']);

    (new HealthContentSeeder)->run();
    (new HealthContentSeeder)->run();

    expect(HealthSource::query()->pluck('slug')->sort()->values()->all())
        ->toBe(['who-asthma-factsheet', 'who-copd-factsheet', 'who-cvd-factsheet'])
        ->and(HealthTopic::query()->count())->toBe(8)
        ->and(HealthStatement::query()->where('review_status', ReviewStatus::Approved->value)->count())->toBe(0)
        ->and(RedFlag::query()->where('review_status', ReviewStatus::Approved->value)->count())->toBe(0);

    foreach (HealthSource::all() as $source) {
        expect($source->publisher)->not->toBe('')
            ->and($source->url)->toStartWith('https://')
            ->and($source->trust_tier)->toBeIn([1, 2, 3]);
    }
});

it('ships no review blocks in the shipped data files', function (): void {
    $paths = glob(database_path('seeders/data/health/*/en.php')) ?: [];

    expect($paths)->toHaveCount(2);

    foreach ($paths as $path) {
        $data = require $path;

        foreach ($data['topics'] ?? [] as $topic) {
            foreach ($topic['statements'] ?? [] as $statement) {
                expect($statement['review'] ?? null)->toBeNull("{$path} carries a review block");
            }
        }

        foreach ($data['red_flags'] ?? [] as $flag) {
            expect($flag['review'] ?? null)->toBeNull("{$path} carries a review block");
        }
    }
});

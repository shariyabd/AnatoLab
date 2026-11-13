<?php

declare(strict_types=1);

use App\Enums\KnowledgeDocumentStatus;
use App\Enums\KnowledgeSourceType;
use App\Models\AnatomicalStructure;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Organ;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\KnowledgeCorpusSeeder;
use Illuminate\Support\Facades\Storage;

/*
| The organ reference corpus (docs/handovers/18-showcase-program.md, W1-BANK-B;
| handover 19 lane C8).
|
| One document per organ and language, through the real ingest chain, indexed
| by the time the seeder returns — whatever the queue connection — and never
| doubled by a reseed. AnatomySeeder alone gives the nine original organs; an
| organ with no row yet is skipped rather than failing the seed.
*/

/** The nine organs AnatomySeeder creates. */
const ORIGINAL_ORGANS = ['heart', 'lungs', 'brain', 'liver', 'kidneys', 'pancreas', 'intestine', 'eyeball', 'skin'];

beforeEach(function (): void {
    Storage::fake('local');

    $this->seed(AnatomySeeder::class);
});

it('indexes one chunked, embedded reference document per organ and locale', function (): void {
    $this->seed(KnowledgeCorpusSeeder::class);

    $documents = KnowledgeDocument::query()->withCount('chunks')->get();

    expect($documents)->toHaveCount(count(ORIGINAL_ORGANS) * count(KnowledgeCorpusSeeder::LOCALES));

    foreach (ORIGINAL_ORGANS as $slug) {
        $organ = Organ::query()->where('slug', $slug)->sole();

        foreach (KnowledgeCorpusSeeder::LOCALES as $locale) {
            /** @var KnowledgeDocument $document */
            $document = $documents->firstWhere('title', KnowledgeCorpusSeeder::titleFor($organ, $locale));

            expect($document)->not->toBeNull("{$slug} has no {$locale} reference document.")
                ->and($document->status)->toBe(KnowledgeDocumentStatus::Indexed, "{$slug} ({$locale}) never finished ingest.")
                ->and($document->source_type)->toBe(KnowledgeSourceType::Reference)
                ->and($document->locale)->toBe($locale)
                ->and($document->chunks_count)->toBeGreaterThan(1);
        }
    }

    expect(KnowledgeChunk::query()->whereNull('embedding')->count())->toBe(0)
        ->and(KnowledgeChunk::query()->whereNull('embedding_reference')->count())->toBe(0);
});

it('titles the Bangla guide in Bangla, from the guide itself', function (): void {
    $this->seed(KnowledgeCorpusSeeder::class);

    $heart = Organ::query()->where('slug', 'heart')->sole();
    $document = KnowledgeDocument::query()->where('title', KnowledgeCorpusSeeder::titleFor($heart, 'bn'))->sole();

    expect($document->title)->toBe('হৃৎপিণ্ড: অঙ্গ-সহায়িকা')
        ->and($document->source)->toBe('AnatoLab সহায়িকা — হৃৎপিণ্ড')
        ->and($document->chunks()->first()?->content)->toMatch('/\p{Bengali}/u');
});

it('indexes the body organs too once their rows exist', function (): void {
    $this->seed(Database\Seeders\BodyTaxonomySeeder::class);
    $this->seed(KnowledgeCorpusSeeder::class);

    expect(KnowledgeDocument::query()->count())->toBe(count(KnowledgeCorpusSeeder::ORGANS) * count(KnowledgeCorpusSeeder::LOCALES))
        ->and(KnowledgeDocument::query()->where('locale', 'bn')->count())->toBe(count(KnowledgeCorpusSeeder::ORGANS))
        ->and(KnowledgeDocument::query()->where('status', '!=', KnowledgeDocumentStatus::Indexed->value)->count())->toBe(0);
});

it('tags every chunk with its organ for retrieval', function (): void {
    $this->seed(KnowledgeCorpusSeeder::class);

    foreach (ORIGINAL_ORGANS as $slug) {
        $organ = Organ::query()->where('slug', $slug)->sole();

        $chunks = KnowledgeChunk::query()->where('organ_id', $organ->getKey())->get();

        expect($chunks)->not->toBeEmpty()
            ->and($chunks->pluck('education_level')->unique()->all())->toBe(['high_school'])
            ->and($chunks->pluck('structure_id')->unique()->all())->toBe([null]);
    }
});

it('indexes even when the queue is asynchronous', function (): void {
    config()->set('queue.default', 'database');

    $this->seed(KnowledgeCorpusSeeder::class);

    expect(KnowledgeDocument::query()->where('status', '!=', KnowledgeDocumentStatus::Indexed->value)->count())->toBe(0)
        ->and(config('queue.default'))->toBe('database');
});

it('covers every section and names every structure exactly, in both languages', function (): void {
    $missing = [];

    foreach (KnowledgeCorpusSeeder::ORGANS as $slug) {
        [$english, $bangla] = corpusStructureNames($slug);

        foreach (['en' => $english, 'bn' => $bangla] as $locale => $names) {
            $text = KnowledgeCorpusSeeder::text($slug, $locale);
            $words = count(preg_split('/\s+/u', trim($text)) ?: []);

            // The nine original English guides predate the 600–900 brief and
            // run a little longer; every guide written since keeps to it.
            $maximum = $locale === 'en' && in_array($slug, ORIGINAL_ORGANS, true) ? 1100 : 900;

            expect($words)->toBeGreaterThanOrEqual(600, "{$slug} ({$locale}) is too short.")
                ->toBeLessThanOrEqual($maximum, "{$slug} ({$locale}) is too long.");

            foreach (['Overview', 'Structures', 'Function', 'Physiology', 'Common conditions', 'Key numbers', 'Study tips'] as $section) {
                // A Bangla heading closes on its English term: "## কাজ (Function)".
                $marker = $locale === 'en' ? "## {$section}" : "({$section})";

                if (! str_contains($text, $marker)) {
                    $missing[] = "{$slug} ({$locale}): section {$section}";
                }
            }

            foreach ($names as $name) {
                if (! str_contains($text, "### {$name}")) {
                    $missing[] = "{$slug} ({$locale}): structure {$name}";
                }
            }
        }

        if (preg_match('/[0-9]/', banglaProse(KnowledgeCorpusSeeder::text($slug, 'bn'))) === 1) {
            $missing[] = "{$slug} (bn): Latin digits in Bangla prose";
        }
    }

    expect($missing)->toBe([]);
});

it('is idempotent', function (): void {
    $this->seed(KnowledgeCorpusSeeder::class);

    $documents = KnowledgeDocument::query()->pluck('id')->sort()->values()->all();
    $chunks = KnowledgeChunk::query()->count();

    $this->seed(KnowledgeCorpusSeeder::class);

    expect(KnowledgeDocument::query()->pluck('id')->sort()->values()->all())->toBe($documents)
        ->and(KnowledgeChunk::query()->count())->toBe($chunks);
});

it('replaces a document that never finished ingest instead of duplicating it', function (): void {
    $this->seed(KnowledgeCorpusSeeder::class);

    $heart = Organ::query()->where('slug', 'heart')->sole();
    $stale = KnowledgeDocument::query()->where('title', KnowledgeCorpusSeeder::titleFor($heart))->sole();
    $stale->status = KnowledgeDocumentStatus::Pending;
    $stale->save();
    $stale->chunks()->delete();

    $this->seed(KnowledgeCorpusSeeder::class);

    $current = KnowledgeDocument::query()->where('title', KnowledgeCorpusSeeder::titleFor($heart))->sole();

    expect($current->getKey())->not->toBe($stale->getKey())
        ->and($current->status)->toBe(KnowledgeDocumentStatus::Indexed)
        ->and($current->chunks()->count())->toBeGreaterThan(0)
        ->and(KnowledgeDocument::query()->count())->toBe(count(ORIGINAL_ORGANS) * count(KnowledgeCorpusSeeder::LOCALES));
});

it('sits alongside the demo corpus in DatabaseSeeder order without overlap', function (): void {
    foreach ([
        Database\Seeders\PlatformSeeder::class,
        Database\Seeders\LessonSeeder::class,
        Database\Seeders\OrganLessonSeeder::class,
        Database\Seeders\AssessmentSeeder::class,
        Database\Seeders\MissionSeeder::class,
        Database\Seeders\AchievementSeeder::class,
        KnowledgeCorpusSeeder::class,
        Database\Seeders\SimulationSeeder::class,
        Database\Seeders\DemoSeeder::class,
    ] as $seeder) {
        $this->seed($seeder);
    }

    $titles = KnowledgeDocument::query()->pluck('title');

    expect($titles->unique()->count())->toBe($titles->count())
        ->and($titles->count())->toBeGreaterThan(count(ORIGINAL_ORGANS) * count(KnowledgeCorpusSeeder::LOCALES))
        ->and(KnowledgeDocument::query()->where('status', '!=', KnowledgeDocumentStatus::Indexed->value)->count())->toBe(0);
});

/**
 * Every structure name of an organ, in English and in Bangla: the original
 * nine from the rows AnatomySeeder wrote, the body organs from their content
 * files — the same sources the tutor's names come from.
 *
 * @return array{0: list<string>, 1: list<string>}
 */
function corpusStructureNames(string $slug): array
{
    $directory = database_path("seeders/data/body/{$slug}");
    $bangla = is_file("{$directory}/bn.php") ? (require "{$directory}/bn.php")['structures'] ?? [] : [];

    if (in_array($slug, ORIGINAL_ORGANS, true)) {
        $organ = Organ::query()->where('slug', $slug)->sole();
        $rows = AnatomicalStructure::query()->where('organ_id', $organ->getKey())->get(['slug', 'name']);

        return [
            $rows->pluck('name')->all(),
            $rows->map(static fn (AnatomicalStructure $row): string => (string) ($bangla[$row->slug]['name'] ?? $row->name))->all(),
        ];
    }

    $english = (require "{$directory}/en.php")['structures'];

    return [
        array_map(static fn (array $row): string => $row['name'], $english),
        array_map(static fn (array $row): string => (string) ($bangla[$row['slug']]['name'] ?? $row['name']), $english),
    ];
}

/**
 * Bangla prose with everything allowed to keep Latin digits removed: English
 * glosses in parentheses, codes such as C1, T12, L5 and S2–S4, and units.
 */
function banglaProse(string $text): string
{
    return (string) preg_replace(
        ['/\([^()]*\)/u', '/\b[A-Z]{1,3}[0-9]+(?:[–-][A-Z]?[0-9]+)?\b/u', '/\b(?:CO₂|O₂|H₂O)\b/u'],
        '',
        $text,
    );
}

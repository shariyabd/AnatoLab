<?php

declare(strict_types=1);

use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\ContentTranslation;
use App\Models\Organ;
use App\Models\StructureRelation;
use Database\Seeders\AnatomyPathwaySeeder;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\AssessmentSeeder;
use Database\Seeders\BodyContentSeeder;
use Database\Seeders\BodyTaxonomySeeder;
use Database\Seeders\LessonCheckpointSeeder;
use Database\Seeders\LessonSeeder;
use Database\Seeders\MeshIdentitySeeder;
use Database\Seeders\MissionSeeder;
use Database\Seeders\OrganEditorialSeeder;
use Database\Seeders\OrganLessonSeeder;
use Database\Seeders\OrganMissionSeeder;
use Database\Seeders\PlatformSeeder;
use Database\Seeders\QuestionBankSeeder;
use Database\Seeders\SimulationSeeder;
use Database\Seeders\StructureRelationExtensionSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/*
| Handover 20 phase 2: pilot pathways and extended relations, seeded on top of
| the real content seeders (DatabaseSeeder order, up to BodyContentSeeder).
*/

const GRAPH_NEW_RELATION_TYPES = ['connects_to', 'supplies', 'drains', 'innervates', 'regulates'];

function seedGraphContent(): void
{
    test()->seed([
        PlatformSeeder::class,
        AnatomySeeder::class,
        BodyTaxonomySeeder::class,
        MeshIdentitySeeder::class,
        OrganEditorialSeeder::class,
        LessonSeeder::class,
        OrganLessonSeeder::class,
        LessonCheckpointSeeder::class,
        AssessmentSeeder::class,
        QuestionBankSeeder::class,
        MissionSeeder::class,
        OrganMissionSeeder::class,
        SimulationSeeder::class,
        BodyContentSeeder::class,
        AnatomyPathwaySeeder::class,
        StructureRelationExtensionSeeder::class,
    ]);
}

/**
 * @return array<string, int>
 */
function graphRowCounts(): array
{
    return [
        'pathways' => AnatomyPathway::query()->count(),
        'steps' => AnatomyPathwayStep::query()->count(),
        'relations' => StructureRelation::query()->count(),
        'translations' => ContentTranslation::query()->count(),
    ];
}

it('seeds the pilot pathways and relations completely, consistently and idempotently', function (): void {
    seedGraphContent();

    $existingRelations = StructureRelation::query()
        ->whereNotIn('relation_type', GRAPH_NEW_RELATION_TYPES)
        ->orderBy('id')
        ->get(['structure_id', 'related_structure_id', 'relation_type'])
        ->toArray();
    $before = graphRowCounts();

    // Re-running both seeders changes nothing.
    test()->seed([AnatomyPathwaySeeder::class, StructureRelationExtensionSeeder::class]);

    expect(graphRowCounts())->toBe($before);

    // At least six published pathways, each with every authored step.
    $pathways = AnatomyPathway::query()->published()->with('steps.structure')->get();

    expect($pathways->pluck('slug')->sort()->values()->all())->toBe([
        'airway', 'digestive-route', 'oxygen-pathway', 'pulmonary-circulation', 'systemic-circulation', 'urinary-route',
    ]);

    foreach ($pathways as $pathway) {
        $authored = require database_path("seeders/data/pathways/{$pathway->slug}.php");

        expect($pathway->steps)->toHaveCount(count($authored['steps']), "{$pathway->slug} lost a step")
            ->and($pathway->steps->pluck('position')->all())->toBe(range(1, count($authored['steps'])))
            ->and($pathway->translated('name', 'bn'))->toMatch('/\p{Bengali}/u')
            ->and($pathway->translated('description', 'bn'))->toMatch('/\p{Bengali}/u');

        foreach ($pathway->steps as $step) {
            // Integrity: a structure step belongs to its organ.
            if ($step->structure_id !== null) {
                expect($step->structure?->organ_id)->toBe($step->organ_id, "{$pathway->slug} step {$step->position}");
            }

            // Every step has a Bangla caption, and a Bangla edge label when it has one.
            expect($step->translated('caption', 'bn'))->toMatch('/\p{Bengali}/u', "{$pathway->slug} step {$step->position}");

            if ($step->edge_label !== null) {
                expect($step->translated('edge_label', 'bn'))->toMatch('/\p{Bengali}/u');
            }
        }
    }

    // At least forty new relation rows, none of the original rows changed.
    expect(StructureRelation::query()->whereIn('relation_type', GRAPH_NEW_RELATION_TYPES)->count())->toBeGreaterThanOrEqual(40)
        ->and(StructureRelation::query()
            ->whereNotIn('relation_type', GRAPH_NEW_RELATION_TYPES)
            ->orderBy('id')
            ->get(['structure_id', 'related_structure_id', 'relation_type'])
            ->toArray())->toBe($existingRelations);

    // Every authored relation row resolved: nothing was silently skipped.
    $authoredRelations = collect(File::glob(database_path('seeders/data/relations/*.php')))
        ->sum(static fn (string $file): int => count(require $file));

    expect(StructureRelation::query()->whereIn('relation_type', GRAPH_NEW_RELATION_TYPES)->count())->toBe($authoredRelations);
});

it('skips and logs a step or relation whose structure does not exist', function (): void {
    $directory = sys_get_temp_dir().'/anatolab-graph-'.Str::random(10);
    File::ensureDirectoryExists($directory.'/pathways');
    File::ensureDirectoryExists($directory.'/relations');

    $organ = Organ::factory()->published()->create(['slug' => 'test-organ']);
    $a = AnatomicalStructure::factory()->published()->create(['organ_id' => $organ->id, 'slug' => 'a']);
    $b = AnatomicalStructure::factory()->published()->create(['organ_id' => $organ->id, 'slug' => 'b']);

    File::put($directory.'/pathways/test.php', '<?php return '.var_export([
        'slug' => 'test-route',
        'kind' => 'blood_flow',
        'organ' => 'test-organ',
        'body_system' => null,
        'name' => ['en' => 'Test', 'bn' => 'পরীক্ষা'],
        'description' => ['en' => 'D', 'bn' => 'বর্ণনা'],
        'steps' => [
            ['at' => 'test-organ/a', 'caption' => ['en' => 'A', 'bn' => 'ক']],
            ['at' => 'test-organ/missing', 'caption' => ['en' => 'M', 'bn' => 'ম']],
            ['at' => 'test-organ', 'caption' => ['en' => 'Whole', 'bn' => 'পুরো']],
            ['at' => 'test-organ/b', 'caption' => ['en' => 'B', 'bn' => 'খ'], 'edge_label' => ['en' => 'via', 'bn' => 'দিয়ে']],
        ],
    ], true).';');
    File::put($directory.'/relations/test.php', '<?php return '.var_export([
        ['test-organ/a', 'supplies', 'test-organ/b'],
        ['test-organ/a', 'drains', 'nowhere/b'],
    ], true).';');

    Log::spy();

    (new AnatomyPathwaySeeder($directory.'/pathways'))->run();
    (new StructureRelationExtensionSeeder($directory.'/relations'))->run();

    File::deleteDirectory($directory);

    $pathway = AnatomyPathway::query()->where('slug', 'test-route')->with('steps')->sole();

    expect($pathway->is_published)->toBeTrue()
        ->and($pathway->organ_id)->toBe($organ->id)
        ->and($pathway->steps->map(fn (AnatomyPathwayStep $step): array => [$step->position, $step->structure_id, $step->caption])->all())
        ->toBe([[1, $a->id, 'A'], [2, null, 'Whole'], [3, $b->id, 'B']])
        ->and(StructureRelation::query()->where('relation_type', StructureRelationType::Supplies)->count())->toBe(1)
        ->and(StructureRelation::query()->where('relation_type', StructureRelationType::Drains)->count())->toBe(0);

    Log::shouldHaveReceived('warning')->twice();
});

it('refuses to seed one of the original relation types', function (): void {
    $directory = sys_get_temp_dir().'/anatolab-graph-'.Str::random(10);
    File::ensureDirectoryExists($directory);
    File::put($directory.'/bad.php', '<?php return [["x/a", "adjacent", "x/b"]];');

    try {
        (new StructureRelationExtensionSeeder($directory))->run();
    } finally {
        File::deleteDirectory($directory);
    }
})->throws(RuntimeException::class, 'belongs to AnatomySeeder');

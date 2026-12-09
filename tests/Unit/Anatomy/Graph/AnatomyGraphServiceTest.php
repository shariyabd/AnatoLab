<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Enums\PathwayKind;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\Organ;
use App\Models\StructureRelation;
use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\Graph\GraphEdge;
use App\Services\Anatomy\Graph\GraphNode;
use App\Services\Anatomy\Graph\PathwayStepData;
use App\Services\Anatomy\Graph\PathwaySummary;
use App\Services\Anatomy\Graph\RelationGraph;
use Database\Seeders\AnatomySeeder;
use Illuminate\Support\Facades\DB;

/*
| Handover 20 phase 3: AnatomyGraphService over the real heart and lungs.
*/

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);
    $this->graph = app(AnatomyGraphService::class);
});

function graphStructure(string $organ, string $slug): AnatomicalStructure
{
    return AnatomicalStructure::query()
        ->whereHas('organ', fn ($query) => $query->where('slug', $organ))
        ->where('slug', $slug)
        ->sole();
}

/**
 * @return array<string, string> "from>to" => type, keyed by structure slug
 */
function graphEdgesBySlug(RelationGraph $graph): array
{
    $slugs = AnatomicalStructure::query()->pluck('slug', 'id');
    $name = static fn (string $id): string => str_starts_with($id, 'organ:') ? $id : (string) $slugs[(int) $id];
    $edges = [];

    foreach ($graph->edges as $edge) {
        $edges[$name($edge->from).'>'.$name($edge->to)] = $edge->type;
    }

    ksort($edges);

    return $edges;
}

/**
 * @return list<string>
 */
function graphNodeSlugs(RelationGraph $graph): array
{
    $slugs = AnatomicalStructure::query()->pluck('slug', 'id');
    $names = array_map(
        static fn (GraphNode $node): string => $node->kind === GraphNode::KIND_ORGAN ? $node->id : (string) $slugs[(int) $node->id],
        $graph->nodes,
    );
    sort($names);

    return $names;
}

/**
 * @param  list<array{0: AnatomicalStructure|Organ, 1?: string}>  $steps
 */
function graphPathway(string $slug, array $steps, bool $published = true): AnatomyPathway
{
    $pathway = AnatomyPathway::factory()->create([
        'slug' => $slug,
        'name' => ucfirst($slug),
        'kind' => PathwayKind::BloodFlow,
        'is_published' => $published,
    ]);

    foreach ($steps as $index => $step) {
        $at = $step[0];

        AnatomyPathwayStep::factory()->create([
            'pathway_id' => $pathway->id,
            'position' => $index + 1,
            'structure_id' => $at instanceof AnatomicalStructure ? $at->id : null,
            'organ_id' => $at instanceof AnatomicalStructure ? $at->organ_id : $at->id,
            'caption' => "Caption {$index}",
            'edge_label' => $step[1] ?? null,
        ]);
    }

    return $pathway;
}

it('returns the left ventricle\'s neighbours with their relation types', function (): void {
    $graph = $this->graph->neighbourhood(graphStructure('heart', 'left-ventricle'), 1, 'en');

    $leftVentricle = graphStructure('heart', 'left-ventricle');

    expect($graph->root->id)->toBe((string) $leftVentricle->id)
        ->and($graph->root->organSlug)->toBe('heart')
        ->and($graph->root->name)->toBe('Left Ventricle')
        ->and(graphNodeSlugs($graph))->toBe(['aorta', 'apex', 'left-atrium', 'left-ventricle', 'mitral-valve', 'right-ventricle'])
        ->and(graphEdgesBySlug($graph))->toBe([
            'apex>left-ventricle' => 'part_of',
            'left-atrium>left-ventricle' => 'flows_into',
            'left-ventricle>aorta' => 'flows_into',
            'left-ventricle>right-ventricle' => 'counterpart',
            'mitral-valve>left-ventricle' => 'adjacent',
        ]);

    $flow = collect($graph->edges)->first(fn (GraphEdge $edge): bool => $edge->type === 'flows_into');
    expect($flow?->label)->toBe('Flows into');
});

it('walks two hops out at depth 2, and clamps the depth to 1..2', function (): void {
    $leftVentricle = graphStructure('heart', 'left-ventricle');

    $two = $this->graph->neighbourhood($leftVentricle, 2, 'en');
    $clamped = $this->graph->neighbourhood($leftVentricle, 9, 'en');
    $one = $this->graph->neighbourhood($leftVentricle, 0, 'en');

    // Two hops: LV → RV → (RA, pulmonary trunk); LV → LA → RA.
    expect(graphNodeSlugs($two))->toContain('right-atrium', 'pulmonary-trunk')
        ->and(graphEdgesBySlug($two))->toHaveKey('right-ventricle>pulmonary-trunk', 'flows_into')
        ->and($clamped)->toEqual($two)
        ->and(graphNodeSlugs($one))->not->toContain('pulmonary-trunk');
});

it('never shows an unpublished structure or a structure of an unpublished organ', function (): void {
    graphStructure('heart', 'aorta')->update(['is_published' => false]);

    $draftOrgan = Organ::factory()->create(['status' => OrganStatus::Draft]);
    $hidden = AnatomicalStructure::factory()->published()->create(['organ_id' => $draftOrgan->id, 'slug' => 'hidden']);
    StructureRelation::factory()->create([
        'structure_id' => $hidden->id,
        'related_structure_id' => graphStructure('heart', 'left-ventricle')->id,
        'relation_type' => 'supplies',
    ]);

    $graph = $this->graph->neighbourhood(graphStructure('heart', 'left-ventricle'), 2, 'en');
    $ids = array_map(fn (GraphNode $node): string => $node->id, $graph->nodes);

    expect(graphNodeSlugs($graph))->not->toContain('aorta', 'hidden')
        ->and(collect($graph->edges)->every(fn (GraphEdge $edge): bool => in_array($edge->from, $ids, true) && in_array($edge->to, $ids, true)))->toBeTrue();

    $tree = $this->graph->organTree(Organ::query()->where('slug', 'heart')->sole(), 'en');
    expect(graphNodeSlugs($tree))->not->toContain('aorta');
});

it('caps a neighbourhood at sixty nodes', function (): void {
    $root = graphStructure('heart', 'apex');

    AnatomicalStructure::factory()->published()->count(70)->create(['organ_id' => $root->organ_id])
        ->each(fn (AnatomicalStructure $structure) => StructureRelation::factory()->create([
            'structure_id' => $root->id,
            'related_structure_id' => $structure->id,
            'relation_type' => 'adjacent',
        ]));

    $graph = $this->graph->neighbourhood($root, 2, 'en');

    expect($graph->nodes)->toHaveCount(AnatomyGraphService::MAX_NODES)
        ->and($graph->nodes[0]->id)->toBe((string) $root->id);
});

it('builds an organ tree in at most five queries', function (): void {
    $heart = Organ::query()->where('slug', 'heart')->sole();
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');
    graphStructure('heart', 'left-ventricle')->setTranslation('bn', 'name', 'বাম নিলয়');

    DB::flushQueryLog();
    DB::enableQueryLog();
    $tree = $this->graph->organTree($heart, 'bn');
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(5)
        ->and($tree->root)->toEqual(new GraphNode('organ:heart', 'হৃৎপিণ্ড', 'heart', 'organ'))
        ->and($tree->nodes)->toHaveCount(10)
        ->and(collect($tree->nodes)->firstWhere('id', (string) graphStructure('heart', 'left-ventricle')->id)?->name)->toBe('বাম নিলয়')
        ->and(graphEdgesBySlug($tree))->toHaveKey('left-ventricle>organ:heart', 'part_of')
        ->and(graphEdgesBySlug($tree))->toHaveKey('left-ventricle>aorta', 'flows_into')
        // Only part_of / flows_into among the structures.
        ->and(array_unique(array_values(graphEdgesBySlug($tree))))->toEqualCanonicalizing(['part_of', 'flows_into'])
        ->and(collect($tree->edges)->firstWhere('type', 'part_of')?->label)->toBe('যার অংশ');
});

it('returns a published pathway\'s steps in position order, in the locale asked', function (): void {
    $lungs = Organ::query()->where('slug', 'lungs')->sole();
    $lungs->setTranslation('bn', 'name', 'ফুসফুস');
    $rightVentricle = graphStructure('heart', 'right-ventricle');

    $pathway = graphPathway('pulmonary', [[$rightVentricle, 'via the valve'], [$lungs], [graphStructure('heart', 'left-atrium')]]);
    $pathway->steps()->where('position', 2)->sole()->setTranslation('bn', 'caption', 'ফুসফুসে');

    $en = $this->graph->pathway('pulmonary', 'en');
    $bn = $this->graph->pathway('pulmonary', 'bn');

    expect($en?->kind)->toBe(PathwayKind::BloodFlow)
        ->and($en?->steps)->toEqual([
            new PathwayStepData(1, (string) $rightVentricle->id, 'heart', 'Right Ventricle', 'Caption 0', 'via the valve'),
            new PathwayStepData(2, null, 'lungs', 'Lungs', 'Caption 1', null),
            new PathwayStepData(3, (string) graphStructure('heart', 'left-atrium')->id, 'heart', 'Left Atrium', 'Caption 2', null),
        ])
        ->and($bn?->steps[1]->name)->toBe('ফুসফুস')
        ->and($bn?->steps[1]->caption)->toBe('ফুসফুসে')
        ->and($bn?->steps[0]->caption)->toBe('Caption 0');
});

it('hides unpublished pathways and steps at unpublished structures', function (): void {
    graphPathway('draft', [[graphStructure('heart', 'aorta')], [graphStructure('heart', 'apex')]], published: false);
    graphPathway('gappy', [[graphStructure('heart', 'aorta')], [graphStructure('heart', 'apex')], [graphStructure('heart', 'left-atrium')]]);
    graphStructure('heart', 'apex')->update(['is_published' => false]);

    expect($this->graph->pathway('draft', 'en'))->toBeNull()
        ->and($this->graph->pathway('missing', 'en'))->toBeNull()
        ->and(array_map(fn (PathwayStepData $step): int => $step->position, $this->graph->pathway('gappy', 'en')->steps ?? []))->toBe([1, 3]);
});

it('lists pathways for an organ and through a structure', function (): void {
    $heart = Organ::query()->where('slug', 'heart')->sole();
    $lungs = Organ::query()->where('slug', 'lungs')->sole();
    $aorta = graphStructure('heart', 'aorta');

    graphPathway('one', [[$aorta], [$lungs]]);
    graphPathway('two', [[graphStructure('lungs', 'trachea')], [graphStructure('lungs', 'carina')]]);
    graphPathway('three', [[$aorta], [$heart]], published: false);

    $forLungs = $this->graph->pathwaysFor($lungs, 'en');
    $forHeart = $this->graph->pathwaysFor($heart, 'en');
    $throughAorta = $this->graph->pathwaysThrough($aorta, 'en');

    expect($forLungs->pluck('slug')->all())->toBe(['one', 'two'])
        ->and($forHeart->pluck('slug')->all())->toBe(['one'])
        ->and($throughAorta->all())->toEqual([new PathwaySummary('one', 'One', PathwayKind::BloodFlow, 2, ['heart', 'lungs'])])
        ->and($this->graph->publishedPathways('en')->pluck('slug')->all())->toBe(['one', 'two']);
});

it('serves from cache until a pathway is written, then flushes', function (): void {
    $pathway = graphPathway('cached', [[graphStructure('heart', 'aorta')], [graphStructure('heart', 'apex')]]);

    expect($this->graph->pathway('cached', 'en')?->name)->toBe('Cached');

    DB::enableQueryLog();
    $this->graph->pathway('cached', 'en');
    expect(DB::getQueryLog())->toBe([]);
    DB::disableQueryLog();

    $pathway->update(['name' => 'Renamed']);
    expect($this->graph->pathway('cached', 'en')?->name)->toBe('Renamed');

    $pathway->steps()->where('position', 2)->sole()->delete();
    expect($this->graph->pathway('cached', 'en')?->steps)->toHaveCount(1);
});

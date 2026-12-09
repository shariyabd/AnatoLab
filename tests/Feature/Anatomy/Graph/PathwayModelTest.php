<?php

declare(strict_types=1);

use App\Enums\PathwayKind;
use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\Organ;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;

/*
| Handover 20 phase 1: the pathway schema, models and the appended relation
| types.
*/

it('creates both pathway tables with the contract columns', function (): void {
    expect(Schema::hasColumns('anatomy_pathways', [
        'id', 'slug', 'name', 'kind', 'organ_id', 'body_system_id', 'description', 'aliases', 'is_published',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('anatomy_pathway_steps', [
            'id', 'pathway_id', 'position', 'structure_id', 'organ_id', 'caption', 'edge_label',
        ]))->toBeTrue();
});

it('returns steps in position order, never id order', function (): void {
    $pathway = AnatomyPathway::factory()->create();
    $organ = Organ::factory()->create();

    foreach ([3, 1, 2] as $position) {
        AnatomyPathwayStep::factory()->create([
            'pathway_id' => $pathway->id,
            'organ_id' => $organ->id,
            'position' => $position,
            'caption' => "Step {$position}",
        ]);
    }

    expect($pathway->steps()->pluck('position')->all())->toBe([1, 2, 3])
        ->and($pathway->fresh()?->steps->pluck('caption')->all())->toBe(['Step 1', 'Step 2', 'Step 3']);
});

it('rejects two steps at the same position in one pathway', function (): void {
    $step = AnatomyPathwayStep::factory()->create(['position' => 1]);

    AnatomyPathwayStep::factory()->create([
        'pathway_id' => $step->pathway_id,
        'organ_id' => $step->organ_id,
        'position' => 1,
    ]);
})->throws(QueryException::class);

it('allows the same position in different pathways', function (): void {
    AnatomyPathwayStep::factory()->create(['position' => 1]);
    AnatomyPathwayStep::factory()->create(['position' => 1]);

    expect(AnatomyPathwayStep::query()->count())->toBe(2);
});

it('translates pathway and step text, falling back to English', function (): void {
    $pathway = AnatomyPathway::factory()->create([
        'name' => 'Airway',
        'description' => 'Air from nose to lungs.',
        'kind' => PathwayKind::Airway,
    ]);
    $pathway->setTranslations('bn', ['name' => 'শ্বাসপথ']);

    $step = AnatomyPathwayStep::factory()->create([
        'pathway_id' => $pathway->id,
        'caption' => 'Air enters the nose.',
        'edge_label' => 'down the throat',
    ]);
    $step->setTranslations('bn', ['caption' => 'বাতাস নাকে ঢোকে।']);

    $fresh = AnatomyPathway::query()->withTranslations('bn')->findOrFail($pathway->id);
    $freshStep = AnatomyPathwayStep::query()->withTranslations('bn')->findOrFail($step->id);

    expect($fresh->translated('name', 'bn'))->toBe('শ্বাসপথ')
        ->and($fresh->translated('description', 'bn'))->toBe('Air from nose to lungs.')
        ->and($fresh->translated('name', 'en'))->toBe('Airway')
        ->and($fresh->kind)->toBe(PathwayKind::Airway)
        ->and($freshStep->translated('caption', 'bn'))->toBe('বাতাস নাকে ঢোকে।')
        ->and($freshStep->translated('edge_label', 'bn'))->toBe('down the throat');
});

it('links a step to its structure and organ', function (): void {
    $structure = AnatomicalStructure::factory()->create();
    $step = AnatomyPathwayStep::factory()->forStructure($structure)->create();

    expect($step->structure?->is($structure))->toBeTrue()
        ->and($step->organ->id)->toBe($structure->organ_id)
        ->and($step->pathway)->toBeInstanceOf(AnatomyPathway::class);
});

it('drops a pathway\'s steps with it', function (): void {
    $step = AnatomyPathwayStep::factory()->create();

    $step->pathway->delete();

    expect(AnatomyPathwayStep::query()->count())->toBe(0);
});

it('appends the new relation types without changing the existing ones', function (): void {
    expect(StructureRelationType::values())->toBe([
        'adjacent', 'part_of', 'flows_into', 'counterpart',
        'connects_to', 'supplies', 'drains', 'innervates', 'regulates',
    ]);

    foreach (StructureRelationType::cases() as $case) {
        expect(Lang::has("enums.structure_relation_type.{$case->value}", 'en', false))->toBeTrue()
            ->and($case->label('bn'))->toMatch('/\p{Bengali}/u');
    }
});

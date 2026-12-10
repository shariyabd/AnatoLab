<?php

declare(strict_types=1);

use App\Enums\DemonstrationStepKind;
use App\Enums\LearningMode;
use App\Enums\TutorActionType;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Models\AnatomicalStructure;
use App\Services\AI\Actions\TutorAction;
use App\Services\AI\Actions\TutorActionValidator;
use App\Services\Demo\DemonstrationScript;
use App\Services\Demo\DemonstrationScriptBuilder;
use App\Services\Demo\DemonstrationStep;
use Illuminate\Http\Request;
use Tests\Feature\Demo\ShowMe\ShowMeContent;

/*
| Handover 30 phase 2: deterministic scripts from the seeded pathways.
| Seeding the real content takes seconds, so each test checks several criteria.
*/

beforeEach(function (): void {
    ShowMeContent::seed($this);
    $this->heart = ShowMeContent::organ('heart');
    $this->builder = app(DemonstrationScriptBuilder::class);
});

/**
 * @return list<array<string, mixed>>
 */
function showMeActions(DemonstrationStep $step): array
{
    return array_map(static fn (TutorAction $action): array => $action->toArray(), $step->actions);
}

function showMeSerialised(DemonstrationScript $script): string
{
    return json_encode((new DemonstrationScriptResource($script))->toArray(Request::create('/')), JSON_THROW_ON_ERROR);
}

it('builds systemic circulation on the heart from the pathway, in order', function (): void {
    $script = $this->builder->fromPathway('systemic-circulation', $this->heart, 'en');
    $ids = fn (string $slug): string => ShowMeContent::structureId('heart', $slug);
    $route = [$ids('left-atrium'), $ids('mitral-valve'), $ids('left-ventricle'), $ids('aorta'), $ids('right-atrium')];

    expect($script)->toBeInstanceOf(DemonstrationScript::class)
        ->and($script->title)->toBe('Systemic circulation')
        ->and($script->pathwaySlug)->toBe('systemic-circulation');

    $steps = $script->steps;

    // Criterion 1: intro, focus order, summary trace.
    expect($steps[0]->kind)->toBe(DemonstrationStepKind::Action)
        ->and(showMeActions($steps[0]))->toBe([['type' => 'clear'], ['type' => 'camera', 'preset' => 'anterior']])
        ->and($steps[0]->text)->toStartWith('The long loop');

    $focused = [];

    foreach ($steps as $step) {
        foreach ($step->actions as $action) {
            if ($action->type === TutorActionType::Focus) {
                $focused[] = $action->params['structureId'];
            }
        }
    }

    expect($focused)->toBe($route)
        ->and(showMeActions($steps[array_key_last($steps)]))->toBe([
            ['type' => 'clear'],
            ['type' => 'trace', 'structureIds' => $route],
        ]);

    // Every action step starts with clear; focus steps are [clear, highlight, focus].
    foreach ($steps as $step) {
        if ($step->kind === DemonstrationStepKind::Action) {
            expect($step->actions[0]->type)->toBe(TutorActionType::Clear);
        }
    }

    // Criterion 2: LV → aorta edge is a trace; an edge to an off-stage step is narration.
    $edge = collect($steps)->first(fn (DemonstrationStep $step): bool => $step->text === 'through the aortic valve');
    expect($edge->kind)->toBe(DemonstrationStepKind::Action)
        ->and(showMeActions($edge))->toBe([['type' => 'clear'], ['type' => 'trace', 'structureIds' => [$ids('left-ventricle'), $ids('aorta')]]]);

    $branching = collect($steps)->first(fn (DemonstrationStep $step): bool => $step->text === 'branching into smaller arteries');
    expect($branching->kind)->toBe(DemonstrationStepKind::Explain)
        ->and($branching->actions)->toBe([]);

    // Criterion 3: vascular-system steps are explain-only, on their own organ.
    $vascular = array_values(array_filter($steps, fn (DemonstrationStep $step): bool => $step->organSlug === 'vascular-system'));
    expect($vascular)->not->toBeEmpty();

    foreach ($vascular as $step) {
        expect($step->kind)->toBe(DemonstrationStepKind::Explain)
            ->and($step->actions)->toBe([])
            ->and($step->text)->toContain(':');
    }

    // Never predict/pause, never animate/simulate/relate/compare.
    foreach ($steps as $step) {
        expect($step->kind)->not->toBeIn([DemonstrationStepKind::Predict, DemonstrationStepKind::Pause]);

        foreach ($step->actions as $action) {
            expect($action->type)->toBeIn([TutorActionType::Clear, TutorActionType::Camera, TutorActionType::Highlight, TutorActionType::Focus, TutorActionType::Trace]);
        }
    }

    // Criterion 6: deterministic.
    expect(showMeSerialised($this->builder->fromPathway('systemic-circulation', $this->heart, 'en')))->toBe(showMeSerialised($script));

    // Criterion 7: every action survives the validator unchanged.
    $validator = app(TutorActionValidator::class);

    foreach ($steps as $step) {
        $raw = showMeActions($step);
        expect(array_map(static fn (TutorAction $action): array => $action->toArray(), $validator->validate($raw, $this->heart)))->toBe($raw);
    }

    expect(count($steps))->toBeLessThanOrEqual(DemonstrationScriptBuilder::MAX_STEPS);
});

it('builds the same script in Bangla with no English leaking, and refuses pathways off the heart', function (): void {
    $script = $this->builder->fromPathway('systemic-circulation', $this->heart, 'bn');

    expect($script->title)->toBe('দেহ-সংবহন')
        ->and($script->steps[array_key_last($script->steps)]->text)->toBe('পুরো পথটি আবার শুরু থেকে শেষ পর্যন্ত দেখুন।');

    foreach ($script->steps as $step) {
        expect($step->text)->not->toBeNull()
            ->and(preg_match('/[A-Za-z]/', (string) $step->text))->toBe(0, (string) $step->text);
    }

    $english = $this->builder->fromPathway('systemic-circulation', $this->heart, 'en');
    expect(count($script->steps))->toBe(count($english->steps));

    // Criterion 5: the heart has no airway steps.
    expect($this->builder->fromPathway('airway', $this->heart, 'en'))->toBeNull()
        ->and($this->builder->fromPathway('no-such-pathway', $this->heart, 'en'))->toBeNull()
        ->and($this->builder->fromPathway('pulmonary-circulation', $this->heart, 'en'))->toBeInstanceOf(DemonstrationScript::class)
        ->and($this->builder->fromPathway('oxygen-pathway', $this->heart, 'en'))->toBeInstanceOf(DemonstrationScript::class);
});

it('builds a script from structures, using explorer text in explorer mode and dropping other organs', function (): void {
    $lv = AnatomicalStructure::query()->findOrFail((int) ShowMeContent::structureId('heart', 'left-ventricle'));
    $aorta = AnatomicalStructure::query()->findOrFail((int) ShowMeContent::structureId('heart', 'aorta'));
    $trachea = AnatomicalStructure::query()->findOrFail((int) ShowMeContent::structureId('lungs', 'trachea'));

    expect($lv->explorer_description)->not->toBeNull();

    $explorer = $this->builder->fromStructures('Tour', 'Two parts of the heart.', [$lv, $trachea, $aorta], $this->heart, 'en', LearningMode::Explorer);
    $student = $this->builder->fromStructures('Tour', null, [$lv, $aorta], $this->heart, 'en');

    expect($explorer->pathwaySlug)->toBeNull()
        ->and($explorer->steps)->toHaveCount(4)
        ->and($explorer->steps[0]->kind)->toBe(DemonstrationStepKind::Explain)
        ->and($explorer->steps[0]->text)->toBe('Two parts of the heart.')
        ->and($explorer->steps[1]->text)->toBe($lv->explorer_description)
        ->and(showMeActions($explorer->steps[1]))->toBe([
            ['type' => 'clear'],
            ['type' => 'highlight', 'structureIds' => [(string) $lv->id], 'tone' => 'primary'],
            ['type' => 'focus', 'structureId' => (string) $lv->id],
        ])
        ->and(showMeActions($explorer->steps[2]))->toContain(['type' => 'focus', 'structureId' => (string) $aorta->id])
        ->and($explorer->steps[3]->text)->toBeNull()
        ->and(showMeActions($explorer->steps[3]))->toBe([
            ['type' => 'clear'],
            ['type' => 'highlight', 'structureIds' => [(string) $lv->id, (string) $aorta->id], 'tone' => 'primary'],
        ]);

    expect($student->steps)->toHaveCount(3)
        ->and($student->steps[0]->text)->toBe($lv->description);

    expect($this->builder->fromStructures('Tour', null, [$trachea], $this->heart, 'en'))->toBeNull();
});

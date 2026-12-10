<?php

declare(strict_types=1);

use App\Enums\DemonstrationStepKind;
use App\Enums\TutorActionType;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Services\AI\Actions\TutorAction;
use App\Services\Demo\DemonstrationScript;
use App\Services\Demo\DemonstrationStep;
use Illuminate\Http\Request;

/*
| Handover 30 phase 1: the DemonstrationScript wire shape (program §4.9).
*/

it('serialises a script to the contract shape, omitting null keys', function (): void {
    $script = new DemonstrationScript(
        title: 'Systemic circulation',
        pathwaySlug: 'systemic-circulation',
        steps: [
            new DemonstrationStep(
                kind: DemonstrationStepKind::Action,
                text: '…',
                actions: [
                    new TutorAction(TutorActionType::Clear),
                    new TutorAction(TutorActionType::Camera, ['preset' => 'anterior']),
                ],
                organSlug: 'heart',
            ),
            new DemonstrationStep(
                kind: DemonstrationStepKind::Explain,
                text: 'Vascular system: …',
                organSlug: 'vascular-system',
            ),
        ],
    );

    $json = json_encode(
        ['data' => (new DemonstrationScriptResource($script))->toArray(Request::create('/'))],
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    );

    expect($json)->toBe(
        '{"data":{"title":"Systemic circulation","pathwaySlug":"systemic-circulation","steps":['
        .'{"kind":"action","text":"…","organSlug":"heart","actions":[{"type":"clear"},{"type":"camera","preset":"anterior"}]},'
        .'{"kind":"explain","text":"Vascular system: …","organSlug":"vascular-system"}]}}'
    );
});

it('omits a null pathway slug and keeps a predict step\'s prediction slug', function (): void {
    $script = new DemonstrationScript(
        title: 'Fixture',
        pathwaySlug: null,
        steps: [
            new DemonstrationStep(kind: DemonstrationStepKind::Predict, text: 'What next?', predictionSlug: 'lv-next'),
            new DemonstrationStep(kind: DemonstrationStepKind::Pause),
        ],
    );

    $array = (new DemonstrationScriptResource($script))->toArray(Request::create('/'));

    expect($array)->toBe([
        'title' => 'Fixture',
        'steps' => [
            ['kind' => 'predict', 'text' => 'What next?', 'predictionSlug' => 'lv-next'],
            ['kind' => 'pause'],
        ],
    ]);
});

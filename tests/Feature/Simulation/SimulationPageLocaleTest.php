<?php

declare(strict_types=1);

use App\Models\Organ;
use App\Models\Simulation;
use App\Models\User;
use App\Support\I18n\Locale;

/*
| Handover 19, lane C2: the simulation page's server-built labels follow the
| reader's locale. `states` names every state the event log may show (so a run
| resumed, or begun in the other language, still reads in this one), and the
| page-level notice is the catalog's, not the English constant. Labels only:
| the conditions that fire a state never leave the server.
*/

beforeEach(function (): void {
    $organ = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);

    Simulation::factory()->published()->for($organ)->create(['slug' => 'mitral-valve-closure']);
});

it('sends state labels and the notice in the reader’s locale, without the conditions', function (): void {
    $student = User::factory()->create();
    $student->locale = Locale::Bn;
    $student->save();

    $props = $this->actingAs($student)
        ->get('/simulations/mitral-valve-closure')
        ->assertOk()
        ->viewData('page')['props'];

    expect($props['simulation']['notice'])->toBe(__('simulation.notice', [], 'bn'))
        ->and($props['step']['notice'])->toBe(__('simulation.notice', [], 'bn'))
        ->and($props['simulation']['states']['baseline'])->toBe(__('simulation.baseline_label', [], 'bn'))
        ->and($props['simulation']['states'])->toHaveKey('reduced_systemic_flow')
        ->and(json_encode($props['simulation'], JSON_THROW_ON_ERROR))->not->toContain('output < 0.8');
});

it('keeps English for an English reader', function (): void {
    $props = $this->actingAs(User::factory()->create())
        ->get('/simulations/mitral-valve-closure')
        ->assertOk()
        ->viewData('page')['props'];

    expect($props['simulation']['states'])->toBe([
        'baseline' => __('simulation.baseline_label', [], 'en'),
        'reduced_systemic_flow' => 'Less blood reaches the body with each beat',
    ])->and($props['simulation']['notice'])->toBe(__('simulation.notice', [], 'en'));
});

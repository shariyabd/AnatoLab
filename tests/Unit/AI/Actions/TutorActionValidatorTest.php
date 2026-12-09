<?php

declare(strict_types=1);

use App\Enums\TutorActionType;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Simulation;
use App\Services\AI\Actions\GraphPathwayResolver;
use App\Services\AI\Actions\NullPathwayResolver;
use App\Services\AI\Actions\PathwayResolver;
use App\Services\AI\Actions\TutorAction;
use App\Services\AI\Actions\TutorActionValidator;

/*
| Handover 21, phase 3 — the validator is the authority. Everything hostile is
| dropped or clamped; only actions about the organ on screen survive.
*/

beforeEach(function (): void {
    $this->heart = Organ::factory()->published()->create(['slug' => 'heart']);
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs']);

    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create(['slug' => 'left-ventricle']);
    $this->aorta = AnatomicalStructure::factory()->published()->for($this->heart)->create(['slug' => 'aorta']);
    $this->atrium = AnatomicalStructure::factory()->published()->for($this->heart)->create(['slug' => 'left-atrium']);
    $this->draft = AnatomicalStructure::factory()->for($this->heart)->create(['slug' => 'draft-part', 'is_published' => false]);
    $this->bronchus = AnatomicalStructure::factory()->published()->for($this->lungs)->create(['slug' => 'bronchus']);

    $this->validator = new TutorActionValidator(new NullPathwayResolver);
    $this->v = (string) $this->ventricle->getKey();
    $this->a = (string) $this->aorta->getKey();
    $this->t = (string) $this->atrium->getKey();
});

/**
 * @param  list<TutorAction>  $actions
 * @return list<array<string, mixed>>
 */
function wire(array $actions): array
{
    return array_map(static fn (TutorAction $action): array => $action->toArray(), $actions);
}

it('keeps every well-formed action of the closed vocabulary', function (): void {
    Simulation::factory()->published()->for($this->heart)->create(['slug' => 'heart-rate']);

    $actions = $this->validator->validate([
        ['type' => 'focus', 'structureId' => $this->v],
        ['type' => 'highlight', 'structureIds' => [$this->v, $this->a], 'tone' => 'secondary'],
        ['type' => 'isolate', 'structureId' => $this->a],
        ['type' => 'clear'],
        ['type' => 'camera', 'preset' => 'posterior'],
        ['type' => 'rotate', 'yaw' => 45, 'pitch' => -10],
        ['type' => 'layer', 'layer' => 'wireframe'],
        ['type' => 'visibility', 'structureId' => $this->v, 'visible' => false],
    ], $this->heart);

    expect(wire($actions))->toBe([
        ['type' => 'focus', 'structureId' => $this->v],
        ['type' => 'highlight', 'structureIds' => [$this->v, $this->a], 'tone' => 'secondary'],
        ['type' => 'isolate', 'structureId' => $this->a],
        ['type' => 'clear'],
        ['type' => 'camera', 'preset' => 'posterior'],
        ['type' => 'rotate', 'yaw' => 45.0, 'pitch' => -10.0],
        ['type' => 'layer', 'layer' => 'wireframe'],
        ['type' => 'visibility', 'structureId' => $this->v, 'visible' => false],
    ]);

    $more = $this->validator->validate([
        ['type' => 'animate', 'animationId' => 'tour'],
        ['type' => 'trace', 'structureIds' => [$this->t, $this->v, $this->a]],
        ['type' => 'compare', 'structureIds' => [$this->v, $this->t]],
        ['type' => 'relate', 'structureId' => $this->v],
        ['type' => 'simulate', 'simulationSlug' => 'heart-rate'],
    ], $this->heart);

    expect(array_map(static fn (TutorAction $action): TutorActionType => $action->type, $more))->toBe([
        TutorActionType::Animate,
        TutorActionType::Trace,
        TutorActionType::Compare,
        TutorActionType::Relate,
        TutorActionType::Simulate,
    ]);
});

it('normalises a structure slug to its opaque id', function (): void {
    $actions = $this->validator->validate([['type' => 'focus', 'structureId' => 'left-ventricle']], $this->heart);

    expect(wire($actions))->toBe([['type' => 'focus', 'structureId' => $this->v]]);
});

it('drops hostile and malformed actions', function (array $item): void {
    expect($this->validator->validate([$item], $this->heart))->toBe([]);
})->with([
    'unknown type' => [['type' => 'eval', 'code' => 'alert(1)']],
    'no type' => [['structureId' => '1']],
    'non-string type' => [['type' => ['focus']]],
    'type with params only' => [['type' => 'focus']],
    'foreign organ id' => [fn (): array => ['type' => 'focus', 'structureId' => (string) $this->bronchus->getKey()]],
    'foreign organ slug' => [['type' => 'focus', 'structureId' => 'bronchus']],
    'unpublished structure' => [fn (): array => ['type' => 'focus', 'structureId' => (string) $this->draft->getKey()]],
    'script string id' => [['type' => 'focus', 'structureId' => '<script>alert(1)</script>']],
    'NaN yaw' => [['type' => 'rotate', 'yaw' => NAN, 'pitch' => 0]],
    'infinite pitch' => [['type' => 'rotate', 'yaw' => 0, 'pitch' => INF]],
    'string yaw' => [['type' => 'rotate', 'yaw' => 'left', 'pitch' => 0]],
    'unknown preset' => [['type' => 'camera', 'preset' => 'top']],
    'unknown layer' => [['type' => 'layer', 'layer' => 'xray']],
    'visibility without a boolean' => [fn (): array => ['type' => 'visibility', 'structureId' => $this->v, 'visible' => 'false']],
    'unknown animation' => [['type' => 'animate', 'animationId' => 'heartbeat']],
    'trace of one' => [fn (): array => ['type' => 'trace', 'structureIds' => [$this->v]]],
    'trace by pathway with the null resolver' => [['type' => 'trace', 'pathwaySlug' => 'systemic-circulation']],
    'compare of one' => [fn (): array => ['type' => 'compare', 'structureIds' => [$this->v]]],
    'compare of three' => [fn (): array => ['type' => 'compare', 'structureIds' => [$this->v, $this->a, $this->t]]],
    'compare with itself' => [fn (): array => ['type' => 'compare', 'structureIds' => [$this->v, $this->v]]],
    'unknown simulation' => [['type' => 'simulate', 'simulationSlug' => 'nope']],
    'script simulation slug' => [['type' => 'simulate', 'simulationSlug' => 'javascript:alert(1)']],
    'highlight of nothing valid' => [['type' => 'highlight', 'structureIds' => ['999999', 'x']]],
]);

it('drops a draft simulation', function (): void {
    Simulation::factory()->for($this->heart)->create(['slug' => 'draft-sim']);

    expect($this->validator->validate([['type' => 'simulate', 'simulationSlug' => 'draft-sim']], $this->heart))->toBe([]);
});

it('clamps numbers into range', function (): void {
    $actions = $this->validator->validate([['type' => 'rotate', 'yaw' => 720, 'pitch' => -95.55]], $this->heart);

    expect(wire($actions))->toBe([['type' => 'rotate', 'yaw' => 180.0, 'pitch' => -80.0]]);
});

it('keeps at most eight actions out of fifty, and collapses duplicates', function (): void {
    $raw = array_fill(0, 50, ['type' => 'clear']);
    expect($this->validator->validate($raw, $this->heart))->toHaveCount(1);

    $varied = [];
    foreach (range(1, 50) as $i) {
        $varied[] = ['type' => 'rotate', 'yaw' => $i, 'pitch' => 0];
    }
    expect($this->validator->validate($varied, $this->heart))->toHaveCount(TutorActionValidator::MAX_ACTIONS);
});

it('trims highlight and trace lists to their limits, filtering bad ids', function (): void {
    $others = AnatomicalStructure::factory()->published()->for($this->heart)->count(12)->create();
    $ids = $others->map(fn (AnatomicalStructure $s): string => (string) $s->getKey())->all();

    $highlight = $this->validator->validate([['type' => 'highlight', 'structureIds' => ['bogus', ...$ids]]], $this->heart);
    $trace = $this->validator->validate([['type' => 'trace', 'structureIds' => [$this->v, $this->v, ...$ids]]], $this->heart);

    expect($highlight[0]->params['structureIds'])->toHaveCount(6)
        ->and($highlight[0]->params['structureIds'][0])->toBe($ids[0])
        ->and($highlight[0]->params['tone'])->toBe('primary')
        ->and($trace[0]->params['structureIds'])->toHaveCount(12)
        ->and($trace[0]->params['structureIds'][0])->toBe($this->v)
        ->and($trace[0]->params['structureIds'][1])->toBe($ids[0]);
});

it('drops everything that names a structure when no organ is on screen', function (): void {
    $actions = $this->validator->validate([
        ['type' => 'focus', 'structureId' => $this->v],
        ['type' => 'camera', 'preset' => 'anterior'],
    ], null);

    expect(wire($actions))->toBe([['type' => 'camera', 'preset' => 'anterior']]);
});

it('resolves a pathway through the bound resolver, held to the same rules', function (): void {
    $resolver = new class([$this->t, $this->v, (string) $this->bronchus->getKey(), $this->a]) implements PathwayResolver
    {
        /** @param list<string> $ids */
        public function __construct(private array $ids) {}

        public function structureIdsFor(string $pathwaySlug, ?Organ $organ): ?array
        {
            return $pathwaySlug === 'systemic' ? $this->ids : null;
        }
    };

    $actions = (new TutorActionValidator($resolver))->validate([
        ['type' => 'trace', 'pathwaySlug' => 'systemic'],
        ['type' => 'trace', 'pathwaySlug' => 'unknown'],
    ], $this->heart);

    expect(wire($actions))->toBe([['type' => 'trace', 'structureIds' => [$this->t, $this->v, $this->a]]]);
});

it('binds the graph pathway resolver now that handover 22 has landed', function (): void {
    expect(app(PathwayResolver::class))->toBeInstanceOf(GraphPathwayResolver::class);
});

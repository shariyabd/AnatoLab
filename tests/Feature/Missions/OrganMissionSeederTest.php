<?php

declare(strict_types=1);

use App\Enums\MissionStatus;
use App\Enums\MissionType;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\User;
use App\Services\Assessment\MissionAttemptData;
use App\Services\Assessment\MissionDefinition;
use App\Services\Assessment\MissionService;
use App\Services\Assessment\MissionStepSubmission;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\MissionSeeder;
use Database\Seeders\OrganMissionSeeder;

/*
| Missions for every organ (docs/handovers/18-showcase-program.md, W1-BANK-A).
|
| Every assertion about runnability goes through MissionService itself — the
| same define/grade path the endpoint uses — so "seeded" means "playable", not
| merely "a row exists".
*/

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);
    $this->seed(MissionSeeder::class);
    $this->seed(OrganMissionSeeder::class);
});

/**
 * @return list<string>
 */
function organMissionSlugs(): array
{
    return array_map(
        static fn (array $definition): string => $definition['slug'],
        OrganMissionSeeder::missions(),
    );
}

/**
 * Submit one pick per step, in the given order of target slugs.
 *
 * @param  list<string>  $order
 */
function organMissionRun(MissionDefinition $definition, array $order): MissionAttemptData
{
    return new MissionAttemptData(
        steps: array_map(
            static fn (string $slug): MissionStepSubmission => new MissionStepSubmission(
                selectedStructureId: (int) $definition->targets->get($slug)?->getKey(),
                timeSpentMs: 2_000,
            ),
            $order,
        ),
        durationMs: 2_000 * count($order),
    );
}

it('seeds every mission as published and servable by MissionService', function (): void {
    $service = app(MissionService::class);

    foreach (organMissionSlugs() as $slug) {
        $mission = Mission::query()->where('slug', $slug)->first();

        expect($mission)->not->toBeNull("[{$slug}] was not seeded")
            ->and($mission?->status)->toBe(MissionStatus::Published)
            ->and($service->findPublishedBySlug($slug))->not->toBeNull("[{$slug}] is not servable");
    }
});

it('gives every published organ an identify mission', function (): void {
    $organs = Organ::query()->published()->pluck('slug');

    expect($organs)->toHaveCount(9);

    foreach ($organs as $slug) {
        $identify = Mission::query()
            ->published()
            ->where('type', MissionType::Identify)
            ->whereRelation('organ', 'slug', $slug)
            ->count();

        expect($identify)->toBeGreaterThanOrEqual(1, "[{$slug}] has no identify mission");
    }
});

it('adds trace_pathway missions for the organs with a real route', function (): void {
    foreach (['lungs', 'liver', 'kidneys', 'intestine', 'eyeball'] as $slug) {
        expect(Mission::query()
            ->published()
            ->where('type', MissionType::TracePathway)
            ->whereRelation('organ', 'slug', $slug)
            ->exists())->toBeTrue("[{$slug}] has no trace_pathway mission");
    }
});

it('scores a perfect run in full through the service', function (): void {
    $service = app(MissionService::class);
    $student = User::factory()->create();

    foreach (organMissionSlugs() as $slug) {
        $definition = $service->findPublishedBySlug($slug);
        assert($definition instanceof MissionDefinition);

        $order = array_map(
            static fn (App\Services\Assessment\MissionStep $step): string => $step->targetSlug,
            $definition->configuration->steps,
        );

        $result = $service->score($student, $definition, organMissionRun($definition, $order));

        expect($result->completed)->toBeTrue("[{$slug}] perfect run not completed")
            ->and($result->score)->toBe($result->maxScore)
            ->and($result->maxScore)->toBe(10 * count($order));
    }
});

it('treats identify as unordered and trace_pathway as ordered', function (): void {
    $service = app(MissionService::class);
    $student = User::factory()->create();

    foreach (organMissionSlugs() as $slug) {
        $definition = $service->findPublishedBySlug($slug);
        assert($definition instanceof MissionDefinition);

        $reversed = array_reverse(array_map(
            static fn (App\Services\Assessment\MissionStep $step): string => $step->targetSlug,
            $definition->configuration->steps,
        ));

        $result = $service->score($student, $definition, organMissionRun($definition, $reversed));

        $definition->mission->type === MissionType::Identify
            ? expect($result->completed)->toBeTrue("[{$slug}] identify run penalised for order")
            : expect($result->completed)->toBeFalse("[{$slug}] trace run accepted out of order");
    }
});

it('never names a target in its own prompt or hint', function (): void {
    $service = app(MissionService::class);

    foreach (organMissionSlugs() as $slug) {
        $definition = $service->findPublishedBySlug($slug);
        assert($definition instanceof MissionDefinition);

        foreach ($definition->configuration->steps as $step) {
            $name = mb_strtolower((string) $definition->targets->get($step->targetSlug)?->name);
            $visible = mb_strtolower($step->prompt.' '.$step->hint);

            expect($step->hint)->not->toBeNull()
                ->and($step->explanation)->not->toBeNull()
                ->and($visible)->not->toContain($name, "[{$slug}] names its target: {$step->prompt}");
        }
    }
});

it('does not collide with MissionSeeder slugs', function (): void {
    expect(organMissionSlugs())->not->toContain('trace-the-blood')
        ->and(organMissionSlugs())->not->toContain('name-the-airways')
        ->and(array_unique(organMissionSlugs()))->toHaveCount(count(organMissionSlugs()));
});

it('is idempotent', function (): void {
    $before = Mission::query()->count();

    $this->seed(OrganMissionSeeder::class);

    expect(Mission::query()->count())->toBe($before);
});

<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\User;

/*
| The Explore information panel's calls to action — handover 18, W2-EXPLORE.
|
| `pathways` names the lesson "Start lesson" opens and the missions the panel
| links to, for the organ on stage only. Every link must be servable: a lesson
| or mission the panel offers and the next page then 404s is a dead button.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('offers the easiest published lesson first and counts the rest', function (): void {
    $heart = Organ::factory()->published()->create(['slug' => 'heart']);

    Lesson::factory()->published()->for($heart)->create([
        'title' => 'Advanced Valves', 'difficulty' => DifficultyPreference::Advanced,
    ]);
    Lesson::factory()->published()->for($heart)->create([
        'slug' => 'blood-flow', 'title' => 'Blood Flow', 'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 12,
    ]);
    Lesson::factory()->for($heart)->create(['title' => 'A Draft']);

    $this->get('/explore/heart')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('pathways.firstLesson.slug', 'blood-flow')
            ->where('pathways.firstLesson.title', 'Blood Flow')
            ->where('pathways.firstLesson.estimatedMinutes', 12)
            ->where('pathways.lessonCount', 2)
        );
});

it('links only the runnable missions on this organ, without their answer key', function (): void {
    $heart = Organ::factory()->published()->create(['slug' => 'heart']);
    $lungs = Organ::factory()->published()->create(['slug' => 'lungs']);

    $chambers = AnatomicalStructure::factory()->published()->count(2)->for($heart)->create()->all();
    $airway = AnatomicalStructure::factory()->published()->count(2)->for($lungs)->create()->all();

    Mission::factory()->published()->identifying($chambers)->create([
        'slug' => 'four-chambers', 'title' => 'Four chambers',
    ]);
    Mission::factory()->published()->tracing($airway)->create(['slug' => 'follow-the-breath']);
    Mission::factory()->identifying($chambers)->create(['slug' => 'draft-mission']);

    $response = $this->get('/explore/heart')->assertOk();

    $response->assertInertia(fn ($page) => $page
        ->has('pathways.missions', 1)
        ->where('pathways.missions.0.slug', 'four-chambers')
        ->where('pathways.missions.0.title', 'Four chambers')
        ->where('pathways.missions.0.type', 'identify')
        ->where('pathways.missions.0.stepCount', 2)
        ->missing('pathways.missions.0.configuration')
    );

    expect($response->viewData('page')['props'])->toCarryNoAnswerKey();
});

it('sends empty pathways for an organ with nothing to study yet', function (): void {
    Organ::factory()->published()->create(['slug' => 'heart']);

    $this->get('/explore/heart')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('pathways.firstLesson', null)
            ->where('pathways.lessonCount', 0)
            ->has('pathways.missions', 0)
        );
});

it('sends no pathways when there is no organ on stage', function (): void {
    Organ::factory()->create(['slug' => 'stomach']);

    $this->get('/explore')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('pathways', null));
});

it('tells the panel which organs the Body Atlas can place', function (): void {
    Organ::factory()->published()->create([
        'slug' => 'heart',
        'atlas_placement' => ['position' => [0.1, 2.3, 0.1], 'size' => 0.75, 'rotation' => [0, 0, 0]],
    ]);
    Organ::factory()->published()->create(['slug' => 'skin', 'atlas_placement' => null]);

    $this->get('/explore')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('organs', fn ($organs): bool => collect($organs)
                ->pluck('inAtlas', 'slug')->sortKeys()->all() === ['heart' => true, 'skin' => false])
        );
});

it('switches pathways with the organ on a partial reload', function (): void {
    $lungs = Organ::factory()->published()->create(['slug' => 'lungs']);
    Organ::factory()->published()->create(['slug' => 'heart']);
    Lesson::factory()->published()->for($lungs)->create(['slug' => 'breathing']);

    $page = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        'X-Inertia-Partial-Component' => 'Explore',
        'X-Inertia-Partial-Data' => 'organ,comingSoon,pathways',
    ])
        ->get('/explore/lungs')
        ->assertOk()
        ->json();

    expect($page['props']['pathways']['firstLesson']['slug'])->toBe('breathing')
        ->and($page['props'])->not->toHaveKey('organs');
});

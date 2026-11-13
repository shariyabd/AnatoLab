<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;

/*
| The landing page (handover 18, W2-PAGES-A).
|
| It is public, it lists only published organs, and its stats strip counts
| only what a student can reach — nothing on a draft organ, nothing unpublished.
*/

beforeEach(function (): void {
    Cache::flush();
});

it('is readable without an account', function (): void {
    $this->get('/')->assertOk()->assertInertia(
        fn (AssertableInertia $page) => $page->component('Home')->has('organs')->has('stats'),
    );
});

it('renders for a signed-in student too', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Home'));
});

it('lists only published organs, as plain cards', function (): void {
    Organ::factory()->published()->create(['name' => 'Heart', 'slug' => 'heart']);
    Organ::factory()->create(['name' => 'Spleen', 'slug' => 'spleen']);

    $this->get('/')->assertInertia(
        fn (AssertableInertia $page) => $page
            ->has('organs', 1)
            ->where('organs.0.slug', 'heart')
            ->has('organs.0.thumbnailUrl')
            ->has('organs.0.accentColor'),
    );
});

it('counts only published content on published organs', function (): void {
    $published = Organ::factory()->published()->create();
    $draft = Organ::factory()->create();

    AnatomicalStructure::factory()->published()->for($published)->count(3)->create();
    AnatomicalStructure::factory()->for($published)->create();
    AnatomicalStructure::factory()->published()->for($draft)->create();

    Question::factory()->published()->for($published)->count(2)->create();
    Question::factory()->inReview()->for($published)->create();
    Question::factory()->published()->for($draft)->create();

    Lesson::factory()->published()->for($published)->create();
    Lesson::factory()->for($published)->create();

    $this->get('/')->assertInertia(
        fn (AssertableInertia $page) => $page
            ->where('stats.organs', 1)
            ->where('stats.structures', 3)
            ->where('stats.questions', 2)
            ->where('stats.lessons', 1),
    );
});

it('never ships an answer key in its props', function (): void {
    $organ = Organ::factory()->published()->create();
    Question::factory()->published()->for($organ)->create();

    $json = json_encode($this->get('/')->viewData('page')['props']);

    expect($json)
        ->not->toContain('is_correct')
        ->not->toContain('correct_option_id')
        ->not->toContain('correct_structure_id');
});

it('counts the handover 19 capabilities: systems, stories, conditions and Bangla names', function (): void {
    $published = Organ::factory()->published()->create();
    $draft = Organ::factory()->create();

    OrganStory::factory()->for($published)->create();
    OrganStory::factory()->for($draft)->create();

    OrganCondition::factory()->for($published)->count(2)->create(['is_published' => true]);
    OrganCondition::factory()->for($published)->create(['is_published' => false]);
    OrganCondition::factory()->for($draft)->create(['is_published' => true]);

    $published->setTranslation('bn', 'name', 'হৃৎপিণ্ড');
    $draft->setTranslation('bn', 'name', 'প্লীহা');

    $this->get('/')->assertInertia(
        fn (AssertableInertia $page) => $page
            ->where('stats.systems', 1)
            ->where('stats.stories', 1)
            ->where('stats.conditions', 2)
            ->where('stats.banglaOrgans', 1),
    );
});

it('sends organ cards in the visitor\'s language', function (): void {
    $organ = Organ::factory()->published()->create(['name' => 'Heart', 'slug' => 'heart']);
    $organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $this->withHeader('Accept-Language', 'bn')->get('/')->assertInertia(
        fn (AssertableInertia $page) => $page->where('organs.0.name', 'হৃৎপিণ্ড'),
    );
});

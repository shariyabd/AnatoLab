<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\Search\SearchService;

/*
| GET /api/v1/search — the command palette's backend (handover 18, C7).
|
| Published content only, at every level; a fixed row shape; and nothing that
| could be an answer key, because the palette is client code (invariant 4).
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('sends a guest to log in', function (): void {
    auth()->logout();

    $this->getJson('/api/v1/search?q=heart')->assertUnauthorized();
});

it('answers a short or empty query with an empty list', function (string $query): void {
    Organ::factory()->published()->create(['name' => 'Heart']);

    $this->getJson('/api/v1/search?q='.urlencode($query))
        ->assertOk()
        ->assertExactJson(['data' => []]);
})->with(['', 'h', '   ']);

it('rejects an over-long query', function (): void {
    $this->getJson('/api/v1/search?q='.str_repeat('a', 81))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});

it('finds a published organ and links it to Explore', function (): void {
    Organ::factory()->published()->create(['name' => 'Heart', 'slug' => 'heart']);

    $this->getJson('/api/v1/search?q=hea')
        ->assertOk()
        ->assertJsonPath('data.0.type', 'organ')
        ->assertJsonPath('data.0.title', 'Heart')
        ->assertJsonPath('data.0.href', '/explore/heart')
        ->assertJsonStructure(['data' => [['type', 'title', 'subtitle', 'href']]]);
});

it('never surfaces a draft organ or anything hanging off one', function (): void {
    $draft = Organ::factory()->create(['name' => 'Hidden Gland', 'slug' => 'hidden-gland']);
    AnatomicalStructure::factory()->published()->for($draft)->create(['name' => 'Hidden Lobe']);
    Lesson::factory()->published()->for($draft)->create(['title' => 'Hidden basics']);

    $this->getJson('/api/v1/search?q=hidden')
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('links a structure to its organ with the structure query parameter', function (): void {
    $organ = Organ::factory()->published()->create(['name' => 'Heart', 'slug' => 'heart']);
    $structure = AnatomicalStructure::factory()->published()->for($organ)->create([
        'name' => 'Left ventricle',
    ]);
    AnatomicalStructure::factory()->for($organ)->create(['name' => 'Right ventricle', 'is_published' => false]);

    $response = $this->getJson('/api/v1/search?q=ventricle')->assertOk();

    expect($response->json('data'))->toBe([[
        'type' => 'structure',
        'title' => 'Left ventricle',
        'subtitle' => 'Heart',
        'href' => '/explore/heart?structure='.$structure->id,
    ]]);
});

it('finds published lessons and ignores drafts', function (): void {
    $organ = Organ::factory()->published()->create(['name' => 'Lungs']);
    Lesson::factory()->published()->for($organ)->create([
        'title' => 'Breathing mechanics',
        'slug' => 'breathing-mechanics',
        'estimated_minutes' => 12,
    ]);
    Lesson::factory()->for($organ)->create(['title' => 'Breathing draft']);

    $this->getJson('/api/v1/search?q=breathing')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'lesson')
        ->assertJsonPath('data.0.href', '/lessons/breathing-mechanics')
        ->assertJsonPath('data.0.subtitle', 'Lungs · 12 min');
});

it('offers a quiz only for an organ with published questions', function (): void {
    $withQuiz = Organ::factory()->published()->create(['name' => 'Brain', 'slug' => 'brain']);
    Question::factory()->published()->for($withQuiz)->create();
    Organ::factory()->published()->create(['name' => 'Brainstem', 'slug' => 'brainstem']);

    $quizzes = collect($this->getJson('/api/v1/search?q=brain')->assertOk()->json('data'))
        ->where('type', 'quiz')
        ->values();

    expect($quizzes)->toHaveCount(1)
        ->and($quizzes[0]['href'])->toBe('/quizzes/brain')
        ->and($quizzes[0]['title'])->toBe('Brain quiz');
});

it('caps every group at the per-type limit', function (): void {
    $organ = Organ::factory()->published()->create(['name' => 'Kidney']);
    AnatomicalStructure::factory()->published()->for($organ)->count(8)
        ->sequence(fn ($sequence): array => ['name' => 'Nephron '.$sequence->index])
        ->create();

    $this->getJson('/api/v1/search?q=nephron')
        ->assertOk()
        ->assertJsonCount(SearchService::PER_TYPE, 'data');
});

it('treats LIKE wildcards in the query as literal noise', function (): void {
    Organ::factory()->published()->create(['name' => 'Liver']);

    $this->getJson('/api/v1/search?q='.urlencode('%%'))
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('leaks no answer key', function (): void {
    $organ = Organ::factory()->published()->create(['name' => 'Heart']);
    Question::factory()->published()->for($organ)->create();

    $body = $this->getJson('/api/v1/search?q=heart')->assertOk()->getContent();

    expect($body)->not->toContain('is_correct')
        ->and($body)->not->toContain('correct_structure_id')
        ->and($body)->not->toContain('correct_option_id');
});

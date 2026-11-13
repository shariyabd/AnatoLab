<?php

declare(strict_types=1);

use App\Models\User;

/*
| GET /api/v1/ai/agents and POST /api/v1/ai/study-plan — handover 18 C3.
*/

it('lists the four agents', function (): void {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/ai/agents')->assertOk();

    expect(array_column($response->json('data'), 'key'))->toBe(['tutor', 'quizmaster', 'study-coach', 'examiner'])
        ->and(array_column($response->json('data'), 'name'))->toBe(['Tutor', 'Quizmaster', 'Study Coach', 'Examiner']);

    foreach ($response->json('data') as $agent) {
        expect($agent)->toHaveKeys(['key', 'name', 'role', 'description'])
            ->and($agent['role'])->not->toBe('')
            ->and($agent['description'])->not->toBe('');
    }
});

it('returns a study plan in the C3 shape', function (): void {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/ai/study-plan', [])
        ->assertOk()
        ->assertJsonStructure(['data' => [
            'summary',
            'focusAreas',
            'steps' => [['kind', 'title', 'detail', 'href']],
            'source',
        ]])
        ->assertJsonPath('data.source', 'offline');
});

it('requires a signed-in student', function (): void {
    $this->getJson('/api/v1/ai/agents')->assertUnauthorized();
    $this->postJson('/api/v1/ai/study-plan', [])->assertUnauthorized();
});

it('rate-limits study plans with the tutor budget', function (): void {
    config(['ai.limits.tutor_per_minute' => 1]);
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/ai/study-plan', [])->assertOk();
    $this->postJson('/api/v1/ai/study-plan', [])->assertStatus(429);
});

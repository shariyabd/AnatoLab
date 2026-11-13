<?php

declare(strict_types=1);

use App\Models\User;
use Tests\Support\ExamFixture;

/*
| Another student's session is indistinguishable from one that does not exist.
*/

beforeEach(function (): void {
    $this->fixture = ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
    $this->owner = User::factory()->create();
    $this->id = $this->actingAs($this->owner)
        ->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam']))
        ->json('data.id');
    $this->actingAs(User::factory()->create());
});

it('404s every API endpoint for another student\'s session', function (string $method, string $suffix, array $body): void {
    $this->json($method, "/api/v1/assessments/{$this->id}{$suffix}", $body)->assertNotFound();
})->with([
    'show' => ['GET', '', []],
    'result' => ['GET', '/result', []],
    'submit' => ['POST', '/submit', []],
    'integrity' => ['POST', '/integrity', ['type' => 'tab_hidden']],
    'answer' => ['POST', '/answers', ['question_id' => 1, 'time_spent_ms' => 1, 'hint_used' => false]],
]);

it('404s the exam pages for another student\'s session', function (): void {
    $this->get("/exams/{$this->id}")->assertNotFound();
    $this->get("/exams/{$this->id}/result")->assertNotFound();
});

it('404s an id that is not a uuid at the router', function (): void {
    $this->getJson('/api/v1/assessments/12')->assertNotFound();
});

it('leaves the owner\'s session untouched', function (): void {
    $this->postJson("/api/v1/assessments/{$this->id}/submit")->assertNotFound();

    $this->actingAs($this->owner)
        ->getJson("/api/v1/assessments/{$this->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');
});

it('rejects guests', function (): void {
    auth()->logout();

    $this->getJson('/api/v1/assessments')->assertUnauthorized();
    $this->getJson("/api/v1/assessments/{$this->id}")->assertUnauthorized();
    $this->get('/exams')->assertRedirect('/login');
});

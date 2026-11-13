<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| A proctored exam's clock waits for the consent check: it is created with its
| time limit but no deadline, and POST …/begin starts the countdown.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    $this->fixture = ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
    $this->id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'timed' => true,
        'proctored' => true,
    ]))->json('data.id');
});

it('does not run the clock while the consent check is open', function (): void {
    $this->travel(20)->minutes();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.awaitingStart', true)
        ->assertJsonPath('data.expiresAt', null)
        ->assertJsonPath('data.remainingSeconds', 300);
});

it('starts the countdown on begin, from the full limit', function (): void {
    $this->travel(3)->minutes();

    $response = $this->postJson("/api/v1/assessments/{$this->id}/begin")
        ->assertOk()
        ->assertJsonPath('data.awaitingStart', false);

    expect($response->json('data.remainingSeconds'))->toBeGreaterThanOrEqual(299)->toBeLessThanOrEqual(300)
        ->and($response->json('data.expiresAt'))->not->toBeNull();

    $this->travel(100)->seconds();

    expect($this->getJson("/api/v1/assessments/{$this->id}")->json('data.remainingSeconds'))
        ->toBeGreaterThanOrEqual(199)
        ->toBeLessThanOrEqual(200);
});

it('is idempotent: a second begin does not restart the clock', function (): void {
    $this->postJson("/api/v1/assessments/{$this->id}/begin")->assertOk();
    $expires = AssessmentSession::query()->sole()->expires_at;

    $this->travel(90)->seconds();

    $this->postJson("/api/v1/assessments/{$this->id}/begin")->assertOk();

    expect(AssessmentSession::query()->sole()->expires_at->equalTo($expires))->toBeTrue()
        ->and($this->getJson("/api/v1/assessments/{$this->id}")->json('data.remainingSeconds'))
        ->toBeLessThanOrEqual(210);
});

it('starts the clock on the first answer if begin never arrived', function (): void {
    $question = $this->fixture->mcq[0];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertOk();

    expect(AssessmentSession::query()->sole()->expires_at)->not->toBeNull();
});

it('still expires once begun', function (): void {
    $this->postJson("/api/v1/assessments/{$this->id}/begin")->assertOk();
    $this->travel(400)->seconds();

    $this->getJson("/api/v1/assessments/{$this->id}")->assertJsonPath('data.status', 'expired');
});

it('refuses to begin a finished session', function (): void {
    $this->postJson("/api/v1/assessments/{$this->id}/submit")->assertOk();

    expect($this->postJson("/api/v1/assessments/{$this->id}/begin")->status())->toBeGreaterThanOrEqual(400);
});

it('hides another student\'s session', function (): void {
    $this->actingAs(User::factory()->create());

    $this->postJson("/api/v1/assessments/{$this->id}/begin")->assertNotFound();
});

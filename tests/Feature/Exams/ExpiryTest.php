<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| A timed session past its deadline is auto-submitted on its next access.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    $this->fixture = ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
    $this->id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'timed' => true,
    ]))->json('data.id');

    $question = $this->fixture->mcq[0];
    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertOk();
});

it('counts down', function (): void {
    $this->travel(100)->seconds();

    expect($this->getJson("/api/v1/assessments/{$this->id}")->json('data.remainingSeconds'))
        ->toBeGreaterThanOrEqual(199)
        ->toBeLessThanOrEqual(200);
});

it('still accepts an answer inside the grace window', function (): void {
    $this->travel(302)->seconds();
    $question = $this->fixture->mcq[1];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertOk();
});

it('auto-submits on the next answer after the deadline and refuses it', function (): void {
    $this->travel(400)->seconds();
    $question = $this->fixture->mcq[1];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertStatus(409);

    $session = AssessmentSession::query()->sole();

    expect($session->status->value)->toBe('expired')
        ->and($session->score)->toBe(1)
        ->and(Attempt::query()->count())->toBe(1);

    $this->getJson("/api/v1/assessments/{$this->id}/result")
        ->assertOk()
        ->assertJsonPath('data.score', 1)
        // Capped at the time limit, however late the next access came.
        ->assertJsonPath('data.durationSeconds', 300);
});

it('auto-submits when the session is read after the deadline', function (): void {
    $this->travel(1)->hours();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'expired')
        ->assertJsonPath('data.remainingSeconds', null);
});

it('sends an expired paper from the take page to its result', function (): void {
    $this->travel(1)->hours();

    $this->get("/exams/{$this->id}")->assertRedirect("/exams/{$this->id}/result");
    $this->get("/exams/{$this->id}/result")->assertOk();
});

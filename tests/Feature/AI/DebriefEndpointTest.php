<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Models\User;
use Tests\Support\ExamFixture;
use Tests\Support\RecordingProvider;

/*
| POST /api/v1/assessments/{id}/debrief — handover 18 C3 (W2-AI-GLUE).
|
| The Examiner reads the owner's finished session. 403 before submit, 404 for
| anyone else's session; the review list (and so every answer) stays out of it.
*/

beforeEach(function (): void {
    $this->fixture = ExamFixture::organ('heart', mcq: 4, spatial: 2, short: 1);
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
});

/**
 * Start an exam over the fixture and answer everything, right or wrong.
 */
function startAndAnswer(object $test, bool $right): string
{
    $session = $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam', 'question_count' => 7, 'timed' => false,
    ]))->assertCreated()->json('data');

    foreach ($session['questions'] as $question) {
        $model = collect($test->fixture->all())->firstWhere('id', (int) $question['id']);
        $body = $right ? $test->fixture->rightBody($model) : $test->fixture->wrongBody($model);

        $test->postJson("/api/v1/assessments/{$session['id']}/answers", ['question_id' => $question['id'], ...$body])
            ->assertOk();
    }

    return $session['id'];
}

it('debriefs a submitted session in the C3 shape', function (): void {
    $uuid = startAndAnswer($this, right: false);
    $this->postJson("/api/v1/assessments/{$uuid}/submit")->assertOk();

    $response = $this->postJson("/api/v1/assessments/{$uuid}/debrief")
        ->assertOk()
        ->assertJsonStructure(['data' => ['summary', 'strengths', 'focus', 'nextSteps', 'source']])
        ->assertJsonPath('data.source', 'offline');

    $data = $response->json('data');

    expect($data['summary'])->toBeString()->not->toBe('')
        ->and($data['focus'])->not->toBeEmpty();

    foreach ($data['nextSteps'] as $step) {
        expect($step)->toHaveKeys(['title', 'href'])
            ->and($step['href'])->toStartWith('/');
    }

    // The per-question review never reaches the debrief.
    foreach ($this->fixture->all() as $question) {
        expect($response->getContent())->not->toContain($question->explanation ?? '__none__');
    }
});

it('names strengths for a passed session', function (): void {
    $uuid = startAndAnswer($this, right: true);
    $this->postJson("/api/v1/assessments/{$uuid}/submit")->assertOk();

    $data = $this->postJson("/api/v1/assessments/{$uuid}/debrief")->assertOk()->json('data');

    expect($data['strengths'])->not->toBeEmpty();
});

it('refuses a debrief before the session is submitted', function (): void {
    $uuid = startAndAnswer($this, right: true);

    $this->postJson("/api/v1/assessments/{$uuid}/debrief")->assertForbidden();
});

it('hides another student\'s session', function (): void {
    $uuid = startAndAnswer($this, right: true);
    $this->postJson("/api/v1/assessments/{$uuid}/submit")->assertOk();

    $this->actingAs(User::factory()->create());

    $this->postJson("/api/v1/assessments/{$uuid}/debrief")->assertNotFound();
    $this->postJson('/api/v1/assessments/00000000-0000-4000-8000-000000000000/debrief')->assertNotFound();
    $this->postJson('/api/v1/assessments/not-a-uuid/debrief')->assertNotFound();
});

it('lets a model phrase the summary but only from aggregates', function (): void {
    $provider = RecordingProvider::answering('You did well on the heart; revisit the structures you missed first.');
    app()->instance(AIProviderInterface::class, $provider);

    $uuid = startAndAnswer($this, right: false);
    $this->postJson("/api/v1/assessments/{$uuid}/submit")->assertOk();

    $this->postJson("/api/v1/assessments/{$uuid}/debrief")->assertOk()->assertJsonPath('data.source', 'ai');

    foreach ($this->fixture->all() as $question) {
        expect($provider->prompt())->not->toContain($question->question);
    }
    expect($provider->prompt())->not->toContain('Right answer');
});

it('requires a signed-in student', function (): void {
    auth()->logout();

    $this->postJson('/api/v1/assessments/00000000-0000-4000-8000-000000000000/debrief')->assertUnauthorized();
});

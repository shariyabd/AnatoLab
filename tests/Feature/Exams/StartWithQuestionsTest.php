<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Exceptions\Assessment\NoQuestionsAvailableException;
use App\Models\Question;
use App\Models\User;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\SessionOptions;
use Tests\Support\ExamFixture;

/*
| startWithQuestions(): the seam AI practice (C3) builds sessions through.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->fixture = ExamFixture::organ('heart', mcq: 3, spatial: 0, short: 0);
    $this->service = app(AssessmentSessionService::class);
    $this->aiOptions = new SessionOptions(
        mode: AssessmentMode::Practice,
        scopeType: AssessmentScope::Ai,
        scopeSlug: 'heart',
        questionCount: 5,
    );
});

it('keeps the given order and drops duplicates', function (): void {
    [$a, $b, $c] = $this->fixture->mcq;

    $session = $this->service->startWithQuestions($this->student, [$c->id, $a->id, $c->id, (string) $b->id], $this->aiOptions);

    expect($session->answers()->pluck('question_id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($session->question_count)->toBe(3)
        ->and($session->scope_type)->toBe(AssessmentScope::Ai)
        ->and($session->title)->toBe('AI practice: Heart');
});

it('includes review questions generated for this student only', function (): void {
    $mine = Question::factory()->inReview()->generatedByAi()->for($this->fixture->organ)->create([
        'metadata' => ['generated_for_user_id' => $this->student->id],
    ]);
    $theirs = Question::factory()->inReview()->generatedByAi()->for($this->fixture->organ)->create([
        'metadata' => ['generated_for_user_id' => $this->student->id + 1000],
    ]);
    $draft = Question::factory()->for($this->fixture->organ)->create();

    $session = $this->service->startWithQuestions(
        $this->student,
        [$mine->id, $theirs->id, $draft->id, $this->fixture->mcq[0]->id],
        $this->aiOptions,
    );

    expect($session->answers()->pluck('question_id')->all())->toBe([$mine->id, $this->fixture->mcq[0]->id]);
});

it('serves and grades a session built from a list through the API', function (): void {
    $this->actingAs($this->student);
    $question = $this->fixture->mcq[1];
    $session = $this->service->startWithQuestions($this->student, [$question->id], $this->aiOptions);

    $this->getJson("/api/v1/assessments/{$session->uuid}")
        ->assertOk()
        ->assertJsonCount(1, 'data.questions');

    $this->postJson("/api/v1/assessments/{$session->uuid}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertJsonPath('data.feedback.wasCorrect', true);

    $this->getJson("/api/v1/assessments/{$session->uuid}/result")->assertForbidden();
    $this->postJson("/api/v1/assessments/{$session->uuid}/submit")->assertJsonPath('data.percent', 100);
});

it('throws when no id survives', function (): void {
    $draft = Question::factory()->for($this->fixture->organ)->create();

    $this->service->startWithQuestions($this->student, [$draft->id, 999_999], $this->aiOptions);
})->throws(NoQuestionsAvailableException::class);

it('exposes the Result publicly for the debrief', function (): void {
    $session = $this->service->startWithQuestions($this->student, [$this->fixture->mcq[0]->id], $this->aiOptions);
    $this->service->submit($this->student, $session);

    $result = $this->service->result($this->student, $session->refresh());

    expect($result->maxScore)->toBe(1)
        ->and($result->review)->toHaveCount(1)
        ->and($result->review[0]->yourAnswer)->toBeNull();
});

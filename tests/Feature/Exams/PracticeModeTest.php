<?php

declare(strict_types=1);

use App\Jobs\RecalculateMastery;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ExamFixture;

/*
| Practice mode: every answer is graded and recorded through the existing
| attempts pipeline the moment it arrives, and the verdict is revealed.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 3, spatial: 1, short: 1);
    $this->id = $this->postJson('/api/v1/assessments', ExamFixture::startBody())->json('data.id');
    $this->session = AssessmentSession::query()->sole();
});

it('records a correct MCQ answer as an attempt tied to the session and reveals the verdict', function (): void {
    Queue::fake();
    $question = $this->fixture->mcq[0];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 4_000,
        'hint_used' => false,
    ])->assertOk()
        ->assertExactJson(['data' => [
            'recorded' => true,
            'feedback' => [
                'wasCorrect' => true,
                'correctLabel' => 'Right answer 0',
                'correctStructureId' => null,
                'explanation' => 'Because of reason 0.',
            ],
        ]]);

    $attempt = Attempt::query()->sole();

    expect($attempt->is_correct)->toBeTrue()
        ->and($attempt->user_id)->toBe($this->student->id)
        ->and($attempt->getAttribute('assessment_session_id'))->toBe($this->session->id)
        ->and($attempt->time_spent_ms)->toBe(4_000);

    Queue::assertPushed(RecalculateMastery::class, 1);
});

it('names the structure on a missed spatial answer', function (): void {
    $question = $this->fixture->spatial[0];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->wrongBody($question),
        'time_spent_ms' => 1_000,
        'hint_used' => true,
    ])->assertOk()
        ->assertJsonPath('data.feedback.wasCorrect', false)
        ->assertJsonPath('data.feedback.correctStructureId', (string) $question->correct_structure_id)
        ->assertJsonPath('data.feedback.correctLabel', $this->fixture->structures[0]->name);

    expect(Attempt::query()->sole()->hint_used)->toBeTrue();
});

it('grades a short answer against its rubric', function (): void {
    $question = $this->fixture->short[0];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        'answer_text' => 'It is the aorta',
        'time_spent_ms' => 1_000,
        'hint_used' => false,
    ])->assertOk()
        ->assertJsonPath('data.feedback.wasCorrect', true)
        ->assertJsonPath('data.feedback.correctLabel', 'aorta');
});

it('does not record a second attempt when the same question is answered again', function (): void {
    $question = $this->fixture->mcq[0];
    $body = ['question_id' => $question->id, 'time_spent_ms' => 100, 'hint_used' => false];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [...$body, ...$this->fixture->wrongBody($question)])
        ->assertJsonPath('data.feedback.wasCorrect', false);

    // Now that the answer is known, re-sending it must not rewrite history.
    $this->postJson("/api/v1/assessments/{$this->id}/answers", [...$body, ...$this->fixture->rightBody($question)])
        ->assertOk()
        ->assertJsonPath('data.feedback.wasCorrect', false);

    expect(Attempt::query()->count())->toBe(1);
});

it('marks the question as answered in the session payload', function (): void {
    $question = $this->fixture->mcq[1];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
        'time_spent_ms' => 100,
        'hint_used' => false,
        'flagged' => true,
    ])->assertOk();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertOk()
        ->assertJsonPath("data.answers.{$question->id}.answered", true)
        ->assertJsonPath("data.answers.{$question->id}.flagged", true);
});

it('ships the authored hint in practice mode', function (): void {
    $this->fixture->mcq[0]->update(['metadata' => ['hint' => 'Think oxygenated.']]);

    $questions = collect($this->getJson("/api/v1/assessments/{$this->id}")->json('data.questions'));

    expect($questions->firstWhere('id', (string) $this->fixture->mcq[0]->id)['hint'])->toBe('Think oxygenated.');
});

it('refuses a question that is not in the session', function (): void {
    $stranger = ExamFixture::organ('brain', mcq: 1, spatial: 0, short: 0)->mcq[0];

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $stranger->id,
        'selected_option_id' => 1,
        'time_spent_ms' => 100,
        'hint_used' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors('question_id');

    expect(Attempt::query()->count())->toBe(0);
});

it('does not re-record practice answers on submit, and scores unanswered as wrong', function (): void {
    foreach ([$this->fixture->mcq[0], $this->fixture->mcq[1]] as $question) {
        $this->postJson("/api/v1/assessments/{$this->id}/answers", [
            'question_id' => $question->id,
            ...$this->fixture->rightBody($question),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    $this->postJson("/api/v1/assessments/{$this->id}/submit")
        ->assertOk()
        ->assertJsonPath('data.score', 2)
        ->assertJsonPath('data.maxScore', 5)
        ->assertJsonPath('data.percent', 40)
        ->assertJsonPath('data.passed', false)
        ->assertJsonPath('data.certificate', null);

    expect(Attempt::query()->count())->toBe(2);
});

<?php

declare(strict_types=1);

use App\Jobs\RecalculateMastery;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ExamFixture;

/*
| Exam mode: answers are stored and changeable, nothing is revealed, and the
| paper is graded through the attempts pipeline only on submit.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 3, spatial: 1, short: 1);
    $this->id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'timed' => true,
    ]))->json('data.id');
});

function examAnswer(object $test, int $questionId, array $selection, bool $flagged = false): Illuminate\Testing\TestResponse
{
    return $test->postJson("/api/v1/assessments/{$test->id}/answers", [
        'question_id' => $questionId,
        ...$selection,
        'time_spent_ms' => 2_000,
        'hint_used' => false,
        'flagged' => $flagged,
    ]);
}

it('stores an answer without revealing anything', function (): void {
    $question = $this->fixture->mcq[0];

    examAnswer($this, $question->id, $this->fixture->rightBody($question))
        ->assertOk()
        ->assertExactJson(['data' => ['recorded' => true]]);

    expect(Attempt::query()->count())->toBe(0);
});

it('lets an answer change before submit, and grades the last one', function (): void {
    $question = $this->fixture->mcq[0];

    examAnswer($this, $question->id, $this->fixture->rightBody($question));
    examAnswer($this, $question->id, $this->fixture->wrongBody($question));

    $review = collect($this->postJson("/api/v1/assessments/{$this->id}/submit")
        ->assertOk()
        ->assertJsonPath('data.score', 0)
        ->json('data.review'))->firstWhere('questionId', (string) $question->id);

    expect($review['wasCorrect'])->toBeFalse()
        ->and($review['yourAnswer'])->toBe('Wrong answer');
});

it('updates only the flag when no selection is sent', function (): void {
    $question = $this->fixture->mcq[0];

    examAnswer($this, $question->id, $this->fixture->rightBody($question));
    examAnswer($this, $question->id, [], flagged: true)->assertOk();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertJsonPath("data.answers.{$question->id}.answered", true)
        ->assertJsonPath("data.answers.{$question->id}.flagged", true);

    $this->postJson("/api/v1/assessments/{$this->id}/submit")->assertJsonPath('data.score', 1);
});

it('flags an unanswered question without marking it answered', function (): void {
    $question = $this->fixture->mcq[2];

    examAnswer($this, $question->id, [], flagged: true)->assertOk();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertJsonPath("data.answers.{$question->id}.answered", false)
        ->assertJsonPath("data.answers.{$question->id}.flagged", true);
});

it('refuses the result before submit with 403', function (): void {
    $this->getJson("/api/v1/assessments/{$this->id}/result")->assertForbidden();
});

it('grades the whole paper on submit through the attempts pipeline', function (): void {
    Queue::fake();

    foreach ($this->fixture->mcq as $question) {
        examAnswer($this, $question->id, $this->fixture->rightBody($question));
    }

    examAnswer($this, $this->fixture->spatial[0]->id, $this->fixture->wrongBody($this->fixture->spatial[0]));
    // The short-answer question is left unanswered.

    $response = $this->postJson("/api/v1/assessments/{$this->id}/submit")
        ->assertOk()
        ->assertJsonPath('data.id', $this->id)
        ->assertJsonPath('data.mode', 'exam')
        ->assertJsonPath('data.score', 3)
        ->assertJsonPath('data.maxScore', 5)
        ->assertJsonPath('data.percent', 60)
        ->assertJsonPath('data.passed', false)
        ->assertJsonPath('data.passMark', 70)
        ->assertJsonPath('data.byOrgan.0.slug', 'heart')
        ->assertJsonPath('data.byOrgan.0.correct', 3)
        ->assertJsonPath('data.byOrgan.0.total', 5)
        ->assertJsonPath('data.byOrgan.0.percent', 60)
        ->assertJsonPath('data.weakStructures.0.id', (string) $this->fixture->spatial[0]->correct_structure_id)
        ->assertJsonPath('data.weakStructures.0.organSlug', 'heart')
        ->assertJsonPath('data.weakStructures.0.missed', 1)
        ->assertJsonPath('data.integrity.eventCount', 0)
        ->assertJsonPath('data.integrity.flagged', false)
        ->assertJsonCount(5, 'data.review')
        ->assertJsonStructure(['data' => [
            'id', 'title', 'mode', 'score', 'maxScore', 'percent', 'passed', 'passMark', 'durationSeconds',
            'byOrgan' => [['slug', 'name', 'correct', 'total', 'percent']],
            'weakStructures' => [['id', 'name', 'organSlug', 'missed']],
            'integrity' => ['eventCount', 'byType', 'flagged'],
            'review' => [['questionId', 'question', 'type', 'yourAnswer', 'correctLabel', 'wasCorrect', 'explanation']],
            'certificate',
        ]]);

    $unanswered = collect($response->json('data.review'))
        ->firstWhere('questionId', (string) $this->fixture->short[0]->id);

    expect($unanswered['yourAnswer'])->toBeNull()
        ->and($unanswered['wasCorrect'])->toBeFalse()
        ->and($unanswered['correctLabel'])->toBe('aorta')
        // Unanswered questions write no attempt; answered ones write exactly one each.
        ->and(Attempt::query()->count())->toBe(4)
        ->and(Attempt::query()->where('assessment_session_id', AssessmentSession::query()->sole()->id)->count())->toBe(4)
        ->and(Attempt::query()->where('is_correct', true)->count())->toBe(3)
        ->and($response->getContent())->toContain('"byType":{}');

    // One recalculation for the whole paper, not one per answer.
    Queue::assertPushed(RecalculateMastery::class, 1);
});

it('is idempotent on submit and closes the session to further answers', function (): void {
    $question = $this->fixture->mcq[0];
    examAnswer($this, $question->id, $this->fixture->rightBody($question));

    $this->postJson("/api/v1/assessments/{$this->id}/submit")->assertOk()->assertJsonPath('data.score', 1);
    $this->postJson("/api/v1/assessments/{$this->id}/submit")->assertOk()->assertJsonPath('data.score', 1);

    examAnswer($this, $question->id, $this->fixture->wrongBody($question))->assertStatus(409);

    $this->getJson("/api/v1/assessments/{$this->id}/result")->assertOk()->assertJsonPath('data.score', 1);
    $this->getJson("/api/v1/assessments/{$this->id}")->assertOk()->assertJsonPath('data.status', 'submitted');

    expect(Attempt::query()->count())->toBe(1);
});

it('discards a selection that does not belong to the question', function (): void {
    $question = $this->fixture->mcq[0];
    $foreign = $this->fixture->right[$this->fixture->mcq[1]->id];

    examAnswer($this, $question->id, ['selected_option_id' => $foreign->id])->assertOk();

    $review = collect($this->postJson("/api/v1/assessments/{$this->id}/submit")
        ->assertJsonPath('data.score', 0)
        ->json('data.review'))->firstWhere('questionId', (string) $question->id);

    expect($review['yourAnswer'])->toBeNull();
});

it('never ships hints in exam mode', function (): void {
    $this->fixture->mcq[0]->update(['metadata' => ['hint' => 'Think oxygenated.']]);

    $questions = collect($this->getJson("/api/v1/assessments/{$this->id}")->json('data.questions'));

    expect($questions->pluck('hint')->filter()->all())->toBe([]);
});

it('passes at the pass mark', function (): void {
    foreach ([...$this->fixture->mcq, ...$this->fixture->spatial] as $question) {
        examAnswer($this, $question->id, $this->fixture->rightBody($question));
    }

    // 4 of 5 = 80% ≥ 70%. Fewer than ten questions, so no certificate.
    $this->postJson("/api/v1/assessments/{$this->id}/submit")
        ->assertJsonPath('data.percent', 80)
        ->assertJsonPath('data.passed', true)
        ->assertJsonPath('data.certificate', null);
});

it('keeps a flag when a later answer omits the field', function (): void {
    $question = $this->fixture->mcq[0];

    examAnswer($this, $question->id, [], flagged: true);

    $this->postJson("/api/v1/assessments/{$this->id}/answers", [
        'question_id' => $question->id,
        ...$this->fixture->rightBody($question),
    ])->assertOk();

    $this->getJson("/api/v1/assessments/{$this->id}")
        ->assertJsonPath("data.answers.{$question->id}.answered", true)
        ->assertJsonPath("data.answers.{$question->id}.flagged", true);
});

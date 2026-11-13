<?php

declare(strict_types=1);

use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| An exam's questions are also quiz questions. While the exam is open, no other
| endpoint may grade one of them: the quiz endpoint returns the answer key, so
| grading there would let a student sit the exam with the key beside them.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 10, spatial: 0, short: 0);
});

/** @return array<string, mixed> */
function quizBody(array $body): array
{
    return array_filter([
        'selectedOptionId' => $body['selected_option_id'] ?? null,
        'selectedStructureId' => $body['selected_structure_id'] ?? null,
        'answerText' => $body['answer_text'] ?? null,
    ], static fn (mixed $value): bool => $value !== null);
}

/** @return array<string, mixed> */
function openExam(object $test): array
{
    return $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 10,
        'timed' => true,
    ]))->assertCreated()->json('data');
}

it('refuses to grade a quiz answer for a question in an open exam, revealing nothing', function (): void {
    $session = openExam($this);
    $question = collect($this->fixture->all())->firstWhere('id', (int) $session['questions'][0]['id']);

    $response = $this->postJson('/api/v1/quizzes/heart/attempt', [
        'questionId' => $question->id,
        ...quizBody($this->fixture->wrongBody($question)),
    ])->assertStatus(409);

    expect($response->json())->not->toHaveKey('data')
        ->and($response->getContent())->not->toContain('correctOptionId')
        ->and(Attempt::query()->count())->toBe(0);
});

it('grades the question normally once the exam is submitted', function (): void {
    $session = openExam($this);
    $question = collect($this->fixture->all())->firstWhere('id', (int) $session['questions'][0]['id']);

    $this->postJson("/api/v1/assessments/{$session['id']}/submit")->assertOk();

    $this->postJson('/api/v1/quizzes/heart/attempt', [
        'questionId' => $question->id,
        ...quizBody($this->fixture->rightBody($question)),
    ])->assertOk()->assertJsonPath('data.isCorrect', true);
});

it('does not block another student', function (): void {
    $session = openExam($this);
    $question = collect($this->fixture->all())->firstWhere('id', (int) $session['questions'][0]['id']);

    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/quizzes/heart/attempt', [
        'questionId' => $question->id,
        ...quizBody($this->fixture->rightBody($question)),
    ])->assertOk();
});

it('stops blocking once the exam deadline has passed', function (): void {
    $session = openExam($this);
    $question = collect($this->fixture->all())->firstWhere('id', (int) $session['questions'][0]['id']);

    $this->travel(2)->hours();

    $this->postJson('/api/v1/quizzes/heart/attempt', [
        'questionId' => $question->id,
        ...quizBody($this->fixture->rightBody($question)),
    ])->assertOk();
});

it('always times an exam, whatever the client asks', function (): void {
    $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 10,
        'timed' => false,
    ]))->assertCreated();

    expect(AssessmentSession::query()->sole()->time_limit_seconds)->not->toBeNull();
});

it('never deals a new session a question another open exam holds, so both can be submitted', function (): void {
    $first = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 5,
        'timed' => true,
    ]))->assertCreated()->json('data');

    $second = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 5,
        'timed' => true,
    ]))->assertCreated()->json('data');

    $firstIds = collect($first['questions'])->pluck('id');
    $secondIds = collect($second['questions'])->pluck('id');

    expect($firstIds->intersect($secondIds))->toBeEmpty();

    $this->postJson("/api/v1/assessments/{$second['id']}/submit")->assertOk();
    $this->postJson("/api/v1/assessments/{$first['id']}/submit")->assertOk();
});

it('refuses a session in the reader\'s language when open exams hold every question', function (): void {
    openExam($this);

    $this->postJson('/locale', ['locale' => 'bn']);

    $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'practice',
        'question_count' => 10,
    ]))->assertStatus(422)
        ->assertJsonPath('message', 'এই পছন্দের জন্য এখনো কোনো প্রশ্ন নেই। অন্য কোনো অঙ্গ, তন্ত্র বা কাঠিন্য-স্তর বেছে নিন।');
});

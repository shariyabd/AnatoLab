<?php

declare(strict_types=1);

use App\Models\User;
use Tests\Support\ExamFixture;

/*
| Invariant 4 on the question paper: the Session payload — from the API and
| as the Exams/Take page prop — carries no correctness key of any kind, before
| or after answers are given.
*/

const SESSION_FORBIDDEN_KEYS = [
    'is_correct',
    'correct_structure_id',
    'correct_option_id',
    'correct_sequence',
    'correctLabel',
    'wasCorrect',
    'isCorrect',
    'correctStructureId',
    'correctOptionId',
    'explanation',
    'rubric',
    'was_correct',
];

function assertNoSessionKey(string $json): void
{
    foreach (SESSION_FORBIDDEN_KEYS as $key) {
        expect($json)->not->toContain('"'.$key.'"');
    }
}

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    $this->fixture = ExamFixture::organ('heart', mcq: 3, spatial: 2, short: 1);
});

it('keeps answer keys out of the Session in both modes, before and after answering', function (string $mode): void {
    $created = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => $mode,
        'question_count' => 6,
    ]))->assertCreated();

    assertNoSessionKey($created->getContent());
    expect($created->json())->toCarryNoAnswerKey();

    $id = $created->json('data.id');

    foreach ($this->fixture->all() as $question) {
        $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...$this->fixture->wrongBody($question),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    $shown = $this->getJson("/api/v1/assessments/{$id}")->assertOk();
    assertNoSessionKey($shown->getContent());
    expect($shown->json())->toCarryNoAnswerKey();

    $page = $this->get("/exams/{$id}")->assertOk();
    assertNoSessionKey(json_encode($page->viewData('page')['props']['session'], JSON_THROW_ON_ERROR));
})->with(['practice', 'exam']);

it('ships exactly the documented keys per question and option', function (): void {
    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 6]));

    foreach ($response->json('data.questions') as $question) {
        expect(array_keys($question))->toBe(['id', 'type', 'question', 'difficulty', 'organSlug', 'hint', 'options']);

        foreach ($question['options'] as $option) {
            expect(array_keys($option))->toBe(['id', 'label', 'value']);
        }
    }
});

it('keeps exam answers out of the history list', function (): void {
    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam']))->json('data.id');

    assertNoSessionKey($this->getJson('/api/v1/assessments')->getContent());
    expect($id)->toBeString();
});

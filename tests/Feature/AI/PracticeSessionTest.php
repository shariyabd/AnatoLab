<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\QuestionStatus;
use App\Models\AnatomicalStructure;
use App\Models\AssessmentSession;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use Tests\Support\ExamFixture;
use Tests\Support\RecordingProvider;

/*
| POST /api/v1/ai/practice — handover 18 C3 (W2-AI-GLUE).
|
| The Quizmaster writes questions for this student, the published bank tops
| the paper up if it came back short, and the result is a practice-mode
| assessment session of scope `ai` that the C2 endpoints can run.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();

    $this->heart = Organ::factory()->published()->create(['name' => 'Heart', 'slug' => 'heart']);

    $parts = [
        ['Left Ventricle', 'Ventriculus sinister', 'Pumps oxygenated blood into the aorta.', 'Lower left of the heart.'],
        ['Right Ventricle', 'Ventriculus dexter', 'Pumps deoxygenated blood to the lungs.', 'Lower right front of the heart.'],
        ['Left Atrium', 'Atrium sinistrum', 'Receives oxygenated blood from the lungs.', 'Upper left back of the heart.'],
        ['Right Atrium', 'Atrium dextrum', 'Receives deoxygenated blood from the body.', 'Upper right of the heart.'],
        ['Aorta', 'Aorta', 'Carries oxygenated blood to the body.', 'Arches over the top of the heart.'],
    ];

    $this->structures = collect($parts)->map(fn (array $part): AnatomicalStructure => AnatomicalStructure::factory()
        ->published()->for($this->heart)->create([
            'name' => $part[0], 'ta_term' => $part[1], 'function' => $part[2], 'location' => $part[3],
        ]));
});

/** @return list<int> */
function practiceQuestionIds(string $uuid): array
{
    return AssessmentSession::query()->where('uuid', $uuid)->firstOrFail()
        ->answers()->orderBy('position')->pluck('question_id')->map(fn ($id): int => (int) $id)->all();
}

it('starts an AI practice session from offline-generated questions', function (): void {
    $this->actingAs($this->student);

    $response = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 6])
        ->assertCreated()
        ->assertJsonStructure(['data' => ['sessionId', 'generated', 'source']])
        ->assertJsonPath('data.source', 'offline')
        ->assertJsonPath('data.generated', 6);

    $session = AssessmentSession::query()->where('uuid', $response->json('data.sessionId'))->firstOrFail();

    expect($session->user_id)->toBe($this->student->id)
        ->and($session->mode)->toBe(AssessmentMode::Practice)
        ->and($session->scope_type)->toBe(AssessmentScope::Ai)
        ->and($session->scope_slug)->toBe('heart')
        ->and($session->title)->toBe('AI practice: Heart')
        ->and($session->question_count)->toBe(6);

    $questions = Question::query()->whereKey(practiceQuestionIds($session->uuid))->get();

    expect($questions)->toHaveCount(6);

    foreach ($questions as $question) {
        expect($question->status)->toBe(QuestionStatus::Review)
            ->and($question->generated_by_ai)->toBeTrue()
            ->and($question->metadata['generated_for_user_id'])->toBe($this->student->id);
    }

    // The session runs through C2 like any other.
    $this->getJson("/api/v1/assessments/{$session->uuid}")
        ->assertOk()
        ->assertJsonPath('data.mode', 'practice')
        ->assertJsonCount(6, 'data.questions');
});

it('defaults to eight questions and titles the session after a focused structure', function (): void {
    $this->actingAs($this->student);
    $aorta = $this->structures->firstWhere('name', 'Aorta');

    $response = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'structure_id' => $aorta->id])
        ->assertCreated();

    $session = AssessmentSession::query()->where('uuid', $response->json('data.sessionId'))->firstOrFail();

    expect($session->title)->toBe('AI practice: Aorta')
        ->and($session->question_count)->toBe(8);
});

it('serves generated questions only to the student they were written for', function (): void {
    $this->actingAs($this->student);
    $mine = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->assertCreated();
    $myIds = practiceQuestionIds($mine->json('data.sessionId'));

    $other = User::factory()->create();
    $this->actingAs($other);
    $theirs = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->assertCreated();
    $theirIds = practiceQuestionIds($theirs->json('data.sessionId'));

    expect(array_intersect($myIds, $theirIds))->toBe([]);

    foreach (Question::query()->whereKey($theirIds)->get() as $question) {
        expect($question->metadata['generated_for_user_id'])->toBe($other->id);
    }

    // And the first student's session is not reachable by the second.
    $this->getJson('/api/v1/assessments/'.$mine->json('data.sessionId'))->assertNotFound();
});

it('tops up from the published bank when the Quizmaster comes back short', function (): void {
    // Two published structures: too few for the Quizmaster's distractors.
    $fixture = ExamFixture::organ('kidney', mcq: 6, spatial: 2, short: 1);
    $this->actingAs($this->student);

    $response = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'kidney', 'count' => 7])
        ->assertCreated()
        ->assertJsonPath('data.generated', 0)
        ->assertJsonPath('data.source', 'offline');

    $ids = practiceQuestionIds($response->json('data.sessionId'));
    $bank = array_map(fn (Question $question): int => $question->id, $fixture->all());

    expect($ids)->toHaveCount(7)
        ->and(array_diff($ids, $bank))->toBe([]);
});

it('tops up past the Quizmaster ceiling to the requested count', function (): void {
    config(['ai.agents.quizmaster.max_count' => 3]);
    $fixture = ExamFixture::organ('lungs', mcq: 5, spatial: 0, short: 0);
    foreach ($this->structures as $structure) {
        $structure->update(['organ_id' => $fixture->organ->id]);
    }
    $this->actingAs($this->student);

    $response = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'lungs', 'count' => 6])
        ->assertCreated()
        ->assertJsonPath('data.generated', 3);

    expect(practiceQuestionIds($response->json('data.sessionId')))->toHaveCount(6);
});

it('reports source ai when a model wrote questions', function (): void {
    $json = json_encode(['questions' => [[
        'stem' => 'Which chamber receives blood from the lungs?',
        'options' => ['Left Atrium', 'Right Atrium', 'Left Ventricle', 'Aorta'],
        'correct_index' => 0,
        'explanation' => 'The pulmonary veins drain into the left atrium.',
        'structure' => 'Left Atrium',
        'difficulty' => 1,
    ]]]);
    app()->instance(AIProviderInterface::class, RecordingProvider::answering("```json\n{$json}\n```"));
    $this->actingAs($this->student);

    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])
        ->assertCreated()
        ->assertJsonPath('data.source', 'ai')
        ->assertJsonPath('data.generated', 5);
});

it('falls back to offline questions when the provider fails', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::failing());
    $this->actingAs($this->student);

    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])
        ->assertCreated()
        ->assertJsonPath('data.source', 'offline')
        ->assertJsonPath('data.generated', 5);
});

it('never puts an answer key in the practice session JSON', function (): void {
    $this->actingAs($this->student);
    $uuid = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])
        ->assertCreated()
        ->json('data.sessionId');

    $raw = $this->getJson("/api/v1/assessments/{$uuid}")->assertOk()->getContent();

    foreach (['is_correct', 'isCorrect', 'correct_structure_id', 'correctStructureId', 'correct_option_id', 'correctOptionId', 'correct_sequence', 'correctLabel', 'wasCorrect', 'explanation'] as $key) {
        expect($raw)->not->toContain("\"{$key}\"");
    }

    // Nor does the start response itself.
    $start = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->getContent();
    expect(array_keys(json_decode($start, true)['data']))->toBe(['sessionId', 'generated', 'source']);
});

it('validates the body', function (): void {
    $this->actingAs($this->student);
    $draft = Organ::factory()->create(['slug' => 'draft-organ']);
    $foreign = AnatomicalStructure::factory()->published()->for($draft)->create();

    $this->postJson('/api/v1/ai/practice', [])->assertUnprocessable()->assertJsonValidationErrors('organ_slug');
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'nope'])->assertJsonValidationErrors('organ_slug');
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'draft-organ'])->assertJsonValidationErrors('organ_slug');
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 4])->assertJsonValidationErrors('count');
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 16])->assertJsonValidationErrors('count');
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'structure_id' => $foreign->id])
        ->assertJsonValidationErrors('structure_id');
});

it('returns 422 when the organ has nothing to practise', function (): void {
    Organ::factory()->published()->create(['slug' => 'empty']);
    $this->actingAs($this->student);

    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'empty'])->assertUnprocessable();
    expect(AssessmentSession::query()->count())->toBe(0);
});

it('requires a signed-in student and shares the tutor rate limit', function (): void {
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart'])->assertUnauthorized();

    config(['ai.limits.tutor_per_minute' => 1]);
    $this->actingAs($this->student);

    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->assertCreated();
    $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->assertStatus(429);
});

it('grades a generated question through the C2 answer endpoint', function (): void {
    $this->actingAs($this->student);
    $uuid = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])->json('data.sessionId');

    $first = $this->getJson("/api/v1/assessments/{$uuid}")->json('data.questions.0');
    $correct = Question::query()->with('options')->findOrFail((int) $first['id'])
        ->options->firstWhere('is_correct', true);

    $this->postJson("/api/v1/assessments/{$uuid}/answers", [
        'question_id' => $first['id'],
        'selected_option_id' => $correct->id,
    ])->assertOk()->assertJsonPath('data.feedback.wasCorrect', true);
});

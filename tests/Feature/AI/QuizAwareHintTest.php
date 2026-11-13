<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Tests\Support\RecordingProvider;

/*
| Quiz-aware hints — handover 18 C3.
|
| `hint` takes an optional question id. Only the stem and the option labels
| reach the prompt: never which option is right, the explanation, the rubric,
| or a spatial question's target (invariant 4).
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->target = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Hiddentarget Chamber']);

    $this->mcq = Question::factory()->published()->for($this->heart)->create([
        'question' => 'Which vessel leaves the left ventricle?',
        'explanation' => 'SECRET-EXPLANATION the aorta is the answer',
        'metadata' => ['hint' => 'Think about the biggest artery.'],
    ]);

    foreach (['Aorta' => true, 'Pulmonary trunk' => false, 'Vena cava' => false, 'Coronary sinus' => false] as $label => $correct) {
        QuestionOption::factory()->for($this->mcq)->create([
            'label' => $label,
            'value' => strtolower(str_replace(' ', '-', $label)),
            'is_correct' => $correct,
        ]);
    }

    $this->provider = RecordingProvider::answering('Look at which chamber pumps to the body.');
});

it('sends the stem and every option label, and nothing that marks the answer', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $this->mcq->getKey()])
        ->assertOk()
        ->assertJsonPath('data.source', 'ai');

    $prompt = $this->provider->prompt();

    expect($prompt)
        ->toContain('Which vessel leaves the left ventricle?')
        ->toContain('- Aorta')
        ->toContain('- Pulmonary trunk')
        ->toContain('- Coronary sinus')
        // Grounded on the question's organ although nothing was selected.
        ->toContain("Current organ:\nHeart")
        ->not->toContain('SECRET-EXPLANATION')
        ->not->toContain('is_correct')
        ->not->toContain('(correct)')
        // The authored hint is client-visible, but the prompt contract is
        // stem and labels only.
        ->not->toContain('Think about the biggest artery.');
});

it('never names a spatial question\'s target structure', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $spatial = Question::factory()->published()->spatial($this->target)->create([
        'question' => 'Click the chamber that pumps blood to the whole body.',
        'explanation' => 'SECRET-EXPLANATION',
    ]);

    $this->postJson('/api/v1/ai/tutor/hint', ['questionId' => $spatial->getKey()])->assertOk();

    expect($this->provider->prompt())
        ->toContain('Click the chamber that pumps blood to the whole body.')
        ->not->toContain('Hiddentarget Chamber')
        ->not->toContain('SECRET-EXPLANATION');
});

it('never sends a short-answer rubric', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $short = Question::factory()->published()->for($this->heart)->shortAnswer(['rubricsecretword'])->create([
        'question' => 'Name the valve between the left chambers.',
    ]);

    $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $short->getKey()])->assertOk();

    expect($this->provider->prompt())
        ->toContain('Name the valve between the left chambers.')
        ->not->toContain('rubricsecretword');
});

it('ignores a question the student may not see', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $draft = Question::factory()->for($this->heart)->create(['question' => 'An unpublished draft stem?']);
    $someoneElses = Question::factory()->inReview()->generatedByAi()->for($this->heart)->create([
        'question' => 'Somebody else\'s practice stem?',
        'metadata' => ['generated_for_user_id' => User::factory()->create()->getKey()],
    ]);

    foreach ([$draft, $someoneElses] as $hidden) {
        $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $hidden->getKey()])->assertOk();

        expect($this->provider->prompt())->not->toContain($hidden->question);
    }
});

it('hints on the student\'s own AI practice question awaiting review', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $mine = Question::factory()->inReview()->generatedByAi()->for($this->heart)->create([
        'question' => 'My own practice stem about the heart?',
        'metadata' => ['generated_for_user_id' => $this->student->getKey()],
    ]);

    $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $mine->getKey()])->assertOk();

    expect($this->provider->prompt())->toContain('My own practice stem about the heart?');
});

it('gives an offline strategy hint that does not reveal the answer', function (): void {
    $response = $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $this->mcq->getKey()])
        ->assertOk()
        ->assertJsonPath('data.source', 'offline')
        // A quiz hint cites nothing: a retrieved passage could state the answer.
        ->assertJsonPath('data.sources', []);

    $answer = $response->json('data.answer');

    expect($answer)
        ->toContain('**Hint:** Think about the biggest artery.')
        ->toContain('For each option')
        ->not->toContain('SECRET-EXPLANATION')
        ->not->toContain('Aorta');

    // The reply's own `answer` key is the tutor's text, so the shared
    // toCarryNoAnswerKey() expectation does not fit; assert the key names.
    expect(json_encode($response->json(), JSON_THROW_ON_ERROR))
        ->not->toContain('is_correct')
        ->not->toContain('isCorrect')
        ->not->toContain('correctOptionId')
        ->not->toContain('correct_option_id');
});

it('validates the question id', function (): void {
    $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => 'abc'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('question_id');
});

it('gives no question-aware hint for a question in an exam the student has open', function (): void {
    app()->instance(AIProviderInterface::class, $this->provider);

    $exam = App\Models\AssessmentSession::query()->forceCreate([
        'uuid' => (string) Illuminate\Support\Str::uuid(),
        'user_id' => $this->student->getKey(),
        'mode' => App\Enums\AssessmentMode::Exam,
        'scope_type' => App\Enums\AssessmentScope::Organ,
        'scope_slug' => 'heart',
        'title' => 'Heart exam',
        'question_count' => 1,
        'pass_mark' => 70,
        'time_limit_seconds' => 90,
        'proctored' => false,
        'status' => App\Enums\AssessmentStatus::InProgress,
        'started_at' => now(),
        'expires_at' => now()->addSeconds(90),
    ]);
    $exam->answers()->create(['question_id' => $this->mcq->getKey(), 'position' => 1]);

    $this->postJson('/api/v1/ai/tutor/hint', ['question_id' => $this->mcq->getKey()])->assertOk();

    expect($this->provider->prompt())
        ->not->toContain('Which vessel leaves the left ventricle?')
        ->not->toContain('- Pulmonary trunk');
});

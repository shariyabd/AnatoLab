<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\LearningMastery;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\AI\AIContextBuilder;
use Tests\Support\RecordingProvider;

/*
| Personalisation — handover 18, W2-AI-BE item 1.
|
| AIContextBuilder reads recent mix-ups from `attempts` and weak body systems
| from `learning_mastery`. Mix-ups are the structure the student *picked*, never
| the one the question wanted (invariant 4).
*/

beforeEach(function (): void {
    $this->builder = app(AIContextBuilder::class);
    $this->student = User::factory()->create();

    $this->system = BodySystem::factory()->create(['slug' => 'cardiovascular']);
    $this->heart = Organ::factory()->published()->for($this->system)->create(['name' => 'Heart', 'slug' => 'heart']);
    $this->target = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Left Ventricle']);
    $this->confused = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Right Atrium']);
    $this->question = Question::factory()->published()->spatial($this->target)->create();
});

function personalisationWrongPick(User $user, Question $question, AnatomicalStructure $picked): Attempt
{
    return Attempt::factory()->create([
        'user_id' => $user->getKey(),
        'question_id' => $question->getKey(),
        'selected_structure_id' => $picked->getKey(),
        'is_correct' => false,
    ]);
}

it('names the structures the student picked by mistake, never the right answer', function (): void {
    personalisationWrongPick($this->student, $this->question, $this->confused);

    $mistakes = $this->builder->recentMistakesFor($this->student, $this->heart);

    expect($mistakes)->toBe(['Right Atrium'])
        ->not->toContain('Left Ventricle');
});

it('lists each confusion once, most recent first, and ignores correct answers', function (): void {
    $other = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Aorta']);

    personalisationWrongPick($this->student, $this->question, $this->confused);
    personalisationWrongPick($this->student, $this->question, $this->confused);
    personalisationWrongPick($this->student, $this->question, $other);

    Attempt::factory()->correct()->create([
        'user_id' => $this->student->getKey(),
        'question_id' => $this->question->getKey(),
        'selected_structure_id' => $this->target->getKey(),
    ]);

    expect($this->builder->recentMistakesFor($this->student, $this->heart))->toBe(['Aorta', 'Right Atrium']);
});

it('scopes mistakes to the organ on screen and to this student', function (): void {
    $kidney = Organ::factory()->published()->create();
    $cortex = AnatomicalStructure::factory()->published()->for($kidney)->create(['name' => 'Renal Cortex']);

    personalisationWrongPick($this->student, $this->question, $cortex);
    personalisationWrongPick(User::factory()->create(), $this->question, $this->confused);

    expect($this->builder->recentMistakesFor($this->student, $this->heart))->toBe([])
        ->and($this->builder->recentMistakesFor($this->student))->toBe(['Renal Cortex']);
});

it('skips structures an editor has unpublished', function (): void {
    $this->confused->update(['is_published' => false]);
    personalisationWrongPick($this->student, $this->question, $this->confused);

    expect($this->builder->recentMistakesFor($this->student, $this->heart))->toBe([]);
});

it('reports attempted body systems below target, weakest first', function (): void {
    $respiratory = BodySystem::factory()->create(['slug' => 'respiratory']);
    $nervous = BodySystem::factory()->create(['slug' => 'nervous']);
    $untouched = BodySystem::factory()->create(['slug' => 'digestive']);

    LearningMastery::factory()->for($this->student)->forTopic(TopicType::System, $this->system->id)
        ->scoring(45)->create(['attempts' => 4]);
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::System, $respiratory->id)
        ->scoring(20)->create(['attempts' => 3]);
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::System, $nervous->id)
        ->scoring(90)->create(['attempts' => 5]);
    // Zero attempts: unknown, not weak.
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::System, $untouched->id)
        ->scoring(0)->create(['attempts' => 0]);

    expect($this->builder->masteryGapsFor($this->student))->toBe(['respiratory', 'cardiovascular']);
});

it('puts both into the prompt the provider receives', function (): void {
    personalisationWrongPick($this->student, $this->question, $this->confused);
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::System, $this->system->id)
        ->scoring(30)->create(['attempts' => 2]);

    $provider = RecordingProvider::answering('Compare the two chambers.');
    app()->instance(AIProviderInterface::class, $provider);

    $this->actingAs($this->student)->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'How do I tell the chambers apart?',
        'structureId' => $this->target->getKey(),
    ])->assertOk();

    expect($provider->prompt())
        ->toContain("Recently confused structures:\nRight Atrium")
        ->toContain("Topics this student is weaker on:\ncardiovascular");
});

it('mentions a recent mix-up in an offline answer', function (): void {
    personalisationWrongPick($this->student, $this->question, $this->confused);

    $answer = $this->actingAs($this->student)->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'What does it do?',
        'structureId' => $this->target->getKey(),
    ])->assertOk()->json('data.answer');

    expect($answer)->toContain('**Right Atrium**');
});

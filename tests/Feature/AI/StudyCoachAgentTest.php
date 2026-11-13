<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Agents\StudyCoachAgent;
use App\Services\AI\Agents\StudyStep;
use Tests\Support\RecordingProvider;

/*
| Study Coach — handover 18 §2.5, C3 study-plan shape.
|
| Focus areas and steps come from learning_mastery, lessons and
| RecommendationService; every href is a real route. A model only phrases the
| summary; offline it is templated.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->kidneys = Organ::factory()->published()->create(['slug' => 'kidneys', 'name' => 'Kidneys']);

    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Left Ventricle']);
    $this->atrium = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Right Atrium']);

    $this->lesson = Lesson::factory()->published()->for($this->heart)->create([
        'slug' => 'blood-circulation',
        'title' => 'Blood circulation',
    ]);
});

function coachMasteryRow(User $user, TopicType $type, int $id, float $score, int $attempts = 4, int $correct = 1): void
{
    LearningMastery::factory()->for($user)->forTopic($type, $id)->scoring($score)->create([
        'attempts' => $attempts,
        'correct_attempts' => $correct,
    ]);
}

it('plans a first session for a student with no history', function (): void {
    $plan = app(StudyCoachAgent::class)->plan($this->student);

    $kinds = array_map(fn (StudyStep $step): string => $step->kind, $plan->steps);

    expect($plan->focusAreas)->toBe([])
        ->and($plan->source)->toBe('offline')
        ->and($plan->summary)->toContain('just getting started')
        ->and($kinds)->toContain(StudyStep::KIND_EXPLORE)
        ->and($plan->steps[count($plan->steps) - 1]->href)->toBe('/exams');
});

it('focuses on the weakest structures and links to them', function (): void {
    coachMasteryRow($this->student, TopicType::Structure, $this->ventricle->id, 22.5, attempts: 4, correct: 1);
    coachMasteryRow($this->student, TopicType::Structure, $this->atrium->id, 55, attempts: 2, correct: 1);
    coachMasteryRow($this->student, TopicType::Structure, AnatomicalStructure::factory()->published()->for($this->heart)->create()->id, 95);

    $plan = app(StudyCoachAgent::class)->plan($this->student);

    expect($plan->focusAreas)->toHaveCount(2)
        ->and($plan->focusAreas[0]->name)->toBe('Left Ventricle')
        ->and($plan->focusAreas[0]->organSlug)->toBe('heart')
        ->and($plan->focusAreas[0]->structureId)->toBe($this->ventricle->id)
        ->and($plan->focusAreas[0]->masteryPercent)->toBe(23)
        ->and($plan->focusAreas[0]->reason)->toContain('1 of 4');

    $hrefs = array_map(fn (StudyStep $step): string => $step->href, $plan->steps);

    expect($hrefs)->toContain('/lessons/blood-circulation')
        ->toContain("/explore/heart?structure={$this->ventricle->id}")
        ->toContain('/review')
        ->toContain('/exams')
        ->and($plan->summary)->toContain('Left Ventricle')
        ->toContain('23%');
});

it('adds weak organs that no weak structure already covers', function (): void {
    coachMasteryRow($this->student, TopicType::Structure, $this->ventricle->id, 30);
    coachMasteryRow($this->student, TopicType::Organ, $this->heart->id, 30);
    coachMasteryRow($this->student, TopicType::Organ, $this->kidneys->id, 40);

    $plan = app(StudyCoachAgent::class)->plan($this->student);

    expect(array_map(fn ($area): string => $area->name, $plan->focusAreas))->toBe(['Left Ventricle', 'Kidneys'])
        ->and($plan->focusAreas[1]->structureId)->toBeNull();
});

it('only links published structures', function (): void {
    $this->atrium->update(['is_published' => false]);
    coachMasteryRow($this->student, TopicType::Structure, $this->atrium->id, 10);

    $plan = app(StudyCoachAgent::class)->plan($this->student);

    expect($plan->focusAreas)->toBe([]);
});

it('lets a real model phrase the summary from the plan\'s facts', function (): void {
    coachMasteryRow($this->student, TopicType::Structure, $this->ventricle->id, 20);

    $provider = RecordingProvider::answering('Your left ventricle needs attention, so start with the circulation lesson.');
    app()->instance(AIProviderInterface::class, $provider);

    $plan = app(StudyCoachAgent::class)->plan($this->student);

    expect($plan->source)->toBe('ai')
        ->and($plan->summary)->toBe('Your left ventricle needs attention, so start with the circulation lesson.')
        ->and($provider->prompt())->toContain('Weak area: Left Ventricle (20% mastery)')
        ->toContain('Step 1: Blood circulation.');
});

it('keeps the templated summary when the model misbehaves or fails', function (): void {
    coachMasteryRow($this->student, TopicType::Structure, $this->ventricle->id, 20);

    app()->instance(AIProviderInterface::class, RecordingProvider::answering('As your doctor, I diagnose you with weak recall.'));
    $unsafe = app(StudyCoachAgent::class)->plan($this->student);

    app()->instance(AIProviderInterface::class, RecordingProvider::failing());
    $failed = app(StudyCoachAgent::class)->plan($this->student);

    expect($unsafe->source)->toBe('offline')
        ->and($unsafe->summary)->toContain('Your weakest area right now is the Left Ventricle')
        ->and($failed->source)->toBe('offline')
        ->and($failed->steps)->not->toBeEmpty();
});

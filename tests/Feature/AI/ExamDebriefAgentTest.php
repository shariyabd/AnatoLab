<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Agents\ExamDebriefAgent;
use Tests\Support\RecordingProvider;

/*
| Examiner — handover 18 §2.5, C3 debrief shape.
|
| Built from a C2 `Result` array. Uses aggregates only (never the per-question
| review list), and links only to published structures and lessons.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs', 'name' => 'Lungs']);

    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Left Ventricle']);
    $this->alveoli = AnatomicalStructure::factory()->published()->for($this->lungs)->create(['name' => 'Alveoli']);
    $this->hidden = AnatomicalStructure::factory()->for($this->lungs)->create(['name' => 'Unpublished Part']);

    Lesson::factory()->published()->for($this->lungs)->create(['slug' => 'breathing-and-gas-exchange', 'title' => 'Breathing and gas exchange']);

    $this->result = [
        'id' => 'b9f1c2d4-0000-4000-8000-000000000001',
        'title' => 'Heart and lungs exam',
        'mode' => 'exam',
        'score' => 11,
        'maxScore' => 20,
        'percent' => 55,
        'passed' => false,
        'passMark' => 70,
        'durationSeconds' => 900,
        'byOrgan' => [
            ['slug' => 'heart', 'name' => 'Heart', 'correct' => 9, 'total' => 10, 'percent' => 90],
            ['slug' => 'lungs', 'name' => 'Lungs', 'correct' => 2, 'total' => 10, 'percent' => 20],
        ],
        'weakStructures' => [
            ['id' => $this->alveoli->id, 'name' => 'Alveoli', 'organSlug' => 'lungs', 'missed' => 3],
            ['id' => $this->hidden->id, 'name' => 'Unpublished Part', 'organSlug' => 'lungs', 'missed' => 1],
        ],
        'integrity' => ['eventCount' => 4, 'byType' => ['tab_hidden' => 4], 'flagged' => true],
        'review' => [
            ['questionId' => 1, 'question' => 'Where does gas exchange happen?', 'type' => 'mcq', 'yourAnswer' => 'Trachea', 'correctLabel' => 'SECRET-CORRECT-LABEL', 'wasCorrect' => false, 'explanation' => 'SECRET-EXPLANATION'],
        ],
        'certificate' => null,
    ];
});

it('debriefs a failed exam from the result aggregates', function (): void {
    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, $this->result);

    expect($debrief->source)->toBe('offline')
        ->and($debrief->summary)
        ->toContain('You scored 55% on Heart and lungs exam, 15 percentage points short of the 70% pass mark.')
        ->toContain('strongest area was the Heart (90%)')
        ->toContain('Start with the Alveoli')
        ->toContain('4 integrity events')
        ->and($debrief->strengths)->toBe(['Heart: 9 of 10 correct (90%)'])
        ->and($debrief->focus)->toContain('Alveoli: missed 3 times')
        ->toContain('Lungs: 2 of 10 correct (20%)');
});

it('links only to real, published places', function (): void {
    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, $this->result);

    $hrefs = array_column($debrief->nextSteps, 'href');

    expect($hrefs)->toContain("/explore/lungs?structure={$this->alveoli->id}")
        ->toContain('/lessons/breathing-and-gas-exchange')
        ->toContain('/review')
        ->toContain('/exams')
        ->and(implode(' ', $hrefs))->not->toContain((string) "structure={$this->hidden->id}");

    foreach ($debrief->nextSteps as $step) {
        expect($step)->toHaveKeys(['title', 'href'])
            ->and($step['href'])->toStartWith('/');
    }
});

it('celebrates a pass with nothing weak', function (): void {
    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, [
        'title' => 'Heart practice',
        'percent' => 92,
        'passed' => true,
        'passMark' => 70,
        'byOrgan' => [['slug' => 'heart', 'name' => 'Heart', 'correct' => 11, 'total' => 12, 'percent' => 92]],
        'weakStructures' => [],
        'integrity' => ['eventCount' => 0, 'flagged' => false],
    ]);

    expect($debrief->summary)->toContain('You passed Heart practice with 92%')
        ->not->toContain('integrity')
        ->and($debrief->focus)->toBe([])
        ->and(array_column($debrief->nextSteps, 'href'))->toBe(['/exams']);
});

it('survives a sparse or malformed payload', function (): void {
    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, ['byOrgan' => 'nonsense', 'weakStructures' => [42]]);

    expect($debrief->summary)->not->toBe('')
        ->and($debrief->nextSteps)->not->toBeEmpty();
});

it('hands a model aggregates only, never the answer review', function (): void {
    $provider = RecordingProvider::answering('Strong heart work; now give the lungs some time.');
    app()->instance(AIProviderInterface::class, $provider);

    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, $this->result);

    expect($debrief->source)->toBe('ai')
        ->and($debrief->summary)->toBe('Strong heart work; now give the lungs some time.')
        ->and($provider->prompt())
        ->toContain('Score 55%')
        ->toContain('Focus: Alveoli: missed 3 times')
        ->not->toContain('SECRET-CORRECT-LABEL')
        ->not->toContain('SECRET-EXPLANATION')
        ->not->toContain('Where does gas exchange happen?');
});

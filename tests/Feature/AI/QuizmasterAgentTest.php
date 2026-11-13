<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\AI\Agents\QuizBatch;
use App\Services\AI\Agents\QuizmasterAgent;
use Tests\Support\RecordingProvider;

/*
| Quizmaster — handover 18 §2.5, C3.
|
| Offline (AI_PROVIDER=null) every question is written from the database with
| sibling-structure distractors, deterministically per seed. With a real
| provider the model's JSON is validated hard and invalid items are dropped.
| Everything is stored for review, tagged for the student it was written for.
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

    $lungs = Organ::factory()->published()->create(['name' => 'Lungs']);

    foreach (['Trachea', 'Left Bronchus', 'Alveoli', 'Pleura'] as $name) {
        AnatomicalStructure::factory()->published()->for($lungs)->create(['name' => $name]);
    }

    $this->agent = app(QuizmasterAgent::class);
});

it('writes offline multiple-choice questions with exactly one correct option', function (): void {
    $batch = $this->agent->generateBatch($this->student, $this->heart, null, 6, seed: 42);

    expect($batch->source)->toBe(QuizBatch::SOURCE_OFFLINE)
        ->and($batch->questionIds)->toHaveCount(6);

    $questions = Question::query()->whereKey($batch->questionIds)->with('options')->get();

    foreach ($questions as $question) {
        $labels = $question->options->pluck('label')->all();

        expect($question->type)->toBe(QuestionType::Mcq)
            ->and($question->status)->toBe(QuestionStatus::Review)
            ->and($question->generated_by_ai)->toBeTrue()
            ->and($question->organ_id)->toBe($this->heart->id)
            ->and($question->metadata['generated_for_user_id'])->toBe($this->student->id)
            ->and($question->options)->toHaveCount(4)
            ->and($question->options->where('is_correct', true))->toHaveCount(1)
            ->and(array_unique(array_map('strtolower', $labels)))->toHaveCount(4)
            ->and(mb_strlen($question->question))->toBeGreaterThan(12)
            ->and($question->correct_structure_id)->not->toBeNull();

        // The stem never gives the right option away.
        $correct = $question->options->firstWhere('is_correct', true)->label;
        expect(str_contains(mb_strtolower($question->question), mb_strtolower($correct)))->toBeFalse();
    }

    // No two stems alike.
    expect($questions->pluck('question')->unique())->toHaveCount(6);
});

it('uses sibling structures as distractors', function (): void {
    $ids = $this->agent->generate($this->student, $this->heart, null, 10, seed: 7);
    $names = $this->structures->pluck('name')->all();

    $named = Question::query()->whereKey($ids)->with('options')->get()
        ->filter(fn (Question $question): bool => in_array($question->metadata['template'], ['function', 'location', 'ta_term'], true));

    expect($named)->not->toBeEmpty();

    foreach ($named as $question) {
        foreach ($question->options as $option) {
            expect($names)->toContain($option->label);
        }
    }
});

it('is deterministic per seed', function (): void {
    $snapshot = function (array $ids): array {
        return Question::query()->whereKey($ids)->orderBy('id')->with('options')->get()
            ->map(fn (Question $question): array => [
                $question->question,
                $question->options->pluck('label')->all(),
                $question->options->search(fn ($option): bool => $option->is_correct),
            ])->all();
    };

    $first = $snapshot($this->agent->generate($this->student, $this->heart, null, 5, seed: 99));
    $again = $snapshot($this->agent->generate($this->student, $this->heart, null, 5, seed: 99));
    $other = $snapshot($this->agent->generate($this->student, $this->heart, null, 5, seed: 100));

    expect($again)->toBe($first)
        ->and($other)->not->toBe($first);
});

it('focuses on one structure when asked', function (): void {
    $focus = $this->structures->firstWhere('name', 'Left Atrium');

    $ids = $this->agent->generate($this->student, $this->heart, $focus, 3, seed: 1);

    expect(Question::query()->whereKey($ids)->pluck('correct_structure_id')->unique()->all())->toBe([$focus->id]);
});

it('does not repeat a published bank question', function (): void {
    Question::factory()->published()->for($this->heart)->create(['question' => 'What is the main job of the Aorta?']);

    $ids = $this->agent->generate($this->student, $this->heart, $this->structures->firstWhere('name', 'Aorta'), 5, seed: 3);

    expect(Question::query()->whereKey($ids)->pluck('question')->all())->not->toContain('What is the main job of the Aorta?');
});

it('writes nothing for an organ with too few structures to make distractors', function (): void {
    $tiny = Organ::factory()->published()->create();
    AnatomicalStructure::factory()->published()->for($tiny)->count(2)->create();

    expect($this->agent->generate($this->student, $tiny, null, 5, seed: 1))->toBe([]);
});

it('keeps only valid model-written items and tops up from the database', function (): void {
    $valid = ['stem' => 'Which chamber receives blood from the lungs?', 'options' => ['Left Atrium', 'Right Atrium', 'Aorta', 'Right Ventricle'], 'correct_index' => 0, 'explanation' => 'The pulmonary veins drain into the left atrium.', 'structure' => 'Left Atrium'];

    $json = json_encode(['questions' => [
        $valid,
        // Three options.
        ['stem' => 'Which vessel carries blood to the body?', 'options' => ['Aorta', 'Vena cava', 'Trachea'], 'correct_index' => 0],
        // Duplicate options.
        ['stem' => 'Which chamber pumps blood to the lungs?', 'options' => ['Right Ventricle', 'right ventricle', 'Aorta', 'Left Atrium'], 'correct_index' => 0],
        // Two correct.
        ['question' => 'Which of these is a heart chamber here?', 'options' => [['label' => 'Left Atrium', 'correct' => true], ['label' => 'Right Atrium', 'correct' => true], ['label' => 'Aorta'], ['label' => 'Trachea']]],
        // Index out of range.
        ['stem' => 'Which structure arches over the heart?', 'options' => ['Aorta', 'Left Atrium', 'Right Atrium', 'Trachea'], 'correct_index' => 4],
        // Stem too short.
        ['stem' => 'Aorta?', 'options' => ['A', 'B', 'C', 'D'], 'correct_index' => 1],
        // Answer spelled out in the stem.
        ['stem' => 'The Aorta is which of these structures?', 'options' => ['Aorta', 'Left Atrium', 'Right Atrium', 'Trachea'], 'correct_index' => 0],
        // Duplicate of the first stem.
        $valid,
    ]], JSON_THROW_ON_ERROR);

    $provider = RecordingProvider::answering("Here you go:\n```json\n{$json}\n```");
    app()->instance(AIProviderInterface::class, $provider);

    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 3, seed: 5);

    expect($batch->source)->toBe(QuizBatch::SOURCE_AI)
        ->and($batch->rejected)->toBe(7)
        ->and($batch->questionIds)->toHaveCount(3);

    $stored = Question::query()->whereKey($batch->questionIds)->with('options')->get();
    $modelWritten = $stored->firstWhere('question', 'Which chamber receives blood from the lungs?');

    expect($modelWritten)->not->toBeNull()
        ->and($modelWritten->metadata['generator'])->toBe('quizmaster:ai')
        ->and($modelWritten->correct_structure_id)->toBe($this->structures->firstWhere('name', 'Left Atrium')->id)
        ->and($modelWritten->options->firstWhere('is_correct', true)->label)->toBe('Left Atrium')
        ->and($stored->where('metadata.generator', 'quizmaster:offline'))->toHaveCount(2);

    // The model was grounded in the curated notes.
    expect($provider->prompt())->toContain('Left Ventricle: Pumps oxygenated blood into the aorta.');
});

it('falls back to the database when the provider fails', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::failing());

    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 4, seed: 5);

    expect($batch->source)->toBe(QuizBatch::SOURCE_OFFLINE)
        ->and($batch->questionIds)->toHaveCount(4);
});

it('falls back to the database when the model returns no JSON', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::answering('Sorry, I cannot do that.'));

    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 2, seed: 5);

    expect($batch->source)->toBe(QuizBatch::SOURCE_OFFLINE)
        ->and($batch->questionIds)->toHaveCount(2);
});

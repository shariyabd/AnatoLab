<?php

declare(strict_types=1);

use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\Assessment\ShortAnswerGrader;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\AssessmentSeeder;
use Database\Seeders\QuestionBankSeeder;

/*
| The showcase question bank (docs/handovers/18-showcase-program.md,
| W1-BANK-A). Seeded in DatabaseSeeder's order: anatomy, the original bank,
| then this top-up.
*/

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);
    $this->seed(AssessmentSeeder::class);
    $this->seed(QuestionBankSeeder::class);
});

it('covers every published organ', function (): void {
    $published = Organ::query()->published()->pluck('slug')->sort()->values()->all();

    expect($published)->toBe(collect(QuestionBankSeeder::ORGANS)->sort()->values()->all());
});

it('gives every published organ at least fifteen published questions in the target mix', function (): void {
    foreach (QuestionBankSeeder::ORGANS as $slug) {
        $questions = Question::query()
            ->published()
            ->whereRelation('organ', 'slug', $slug)
            ->get();

        $byType = $questions->countBy(fn (Question $question): string => $question->type->value);

        expect($questions->count())->toBeGreaterThanOrEqual(15, "[{$slug}] has fewer than 15 published questions.")
            ->and($byType->get(QuestionType::Mcq->value, 0))->toBeGreaterThanOrEqual(7, "[{$slug}] MCQ count")
            ->and($byType->get(QuestionType::Spatial->value, 0))->toBeGreaterThanOrEqual(5, "[{$slug}] spatial count")
            ->and($byType->get(QuestionType::ShortAnswer->value, 0))->toBeGreaterThanOrEqual(3, "[{$slug}] short-answer count")
            ->and($questions->pluck('difficulty')->unique()->sort()->values()->all())->toBe([1, 2, 3], "[{$slug}] difficulty spread");
    }
});

it('seeds every definition in the bank, published and with an explanation', function (): void {
    foreach (QuestionBankSeeder::definitions() as $slug => $definitions) {
        foreach ($definitions as $definition) {
            $question = Question::query()
                ->whereRelation('organ', 'slug', $slug)
                ->where('question', $definition['question'])
                ->first();

            expect($question)->not->toBeNull("Not seeded: {$definition['question']}")
                ->and($question?->status)->toBe(QuestionStatus::Published)
                ->and(mb_strlen((string) $question?->explanation))->toBeGreaterThan(20);
        }
    }
});

it('gives every MCQ four options with exactly one correct, in varied positions per organ', function (): void {
    foreach (QuestionBankSeeder::definitions() as $slug => $definitions) {
        $positions = [];

        foreach ($definitions as $definition) {
            if ($definition['type'] !== QuestionType::Mcq->value) {
                continue;
            }

            /** @var Question $question */
            $question = Question::query()
                ->whereRelation('organ', 'slug', $slug)
                ->where('question', $definition['question'])
                ->with('options')
                ->sole();

            expect($question->options)->toHaveCount(4, "[{$question->question}] option count")
                ->and($question->options->where('is_correct', true))->toHaveCount(1, "[{$question->question}] correct count");

            $positions[] = $question->options->values()->search(
                fn (QuestionOption $option): bool => $option->is_correct,
            );
        }

        expect(array_unique($positions))->toHaveCount(4, "[{$slug}] correct option is not spread across all four positions");
    }
});

it('includes scenario-based MCQs for every organ', function (): void {
    foreach (QuestionBankSeeder::definitions() as $slug => $definitions) {
        $scenarios = array_filter(
            $definitions,
            static fn (array $definition): bool => $definition['type'] === QuestionType::Mcq->value
                && preg_match('/\b(patient|person|teenager|doctor|smoker|kidney stone)\b/i', $definition['question']) === 1,
        );

        expect(count($scenarios))->toBeGreaterThanOrEqual(2, "[{$slug}] has fewer than two scenario MCQs");
    }
});

it('points every spatial question at a published structure of its own organ', function (): void {
    $spatial = Question::query()
        ->where('type', QuestionType::Spatial)
        ->with(['correctStructure', 'organ'])
        ->get();

    expect($spatial->count())->toBeGreaterThanOrEqual(5 * count(QuestionBankSeeder::ORGANS));

    foreach ($spatial as $question) {
        expect($question->correctStructure)->not->toBeNull("[{$question->question}] has no target")
            ->and($question->correctStructure?->is_published)->toBeTrue()
            ->and($question->correctStructure?->organ_id)->toBe($question->organ_id);
    }
});

it('grades each short answer rubric: model answers pass and wrong answers fail', function (): void {
    $grader = new ShortAnswerGrader;
    $checked = 0;

    foreach (QuestionBankSeeder::definitions() as $slug => $definitions) {
        foreach ($definitions as $definition) {
            if ($definition['type'] !== QuestionType::ShortAnswer->value) {
                continue;
            }

            /** @var Question $question */
            $question = Question::query()
                ->whereRelation('organ', 'slug', $slug)
                ->where('question', $definition['question'])
                ->sole();

            expect($definition['examples']['pass'])->not->toBeEmpty()
                ->and($definition['examples']['fail'])->not->toBeEmpty();

            foreach ($definition['examples']['pass'] as $answer) {
                expect($grader->grade($question, $answer))->toBeTrue("[{$question->question}] should accept \"{$answer}\"");
            }

            foreach ($definition['examples']['fail'] as $answer) {
                expect($grader->grade($question, $answer))->toBeFalse("[{$question->question}] should reject \"{$answer}\"");
            }

            $checked++;
        }
    }

    expect($checked)->toBeGreaterThanOrEqual(3 * 6);
});

it('never writes the test fixtures into question metadata', function (): void {
    Question::query()->each(function (Question $question): void {
        expect($question->metadata ?? [])->not->toHaveKey('examples');
    });
});

it('is idempotent', function (): void {
    $questions = Question::query()->count();
    $options = QuestionOption::query()->count();

    $this->seed(QuestionBankSeeder::class);

    expect(Question::query()->count())->toBe($questions)
        ->and(QuestionOption::query()->count())->toBe($options);
});

it('replaces options that are no longer authored', function (): void {
    /** @var Question $question */
    $question = Question::query()->where('type', QuestionType::Mcq)
        ->where('question', 'What is the main job of the kidneys?')
        ->sole();

    QuestionOption::query()->create([
        'question_id' => $question->getKey(),
        'value' => 'stale-distractor',
        'label' => 'A distractor removed from the data file',
        'is_correct' => true,
    ]);

    $this->seed(QuestionBankSeeder::class);

    expect($question->options()->pluck('value')->all())->not->toContain('stale-distractor')
        ->and($question->options()->where('is_correct', true)->count())->toBe(1);
});

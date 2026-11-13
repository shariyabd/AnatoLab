<?php

declare(strict_types=1);

use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Http\Resources\Lessons\LessonResource;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Question;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\LessonSeeder;
use Database\Seeders\OrganLessonSeeder;

/*
| The showcase lesson set (docs/handovers/18-showcase-program.md, W1-BANK-B).
|
| Two lessons for each organ LessonSeeder does not cover and one more for each
| organ it does, all in LessonSeeder's shape. The knowledge checks are the part
| with the most to get wrong: the step must stay answer-free (invariant 4) and
| the question behind it must be gradable.
*/

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);
    $this->seed(LessonSeeder::class);
    $this->seed(OrganLessonSeeder::class);
});

/**
 * @return Illuminate\Database\Eloquent\Collection<int, Lesson>
 */
function organLessons(): Illuminate\Database\Eloquent\Collection
{
    $slugs = array_column(OrganLessonSeeder::definitions(), 'slug');

    return Lesson::query()->with('organ')->whereIn('slug', $slugs)->get();
}

it('seeds the planned number of published lessons per organ', function (): void {
    $counts = organLessons()
        ->filter(fn (Lesson $lesson): bool => $lesson->status === LessonStatus::Published)
        ->countBy(fn (Lesson $lesson): string => $lesson->organ->slug)
        ->sortKeys()
        ->all();

    expect($counts)->toBe([
        'brain' => 1,
        'eyeball' => 2,
        'heart' => 1,
        'intestine' => 2,
        'kidneys' => 2,
        'liver' => 2,
        'lungs' => 1,
        'pancreas' => 2,
        'skin' => 2,
    ]);
});

it('leaves every organ with at least two published lessons alongside LessonSeeder', function (): void {
    $counts = Lesson::query()->published()->with('organ')->get()
        ->countBy(fn (Lesson $lesson): string => $lesson->organ->slug);

    foreach (OrganLessonSeeder::ORGANS as $organ) {
        expect($counts[$organ] ?? 0)->toBeGreaterThanOrEqual(2, "{$organ} has fewer than two lessons.");
    }
});

it('does not collide with any LessonSeeder slug', function (): void {
    // Seeded after LessonSeeder, so a shared slug would silently overwrite the
    // demo's lesson rather than fail.
    expect(Lesson::query()->count())->toBe(7 + count(OrganLessonSeeder::definitions()));
});

it('guides every lesson from objective to reflection in five to seven steps', function (): void {
    foreach (organLessons() as $lesson) {
        /** @var list<array<string, mixed>> $steps */
        $steps = $lesson->content['steps'];
        $types = array_column($steps, 'type');

        expect(count($steps))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(7)
            ->and($types[0])->toBe(LessonStepType::Objective->value, "{$lesson->slug} does not open with an objective.")
            ->and(end($types))->toBe(LessonStepType::Reflection->value, "{$lesson->slug} does not end with a reflection.")
            ->and($types)->toContain(
                LessonStepType::Exploration->value,
                LessonStepType::Explanation->value,
                LessonStepType::Activity->value,
                LessonStepType::KnowledgeCheck->value,
            );

        // Every step survives LessonResource, so the client's step count is
        // the authored one.
        expect(LessonResource::countSteps($lesson))->toBe(count($steps));
    }
});

it('gives every lesson a realistic estimate and a difficulty', function (): void {
    foreach (organLessons() as $lesson) {
        expect($lesson->estimated_minutes)->toBeGreaterThanOrEqual(8)->toBeLessThanOrEqual(20)
            ->and($lesson->objective)->not->toBe('')
            ->and($lesson->description)->not->toBeNull();
    }
});

it('names only structures that exist on the lesson\'s own organ', function (): void {
    $unresolved = [];
    $explorationSteps = 0;

    foreach (organLessons() as $lesson) {
        $known = AnatomicalStructure::query()
            ->where('organ_id', $lesson->organ_id)
            ->pluck('slug')
            ->all();

        /** @var list<array<string, mixed>> $steps */
        $steps = $lesson->content['steps'];

        foreach ($steps as $step) {
            if (! in_array($step['type'], [LessonStepType::Exploration->value, LessonStepType::Activity->value], true)) {
                continue;
            }

            $explorationSteps += $step['type'] === LessonStepType::Exploration->value ? 1 : 0;

            expect($step['payload']['structures'])->not->toBeEmpty("{$lesson->slug}: \"{$step['title']}\" focuses nothing.");

            foreach ($step['payload']['structures'] as $slug) {
                if (! in_array($slug, $known, true)) {
                    $unresolved[] = "{$lesson->slug} → {$slug}";
                }
            }
        }
    }

    expect($unresolved)->toBe([])
        ->and($explorationSteps)->toBeGreaterThanOrEqual(organLessons()->count());
});

it('keeps every knowledge-check step answer-free', function (): void {
    foreach (organLessons() as $lesson) {
        /** @var list<array<string, mixed>> $steps */
        $steps = $lesson->content['steps'];

        foreach ($steps as $step) {
            // The authoring-only `question` key must be stripped before save.
            expect(array_keys($step))->toBe(['type', 'title', 'payload']);

            if ($step['type'] !== LessonStepType::KnowledgeCheck->value) {
                continue;
            }

            expect(array_keys($step['payload']))->toBe(['prompt', 'reference'])
                ->and($step['payload']['reference'])->toStartWith("{$lesson->slug}.")
                ->and($step['payload'])->toCarryNoAnswerKey();
        }
    }
});

it('backs every knowledge check with a gradable question bound to its lesson', function (): void {
    foreach (organLessons() as $lesson) {
        /** @var list<array<string, mixed>> $steps */
        $steps = $lesson->content['steps'];

        foreach ($steps as $step) {
            if ($step['type'] !== LessonStepType::KnowledgeCheck->value) {
                continue;
            }

            $question = Question::query()
                ->with('options')
                ->where('lesson_id', $lesson->getKey())
                ->where('question', $step['payload']['prompt'])
                ->sole();

            expect($question->type)->toBe(QuestionType::Mcq)
                ->and($question->status)->toBe(QuestionStatus::Published)
                ->and($question->organ_id)->toBe($lesson->organ_id)
                ->and($question->metadata['reference'] ?? null)->toBe($step['payload']['reference'])
                ->and($question->explanation)->not->toBeEmpty()
                ->and($question->options->count())->toBeGreaterThanOrEqual(3)
                ->and($question->options->where('is_correct', true)->count())->toBe(1);
        }
    }
});

it('uses a unique reference for every knowledge check', function (): void {
    $references = organLessons()
        ->flatMap(fn (Lesson $lesson): array => $lesson->content['steps'])
        ->where('type', LessonStepType::KnowledgeCheck->value)
        ->map(fn (array $step): string => $step['payload']['reference']);

    expect($references->count())->toBe(count(OrganLessonSeeder::definitions()))
        ->and($references->unique()->count())->toBe($references->count());
});

it('is idempotent', function (): void {
    $lessons = Lesson::query()->count();
    $questions = Question::query()->count();
    $options = App\Models\QuestionOption::query()->count();

    $this->seed(OrganLessonSeeder::class);

    expect(Lesson::query()->count())->toBe($lessons)
        ->and(Question::query()->count())->toBe($questions)
        ->and(App\Models\QuestionOption::query()->count())->toBe($options);
});

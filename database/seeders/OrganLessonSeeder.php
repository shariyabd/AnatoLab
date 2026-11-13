<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Guided lessons for every published organ (docs/handovers/18-showcase-program.md,
 * lane W1-BANK-B).
 *
 * LessonSeeder covers the three MVP organs; this adds two lessons each for the
 * liver, kidneys, pancreas, intestine, eyeball and skin, and one more each for
 * the heart, lungs and brain. The content lives in
 * `database/seeders/data/lessons/<organ>.php`, one file per organ, so a
 * content edit is a diff to prose and not to this class.
 *
 * The definitions use LessonSeeder's shape exactly — camelCase payloads,
 * structure slugs, a `knowledge_check` payload of `{prompt, reference}` — with
 * one authoring-only addition: a knowledge-check step may carry a `question`
 * with its options and the correct one. That key never reaches the lesson row.
 * It is stripped here and written as a published MCQ bound to the lesson
 * (`questions.lesson_id`, `metadata.reference`), so the answer key lives where
 * every other answer key lives — `question_options.is_correct`, behind
 * AssessmentService — and the step the client receives stays answer-free
 * (invariant 4).
 *
 * Idempotent: lessons by slug, questions by (organ, question text), options by
 * (question, value).
 */
final class OrganLessonSeeder extends Seeder
{
    /**
     * Organ slugs whose lesson files this seeder reads, in library order.
     *
     * @var list<string>
     */
    public const ORGANS = ['liver', 'kidneys', 'pancreas', 'intestine', 'eyeball', 'skin', 'heart', 'lungs', 'brain'];

    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            $this->seedLesson($definition);
        }
    }

    /**
     * Every lesson definition, across all organ files.
     *
     * Public and static so tests can compare the seeded rows against the
     * source rather than restating the list.
     *
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $definitions = [];

        foreach (self::ORGANS as $organ) {
            /** @var list<array<string, mixed>> $lessons */
            $lessons = require __DIR__."/data/lessons/{$organ}.php";

            foreach ($lessons as $lesson) {
                $definitions[] = $lesson;
            }
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedLesson(array $definition): void
    {
        /** @var Organ $organ */
        $organ = Organ::query()->where('slug', $definition['organ'])->sole();

        /** @var DifficultyPreference $difficulty */
        $difficulty = $definition['difficulty'];

        /** @var list<array<string, mixed>> $authored */
        $authored = $definition['steps'];

        $steps = [];
        $questions = [];

        foreach ($authored as $step) {
            if (($step['type'] ?? null) === LessonStepType::KnowledgeCheck->value) {
                $questions[] = [$step['payload'], $step['question'] ?? null];
            }

            unset($step['question']);
            $steps[] = $step;
        }

        $lesson = Lesson::query()->updateOrCreate(
            ['slug' => $definition['slug']],
            [
                'organ_id' => $organ->getKey(),
                'title' => $definition['title'],
                'description' => $definition['description'],
                'objective' => $definition['objective'],
                'difficulty' => $difficulty,
                'estimated_minutes' => $definition['estimated_minutes'],
                'content' => ['steps' => $steps],
                'status' => LessonStatus::Published,
            ],
        );

        foreach ($questions as [$payload, $question]) {
            /** @var array{prompt: string, reference: string} $payload */
            if (! is_array($question)) {
                throw new RuntimeException("Knowledge check [{$payload['reference']}] has no question to grade it.");
            }

            /** @var array{explanation: string, options: list<array{value: string, label: string, correct?: bool}>} $question */
            $this->seedCheckpointQuestion($lesson, $organ, $difficulty, $payload, $question);
        }
    }

    /**
     * The graded question behind one knowledge-check step.
     *
     * The step's prompt is the question text, so what the student reads in the
     * lesson and what the quiz engine grades are the same sentence.
     *
     * @param  array{prompt: string, reference: string}  $payload
     * @param  array{explanation: string, options: list<array{value: string, label: string, correct?: bool}>}  $question
     */
    private function seedCheckpointQuestion(
        Lesson $lesson,
        Organ $organ,
        DifficultyPreference $difficulty,
        array $payload,
        array $question,
    ): void {
        $correct = array_filter($question['options'], static fn (array $option): bool => ($option['correct'] ?? false) === true);

        // A checkpoint with no right answer, or two, is one every student is
        // marked wrong on. Fail the seed rather than ship it.
        if (count($correct) !== 1) {
            throw new RuntimeException("Knowledge check [{$payload['reference']}] must have exactly one correct option.");
        }

        $row = Question::query()->updateOrCreate(
            [
                'organ_id' => $organ->getKey(),
                'question' => $payload['prompt'],
            ],
            [
                'lesson_id' => $lesson->getKey(),
                'type' => QuestionType::Mcq,
                'difficulty' => match ($difficulty) {
                    DifficultyPreference::Beginner => 1,
                    DifficultyPreference::Intermediate => 2,
                    DifficultyPreference::Advanced => 3,
                },
                'explanation' => $question['explanation'],
                'correct_structure_id' => null,
                'metadata' => [
                    'reference' => $payload['reference'],
                    'lesson_slug' => $lesson->slug,
                ],
                'status' => QuestionStatus::Published,
                'generated_by_ai' => false,
            ],
        );

        foreach ($question['options'] as $option) {
            QuestionOption::query()->updateOrCreate(
                [
                    'question_id' => $row->getKey(),
                    'value' => $option['value'],
                ],
                [
                    'label' => $option['label'],
                    'is_correct' => $option['correct'] ?? false,
                ],
            );
        }
    }
}

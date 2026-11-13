<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Graded questions behind LessonSeeder's original knowledge checks
 * (handover 18, lane W2-PAGES-B).
 *
 * LessonSeeder's four knowledge-check steps carry `{prompt, reference}` and
 * nothing to grade them with; OrganLessonSeeder's fifteen already have a
 * lesson-bound MCQ. This gives the originals the same binding, so every
 * knowledge check in the seeded library is a real, server-graded question:
 * `lesson_id` = the lesson, question text = the step prompt, `metadata.reference`
 * = the step reference, four options with exactly one `is_correct`.
 *
 * Runs after LessonSeeder. A lesson that has not been seeded is skipped rather
 * than failed, so this is safe to run on its own. Idempotent: questions by
 * (organ, question text), options by (question, value).
 */
final class LessonCheckpointSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            $lesson = Lesson::query()->where('slug', $definition['lesson'])->first();

            if (! $lesson instanceof Lesson) {
                continue;
            }

            $this->seedCheckpoint($lesson, $definition);
        }
    }

    /**
     * Public and static so tests compare the seeded rows against the source.
     *
     * @return list<array{lesson: string, reference: string, prompt: string, difficulty: int, explanation: string, options: list<array{value: string, label: string, correct?: bool}>}>
     */
    public static function definitions(): array
    {
        return [
            [
                'lesson' => 'blood-circulation',
                'reference' => 'blood-circulation.aorta-source',
                'prompt' => 'Which chamber pushes blood into the aorta?',
                'difficulty' => 1,
                'explanation' => 'The left ventricle contracts and pushes oxygen-rich blood through the aortic valve into the aorta, which carries it to the whole body.',
                'options' => [
                    ['value' => 'right-atrium', 'label' => 'The right atrium'],
                    ['value' => 'right-ventricle', 'label' => 'The right ventricle'],
                    ['value' => 'left-ventricle', 'label' => 'The left ventricle', 'correct' => true],
                    ['value' => 'left-atrium', 'label' => 'The left atrium'],
                ],
            ],
            [
                'lesson' => 'chambers-and-valves',
                'reference' => 'chambers-and-valves.mitral-closure',
                'prompt' => 'What closes the mitral valve?',
                'difficulty' => 2,
                'explanation' => 'A heart valve has no muscle of its own. When the left ventricle squeezes, the pressure below the mitral valve rises above the pressure in the left atrium and pushes the valve shut.',
                'options' => [
                    ['value' => 'valve-muscle', 'label' => 'A small muscle inside the valve pulls it shut'],
                    ['value' => 'ventricle-pressure', 'label' => 'Rising pressure in the left ventricle pushes it shut', 'correct' => true],
                    ['value' => 'nerve-signal', 'label' => 'A nerve signal from the brain closes it'],
                    ['value' => 'atrium-pressure', 'label' => 'Rising pressure in the left atrium pushes it shut'],
                ],
            ],
            [
                'lesson' => 'airway-to-the-lungs',
                'reference' => 'airway-to-the-lungs.inhaled-object',
                'prompt' => 'Which main bronchus is an inhaled object more likely to enter?',
                'difficulty' => 1,
                'explanation' => 'The right main bronchus is wider, shorter and more vertical than the left, because the left one has to curve around the heart. An inhaled object follows the straighter pipe.',
                'options' => [
                    ['value' => 'left-main-bronchus', 'label' => 'The left main bronchus'],
                    ['value' => 'either-equally', 'label' => 'Either one, equally often'],
                    ['value' => 'neither', 'label' => 'Neither: it stays in the trachea'],
                    ['value' => 'right-main-bronchus', 'label' => 'The right main bronchus', 'correct' => true],
                ],
            ],
            [
                'lesson' => 'lobes-of-the-cerebrum',
                'reference' => 'lobes-of-the-cerebrum.vision',
                'prompt' => 'Which lobe processes what you see?',
                'difficulty' => 1,
                'explanation' => 'The occipital lobe, at the very back of the brain, handles vision. That is why a blow to the back of the head can make someone see flashes.',
                'options' => [
                    ['value' => 'occipital-lobe', 'label' => 'The occipital lobe', 'correct' => true],
                    ['value' => 'frontal-lobe', 'label' => 'The frontal lobe'],
                    ['value' => 'temporal-lobe', 'label' => 'The temporal lobe'],
                    ['value' => 'parietal-lobe', 'label' => 'The parietal lobe'],
                ],
            ],
        ];
    }

    /**
     * @param  array{lesson: string, reference: string, prompt: string, difficulty: int, explanation: string, options: list<array{value: string, label: string, correct?: bool}>}  $definition
     */
    private function seedCheckpoint(Lesson $lesson, array $definition): void
    {
        $correct = array_filter(
            $definition['options'],
            static fn (array $option): bool => ($option['correct'] ?? false) === true,
        );

        if (count($correct) !== 1) {
            throw new RuntimeException("Knowledge check [{$definition['reference']}] must have exactly one correct option.");
        }

        $question = Question::query()->updateOrCreate(
            [
                'organ_id' => $lesson->organ_id,
                'question' => $definition['prompt'],
            ],
            [
                'lesson_id' => $lesson->getKey(),
                'type' => QuestionType::Mcq,
                'difficulty' => $definition['difficulty'],
                'explanation' => $definition['explanation'],
                'correct_structure_id' => null,
                'metadata' => [
                    'reference' => $definition['reference'],
                    'lesson_slug' => $lesson->slug,
                ],
                'status' => QuestionStatus::Published,
                'generated_by_ai' => false,
            ],
        );

        foreach ($definition['options'] as $option) {
            QuestionOption::query()->updateOrCreate(
                ['question_id' => $question->getKey(), 'value' => $option['value']],
                ['label' => $option['label'], 'is_correct' => $option['correct'] ?? false],
            );
        }
    }
}

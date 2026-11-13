<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Seeder;

/**
 * The showcase question bank (docs/handovers/18-showcase-program.md, W1-BANK-A).
 *
 * Tops every published organ up to at least fifteen published questions —
 * roughly seven MCQ, five spatial and three short answer, difficulty spread
 * 1–3 — on top of whatever AssessmentSeeder already seeds for the heart, lungs
 * and brain. Run it after AssessmentSeeder; it neither reads nor changes that
 * seeder's rows.
 *
 * Content, not code: one file per organ under `data/assessment/`, each
 * returning a list of definitions in AssessmentSeeder's shape with the type as
 * its enum value (`mcq`, `spatial`, `short_answer`). The rules AssessmentSeeder
 * sets out still hold:
 *
 * 1. **Spatial answers are structure slugs scoped to the organ.** One that
 *    does not resolve is skipped, not seeded as an unanswerable question.
 *
 * 2. **The correct MCQ option moves around.** Exactly one option is correct
 *    and its position varies within each organ's set.
 *
 * 3. **Idempotent by (organ, question text).** Options are then *replaced*,
 *    not just upserted: any option on the question whose `value` is no longer
 *    in the definition is deleted, so editing a distractor out of a data file
 *    removes it from the database on the next seed. `attempts.selected_option_id`
 *    is `nullOnDelete`, so history survives the removal.
 *
 * A short-answer definition may carry `examples` — answers that must and must
 * not pass its rubric. They are test fixtures (QuestionBankSeederTest grades
 * them through ShortAnswerGrader) and are never written to the database.
 */
final class QuestionBankSeeder extends Seeder
{
    /** Every published organ AnatomySeeder creates, in its order. */
    public const ORGANS = [
        'heart',
        'lungs',
        'brain',
        'liver',
        'kidneys',
        'pancreas',
        'intestine',
        'eyeball',
        'skin',
    ];

    public function run(): void
    {
        foreach (self::definitions() as $organSlug => $definitions) {
            $organ = Organ::query()->where('slug', $organSlug)->first();

            // The anatomy seeder owns the organs (matching AssessmentSeeder).
            if (! $organ instanceof Organ) {
                continue;
            }

            foreach ($definitions as $definition) {
                $this->seedQuestion($organ, $definition);
            }
        }
    }

    /**
     * The bank, keyed by organ slug.
     *
     * Public and static so the seeder's test can read the same fixtures the
     * seeder wrote, rather than keeping a second copy that could drift.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function definitions(): array
    {
        $bank = [];

        foreach (self::ORGANS as $slug) {
            /** @var list<array<string, mixed>> $definitions */
            $definitions = require __DIR__."/data/assessment/{$slug}.php";

            $bank[$slug] = $definitions;
        }

        return $bank;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedQuestion(Organ $organ, array $definition): void
    {
        /** @var string $typeValue */
        $typeValue = $definition['type'];
        $type = QuestionType::from($typeValue);

        $correctStructureId = null;

        // Only a spatial question has a structure for its answer. One whose
        // slug does not resolve is unanswerable: skip it rather than seed a
        // question every student gets wrong (matching AssessmentSeeder).
        if ($type === QuestionType::Spatial) {
            /** @var string $answerSlug */
            $answerSlug = $definition['answer'] ?? '';

            $correctStructure = AnatomicalStructure::query()
                ->where('organ_id', $organ->getKey())
                ->where('slug', $answerSlug)
                ->first();

            if (! $correctStructure instanceof AnatomicalStructure) {
                return;
            }

            $correctStructureId = $correctStructure->getKey();
        }

        /** @var array<string, mixed> $metadata */
        $metadata = $definition['metadata'] ?? [];

        $question = Question::query()->updateOrCreate(
            [
                'organ_id' => $organ->getKey(),
                'question' => $definition['question'],
            ],
            [
                'lesson_id' => null,
                'type' => $type,
                'difficulty' => $definition['difficulty'],
                'explanation' => $definition['explanation'],
                'correct_structure_id' => $correctStructureId,
                'metadata' => $metadata,
                'status' => QuestionStatus::Published,
                'generated_by_ai' => false,
            ],
        );

        /** @var list<array{value: string, label: string, correct?: bool}> $options */
        $options = $definition['options'] ?? [];

        $this->replaceOptions($question, $options);
    }

    /**
     * Make the question's options exactly the authored set.
     *
     * @param  list<array{value: string, label: string, correct?: bool}>  $options
     */
    private function replaceOptions(Question $question, array $options): void
    {
        $values = array_map(static fn (array $option): string => $option['value'], $options);

        QuestionOption::query()
            ->where('question_id', $question->getKey())
            ->whereNotIn('value', $values)
            ->delete();

        foreach ($options as $option) {
            QuestionOption::query()->updateOrCreate(
                [
                    'question_id' => $question->getKey(),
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

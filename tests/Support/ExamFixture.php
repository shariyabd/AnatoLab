<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;

/**
 * A small published question bank for the assessment-session tests.
 *
 * One organ per call: `mcq` multiple-choice questions (option "right" is
 * correct), `spatial` spatial questions (each on its own published structure)
 * and `short` short-answer questions accepting "aorta".
 */
final class ExamFixture
{
    public Organ $organ;

    /** @var list<Question> */
    public array $mcq = [];

    /** @var list<Question> */
    public array $spatial = [];

    /** @var list<Question> */
    public array $short = [];

    /** @var array<int, QuestionOption> question id => correct option */
    public array $right = [];

    /** @var array<int, QuestionOption> question id => wrong option */
    public array $wrong = [];

    /** @var list<AnatomicalStructure> */
    public array $structures = [];

    public static function organ(
        string $slug = 'heart',
        int $mcq = 4,
        int $spatial = 2,
        int $short = 1,
        ?BodySystem $system = null,
        int $difficulty = 1,
    ): self {
        $fixture = new self;
        $fixture->organ = Organ::factory()->published()->create([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'body_system_id' => ($system ?? BodySystem::factory()->create())->getKey(),
        ]);

        for ($i = 0; $i < $mcq; $i++) {
            $question = Question::factory()->published()->for($fixture->organ)->create([
                'difficulty' => $difficulty,
                'explanation' => "Because of reason {$i}.",
            ]);
            $fixture->wrong[$question->id] = QuestionOption::factory()->for($question)->create([
                'label' => 'Wrong answer', 'value' => 'wrong',
            ]);
            $fixture->right[$question->id] = QuestionOption::factory()->correct()->for($question)->create([
                'label' => "Right answer {$i}", 'value' => 'right',
            ]);
            $fixture->mcq[] = $question;
        }

        for ($i = 0; $i < $spatial; $i++) {
            $structure = AnatomicalStructure::factory()->published()->for($fixture->organ)->create([
                'name' => "Structure {$slug} {$i}",
                'slug' => "structure-{$slug}-{$i}",
            ]);
            $fixture->structures[] = $structure;
            $fixture->spatial[] = Question::factory()->published()->spatial($structure)->create([
                'difficulty' => $difficulty,
            ]);
        }

        for ($i = 0; $i < $short; $i++) {
            $fixture->short[] = Question::factory()->published()->for($fixture->organ)->shortAnswer(['aorta'])->create([
                'difficulty' => $difficulty,
            ]);
        }

        return $fixture;
    }

    /**
     * A valid POST /api/v1/assessments body.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function startBody(array $overrides = []): array
    {
        return [
            'scope_type' => 'organ',
            'scope_slug' => 'heart',
            'mode' => 'practice',
            'question_count' => 5,
            'timed' => false,
            'proctored' => false,
            ...$overrides,
        ];
    }

    /** @return list<Question> */
    public function all(): array
    {
        return [...$this->mcq, ...$this->spatial, ...$this->short];
    }

    /**
     * The right answer to a question in API body form.
     *
     * @return array<string, mixed>
     */
    public function rightBody(Question $question): array
    {
        return match (true) {
            isset($this->right[$question->id]) => ['selected_option_id' => $this->right[$question->id]->id],
            $question->correct_structure_id !== null => ['selected_structure_id' => $question->correct_structure_id],
            default => ['answer_text' => 'The aorta'],
        };
    }

    /**
     * A wrong answer to a question in API body form.
     *
     * @return array<string, mixed>
     */
    public function wrongBody(Question $question): array
    {
        return match (true) {
            isset($this->wrong[$question->id]) => ['selected_option_id' => $this->wrong[$question->id]->id],
            $question->correct_structure_id !== null => ['selected_structure_id' => $this->otherStructureId($question)],
            default => ['answer_text' => 'The femur'],
        };
    }

    private function otherStructureId(Question $question): int
    {
        foreach ($this->structures as $structure) {
            if ($structure->id !== $question->correct_structure_id) {
                return $structure->id;
            }
        }

        return AnatomicalStructure::factory()->published()->for($this->organ)->create()->id;
    }
}

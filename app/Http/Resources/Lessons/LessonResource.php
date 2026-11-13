<?php

declare(strict_types=1);

namespace App\Http\Resources\Lessons;

use App\Enums\LessonStepType;
use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\Lessons\LessonSteps;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One lesson, its ordered steps, and the organ its 3D steps are set on.
 *
 * `organ` is a full OrganDto rather than a summary, because the exploration
 * step hands it straight to ViewerStage — the mounting pattern Handover 05
 * documented and this lane was told to copy
 * (resources/js/Components/Anatomy/ViewerStage.vue).
 *
 * Steps are numbered by App\Services\Lessons\LessonSteps, the same numbering
 * the knowledge-check endpoint grades against, and anything unrecognised is
 * dropped there.
 *
 * **A knowledge-check payload is rebuilt, never passed through.** Every other
 * step's payload goes out as authored; a knowledge check's goes out as
 * `{prompt, reference, options: [{id, label}]}` and nothing else, so an answer
 * an author (or an admin tool) wrote into the JSON cannot ride along
 * (invariant 4). The options come from the graded question LessonService bound
 * to the step, as ids and labels only — not `value`, not `is_correct`. A check
 * with no graded question behind it ships an empty option list and the page
 * renders it as an ungraded self-check.
 *
 * @mixin Lesson
 */
final class LessonResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @param  array<int, Question>  $checkpoints  graded questions keyed by step index (LessonService::checkpointsFor)
     */
    public function __construct(
        Lesson $lesson,
        private readonly ?LessonProgress $progress = null,
        private readonly array $checkpoints = [],
    ) {
        parent::__construct($lesson);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        TranslationPreloader::load(self::locale(), $this->resource, $this->checkpoints);

        $steps = self::steps($this->resource, $this->checkpoints, self::locale());

        return [
            'id' => (string) $this->id,
            'slug' => $this->slug,
            'title' => $this->translated('title'),
            'description' => $this->translated('description'),
            'objective' => $this->translated('objective'),
            'difficulty' => $this->difficulty->value,
            'estimatedMinutes' => $this->estimated_minutes,
            'stepCount' => count($steps),
            'steps' => $steps,
            'organ' => new OrganResource($this->whenLoaded('organ')),
            'progress' => $this->progress === null ? null : new LessonProgressResource($this->progress),
        ];
    }

    /**
     * The lesson's steps, in order, each tagged with its own index.
     *
     * The index is emitted rather than left to the client's array position so
     * `POST /lessons/{lesson}/progress` and `.../steps/{step}/check` send back
     * a number the server authored.
     *
     * @param  array<int, Question>  $checkpoints
     * @return list<array<string, mixed>>
     */
    public static function steps(Lesson $lesson, array $checkpoints = [], string $locale = 'en'): array
    {
        return array_map(
            static fn (array $step): array => [
                'index' => $step['index'],
                'type' => $step['type']->value,
                'label' => $step['type']->label(),
                'title' => $step['title'],
                'payload' => $step['type'] === LessonStepType::KnowledgeCheck
                    ? self::knowledgeCheckPayload($step['payload'], $checkpoints[$step['index']] ?? null)
                    : $step['payload'],
            ],
            LessonSteps::of($lesson, $locale),
        );
    }

    /**
     * Readable step count, shared with the library card.
     *
     * On the Resource rather than the model because it is a property of what
     * the client will be able to render, not of the row (invariant 6: models
     * hold state, not behaviour).
     */
    public static function countSteps(Lesson $lesson): int
    {
        return count(LessonSteps::of($lesson));
    }

    /**
     * A knowledge check as the browser may see it: the question and the
     * choices, with no way to tell which choice is right.
     *
     * @param  array<array-key, mixed>  $authored
     * @return array{prompt: string, reference: string, options: list<array{id: string, label: string}>}
     */
    private static function knowledgeCheckPayload(array $authored, ?Question $question): array
    {
        $options = $question === null
            ? []
            : $question->options
                // Authored order often puts the right answer first; a stable
                // hash order keeps the list fixed across reloads without that tell.
                ->sortBy(static fn (QuestionOption $option): int => crc32($question->getKey().':'.$option->getKey()))
                ->map(static fn (QuestionOption $option): array => [
                    'id' => (string) $option->getKey(),
                    'label' => (string) $option->translated('label'),
                ])
                ->values()
                ->all();

        return [
            'prompt' => is_string($authored['prompt'] ?? null) ? $authored['prompt'] : '',
            'reference' => is_string($authored['reference'] ?? null) ? $authored['reference'] : '',
            'options' => $options,
        ];
    }
}

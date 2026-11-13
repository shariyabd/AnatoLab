<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * The part of a quiz question a hint is allowed to see.
 *
 * Built by AITutorService from a Question the student can already see, and it
 * holds exactly what the student's screen shows: the stem, the option labels,
 * and the authored hint (QuestionResource already sends that to the browser).
 * There is no field for the correct option, the correct structure, the rubric,
 * or the explanation — the type is the guarantee that a hint prompt cannot leak
 * an answer key (invariant 4), because there is nowhere to put one.
 */
final readonly class QuizQuestionContext
{
    /**
     * @param  string  $stem  the question as the student reads it
     * @param  string  $type  mcq|spatial|short_answer
     * @param  list<string>  $optionLabels  in display order; empty unless mcq
     * @param  string|null  $authoredHint  the editor's hint, already client-visible.
     *                                     Used by the offline composer only; never
     *                                     sent to a provider
     */
    public function __construct(
        public string $stem,
        public string $type,
        public array $optionLabels = [],
        public ?string $authoredHint = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * The Study Coach's output (handover 18 C3 study-plan shape).
 */
final readonly class StudyPlan
{
    /**
     * @param  list<FocusArea>  $focusAreas  weakest first
     * @param  list<StudyStep>  $steps  in the order to do them
     * @param  string  $source  'ai' when a model phrased the summary, else 'offline'
     */
    public function __construct(
        public string $summary,
        public array $focusAreas,
        public array $steps,
        public string $source,
    ) {}
}

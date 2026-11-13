<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * The Examiner's post-exam debrief (handover 18 C3 debrief shape).
 */
final readonly class Debrief
{
    /**
     * @param  list<string>  $strengths
     * @param  list<string>  $focus
     * @param  list<array{title: string, href: string}>  $nextSteps  real in-app routes only
     * @param  string  $source  'ai' when a model phrased the summary, else 'offline'
     */
    public function __construct(
        public string $summary,
        public array $strengths,
        public array $focus,
        public array $nextSteps,
        public string $source,
    ) {}
}

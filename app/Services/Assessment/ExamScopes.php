<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use Illuminate\Support\Collection;

/** What the exam builder can draw from: organs and body systems with questions. */
final readonly class ExamScopes
{
    /**
     * @param  Collection<int, QuizSummary>  $organs  organ has bodySystem loaded
     * @param  list<SystemScope>  $systems
     */
    public function __construct(
        public Collection $organs,
        public array $systems,
    ) {}
}

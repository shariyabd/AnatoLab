<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/**
 * One student's record against one organ's questions, for the quiz picker.
 *
 * `accuracy` is over every graded answer to that organ's questions (quiz,
 * lesson check and exam alike), null until there is one. `bestExamPercent` is
 * the best submitted organ-scoped assessment session, null until there is one.
 */
final readonly class QuizStat
{
    public function __construct(
        public string $organSlug,
        public int $answered,
        public int $correct,
        public ?int $accuracy,
        public ?int $bestExamPercent,
    ) {}

    /**
     * The better of the two figures, which is what the card calls "your best".
     */
    public function bestAccuracy(): ?int
    {
        if ($this->accuracy === null) {
            return $this->bestExamPercent;
        }

        return $this->bestExamPercent === null ? $this->accuracy : max($this->accuracy, $this->bestExamPercent);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/** A student's own assessment record, for the Exams page header. */
final readonly class ExamStats
{
    public function __construct(
        public int $taken,
        public int $passed,
        public ?float $averagePercent,
        public int $certificates,
    ) {}
}

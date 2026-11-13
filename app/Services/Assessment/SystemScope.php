<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/** One body system in the exam builder. */
final readonly class SystemScope
{
    public function __construct(
        public string $slug,
        public string $name,
        public int $organCount,
        public int $questionCount,
    ) {}
}

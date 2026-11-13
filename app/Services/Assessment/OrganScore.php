<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/** One organ's share of a session result. */
final readonly class OrganScore
{
    public function __construct(
        public string $slug,
        public string $name,
        public int $correct,
        public int $total,
    ) {}

    public function percent(): float
    {
        return $this->total === 0 ? 0.0 : round($this->correct / $this->total * 100, 1);
    }
}

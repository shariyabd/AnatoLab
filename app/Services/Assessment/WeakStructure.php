<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/** A structure the student failed to locate in this session. */
final readonly class WeakStructure
{
    public function __construct(
        public int $id,
        public string $name,
        public string $organSlug,
        public int $missed,
    ) {}
}

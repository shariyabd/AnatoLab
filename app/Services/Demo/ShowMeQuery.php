<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\User;

/**
 * A student's free text, and what is on stage when they typed it.
 */
final readonly class ShowMeQuery
{
    public function __construct(
        public User $user,
        public string $text,
        public string $locale,
        public ?Organ $organ = null,
        public ?AnatomicalStructure $structure = null,
    ) {}
}

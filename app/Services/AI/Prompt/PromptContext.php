<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt;

use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Context\PointContext;

/**
 * What a prompt fragment may know about the turn being prompted.
 *
 * Built by the caller of PromptBuilder from already-resolved models, so a
 * fragment never reads the request, the session or the authenticated user
 * (invariant 1). `intent` is filled in by handover 22, which also adds
 * `point` (system, lesson, view and level) as a trailing optional field.
 */
final readonly class PromptContext
{
    public function __construct(
        public User $user,
        public TutorTask $task,
        public string $locale,
        public ?Organ $organ = null,
        public ?AnatomicalStructure $structure = null,
        public ?string $intent = null,
        public ?PointContext $point = null,
    ) {}
}

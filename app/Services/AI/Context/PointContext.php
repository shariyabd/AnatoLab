<?php

declare(strict_types=1);

namespace App\Services\AI\Context;

use App\Enums\TutorIntent;

/**
 * Where the student is pointing, for the tutor (handover 22).
 *
 * Travels beside the frozen App\Contracts\LearningContext rather than inside
 * it: body system, view and intent are new, and that contract does not change.
 * Scalars only, names already in the student's language.
 */
final readonly class PointContext
{
    public function __construct(
        public ?string $bodySystem,
        public ?string $organName,
        public ?string $structureName,
        public ?string $lessonTitle,
        public ?ViewContext $view,
        public string $learnerLevel,
        public ?TutorIntent $intent,
    ) {}
}

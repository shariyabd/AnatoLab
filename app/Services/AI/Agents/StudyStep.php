<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * One step of a study plan (handover 18 C3 `steps[]`). `href` is always a real
 * in-app route: /lessons/{slug}, /explore/{organ}?structure={id}, /review, /exams.
 */
final readonly class StudyStep
{
    public const KIND_LESSON = 'lesson';

    public const KIND_EXPLORE = 'explore';

    public const KIND_REVIEW = 'review';

    public const KIND_EXAM = 'exam';

    public function __construct(
        public string $kind,
        public string $title,
        public string $detail,
        public string $href,
    ) {}
}

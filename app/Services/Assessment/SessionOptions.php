<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use InvalidArgumentException;

/**
 * What a student asked for when starting a session (handover 18, C2).
 *
 * Validated shape only; whether the scope has questions is the service's
 * call. Built by a FormRequest or, for AI practice, by the glue service.
 */
final readonly class SessionOptions
{
    public const MIN_QUESTIONS = 5;

    public const MAX_QUESTIONS = 40;

    public function __construct(
        public AssessmentMode $mode,
        public AssessmentScope $scopeType,
        public ?string $scopeSlug = null,
        public int $questionCount = 10,
        public ?int $difficulty = null,
        public bool $timed = false,
        public bool $proctored = false,
        public ?string $title = null,
    ) {
        if ($questionCount < 1 || $questionCount > self::MAX_QUESTIONS) {
            throw new InvalidArgumentException('questionCount must be between 1 and '.self::MAX_QUESTIONS.'.');
        }

        if ($difficulty !== null && ($difficulty < 1 || $difficulty > 3)) {
            throw new InvalidArgumentException('difficulty must be between 1 and 3.');
        }
    }

    /**
     * @param  array<string, mixed>  $validated  snake_case, as C2's POST body
     */
    public static function fromValidated(array $validated): self
    {
        $mode = AssessmentMode::from((string) $validated['mode']);

        return new self(
            mode: $mode,
            scopeType: AssessmentScope::from((string) $validated['scope_type']),
            scopeSlug: isset($validated['scope_slug']) && $validated['scope_slug'] !== ''
                ? (string) $validated['scope_slug']
                : null,
            questionCount: (int) $validated['question_count'],
            difficulty: isset($validated['difficulty']) ? (int) $validated['difficulty'] : null,
            // An exam is always timed: a certificate must not be earnable at leisure.
            timed: $mode === AssessmentMode::Exam || (bool) ($validated['timed'] ?? false),
            proctored: (bool) ($validated['proctored'] ?? false),
            title: isset($validated['title']) && trim((string) $validated['title']) !== ''
                ? trim((string) $validated['title'])
                : null,
        );
    }
}

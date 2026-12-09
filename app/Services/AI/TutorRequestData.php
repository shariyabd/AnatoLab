<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Services\AI\Context\ViewContext;

/**
 * A validated tutor request, on its way from a FormRequest into the service.
 *
 * Exists so AITutorService::respond() takes two arguments instead of six, and
 * so nothing ever hands a service a Request or a `$request->all()` array
 * (docs/engineering.md invariant 7).
 *
 * Note what is *not* here: no education level, no lesson title, no organ name.
 * Those are resolved server-side from the authenticated user and from the
 * database. A client-supplied lesson title would be unverified text going
 * straight into a prompt, which is the cheapest prompt-injection surface a
 * tutor can have.
 */
final readonly class TutorRequestData
{
    /**
     * @param  string  $question  the student's own words; empty for an `explain`
     *                            request, which has no question of its own
     * @param  string|null  $organSlug  what is on screen, if anything
     * @param  int|null  $structureId  what is selected, if anything
     * @param  int|null  $conversationId  thread to continue; ownership is checked
     *                                    in the service, never trusted from here
     * @param  int|null  $questionId  the quiz question a hint is for. Only its
     *                                stem and option labels ever reach a prompt;
     *                                visibility is checked in the service
     * @param  TutorIntent|null  $intent  the Point-and-Ask question (handover 22)
     * @param  string|null  $lessonSlug  a published lesson the student is in; only
     *                                   its server-side title reaches a prompt
     * @param  ViewContext|null  $view  the 3D view when the student asked
     */
    public function __construct(
        public TutorTask $task,
        public string $question = '',
        public ?string $organSlug = null,
        public ?int $structureId = null,
        public ?int $conversationId = null,
        public ?int $questionId = null,
        public ?TutorIntent $intent = null,
        public ?string $lessonSlug = null,
        public ?ViewContext $view = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(TutorTask $task, array $validated): self
    {
        return new self(
            task: $task,
            question: trim((string) ($validated['question'] ?? '')),
            organSlug: isset($validated['organSlug']) ? (string) $validated['organSlug'] : null,
            structureId: isset($validated['structureId']) ? (int) $validated['structureId'] : null,
            conversationId: isset($validated['conversationId']) ? (int) $validated['conversationId'] : null,
            // Handover 18 C3 names the field `question_id`; the tutor's other
            // fields are camelCase, so both spellings are accepted.
            questionId: match (true) {
                isset($validated['questionId']) => (int) $validated['questionId'],
                isset($validated['question_id']) => (int) $validated['question_id'],
                default => null,
            },
            intent: isset($validated['intent']) ? TutorIntent::tryFrom((string) $validated['intent']) : null,
            lessonSlug: isset($validated['lesson_slug']) ? (string) $validated['lesson_slug'] : null,
            view: isset($validated['view']) && is_array($validated['view']) ? ViewContext::fromValidated($validated['view']) : null,
        );
    }
}

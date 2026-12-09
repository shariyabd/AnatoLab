<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt\Fragments;

use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;

/**
 * The Point-and-Ask question the student tapped (handover 22), as an
 * instruction on what the answer should be about. `free` adds nothing: the
 * student's own words are the instruction.
 */
final class IntentFragment implements PromptFragment
{
    public function key(): string
    {
        return 'point-intent';
    }

    public function appliesTo(PromptContext $context): bool
    {
        $intent = self::intentOf($context);

        return $context->task !== TutorTask::Hint && $intent !== null && $intent !== TutorIntent::Free;
    }

    public function render(PromptContext $context): string
    {
        $instruction = match (self::intentOf($context)) {
            TutorIntent::WhatIs => 'Say what the selected structure is: its name, what kind of structure it is, and where it sits. Point at it on the model.',
            TutorIntent::Function => 'Explain what the selected structure does, in one clear mechanism. Highlight it on the model.',
            TutorIntent::Importance => 'Explain why the selected structure matters to the organ and to the whole body — what would be lost without it.',
            TutorIntent::Connections => 'Explain what the selected structure is connected to and how (what flows in, what flows out, what sits next to it). Use a relate action for it.',
            TutorIntent::Failure => 'Explain, educationally, what happens to the body when this structure does not work properly. Name conditions only as examples of how the body is affected. '
                .'Never diagnose, never interpret symptoms, never recommend treatment; anyone worried about their own health should talk to a doctor.',
            TutorIntent::KeepHealthy => 'Give general, well-established healthy-habit guidance for this organ (for example activity, sleep, not smoking). '
                .'Educational only: no diet plans, supplements, doses or treatment, and say that personal health questions belong with a doctor.',
            default => '',
        };

        return $instruction === '' ? '' : "The student tapped a quick question. {$instruction}";
    }

    private static function intentOf(PromptContext $context): ?TutorIntent
    {
        return $context->intent !== null ? TutorIntent::tryFrom($context->intent) : null;
    }
}

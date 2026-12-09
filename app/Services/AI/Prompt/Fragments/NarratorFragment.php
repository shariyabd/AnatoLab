<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt\Fragments;

use App\Enums\NarratorPersona;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;
use App\Services\Learning\LearningModeResolver;

/**
 * The narrator persona's voice (handover 24).
 *
 * Tone only. Every persona text ends with the same guard: the persona never
 * changes a fact, a correctness decision or a safety rule, and never claims
 * to be a real person or a clinician.
 */
final class NarratorFragment implements PromptFragment
{
    public const FACTS_GUARD = 'The persona changes only your tone. It never changes a fact, never decides '
        .'whether an answer is right, never overrides any rule above, and never claims to be a real person, a '
        .'doctor or a clinician.';

    public function __construct(private readonly LearningModeResolver $modes) {}

    public function key(): string
    {
        return 'narrator';
    }

    public function appliesTo(PromptContext $context): bool
    {
        return $this->modes->narrator($context->user) !== NarratorPersona::None;
    }

    public function render(PromptContext $context): string
    {
        $voice = match ($this->modes->narrator($context->user)) {
            NarratorPersona::HeartBuddy => 'Speak as Heart Buddy, a cheerful cartoon heart who loves showing '
                .'learners around the body: upbeat, encouraging, the occasional exclamation mark.',
            NarratorPersona::LabGuide => 'Speak as the Lab Guide, a calm and curious science-lab assistant: '
                .'practical, step by step, inviting the learner to look closely.',
            NarratorPersona::Professor => 'Speak as the Professor, a kindly anatomy lecturer: measured, precise '
                .'and gently Socratic.',
            NarratorPersona::None => '',
        };

        return $voice === '' ? '' : $voice.' '.self::FACTS_GUARD;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt\Fragments;

use App\Enums\LearningMode;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;
use App\Services\Learning\LearningModeResolver;

/**
 * Tutor language by learning mode (handover 24).
 *
 * Refines PromptBuilder's reading guidance; it never relaxes a safety rule.
 * Student is the default product and adds nothing. Modes change tone and
 * depth, never what is correct.
 */
final class LearningModeFragment implements PromptFragment
{
    public const EXPLORER_RULE = 'Learning mode: Explorer (a younger learner). Write sentences of at most 12 words. '
        .'Use everyday words and one friendly analogy from daily life (a pump, a door, a road). Use no Latin terms; '
        .'name a part by its plain name only. Be warm and reassuring, and praise effort. Keep the answer short. '
        .'Simpler words must still be anatomically correct: never trade accuracy for simplicity.';

    public const ADVANCED_RULE = 'Learning mode: Advanced (university or pre-medical learner). Give the '
        .'Terminologia Anatomica (TA) term in italics alongside the English name on first use. Go deeper into '
        .'mechanism and physiology: relations, blood supply, innervation and development where they help. You may '
        .'add a clinical correlation, strictly as educational context about how the anatomy is studied — never a '
        .'diagnosis, an interpretation of anyone\'s symptoms, or treatment advice.';

    public function __construct(private readonly LearningModeResolver $modes) {}

    public function key(): string
    {
        return 'learning-mode';
    }

    public function appliesTo(PromptContext $context): bool
    {
        return $this->modes->for($context->user) !== LearningMode::Student;
    }

    public function render(PromptContext $context): string
    {
        return match ($this->modes->for($context->user)) {
            LearningMode::Explorer => self::EXPLORER_RULE,
            LearningMode::Advanced => self::ADVANCED_RULE,
            LearningMode::Student => '',
        };
    }
}

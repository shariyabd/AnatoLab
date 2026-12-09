<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt;

/**
 * A piece of system-prompt text contributed by a feature (handover 21).
 *
 * Implementations are tagged `ai.prompt-fragments` in their own service
 * provider; PromptFragmentRegistry collects them and PromptBuilder appends
 * them. This is how new prompt text arrives after handover 21: PromptBuilder
 * itself is closed for edits (final PRD program §2 rule 9).
 */
interface PromptFragment
{
    /** Stable identifier; fragments render in ascending key order. */
    public function key(): string;

    public function appliesTo(PromptContext $context): bool;

    /** Plain text. An empty string contributes nothing. */
    public function render(PromptContext $context): string;
}

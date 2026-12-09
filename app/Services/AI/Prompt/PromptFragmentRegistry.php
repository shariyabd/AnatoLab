<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt;

/**
 * Every prompt fragment tagged `ai.prompt-fragments`, in key order.
 *
 * Sorted by key rather than by registration order so the prompt a student's
 * question produces does not depend on the order service providers boot in.
 */
final class PromptFragmentRegistry
{
    /** Tag fragments with this in a service provider to have them appended. */
    public const TAG = 'ai.prompt-fragments';

    /** @var list<PromptFragment> */
    private readonly array $fragments;

    /**
     * @param  iterable<PromptFragment>  $fragments  tagged 'ai.prompt-fragments'
     */
    public function __construct(iterable $fragments = [])
    {
        $sorted = [];

        foreach ($fragments as $fragment) {
            $sorted[] = $fragment;
        }

        usort($sorted, static fn (PromptFragment $a, PromptFragment $b): int => strcmp($a->key(), $b->key()));

        $this->fragments = $sorted;
    }

    /**
     * The applicable fragments' text, blank-line separated; '' when none apply.
     */
    public function render(PromptContext $context): string
    {
        $parts = [];

        foreach ($this->fragments as $fragment) {
            if (! $fragment->appliesTo($context)) {
                continue;
            }

            $text = trim($fragment->render($context));

            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return implode("\n\n", $parts);
    }
}

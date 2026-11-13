<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\I18n\Phrase;

/**
 * The four multipliers in the mastery formula (docs/architecture.md §10).
 *
 * An enum rather than four string literals because the recommendation reason
 * is templated per factor, and the templates and the factors have to stay in
 * step: adding a fifth term to the formula should not compile until somebody
 * has written the sentence explaining it to a student.
 *
 * These values reach the client inside a recommendation, so they are contract
 * — mirrored in resources/js/types/progress.ts.
 */
enum MasteryFactor: string
{
    case Accuracy = 'accuracy';
    case Recency = 'recency';
    case HintReliance = 'hint_reliance';
    case Coverage = 'coverage';

    /**
     * What a student should read when this factor is the weakest one.
     *
     * Templated, never generated. docs/architecture.md §10 is explicit that
     * the LLM does not write recommendation reasons, and PRD §15's example
     * sentence is the shape these follow: name the strength, name the gap.
     * The sentences live in lang/<locale>/progress.php.
     */
    public function reason(?string $locale = null): string
    {
        // One key per case, spelled out: a fifth factor without a sentence is
        // an unhandled match arm, not a silently missing translation.
        $key = match ($this) {
            self::Accuracy => 'progress.factor.accuracy',
            self::Recency => 'progress.factor.recency',
            self::HintReliance => 'progress.factor.hint_reliance',
            self::Coverage => 'progress.factor.coverage',
        };

        return Phrase::get($key, [], $locale ?? app()->getLocale());
    }
}

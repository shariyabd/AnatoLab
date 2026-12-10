<?php

declare(strict_types=1);

namespace App\Services\Demo;

/**
 * Is this free text asking to be shown something? (handover 30)
 *
 * Deterministic, and checks English and Bangla whatever the page locale:
 * students switch language mid-sentence. A "no" here means the tutor's reply
 * carries no show-me offer and no model is asked to pick a pathway.
 */
final class ShowMeRequestDetector
{
    /** English phrases, matched on whole words. */
    private const EN = [
        '\bshow me\b',
        '\bdemonstrat\w*',
        '\bwalk me through\b',
        '\btake me through\b',
        '\bhow does\b.*\b(travel|travels|flow|flows|move|moves|go|goes)\b',
        '\bpath (of|taken by)\b',
        '\btrace\b',
    ];

    /** Bangla phrases, as literal pieces; `…` joins two pieces with anything between. */
    private const BN = [
        ['দেখাও'],
        ['দেখান'],
        ['দেখিয়ে দাও'],
        ['দেখাতে পারো'],
        ['কীভাবে', 'যায়'],
        ['কীভাবে', 'প্রবাহিত'],
    ];

    public function isShowMe(string $text): bool
    {
        $normalised = ShowMeText::normalise($text);

        if ($normalised === '') {
            return false;
        }

        foreach (self::EN as $pattern) {
            if (preg_match('/'.$pattern.'/u', $normalised) === 1) {
                return true;
            }
        }

        foreach (self::BN as $pieces) {
            $quoted = array_map(static fn (string $piece): string => preg_quote(ShowMeText::normalise($piece), '/'), $pieces);

            if (preg_match('/'.implode('.*', $quoted).'/u', $normalised) === 1) {
                return true;
            }
        }

        return false;
    }
}

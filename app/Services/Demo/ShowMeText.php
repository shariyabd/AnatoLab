<?php

declare(strict_types=1);

namespace App\Services\Demo;

/**
 * Text normalisation shared by the show-me detector and pathway matcher.
 *
 * Lower-cased (mb), punctuation stripped to spaces with Bangla letters and
 * vowel signs kept, zero-width joiners dropped, whitespace collapsed. Bangla
 * letters typed with a separate nukta (য + ়) are folded into their
 * precomposed form, so the same word typed on two keyboards compares equal.
 */
final class ShowMeText
{
    private const NUKTA_FOLDS = [
        "\u{09AF}\u{09BC}" => "\u{09DF}", // য়
        "\u{09A1}\u{09BC}" => "\u{09DC}", // ড়
        "\u{09A2}\u{09BC}" => "\u{09DD}", // ঢ়
    ];

    public static function normalise(string $text): string
    {
        $text = strtr($text, self::NUKTA_FOLDS);
        $text = str_replace(["\u{200C}", "\u{200D}"], '', $text);
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[^\p{L}\p{M}\p{N}\s]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return list<string>
     */
    public static function tokens(string $text): array
    {
        $normalised = self::normalise($text);

        return $normalised === '' ? [] : explode(' ', $normalised);
    }
}

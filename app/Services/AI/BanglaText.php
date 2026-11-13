<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * The little Bangla grammar the tutor's templates need (handover 19).
 *
 * Template sentences join a stored name to a case ending — "পাকস্থলীর",
 * "হৃৎপিণ্ডের", "যকৃতের" — and Bangla chooses the ending by how the word ends,
 * not by the word. Getting it wrong reads as machine text at once, so the rule
 * lives here once rather than as a guess in every template.
 */
final class BanglaText
{
    /** Dependent vowel signs: a word ending on one of these takes -র. */
    private const VOWEL_SIGNS = ['া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', 'ো', 'ৌ'];

    /** Independent vowels, for the rare word that ends on one. */
    private const VOWELS = ['অ', 'আ', 'ই', 'ঈ', 'উ', 'ঊ', 'ঋ', 'এ', 'ঐ', 'ও', 'ঔ'];

    private const DIGITS = [
        '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
        '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
    ];

    /**
     * The possessive ("of") form: পাকস্থলী → পাকস্থলীর, হৃৎপিণ্ড → হৃৎপিণ্ডের,
     * যকৃৎ → যকৃতের. A name in Latin script takes "-এর".
     */
    public static function genitive(string $word): string
    {
        $word = trim($word);

        if ($word === '') {
            return $word;
        }

        if (str_ends_with($word, 'ৎ')) {
            return mb_substr($word, 0, -1).'তের';
        }

        return $word.self::genitiveSuffix($word);
    }

    /**
     * Only the ending, for a name that is wrapped in Markdown: **ফান্ডাস**এর
     * would be wrong, **ফান্ডাস**ের is what a reader expects.
     */
    public static function genitiveSuffix(string $word): string
    {
        $last = mb_substr(trim($word), -1);

        if ($last === '' || preg_match('/\p{Bengali}/u', $last) !== 1) {
            return '-এর';
        }

        if ($last === 'ৎ') {
            // Only reachable through the suffix-only path; the full form
            // rewrites the letter (genitive()).
            return '-এর';
        }

        if (in_array($last, self::VOWEL_SIGNS, true) || in_array($last, self::VOWELS, true)) {
            return 'র';
        }

        return 'ের';
    }

    /**
     * The locative ("in/into") form: মহাধমনি → মহাধমনিতে, নিলয় → নিলয়ে.
     */
    public static function locativeSuffix(string $word): string
    {
        $last = mb_substr(trim($word), -1);

        if ($last === '' || preg_match('/\p{Bengali}/u', $last) !== 1 || $last === 'ৎ') {
            return '-এ';
        }

        if (in_array($last, self::VOWEL_SIGNS, true) || in_array($last, self::VOWELS, true)) {
            return 'তে';
        }

        return 'ে';
    }

    /** ASCII digits to Bangla digits: "72%" → "৭২%". */
    public static function digits(string $text): string
    {
        return strtr($text, self::DIGITS);
    }

    /**
     * "ক, খ ও গ" — Bangla joins the last item with ও, and never with a comma.
     *
     * @param  list<string>  $items
     */
    public static function list(array $items): string
    {
        if (count($items) < 2) {
            return $items[0] ?? '';
        }

        return implode(', ', array_slice($items, 0, -1)).' ও '.$items[count($items) - 1];
    }

    /** True when the text is mostly Bangla script. */
    public static function isBangla(string $text): bool
    {
        $bangla = preg_match_all('/\p{Bengali}/u', $text);
        $latin = preg_match_all('/[A-Za-z]/', $text);

        return $bangla > 0 && $bangla >= $latin;
    }
}

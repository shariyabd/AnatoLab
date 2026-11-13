<?php

declare(strict_types=1);

namespace App\Support\I18n;

/**
 * Server-built prose in a given locale (handover 19, lane B-SERVICE-I18N).
 *
 * A thin wrapper over Laravel's translator for the lang/<locale>/*.php domain
 * files (progress, missions, exams, simulation). It exists for two reasons:
 *
 * - **The locale is always explicit.** Services are handed a locale and pass it
 *   here; nothing reads the request's locale on their behalf (invariant 1).
 * - **Numbers read in the locale's digits.** Bangla text writes ৩, not 3, so
 *   every int or float parameter is rendered in Bangla digits for `bn`.
 *   String parameters are left alone — they are names, already translated.
 */
final class Phrase
{
    private const BANGLA_DIGITS = [
        '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
        '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
    ];

    /**
     * @param  array<string, string|int|float>  $params
     */
    public static function get(string $key, array $params, string $locale): string
    {
        $line = __($key, self::params($params, $locale), $locale);

        return is_string($line) ? $line : $key;
    }

    /**
     * A pluralised line: `'one form|other form'`, chosen by `$count`.
     *
     * `:count` is replaced with the count in the locale's digits.
     *
     * @param  array<string, string|int|float>  $params
     */
    public static function choice(string $key, int $count, array $params, string $locale): string
    {
        return trans_choice($key, $count, self::params(['count' => $count] + $params, $locale), $locale);
    }

    /**
     * ASCII digits → the locale's digits. A no-op for every locale but `bn`.
     */
    public static function digits(string $text, string $locale): string
    {
        return $locale === Locale::Bn->value ? strtr($text, self::BANGLA_DIGITS) : $text;
    }

    /**
     * @param  array<string, string|int|float>  $params
     * @return array<string, string>
     */
    private static function params(array $params, string $locale): array
    {
        $out = [];

        foreach ($params as $name => $value) {
            $out[$name] = is_string($value) ? $value : self::digits((string) $value, $locale);
        }

        return $out;
    }
}

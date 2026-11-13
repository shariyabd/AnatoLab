<?php

declare(strict_types=1);

namespace App\Support\I18n;

/**
 * The interface languages AnatoLab ships (handover 19, contract C3).
 *
 * English is the base: every content table's own columns are English, every
 * UI catalog is complete in English, and anything missing in another locale
 * falls back to it. Adding a locale means a case here, a `lang/<code>/`
 * directory, and nothing else in the pipeline.
 */
enum Locale: string
{
    case En = 'en';
    case Bn = 'bn';

    public static function default(): self
    {
        return self::En;
    }

    /** The locale's name in English — for admin screens and logs. */
    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Bn => 'Bangla',
        };
    }

    /** The locale's name in its own language — what the switcher shows. */
    public function nativeLabel(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Bn => 'বাংলা',
        };
    }

    /**
     * BCP 47 tag for `Intl` on the client and for speech voices: Bangla digits
     * and grouping come from `bn-BD`; English uses day-month-year dates.
     */
    public function intlTag(): string
    {
        return match ($this) {
            self::En => 'en-GB',
            self::Bn => 'bn-BD',
        };
    }

    public function isDefault(): bool
    {
        return $this === self::default();
    }

    /**
     * Lenient parse for values from outside the application — a cookie, a
     * header, a legacy session. Accepts `bn`, `BN`, `bn-BD`, `bn_IN`; returns
     * null for anything that is not a supported language.
     */
    public static function fromLoose(mixed $value): ?self
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $primary = strtok(str_replace('_', '-', trim($value)), '-');

        if ($primary === false) {
            return null;
        }

        $primary = strtolower($primary);

        return self::tryFrom($primary);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * The shape Inertia shares as `locales`.
     *
     * @return list<array{code: string, label: string, nativeLabel: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'code' => $case->value,
                'label' => $case->label(),
                'nativeLabel' => $case->nativeLabel(),
            ],
            self::cases(),
        );
    }
}

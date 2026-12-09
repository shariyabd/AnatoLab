<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;

/**
 * The one-tap questions of Point-and-Ask (handover 22).
 *
 * Six questions a student can ask about whatever is selected, plus `free` for
 * a question in their own words. The wording lives in
 * lang/<locale>/ui/point-ask.json (`point-ask.intent.<value>.label` and
 * `.question`), so the chips and the server read the same strings.
 */
enum TutorIntent: string
{
    case WhatIs = 'what_is';
    case Function = 'function';
    case Importance = 'importance';
    case Connections = 'connections';
    case Failure = 'failure';
    case KeepHealthy = 'keep_healthy';
    case Free = 'free';

    /** The chip text, short. */
    public function label(?string $locale = null): string
    {
        return $this->catalogString('label', $locale);
    }

    /** The full question the chip sends, in the student's language. */
    public function defaultQuestion(string $locale): string
    {
        return $this->catalogString('question', $locale);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    private function catalogString(string $field, ?string $locale): string
    {
        $resolved = Locale::fromLoose($locale ?? app()->getLocale()) ?? Locale::default();
        $line = app(TranslationCatalog::class)->get("point-ask.intent.{$this->value}.{$field}", $resolved);

        return is_string($line) && $line !== '' ? $line : $this->value;
    }
}

<?php

declare(strict_types=1);

namespace App\Support\I18n;

use Illuminate\Database\Eloquent\Model;

/**
 * Structured JSON content in one locale, with its structure kept English
 * (handover 19, contract C3).
 *
 * A translated JSON field — a lesson's `content`, a mission's or simulation's
 * `configuration`, an organ story's `needs` — is stored as a whole JSON copy
 * per locale. Taking that copy verbatim would let a translation change an
 * identifier (`structure_id`, `reference`, an action id, a threshold's `when`)
 * and break grading or the engine. So only **text** is taken from it: a string
 * leaf is replaced when it sits under one of the TEXT_KEYS, at the same path,
 * and the translated value is a non-empty string. Everything else — numbers,
 * booleans, identifiers, the shape of lists — always comes from the English
 * base. An untranslated or missing leaf therefore reads as English, never as
 * a blank or a broken step.
 *
 * Lists are matched by position, maps by key.
 */
final class LocalizedJson
{
    /**
     * Keys whose string leaves (at any depth below them) are prose.
     *
     * An allowlist on purpose: a key missing here leaves English showing,
     * which is visible and harmless; a denylist that missed an identifier
     * would let a translator break an answer key.
     */
    public const TEXT_KEYS = [
        'baseline_label',
        'body',
        'caption',
        'description',
        'detail',
        'explanation',
        'explanations',
        'heading',
        'hint',
        'instruction',
        'label',
        'message',
        'name',
        'outcomes',
        'partner',
        'placeholder',
        'prompt',
        'question',
        'summary',
        'text',
        'title',
        'unit',
        'value',
    ];

    /**
     * One JSON field of a translatable model, in the given locale.
     *
     * `$allText` is for a field that is prose all the way down — a plain list
     * of sentences such as a condition's `signs` — where there is no key to
     * say so.
     *
     * @param  Model  $model  a model using HasTranslations
     */
    public static function field(Model $model, string $field, string $locale, bool $allText = false): mixed
    {
        $base = $model->getAttribute($field);

        if (! method_exists($model, 'translated')) {
            return $base;
        }

        return self::overlay($base, $model->translated($field, $locale), $allText);
    }

    /**
     * The base value with the translation's prose laid over it.
     */
    public static function overlay(mixed $base, mixed $translated, bool $inText = false): mixed
    {
        if (is_string($base)) {
            return $inText && is_string($translated) && trim($translated) !== '' ? $translated : $base;
        }

        if (! is_array($base)) {
            return $base;
        }

        if (! is_array($translated)) {
            return $base;
        }

        $result = [];

        foreach ($base as $key => $value) {
            $childInText = $inText || (is_string($key) && in_array($key, self::TEXT_KEYS, strict: true));
            $result[$key] = self::overlay($value, $translated[$key] ?? null, $childInText);
        }

        return $result;
    }
}

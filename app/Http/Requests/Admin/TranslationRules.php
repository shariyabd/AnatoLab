<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Services\Admin\ContentTranslationService;

/**
 * Validation for the editors' Bangla tab (handover 19, lane C4).
 *
 * Shape: `translations.<locale>.<field>`, where the locale is any non-base
 * locale and the fields are the ones ContentTranslationService lists for the
 * model. Every value is optional — a blank one means "not translated", and
 * the reader then gets the English. A question adds
 * `translations.<locale>.options.<option-key>`.
 *
 * The block is optional as a whole, so an older client (or a test) that
 * posts only the English fields keeps working and changes no translation.
 */
final class TranslationRules
{
    /**
     * @param  class-string  $type
     * @return array<string, mixed>
     */
    public static function for(string $type, bool $withOptions = false): array
    {
        $locales = ContentTranslationService::editableLocales();
        $rules = [
            'translations' => ['sometimes', 'array:'.implode(',', $locales)],
        ];

        foreach ($locales as $locale) {
            $fields = ContentTranslationService::fieldsFor($type);
            $allowed = array_keys($fields);

            if ($withOptions) {
                $allowed[] = 'options';
            }

            $rules["translations.{$locale}"] = ['sometimes', 'array:'.implode(',', $allowed)];

            foreach ($fields as $field => $spec) {
                $rules["translations.{$locale}.{$field}"] = ['nullable', 'string', "max:{$spec['max']}"];
            }

            if ($withOptions) {
                $rules["translations.{$locale}.options"] = ['sometimes', 'array', 'max:8'];
                $rules["translations.{$locale}.options.*"] = ['nullable', 'string', 'max:'.ContentTranslationService::OPTION_MAX];
            }
        }

        return $rules;
    }

    /**
     * Readable attribute names for the translated fields' error messages —
     * "Bangla name", not "translations.bn.name".
     *
     * @param  class-string  $type
     * @return array<string, string>
     */
    public static function attributes(string $type, bool $withOptions = false): array
    {
        $attributes = [];

        foreach (ContentTranslationService::editableLocales() as $locale) {
            foreach (array_keys(ContentTranslationService::fieldsFor($type)) as $field) {
                $attributes["translations.{$locale}.{$field}"] = __('admin.attributes.translated', [
                    'field' => __("admin.attributes.fields.{$field}"),
                ]);
            }

            if ($withOptions) {
                $attributes["translations.{$locale}.options.*"] = __('admin.attributes.translated', [
                    'field' => __('admin.attributes.fields.option'),
                ]);
            }
        }

        return $attributes;
    }

    /**
     * The submitted translations, per locale, or an empty array when the form
     * sent none.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function values(AdminRequest $request): array
    {
        $validated = $request->validated('translations');

        if (! is_array($validated)) {
            return [];
        }

        $values = [];

        foreach ($validated as $locale => $fields) {
            if (is_string($locale) && is_array($fields)) {
                $values[$locale] = $fields;
            }
        }

        return $values;
    }
}

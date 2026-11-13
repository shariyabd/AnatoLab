import type { ContentTranslation } from '@/types/admin'

/**
 * Form state for the editors' Bangla tab (handover 19, lane C4).
 *
 * `translations.<locale>.<field>` is what the admin FormRequests validate and
 * ContentTranslationService writes; a question adds
 * `translations.<locale>.options.<option-key>`. Blank means "not translated"
 * — the reader falls back to the English base column.
 */
export type TranslationValues = Record<string, string | Record<string, string>>
export type TranslationForm = Record<string, TranslationValues>

/** Seed the form from the server's payloads — one entry per editable locale. */
export function seedTranslations(
  payloads: readonly ContentTranslation[] | undefined,
): TranslationForm {
  const form: TranslationForm = {}

  for (const payload of payloads ?? []) {
    const values: TranslationValues = {}

    for (const field of payload.fields) values[field.field] = field.value

    if (payload.options !== undefined) {
      const options: Record<string, string> = {}
      for (const option of payload.options) options[option.value] = option.label
      values.options = options
    }

    form[payload.locale] = values
  }

  return form
}

/** How many of a locale's text fields hold a translation. */
export function translatedCount(
  values: TranslationValues | undefined,
  fields: readonly string[],
): number {
  if (values === undefined) return 0

  return fields.filter((field) => {
    const value = values[field]

    return typeof value === 'string' && value.trim() !== ''
  }).length
}

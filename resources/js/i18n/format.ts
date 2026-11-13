/**
 * Pure formatting and lookup for the i18n layer — handover 19 (C3).
 *
 * No Vue, no Inertia: everything here takes the locale and the catalog as
 * arguments, so it is unit-testable on its own and usable from code that runs
 * outside a component (a composable's callback, a chart formatter).
 * `useI18n()` binds these to the shared Inertia props.
 */

/** The locales the server shares. Mirrors App\Support\I18n\Locale. */
export type LocaleCode = 'en' | 'bn'

export type Messages = Readonly<Record<string, string>>

export type TranslateParams = Readonly<Record<string, string | number | null | undefined>>

export const DEFAULT_LOCALE: LocaleCode = 'en'

/**
 * BCP 47 tag for `Intl`. `bn-BD` gives Bangla digits (০১২৩…) and Bangladeshi
 * grouping; `en-GB` gives day-month-year dates. Mirrors Locale::intlTag().
 */
export function intlTag(locale: string): string {
  return locale === 'bn' ? 'bn-BD' : 'en-GB'
}

export function isLocaleCode(value: unknown): value is LocaleCode {
  return value === 'en' || value === 'bn'
}

export function formatNumber(
  locale: string,
  value: number,
  options?: Intl.NumberFormatOptions,
): string {
  if (!Number.isFinite(value)) return String(value)

  return new Intl.NumberFormat(intlTag(locale), options).format(value)
}

/**
 * Dates: a Date, an ISO string, or epoch milliseconds. An unparseable value is
 * returned as it came rather than rendered as "Invalid Date".
 */
export function formatDate(
  locale: string,
  value: Date | string | number,
  options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' },
): string {
  const date = value instanceof Date ? value : new Date(value)

  if (Number.isNaN(date.getTime())) return String(value)

  return new Intl.DateTimeFormat(intlTag(locale), options).format(date)
}

/**
 * Chooses a plural form. A message with forms is `one|other`, split on `|`:
 * the first form when `Intl.PluralRules` says "one", the last otherwise. A
 * message with a single form is returned unchanged. (Bangla's rules put both
 * 0 and 1 in "one", which is right: "০টি ফলাফল" and "১টি ফলাফল" share a form.)
 */
export function selectPlural(message: string, count: number, locale: string): string {
  if (!message.includes('|')) return message

  const forms = message.split('|')
  const category = new Intl.PluralRules(intlTag(locale)).select(count)

  return (category === 'one' ? forms[0] : forms[forms.length - 1]) ?? message
}

/**
 * Replaces `{name}` placeholders. Numbers are formatted for the locale, so a
 * Bangla sentence gets Bangla digits without every call site calling n().
 * A placeholder with no matching param is left visible — a missing value
 * should be noticed, not silently blanked.
 */
export function interpolate(message: string, params: TranslateParams, locale: string): string {
  return message.replace(/\{(\w+)\}/g, (match, name: string) => {
    const value = params[name]

    if (value === undefined || value === null) return match

    return typeof value === 'number' ? formatNumber(locale, value) : value
  })
}

/**
 * The whole lookup: catalog → plural form (when `params.count` is a number) →
 * interpolation. A key the catalog lacks comes back as the key itself — the
 * server has already merged English under the current locale, so reaching
 * that branch means the string exists in no catalog at all.
 */
export function translate(
  messages: Messages,
  locale: string,
  key: string,
  params?: TranslateParams,
): string {
  const message = messages[key]

  if (message === undefined) return key

  const count = params?.count
  const form = typeof count === 'number' ? selectPlural(message, count, locale) : message

  return params === undefined ? form : interpolate(form, params, locale)
}

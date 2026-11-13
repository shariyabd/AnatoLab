import { computed, type ComputedRef } from 'vue'
import { usePage } from '@inertiajs/vue3'
import {
  DEFAULT_LOCALE,
  formatDate,
  formatNumber,
  intlTag,
  isLocaleCode,
  translate,
  type LocaleCode,
  type Messages,
  type TranslateParams,
} from './format'

/** One entry of the shared `locales` prop. Mirrors Locale::options(). */
export interface LocaleOption {
  readonly code: LocaleCode
  readonly label: string
  readonly nativeLabel: string
}

export interface I18n {
  /** Look up a catalog key: `t('shell.nav.explore')`, `t('x.count', { count: 3 })`. */
  t: (key: string, params?: TranslateParams) => string
  /** A number in the current locale — Bangla digits under `bn`. */
  n: (value: number, options?: Intl.NumberFormatOptions) => string
  /** A date in the current locale; `dateStyle: 'medium'` unless told otherwise. */
  d: (value: Date | string | number, options?: Intl.DateTimeFormatOptions) => string
  locale: ComputedRef<LocaleCode>
  locales: ComputedRef<readonly LocaleOption[]>
  /** BCP 47 tag for anything else that takes one (speech voices, `localeCompare`). */
  intlLocale: ComputedRef<string>
  /** Both shipped locales are left-to-right; exposed so markup never assumes it. */
  dir: ComputedRef<'ltr' | 'rtl'>
}

const EMPTY: Messages = Object.freeze({})
const FALLBACK_LOCALES: readonly LocaleOption[] = Object.freeze([
  { code: 'en', label: 'English', nativeLabel: 'English' },
  { code: 'bn', label: 'Bangla', nativeLabel: 'বাংলা' },
])

/**
 * The i18n composable — handover 19 (C3). See ./index.ts for the conventions.
 *
 * Reads the `locale`, `locales` and `messages` props HandleInertiaRequests
 * shares with every page, so it is reactive to a locale switch (which is just
 * an Inertia visit) with no store of its own. Tolerates their absence — an
 * error page rendered before the session started carries no shared props — by
 * falling back to English and to the key itself.
 */
export function useI18n(): I18n {
  const page = usePage()

  const locale = computed<LocaleCode>(() => {
    const value = page?.props?.locale

    return isLocaleCode(value) ? value : DEFAULT_LOCALE
  })

  const messages = computed<Messages>(() => page?.props?.messages ?? EMPTY)

  const locales = computed<readonly LocaleOption[]>(() => {
    const shared = page?.props?.locales

    return Array.isArray(shared) && shared.length > 0 ? shared : FALLBACK_LOCALES
  })

  return {
    t: (key, params) => translate(messages.value, locale.value, key, params),
    n: (value, options) => formatNumber(locale.value, value, options),
    d: (value, options) => formatDate(locale.value, value, options),
    locale,
    locales,
    intlLocale: computed(() => intlTag(locale.value)),
    dir: computed(() => 'ltr'),
  }
}

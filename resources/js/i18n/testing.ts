import type { LocaleCode, Messages } from './format'
import type { LocaleOption } from './useI18n'

/**
 * Test helpers for the i18n layer — handover 19 (C3). Imported by specs only;
 * nothing in the app bundle may import this file (it inlines every catalog).
 *
 * Mirrors App\Support\I18n\TranslationCatalog: files are flattened to
 * `<namespace>.<dotted.path>` and the requested locale is laid over English,
 * with empty strings treated as untranslated.
 */
const FILES = import.meta.glob<Record<string, unknown>>('../../../lang/*/ui/*.json', {
  eager: true,
  import: 'default',
})

function flatten(tree: Record<string, unknown>, prefix: string, into: Record<string, string>) {
  for (const [key, value] of Object.entries(tree)) {
    const full = `${prefix}.${key}`

    if (typeof value === 'string') {
      if (value !== '') into[full] = value
    } else if (typeof value === 'object' && value !== null) {
      flatten(value as Record<string, unknown>, full, into)
    }
  }
}

/** Only the strings `locale`'s own files define — no English underneath. */
export function ownStrings(locale: LocaleCode): Record<string, string> {
  const out: Record<string, string> = {}

  for (const [path, tree] of Object.entries(FILES)) {
    const match = /\/lang\/([^/]+)\/ui\/([^/]+)\.json$/.exec(path)

    if (match === null || match[1] !== locale || match[2] === undefined) continue

    flatten(tree, match[2], out)
  }

  return out
}

/** The merged catalog a page would receive for `locale`. */
export function catalog(locale: LocaleCode = 'en'): Messages {
  return locale === 'en' ? ownStrings('en') : { ...ownStrings('en'), ...ownStrings(locale) }
}

export const TEST_LOCALES: readonly LocaleOption[] = [
  { code: 'en', label: 'English', nativeLabel: 'English' },
  { code: 'bn', label: 'Bangla', nativeLabel: 'বাংলা' },
]

/** The three shared i18n props, ready to spread into a mocked `usePage().props`. */
export function i18nPageProps(locale: LocaleCode = 'en'): {
  locale: LocaleCode
  locales: readonly LocaleOption[]
  messages: Messages
} {
  return { locale, locales: TEST_LOCALES, messages: catalog(locale) }
}

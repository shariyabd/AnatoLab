/**
 * Localisation — handover 19 (contract C3).
 * ============================================================================
 *
 * AnatoLab ships English (`en`, the base) and Bangla (`bn`). There is no i18n
 * library: Laravel reads JSON catalogs, Inertia shares them, and this folder
 * looks strings up.
 *
 * WHERE STRINGS LIVE
 *
 *   lang/en/ui/<namespace>.json   English — complete, the source of truth
 *   lang/bn/ui/<namespace>.json   Bangla — anything missing falls back to English
 *
 *   One namespace per page or feature area, owned by that area's lane:
 *   `shell` (layout, header, nav, footer), `explore`, `lessons`, `quiz`,
 *   `atlas`, `living`, … The file name is the namespace: lower-case, kebab or
 *   snake case.
 *
 * KEY STYLE
 *
 *   - A file is a JSON object, nested for grouping. Keys are snake_case and
 *     describe the string's job, not its words: `search.no_match`, not
 *     `search.nothing_matches_try_an_organ`.
 *   - The full key is `<namespace>.<path>`: `shell.search.no_match`.
 *   - Placeholders are `{name}`: "Level {level} · {xp} XP". Numbers passed as
 *     numbers are formatted for the locale (Bangla digits under `bn`).
 *   - Plurals are `one|other`, chosen by the `count` param:
 *     "{count} result|{count} results". Bangla usually needs one form for
 *     both; write it twice ("{count}টি ফলাফল|{count}টি ফলাফল") so the shape
 *     matches the English.
 *   - Every Bangla key must exist in English, with the same placeholders —
 *     tests/Feature/I18n/TranslationCatalogTest.php fails the build otherwise.
 *     An empty string in the Bangla file means "not translated yet".
 *   - Nav entries: config/navigation.php keeps its English `label`; the
 *     shared nav uses `shell.nav.<key>` when the catalog has it. A lane adding
 *     a nav entry appends `nav.<key>` to both lang/{en,bn}/ui/shell.json.
 *
 * ADDING STRINGS FROM A LANE
 *
 *   1. Create or extend lang/en/ui/<your-namespace>.json and the bn twin.
 *   2. In the component: `const { t, n, d } = useI18n()`, then
 *      `{{ t('your-namespace.some_key', { count }) }}` in the template.
 *   3. In a Vitest spec that mounts it, spread `i18nPageProps()` from
 *      '@/i18n/testing' into the mocked page props so English renders.
 *   Nothing else: no registration, no build step. The server merges every
 *   file in lang/<locale>/ui/ into the shared `messages` prop.
 *
 * WHAT IS NOT HERE
 *
 *   - Content (organ names, lessons, questions) is translated in the database
 *     through App\Models\Concerns\HasTranslations; Resources send it already
 *     in the request's locale.
 *   - Validation and auth messages are Laravel's lang/<locale>/*.php.
 *   - resources/js/anatomy/** never localises: it emits keys and params, and
 *     the page that listens calls t() (C6).
 *
 * API: useI18n() → { t(key, params?), n(number, opts?), d(date, opts?),
 * locale, locales, intlLocale, dir }. The pure functions in ./format work
 * without Vue for code that runs outside a component.
 */
export { useI18n, type I18n, type LocaleOption } from './useI18n'
export {
  DEFAULT_LOCALE,
  formatDate,
  formatNumber,
  interpolate,
  intlTag,
  isLocaleCode,
  selectPlural,
  translate,
  type LocaleCode,
  type Messages,
  type TranslateParams,
} from './format'

/**
 * Keep `<html lang>` in step with the shared locale. The server renders it on
 * the first load; a switch is an Inertia visit that never reloads the
 * document, so app.ts calls this after every navigation. `lang` is what
 * selects the Bangla font stacks (`:lang(bn)` in theme.css), screen-reader
 * pronunciation and hyphenation.
 */
export function syncDocumentLocale(locale: unknown): void {
  if (typeof document === 'undefined' || typeof locale !== 'string' || locale === '') return

  const root = document.documentElement

  if (root.lang !== locale) root.lang = locale
}

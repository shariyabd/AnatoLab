import { computed } from 'vue'
import { translate, useI18n, type I18n, type LocaleCode, type TranslateParams } from '@/i18n'
import explore from '../../../../lang/en/ui/explore.json'

/**
 * `t()` for the shared viewer mount (ViewerStage and the callout it hangs off).
 *
 * ViewerStage is mounted by Quiz, Lessons, Missions, Simulations and Exams as
 * well as Explore, and some of those pages are converted to i18n by other
 * lanes on their own schedule. Where a host has no shared i18n props yet — or
 * a spec mocks Inertia without `usePage` — this falls back to the English
 * `explore` catalog instead of printing raw keys or throwing, so the stage
 * never goes blank for a page that has not been converted.
 *
 * Only the `explore.*` namespace is covered; that is all the stage uses.
 */
const ENGLISH: Record<string, string> = {}

function flatten(tree: Record<string, unknown>, prefix: string): void {
  for (const [key, value] of Object.entries(tree)) {
    const full = `${prefix}.${key}`
    if (typeof value === 'string') ENGLISH[full] = value
    else if (typeof value === 'object' && value !== null) {
      flatten(value as Record<string, unknown>, full)
    }
  }
}

flatten(explore as Record<string, unknown>, 'explore')

export function useStageI18n(): Pick<I18n, 't'> & { locale: I18n['locale'] } {
  let i18n: I18n | null = null

  try {
    i18n = useI18n()
  } catch {
    i18n = null
  }

  const fallbackLocale = computed<LocaleCode>(() => 'en')

  return {
    locale: i18n?.locale ?? fallbackLocale,
    t: (key: string, params?: TranslateParams): string => {
      const resolved = i18n?.t(key, params)
      if (resolved !== undefined && resolved !== key) return resolved
      return translate(ENGLISH, 'en', key, params)
    },
  }
}

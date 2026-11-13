/**
 * Strings for the tutor, the agents and the study coach — handover 19 (C3).
 *
 * A thin wrapper over the shared catalog (`useI18n`'s data: the `locale` and
 * `messages` props Inertia shares with every page) for the `tutor` and
 * `coach` namespaces, with one addition: those two namespaces' English strings
 * are bundled here as a last resort.
 *
 * The tutor panel and the study-plan card are embedded in other lanes' pages
 * (Explore, the dashboard) and are mounted by composables that run outside a
 * component, and some hosts — an error page, a spec that mocks Inertia without
 * `usePage` — share no catalog at all. Without the bundle those would show raw
 * keys ("tutor.panel.heading"); with it they show English, exactly as before
 * localisation. When the shared catalog is present it always wins, so Bangla
 * (and any later English edit) comes from the server as for every other page.
 *
 * Also exposes the BCP 47 tag speech features want: bn-BD for Bangla.
 */

import { computed, type ComputedRef } from 'vue'
import { usePage } from '@inertiajs/vue3'
import {
  DEFAULT_LOCALE,
  formatNumber,
  intlTag,
  isLocaleCode,
  translate,
  type LocaleCode,
  type Messages,
  type TranslateParams,
} from '@/i18n/format'
import enCoach from '../../../lang/en/ui/coach.json'
import enTutor from '../../../lang/en/ui/tutor.json'

function flatten(
  tree: Record<string, unknown>,
  prefix: string,
  into: Record<string, string>,
): void {
  for (const [key, value] of Object.entries(tree)) {
    const full = `${prefix}.${key}`
    if (typeof value === 'string') into[full] = value
    else if (typeof value === 'object' && value !== null) {
      flatten(value as Record<string, unknown>, full, into)
    }
  }
}

const BUNDLED: Messages = (() => {
  const out: Record<string, string> = {}
  flatten(enTutor as Record<string, unknown>, 'tutor', out)
  flatten(enCoach as Record<string, unknown>, 'coach', out)

  return Object.freeze(out)
})()

const EMPTY: Messages = Object.freeze({})

interface SharedProps {
  locale?: unknown
  messages?: Messages
}

/** The shared page props, or null where there is no Inertia page at all. */
function sharedProps(): { readonly props?: SharedProps } | null {
  try {
    return usePage() as unknown as { readonly props?: SharedProps }
  } catch {
    return null
  }
}

export interface TutorI18n {
  t: (key: string, params?: TranslateParams) => string
  n: (value: number, options?: Intl.NumberFormatOptions) => string
  locale: ComputedRef<LocaleCode>
  /** 'bn-BD' or 'en-GB' — for speech recognition and voice choice. */
  speechLang: ComputedRef<string>
}

export function useTutorI18n(): TutorI18n {
  const page = sharedProps()

  const locale = computed<LocaleCode>(() => {
    const value = page?.props?.locale

    return isLocaleCode(value) ? value : DEFAULT_LOCALE
  })

  const messages = computed<Messages>(() => page?.props?.messages ?? EMPTY)

  function t(key: string, params?: TranslateParams): string {
    const shared = messages.value

    if (shared[key] !== undefined) return translate(shared, locale.value, key, params)

    // Not in the shared catalog: the bundled English, formatted as English.
    return translate(BUNDLED, 'en', key, params)
  }

  return {
    t,
    n: (value, options) => formatNumber(locale.value, value, options),
    locale,
    speechLang: computed(() => intlTag(locale.value)),
  }
}

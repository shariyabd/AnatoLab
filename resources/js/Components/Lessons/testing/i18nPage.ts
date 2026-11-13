import { reactive } from 'vue'
import { i18nPageProps } from '@/i18n/testing'
import type { LocaleCode } from '@/i18n'

/**
 * A mutable Inertia page for the lessons, quiz, mission and simulation specs
 * (handover 19). Specs only: it inlines every catalog through '@/i18n/testing'.
 *
 * A spec mocks `@inertiajs/vue3` with `usePage: useTestPage`, so components
 * and composables read the real catalogs; `setTestLocale('bn')` switches a
 * mounted tree to Bangla the way a locale switch does in the app.
 */
export const testPage = reactive<{ props: Record<string, unknown> }>({
  props: { ...i18nPageProps('en') },
})

export function useTestPage(): typeof testPage {
  return testPage
}

export function setTestLocale(locale: LocaleCode): void {
  Object.assign(testPage.props, i18nPageProps(locale))
}

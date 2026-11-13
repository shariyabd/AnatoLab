import { reactive } from 'vue'
import { i18nPageProps } from '@/i18n/testing'
import type { LocaleCode } from '@/i18n'

/**
 * A mutable Inertia page for Explore specs (handover 19).
 *
 * Specs mock `@inertiajs/vue3` with `usePage: () => testPage`, so every
 * converted component reads real catalogs — and `setTestLocale('bn')` switches
 * a mounted tree to Bangla the way a locale switch does in the app. Specs only;
 * it inlines every catalog through '@/i18n/testing'.
 */
export const testPage = reactive<{ props: Record<string, unknown> }>({
  props: { ...i18nPageProps('en') },
})

export function setTestLocale(locale: LocaleCode): void {
  Object.assign(testPage.props, i18nPageProps(locale))
}

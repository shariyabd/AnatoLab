import { ref, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { syncDocumentLocale, useI18n } from '@/i18n'
import type { LocaleCode } from '@/i18n'

export const LOCALE_ENDPOINT = '/locale'

/**
 * Switching the interface language — handover 19 (C3).
 *
 * An Inertia POST to /locale. The server saves the choice (account, session,
 * cookie) and redirects back to the page the student is on; Inertia follows
 * that redirect as an ordinary visit, so the page's props — `messages`
 * included — come back in the new language without a document reload.
 * `preserveState` keeps the page's component state (an open organ, a half-
 * typed question) across it.
 *
 * `<html lang>` is written here on success, not left to app.ts's `navigate`
 * listener: the redirect lands on the same URL, which Inertia treats as a
 * history *replace*, and a replace never fires `navigate`. Without this the
 * document kept the old `lang` — Bangla font stacks and screen-reader
 * pronunciation on an English page.
 */
export function useLocaleSwitch(): {
  switching: Ref<boolean>
  switchTo: (code: LocaleCode) => void
} {
  const { locale } = useI18n()
  const switching = ref(false)

  function switchTo(code: LocaleCode): void {
    if (code === locale.value || switching.value) return

    switching.value = true

    router.post(
      LOCALE_ENDPOINT,
      { locale: code },
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: (page) => syncDocumentLocale(page.props.locale),
        onFinish: () => {
          switching.value = false
        },
      },
    )
  }

  return { switching, switchTo }
}

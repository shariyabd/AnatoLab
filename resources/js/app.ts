import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { syncDocumentLocale } from '@/i18n'
import { soundEngine } from '@/lib/sound'
import '../css/app.css'

const appName = import.meta.env.VITE_APP_NAME ?? 'AnatoLab'

/**
 * Keep `<meta name="csrf-token">` in step with the session.
 *
 * app.blade.php renders that tag once, when the document loads. Logging in and
 * registering both regenerate the session — and both are Inertia visits, so the
 * document is never reloaded and the tag goes on carrying the token from before
 * the rotation. Every `fetch` in resources/js/composables reads it, so the
 * tutor, quizzes, missions, simulations, lesson progress and analytics all
 * start failing with 419 the moment a student signs in, and keep failing until
 * they happen to reload the page.
 *
 * `HandleInertiaRequests` shares the current token with every response, so the
 * fix is to write it back after each navigation. Done here, once, rather than
 * in the six composables that read the tag: they are right to read it, and the
 * tag was the thing that was wrong.
 */
/**
 * The Inertia progress bar in the accent — handover 18 (C7).
 *
 * The bar is injected as its own <style> with a literal colour, so it cannot
 * reference a custom property. The token is read once from the resolved
 * stylesheet instead, so theme.css stays the only place the colour is written;
 * the fallback is that same token's value, for the instant before CSS applies.
 * accent-strong rather than accent: a 2px bar needs 3:1 on paper (SC 1.4.11).
 */
function accentColor(): string {
  const value = getComputedStyle(document.documentElement)
    .getPropertyValue('--color-accent-strong')
    .trim()

  return value === '' ? '#c0513c' : value
}

function syncCsrfToken(token: unknown): void {
  if (typeof token !== 'string' || token === '') return

  const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')

  if (meta !== null && meta.content !== token) {
    meta.content = token
  }
}

void createInertiaApp({
  title: (title) => (title ? `${title} · ${appName}` : appName),

  resolve: async (name) => {
    const pages = import.meta.glob<DefineComponent>('./Pages/**/*.vue')
    const page = pages[`./Pages/${name}.vue`]

    if (page === undefined) {
      throw new Error(`Inertia page not found: ./Pages/${name}.vue`)
    }

    const resolved = await page()

    // Every page gets the shell unless it opts out by setting its own layout.
    // Auth and error pages do; that is why this is a default, not a wrapper.
    resolved.default.layout ??= AppLayout

    return resolved
  },

  setup({ el, App, props, plugin }) {
    syncCsrfToken(props.initialPage.props.csrfToken)
    syncDocumentLocale(props.initialPage.props.locale)

    // `beforeUpdate` fires for every server response, including the redirect
    // that follows a login or a registration — which is the visit that
    // matters — and, unlike `success`, *before* the new page mounts. A page
    // that POSTs from onMounted (the dashboard's study plan) would otherwise
    // send the pre-login token and get a 419. History restores (back/forward)
    // fire neither event, so a stale token from an old history entry is never
    // written back.
    router.on('beforeUpdate', (event) => {
      syncCsrfToken(event.detail.page.props.csrfToken)
    })

    // Handover 19 (C3): a language switch is an Inertia visit, so the document
    // keeps the `lang` it was served with unless it is written back here.
    // `navigate` also covers back/forward, which restore an older locale's page.
    router.on('navigate', (event) => {
      syncDocumentLocale(event.detail.page.props.locale)
    })

    // Sound is synthesised on demand; the AudioContext may only start inside a
    // user gesture, so the engine waits for the first pointer or key press.
    soundEngine().installGestureUnlock()

    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el)
  },

  progress: {
    color: accentColor(),
    delay: 180,
  },
})

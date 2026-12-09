<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import NavLink from '@/Components/NavLink.vue'
import FlashMessage from '@/Components/FlashMessage.vue'
import CommandPalette from '@/Components/Shell/CommandPalette.vue'
import MobileNav from '@/Components/Shell/MobileNav.vue'
import NavMoreMenu from '@/Components/Shell/NavMoreMenu.vue'
import { DEFAULT_PRIMARY, fitCount, splitNav, useFlashcardsDue } from '@/Components/Shell/nav'
import LocaleSwitcher from '@/Components/Shell/LocaleSwitcher.vue'
import SoundToggle from '@/Components/Shell/SoundToggle.vue'
import UserMenu from '@/Components/Shell/UserMenu.vue'
import NarratorAvatar from '@/Components/Learning/NarratorAvatar.vue'
import { useLearningMode } from '@/composables/useLearningMode'
import { useI18n } from '@/i18n'

/**
 * The application shell — handover 15 Phase 1, completed by handover 18 (C7).
 *
 * **The data flow is unchanged.** Navigation still renders straight from the
 * shared `navigation` prop (config/navigation.php), so a feature adds an entry
 * there and never edits this file (docs/feature-plan.md §7.4). The desktop
 * pill bar, the mobile drawer and the command palette's "Go to" group all read
 * the same two lists.
 *
 * What handover 18 added, each where the handover 15 note said it would go
 * "the moment there is something behind it":
 *
 * - **Search.** A ⌘K / Ctrl+K command palette backed by GET /api/v1/search.
 *   The header pill opens it; so does `/` when focus is not in a text field.
 * - **Sound.** A global mute toggle for the synthesised cues (lib/sound.ts).
 * - **Account.** An initials avatar and menu in place of the bare name and
 *   log-out button.
 * - **Mobile.** Below `lg` the pill bar collapses into a hamburger and a
 *   focus-trapped drawer.
 * - **Page transition.** The page wrapper is keyed by Inertia component, so a
 *   new page fades in while a partial reload of the same page (Explore's organ
 *   switch) does not remount anything — the viewer must survive that.
 *
 * The header is sticky on a translucent paper ground with a backdrop blur, the
 * way the reference frame floats its chrome over the content.
 *
 * Handover 18 W2-INTEGRATE put the overflow (and Admin) behind a "More"
 * disclosure. Handover 19 made the split measured rather than fixed: with
 * eleven entries and Bangla labels a fixed "five at `lg`, seven at `xl`" let
 * More slide under the search button. A hidden, `aria-hidden` measuring row
 * holds every pill at its natural width; `measure()` works out the room
 * between the wordmark and the right-hand controls (keeping at least the round
 * search button) and shows as many pills as fit (nav.ts `fitCount`). A
 * ResizeObserver re-runs it when the bar resizes, a label changes language or
 * a web font arrives. The drawer and the palette still list everything.
 * Review carries a due-flashcards badge read from /api/v1/flashcards/stats.
 *
 * Handover 19 (C3): every string is a `shell.*` catalog key and the header
 * carries the EN / বাংলা switch (from `sm`; below that it is in the drawer and
 * the account menu). Nav labels arrive already localised from the server.
 */
const page = usePage()
const { t, n } = useI18n()
// Handover 24: presentation mode on the root; narrator avatar when one is chosen.
const { mode: learningMode, narrator } = useLearningMode()

// Optional chaining throughout: an error page rendered before the session
// started (a 500 thrown in early middleware) carries no shared props at all.
const user = computed(() => page.props.auth?.user ?? null)

const mainNav = computed(() => page.props.navigation?.main ?? [])
const adminNav = computed(() => page.props.navigation?.admin ?? [])
const allNav = computed(() => [...mainNav.value, ...adminNav.value])

const currentPath = computed(() => new URL(page.url, 'http://localhost').pathname)

const flashcardsDue = useFlashcardsDue(
  computed(() => user.value !== null && user.value !== undefined),
  currentPath,
)
const badges = computed(() => {
  const counts: Record<string, number> = {}
  if (flashcardsDue.value > 0) counts.review = flashcardsDue.value

  return counts
})
const visibleCount = ref(DEFAULT_PRIMARY)
const splitMain = computed(() => splitNav(mainNav.value, visibleCount.value, badges.value))
const hasMore = computed(() => splitMain.value.more.length > 0 || adminNav.value.length > 0)

/** The round search button is the least the right cluster may shrink to. */
const SEARCH_MIN_PX = 40

const navBar = ref<HTMLElement | null>(null)
const pillsWrap = ref<HTMLElement | null>(null)
const rightCluster = ref<HTMLElement | null>(null)
const rightFixed = ref<HTMLElement | null>(null)
const measurer = ref<HTMLElement | null>(null)

function gapOf(element: Element): number {
  return Number.parseFloat(getComputedStyle(element).columnGap) || 0
}

function measure(): void {
  const bar = navBar.value
  const wrap = pillsWrap.value
  const cluster = rightCluster.value
  const fixed = rightFixed.value
  const row = measurer.value

  // Below `lg` the pills are hidden and the drawer carries every entry.
  if (!bar || !wrap || !cluster || !fixed || !row || wrap.offsetParent === null) return

  const barRight =
    bar.getBoundingClientRect().right - (Number.parseFloat(getComputedStyle(bar).paddingRight) || 0)
  // The fixed controls sit flush right, so their left edge does not depend on
  // how many pills are showing — no feedback loop.
  const fixedLeft = barRight - fixed.getBoundingClientRect().width
  const available =
    fixedLeft - gapOf(cluster) - SEARCH_MIN_PX - gapOf(bar) - wrap.getBoundingClientRect().left - 1

  const pills = Array.from(row.querySelectorAll<HTMLElement>('[data-measure-pill]'))
  const origin = pills[0]?.getBoundingClientRect().left ?? 0
  const ends = pills.map((pill) => pill.getBoundingClientRect().right - origin)
  const moreWidth =
    row.querySelector<HTMLElement>('[data-measure-more]')?.getBoundingClientRect().width ?? 0

  visibleCount.value = fitCount(ends, moreWidth, available, gapOf(wrap), adminNav.value.length > 0)
}

let resizeObserver: ResizeObserver | null = null

watch([mainNav, adminNav], () => void nextTick(measure))

function isActive(href: string): boolean {
  const path = new URL(href, 'http://localhost').pathname

  return currentPath.value === path || currentPath.value.startsWith(`${path}/`)
}

const paletteOpen = ref(false)
const drawerOpen = ref(false)

const isMac = ref(false)

function isTypingTarget(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) return false

  return (
    target.isContentEditable ||
    target.tagName === 'INPUT' ||
    target.tagName === 'TEXTAREA' ||
    target.tagName === 'SELECT'
  )
}

function onGlobalKeydown(event: KeyboardEvent): void {
  if (user.value === null) return

  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    paletteOpen.value = !paletteOpen.value
  } else if (event.key === '/' && !paletteOpen.value && !isTypingTarget(event.target)) {
    event.preventDefault()
    paletteOpen.value = true
  }
}

onMounted(() => {
  isMac.value = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent)
  window.addEventListener('keydown', onGlobalKeydown)

  measure()
  if (typeof ResizeObserver === 'function') {
    resizeObserver = new ResizeObserver(() => measure())
    for (const element of [navBar.value, rightFixed.value, measurer.value]) {
      if (element) resizeObserver.observe(element)
    }
  }
  void document.fonts?.ready.then(() => measure())
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onGlobalKeydown)
  resizeObserver?.disconnect()
})
</script>

<template>
  <div
    class="flex min-h-screen flex-col bg-[var(--color-paper)] text-[var(--color-ink)]"
    :data-learning-mode="learningMode"
  >
    <!-- First tab stop on every page: skip the nav, reach the content. -->
    <a href="#main-content" class="skip-link">{{ t('shell.skip_to_content') }}</a>

    <header
      class="sticky top-0 z-40 border-b border-[var(--color-hairline)] bg-[color-mix(in_srgb,var(--color-paper)_86%,transparent)] backdrop-blur-md backdrop-saturate-150"
    >
      <!--
        The whole bar is the Main landmark, as it was before handover 18, so it
        exists at every width — below `lg` its links live in the drawer, but
        the hamburger that reaches them is still inside it.
      -->
      <!--
        The measuring row: every main entry as a pill at its natural width,
        plus the More button. Invisible, inert and hidden from assistive tech;
        it exists only so measure() can read widths in the current language.
      -->
      <div
        v-if="mainNav.length > 0"
        class="pointer-events-none invisible absolute inset-x-0 top-0 h-0 overflow-hidden"
        aria-hidden="true"
        inert
      >
        <div ref="measurer" class="flex w-max items-center gap-0.5">
          <span
            v-for="item in mainNav"
            :key="item.key"
            data-measure-pill
            class="flex items-center gap-2 rounded-full px-3.5 py-2 text-ui font-medium whitespace-nowrap"
          >
            <Icon v-if="item.icon" :name="item.icon" class="size-4 shrink-0" />
            <span>{{ item.label }}</span>
            <span
              v-if="badges[item.key]"
              class="-mr-1 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 text-[0.6875rem] leading-5 font-semibold"
            >
              {{ (badges[item.key] ?? 0) > 99 ? `${n(99)}+` : n(badges[item.key] ?? 0) }}
            </span>
          </span>
          <span
            data-measure-more
            class="flex items-center gap-1.5 rounded-full px-3.5 py-2 text-ui font-medium whitespace-nowrap"
          >
            {{ t('shell.more') }}
            <Icon name="chevron-down" class="size-4" />
          </span>
        </div>
      </div>

      <nav
        ref="navBar"
        class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-5 lg:gap-6 2xl:max-w-none 2xl:px-8"
        :aria-label="t('shell.main_label')"
      >
        <button
          v-if="allNav.length > 0"
          type="button"
          class="-ml-1 inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)] lg:hidden"
          :aria-label="t('shell.open_navigation')"
          aria-controls="mobile-navigation"
          :aria-expanded="drawerOpen ? 'true' : 'false'"
          @click="drawerOpen = true"
        >
          <Icon name="menu" class="size-5" />
        </button>

        <!--
          The tagline is part of the identity rather than decoration, so it sits
          on the baseline beside the wordmark instead of under it. Hidden below
          `xl`, where the nav needs the room.
        -->
        <Link
          href="/"
          class="flex shrink-0 items-baseline gap-2.5"
          :aria-label="t('shell.home_label')"
        >
          <span
            class="relative font-display text-[1.5rem] leading-none font-semibold tracking-[-0.01em]"
          >
            AnatoLab<span
              class="absolute -top-0.5 -right-2 size-1.5 rounded-full bg-[var(--color-accent)]"
              aria-hidden="true"
            />
          </span>
          <span
            class="ml-2 hidden font-body text-[0.9375rem] italic text-[var(--color-ink-muted)] 2xl:inline"
          >
            {{ t('shell.tagline') }}
          </span>
        </Link>

        <div
          v-if="allNav.length > 0"
          ref="pillsWrap"
          class="hidden shrink-0 items-center gap-1 lg:flex"
        >
          <ul v-if="splitMain.primary.length > 0" class="flex items-center gap-0.5">
            <li v-for="item in splitMain.primary" :key="item.key">
              <NavLink :href="item.href" :active="isActive(item.href)" :icon="item.icon">
                <span class="whitespace-nowrap">{{ item.label }}</span>
                <span
                  v-if="badges[item.key]"
                  class="-mr-1 inline-flex min-w-5 items-center justify-center rounded-full bg-[var(--color-accent-strong)] px-1.5 text-[0.6875rem] leading-5 font-semibold text-[var(--color-on-accent)]"
                >
                  {{ (badges[item.key] ?? 0) > 99 ? `${n(99)}+` : n(badges[item.key] ?? 0) }}
                  <span class="sr-only">{{ t('shell.due') }}</span>
                </span>
              </NavLink>
            </li>
          </ul>

          <NavMoreMenu
            v-if="hasMore"
            :items="splitMain.more"
            :admin="adminNav"
            :is-active="isActive"
          />
        </div>

        <!--
          The right cluster takes whatever the pill bar leaves. The search pill
          sits in a size container, so it shows its label and shortcut only
          when there is genuinely room for them and otherwise collapses to a
          round icon button — it can never slide under the nav at any width.
        -->
        <div
          ref="rightCluster"
          class="ml-auto flex min-w-0 flex-1 items-center justify-end gap-1.5 sm:gap-2"
        >
          <template v-if="user">
            <div class="@container flex min-w-10 flex-1 justify-end">
              <button
                type="button"
                class="group flex size-10 shrink-0 cursor-pointer items-center justify-center gap-2.5 rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-ui text-[var(--color-ink-muted)] transition-[border-color,box-shadow] duration-[var(--duration-quick)] hover:border-[var(--color-ink-muted)] hover:text-[var(--color-ink)] hover:shadow-card @min-[15rem]:w-full @min-[15rem]:max-w-80 @min-[15rem]:justify-start @min-[15rem]:pr-2 @min-[15rem]:pl-3.5"
                aria-haspopup="dialog"
                :aria-label="t('shell.search.button')"
                :aria-keyshortcuts="isMac ? 'Meta+K' : 'Control+K'"
                @click="paletteOpen = true"
              >
                <Icon name="search" class="size-4 shrink-0" />
                <span class="hidden min-w-0 flex-1 truncate text-left @min-[15rem]:inline">{{
                  t('shell.search.prompt')
                }}</span>
                <kbd
                  class="hidden shrink-0 items-center gap-0.5 rounded-md border border-[var(--color-hairline)] bg-[var(--color-paper)] px-1.5 py-0.5 font-ui text-[0.6875rem] text-[var(--color-ink-muted)] @min-[15rem]:inline-flex"
                  aria-hidden="true"
                >
                  {{ isMac ? '⌘' : 'Ctrl' }} K
                </kbd>
              </button>
            </div>

            <div ref="rightFixed" class="flex shrink-0 items-center gap-1.5 sm:gap-2">
              <LocaleSwitcher class="max-sm:hidden" />

              <SoundToggle class="max-sm:hidden" />

              <UserMenu :user="user" />
            </div>
          </template>

          <div v-else ref="rightFixed" class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <!-- Below `sm` the wordmark, Log in and Register leave room for one
                 compact language button and an icon-only Log in. -->
            <LocaleSwitcher class="max-sm:hidden" />
            <LocaleSwitcher compact class="sm:hidden" />
            <SoundToggle class="max-sm:hidden" />
            <NavLink href="/login" :active="isActive('/login')" icon="user" class="max-sm:px-2.5">
              <span class="whitespace-nowrap max-sm:sr-only">{{ t('shell.log_in') }}</span>
            </NavLink>
            <Link
              href="/register"
              class="inline-flex h-9 items-center rounded-full bg-[var(--color-accent-strong)] px-4 text-ui font-medium whitespace-nowrap text-[var(--color-on-accent)] transition-[background-color,transform] duration-[var(--duration-quick)] hover:bg-[var(--color-accent-deep)] active:scale-[0.97] motion-reduce:transform-none"
            >
              {{ t('shell.register') }}
            </Link>
          </div>
        </div>
      </nav>
    </header>

    <MobileNav
      v-model:open="drawerOpen"
      :main="mainNav"
      :admin="adminNav"
      :is-active="isActive"
      :badges="badges"
    >
      <div
        class="mt-6 flex items-center justify-between gap-3 rounded-tile bg-[var(--color-surface-sunk)] py-1.5 pr-1.5 pl-4"
      >
        <span class="text-ui text-[var(--color-ink-soft)]">{{ t('shell.language.label') }}</span>
        <LocaleSwitcher size="md" />
      </div>
      <div
        class="mt-2 flex items-center justify-between rounded-tile bg-[var(--color-surface-sunk)] py-1 pr-1 pl-4 sm:hidden"
      >
        <span class="text-ui text-[var(--color-ink-soft)]">{{ t('shell.sound.label') }}</span>
        <SoundToggle />
      </div>
    </MobileNav>

    <CommandPalette v-if="user" v-model:open="paletteOpen" :nav-items="allNav" />

    <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-5">
      <div
        v-if="page.props.flash?.success || page.props.flash?.error"
        class="mb-6"
        aria-live="polite"
      >
        <FlashMessage
          v-if="page.props.flash?.success"
          :message="page.props.flash.success"
          tone="success"
        />
        <FlashMessage
          v-if="page.props.flash?.error"
          :message="page.props.flash.error"
          tone="error"
        />
      </div>

      <div :key="page.component" class="atelier-fade-in">
        <slot />
      </div>
    </main>

    <!-- Handover 24: the chosen narrator keeps the learner company. -->
    <NarratorAvatar
      v-if="user && narrator !== 'none'"
      :persona="narrator"
      :size="56"
      class="pointer-events-none fixed right-4 bottom-4 z-30 drop-shadow-md max-sm:hidden"
      data-testid="narrator-avatar"
    />

    <!--
      Attribution has to be reachable from every page and without an account:
      it is where the licence position is stated, and a credit a reader cannot
      find is not a credit (PRD §42, docs/asset-register.md §6).
    -->
    <footer class="border-t border-[var(--color-hairline)]">
      <div
        class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-6 text-ui text-[var(--color-ink-muted)] sm:px-5"
      >
        <p>
          <span class="font-display font-semibold text-[var(--color-ink-soft)]">AnatoLab</span>
          {{ t('shell.footer.about') }}
        </p>

        <Link
          href="/attribution"
          class="underline underline-offset-2 hover:text-[var(--color-ink)]"
        >
          {{ t('shell.footer.attribution') }}
        </Link>
      </div>
    </footer>
  </div>
</template>

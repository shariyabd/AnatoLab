import { onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import type { NavItem } from '@/types/inertia'
import { FLASHCARDS_CHANGED } from '@/lib/flashcardsChanged'

/**
 * Header navigation helpers — handover 18 W2-INTEGRATE, reworked in handover 19.
 *
 * The main list has eleven destinations and their labels change length with
 * the language (Bangla labels are wider than English ones), so a fixed "five
 * at `lg`, seven at `xl`" split let the "More" button slide under the search
 * button. The header now measures: the bar shows as many entries, in order,
 * as fit the room between the wordmark and the right-hand controls, and the
 * rest go behind "More" (the priority+ pattern). `fitCount` is the pure rule;
 * AppLayout.vue owns the measuring. The mobile drawer always lists them all.
 */

/** Shown in the bar before the first measurement (and in jsdom, which has no layout). */
export const DEFAULT_PRIMARY = 4

export interface MoreItem extends NavItem {
  readonly badge?: number
}

export interface SplitNav {
  readonly primary: readonly NavItem[]
  readonly more: readonly MoreItem[]
}

export function splitNav(
  items: readonly NavItem[],
  visible: number = DEFAULT_PRIMARY,
  badges: Record<string, number> = {},
): SplitNav {
  const count = Math.max(0, Math.min(items.length, Math.floor(visible)))

  return {
    primary: items.slice(0, count),
    more: items.slice(count).map((item) => ({ ...item, badge: badges[item.key] })),
  }
}

/**
 * How many leading entries fit in `available` pixels.
 *
 * `ends[i]` is the right edge of entry `i` measured from the left edge of the
 * first one (gaps included), so `ends[k - 1]` is the width of the first `k`.
 * When anything is left over — or `alwaysMore` (the admin section lives
 * there) — the "More" button needs `moreWidth` plus `gap` beside the pills.
 */
export function fitCount(
  ends: readonly number[],
  moreWidth: number,
  available: number,
  gap: number,
  alwaysMore = false,
): number {
  for (let k = ends.length; k >= 0; k -= 1) {
    const pills = k === 0 ? 0 : (ends[k - 1] ?? 0)
    const needsMore = alwaysMore || k < ends.length
    const total = pills + (needsMore ? moreWidth + (k > 0 ? gap : 0) : 0)

    if (total <= available) return k
  }

  return 0
}

const STATS_URL = '/api/v1/flashcards/stats'
const REFRESH_AFTER_MS = 60_000

/**
 * How many flashcards are due, for the badge on the Review entry.
 *
 * Read once when the (persistent) layout mounts, again on a navigation once a
 * minute has passed, and straight after leaving /review so a finished session
 * clears the badge, and whenever a card is added or graded on the current page
 * (lib/flashcardsChanged). Any failure — no endpoint, signed out, offline — leaves
 * the count at 0, which renders no badge.
 */
export function useFlashcardsDue(enabled: Ref<boolean>, currentPath: Ref<string>): Ref<number> {
  const due = ref(0)
  let fetchedAt = 0
  let inFlight = false

  async function refresh(): Promise<void> {
    if (!enabled.value || inFlight || typeof fetch !== 'function') return

    inFlight = true
    fetchedAt = Date.now()

    try {
      const response = await fetch(STATS_URL, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      })

      if (!response.ok) {
        due.value = 0

        return
      }

      const body = (await response.json()) as { data?: { due?: unknown } } | null
      const value = body?.data?.due
      due.value = typeof value === 'number' && Number.isFinite(value) ? Math.max(0, value) : 0
    } catch {
      due.value = 0
    } finally {
      inFlight = false
    }
  }

  let stop: (() => void) | null = null
  const onChanged = (): void => void refresh()

  onMounted(() => {
    void refresh()
    window.addEventListener(FLASHCARDS_CHANGED, onChanged)
    stop = router.on('navigate', () => {
      if (Date.now() - fetchedAt > REFRESH_AFTER_MS) void refresh()
    })
  })

  watch(currentPath, (next, previous) => {
    if (previous?.startsWith('/review') && !next.startsWith('/review')) void refresh()
  })

  watch(enabled, (isEnabled) => {
    if (isEnabled) void refresh()
    else due.value = 0
  })

  onBeforeUnmount(() => {
    stop?.()
    window.removeEventListener(FLASHCARDS_CHANGED, onChanged)
  })

  return due
}

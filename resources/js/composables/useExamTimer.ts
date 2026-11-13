/**
 * The exam countdown — handover 18, contract C2.
 *
 * Counts toward a **deadline**, not by decrementing once a second: a tab in
 * the background has its intervals throttled to once a minute or worse, and a
 * decrementing counter would come back from that with minutes the student
 * does not have. Each tick recomputes `remaining` from the clock, so the
 * display is right the moment the tab is visible again.
 *
 * The server stays the authority. `remainingSeconds` comes from the session
 * resource, and a submit after the deadline is the server's to refuse; this
 * only decides when the page stops accepting answers and auto-submits.
 *
 * Levels: `warning` from five minutes, `danger` from one. Crossing into each
 * fires `onWarn` once, and each of the last ten seconds fires `onTick`, which
 * is where the page plays its tick cue.
 */

import { computed, onScopeDispose, ref } from 'vue'

export type TimerLevel = 'normal' | 'warning' | 'danger'

export const WARNING_SECONDS = 300
export const DANGER_SECONDS = 60
export const TICK_SECONDS = 10

export interface ExamTimerOptions {
  onExpire?: () => void
  onWarn?: (level: Exclude<TimerLevel, 'normal'>) => void
  /** Each whole second inside the final ten. */
  onTick?: (secondsLeft: number) => void
  /** Injected clock (ms), for tests. */
  now?: () => number
  /** Start counting immediately (default true). */
  autoStart?: boolean
}

export function formatClock(totalSeconds: number): string {
  const seconds = Math.max(0, Math.ceil(totalSeconds))
  const hours = Math.floor(seconds / 3600)
  const minutes = Math.floor((seconds % 3600) / 60)
  const rest = seconds % 60
  const mm = String(minutes).padStart(hours > 0 ? 2 : 1, '0')
  const ss = String(rest).padStart(2, '0')

  return hours > 0 ? `${String(hours)}:${mm}:${ss}` : `${mm}:${ss}`
}

export function levelFor(seconds: number | null): TimerLevel {
  if (seconds === null) return 'normal'
  if (seconds <= DANGER_SECONDS) return 'danger'
  if (seconds <= WARNING_SECONDS) return 'warning'

  return 'normal'
}

/**
 * @param initialSeconds seconds left when the page loaded; null = untimed.
 */
export function useExamTimer(initialSeconds: number | null, options: ExamTimerOptions = {}) {
  const now = options.now ?? (() => Date.now())

  const timed = initialSeconds !== null
  const remaining = ref<number | null>(timed ? Math.max(0, Math.ceil(initialSeconds)) : null)
  const expired = ref(timed && initialSeconds <= 0)
  const running = ref(false)

  let deadline = timed ? now() + Math.max(0, initialSeconds) * 1000 : 0
  let handle: ReturnType<typeof setInterval> | null = null
  let lastLevel: TimerLevel = levelFor(remaining.value)
  let lastTicked: number | null = null

  const level = computed<TimerLevel>(() => levelFor(remaining.value))
  const formatted = computed(() => (remaining.value === null ? null : formatClock(remaining.value)))

  function update(): void {
    if (!timed || expired.value) return

    const seconds = Math.max(0, Math.ceil((deadline - now()) / 1000))
    remaining.value = seconds

    const next = levelFor(seconds)
    if (next !== lastLevel) {
      if (next !== 'normal') options.onWarn?.(next)
      lastLevel = next
    }

    if (seconds > 0 && seconds <= TICK_SECONDS && seconds !== lastTicked) {
      lastTicked = seconds
      options.onTick?.(seconds)
    }

    if (seconds <= 0) {
      expired.value = true
      stop()
      options.onExpire?.()
    }
  }

  function start(): void {
    if (!timed || running.value || expired.value) return

    running.value = true
    // Four times a second: cheap, and the display never lags a visible second.
    handle = setInterval(update, 250)
    update()
  }

  function stop(): void {
    running.value = false
    if (handle !== null) {
      clearInterval(handle)
      handle = null
    }
  }

  /** Re-anchor to a fresh server value (e.g. after a reconnect). */
  function sync(seconds: number): void {
    if (!timed) return
    deadline = now() + Math.max(0, seconds) * 1000
    update()
  }

  if (timed && initialSeconds <= 0) {
    // Already over when the page loaded: expire on the next turn, once the
    // caller has finished wiring its handlers.
    queueMicrotask(() => options.onExpire?.())
  } else if (options.autoStart !== false) {
    start()
  }

  onScopeDispose(stop)

  return { timed, remaining, expired, running, level, formatted, start, stop, sync }
}

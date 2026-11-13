import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import { formatClock, levelFor, useExamTimer, type ExamTimerOptions } from './useExamTimer'

let clock = 0

function run(initial: number | null, options: ExamTimerOptions = {}) {
  const scope = effectScope()
  const timer = scope.run(() => useExamTimer(initial, { now: () => clock, ...options }))!

  return { timer, scope }
}

/** Advance the injected clock and the fake timers together, one interval at a time. */
function elapse(ms: number): void {
  for (let spent = 0; spent < ms; spent += 250) {
    const step = Math.min(250, ms - spent)
    clock += step
    vi.advanceTimersByTime(step)
  }
}

beforeEach(() => {
  clock = 1_000_000
  vi.useFakeTimers()
})

afterEach(() => {
  vi.useRealTimers()
})

describe('formatClock / levelFor', () => {
  it('formats minutes and hours', () => {
    expect(formatClock(0)).toBe('0:00')
    expect(formatClock(65)).toBe('1:05')
    expect(formatClock(600)).toBe('10:00')
    expect(formatClock(3725)).toBe('1:02:05')
  })

  it('warns at five minutes and turns danger at one', () => {
    expect(levelFor(null)).toBe('normal')
    expect(levelFor(301)).toBe('normal')
    expect(levelFor(300)).toBe('warning')
    expect(levelFor(61)).toBe('warning')
    expect(levelFor(60)).toBe('danger')
  })
})

describe('useExamTimer', () => {
  it('is inert for an untimed session', () => {
    const onExpire = vi.fn()
    const { timer, scope } = run(null, { onExpire })

    elapse(10_000)

    expect(timer.timed).toBe(false)
    expect(timer.remaining.value).toBeNull()
    expect(timer.formatted.value).toBeNull()
    expect(onExpire).not.toHaveBeenCalled()
    scope.stop()
  })

  it('counts down from the deadline, not by decrementing', () => {
    const { timer, scope } = run(600)

    expect(timer.formatted.value).toBe('10:00')

    // A throttled background tab: the clock jumps 90 s between ticks.
    clock += 90_000
    vi.advanceTimersByTime(250)

    expect(timer.remaining.value).toBe(510)
    scope.stop()
  })

  it('fires onWarn once per level and ticks each of the last ten seconds', () => {
    const onWarn = vi.fn()
    const onTick = vi.fn()
    const { timer, scope } = run(305, { onWarn, onTick })

    elapse(6_000)
    expect(onWarn).toHaveBeenLastCalledWith('warning')
    expect(timer.level.value).toBe('warning')

    elapse(240_000)
    expect(onWarn).toHaveBeenLastCalledWith('danger')
    expect(onWarn).toHaveBeenCalledTimes(2)

    elapse(52_000) // 7 s left
    expect(onTick.mock.calls.map(([s]) => s)).toEqual([10, 9, 8, 7])
    scope.stop()
  })

  it('expires exactly once and stops', () => {
    const onExpire = vi.fn()
    const { timer, scope } = run(3, { onExpire })

    elapse(3_000)
    elapse(5_000)

    expect(onExpire).toHaveBeenCalledTimes(1)
    expect(timer.expired.value).toBe(true)
    expect(timer.running.value).toBe(false)
    expect(timer.formatted.value).toBe('0:00')
    scope.stop()
  })

  it('expires on load when no time was left', async () => {
    const onExpire = vi.fn()
    const { scope } = run(0, { onExpire })

    await Promise.resolve()

    expect(onExpire).toHaveBeenCalledTimes(1)
    scope.stop()
  })

  it('stops ticking when its scope is disposed', () => {
    const onExpire = vi.fn()
    const { scope } = run(2, { onExpire })

    scope.stop()
    elapse(5_000)

    expect(onExpire).not.toHaveBeenCalled()
  })
})

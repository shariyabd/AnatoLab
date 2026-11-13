import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import { useProctoring } from './useProctoring'

/**
 * Proctoring is consent-based and must never get in the exam's way. These
 * specs pin the three things that make that true: events are reported (and
 * debounced per type), nothing is reported before start or after stop, and
 * the camera — preview only — is fully released.
 */

function setVisibility(state: 'visible' | 'hidden'): void {
  Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => state })
}

function setup(debounceMs = 1000) {
  const report = vi.fn<(type: string, detail: Record<string, unknown>) => Promise<void>>(() =>
    Promise.resolve(),
  )
  const onEvent = vi.fn()
  const scope = effectScope()
  const proctoring = scope.run(() => useProctoring({ report, onEvent, debounceMs }))!

  return { report, onEvent, scope, proctoring }
}

beforeEach(() => {
  vi.useFakeTimers()
  setVisibility('visible')
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
})

describe('useProctoring', () => {
  it('reports nothing before start()', () => {
    const { report, onEvent, scope } = setup()

    window.dispatchEvent(new Event('blur'))
    vi.advanceTimersByTime(5000)

    expect(report).not.toHaveBeenCalled()
    expect(onEvent).not.toHaveBeenCalled()
    scope.stop()
  })

  it('reports a hidden tab and a lost focus as separate events', () => {
    const { report, proctoring, scope } = setup()
    proctoring.start()

    setVisibility('hidden')
    document.dispatchEvent(new Event('visibilitychange'))
    window.dispatchEvent(new Event('blur'))
    vi.advanceTimersByTime(1000)

    expect(report).toHaveBeenCalledWith('tab_hidden', { count: 1 })
    expect(report).toHaveBeenCalledWith('window_blur', { count: 1 })
    expect(proctoring.eventCount.value).toBe(2)
    scope.stop()
  })

  it('debounces repeats of one type into a single POST with a count', () => {
    const { report, onEvent, proctoring, scope } = setup(1000)
    proctoring.start()

    for (let i = 0; i < 5; i += 1) {
      document.dispatchEvent(new Event('paste', { cancelable: true }))
      vi.advanceTimersByTime(300)
    }

    expect(report).not.toHaveBeenCalled()
    // Warned once, immediately — not five times.
    expect(onEvent).toHaveBeenCalledTimes(1)
    expect(onEvent).toHaveBeenCalledWith('paste_attempt')

    vi.advanceTimersByTime(1000)

    expect(report).toHaveBeenCalledTimes(1)
    expect(report).toHaveBeenCalledWith('paste_attempt', { count: 5 })
    expect(proctoring.eventCount.value).toBe(1)
    scope.stop()
  })

  it('blocks copy, cut and the context menu while recording them', () => {
    const { report, proctoring, scope } = setup(500)
    proctoring.start()

    const copy = new Event('copy', { cancelable: true })
    const menu = new Event('contextmenu', { cancelable: true })
    document.dispatchEvent(copy)
    document.dispatchEvent(menu)
    vi.advanceTimersByTime(500)

    expect(copy.defaultPrevented).toBe(true)
    expect(menu.defaultPrevented).toBe(true)
    expect(report).toHaveBeenCalledWith('copy_attempt', { count: 1 })
    expect(report).toHaveBeenCalledWith('context_menu', { count: 1 })
    scope.stop()
  })

  it('flushes pending events on stop() and then stops listening', () => {
    const { report, proctoring, scope } = setup(10_000)
    proctoring.start()

    window.dispatchEvent(new Event('blur'))
    proctoring.stop()

    expect(report).toHaveBeenCalledWith('window_blur', { count: 1 })
    expect(proctoring.active.value).toBe(false)

    report.mockClear()
    window.dispatchEvent(new Event('blur'))
    const paste = new Event('paste', { cancelable: true })
    document.dispatchEvent(paste)
    vi.advanceTimersByTime(20_000)

    expect(report).not.toHaveBeenCalled()
    expect(paste.defaultPrevented).toBe(false)
    scope.stop()
  })

  it('cleans up when its effect scope is disposed (component unmount)', () => {
    const { report, proctoring, scope } = setup(100)
    proctoring.start()
    scope.stop()

    window.dispatchEvent(new Event('blur'))
    vi.advanceTimersByTime(1000)

    expect(report).not.toHaveBeenCalled()
  })

  it('swallows a failing report so the exam carries on', async () => {
    const report = vi.fn(() => Promise.reject(new Error('offline')))
    const scope = effectScope()
    const proctoring = scope.run(() => useProctoring({ report, debounceMs: 10 }))!
    proctoring.start()

    window.dispatchEvent(new Event('blur'))
    vi.advanceTimersByTime(10)
    await Promise.resolve()

    expect(report).toHaveBeenCalledTimes(1)
    scope.stop()
  })

  it('records a declined camera, replaying it once monitoring starts', async () => {
    vi.stubGlobal('navigator', {
      mediaDevices: { getUserMedia: vi.fn(() => Promise.reject(new Error('NotAllowedError'))) },
    })
    const { report, proctoring, scope } = setup(100)

    await expect(proctoring.requestCamera()).resolves.toBeNull()
    expect(proctoring.cameraState.value).toBe('denied')
    expect(report).not.toHaveBeenCalled()

    proctoring.start()
    vi.advanceTimersByTime(100)

    expect(report).toHaveBeenCalledWith('camera_denied', { count: 1 })
    scope.stop()
  })

  it('releases every camera track on stop — preview only, nothing kept', async () => {
    const stopTrack = vi.fn()
    const track = { stop: stopTrack, addEventListener: vi.fn() }
    const stream = { getTracks: () => [track], getVideoTracks: () => [track] }
    vi.stubGlobal('navigator', {
      mediaDevices: { getUserMedia: vi.fn(() => Promise.resolve(stream)) },
    })
    const { proctoring, scope } = setup()

    await proctoring.requestCamera()
    expect(proctoring.cameraState.value).toBe('active')
    expect(proctoring.stream.value).toBe(stream)

    proctoring.stop()

    expect(stopTrack).toHaveBeenCalledTimes(1)
    expect(proctoring.stream.value).toBeNull()
    expect(proctoring.cameraState.value).toBe('off')
    scope.stop()
  })

  it('stops a stream that arrives after stop() — leaving mid-prompt keeps no camera lit', async () => {
    const stopTrack = vi.fn()
    const track = { stop: stopTrack, addEventListener: vi.fn() }
    const stream = { getTracks: () => [track], getVideoTracks: () => [track] }
    let grant: (value: unknown) => void = () => {}
    vi.stubGlobal('navigator', {
      mediaDevices: { getUserMedia: vi.fn(() => new Promise((resolve) => (grant = resolve))) },
    })
    const { proctoring, report, scope } = setup()

    const pendingCamera = proctoring.requestCamera()
    expect(proctoring.cameraState.value).toBe('requesting')

    proctoring.stop()
    grant(stream)

    await expect(pendingCamera).resolves.toBeNull()
    expect(stopTrack).toHaveBeenCalledTimes(1)
    expect(proctoring.stream.value).toBeNull()
    expect(proctoring.cameraState.value).toBe('off')
    expect(report).not.toHaveBeenCalled()
    scope.stop()
  })

  it('says the camera is unavailable when the browser has no mediaDevices', async () => {
    vi.stubGlobal('navigator', {})
    const { proctoring, scope } = setup()

    expect(proctoring.cameraSupported).toBe(false)
    await expect(proctoring.requestCamera()).resolves.toBeNull()
    expect(proctoring.cameraState.value).toBe('unavailable')
    scope.stop()
  })
})

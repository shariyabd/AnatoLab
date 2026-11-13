/**
 * Consent-based, client-side proctoring — handover 18 §2.6 and contract C2.
 *
 * What it watches, once `start()` is called: the tab being hidden, the window
 * losing focus, fullscreen being left, copy / cut / paste, and the context
 * menu. Each becomes an integrity event posted to the session. What it never
 * does: record, upload, or transmit a single camera frame. The camera is an
 * optional **preview** the student sees of themselves; if the browser offers
 * `FaceDetector`, frames are inspected locally for a presence indicator, and
 * that is all. Without it the page says, honestly, "camera active".
 *
 * **Debounced per type.** Switching tabs fires `visibilitychange` and `blur`
 * together, and a student mashing Ctrl+V fires paste twenty times. The first
 * occurrence of a type opens a group, shows the warning (`onEvent`) and counts
 * once; repeats inside `debounceMs` fold into it; one POST goes out when the
 * group goes quiet, with `detail.count`. `stop()` flushes whatever is still
 * pending, so nothing is lost when the student submits mid-group.
 *
 * Everything degrades: no Fullscreen API, no mediaDevices, no FaceDetector,
 * and the rest keeps working. A failed POST is swallowed — a proctoring
 * hiccup must never block an exam.
 */

import { onScopeDispose, ref, shallowRef } from 'vue'
import type { IntegrityEventType } from '@/types/exams'

export type CameraState = 'off' | 'requesting' | 'active' | 'denied' | 'unavailable'
export type PresenceState = 'unknown' | 'present' | 'absent'

export interface ProctoringOptions {
  /** Posts one integrity event. Errors are caught. */
  report: (type: IntegrityEventType, detail: Record<string, unknown>) => Promise<void> | void
  /** Called on the first occurrence of each group — drive the warning toast. */
  onEvent?: (type: IntegrityEventType) => void
  debounceMs?: number
  /** For tests: the event targets. */
  target?: { window: Window; document: Document }
}

/**
 * The warning each event type raises, as `exams.proctoring.event.*` catalog
 * keys (handover 19): the composable stays locale-free and the toast calls t().
 */
export const INTEGRITY_LABELS: Readonly<Record<IntegrityEventType, string>> = {
  tab_hidden: 'exams.proctoring.event.tab_hidden',
  window_blur: 'exams.proctoring.event.window_blur',
  fullscreen_exit: 'exams.proctoring.event.fullscreen_exit',
  copy_attempt: 'exams.proctoring.event.copy_attempt',
  paste_attempt: 'exams.proctoring.event.paste_attempt',
  context_menu: 'exams.proctoring.event.context_menu',
  camera_denied: 'exams.proctoring.event.camera_denied',
  camera_lost: 'exams.proctoring.event.camera_lost',
  devtools_suspected: 'exams.proctoring.event.devtools_suspected',
}

interface PendingGroup {
  count: number
  timer: ReturnType<typeof setTimeout>
}

interface FaceDetectorLike {
  detect(source: HTMLVideoElement): Promise<unknown[]>
}

type FaceDetectorCtor = new (options?: {
  fastMode?: boolean
  maxDetectedFaces?: number
}) => FaceDetectorLike

export function useProctoring(options: ProctoringOptions) {
  const debounceMs = options.debounceMs ?? 1500
  const win: Window | undefined =
    options.target?.window ?? (typeof window === 'undefined' ? undefined : window)
  const doc: Document | undefined =
    options.target?.document ?? (typeof document === 'undefined' ? undefined : document)

  const active = ref(false)
  const eventCount = ref(0)
  const lastEvent = ref<IntegrityEventType | null>(null)
  const isFullscreen = ref(doc?.fullscreenElement != null)
  const cameraState = ref<CameraState>('off')
  const presence = ref<PresenceState>('unknown')
  const stream = shallowRef<MediaStream | null>(null)

  const fullscreenSupported =
    doc !== undefined && typeof doc.documentElement?.requestFullscreen === 'function'
  const cameraSupported =
    typeof navigator !== 'undefined' && typeof navigator.mediaDevices?.getUserMedia === 'function'
  const faceDetectionSupported =
    win !== undefined &&
    typeof (win as unknown as { FaceDetector?: unknown }).FaceDetector === 'function'

  const pending = new Map<IntegrityEventType, PendingGroup>()
  const cleanups: (() => void)[] = []
  let presenceTimer: ReturnType<typeof setInterval> | null = null
  let missedFrames = 0
  const deferred: IntegrityEventType[] = []

  function flush(type: IntegrityEventType): void {
    const group = pending.get(type)
    if (group === undefined) return

    clearTimeout(group.timer)
    pending.delete(type)

    try {
      const result = options.report(type, { count: group.count })
      if (result instanceof Promise) result.catch(() => undefined)
    } catch {
      // Never let a reporting failure surface into the exam.
    }
  }

  /** Record one occurrence. Exposed so the page can report camera events. */
  function record(type: IntegrityEventType): void {
    if (!active.value) {
      // Camera outcomes happen in the pre-exam check, before monitoring
      // starts; they are held and replayed by start() rather than lost.
      if (type.startsWith('camera_') && !deferred.includes(type)) deferred.push(type)

      return
    }

    const existing = pending.get(type)

    if (existing !== undefined) {
      existing.count += 1
      clearTimeout(existing.timer)
      existing.timer = setTimeout(() => flush(type), debounceMs)

      return
    }

    pending.set(type, { count: 1, timer: setTimeout(() => flush(type), debounceMs) })
    eventCount.value += 1
    lastEvent.value = type
    options.onEvent?.(type)
  }

  function listen(
    target: EventTarget,
    event: string,
    handler: (event: Event) => void,
    capture = false,
  ): void {
    target.addEventListener(event, handler, capture)
    cleanups.push(() => target.removeEventListener(event, handler, capture))
  }

  function start(): void {
    if (active.value || win === undefined || doc === undefined) return

    active.value = true

    listen(doc, 'visibilitychange', () => {
      if (doc.visibilityState === 'hidden') record('tab_hidden')
    })
    listen(win, 'blur', () => record('window_blur'))
    listen(doc, 'fullscreenchange', () => {
      const now = doc.fullscreenElement != null
      if (isFullscreen.value && !now) record('fullscreen_exit')
      isFullscreen.value = now
    })

    const block = (type: IntegrityEventType) => (event: Event) => {
      event.preventDefault()
      record(type)
    }

    listen(doc, 'copy', block('copy_attempt'), true)
    listen(doc, 'cut', block('copy_attempt'), true)
    listen(doc, 'paste', block('paste_attempt'), true)
    listen(doc, 'contextmenu', block('context_menu'), true)

    for (const type of deferred.splice(0)) record(type)
  }

  async function enterFullscreen(): Promise<boolean> {
    if (!fullscreenSupported || doc === undefined) return false

    try {
      await doc.documentElement.requestFullscreen()
      isFullscreen.value = true

      return true
    } catch {
      return false
    }
  }

  async function exitFullscreen(): Promise<void> {
    if (doc?.fullscreenElement == null || typeof doc.exitFullscreen !== 'function') return

    try {
      await doc.exitFullscreen()
    } catch {
      // Already out, or the browser refused: either way nothing to do.
    }
  }

  /**
   * Ask for the camera, for a local preview only. Resolves to the stream (or
   * null); the page attaches it to a <video> with `srcObject`. Nothing here
   * reads pixels except the optional FaceDetector, which runs on-device.
   */
  /** Bumped on every request and every release; a stale request is discarded. */
  let cameraRequest = 0

  async function requestCamera(): Promise<MediaStream | null> {
    if (!cameraSupported) {
      cameraState.value = 'unavailable'

      return null
    }

    cameraState.value = 'requesting'
    const request = ++cameraRequest

    try {
      const media = await navigator.mediaDevices.getUserMedia({ video: true, audio: false })

      // Released (Leave, unmount) while the permission prompt was open: the
      // stream arrived for nobody, so stop it rather than leave the camera lit.
      if (request !== cameraRequest) {
        for (const track of media.getTracks()) track.stop()

        return null
      }

      stream.value = media
      cameraState.value = 'active'

      for (const track of media.getVideoTracks()) {
        const onEnded = (): void => {
          if (stream.value !== media) return
          cameraState.value = 'off'
          presence.value = 'unknown'
          record('camera_lost')
        }
        track.addEventListener('ended', onEnded)
      }

      return media
    } catch {
      if (request !== cameraRequest) return null
      cameraState.value = 'denied'
      record('camera_denied')

      return null
    }
  }

  /** Begin the on-device presence check against the preview element. */
  function watchPresence(video: HTMLVideoElement): void {
    stopPresence()
    if (!faceDetectionSupported || win === undefined) return

    const Ctor = (win as unknown as { FaceDetector: FaceDetectorCtor }).FaceDetector
    let detector: FaceDetectorLike

    try {
      detector = new Ctor({ fastMode: true, maxDetectedFaces: 2 })
    } catch {
      return
    }

    presenceTimer = setInterval(() => {
      if (video.readyState < 2) return
      detector
        .detect(video)
        .then((faces) => {
          if (faces.length > 0) {
            missedFrames = 0
            presence.value = 'present'
          } else {
            missedFrames += 1
            // Three misses in a row (~6 s) before saying anything: a glance
            // down at scrap paper is not an absence.
            if (missedFrames >= 3) presence.value = 'absent'
          }
        })
        .catch(() => stopPresence())
    }, 2000)
  }

  function stopPresence(): void {
    if (presenceTimer !== null) {
      clearInterval(presenceTimer)
      presenceTimer = null
    }
    missedFrames = 0
  }

  function releaseCamera(): void {
    // Invalidates any getUserMedia() still awaiting the permission prompt.
    cameraRequest += 1
    stopPresence()
    const media = stream.value
    stream.value = null
    if (media !== null) {
      for (const track of media.getTracks()) track.stop()
    }
    if (cameraState.value === 'active' || cameraState.value === 'requesting') {
      cameraState.value = 'off'
    }
    presence.value = 'unknown'
  }

  /** Remove every listener, flush pending events, release the camera. */
  function stop(): void {
    for (const type of [...pending.keys()]) flush(type)
    while (cleanups.length > 0) cleanups.pop()?.()
    active.value = false
    releaseCamera()
  }

  onScopeDispose(stop)

  return {
    active,
    eventCount,
    lastEvent,
    isFullscreen,
    cameraState,
    presence,
    stream,
    fullscreenSupported,
    cameraSupported,
    faceDetectionSupported,
    start,
    stop,
    record,
    enterFullscreen,
    exitFullscreen,
    requestCamera,
    watchPresence,
    releaseCamera,
  }
}

export type Proctoring = ReturnType<typeof useProctoring>

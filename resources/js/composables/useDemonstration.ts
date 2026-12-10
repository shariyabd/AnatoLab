/**
 * The Vue bridge to `DemonstrationPlayer` (handover 30). Explore mounts it
 * now; handovers 31 (tours) and 32 (stories) mount it unchanged.
 *
 * The executor is the host's `useViewerCommands` instance, so a
 * demonstration and the tutor share one command channel and can never fight
 * over the camera. The narrator is built on `useNarration`:
 *
 * - narration **on**: the step's text is spoken, and the step waits until
 *   narration is idle again;
 * - narration **off** (the default) or **unavailable** (no speech synthesis,
 *   or no voice for the language): the step waits the caption reading time —
 *   the sum of `captionDuration` over its sentences.
 *
 * Either way the overlay shows the step's whole text as a caption. Only the
 * step and the state are reactive; nothing here updates per frame.
 * Everything stops when the owning scope is disposed.
 */

import {
  computed,
  getCurrentScope,
  onScopeDispose,
  ref,
  shallowRef,
  watch,
  type WatchStopHandle,
} from 'vue'
import { DemonstrationPlayer } from '@/anatomy/commands/DemonstrationPlayer'
import type {
  DemonstrationCamera,
  DemonstrationEventMap,
  DemonstrationExecutor,
  DemonstrationNarrator,
  DemonstrationScript,
  DemonstrationState,
  DemonstrationStep,
} from '@/anatomy/commands/demonstration'
import { captionDuration, splitSentences, useNarration } from '@/composables/useNarration'

export type NarrationSetting = 'on' | 'off' | 'unavailable'

export type DemonstrationEnded = DemonstrationEventMap['ended'] & {
  readonly script: DemonstrationScript
}

export interface UseDemonstrationOptions {
  readonly executor: DemonstrationExecutor
  readonly camera?: () => DemonstrationCamera | null
  readonly locale: () => 'en' | 'bn'
  readonly onEnded?: (event: DemonstrationEnded) => void
}

export const NARRATION_STORAGE_KEY = 'anatolab.demo.narration'

function loadNarrationPreference(): 'on' | 'off' {
  try {
    return window.localStorage.getItem(NARRATION_STORAGE_KEY) === 'on' ? 'on' : 'off'
  } catch {
    return 'off'
  }
}

function saveNarrationPreference(value: 'on' | 'off'): void {
  try {
    window.localStorage.setItem(NARRATION_STORAGE_KEY, value)
  } catch {
    // Storage blocked: the toggle still works for this visit.
  }
}

/** How long the caption holds `text` when no voice reads it. */
export function captionTime(text: string, locale: 'en' | 'bn'): number {
  return splitSentences(text).reduce(
    (total, sentence) => total + captionDuration(sentence, locale),
    0,
  )
}

export function useDemonstration(options: UseDemonstrationOptions) {
  const narration = useNarration()

  const script = shallowRef<DemonstrationScript | null>(null)
  const state = shallowRef<DemonstrationState>('idle')
  const index = shallowRef(0)
  const preference = ref<'on' | 'off'>(loadNarrationPreference())

  const total = computed(() => script.value?.steps.length ?? 0)
  const step = computed<DemonstrationStep | null>(() => script.value?.steps[index.value] ?? null)
  const active = computed(() => script.value !== null && state.value !== 'idle')
  const narrationSetting = computed<NarrationSetting>(() => {
    if (!narration.supported || !narration.hasVoiceFor(options.locale())) return 'unavailable'
    return preference.value
  })

  // ------------------------------------------------------------- narrator

  /** The caption timer for narration off; paused and resumed with the player. */
  let timer: ReturnType<typeof setTimeout> | null = null
  let timerStartedAt = 0
  let timerRemaining = 0
  let timerDone: (() => void) | null = null
  let speechDone: (() => void) | null = null
  let speechWatch: WatchStopHandle | null = null
  let speaking = false

  function clearTimer(): void {
    if (timer !== null) clearTimeout(timer)
    timer = null
  }

  function startTimer(): void {
    clearTimer()
    timerStartedAt = Date.now()
    timer = setTimeout(() => {
      timer = null
      const done = timerDone
      timerDone = null
      done?.()
    }, timerRemaining)
  }

  function settleAll(): void {
    clearTimer()
    speechWatch?.()
    speechWatch = null
    const done = [timerDone, speechDone]
    timerDone = null
    speechDone = null
    speaking = false
    for (const resolve of done) resolve?.()
  }

  const narrator: DemonstrationNarrator = {
    say(text, signal) {
      settleAll()

      return new Promise<void>((resolve) => {
        if (signal.aborted) {
          resolve()
          return
        }
        signal.addEventListener('abort', () => resolve(), { once: true })

        if (narrationSetting.value === 'on') {
          speaking = true
          speechDone = resolve
          narration.speak(text, options.locale())
          if (narration.status.value === 'idle') {
            settleAll()
            return
          }
          speechWatch = watch(
            narration.status,
            (status) => {
              if (status === 'idle') settleAll()
            },
            { flush: 'sync' },
          )
          return
        }

        timerRemaining = captionTime(text, options.locale())
        timerDone = resolve
        startTimer()
      })
    },
    pause() {
      if (speaking) {
        narration.pause()
        return
      }
      if (timer !== null) {
        clearTimer()
        timerRemaining = Math.max(0, timerRemaining - (Date.now() - timerStartedAt))
      }
    },
    resume() {
      if (speaking) {
        narration.resume()
        return
      }
      if (timerDone !== null && timer === null) startTimer()
    },
    stop() {
      if (speaking) narration.stop()
      settleAll()
    },
  }

  // --------------------------------------------------------------- player

  let player: DemonstrationPlayer | null = null

  function camera(): DemonstrationCamera | undefined {
    const port = options.camera
    if (port === undefined) return undefined

    return {
      get: () => port()?.get() ?? null,
      set: (cameraState) => port()?.set(cameraState) ?? Promise.resolve(),
    }
  }

  function release(): void {
    player?.dispose()
    player = null
  }

  /** Loads a script without starting it; replaces any demonstration in progress. */
  function load(next: DemonstrationScript): void {
    release()
    const created = new DemonstrationPlayer(next, {
      executor: options.executor,
      narrator,
      ...(options.camera === undefined ? {} : { camera: camera() }),
    })
    player = created
    script.value = next
    index.value = 0
    state.value = 'idle'

    created.on('state', ({ state: value }) => {
      state.value = value
    })
    created.on('step', ({ index: value }) => {
      index.value = value
    })
    created.on('ended', ({ stepsSeen }) => {
      options.onEnded?.({ stepsSeen, script: next })
    })
  }

  function start(): void {
    player?.play()
  }

  async function exit(): Promise<void> {
    const current = player
    if (current === null) return
    await current.exit()
    if (player === current) {
      release()
      script.value = null
      index.value = 0
      state.value = 'idle'
    }
  }

  function toggleNarration(): void {
    if (narrationSetting.value === 'unavailable') return
    preference.value = preference.value === 'on' ? 'off' : 'on'
    saveNarrationPreference(preference.value)
    if (preference.value === 'off' && speaking) narration.stop()
  }

  if (getCurrentScope() !== undefined) {
    onScopeDispose(() => {
      release()
      settleAll()
    })
  }

  return {
    script,
    state,
    index,
    total,
    step,
    narration: narrationSetting,
    active,
    load,
    start,
    play: () => player?.play(),
    pause: () => player?.pause(),
    resume: () => player?.resume(),
    next: () => player?.next(),
    previous: () => player?.previous(),
    goTo: (target: number) => player?.goTo(target),
    continue: () => player?.continue(),
    exit,
    toggleNarration,
  }
}

export type Demonstration = ReturnType<typeof useDemonstration>

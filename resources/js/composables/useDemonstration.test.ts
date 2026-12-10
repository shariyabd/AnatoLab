import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope, nextTick } from 'vue'
import { captionTime, NARRATION_STORAGE_KEY, useDemonstration } from './useDemonstration'
import { captionDuration } from './useNarration'
import type { DemonstrationScript } from '@/anatomy/commands/demonstration'
import type { CameraState, RunReport } from '@/anatomy/types'

/**
 * Handover 30 phase 5: the Vue bridge to the player — caption timing with
 * narration off, `useNarration` with it on (fake speechSynthesis), the
 * stored preference, and exit restoring the camera.
 */

class FakeUtterance {
  text: string
  lang = ''
  rate = 1
  voice: SpeechSynthesisVoice | null = null
  onend: (() => void) | null = null
  onerror: ((event: { error: string }) => void) | null = null

  constructor(text: string) {
    this.text = text
  }
}

function installSpeech(langs: string[]) {
  const spoken: FakeUtterance[] = []
  const voices = langs.map(
    (lang) =>
      ({
        lang,
        name: lang,
        default: false,
        localService: true,
        voiceURI: lang,
      }) as SpeechSynthesisVoice,
  )
  const speech = {
    speaking: false,
    pending: false,
    getVoices: () => voices,
    speak: (utterance: FakeUtterance) => {
      spoken.push(utterance)
      speech.speaking = true
    },
    cancel: () => {
      speech.speaking = false
    },
    pause: vi.fn(),
    resume: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
  }
  vi.stubGlobal('speechSynthesis', speech)
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)

  return {
    spoken,
    finishCurrent: () => spoken.at(-1)?.onend?.(),
  }
}

const OK: RunReport = { executed: 1, skipped: [], cancelled: false }

function fakeExecutor() {
  const batches: unknown[][] = []
  return {
    batches,
    run: vi.fn((actions: readonly unknown[]) => {
      batches.push([...actions])
      return Promise.resolve(OK)
    }),
    cancel: vi.fn(),
  }
}

const SCRIPT: DemonstrationScript = {
  title: 'Systemic circulation',
  pathwaySlug: 'systemic-circulation',
  steps: [
    {
      kind: 'action',
      text: 'First sentence. Second one!',
      actions: [{ type: 'clear' }, { type: 'camera', preset: 'anterior' }],
    },
    { kind: 'explain', text: 'Vascular system: capillaries.' },
  ],
}

function setup(options: { camera?: boolean; locale?: 'en' | 'bn' } = {}) {
  const executor = fakeExecutor()
  const restored: CameraState[] = []
  const saved: CameraState = { position: [1, 2, 3], target: [0, 0, 0], zoom: 1 }
  const ended: { stepsSeen: number; script: DemonstrationScript }[] = []
  const scope = effectScope()
  const demo = scope.run(() =>
    useDemonstration({
      executor,
      locale: () => options.locale ?? 'en',
      ...(options.camera
        ? {
            camera: () => ({
              get: () => saved,
              set: (state: CameraState) => {
                restored.push(state)
                return Promise.resolve()
              },
            }),
          }
        : {}),
      onEnded: (event) => ended.push(event),
    }),
  )
  if (demo === undefined) throw new Error('no demo')

  return { demo, executor, restored, saved, ended, scope }
}

beforeEach(() => {
  window.localStorage.clear()
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
})

describe('useDemonstration', () => {
  it('waits the caption reading time with narration off, then advances and ends', async () => {
    vi.useFakeTimers()
    const { demo, executor, ended } = setup()

    expect(demo.narration.value).toBe('unavailable') // no speechSynthesis in jsdom
    demo.load(SCRIPT)
    expect(demo.active.value).toBe(false)
    demo.start()
    await nextTick()

    expect(demo.state.value).toBe('playing')
    expect(demo.index.value).toBe(0)
    expect(demo.step.value?.text).toBe('First sentence. Second one!')
    expect(executor.batches).toEqual([[{ type: 'clear' }, { type: 'camera', preset: 'anterior' }]])

    const hold = captionTime('First sentence. Second one!', 'en')
    expect(hold).toBe(
      captionDuration('First sentence.', 'en') + captionDuration('Second one!', 'en'),
    )

    await vi.advanceTimersByTimeAsync(hold - 10)
    expect(demo.index.value).toBe(0)
    await vi.advanceTimersByTimeAsync(20)
    expect(demo.index.value).toBe(1)

    await vi.advanceTimersByTimeAsync(captionTime('Vascular system: capillaries.', 'en'))
    expect(demo.state.value).toBe('ended')
    expect(ended).toEqual([{ stepsSeen: 2, script: SCRIPT }])
  })

  it('holds the caption while paused, and resumes the remaining time', async () => {
    vi.useFakeTimers()
    const { demo } = setup()
    demo.load(SCRIPT)
    demo.start()
    await nextTick()

    await vi.advanceTimersByTimeAsync(500)
    demo.pause()
    expect(demo.state.value).toBe('paused')
    await vi.advanceTimersByTimeAsync(60_000)
    expect(demo.index.value).toBe(0)

    demo.resume()
    await vi.advanceTimersByTimeAsync(captionTime('First sentence. Second one!', 'en'))
    expect(demo.index.value).toBe(1)
  })

  it('waits for narration to return to idle with narration on', async () => {
    const speech = installSpeech(['en-GB'])
    window.localStorage.setItem(NARRATION_STORAGE_KEY, 'on')
    const { demo } = setup()

    expect(demo.narration.value).toBe('on')
    demo.load(SCRIPT)
    demo.start()
    await nextTick()

    expect(speech.spoken.map((utterance) => utterance.text)).toEqual(['First sentence.'])
    speech.finishCurrent()
    await nextTick()
    expect(demo.index.value).toBe(0)

    speech.finishCurrent() // last sentence: narration goes idle
    await new Promise((resolve) => setTimeout(resolve, 0))
    expect(demo.index.value).toBe(1)
    expect(speech.spoken.at(-1)?.text).toBe('Vascular system: capillaries.')
  })

  it('stores the narration preference, off by default', () => {
    installSpeech(['en-GB'])
    const { demo } = setup()

    expect(demo.narration.value).toBe('off')
    demo.toggleNarration()
    expect(demo.narration.value).toBe('on')
    expect(window.localStorage.getItem(NARRATION_STORAGE_KEY)).toBe('on')
    demo.toggleNarration()
    expect(window.localStorage.getItem(NARRATION_STORAGE_KEY)).toBe('off')
  })

  it('reports narration unavailable when there is no voice for the language', () => {
    installSpeech(['en-GB'])
    window.localStorage.setItem(NARRATION_STORAGE_KEY, 'on')
    const { demo } = setup({ locale: 'bn' })

    expect(demo.narration.value).toBe('unavailable')
  })

  it('exits: clears the model, restores the camera and unloads', async () => {
    vi.useFakeTimers()
    const { demo, executor, restored, saved } = setup({ camera: true })
    demo.load(SCRIPT)
    demo.start()
    await nextTick()

    await demo.exit()

    expect(executor.cancel).toHaveBeenCalled()
    expect(executor.batches.at(-1)).toEqual([{ type: 'clear' }])
    expect(restored).toEqual([saved])
    expect(demo.active.value).toBe(false)
    expect(demo.script.value).toBeNull()
  })

  it('stops everything when its scope is disposed', async () => {
    vi.useFakeTimers()
    const { demo, scope, ended } = setup()
    demo.load(SCRIPT)
    demo.start()
    await nextTick()

    scope.stop()
    await vi.advanceTimersByTimeAsync(60_000)
    expect(ended).toEqual([])
  })
})

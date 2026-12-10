/**
 * Fakes for the speech providers' specs (handover 23). Imported by tests only.
 */
import { vi } from 'vitest'
import type { RecognitionEventLike, SpeechRecognitionLike } from './WebSpeechInput'

export class FakeRecognition implements SpeechRecognitionLike {
  static instances: FakeRecognition[] = []
  lang = ''
  interimResults = false
  continuous = false
  maxAlternatives = 0
  onresult: ((event: RecognitionEventLike) => void) | null = null
  onerror: ((event: { error: string }) => void) | null = null
  onend: (() => void) | null = null
  start = vi.fn()
  stop = vi.fn(() => this.onend?.())
  abort = vi.fn()

  constructor() {
    FakeRecognition.instances.push(this)
  }

  emit(parts: { text: string; final: boolean }[]): void {
    const results = parts.map((part) =>
      Object.assign([{ transcript: part.text }], { isFinal: part.final }),
    )
    this.onresult?.({ resultIndex: 0, results } as unknown as RecognitionEventLike)
  }

  static latest(): FakeRecognition {
    const last = FakeRecognition.instances[FakeRecognition.instances.length - 1]
    if (last === undefined) throw new Error('no recognition started')

    return last
  }
}

export class FakeUtterance {
  voice: SpeechSynthesisVoice | null = null
  lang = ''
  rate = 1
  pitch = 1
  onend: (() => void) | null = null
  onerror: (() => void) | null = null
  constructor(public text: string) {}
}

export function fakeVoice(
  name: string,
  lang: string,
  extra: Partial<SpeechSynthesisVoice> = {},
): SpeechSynthesisVoice {
  return {
    name,
    lang,
    localService: false,
    default: false,
    voiceURI: name,
    ...extra,
  } as SpeechSynthesisVoice
}

export function fakeSynth(voices: SpeechSynthesisVoice[]) {
  const listeners = new Set<() => void>()

  return {
    voices,
    speak: vi.fn(),
    cancel: vi.fn(),
    getVoices: vi.fn(() => voices),
    addEventListener: vi.fn((_type: string, fn: () => void) => listeners.add(fn)),
    removeEventListener: vi.fn((_type: string, fn: () => void) => listeners.delete(fn)),
    fireVoicesChanged(): void {
      listeners.forEach((fn) => fn())
    },
  }
}

/** A microphone stream whose tracks record whether they were stopped. */
export function fakeStream() {
  const track = { stop: vi.fn(), kind: 'audio' }

  return { track, stream: { getTracks: () => [track] } as unknown as MediaStream }
}

/** An AudioContext whose analyser reports a constant sample value. */
export function fakeAudioContext(sample = 0.5) {
  const close = vi.fn(async () => undefined)
  class Ctx {
    createMediaStreamSource() {
      return { connect: vi.fn() }
    }
    createAnalyser() {
      return {
        fftSize: 0,
        getFloatTimeDomainData(buffer: Float32Array) {
          buffer.fill(sample)
        },
      }
    }
    close = close
  }

  return { Ctx: Ctx as unknown as new () => AudioContext, close }
}

/**
 * Browser speech recognition as a SpeechInputProvider — handover 23.
 *
 * The handover 18/19 behaviour of `useVoice`, moved here unchanged: interim
 * results, one final transcript per turn, and Bangla listening as bn-BD with
 * one silent retry as bn-IN where a browser refuses that tag. With
 * `continuous: true` the recogniser keeps listening and emits each finished
 * phrase as its own `final`.
 *
 * Nothing is recorded or uploaded by this code; recognition is the browser's
 * own. The level meter (optional) only reads loudness, and is skipped on
 * Android, where a second microphone stream makes recognition fail.
 */

import { InputEmitter } from './emitter'
import { startLevelMeter, type LevelMeter, type LevelMeterEnv } from './levelMeter'
import type { SpeechInputEvent, SpeechInputProvider } from './types'

/* Minimal typings: lib.dom does not ship SpeechRecognition. */
interface RecognitionAlternative {
  readonly transcript: string
}
interface RecognitionResult {
  readonly isFinal: boolean
  readonly length: number
  readonly [index: number]: RecognitionAlternative
}
interface RecognitionResultList {
  readonly length: number
  readonly [index: number]: RecognitionResult
}
export interface RecognitionEventLike {
  readonly resultIndex: number
  readonly results: RecognitionResultList
}
export interface RecognitionErrorLike {
  readonly error: string
}
export interface SpeechRecognitionLike {
  lang: string
  interimResults: boolean
  continuous: boolean
  maxAlternatives: number
  onresult: ((event: RecognitionEventLike) => void) | null
  onerror: ((event: RecognitionErrorLike) => void) | null
  onend: (() => void) | null
  start(): void
  stop(): void
  abort(): void
}
export type RecognitionConstructor = new () => SpeechRecognitionLike

export function recognitionConstructor(): RecognitionConstructor | null {
  if (typeof window === 'undefined') return null
  const scope = window as unknown as {
    SpeechRecognition?: RecognitionConstructor
    webkitSpeechRecognition?: RecognitionConstructor
  }

  return scope.SpeechRecognition ?? scope.webkitSpeechRecognition ?? null
}

/** A second tag to try when the browser will not listen in the first. */
const RECOGNITION_FALLBACK: Record<string, string> = {
  'bn-bd': 'bn-IN',
}

/** Emitted as `error` when `start()` itself throws. */
export const COULD_NOT_START = 'could-not-start'

export interface WebSpeechInputOptions {
  Recognition?: RecognitionConstructor | null
  /** Report microphone loudness as `level`; default true (never on Android). */
  meter?: boolean
  meterEnv?: LevelMeterEnv
}

function isAndroid(): boolean {
  return typeof navigator !== 'undefined' && /android/i.test(navigator.userAgent ?? '')
}

export class WebSpeechInput implements SpeechInputProvider {
  readonly supported: boolean
  private readonly Recognition: RecognitionConstructor | null
  private readonly events = new InputEmitter()
  private readonly meterEnabled: boolean
  private readonly meterEnv: LevelMeterEnv | undefined
  private recognition: SpeechRecognitionLike | null = null
  private meter: Promise<LevelMeter | null> | null = null

  constructor(options: WebSpeechInputOptions = {}) {
    this.Recognition =
      options.Recognition === undefined ? recognitionConstructor() : options.Recognition
    this.supported = this.Recognition !== null
    this.meterEnabled = options.meter ?? !isAndroid()
    this.meterEnv = options.meterEnv
  }

  on(event: SpeechInputEvent, fn: (payload: never) => void): () => void {
    return this.events.on(event, fn as (payload: unknown) => void)
  }

  get listening(): boolean {
    return this.recognition !== null
  }

  start(o: { lang: string; continuous: boolean }): void {
    if (this.Recognition === null || this.recognition !== null) return
    this.startMeter()
    this.listen(o.lang, o.continuous)
  }

  private listen(lang: string, continuous: boolean): void {
    const Recognition = this.Recognition
    if (Recognition === null) return

    const instance = new Recognition()
    instance.lang = lang
    instance.interimResults = true
    instance.continuous = continuous
    instance.maxAlternatives = 1

    let finalText = ''
    let retryWith: string | null = null

    instance.onresult = (event) => {
      let live = ''
      for (let i = event.resultIndex; i < event.results.length; i += 1) {
        const result = event.results[i]
        const text = result?.[0]?.transcript ?? ''
        if (result?.isFinal) {
          if (continuous) {
            const phrase = text.trim()
            if (phrase !== '') this.events.emit('final', phrase)
          } else {
            finalText += text
          }
        } else live += text
      }
      this.events.emit('interim', (finalText + live).trim())
    }

    instance.onerror = (event) => {
      if (event.error === 'aborted') return

      const fallback = RECOGNITION_FALLBACK[lang.toLowerCase()]
      if (event.error === 'language-not-supported' && fallback !== undefined) {
        // bn-BD is not offered everywhere; bn-IN hears the same language.
        retryWith = fallback
        return
      }

      this.events.emit('error', event.error)
    }

    instance.onend = () => {
      if (this.recognition !== instance) return
      this.recognition = null
      const transcript = finalText.trim()
      if (retryWith !== null && transcript === '') {
        this.listen(retryWith, continuous)
        return
      }
      this.stopMeter()
      if (transcript !== '') this.events.emit('final', transcript)
      this.events.emit('end')
    }

    this.recognition = instance

    try {
      instance.start()
    } catch {
      this.recognition = null
      this.stopMeter()
      this.events.emit('error', COULD_NOT_START)
      this.events.emit('end')
    }
  }

  /** Ends listening; a final transcript already heard is still delivered. */
  stop(): void {
    this.recognition?.stop()
  }

  /** Ends listening and discards whatever was heard. No events follow. */
  cancel(): void {
    this.stopMeter()
    if (this.recognition === null) return
    const instance = this.recognition
    instance.onresult = null
    instance.onend = null
    instance.onerror = null
    this.recognition = null
    instance.abort()
  }

  private startMeter(): void {
    if (!this.meterEnabled || this.meter !== null) return
    this.meter = startLevelMeter({
      onLevel: (level) => this.events.emit('level', level),
      env: this.meterEnv,
    })
  }

  private stopMeter(): void {
    const pending = this.meter
    this.meter = null
    if (pending === null) return
    void pending.then((meter) => meter?.stop())
    this.events.emit('level', 0)
  }
}

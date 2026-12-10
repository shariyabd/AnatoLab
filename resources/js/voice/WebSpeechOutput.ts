/**
 * Browser speech synthesis as a SpeechOutputProvider — handover 23.
 *
 * Keeps the handover 18/19 rules: without a chosen voice it picks the most
 * natural one of the language (`pickVoice`), and for any language but English
 * it refuses to speak with no voice of that language — Bangla read by an
 * English voice is noise, not help (decision D5). `canSpeak()` lets the panel
 * say so instead.
 *
 * Chrome fills the voice list asynchronously; `voiceschanged` is forwarded to
 * `onVoicesChanged` listeners.
 */

import { pickVoice, primaryOf, toVoiceOption, voicesFor } from './voiceCatalog'
import type { SpeechOutputProvider, VoiceOption } from './types'

export interface SynthesisLike {
  speak(utterance: SpeechSynthesisUtterance): void
  cancel(): void
  getVoices(): SpeechSynthesisVoice[]
  addEventListener?: (type: string, listener: () => void) => void
  removeEventListener?: (type: string, listener: () => void) => void
}

export function synthesis(): SynthesisLike | null {
  if (typeof window === 'undefined') return null
  if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') return null

  return (window.speechSynthesis as unknown as SynthesisLike | undefined) ?? null
}

interface Current {
  utterance: SpeechSynthesisUtterance
  finish: () => void
}

export class WebSpeechOutput implements SpeechOutputProvider {
  readonly supported: boolean
  private readonly speech: SynthesisLike | null
  private current: Current | null = null

  constructor(speech: SynthesisLike | null = synthesis()) {
    this.speech = speech
    this.supported = speech !== null
  }

  /** The browser's own voices, unfiltered (pickVoice wants the raw objects). */
  rawVoices(): SpeechSynthesisVoice[] {
    return this.speech?.getVoices() ?? []
  }

  voices(lang?: string): VoiceOption[] {
    const all = this.rawVoices()
    const chosen = lang === undefined ? all : voicesFor(all, lang)

    return chosen.map(toVoiceOption)
  }

  /** English always: the browser's default voice reads it. Others need their own. */
  canSpeak(lang: string): boolean {
    if (this.speech === null) return false
    if (primaryOf(lang) === 'en') return true

    return pickVoice(this.rawVoices(), lang) !== null
  }

  onVoicesChanged(fn: () => void): () => void {
    this.speech?.addEventListener?.('voiceschanged', fn)

    return () => this.speech?.removeEventListener?.('voiceschanged', fn)
  }

  speak(
    text: string,
    o: { lang: string; voice?: VoiceOption; rate?: number; onEnd?: () => void },
  ): Promise<void> {
    const speech = this.speech
    const clean = text.trim()
    if (speech === null || clean === '') return Promise.resolve()

    this.stop()

    const raw = this.rawVoices()
    const wanted =
      o.voice === undefined
        ? null
        : (raw.find((voice) => (voice.voiceURI || voice.name) === o.voice?.id) ?? null)
    const voice = wanted ?? pickVoice(raw, o.lang)
    if (voice === null && primaryOf(o.lang) !== 'en') {
      return Promise.reject(new Error('no-voice'))
    }

    const next = new SpeechSynthesisUtterance(clean)
    if (voice !== null) {
      next.voice = voice
      next.lang = voice.lang
    } else {
      next.lang = o.lang
    }
    next.rate = o.rate ?? 1
    next.pitch = 1

    return new Promise<void>((resolve) => {
      const finish = (): void => {
        if (this.current?.utterance !== next) return
        this.current = null
        o.onEnd?.()
        resolve()
      }
      next.onend = finish
      next.onerror = finish

      this.current = { utterance: next, finish }
      speech.speak(next)
    })
  }

  get speaking(): boolean {
    return this.current !== null
  }

  stop(): void {
    if (this.speech === null || this.current === null) return
    const { finish } = this.current
    this.speech.cancel()
    finish()
  }
}

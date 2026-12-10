/**
 * Server speech synthesis as a SpeechOutputProvider — handover 23.
 *
 * Used only when the server names a speech adapter. Posts the text to
 * POST /api/v1/voice/speak and plays the audio it streams back. When the
 * server answers 409 `useBrowser` (no server voice, or an offline adapter)
 * it hands the text to the fallback — the browser's own voice — so a reply
 * is never silently dropped.
 */

import { jsonHeaders } from '@/composables/useTutor'
import type { SpeechOutputProvider, VoiceOption } from './types'
import { primaryOf } from './voiceCatalog'

export const SPEAK_ENDPOINT = '/api/v1/voice/speak'
const MAX_CHARACTERS = 1200

export interface AudioLike {
  onended: (() => void) | null
  onerror: (() => void) | null
  play(): Promise<void> | void
  pause(): void
}

export interface ServerSpeechOutputOptions {
  fallback?: SpeechOutputProvider
  fetch?: typeof fetch
  createAudio?: (url: string) => AudioLike
  objectUrls?: { create(blob: Blob): string; revoke(url: string): void }
}

type SpeakOptions = Parameters<SpeechOutputProvider['speak']>[1]

export class ServerSpeechOutput implements SpeechOutputProvider {
  readonly supported = true
  private readonly options: ServerSpeechOutputOptions
  private generation = 0
  private current: { audio: AudioLike | null; url: string | null; finish: () => void } | null = null

  constructor(options: ServerSpeechOutputOptions = {}) {
    this.options = options
  }

  voices(lang?: string): VoiceOption[] {
    return this.options.fallback?.voices(lang) ?? []
  }

  /** The server decides; with a fallback, the browser covers what it cannot. */
  canSpeak(): boolean {
    return true
  }

  onVoicesChanged(fn: () => void): () => void {
    return this.options.fallback?.onVoicesChanged?.(fn) ?? (() => undefined)
  }

  async speak(text: string, o: SpeakOptions): Promise<void> {
    const clean = text.trim().slice(0, MAX_CHARACTERS)
    if (clean === '') return

    this.stop()
    const generation = ++this.generation

    return new Promise<void>((resolve) => {
      let done = false
      const finish = (): void => {
        if (done) return
        done = true
        const current = this.current
        if (current !== null && current.finish === finish) {
          this.current = null
          if (current.url !== null) this.revoke(current.url)
        }
        o.onEnd?.()
        resolve()
      }
      this.current = { audio: null, url: null, finish }

      void this.fetchAudio(clean, o)
        .then(async (outcome) => {
          if (generation !== this.generation || done) return

          if (outcome === 'use-browser') {
            const fallback = this.options.fallback
            if (fallback === undefined || !fallback.supported) {
              finish()
              return
            }
            await fallback.speak(clean, { ...o, onEnd: undefined }).catch(() => undefined)
            finish()
            return
          }
          if (outcome === null) {
            finish()
            return
          }

          const url = this.options.objectUrls?.create(outcome) ?? URL.createObjectURL(outcome)
          const audio: AudioLike = (
            this.options.createAudio ?? ((src: string) => new Audio(src) as unknown as AudioLike)
          )(url)
          if (this.current?.finish === finish) {
            this.current.audio = audio
            this.current.url = url
          }
          audio.onended = finish
          audio.onerror = finish
          await Promise.resolve(audio.play()).catch(() => finish())
        })
        .catch(() => finish())
    })
  }

  private revoke(url: string): void {
    if (this.options.objectUrls !== undefined) this.options.objectUrls.revoke(url)
    else URL.revokeObjectURL(url)
  }

  stop(): void {
    this.generation += 1
    const current = this.current
    if (current === null) return
    current.audio?.pause()
    this.options.fallback?.stop()
    current.finish()
  }

  private async fetchAudio(text: string, o: SpeakOptions): Promise<Blob | 'use-browser' | null> {
    const response = await (this.options.fetch ?? fetch)(SPEAK_ENDPOINT, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { ...jsonHeaders(true), Accept: 'audio/*, application/json' },
      body: JSON.stringify({
        text,
        locale: primaryOf(o.lang) || 'en',
        voice_id: o.voice?.id ?? null,
        gender: o.voice !== undefined && o.voice.gender !== 'unknown' ? o.voice.gender : null,
        rate: o.rate ?? 1,
      }),
    })

    if (response.status === 409) return 'use-browser'
    if (!response.ok) return 'use-browser'

    return response.blob()
  }
}

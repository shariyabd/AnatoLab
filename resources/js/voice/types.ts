/**
 * Provider-agnostic speech in and out — handover 23 (Final PRD 5.1, §15).
 *
 * The tutor talks to these two interfaces and never to the Web Speech API or
 * a server endpoint directly. Browser speech (`WebSpeechInput`,
 * `WebSpeechOutput`) is the default: free, no key, nothing recorded or
 * uploaded. `ServerSpeechInput` / `ServerSpeechOutput` are used only when the
 * server names a speech adapter (Inertia prop `voiceProvider`).
 */

/** Events a speech input emits; payloads documented on `SpeechInputPayloads`. */
export type SpeechInputEvent = 'interim' | 'final' | 'error' | 'end' | 'level'

/**
 * - `interim`: the text heard so far (string)
 * - `final`: the finished transcript (string, never empty)
 * - `error`: a recognition error code, Web Speech style (`not-allowed`, …)
 * - `end`: listening stopped (no payload)
 * - `level`: microphone loudness, RMS 0..1 (number)
 */
export interface SpeechInputPayloads {
  interim: string
  final: string
  error: string
  end: undefined
  level: number
}

export interface SpeechInputProvider {
  readonly supported: boolean
  start(o: { lang: string; continuous: boolean }): void
  stop(): void
  cancel(): void
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  on(e: SpeechInputEvent, fn: (p: any) => void): () => void
}

export interface SpeechOutputProvider {
  readonly supported: boolean
  voices(lang?: string): VoiceOption[]
  speak(
    text: string,
    o: {
      lang: string
      voice?: VoiceOption
      rate?: number
      /**
       * Additive: called synchronously when the utterance ends, errors or is
       * stopped — before the promise settles — so a speaking flag never
       * lingers for a microtask.
       */
      onEnd?: () => void
    },
  ): Promise<void>
  stop(): void
  /** Additive: may this provider speak `lang` at all? Absent ⇒ ask `voices()`. */
  canSpeak?(lang: string): boolean
  /** Additive: the voice list changed (Chrome loads it asynchronously). */
  onVoicesChanged?(fn: () => void): () => void
}

export interface VoiceOption {
  id: string
  name: string
  lang: string
  gender: 'female' | 'male' | 'unknown'
  local: boolean
}

/** How the mic button behaves. */
export type VoiceMode = 'toggle' | 'hold' | 'continuous'

/** The male/female filter; `any` shows every voice. */
export type VoiceGender = 'female' | 'male' | 'any'

export const VOICE_MODES: readonly VoiceMode[] = ['toggle', 'hold', 'continuous']
export const VOICE_GENDERS: readonly VoiceGender[] = ['any', 'female', 'male']

export const MIN_RATE = 0.75
export const MAX_RATE = 1.25

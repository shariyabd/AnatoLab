/**
 * "Let the organ speak" — handover 19, contract C7.
 *
 * Reads a body part's first-person narration aloud with the browser's own Web
 * Speech API (decision D5: no external TTS, no key), with a live caption that
 * highlights the sentence being spoken.
 *
 * Three things shape it:
 *
 * - **One utterance per sentence.** `boundary` events are unreliable across
 *   engines (and absent for most Bangla voices), and Chrome silently stops a
 *   long utterance after about fifteen seconds. Speaking sentence by sentence
 *   gives an exact caption position and dodges the cut-off.
 * - **Captions always play.** When the device has no voice for the locale —
 *   common for Bangla — or no speech synthesis at all, the caption still runs,
 *   advancing on a reading-pace timer, and `mode` is `'captions'` so the page
 *   can say why it is silent. Nothing about the caption depends on a voice.
 * - **Voices arrive late.** `getVoices()` is empty until `voiceschanged` fires
 *   on Chrome, so `hasVoiceFor` is reactive to it.
 *
 * Everything stops when the owning scope is disposed, so a narration never
 * keeps talking after the student has navigated away.
 */

import { computed, getCurrentScope, onScopeDispose, readonly, ref, shallowRef } from 'vue'

export type NarrationLocale = 'en' | 'bn'

export type NarrationStatus = 'idle' | 'speaking' | 'paused'

/** `voice`: spoken aloud. `captions`: no usable voice, the caption runs on a timer. */
export type NarrationMode = 'voice' | 'captions'

/** Preferred voice languages, best first. */
const VOICE_LANGS: Record<NarrationLocale, readonly string[]> = {
  bn: ['bn-bd', 'bn-in', 'bn'],
  en: ['en-gb', 'en-us', 'en-in', 'en'],
}

/** Utterance tag when no voice was found — lets the engine try its own. */
const UTTERANCE_LANG: Record<NarrationLocale, string> = { bn: 'bn-BD', en: 'en-GB' }

/**
 * Caption reading pace in characters per second, per locale. Bangla packs more
 * sound into each character cluster, so it is read a little slower.
 */
const CAPTION_CPS: Record<NarrationLocale, number> = { en: 15, bn: 11 }
const MIN_SENTENCE_MS = 1800

const SPEECH_RATE = 0.95

function synthesis(): SpeechSynthesis | null {
  if (typeof window === 'undefined') return null
  const speech = (window as Window & { speechSynthesis?: SpeechSynthesis }).speechSynthesis
  return speech ?? null
}

function utteranceConstructor(): typeof SpeechSynthesisUtterance | null {
  if (typeof window === 'undefined') return null
  const scope = window as Window & { SpeechSynthesisUtterance?: typeof SpeechSynthesisUtterance }
  return scope.SpeechSynthesisUtterance ?? null
}

/**
 * Splits narration into caption sentences. Ends on `.`, `!`, `?` and the
 * Bangla দাঁড়ি `।`, keeping the mark with its sentence.
 */
export function splitSentences(text: string): string[] {
  const clean = text.replace(/\s+/g, ' ').trim()
  if (clean === '') return []

  const digit = /[0-9০-৯]/
  const parts: string[] = []
  let start = 0

  for (let i = 0; i < clean.length; i++) {
    const ch = clean[i] as string
    if (!'.!?।'.includes(ch)) continue
    // A decimal point (1.5 litres, ৩৬.৫) is not the end of a sentence.
    if (ch === '.' && digit.test(clean[i - 1] ?? '') && digit.test(clean[i + 1] ?? '')) continue

    let end = i + 1
    while (end < clean.length && /[.!?।"”’)]/.test(clean[end] as string)) end += 1
    // Only a break followed by a space (or the end) closes a sentence.
    if (end < clean.length && clean[end] !== ' ') continue

    parts.push(clean.slice(start, end).trim())
    start = end
    i = end - 1
  }

  if (start < clean.length) parts.push(clean.slice(start).trim())

  return parts.filter((part) => part !== '')
}

/**
 * The best voice for a locale, or null. Exported for tests: every platform's
 * voice list is different.
 */
export function pickNarrationVoice(
  voices: readonly SpeechSynthesisVoice[],
  locale: NarrationLocale,
): SpeechSynthesisVoice | null {
  const wanted = VOICE_LANGS[locale]
  let best: SpeechSynthesisVoice | null = null
  let bestScore = -Infinity

  for (const voice of voices) {
    const lang = voice.lang.replace('_', '-').toLowerCase()
    const rank = wanted.findIndex((prefix) =>
      prefix.includes('-') ? lang === prefix : lang === prefix || lang.startsWith(`${prefix}-`),
    )
    if (rank === -1) continue

    let score = (wanted.length - rank) * 10
    if (/natural|neural|premium|enhanced|google/i.test(voice.name)) score += 4
    if (voice.localService) score += 1
    if (voice.default) score += 1

    if (score > bestScore) {
      best = voice
      bestScore = score
    }
  }

  return best
}

/** How long the caption holds a sentence when no voice is reading it. */
export function captionDuration(sentence: string, locale: NarrationLocale): number {
  return Math.max(MIN_SENTENCE_MS, Math.round((sentence.length / CAPTION_CPS[locale]) * 1000))
}

export function useNarration() {
  const speech = synthesis()
  const Utterance = utteranceConstructor()

  /** Speech synthesis exists at all. Captions work either way. */
  const supported = speech !== null && Utterance !== null

  const voices = shallowRef<readonly SpeechSynthesisVoice[]>(speech?.getVoices() ?? [])
  const status = ref<NarrationStatus>('idle')
  const mode = ref<NarrationMode>('voice')
  const sentences = shallowRef<readonly string[]>([])
  /** Index into `sentences` of the one being read, or -1. */
  const current = ref(-1)
  const locale = ref<NarrationLocale>('en')

  /** Bumped by every speak/stop, so callbacks from an earlier run are ignored. */
  let run = 0
  let timer: ReturnType<typeof setTimeout> | null = null
  /** Captions mode: when the current sentence started and how long it holds. */
  let sentenceStartedAt = 0
  let sentenceRemaining = 0

  function refreshVoices(): void {
    voices.value = speech?.getVoices() ?? []
  }

  if (speech !== null && typeof speech.addEventListener === 'function') {
    speech.addEventListener('voiceschanged', refreshVoices)
  }

  function hasVoiceFor(target: NarrationLocale): boolean {
    return supported && pickNarrationVoice(voices.value, target) !== null
  }

  function clearTimer(): void {
    if (timer !== null) clearTimeout(timer)
    timer = null
  }

  function finish(token: number): void {
    if (token !== run) return
    clearTimer()
    status.value = 'idle'
    current.value = -1
  }

  function speakSentence(index: number, token: number, voice: SpeechSynthesisVoice | null): void {
    if (token !== run || speech === null || Utterance === null) return
    const text = sentences.value[index]
    if (text === undefined) {
      finish(token)
      return
    }

    current.value = index
    const utterance = new Utterance(text)
    utterance.rate = SPEECH_RATE
    utterance.lang = voice?.lang ?? UTTERANCE_LANG[locale.value]
    if (voice !== null) utterance.voice = voice
    utterance.onend = () => speakSentence(index + 1, token, voice)
    utterance.onerror = (event: SpeechSynthesisErrorEvent) => {
      // `interrupted`/`canceled` are our own stop(); anything else ends the run.
      if (event.error === 'interrupted' || event.error === 'canceled') return
      finish(token)
    }
    speech.speak(utterance)
  }

  function captionSentence(index: number, token: number, holdMs?: number): void {
    if (token !== run) return
    const text = sentences.value[index]
    if (text === undefined) {
      finish(token)
      return
    }

    current.value = index
    sentenceRemaining = holdMs ?? captionDuration(text, locale.value)
    sentenceStartedAt = Date.now()
    clearTimer()
    timer = setTimeout(() => captionSentence(index + 1, token), sentenceRemaining)
  }

  /**
   * Reads `text` in `target`'s language. Replaces anything already playing.
   * Returns the mode it chose, so a caller can announce a silent caption.
   */
  function speak(text: string, target: NarrationLocale): NarrationMode {
    stop()
    const token = run

    locale.value = target
    sentences.value = splitSentences(text)
    if (sentences.value.length === 0) return mode.value

    refreshVoices()
    const voice = supported ? pickNarrationVoice(voices.value, target) : null
    status.value = 'speaking'

    if (supported && voice !== null) {
      mode.value = 'voice'
      speakSentence(0, token, voice)
    } else {
      mode.value = 'captions'
      captionSentence(0, token)
    }

    return mode.value
  }

  function stop(): void {
    run += 1
    clearTimer()
    if (speech !== null && (status.value !== 'idle' || speech.speaking || speech.pending)) {
      speech.cancel()
    }
    status.value = 'idle'
    current.value = -1
  }

  function pause(): void {
    if (status.value !== 'speaking') return
    status.value = 'paused'

    if (mode.value === 'voice') {
      speech?.pause()
      return
    }

    clearTimer()
    sentenceRemaining = Math.max(0, sentenceRemaining - (Date.now() - sentenceStartedAt))
  }

  function resume(): void {
    if (status.value !== 'paused') return
    status.value = 'speaking'

    if (mode.value === 'voice') {
      speech?.resume()
      return
    }

    captionSentence(current.value, run, Math.max(sentenceRemaining, 400))
  }

  function toggle(): void {
    if (status.value === 'speaking') pause()
    else if (status.value === 'paused') resume()
  }

  if (getCurrentScope() !== undefined) {
    onScopeDispose(() => {
      stop()
      if (speech !== null && typeof speech.removeEventListener === 'function') {
        speech.removeEventListener('voiceschanged', refreshVoices)
      }
    })
  }

  return {
    supported,
    speak,
    stop,
    pause,
    resume,
    toggle,
    hasVoiceFor,
    status: readonly(status),
    speaking: computed(() => status.value !== 'idle'),
    paused: computed(() => status.value === 'paused'),
    mode: readonly(mode),
    sentences: readonly(sentences),
    current: readonly(current),
    locale: readonly(locale),
  }
}

export type Narration = ReturnType<typeof useNarration>

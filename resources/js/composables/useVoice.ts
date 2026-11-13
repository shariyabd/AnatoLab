/**
 * Voice in and out for the tutor — handover 18 (C3), bilingual in handover 19.
 *
 * Speech recognition (push-to-talk) and read-aloud, both from the Web Speech
 * API, both feature-detected: where the browser has neither, the flags are
 * false and the panel shows no controls rather than dead buttons. Nothing is
 * recorded or uploaded by this code — recognition is the browser's own.
 *
 * The language follows the page: pass `lang` as a getter and it is read at
 * each use. Bangla listens as bn-BD and, where a browser refuses that tag,
 * retries once as bn-IN. Read-aloud picks a voice of the same language and,
 * when the device has none, stays silent rather than reading Bangla with an
 * English voice — `hasVoiceFor()` lets the panel say so (decision D5).
 *
 * Everything stops when the owning component unmounts, so a reply never keeps
 * talking after the student has navigated away.
 */

import { getCurrentScope, onScopeDispose, readonly, ref, shallowRef } from 'vue'
import { useTutorI18n } from '@/composables/useTutorI18n'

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
type RecognitionConstructor = new () => SpeechRecognitionLike

function recognitionConstructor(): RecognitionConstructor | null {
  if (typeof window === 'undefined') return null
  const scope = window as unknown as {
    SpeechRecognition?: RecognitionConstructor
    webkitSpeechRecognition?: RecognitionConstructor
  }

  return scope.SpeechRecognition ?? scope.webkitSpeechRecognition ?? null
}

function synthesis(): SpeechSynthesis | null {
  if (typeof window === 'undefined') return null
  if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') return null

  return window.speechSynthesis ?? null
}

const NATURAL = /natural|neural|premium|enhanced|wavenet/i
const PLEASANT = /google|samantha|daniel|karen|serena|moira|aria|jenny|guy|libby|sonia|ava|allison/i
const ROBOTIC =
  /espeak|compact|fred|albert|zarvox|trinoids|bad news|bells|boing|bubbles|cellos|whisper/i

/** Regional tags to prefer, in order, when the exact one is not installed. */
const REGIONAL_PREFERENCE: Record<string, readonly string[]> = {
  en: ['en-gb', 'en-us'],
  bn: ['bn-bd', 'bn-in'],
}

function primaryOf(lang: string): string {
  return lang.replace('_', '-').toLowerCase().split('-')[0] ?? ''
}

/**
 * The most natural voice on offer for `lang`'s language (English by default),
 * or null when the device has none — then the caller decides whether to let
 * the browser pick. Exported for tests: voice lists differ on every platform.
 */
export function pickVoice(
  voices: readonly SpeechSynthesisVoice[],
  lang = 'en-GB',
): SpeechSynthesisVoice | null {
  let best: SpeechSynthesisVoice | null = null
  let bestScore = -Infinity
  const primary = primaryOf(lang)
  const regional = REGIONAL_PREFERENCE[primary] ?? []

  for (const voice of voices) {
    const voiceLang = voice.lang.replace('_', '-').toLowerCase()
    if (primaryOf(voiceLang) !== primary) continue

    let score = 0
    if (voiceLang === lang.toLowerCase()) score += 4
    else if (regional.includes(voiceLang)) score += 3 - regional.indexOf(voiceLang)
    if (NATURAL.test(voice.name)) score += 6
    if (PLEASANT.test(voice.name)) score += 3
    if (ROBOTIC.test(voice.name)) score -= 8
    if (voice.localService) score += 1
    if (voice.default) score += 1

    if (score > bestScore) {
      best = voice
      bestScore = score
    }
  }

  return best
}

/** Recognition error code → catalog key under `tutor.voice`. */
const RECOGNITION_ERRORS: Record<string, string> = {
  'not-allowed': 'not_allowed',
  'service-not-allowed': 'service_not_allowed',
  'audio-capture': 'audio_capture',
  'no-speech': 'no_speech',
  network: 'network',
  'language-not-supported': 'language_not_supported',
}

/** A second tag to try when the browser will not listen in the first. */
const RECOGNITION_FALLBACK: Record<string, string> = {
  'bn-bd': 'bn-IN',
}

export interface VoiceOptions {
  /**
   * BCP 47 tag for recognition and the preferred read-aloud voice, or a
   * getter for one — read at each use, so a locale switch takes effect on
   * the next question without remounting.
   */
  lang?: string | (() => string)
}

export function useVoice(options: VoiceOptions = {}) {
  const { t } = useTutorI18n()
  const currentLang = (): string =>
    (typeof options.lang === 'function' ? options.lang() : options.lang) ?? 'en-GB'
  const Recognition = recognitionConstructor()
  const speech = synthesis()

  const recognitionSupported = Recognition !== null
  const synthesisSupported = speech !== null

  const isListening = ref(false)
  const interim = ref('')
  const listenError = ref<string | null>(null)
  const isSpeaking = ref(false)

  /* Voice lists load asynchronously in Chrome; keep a reactive copy. */
  const voices = shallowRef<readonly SpeechSynthesisVoice[]>(speech?.getVoices() ?? [])
  const refreshVoices = (): void => {
    voices.value = speech?.getVoices() ?? []
  }
  const voiceEvents = speech as unknown as {
    addEventListener?: (type: string, listener: () => void) => void
    removeEventListener?: (type: string, listener: () => void) => void
  } | null
  voiceEvents?.addEventListener?.('voiceschanged', refreshVoices)

  /**
   * Whether read-aloud can speak `lang` (default: the current language).
   * English always can — the browser's default voice reads it; any other
   * language needs an installed voice of its own.
   */
  function hasVoiceFor(lang: string = currentLang()): boolean {
    if (speech === null) return false
    if (primaryOf(lang) === 'en') return true

    return pickVoice(voices.value.length > 0 ? voices.value : speech.getVoices(), lang) !== null
  }

  let recognition: SpeechRecognitionLike | null = null
  let utterance: SpeechSynthesisUtterance | null = null

  function startListening(
    onFinal: (transcript: string) => void,
    lang: string = currentLang(),
  ): void {
    if (Recognition === null || isListening.value) return

    stopSpeaking()
    listenError.value = null
    interim.value = ''

    const instance = new Recognition()
    instance.lang = lang
    instance.interimResults = true
    instance.continuous = false
    instance.maxAlternatives = 1

    let finalText = ''
    let retryWith: string | null = null

    instance.onresult = (event) => {
      let live = ''
      for (let i = event.resultIndex; i < event.results.length; i += 1) {
        const result = event.results[i]
        const text = result?.[0]?.transcript ?? ''
        if (result?.isFinal) finalText += text
        else live += text
      }
      interim.value = (finalText + live).trim()
    }

    instance.onerror = (event) => {
      if (event.error === 'aborted') return

      const fallback = RECOGNITION_FALLBACK[lang.toLowerCase()]
      if (event.error === 'language-not-supported' && fallback !== undefined) {
        // bn-BD is not offered everywhere; bn-IN hears the same language.
        retryWith = fallback
        return
      }

      const key = RECOGNITION_ERRORS[event.error] ?? 'stopped'
      listenError.value = t(`tutor.voice.${key}`)
    }

    instance.onend = () => {
      isListening.value = false
      recognition = null
      const transcript = finalText.trim()
      interim.value = ''
      if (retryWith !== null && transcript === '') {
        startListening(onFinal, retryWith)
        return
      }
      if (transcript !== '') onFinal(transcript)
    }

    recognition = instance
    isListening.value = true

    try {
      instance.start()
    } catch {
      isListening.value = false
      recognition = null
      listenError.value = t('tutor.voice.could_not_start')
    }
  }

  /** Ends listening; a final transcript already heard is still delivered. */
  function stopListening(): void {
    recognition?.stop()
  }

  /** Ends listening and discards whatever was heard. */
  function cancelListening(): void {
    if (recognition === null) return
    const instance = recognition
    instance.onresult = null
    instance.onend = null
    instance.abort()
    recognition = null
    isListening.value = false
    interim.value = ''
  }

  function stopSpeaking(): void {
    if (speech === null) return
    if (utterance !== null || isSpeaking.value) speech.cancel()
    utterance = null
    isSpeaking.value = false
  }

  /**
   * Reads `text` aloud. Returns false, and says nothing, when the device has
   * no voice for a non-English language: Bangla read by an English voice is
   * noise, not help.
   */
  function speak(text: string, lang: string = currentLang()): boolean {
    if (speech === null) return false
    const clean = text.trim()
    if (clean === '') return false

    stopSpeaking()

    const voice = pickVoice(speech.getVoices(), lang)
    if (voice === null && primaryOf(lang) !== 'en') return false

    const next = new SpeechSynthesisUtterance(clean)
    if (voice !== null) {
      next.voice = voice
      next.lang = voice.lang
    } else {
      next.lang = lang
    }
    next.rate = 1
    next.pitch = 1

    const finish = (): void => {
      if (utterance !== next) return
      utterance = null
      isSpeaking.value = false
    }
    next.onend = finish
    next.onerror = finish

    utterance = next
    isSpeaking.value = true
    speech.speak(next)

    return true
  }

  if (getCurrentScope() !== undefined) {
    onScopeDispose(() => {
      cancelListening()
      stopSpeaking()
      voiceEvents?.removeEventListener?.('voiceschanged', refreshVoices)
    })
  }

  return {
    recognitionSupported,
    synthesisSupported,
    isListening: readonly(isListening),
    interim: readonly(interim),
    listenError,
    isSpeaking: readonly(isSpeaking),
    startListening,
    stopListening,
    cancelListening,
    speak,
    stopSpeaking,
    hasVoiceFor,
  }
}

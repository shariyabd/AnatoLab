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

import { computed, getCurrentScope, onScopeDispose, readonly, ref, shallowRef } from 'vue'
import { useTutorI18n } from '@/composables/useTutorI18n'
import { WebSpeechInput, COULD_NOT_START } from '@/voice/WebSpeechInput'
import { WebSpeechOutput } from '@/voice/WebSpeechOutput'
import { pickVoice, primaryOf } from '@/voice/voiceCatalog'
import {
  MAX_RATE,
  MIN_RATE,
  type SpeechInputProvider,
  type SpeechOutputProvider,
  type VoiceGender,
  type VoiceMode,
  type VoiceOption,
} from '@/voice/types'

/*
 * Handover 23: the recogniser and synthesiser moved behind provider
 * interfaces (resources/js/voice/). Everything this module exported before
 * is still exported from here, with the same behaviour.
 */
export type {
  RecognitionErrorLike,
  RecognitionEventLike,
  SpeechRecognitionLike,
} from '@/voice/WebSpeechInput'
export { pickVoice }

/** Recognition error code → catalog key under `tutor.voice`. */
const RECOGNITION_ERRORS: Record<string, string> = {
  'not-allowed': 'not_allowed',
  'service-not-allowed': 'service_not_allowed',
  'audio-capture': 'audio_capture',
  'no-speech': 'no_speech',
  network: 'network',
  'language-not-supported': 'language_not_supported',
  [COULD_NOT_START]: 'could_not_start',
}

export interface VoiceOptions {
  /**
   * BCP 47 tag for recognition and the preferred read-aloud voice, or a
   * getter for one — read at each use, so a locale switch takes effect on
   * the next question without remounting.
   */
  lang?: string | (() => string)
  /** Handover 23: the speech input to use; browser recognition by default. */
  input?: SpeechInputProvider
  /** Handover 23: the speech output to use; browser synthesis by default. */
  output?: SpeechOutputProvider
}

/** Optional hooks for one listening turn (handover 23's conversation loop). */
export interface ListenHooks {
  /** Every interim transcript, as it grows. */
  onInterim?: (text: string) => void
  /** Listening ended; `heard` is false when nothing usable was transcribed. */
  onEnd?: (heard: boolean) => void
  /** Do not stop a reply that is being read aloud (barge-in listening). */
  keepSpeaking?: boolean
}

function clampRate(rate: number): number {
  if (!Number.isFinite(rate)) return 1

  return Math.min(MAX_RATE, Math.max(MIN_RATE, Math.round(rate * 100) / 100))
}

export function useVoice(options: VoiceOptions = {}) {
  const { t } = useTutorI18n()
  const currentLang = (): string =>
    (typeof options.lang === 'function' ? options.lang() : options.lang) ?? 'en-GB'
  const input: SpeechInputProvider = options.input ?? new WebSpeechInput()
  const output: SpeechOutputProvider = options.output ?? new WebSpeechOutput()

  const recognitionSupported = input.supported
  const synthesisSupported = output.supported

  const isListening = ref(false)
  const interim = ref('')
  const listenError = ref<string | null>(null)
  const isSpeaking = ref(false)

  /* Handover 23 additions. */
  const mode = ref<VoiceMode>('toggle')
  const voiceGender = ref<VoiceGender>('any')
  const selectedVoice = shallowRef<VoiceOption | null>(null)
  const rate = ref(1)
  const level = ref(0)

  /* Voice lists load asynchronously in Chrome; keep a reactive copy. */
  const voiceRevision = ref(0)
  const stopVoiceWatch = output.onVoicesChanged?.(() => {
    voiceRevision.value += 1
  })

  /** Every voice for the current language, best first. */
  const availableVoices = computed<VoiceOption[]>(() => {
    void voiceRevision.value

    return output.voices(currentLang())
  })

  /** Voices for the current language, best first; filtered by gender when one is chosen. */
  const voices = computed<VoiceOption[]>(() => {
    const all = availableVoices.value
    if (voiceGender.value === 'any') return all

    return all.filter((voice) => voice.gender === voiceGender.value)
  })

  /**
   * Whether read-aloud can speak `lang` (default: the current language).
   * English always can — the browser's default voice reads it; any other
   * language needs an installed voice of its own.
   */
  function hasVoiceFor(lang: string = currentLang()): boolean {
    void voiceRevision.value
    if (!output.supported) return false
    if (primaryOf(lang) === 'en') return true
    if (output.canSpeak !== undefined) return output.canSpeak(lang)

    return output.voices(lang).length > 0
  }

  /* ---- Listening -------------------------------------------------------- */

  let onFinalHandler: ((transcript: string) => void) | null = null
  let hooks: ListenHooks = {}
  let heardText = ''
  const unsubscribers: Array<() => void> = []

  unsubscribers.push(
    input.on('interim', (text: string) => {
      if (!isListening.value) return
      interim.value = text
      hooks.onInterim?.(text)
    }),
    input.on('final', (text: string) => {
      if (!isListening.value) return
      heardText = text
    }),
    input.on('error', (code: string) => {
      const key = RECOGNITION_ERRORS[code] ?? 'stopped'
      listenError.value = t(`tutor.voice.${key}`)
    }),
    input.on('level', (value: number) => {
      level.value = typeof value === 'number' && Number.isFinite(value) ? value : 0
    }),
    input.on('end', () => {
      if (!isListening.value) return
      isListening.value = false
      interim.value = ''
      level.value = 0
      const transcript = heardText.trim()
      const onFinal = onFinalHandler
      const turnHooks = hooks
      heardText = ''
      onFinalHandler = null
      hooks = {}
      if (transcript !== '') onFinal?.(transcript)
      turnHooks.onEnd?.(transcript !== '')
    }),
  )

  function startListening(
    onFinal: (transcript: string) => void,
    lang: string = currentLang(),
    turnHooks: ListenHooks = {},
  ): void {
    if (!input.supported || isListening.value) return

    if (turnHooks.keepSpeaking !== true) stopSpeaking()
    listenError.value = null
    interim.value = ''
    heardText = ''
    onFinalHandler = onFinal
    hooks = turnHooks
    isListening.value = true

    input.start({ lang, continuous: false })
  }

  /** Ends listening; a final transcript already heard is still delivered. */
  function stopListening(): void {
    input.stop()
  }

  /** Ends listening and discards whatever was heard. */
  function cancelListening(): void {
    input.cancel()
    if (!isListening.value) return
    isListening.value = false
    interim.value = ''
    level.value = 0
    heardText = ''
    onFinalHandler = null
    hooks = {}
  }

  /* ---- Speaking --------------------------------------------------------- */

  let speakToken = 0

  function stopSpeaking(): void {
    if (!output.supported) return
    speakToken += 1
    output.stop()
    isSpeaking.value = false
  }

  /** The voice to read `lang` with: the chosen one, else the best of the gender. */
  function voiceFor(lang: string): VoiceOption | undefined {
    const chosen = selectedVoice.value
    if (chosen !== null && primaryOf(chosen.lang) === primaryOf(lang)) return chosen
    if (voiceGender.value === 'any') return undefined

    return (
      pickVoice(
        output.voices(lang).filter((voice) => voice.gender === voiceGender.value),
        lang,
      ) ?? undefined
    )
  }

  /**
   * Reads `text` aloud and resolves true when it has finished (or was
   * stopped); resolves false at once when it could not start — no voice for a
   * non-English language: Bangla read by an English voice is noise, not help.
   */
  function speakAsync(text: string, lang: string = currentLang()): Promise<boolean> {
    if (!output.supported) return Promise.resolve(false)
    const clean = text.trim()
    if (clean === '') return Promise.resolve(false)

    stopSpeaking()

    if (!hasVoiceFor(lang)) return Promise.resolve(false)

    const token = speakToken
    isSpeaking.value = true
    const finish = (): void => {
      if (token !== speakToken) return
      isSpeaking.value = false
    }

    return output
      .speak(clean, { lang, voice: voiceFor(lang), rate: rate.value, onEnd: finish })
      .then(
        () => {
          finish()
          return true
        },
        () => {
          finish()
          return false
        },
      )
  }

  /**
   * Reads `text` aloud. Returns false, and says nothing, when the device has
   * no voice for a non-English language: Bangla read by an English voice is
   * noise, not help.
   */
  function speak(text: string, lang: string = currentLang()): boolean {
    if (!output.supported || text.trim() === '') return false
    if (!hasVoiceFor(lang)) {
      stopSpeaking()
      return false
    }
    void speakAsync(text, lang)

    return true
  }

  /* ---- Preferences (handover 23) ---------------------------------------- */

  function setMode(next: VoiceMode): void {
    if (next !== mode.value && isListening.value) cancelListening()
    mode.value = next
  }

  /** Choose a voice by id (null: let the language decide). Unknown ids clear it. */
  function setVoice(id: string | null): void {
    if (id === null) {
      selectedVoice.value = null
      return
    }
    selectedVoice.value = output.voices().find((voice) => voice.id === id) ?? null
  }

  function setGender(next: VoiceGender): void {
    voiceGender.value = next
    const chosen = selectedVoice.value
    if (chosen !== null && next !== 'any' && chosen.gender !== next) selectedVoice.value = null
  }

  function setRate(next: number): void {
    rate.value = clampRate(next)
  }

  if (getCurrentScope() !== undefined) {
    onScopeDispose(() => {
      cancelListening()
      stopSpeaking()
      stopVoiceWatch?.()
      unsubscribers.forEach((unsubscribe) => unsubscribe())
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
    // Handover 23.
    mode: readonly(mode),
    voices,
    availableVoices,
    selectedVoice: readonly(selectedVoice),
    voiceGender: readonly(voiceGender),
    rate: readonly(rate),
    level: readonly(level),
    setVoice,
    setMode,
    setGender,
    setRate,
    speakAsync,
  }
}

export type VoiceApi = ReturnType<typeof useVoice>

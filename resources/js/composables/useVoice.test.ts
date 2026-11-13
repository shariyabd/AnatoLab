import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import {
  pickVoice,
  useVoice,
  type RecognitionEventLike,
  type SpeechRecognitionLike,
} from './useVoice'

class FakeRecognition implements SpeechRecognitionLike {
  static instances: FakeRecognition[] = []
  lang = ''
  interimResults = false
  continuous = true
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
}

class FakeUtterance {
  voice: SpeechSynthesisVoice | null = null
  lang = ''
  rate = 1
  pitch = 1
  onend: (() => void) | null = null
  onerror: (() => void) | null = null
  constructor(public text: string) {}
}

function voice(name: string, lang: string, extra: Partial<SpeechSynthesisVoice> = {}) {
  return {
    name,
    lang,
    localService: false,
    default: false,
    voiceURI: name,
    ...extra,
  } as SpeechSynthesisVoice
}

const synth = {
  speak: vi.fn(),
  cancel: vi.fn(),
  getVoices: vi.fn(() => [
    voice('eSpeak English', 'en-GB'),
    voice('Google UK English Female', 'en-GB'),
  ]),
}

function install(): void {
  FakeRecognition.instances = []
  vi.stubGlobal('webkitSpeechRecognition', FakeRecognition)
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)
  vi.stubGlobal('speechSynthesis', synth)
}

beforeEach(() => {
  synth.speak.mockClear()
  synth.cancel.mockClear()
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('useVoice feature detection', () => {
  it('reports no support where the browser has no Web Speech API', () => {
    const voiceApi = useVoice()

    expect(voiceApi.recognitionSupported).toBe(false)
    expect(voiceApi.synthesisSupported).toBe(false)
    // Calls are harmless no-ops.
    voiceApi.speak('hello')
    voiceApi.startListening(() => undefined)
    expect(voiceApi.isListening.value).toBe(false)
  })

  it('detects the prefixed recognition constructor and speech synthesis', () => {
    install()
    const voiceApi = useVoice()

    expect(voiceApi.recognitionSupported).toBe(true)
    expect(voiceApi.synthesisSupported).toBe(true)
  })
})

describe('useVoice recognition', () => {
  it('shows the interim transcript live and sends the final one when it ends', () => {
    install()
    const onFinal = vi.fn()
    const voiceApi = useVoice()

    voiceApi.startListening(onFinal)
    const recognition = FakeRecognition.instances[0] as FakeRecognition

    expect(recognition.start).toHaveBeenCalled()
    expect(recognition.interimResults).toBe(true)
    expect(voiceApi.isListening.value).toBe(true)

    recognition.emit([{ text: 'what does the', final: false }])
    expect(voiceApi.interim.value).toBe('what does the')

    recognition.emit([{ text: 'what does the aorta do', final: true }])
    recognition.onend?.()

    expect(onFinal).toHaveBeenCalledWith('what does the aorta do')
    expect(voiceApi.isListening.value).toBe(false)
    expect(voiceApi.interim.value).toBe('')
  })

  it('turns a blocked microphone into a readable message and sends nothing', () => {
    install()
    const onFinal = vi.fn()
    const voiceApi = useVoice()

    voiceApi.startListening(onFinal)
    const recognition = FakeRecognition.instances[0] as FakeRecognition
    recognition.onerror?.({ error: 'not-allowed' })
    recognition.onend?.()

    expect(voiceApi.listenError.value).toContain('Microphone access is blocked')
    expect(onFinal).not.toHaveBeenCalled()
  })

  it('aborts listening when its scope is disposed', () => {
    install()
    const scope = effectScope()
    const voiceApi = scope.run(() => useVoice())!

    voiceApi.startListening(() => undefined)
    scope.stop()

    expect(FakeRecognition.instances[0]?.abort).toHaveBeenCalled()
    expect(voiceApi.isListening.value).toBe(false)
  })
})

describe('useVoice read-aloud', () => {
  it('speaks with the most natural English voice and stops on request', () => {
    install()
    const voiceApi = useVoice()

    voiceApi.speak('The heart has four chambers.')

    const utterance = synth.speak.mock.calls[0]?.[0] as FakeUtterance
    expect(utterance.text).toBe('The heart has four chambers.')
    expect(utterance.voice?.name).toBe('Google UK English Female')
    expect(voiceApi.isSpeaking.value).toBe(true)

    voiceApi.stopSpeaking()
    expect(synth.cancel).toHaveBeenCalled()
    expect(voiceApi.isSpeaking.value).toBe(false)
  })

  it('cancels the previous reply before speaking a new one', () => {
    install()
    const voiceApi = useVoice()

    voiceApi.speak('first')
    synth.cancel.mockClear()
    voiceApi.speak('second')

    expect(synth.cancel).toHaveBeenCalledTimes(1)
    expect(synth.speak).toHaveBeenCalledTimes(2)
  })

  it('stops speaking when its scope is disposed (unmount)', () => {
    install()
    const scope = effectScope()
    const voiceApi = scope.run(() => useVoice())!

    voiceApi.speak('long answer')
    scope.stop()

    expect(synth.cancel).toHaveBeenCalled()
  })

  it('clears the speaking flag when the utterance ends', () => {
    install()
    const voiceApi = useVoice()
    voiceApi.speak('short')

    ;(synth.speak.mock.calls[0]?.[0] as FakeUtterance).onend?.()

    expect(voiceApi.isSpeaking.value).toBe(false)
  })
})

describe('pickVoice', () => {
  it('prefers natural or neural English voices and skips other languages', () => {
    const chosen = pickVoice([
      voice('Thomas', 'fr-FR', { default: true }),
      voice('Fred', 'en-US'),
      voice('Microsoft Aria Online (Natural)', 'en-US'),
      voice('Daniel', 'en-GB', { localService: true }),
    ])

    expect(chosen?.name).toBe('Microsoft Aria Online (Natural)')
  })

  it('returns null when there is no English voice', () => {
    expect(pickVoice([voice('Thomas', 'fr-FR')])).toBeNull()
  })
})

describe('Bangla voice (handover 19)', () => {
  it('prefers a bn-BD voice, then bn-IN, and never an English one', () => {
    expect(
      pickVoice(
        [
          voice('Google UK English Female', 'en-GB'),
          voice('Lekha', 'bn-IN'),
          voice('Nabanita', 'bn-BD'),
        ],
        'bn-BD',
      )?.name,
    ).toBe('Nabanita')
    expect(pickVoice([voice('Samantha', 'en-US'), voice('Lekha', 'bn_IN')], 'bn-BD')?.name).toBe(
      'Lekha',
    )
    expect(pickVoice([voice('Google UK English Female', 'en-GB')], 'bn-BD')).toBeNull()
  })

  it('does not read Bangla with an English voice, and reports it', () => {
    install()
    const voiceApi = useVoice({ lang: 'bn-BD' })

    expect(voiceApi.hasVoiceFor()).toBe(false)
    expect(voiceApi.speak('আমি আপনার পাকস্থলী।')).toBe(false)
    expect(synth.speak).not.toHaveBeenCalled()
    // English is always readable: the browser's default voice reads it.
    expect(voiceApi.hasVoiceFor('en-GB')).toBe(true)
  })

  it('reads the language the getter returns at the moment it speaks', () => {
    install()
    let lang = 'en-GB'
    const voiceApi = useVoice({ lang: () => lang })

    voiceApi.startListening(vi.fn())
    expect((FakeRecognition.instances[0] as FakeRecognition).lang).toBe('en-GB')
    voiceApi.cancelListening()

    lang = 'bn-BD'
    voiceApi.startListening(vi.fn())
    expect((FakeRecognition.instances[1] as FakeRecognition).lang).toBe('bn-BD')
  })

  it('retries recognition in bn-IN once when bn-BD is not supported', () => {
    install()
    const onFinal = vi.fn()
    const voiceApi = useVoice({ lang: 'bn-BD' })

    voiceApi.startListening(onFinal)
    const first = FakeRecognition.instances[0] as FakeRecognition
    first.onerror?.({ error: 'language-not-supported' })
    first.onend?.()

    const second = FakeRecognition.instances[1] as FakeRecognition
    expect(second.lang).toBe('bn-IN')
    expect(voiceApi.isListening.value).toBe(true)

    second.emit([{ text: 'পাকস্থলী কোথায় থাকে', final: true }])
    second.onend?.()
    expect(onFinal).toHaveBeenCalledWith('পাকস্থলী কোথায় থাকে')
  })

  it('reports bn-IN refusing as an error instead of retrying again', () => {
    install()
    const voiceApi = useVoice({ lang: 'bn-IN' })

    voiceApi.startListening(vi.fn())
    const only = FakeRecognition.instances[0] as FakeRecognition
    only.onerror?.({ error: 'language-not-supported' })
    only.onend?.()

    expect(FakeRecognition.instances).toHaveLength(1)
    expect(voiceApi.listenError.value).toContain('cannot listen in this language')
  })
})

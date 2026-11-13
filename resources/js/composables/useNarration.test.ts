import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import { captionDuration, pickNarrationVoice, splitSentences, useNarration } from './useNarration'

/**
 * A scripted `speechSynthesis`: records what was spoken and lets the test end
 * each utterance, the way a real engine would after reading it.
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

function voice(lang: string, name = `Voice ${lang}`): SpeechSynthesisVoice {
  return { lang, name, default: false, localService: true, voiceURI: name } as SpeechSynthesisVoice
}

function installSpeech(voices: SpeechSynthesisVoice[]) {
  const listeners = new Set<() => void>()
  const spoken: FakeUtterance[] = []
  const speech = {
    speaking: false,
    pending: false,
    getVoices: vi.fn(() => voices),
    speak: vi.fn((utterance: FakeUtterance) => {
      spoken.push(utterance)
      speech.speaking = true
    }),
    cancel: vi.fn(() => {
      speech.speaking = false
    }),
    pause: vi.fn(),
    resume: vi.fn(),
    addEventListener: vi.fn((_: string, handler: () => void) => listeners.add(handler)),
    removeEventListener: vi.fn((_: string, handler: () => void) => listeners.delete(handler)),
  }

  vi.stubGlobal('speechSynthesis', speech)
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)

  return {
    speech,
    spoken,
    /** Ends the most recent utterance, as the engine does when it finishes reading. */
    finishCurrent(): void {
      spoken.at(-1)?.onend?.()
    },
    announceVoices(next: SpeechSynthesisVoice[]): void {
      voices.splice(0, voices.length, ...next)
      for (const handler of listeners) handler()
    },
  }
}

function withNarration() {
  const scope = effectScope()
  const narration = scope.run(() => useNarration())
  if (narration === undefined) throw new Error('no narration')
  return { narration, scope }
}

const STORY = 'I am your stomach. I hold about 1.5 litres! Do you feel me churn?'
const BANGLA = 'আমি আপনার পাকস্থলী। আমি প্রায় ১.৫ লিটার খাবার ধরে রাখতে পারি। আমাকে যত্নে রাখুন।'

afterEach(() => {
  vi.unstubAllGlobals()
  vi.useRealTimers()
})

describe('splitSentences', () => {
  it('splits on full stops, exclamations and questions, keeping decimals whole', () => {
    expect(splitSentences(STORY)).toEqual([
      'I am your stomach.',
      'I hold about 1.5 litres!',
      'Do you feel me churn?',
    ])
  })

  it('splits Bangla on the দাঁড়ি and keeps Bangla decimals whole', () => {
    expect(splitSentences(BANGLA)).toEqual([
      'আমি আপনার পাকস্থলী।',
      'আমি প্রায় ১.৫ লিটার খাবার ধরে রাখতে পারি।',
      'আমাকে যত্নে রাখুন।',
    ])
  })

  it('returns nothing for blank text', () => {
    expect(splitSentences('   ')).toEqual([])
  })
})

describe('pickNarrationVoice', () => {
  it('prefers bn-BD, then bn-IN, for Bangla', () => {
    const india = voice('bn-IN')
    const bangladesh = voice('bn-BD')

    expect(pickNarrationVoice([voice('en-GB'), india, bangladesh], 'bn')).toBe(bangladesh)
    expect(pickNarrationVoice([voice('en-GB'), india], 'bn')).toBe(india)
    expect(pickNarrationVoice([voice('en-GB'), voice('hi-IN')], 'bn')).toBeNull()
  })

  it('picks an English voice for English', () => {
    const british = voice('en_GB')
    expect(pickNarrationVoice([voice('bn-BD'), british], 'en')).toBe(british)
  })
})

describe('useNarration with a voice', () => {
  beforeEach(() => {
    vi.useFakeTimers()
  })

  it('speaks sentence by sentence and highlights the current one', () => {
    const fake = installSpeech([voice('en-GB')])
    const { narration } = withNarration()

    expect(narration.speak(STORY, 'en')).toBe('voice')
    expect(narration.speaking.value).toBe(true)
    expect(narration.current.value).toBe(0)
    expect(fake.spoken[0]?.text).toBe('I am your stomach.')
    expect(fake.spoken[0]?.lang).toBe('en-GB')

    fake.finishCurrent()
    expect(narration.current.value).toBe(1)
    expect(fake.spoken[1]?.text).toBe('I hold about 1.5 litres!')

    fake.finishCurrent()
    fake.finishCurrent()
    expect(narration.speaking.value).toBe(false)
    expect(narration.current.value).toBe(-1)
  })

  it('uses a Bangladeshi voice for Bangla when the device has one', () => {
    const fake = installSpeech([voice('en-US'), voice('bn-BD', 'Bangla')])
    const { narration } = withNarration()

    expect(narration.hasVoiceFor('bn')).toBe(true)
    expect(narration.speak(BANGLA, 'bn')).toBe('voice')
    expect(fake.spoken[0]?.voice?.lang).toBe('bn-BD')
  })

  it('pauses, resumes and stops the engine', () => {
    const fake = installSpeech([voice('en-GB')])
    const { narration } = withNarration()

    narration.speak(STORY, 'en')
    narration.pause()
    expect(narration.paused.value).toBe(true)
    expect(fake.speech.pause).toHaveBeenCalled()

    narration.resume()
    expect(narration.status.value).toBe('speaking')
    expect(fake.speech.resume).toHaveBeenCalled()

    narration.stop()
    expect(fake.speech.cancel).toHaveBeenCalled()
    expect(narration.speaking.value).toBe(false)

    // A late `end` from the cancelled utterance changes nothing.
    fake.finishCurrent()
    expect(narration.current.value).toBe(-1)
  })

  it('notices voices that load after mount', () => {
    const fake = installSpeech([])
    const { narration } = withNarration()

    expect(narration.hasVoiceFor('bn')).toBe(false)
    fake.announceVoices([voice('bn-IN')])
    expect(narration.hasVoiceFor('bn')).toBe(true)
  })

  it('stops talking when its scope is disposed', () => {
    const fake = installSpeech([voice('en-GB')])
    const { narration, scope } = withNarration()

    narration.speak(STORY, 'en')
    scope.stop()

    expect(fake.speech.cancel).toHaveBeenCalled()
    expect(fake.speech.removeEventListener).toHaveBeenCalled()
  })
})

describe('useNarration without a Bangla voice', () => {
  beforeEach(() => {
    vi.useFakeTimers()
  })

  it('plays the caption on a timer and says it is captions only', () => {
    const fake = installSpeech([voice('en-GB')])
    const { narration } = withNarration()

    expect(narration.hasVoiceFor('bn')).toBe(false)
    expect(narration.speak(BANGLA, 'bn')).toBe('captions')
    expect(narration.mode.value).toBe('captions')
    expect(fake.speech.speak).not.toHaveBeenCalled()
    expect(narration.current.value).toBe(0)

    const first = splitSentences(BANGLA)[0] as string
    vi.advanceTimersByTime(captionDuration(first, 'bn'))
    expect(narration.current.value).toBe(1)
  })

  it('pauses the caption timer and picks up where it stopped', () => {
    installSpeech([])
    const { narration } = withNarration()
    const first = splitSentences(BANGLA)[0] as string
    const hold = captionDuration(first, 'bn')

    narration.speak(BANGLA, 'bn')
    vi.advanceTimersByTime(hold - 500)
    narration.pause()
    vi.advanceTimersByTime(hold * 4)
    expect(narration.current.value).toBe(0)

    narration.resume()
    vi.advanceTimersByTime(500)
    expect(narration.current.value).toBe(1)
  })

  it('still captions where the browser has no speech synthesis at all', () => {
    const { narration } = withNarration()

    expect(narration.supported).toBe(false)
    expect(narration.speak(STORY, 'en')).toBe('captions')

    for (const sentence of splitSentences(STORY)) {
      vi.advanceTimersByTime(captionDuration(sentence, 'en'))
    }
    expect(narration.speaking.value).toBe(false)
  })
})

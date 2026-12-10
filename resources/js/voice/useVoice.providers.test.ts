import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import { useVoice } from '@/composables/useVoice'
import { InputEmitter } from './emitter'
import { WebSpeechOutput } from './WebSpeechOutput'
import { FakeRecognition, FakeUtterance, fakeSynth, fakeVoice } from './testing'
import type { SpeechInputProvider } from './types'

/** A scripted input provider: the test drives its events. */
class ScriptedInput implements SpeechInputProvider {
  readonly supported = true
  readonly events = new InputEmitter()
  start = vi.fn()
  stop = vi.fn(() => this.events.emit('end'))
  cancel = vi.fn()
  on(event: Parameters<SpeechInputProvider['on']>[0], fn: (p: never) => void): () => void {
    return this.events.on(event, fn as (p: unknown) => void)
  }
}

const VOICES = [
  fakeVoice('Google UK English Female', 'en-GB'),
  fakeVoice('Google UK English Male', 'en-GB'),
  fakeVoice('Daniel', 'en-GB'),
  fakeVoice('Microsoft Nabanita Online (Natural) - Bangla (Bangladesh)', 'bn-BD'),
]

beforeEach(() => {
  FakeRecognition.instances = []
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('useVoice providers (handover 23)', () => {
  it('reports every flag false, and throws nothing, in a browser with no speech', () => {
    vi.unstubAllGlobals()
    const voice = useVoice()

    expect(voice.recognitionSupported).toBe(false)
    expect(voice.synthesisSupported).toBe(false)
    expect(voice.voices.value).toEqual([])
    expect(voice.level.value).toBe(0)
    expect(voice.mode.value).toBe('toggle')
    expect(() => {
      voice.setMode('hold')
      voice.setVoice('nope')
      voice.setRate(3)
      voice.startListening(vi.fn())
      voice.stopListening()
      voice.cancelListening()
    }).not.toThrow()
    expect(voice.speak('hello')).toBe(false)
    expect(voice.hasVoiceFor('en-GB')).toBe(false)
  })

  it('lists voices for the language and filters them by gender', () => {
    const voice = useVoice({ lang: 'en-GB', output: new WebSpeechOutput(fakeSynth(VOICES)) })

    expect(voice.voices.value.map((option) => option.name)).toEqual([
      'Google UK English Female',
      'Google UK English Male',
      'Daniel',
    ])

    voice.setGender('male')
    expect(voice.voices.value.map((option) => option.name)).toEqual([
      'Google UK English Male',
      'Daniel',
    ])
  })

  it('speaks with the selected voice and rate, or the best voice of the chosen gender', () => {
    const synth = fakeSynth(VOICES)
    const voice = useVoice({ lang: 'en-GB', output: new WebSpeechOutput(synth) })

    voice.setVoice('Daniel')
    voice.setRate(1.2)
    voice.speak('one')
    let utterance = synth.speak.mock.calls[0]?.[0] as FakeUtterance
    expect(utterance.voice?.name).toBe('Daniel')
    expect(utterance.rate).toBe(1.2)

    voice.setVoice(null)
    voice.setGender('male')
    voice.speak('two')
    utterance = synth.speak.mock.calls[1]?.[0] as FakeUtterance
    expect(utterance.voice?.name).toBe('Google UK English Male')
  })

  it('ignores a selected voice of another language', () => {
    const synth = fakeSynth(VOICES)
    let lang = 'en-GB'
    const voice = useVoice({ lang: () => lang, output: new WebSpeechOutput(synth) })

    voice.setVoice('Daniel')
    lang = 'bn-BD'
    voice.speak('হৃৎপিণ্ড')

    expect((synth.speak.mock.calls[0]?.[0] as FakeUtterance).voice?.lang).toBe('bn-BD')
  })

  it('clamps the rate to 0.75–1.25', () => {
    const voice = useVoice({ output: new WebSpeechOutput(fakeSynth(VOICES)) })

    voice.setRate(2)
    expect(voice.rate.value).toBe(1.25)
    voice.setRate(0.1)
    expect(voice.rate.value).toBe(0.75)
  })

  it('speakAsync resolves true when the reply finishes and false without a voice', async () => {
    const synth = fakeSynth([fakeVoice('Google UK English Female', 'en-GB')])
    const voice = useVoice({ output: new WebSpeechOutput(synth) })

    const done = voice.speakAsync('Hello')
    expect(voice.isSpeaking.value).toBe(true)
    ;(synth.speak.mock.calls[0]?.[0] as FakeUtterance).onend?.()
    await expect(done).resolves.toBe(true)
    expect(voice.isSpeaking.value).toBe(false)

    await expect(voice.speakAsync('হৃৎপিণ্ড', 'bn-BD')).resolves.toBe(false)
  })

  it('forwards the level and turn hooks from any input provider', () => {
    const input = new ScriptedInput()
    const voice = useVoice({ input, output: new WebSpeechOutput(null) })
    const onFinal = vi.fn()
    const onInterim = vi.fn()
    const onEnd = vi.fn()

    voice.startListening(onFinal, 'en-GB', { onInterim, onEnd })
    expect(input.start).toHaveBeenCalledWith({ lang: 'en-GB', continuous: false })

    input.events.emit('level', 0.3)
    expect(voice.level.value).toBe(0.3)
    input.events.emit('interim', 'what is')
    expect(onInterim).toHaveBeenCalledWith('what is')
    input.events.emit('final', 'what is this')
    input.events.emit('end')

    expect(onFinal).toHaveBeenCalledWith('what is this')
    expect(onEnd).toHaveBeenCalledWith(true)
    expect(voice.level.value).toBe(0)
  })

  it('reports a silent turn to onEnd', () => {
    const input = new ScriptedInput()
    const voice = useVoice({ input, output: new WebSpeechOutput(null) })
    const onEnd = vi.fn()

    voice.startListening(vi.fn(), undefined, { onEnd })
    input.events.emit('end')

    expect(onEnd).toHaveBeenCalledWith(false)
  })

  it('keeps a reply playing when asked to (barge-in listening)', () => {
    const synth = fakeSynth([fakeVoice('Google UK English Female', 'en-GB')])
    const input = new ScriptedInput()
    const voice = useVoice({ input, output: new WebSpeechOutput(synth) })

    voice.speak('A long reply')
    voice.startListening(vi.fn(), undefined, { keepSpeaking: true })
    expect(synth.cancel).not.toHaveBeenCalled()
    expect(voice.isSpeaking.value).toBe(true)
  })

  it('unsubscribes from a shared provider when its scope ends', () => {
    const input = new ScriptedInput()
    const scope = effectScope()
    const voice = scope.run(() => useVoice({ input, output: new WebSpeechOutput(null) }))!
    scope.stop()

    input.events.emit('level', 0.9)
    expect(voice.level.value).toBe(0)
  })
})

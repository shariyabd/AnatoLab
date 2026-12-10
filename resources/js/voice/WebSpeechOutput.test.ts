import { afterEach, describe, expect, it, vi } from 'vitest'
import { WebSpeechOutput } from './WebSpeechOutput'
import { FakeUtterance, fakeSynth, fakeVoice } from './testing'

afterEach(() => {
  vi.unstubAllGlobals()
})

function output(voices: SpeechSynthesisVoice[]) {
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)
  const synth = fakeSynth(voices)

  return { synth, provider: new WebSpeechOutput(synth) }
}

describe('WebSpeechOutput', () => {
  it('is unsupported without speech synthesis, and speaking resolves quietly', async () => {
    const provider = new WebSpeechOutput(null)

    expect(provider.supported).toBe(false)
    expect(provider.voices()).toEqual([])
    await expect(provider.speak('hello', { lang: 'en-GB' })).resolves.toBeUndefined()
  })

  it('lists voices of a language, best first, with curated genders', () => {
    const { provider } = output([
      fakeVoice('Thomas', 'fr-FR'),
      fakeVoice('Google UK English Male', 'en-GB'),
      fakeVoice('Microsoft Aria Online (Natural)', 'en-US'),
      fakeVoice('Mystery', 'en-GB'),
    ])

    const voices = provider.voices('en-GB')

    expect(voices.map((voice) => voice.name)).toEqual([
      'Microsoft Aria Online (Natural)',
      'Google UK English Male',
      'Mystery',
    ])
    expect(voices.map((voice) => voice.gender)).toEqual(['female', 'male', 'unknown'])
  })

  it('speaks with the chosen voice and rate, resolving when it ends', async () => {
    const { synth, provider } = output([
      fakeVoice('Google UK English Female', 'en-GB'),
      fakeVoice('Daniel', 'en-GB'),
    ])
    const onEnd = vi.fn()
    const daniel = provider.voices('en-GB').find((voice) => voice.name === 'Daniel')

    const done = provider.speak('Hello', { lang: 'en-GB', voice: daniel, rate: 1.2, onEnd })
    const utterance = synth.speak.mock.calls[0]?.[0] as FakeUtterance
    expect(utterance.voice?.name).toBe('Daniel')
    expect(utterance.rate).toBe(1.2)
    expect(provider.speaking).toBe(true)

    utterance.onend?.()
    expect(onEnd).toHaveBeenCalledTimes(1)
    await expect(done).resolves.toBeUndefined()
    expect(provider.speaking).toBe(false)
  })

  it('refuses Bangla without a Bangla voice, and says it cannot', async () => {
    const { synth, provider } = output([fakeVoice('Google UK English Female', 'en-GB')])

    expect(provider.canSpeak('bn-BD')).toBe(false)
    expect(provider.canSpeak('en-GB')).toBe(true)
    await expect(provider.speak('হৃৎপিণ্ড', { lang: 'bn-BD' })).rejects.toThrow('no-voice')
    expect(synth.speak).not.toHaveBeenCalled()
  })

  it('stop cancels the current utterance and settles it', async () => {
    const { synth, provider } = output([fakeVoice('Google UK English Female', 'en-GB')])

    const done = provider.speak('long answer', { lang: 'en-GB' })
    provider.stop()

    expect(synth.cancel).toHaveBeenCalledTimes(1)
    await expect(done).resolves.toBeUndefined()
    provider.stop()
    expect(synth.cancel).toHaveBeenCalledTimes(1)
  })

  it('forwards voiceschanged', () => {
    const { synth, provider } = output([])
    const listener = vi.fn()

    const off = provider.onVoicesChanged(listener)
    synth.fireVoicesChanged()
    off()
    synth.fireVoicesChanged()

    expect(listener).toHaveBeenCalledTimes(1)
  })
})

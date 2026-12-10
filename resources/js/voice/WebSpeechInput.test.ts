import { beforeEach, describe, expect, it, vi } from 'vitest'
import { WebSpeechInput, COULD_NOT_START } from './WebSpeechInput'
import { FakeRecognition, fakeAudioContext, fakeStream } from './testing'

function input(extra: Partial<ConstructorParameters<typeof WebSpeechInput>[0]> = {}) {
  return new WebSpeechInput({ Recognition: FakeRecognition, meter: false, ...extra })
}

function record(provider: WebSpeechInput) {
  const seen: Array<[string, unknown]> = []
  for (const event of ['interim', 'final', 'error', 'end', 'level'] as const) {
    provider.on(event, (payload: unknown) => seen.push([event, payload]))
  }

  return seen
}

beforeEach(() => {
  FakeRecognition.instances = []
})

describe('WebSpeechInput', () => {
  it('is unsupported, and start is a no-op, without a recogniser', () => {
    const provider = new WebSpeechInput({ Recognition: null })

    expect(provider.supported).toBe(false)
    expect(() => provider.start({ lang: 'en-GB', continuous: false })).not.toThrow()
    expect(() => provider.stop()).not.toThrow()
    expect(() => provider.cancel()).not.toThrow()
  })

  it('emits interim text, then one final transcript and end', () => {
    const provider = input()
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: false })
    const recognition = FakeRecognition.latest()
    expect(recognition.continuous).toBe(false)
    expect(recognition.interimResults).toBe(true)

    recognition.emit([{ text: 'what is', final: false }])
    recognition.emit([{ text: 'what is this', final: true }])
    recognition.onend?.()

    expect(seen).toEqual([
      ['interim', 'what is'],
      ['interim', 'what is this'],
      ['final', 'what is this'],
      ['end', undefined],
    ])
  })

  it('emits each finished phrase in continuous mode', () => {
    const provider = input()
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: true })
    const recognition = FakeRecognition.latest()
    expect(recognition.continuous).toBe(true)

    recognition.emit([{ text: 'first phrase', final: true }])
    recognition.emit([{ text: 'second phrase', final: true }])

    expect(seen.filter(([event]) => event === 'final')).toEqual([
      ['final', 'first phrase'],
      ['final', 'second phrase'],
    ])
  })

  it('retries once in bn-IN when bn-BD is refused, without an error', () => {
    const provider = input()
    const seen = record(provider)

    provider.start({ lang: 'bn-BD', continuous: false })
    const first = FakeRecognition.latest()
    first.onerror?.({ error: 'language-not-supported' })
    first.onend?.()

    const second = FakeRecognition.latest()
    expect(second).not.toBe(first)
    expect(second.lang).toBe('bn-IN')
    expect(seen).toEqual([])

    second.emit([{ text: 'হৃৎপিণ্ড', final: true }])
    second.onend?.()
    expect(seen).toContainEqual(['final', 'হৃৎপিণ্ড'])
  })

  it('reports errors by code and ignores aborts', () => {
    const provider = input()
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: false })
    const recognition = FakeRecognition.latest()
    recognition.onerror?.({ error: 'aborted' })
    recognition.onerror?.({ error: 'not-allowed' })
    recognition.onend?.()

    expect(seen).toEqual([
      ['error', 'not-allowed'],
      ['end', undefined],
    ])
  })

  it('reports a recogniser that will not start', () => {
    class Broken extends FakeRecognition {
      override start = vi.fn(() => {
        throw new Error('busy')
      })
    }
    const provider = input({ Recognition: Broken })
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: false })

    expect(seen).toEqual([
      ['error', COULD_NOT_START],
      ['end', undefined],
    ])
  })

  it('cancel aborts and discards what was heard', () => {
    const provider = input()
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: false })
    const recognition = FakeRecognition.latest()
    recognition.emit([{ text: 'half a', final: true }])
    provider.cancel()

    expect(recognition.abort).toHaveBeenCalled()
    expect(seen.some(([event]) => event === 'final')).toBe(false)
  })

  it('meters the microphone while listening and releases it at the end', async () => {
    const { track, stream } = fakeStream()
    const { Ctx } = fakeAudioContext(0.25)
    const provider = input({
      meter: true,
      meterEnv: {
        mediaDevices: { getUserMedia: vi.fn(async () => stream) },
        AudioContext: Ctx,
        requestFrame: () => 1,
        cancelFrame: () => undefined,
      },
    })
    const seen = record(provider)

    provider.start({ lang: 'en-GB', continuous: false })
    await Promise.resolve()
    await Promise.resolve()
    expect(seen).toContainEqual(['level', 0.25])

    FakeRecognition.latest().onend?.()
    await Promise.resolve()
    await Promise.resolve()

    expect(track.stop).toHaveBeenCalled()
    expect(seen[seen.length - 1]).toEqual(['level', 0])
  })
})

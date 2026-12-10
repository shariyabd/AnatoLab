import { afterEach, describe, expect, it, vi } from 'vitest'
import { ServerSpeechInput, TRANSCRIBE_ENDPOINT, USE_BROWSER } from './ServerSpeechInput'
import { ServerSpeechOutput, SPEAK_ENDPOINT, type AudioLike } from './ServerSpeechOutput'
import { speechProvidersFor, usesServerSpeech } from './index'
import { WebSpeechInput } from './WebSpeechInput'
import { WebSpeechOutput } from './WebSpeechOutput'
import { fakeStream } from './testing'
import type { SpeechOutputProvider } from './types'

function json(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

class FakeRecorder {
  static instances: FakeRecorder[] = []
  static isTypeSupported = (type: string) => type === 'audio/webm'
  state = 'inactive'
  ondataavailable: ((event: { data: Blob }) => void) | null = null
  onstop: (() => void) | null = null
  constructor(
    public stream: MediaStream,
    public options?: { mimeType?: string },
  ) {
    FakeRecorder.instances.push(this)
  }
  start = vi.fn(() => {
    this.state = 'recording'
  })
  stop = vi.fn(() => {
    this.state = 'inactive'
    this.ondataavailable?.({ data: new Blob(['opus-bytes'], { type: 'audio/webm' }) })
    this.onstop?.()
  })
}

async function settle(): Promise<void> {
  for (let i = 0; i < 10; i += 1) await Promise.resolve()
  await new Promise((resolve) => setTimeout(resolve, 0))
}

function serverInput(fetchImpl: typeof fetch) {
  FakeRecorder.instances = []
  const { track, stream } = fakeStream()
  const getUserMedia = vi.fn(async () => stream)
  const input = new ServerSpeechInput({
    fetch: fetchImpl,
    mediaDevices: { getUserMedia },
    MediaRecorder: FakeRecorder as never,
    meterEnv: { AudioContext: undefined },
    now: () => 0,
  })
  const seen: Array<[string, unknown]> = []
  for (const event of ['interim', 'final', 'error', 'end'] as const) {
    input.on(event, (payload: unknown) => seen.push([event, payload]))
  }

  return { input, seen, track, getUserMedia }
}

afterEach(() => {
  vi.useRealTimers()
})

describe('ServerSpeechInput', () => {
  it('is unsupported without MediaRecorder or a microphone', () => {
    expect(
      new ServerSpeechInput({ MediaRecorder: undefined, mediaDevices: undefined }).supported,
    ).toBe(false)
  })

  it('records a clip, uploads it with the locale, and emits the transcript', async () => {
    const fetchImpl = vi.fn(async () =>
      json(200, { data: { text: 'what is this', confidence: 0.9, source: 'server' } }),
    )
    const { input, seen, track } = serverInput(fetchImpl as unknown as typeof fetch)

    input.start({ lang: 'bn-BD', continuous: false })
    await settle()
    expect(FakeRecorder.instances[0]?.options).toEqual({ mimeType: 'audio/webm' })

    input.stop()
    await settle()

    expect(track.stop).toHaveBeenCalled()
    const [url, init] = fetchImpl.mock.calls[0] as unknown as [string, RequestInit]
    expect(url).toBe(TRANSCRIBE_ENDPOINT)
    const body = init.body as FormData
    expect(body.get('locale')).toBe('bn')
    expect(body.get('audio')).toBeInstanceOf(Blob)
    expect(seen).toEqual([
      ['final', 'what is this'],
      ['end', undefined],
    ])
  })

  it('reports a 409 as use-browser', async () => {
    const fetchImpl = vi.fn(async () => json(409, { data: { useBrowser: true } }))
    const { input, seen } = serverInput(fetchImpl as unknown as typeof fetch)

    input.start({ lang: 'en-GB', continuous: false })
    await settle()
    input.stop()
    await settle()

    expect(seen).toEqual([
      ['error', USE_BROWSER],
      ['end', undefined],
    ])
  })

  it('cancel releases the microphone and uploads nothing', async () => {
    const fetchImpl = vi.fn()
    const { input, seen, track } = serverInput(fetchImpl as unknown as typeof fetch)

    input.start({ lang: 'en-GB', continuous: false })
    await settle()
    input.cancel()
    await settle()

    expect(track.stop).toHaveBeenCalled()
    expect(fetchImpl).not.toHaveBeenCalled()
    expect(seen).toEqual([])
  })

  it('reports a refused microphone', async () => {
    const input = new ServerSpeechInput({
      fetch: vi.fn() as never,
      mediaDevices: { getUserMedia: vi.fn(async () => Promise.reject(new Error('denied'))) },
      MediaRecorder: FakeRecorder as never,
    })
    const seen: string[] = []
    input.on('error', (code: string) => seen.push(code))

    input.start({ lang: 'en-GB', continuous: false })
    await settle()

    expect(seen).toEqual(['not-allowed'])
  })
})

describe('ServerSpeechOutput', () => {
  function fakeAudio() {
    const audio: AudioLike & { play: ReturnType<typeof vi.fn>; pause: ReturnType<typeof vi.fn> } = {
      onended: null,
      onerror: null,
      play: vi.fn(async () => undefined),
      pause: vi.fn(),
    }

    return audio
  }

  it('plays the audio the server returns and settles when it ends', async () => {
    const audio = fakeAudio()
    const fetchImpl = vi.fn(async () => new Response(new Blob(['wav']), { status: 200 }))
    const revoke = vi.fn()
    const output = new ServerSpeechOutput({
      fetch: fetchImpl as unknown as typeof fetch,
      createAudio: () => audio,
      objectUrls: { create: () => 'blob:1', revoke },
    })
    const onEnd = vi.fn()

    const done = output.speak('The heart', {
      lang: 'en-GB',
      rate: 1.1,
      voice: { id: 'v1', name: 'V', lang: 'en-GB', gender: 'female', local: false },
      onEnd,
    })
    await settle()

    const [url, init] = fetchImpl.mock.calls[0] as unknown as [string, RequestInit]
    expect(url).toBe(SPEAK_ENDPOINT)
    expect(JSON.parse(String(init.body))).toEqual({
      text: 'The heart',
      locale: 'en',
      voice_id: 'v1',
      gender: 'female',
      rate: 1.1,
    })
    expect(audio.play).toHaveBeenCalled()

    audio.onended?.()
    await done
    expect(onEnd).toHaveBeenCalledTimes(1)
    expect(revoke).toHaveBeenCalledWith('blob:1')
  })

  it('hands the text to the browser voice on 409 useBrowser', async () => {
    const fallback: SpeechOutputProvider = {
      supported: true,
      voices: () => [],
      speak: vi.fn(async () => undefined),
      stop: vi.fn(),
    }
    const output = new ServerSpeechOutput({
      fallback,
      fetch: vi.fn(async () =>
        json(409, { data: { useBrowser: true } }),
      ) as unknown as typeof fetch,
    })

    await output.speak('হৃৎপিণ্ড', { lang: 'bn-BD' })

    expect(fallback.speak).toHaveBeenCalledWith(
      'হৃৎপিণ্ড',
      expect.objectContaining({ lang: 'bn-BD' }),
    )
  })

  it('stop pauses playback and settles', async () => {
    const audio = fakeAudio()
    const output = new ServerSpeechOutput({
      fetch: vi.fn(
        async () => new Response(new Blob(['wav']), { status: 200 }),
      ) as unknown as typeof fetch,
      createAudio: () => audio,
      objectUrls: { create: () => 'blob:2', revoke: vi.fn() },
    })

    const done = output.speak('Long reply', { lang: 'en-GB' })
    await settle()
    output.stop()

    await expect(done).resolves.toBeUndefined()
    expect(audio.pause).toHaveBeenCalled()
  })
})

describe('speechProvidersFor', () => {
  it('uses browser speech for browser, null and a missing prop', () => {
    for (const name of ['browser', 'null', null, undefined, '']) {
      expect(usesServerSpeech(name)).toBe(false)
      const providers = speechProvidersFor(name)
      expect(providers.input).toBeInstanceOf(WebSpeechInput)
      expect(providers.output).toBeInstanceOf(WebSpeechOutput)
    }
  })

  it('uses server output for an adapter, and browser input where recording is unavailable', () => {
    expect(usesServerSpeech('whisper-local')).toBe(true)
    const providers = speechProvidersFor('whisper-local')
    expect(providers.output).toBeInstanceOf(ServerSpeechOutput)
    // jsdom has no MediaRecorder.
    expect(providers.input).toBeInstanceOf(WebSpeechInput)
  })
})

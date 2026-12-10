/**
 * Server speech recognition as a SpeechInputProvider — handover 23.
 *
 * Used only when the server names a speech adapter (Inertia prop
 * `voiceProvider`); in the default browser mode nothing here runs and no
 * audio leaves the device. Records one short clip with MediaRecorder, stops
 * itself at the upload limit, uploads it to POST /api/v1/voice/transcribe and
 * emits the transcript. The server deletes the clip after transcribing it.
 *
 * The microphone is opened only from `start()` — a user gesture — and every
 * track is stopped when the clip ends or is cancelled.
 */

import { jsonHeaders, unwrap } from '@/composables/useTutor'
import { InputEmitter } from './emitter'
import { startLevelMeter, type LevelMeter, type LevelMeterEnv } from './levelMeter'
import type { SpeechInputEvent, SpeechInputProvider } from './types'
import { primaryOf } from './voiceCatalog'

export const TRANSCRIBE_ENDPOINT = '/api/v1/voice/transcribe'

/** Error code emitted when the server says to use the browser instead (409). */
export const USE_BROWSER = 'use-browser'

interface RecorderLike {
  state: string
  ondataavailable: ((event: { data: Blob }) => void) | null
  onstop: (() => void) | null
  start(): void
  stop(): void
}
type RecorderConstructor = (new (
  stream: MediaStream,
  options?: { mimeType?: string },
) => RecorderLike) & {
  isTypeSupported?: (type: string) => boolean
}

export interface ServerSpeechInputOptions {
  fetch?: typeof fetch
  mediaDevices?: Pick<MediaDevices, 'getUserMedia'> | undefined
  MediaRecorder?: RecorderConstructor | undefined
  maxSeconds?: number
  meterEnv?: LevelMeterEnv
  now?: () => number
}

const MIME_PREFERENCE = [
  'audio/webm;codecs=opus',
  'audio/webm',
  'audio/ogg;codecs=opus',
  'audio/ogg',
]

function defaultRecorder(): RecorderConstructor | undefined {
  if (typeof window === 'undefined') return undefined

  return (window as unknown as { MediaRecorder?: RecorderConstructor }).MediaRecorder
}

export class ServerSpeechInput implements SpeechInputProvider {
  readonly supported: boolean
  private readonly events = new InputEmitter()
  private readonly options: ServerSpeechInputOptions
  private readonly Recorder: RecorderConstructor | undefined
  private readonly mediaDevices: Pick<MediaDevices, 'getUserMedia'> | undefined
  private session: {
    recorder: RecorderLike | null
    stream: MediaStream | null
    meter: Promise<LevelMeter | null> | null
    timer: ReturnType<typeof setTimeout> | null
    cancelled: boolean
    stopRequested: boolean
    startedAt: number
  } | null = null

  constructor(options: ServerSpeechInputOptions = {}) {
    this.options = options
    this.Recorder = 'MediaRecorder' in options ? options.MediaRecorder : defaultRecorder()
    this.mediaDevices =
      'mediaDevices' in options
        ? options.mediaDevices
        : typeof navigator !== 'undefined'
          ? navigator.mediaDevices
          : undefined
    this.supported =
      typeof this.Recorder === 'function' && typeof this.mediaDevices?.getUserMedia === 'function'
  }

  on(event: SpeechInputEvent, fn: (payload: never) => void): () => void {
    return this.events.on(event, fn as (payload: unknown) => void)
  }

  start(o: { lang: string; continuous: boolean }): void {
    if (!this.supported || this.session !== null) return
    const session: NonNullable<ServerSpeechInput['session']> = {
      recorder: null,
      stream: null,
      meter: null,
      timer: null,
      cancelled: false,
      stopRequested: false,
      startedAt: this.now(),
    }
    this.session = session
    void this.record(session, primaryOf(o.lang) || 'en')
  }

  /** Ends the clip and uploads it; the transcript follows as `final`. */
  stop(): void {
    const session = this.session
    if (session === null) return
    session.stopRequested = true
    if (session.recorder !== null && session.recorder.state !== 'inactive') session.recorder.stop()
  }

  /** Ends the clip and discards it: nothing is uploaded and no events follow. */
  cancel(): void {
    const session = this.session
    if (session === null) return
    session.cancelled = true
    this.session = null
    if (session.recorder !== null && session.recorder.state !== 'inactive') session.recorder.stop()
    this.release(session)
  }

  private now(): number {
    return this.options.now?.() ?? Date.now()
  }

  private async record(
    session: NonNullable<ServerSpeechInput['session']>,
    locale: string,
  ): Promise<void> {
    let stream: MediaStream
    try {
      stream = await this.mediaDevices!.getUserMedia({ audio: true })
    } catch {
      if (session.cancelled) return
      this.session = null
      this.events.emit('error', 'not-allowed')
      this.events.emit('end')
      return
    }

    session.stream = stream
    if (session.cancelled) {
      this.release(session)
      return
    }

    const Recorder = this.Recorder!
    const mimeType = MIME_PREFERENCE.find((type) => Recorder.isTypeSupported?.(type) === true)
    const recorder = new Recorder(stream, mimeType === undefined ? undefined : { mimeType })
    const chunks: Blob[] = []
    session.recorder = recorder

    recorder.ondataavailable = (event) => {
      if (event.data.size > 0) chunks.push(event.data)
    }
    recorder.onstop = () => {
      this.release(session)
      if (session.cancelled) return
      const seconds = (this.now() - session.startedAt) / 1000
      void this.upload(
        session,
        new Blob(chunks, { type: mimeType ?? 'audio/webm' }),
        locale,
        seconds,
      )
    }

    session.meter = startLevelMeter({
      stream,
      onLevel: (level) => {
        if (!session.cancelled) this.events.emit('level', level)
      },
      env: this.options.meterEnv,
    })

    const maxSeconds = this.options.maxSeconds ?? 30
    // Stop a little short of the server's limit so the clip is never refused for length.
    session.timer = setTimeout(() => this.stop(), Math.max(1, maxSeconds - 0.5) * 1000)

    recorder.start()
    if (session.stopRequested) recorder.stop()
  }

  private release(session: NonNullable<ServerSpeechInput['session']>): void {
    if (session.timer !== null) clearTimeout(session.timer)
    session.timer = null
    session.stream?.getTracks().forEach((track) => track.stop())
    session.stream = null
    const meter = session.meter
    session.meter = null
    void meter?.then((instance) => instance?.stop())
  }

  private async upload(
    session: NonNullable<ServerSpeechInput['session']>,
    clip: Blob,
    locale: string,
    seconds: number,
  ): Promise<void> {
    const finish = (): void => {
      if (this.session === session) this.session = null
      this.events.emit('level', 0)
      this.events.emit('end')
    }

    if (clip.size === 0) {
      finish()
      return
    }

    const body = new FormData()
    const extension = clip.type.includes('ogg') ? 'ogg' : 'webm'
    body.append('audio', clip, `clip.${extension}`)
    body.append('locale', locale)
    body.append('duration', String(Math.round(seconds * 10) / 10))

    const headers = jsonHeaders(false)

    try {
      const response = await (this.options.fetch ?? fetch)(TRANSCRIBE_ENDPOINT, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body,
      })
      if (session.cancelled) return

      if (response.status === 409) {
        this.events.emit('error', USE_BROWSER)
      } else if (!response.ok) {
        this.events.emit('error', 'network')
      } else {
        const data = unwrap<{ text?: unknown }>(await response.json())
        const text = typeof data.text === 'string' ? data.text.trim() : ''
        if (text !== '') this.events.emit('final', text)
        else this.events.emit('error', 'no-speech')
      }
    } catch {
      if (session.cancelled) return
      this.events.emit('error', 'network')
    }

    finish()
  }
}

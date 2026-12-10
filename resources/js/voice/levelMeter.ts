/**
 * Microphone level meter — handover 23.
 *
 * getUserMedia → AnalyserNode → RMS of the time-domain signal, 0..1, reported
 * once per animation frame. No dependency: WebAudio only.
 *
 * The meter owns the microphone stream it opened and stops every track when
 * stopped, so the browser's "recording" indicator goes away the moment
 * listening ends. A stream passed in (ServerSpeechInput shares its recorder's)
 * is not the meter's to stop. A stop() that lands while permission is still
 * pending releases the stream as soon as it arrives.
 *
 * Nothing is recorded: the analyser reads samples and discards them.
 */

export interface LevelMeter {
  stop(): void
}

type AudioContextCtor = new () => AudioContext

export interface LevelMeterEnv {
  mediaDevices?: Pick<MediaDevices, 'getUserMedia'> | undefined
  AudioContext?: AudioContextCtor | undefined
  requestFrame?: (callback: () => void) => number
  cancelFrame?: (handle: number) => void
}

export interface LevelMeterOptions {
  onLevel: (level: number) => void
  /** Measure this stream instead of opening one; it is left running on stop. */
  stream?: MediaStream
  env?: LevelMeterEnv
}

function defaultEnv(): LevelMeterEnv {
  if (typeof window === 'undefined') return {}
  const scope = window as unknown as {
    AudioContext?: AudioContextCtor
    webkitAudioContext?: AudioContextCtor
  }

  return {
    mediaDevices: typeof navigator !== 'undefined' ? navigator.mediaDevices : undefined,
    AudioContext: scope.AudioContext ?? scope.webkitAudioContext,
    requestFrame:
      typeof window.requestAnimationFrame === 'function'
        ? (callback) => window.requestAnimationFrame(callback)
        : undefined,
    cancelFrame:
      typeof window.cancelAnimationFrame === 'function'
        ? (handle) => window.cancelAnimationFrame(handle)
        : undefined,
  }
}

/** Root mean square of samples in -1..1, clamped to 0..1. */
export function rmsLevel(samples: ArrayLike<number>): number {
  if (samples.length === 0) return 0
  let sum = 0
  for (let i = 0; i < samples.length; i += 1) {
    const sample = samples[i] ?? 0
    sum += sample * sample
  }

  return Math.min(1, Math.max(0, Math.sqrt(sum / samples.length)))
}

export function levelMeterSupported(env: LevelMeterEnv = defaultEnv()): boolean {
  return (
    typeof env.AudioContext === 'function' && typeof env.mediaDevices?.getUserMedia === 'function'
  )
}

/**
 * Start metering. Resolves null — and reports nothing — where the browser has
 * no WebAudio or microphone access, or permission is refused: the indicator
 * then animates without a level rather than showing an error.
 */
export async function startLevelMeter(options: LevelMeterOptions): Promise<LevelMeter | null> {
  const env = { ...defaultEnv(), ...options.env }
  if (typeof env.AudioContext !== 'function') return null
  if (options.stream === undefined && typeof env.mediaDevices?.getUserMedia !== 'function') {
    return null
  }

  let stopped = false
  let ownedStream: MediaStream | null = null
  let context: AudioContext | null = null
  let frame: number | null = null

  const release = (): void => {
    if (frame !== null) env.cancelFrame?.(frame)
    frame = null
    ownedStream?.getTracks().forEach((track) => track.stop())
    ownedStream = null
    void context?.close?.().catch(() => undefined)
    context = null
  }

  const meter: LevelMeter = {
    stop(): void {
      if (stopped) return
      stopped = true
      release()
      options.onLevel(0)
    },
  }

  let stream: MediaStream
  try {
    if (options.stream !== undefined) {
      stream = options.stream
    } else {
      stream = await env.mediaDevices!.getUserMedia({ audio: true })
      ownedStream = stream
    }
  } catch {
    return null
  }

  if (stopped) {
    release()

    return meter
  }

  try {
    context = new env.AudioContext()
    const source = context.createMediaStreamSource(stream)
    const analyser = context.createAnalyser()
    analyser.fftSize = 1024
    source.connect(analyser)
    const buffer = new Float32Array(analyser.fftSize)

    const tick = (): void => {
      if (stopped) return
      analyser.getFloatTimeDomainData(buffer)
      options.onLevel(rmsLevel(buffer))
      frame = env.requestFrame?.(tick) ?? null
    }
    tick()
  } catch {
    release()

    return null
  }

  return meter
}

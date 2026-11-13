/**
 * Synthesised interface sound — handover 18 (C7), architecture decision 7.
 *
 * Every cue is built from oscillators and a little filtered noise at play
 * time. No audio files: nothing to license, nothing to download, nothing to
 * cache. The palette is deliberately small and soft — sine and triangle waves,
 * a few milliseconds of attack, an exponential tail — so a student can leave it
 * on through a long session without it becoming the thing they notice.
 *
 * Three rules shape the engine:
 *
 * 1. **The AudioContext is created lazily, on a user gesture.** Browsers
 *    refuse to start audio before one, and a context created at import time
 *    would sit suspended and log a warning on every page. `installGestureUnlock`
 *    listens for the first pointer or key press; until then `playCue` is a
 *    silent no-op rather than an error.
 * 2. **Muted by default under `prefers-reduced-motion`.** The same people who
 *    ask for less motion very often want less sensory noise. An explicit choice
 *    made with the toggle always wins over that default.
 * 3. **Storage is best-effort.** The mute choice is kept in localStorage
 *    inside try/catch: a private window or blocked storage costs the
 *    preference, never the page.
 *
 * Framework-free on purpose. `composables/useSound.ts` is the Vue bridge.
 */

export type SoundCue =
  'select' | 'hover' | 'correct' | 'wrong' | 'complete' | 'achievement' | 'open' | 'tick' | 'whoosh'

export const SOUND_CUES: readonly SoundCue[] = [
  'select',
  'hover',
  'correct',
  'wrong',
  'complete',
  'achievement',
  'open',
  'tick',
  'whoosh',
]

export const MUTE_STORAGE_KEY = 'anatolab:sound-muted'

/** Overall ceiling. Individual cues sit well below it. */
const MASTER_VOLUME = 0.22

/** A cue fired again inside this window is dropped — hover over a list is a burst. */
const REPEAT_GUARD_MS: Partial<Record<SoundCue, number>> = { hover: 70, tick: 40 }

interface Tone {
  readonly kind: 'tone'
  readonly frequency: number
  /** Glide target, for a gentle upward or downward sweep. */
  readonly to?: number
  readonly at: number
  readonly duration: number
  readonly gain: number
  readonly wave: OscillatorType
}

interface Noise {
  readonly kind: 'noise'
  readonly at: number
  readonly duration: number
  readonly gain: number
  readonly from: number
  readonly to: number
}

type Voice = Tone | Noise

const tone = (
  frequency: number,
  at: number,
  duration: number,
  gain: number,
  wave: OscillatorType = 'sine',
  to?: number,
): Tone => ({ kind: 'tone', frequency, at, duration, gain, wave, to })

/*
 | Pitches are from a C-major pentatonic around C5/C6, so any two cues that
 | overlap — a `correct` landing on a `tick` — are consonant rather than a
 | clash.
 */
const C5 = 523.25
const E5 = 659.25
const G5 = 783.99
const A5 = 880
const C6 = 1046.5
const E6 = 1318.51
const G6 = 1567.98

export const CUES: Readonly<Record<SoundCue, readonly Voice[]>> = {
  select: [tone(G5, 0, 0.09, 0.22, 'triangle', A5)],
  hover: [tone(C6 * 1.5, 0, 0.035, 0.05)],
  correct: [tone(C6, 0, 0.16, 0.28), tone(E6, 0.075, 0.22, 0.26)],
  wrong: [tone(392, 0, 0.16, 0.2, 'triangle', 349.23), tone(311.13, 0.1, 0.24, 0.18, 'triangle')],
  complete: [
    tone(C5, 0, 0.22, 0.2),
    tone(E5, 0.07, 0.22, 0.2),
    tone(G5, 0.14, 0.24, 0.2),
    tone(C6, 0.21, 0.4, 0.22),
  ],
  achievement: [
    tone(G5, 0, 0.2, 0.18),
    tone(C6, 0.08, 0.22, 0.2),
    tone(E6, 0.16, 0.24, 0.2),
    tone(G6, 0.24, 0.5, 0.2),
    tone(G6 * 2, 0.3, 0.35, 0.06, 'triangle'),
  ],
  open: [tone(E5, 0, 0.14, 0.14, 'sine', A5)],
  tick: [tone(C6 * 1.5, 0, 0.022, 0.07, 'triangle')],
  whoosh: [{ kind: 'noise', at: 0, duration: 0.34, gain: 0.12, from: 380, to: 2400 }],
}

export interface SoundEnvironment {
  /** The AudioContext constructor, or null where Web Audio is unavailable. */
  readonly AudioContextCtor: (new () => AudioContext) | null
  readonly storage: Pick<Storage, 'getItem' | 'setItem'> | null
  readonly prefersReducedMotion: () => boolean
  readonly now: () => number
}

export interface SoundEngine {
  playCue(name: SoundCue): void
  setMuted(muted: boolean): void
  isMuted(): boolean
  /** Create or resume the context. Call from inside a user gesture. */
  unlock(): void
  onMutedChange(listener: (muted: boolean) => void): () => void
  /** Listen for the first gesture on `target` and unlock then. */
  installGestureUnlock(
    target?: Pick<EventTarget, 'addEventListener' | 'removeEventListener'>,
  ): () => void
}

function readStoredMute(storage: SoundEnvironment['storage']): boolean | null {
  try {
    const stored = storage?.getItem(MUTE_STORAGE_KEY) ?? null

    return stored === null ? null : stored === '1'
  } catch {
    return null
  }
}

function writeStoredMute(storage: SoundEnvironment['storage'], muted: boolean): void {
  try {
    storage?.setItem(MUTE_STORAGE_KEY, muted ? '1' : '0')
  } catch {
    // Private mode or blocked storage: the choice lasts for this page only.
  }
}

export function createSoundEngine(env: SoundEnvironment): SoundEngine {
  let muted = readStoredMute(env.storage) ?? env.prefersReducedMotion()
  let context: AudioContext | null = null
  let master: GainNode | null = null
  let noiseBuffer: AudioBuffer | null = null
  const lastPlayed = new Map<SoundCue, number>()
  const listeners = new Set<(muted: boolean) => void>()

  function unlock(): void {
    if (env.AudioContextCtor === null) return

    try {
      if (context === null) {
        context = new env.AudioContextCtor()
        master = context.createGain()
        master.gain.value = MASTER_VOLUME
        master.connect(context.destination)
      }

      if (context.state === 'suspended') {
        void context.resume().catch(() => undefined)
      }
    } catch {
      // A browser that refuses a context stays silent; sound is never load-bearing.
      context = null
      master = null
    }
  }

  function noise(ctx: AudioContext): AudioBuffer {
    if (noiseBuffer === null) {
      const length = Math.floor(ctx.sampleRate * 0.5)
      noiseBuffer = ctx.createBuffer(1, length, ctx.sampleRate)
      const data = noiseBuffer.getChannelData(0)

      for (let i = 0; i < length; i++) data[i] = Math.random() * 2 - 1
    }

    return noiseBuffer
  }

  /** Attack in 8 ms, exponential tail to silence: no clicks at either end. */
  function envelope(ctx: AudioContext, start: number, duration: number, peak: number): GainNode {
    const gain = ctx.createGain()
    gain.gain.setValueAtTime(0.0001, start)
    gain.gain.linearRampToValueAtTime(peak, start + 0.008)
    gain.gain.exponentialRampToValueAtTime(0.0001, start + duration)

    return gain
  }

  function voice(ctx: AudioContext, out: AudioNode, spec: Voice): void {
    const start = ctx.currentTime + spec.at
    const gain = envelope(ctx, start, spec.duration, spec.gain)
    gain.connect(out)

    if (spec.kind === 'tone') {
      const osc = ctx.createOscillator()
      osc.type = spec.wave
      osc.frequency.setValueAtTime(spec.frequency, start)

      if (spec.to !== undefined) {
        osc.frequency.exponentialRampToValueAtTime(spec.to, start + spec.duration * 0.8)
      }

      osc.connect(gain)
      osc.start(start)
      osc.stop(start + spec.duration + 0.02)

      return
    }

    const source = ctx.createBufferSource()
    source.buffer = noise(ctx)
    const filter = ctx.createBiquadFilter()
    filter.type = 'bandpass'
    filter.Q.value = 0.9
    filter.frequency.setValueAtTime(spec.from, start)
    filter.frequency.exponentialRampToValueAtTime(spec.to, start + spec.duration)
    source.connect(filter)
    filter.connect(gain)
    source.start(start)
    source.stop(start + spec.duration + 0.02)
  }

  function playCue(name: SoundCue): void {
    if (muted || context === null || master === null) return

    const guard = REPEAT_GUARD_MS[name]
    const now = env.now()

    if (guard !== undefined && now - (lastPlayed.get(name) ?? -Infinity) < guard) return

    lastPlayed.set(name, now)

    if (context.state === 'suspended') {
      void context.resume().catch(() => undefined)
    }

    try {
      for (const spec of CUES[name]) voice(context, master, spec)
    } catch {
      // A node the browser will not build is a missing blip, not a crash.
    }
  }

  function setMuted(next: boolean): void {
    if (next === muted) return

    muted = next
    writeStoredMute(env.storage, next)

    // Unmuting is a click, which is a gesture: the one moment the context is
    // guaranteed to be allowed to start. A soft tick confirms it is on.
    if (!next) {
      unlock()
      playCue('tick')
    }

    for (const listener of listeners) listener(next)
  }

  function installGestureUnlock(
    target: Pick<EventTarget, 'addEventListener' | 'removeEventListener'> = window,
  ): () => void {
    const events = ['pointerdown', 'keydown', 'touchstart'] as const

    const handler = (): void => {
      unlock()
      remove()
    }

    function remove(): void {
      for (const event of events) target.removeEventListener(event, handler, true)
    }

    for (const event of events) target.addEventListener(event, handler, true)

    return remove
  }

  return {
    playCue,
    setMuted,
    isMuted: () => muted,
    unlock,
    onMutedChange(listener) {
      listeners.add(listener)

      return () => listeners.delete(listener)
    },
    installGestureUnlock,
  }
}

function browserEnvironment(): SoundEnvironment {
  const hasWindow = typeof window !== 'undefined'
  const ctor = hasWindow
    ? ((window.AudioContext ??
        (window as unknown as { webkitAudioContext?: new () => AudioContext })
          .webkitAudioContext) as (new () => AudioContext) | undefined)
    : undefined

  let storage: Storage | null = null

  try {
    storage = hasWindow ? window.localStorage : null
  } catch {
    storage = null
  }

  return {
    AudioContextCtor: ctor ?? null,
    storage,
    prefersReducedMotion: () =>
      hasWindow &&
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    now: () => (typeof performance !== 'undefined' ? performance.now() : Date.now()),
  }
}

/** The application's one engine. Created on first use, not at import. */
let shared: SoundEngine | null = null

export function soundEngine(): SoundEngine {
  shared ??= createSoundEngine(browserEnvironment())

  return shared
}

export function playCue(name: SoundCue): void {
  soundEngine().playCue(name)
}

export function setMuted(muted: boolean): void {
  soundEngine().setMuted(muted)
}

export function isMuted(): boolean {
  return soundEngine().isMuted()
}

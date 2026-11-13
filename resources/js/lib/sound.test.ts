import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  CUES,
  MUTE_STORAGE_KEY,
  SOUND_CUES,
  createSoundEngine,
  type SoundEnvironment,
} from './sound'

/*
 | A minimal Web Audio stand-in. It records what the engine builds so the
 | tests can assert on the graph — oscillator count, wave shapes, the master
 | ceiling — without a real audio device.
 */
class FakeParam {
  value = 0
  setValueAtTime = vi.fn((v: number) => {
    this.value = v
    return this
  })
  linearRampToValueAtTime = vi.fn(() => this)
  exponentialRampToValueAtTime = vi.fn((v: number) => {
    if (v <= 0) throw new RangeError('exponential ramp target must be positive')
    return this
  })
}

class FakeNode {
  connect = vi.fn()
  disconnect = vi.fn()
}

class FakeGain extends FakeNode {
  gain = new FakeParam()
}

class FakeOscillator extends FakeNode {
  type: OscillatorType = 'sine'
  frequency = new FakeParam()
  start = vi.fn()
  stop = vi.fn()
}

class FakeBufferSource extends FakeNode {
  buffer: unknown = null
  start = vi.fn()
  stop = vi.fn()
}

class FakeFilter extends FakeNode {
  type = 'lowpass'
  Q = new FakeParam()
  frequency = new FakeParam()
}

class FakeAudioContext {
  static instances: FakeAudioContext[] = []
  state: AudioContextState = 'suspended'
  currentTime = 0
  sampleRate = 8000
  destination = new FakeNode()
  oscillators: FakeOscillator[] = []
  gains: FakeGain[] = []
  sources: FakeBufferSource[] = []
  resume = vi.fn(async () => {
    this.state = 'running'
  })

  constructor() {
    FakeAudioContext.instances.push(this)
  }

  createGain(): FakeGain {
    const node = new FakeGain()
    this.gains.push(node)
    return node
  }

  createOscillator(): FakeOscillator {
    const node = new FakeOscillator()
    this.oscillators.push(node)
    return node
  }

  createBufferSource(): FakeBufferSource {
    const node = new FakeBufferSource()
    this.sources.push(node)
    return node
  }

  createBiquadFilter(): FakeFilter {
    return new FakeFilter()
  }

  createBuffer(_channels: number, length: number): { getChannelData: () => Float32Array } {
    const data = new Float32Array(length)
    return { getChannelData: () => data }
  }
}

function memoryStorage(initial: Record<string, string> = {}): Storage & {
  data: Record<string, string>
} {
  const data = { ...initial }
  return {
    data,
    getItem: (key: string) => data[key] ?? null,
    setItem: (key: string, value: string) => {
      data[key] = value
    },
  } as unknown as Storage & { data: Record<string, string> }
}

let clock = 0

function env(overrides: Partial<SoundEnvironment> = {}): SoundEnvironment {
  return {
    AudioContextCtor: FakeAudioContext as unknown as new () => AudioContext,
    storage: memoryStorage(),
    prefersReducedMotion: () => false,
    now: () => clock,
    ...overrides,
  }
}

function lastContext(): FakeAudioContext {
  const context = FakeAudioContext.instances.at(-1)
  if (context === undefined) throw new Error('no AudioContext was created')
  return context
}

beforeEach(() => {
  FakeAudioContext.instances = []
  clock = 0
})

describe('sound engine', () => {
  it('creates no AudioContext at construction or before a gesture', () => {
    const engine = createSoundEngine(env())

    engine.playCue('select')

    expect(FakeAudioContext.instances).toHaveLength(0)
  })

  it('creates the context on the first gesture, once, and resumes it', () => {
    const target = new EventTarget()
    const engine = createSoundEngine(env())
    engine.installGestureUnlock(target)

    target.dispatchEvent(new Event('pointerdown'))
    target.dispatchEvent(new Event('keydown'))

    expect(FakeAudioContext.instances).toHaveLength(1)
    expect(lastContext().resume).toHaveBeenCalled()
  })

  it('caps the master gain low', () => {
    const engine = createSoundEngine(env())
    engine.unlock()

    const master = lastContext().gains[0]
    expect(master?.gain.value).toBeGreaterThan(0)
    expect(master?.gain.value).toBeLessThanOrEqual(0.25)
  })

  it.each(SOUND_CUES)('plays "%s" with soft, short voices', (cue) => {
    const engine = createSoundEngine(env())
    engine.unlock()
    engine.playCue(cue)

    const context = lastContext()
    const voices = CUES[cue]

    expect(context.oscillators.length + context.sources.length).toBe(voices.length)

    for (const oscillator of context.oscillators) {
      expect(['sine', 'triangle']).toContain(oscillator.type)
      expect(oscillator.start).toHaveBeenCalledOnce()
      expect(oscillator.stop).toHaveBeenCalledOnce()
    }

    for (const voice of voices) {
      expect(voice.gain).toBeLessThanOrEqual(0.3)
      expect(voice.at + voice.duration).toBeLessThanOrEqual(0.8)
    }
  })

  it('stays silent while muted', () => {
    const engine = createSoundEngine(env())
    engine.unlock()
    engine.setMuted(true)
    engine.playCue('correct')

    expect(lastContext().oscillators).toHaveLength(0)
  })

  it('drops a hover burst to one cue per guard window', () => {
    const engine = createSoundEngine(env())
    engine.unlock()

    engine.playCue('hover')
    clock = 20
    engine.playCue('hover')
    clock = 200
    engine.playCue('hover')

    expect(lastContext().oscillators).toHaveLength(2)
  })

  it('is muted by default under prefers-reduced-motion', () => {
    expect(createSoundEngine(env({ prefersReducedMotion: () => true })).isMuted()).toBe(true)
    expect(createSoundEngine(env({ prefersReducedMotion: () => false })).isMuted()).toBe(false)
  })

  it('lets a stored choice beat the reduced-motion default', () => {
    const storage = memoryStorage({ [MUTE_STORAGE_KEY]: '0' })

    const engine = createSoundEngine(env({ storage, prefersReducedMotion: () => true }))

    expect(engine.isMuted()).toBe(false)
  })

  it('persists the mute choice and notifies listeners', () => {
    const storage = memoryStorage()
    const engine = createSoundEngine(env({ storage }))
    const listener = vi.fn()
    engine.onMutedChange(listener)

    engine.setMuted(true)
    expect(storage.data[MUTE_STORAGE_KEY]).toBe('1')
    expect(listener).toHaveBeenLastCalledWith(true)

    engine.setMuted(false)
    expect(storage.data[MUTE_STORAGE_KEY]).toBe('0')
    expect(listener).toHaveBeenLastCalledWith(false)
  })

  it('unlocks and confirms with a tick when unmuted from a click', () => {
    const engine = createSoundEngine(env({ prefersReducedMotion: () => true }))

    engine.setMuted(false)

    expect(FakeAudioContext.instances).toHaveLength(1)
    expect(lastContext().oscillators).toHaveLength(CUES.tick.length)
  })

  it('survives storage that throws', () => {
    const storage = {
      getItem: () => {
        throw new Error('SecurityError')
      },
      setItem: () => {
        throw new Error('QuotaExceededError')
      },
    }

    const engine = createSoundEngine(env({ storage }))

    expect(() => engine.setMuted(true)).not.toThrow()
    expect(engine.isMuted()).toBe(true)
  })

  it('is a silent no-op where Web Audio does not exist', () => {
    const engine = createSoundEngine(env({ AudioContextCtor: null }))

    expect(() => {
      engine.unlock()
      engine.playCue('achievement')
    }).not.toThrow()
  })
})

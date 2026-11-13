/**
 * A stand-in for `LivingBodyViewer` in page and composable tests: no WebGL,
 * no three.js scene. It records every command as a string and lets the test
 * emit any viewer event, so wiring can be asserted end to end.
 *
 * Test-only; never imported by app code.
 */

import type {
  Bp3dManifest,
  LivingBodyOptions,
  LivingEventMap,
  LivingEventName,
  LivingLoadInput,
  LivingScreenPoint,
  VitalsSnapshot,
} from '@/anatomy/living'
import type { LivingViewerLike } from '@/composables/useLivingBody'

type Handler<E extends LivingEventName> = (payload: LivingEventMap[E]) => void

export class FakeLivingViewer implements LivingViewerLike {
  readonly calls: string[] = []
  readonly container: HTMLElement
  readonly options: LivingBodyOptions
  loaded: LivingLoadInput | null = null
  disposed = false
  readonly #handlers = new Map<LivingEventName, Set<Handler<LivingEventName>>>()

  constructor(container: HTMLElement, options: LivingBodyOptions) {
    this.container = container
    this.options = options
  }

  async load(input: LivingLoadInput): Promise<void> {
    this.calls.push('load')
    this.loaded = input
    await Promise.resolve()
    this.emit('ready', { loaded: input.layers.length, failed: 0 })
    if (this.options.autoplay === true) this.play()
  }

  play(): void {
    this.calls.push('play')
    this.emit('playback', { playing: true, speed: 1 })
  }

  pause(): void {
    this.calls.push('pause')
    this.emit('playback', { playing: false, speed: 1 })
  }

  setSpeed(speed: number): void {
    this.calls.push(`setSpeed:${String(speed)}`)
  }

  setScenario(scenario: string): void {
    this.calls.push(`setScenario:${scenario}`)
  }

  emptyBladder(): void {
    this.calls.push('emptyBladder')
  }

  setLayerVisible(key: string, visible: boolean): void {
    this.calls.push(`setLayerVisible:${key}:${String(visible)}`)
  }

  setXray(enabled: boolean): void {
    this.calls.push(`setXray:${String(enabled)}`)
  }

  setSex(sex: string): void {
    this.calls.push(`setSex:${sex}`)
  }

  setLowPower(enabled: boolean): void {
    this.calls.push(`setLowPower:${String(enabled)}`)
  }

  relabel(organs: readonly { slug: string; name?: string }[]): void {
    this.calls.push(
      `relabel:${organs.map((organ) => `${organ.slug}=${organ.name ?? ''}`).join(',')}`,
    )
  }

  selectOrgan(slug: string | null): void {
    this.calls.push(`selectOrgan:${String(slug)}`)
    this.emit('organ:selected', { slug })
  }

  hoverOrgan(slug: string | null): void {
    this.calls.push(`hoverOrgan:${String(slug)}`)
  }

  focusOrgan(slug: string, _options?: { distanceScale?: number }): Promise<void> {
    this.calls.push(`focusOrgan:${slug}`)
    return Promise.resolve()
  }

  resetView(): void {
    this.calls.push('resetView')
  }

  projectOrgan(slug: string): LivingScreenPoint | null {
    // A fixed, distinct point per slug so arcs have two ends.
    const x = 100 + ((slug.length * 37) % 400)
    return { x, y: 80 + slug.length * 11, onScreen: true }
  }

  on<E extends LivingEventName>(event: E, handler: Handler<E>): () => void {
    let set = this.#handlers.get(event)
    if (set === undefined) {
      set = new Set()
      this.#handlers.set(event, set)
    }
    set.add(handler as Handler<LivingEventName>)
    return () => set.delete(handler as Handler<LivingEventName>)
  }

  emit<E extends LivingEventName>(event: E, payload: LivingEventMap[E]): void {
    for (const handler of this.#handlers.get(event) ?? []) {
      ;(handler as Handler<E>)(payload)
    }
  }

  dispose(): void {
    this.calls.push('dispose')
    this.disposed = true
    this.#handlers.clear()
  }
}

/** Creates fakes and remembers the last one, for `createViewer`. */
export function fakeViewerFactory(): {
  create: (container: HTMLElement, options: LivingBodyOptions) => FakeLivingViewer
  readonly last: FakeLivingViewer | null
} {
  let last: FakeLivingViewer | null = null
  return {
    create: (container, options) => {
      last = new FakeLivingViewer(container, options)
      return last
    },
    get last() {
      return last
    },
  }
}

/** A manifest in the shipped shape, small enough to read. */
export const FAKE_MANIFEST: Bp3dManifest = {
  version: 1,
  organs: [
    { slug: 'heart', file: 'models/bp3d/organs/heart.glb', system: 'cardiovascular' },
    { slug: 'pancreas', file: 'models/bp3d/organs/pancreas.glb', system: 'digestive' },
    { slug: 'liver', file: 'models/bp3d/organs/liver.glb', system: 'digestive' },
    { slug: 'uterus', file: 'models/bp3d/organs/uterus.glb', system: 'reproductive' },
    { slug: 'spleen', file: 'models/bp3d/organs/spleen.glb', system: 'lymphatic' },
  ],
  layers: [
    { key: 'skin', file: 'models/bp3d/body/skin.glb' },
    { key: 'skeleton', file: 'models/bp3d/body/skeleton.glb' },
    { key: 'muscles', file: 'models/bp3d/body/muscles.glb' },
    {
      key: 'organs',
      file: 'models/bp3d/body/organs.glb',
      nodes: [
        { node: 'heart' },
        { node: 'pancreas' },
        { node: 'liver' },
        { node: 'uterus', sex: 'female' },
        { node: 'spleen' },
      ],
    },
  ],
  paths: {
    systemicArterial: [
      [0, 0, 0],
      [0, 1, 0],
    ],
  },
  pathNetworks: {
    systemicArterial: [
      {
        id: 'main',
        points: [
          [0, 0, 0],
          [0, 1, 0],
        ],
      },
      {
        id: 'left-arm',
        join: { start: 'main' },
        points: [
          [0, 1, 0],
          [1, 1, 0],
        ],
      },
    ],
  },
}

/** A vitals snapshot at rest, with overrides. */
export function restingVitals(overrides: Partial<VitalsSnapshot> = {}): VitalsSnapshot {
  return {
    time: 10,
    metabolicMinutes: 5,
    scenario: 'rest',
    heartRate: 70,
    respiratoryRate: 14,
    systolic: 118,
    diastolic: 76,
    meanArterialPressure: 90,
    spo2: 98,
    glucose: 92,
    insulin: 8,
    adrenaline: 40,
    adh: 2,
    coreTemperature: 37,
    cardiacOutput: 4.9,
    strokeVolume: 70,
    tidalVolume: 500,
    digestionPhase: 'none',
    digestionProgress: 0,
    bladderVolume: 120,
    bladderFraction: 0.3,
    urineOutput: 1,
    airwayIrritation: 0,
    beatPhase: 0.2,
    cardiacPhase: 'diastole',
    breathPhase: 0.3,
    breathing: 'inhale',
    ...overrides,
  }
}

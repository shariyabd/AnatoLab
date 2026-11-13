import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  InstancedMesh,
  Mesh,
  type MeshStandardMaterial,
  type Object3D,
  type ShaderMaterial,
} from 'three'
import { LivingBodyViewer, VITALS_INTERVAL_S, XRAY_ORGAN_OPACITY } from './LivingBodyViewer'
import { readUniform } from './layers'
import { FakeWebGLRenderer, asRenderer, liveRenderers } from '../testing/fakeRenderer'
import {
  createSizedContainer,
  firePointer,
  restoreCanvasContext,
  sizeCanvas,
  stubPointerCapture,
  stubWebGLSupport,
  stubWebGLUnavailable,
} from '../testing/dom'
import {
  ManualFrames,
  createFixtureInput,
  createLivingLoader,
  type LivingFixtureLoader,
} from './testing/fixtures'
import type { LivingBodyOptions, LivingEvent, LivingLoadInput, VitalsSnapshot } from './types'

const WIDTH = 800
const HEIGHT = 600
const CENTRE = { x: WIDTH / 2, y: HEIGHT / 2 }

interface Harness {
  viewer: LivingBodyViewer
  renderer: FakeWebGLRenderer
  container: HTMLElement
  canvas: HTMLCanvasElement
  loader: LivingFixtureLoader
  frames: ManualFrames
}

function mount(options: LivingBodyOptions = { reducedMotion: true }): Harness {
  const container = createSizedContainer(WIDTH, HEIGHT)
  const loader = createLivingLoader()
  const frames = new ManualFrames()
  let renderer: FakeWebGLRenderer | null = null
  const viewer = new LivingBodyViewer(container, options, {
    createRenderer: (canvas) => {
      renderer = new FakeWebGLRenderer(canvas)
      return asRenderer(renderer)
    },
    createLoader: () => loader,
    requestFrame: frames.request,
    cancelFrame: frames.cancel,
    now: frames.now,
  })
  const canvas = container.querySelector('canvas')!
  sizeCanvas(canvas, WIDTH, HEIGHT)
  return { viewer, renderer: renderer!, container, canvas, loader, frames }
}

async function loadFixture(
  harness: Harness,
  input: LivingLoadInput = createFixtureInput(),
): Promise<void> {
  await harness.viewer.load(input)
}

/** Runs frames until nothing is pending (render-on-demand has settled); returns how many ran. */
function settle(frames: ManualFrames, limit = 200): number {
  return frames.run(limit, 16)
}

function findByName(root: Object3D | null, name: string): Object3D | undefined {
  return root?.getObjectByName(name)
}

let harnesses: Harness[] = []

beforeEach(() => {
  stubWebGLSupport()
  stubPointerCapture()
  harnesses = []
})

afterEach(() => {
  for (const harness of harnesses) harness.viewer.dispose()
  harnesses = []
  restoreCanvasContext()
  document.body.replaceChildren()
  vi.restoreAllMocks()
})

function track(harness: Harness): Harness {
  harnesses.push(harness)
  return harness
}

describe('LivingBodyViewer — availability', () => {
  it('names the canvas with the label the host passes, English by default', () => {
    const plain = mount()
    expect(plain.canvas.getAttribute('aria-label')).toBe('Interactive 3D living body')
    plain.viewer.dispose()
    const labelled = mount({
      reducedMotion: true,
      canvasLabel: 'ইন্টারঅ্যাকটিভ ত্রিমাত্রিক জীবন্ত দেহ',
    })
    expect(labelled.canvas.getAttribute('aria-label')).toBe('ইন্টারঅ্যাকটিভ ত্রিমাত্রিক জীবন্ত দেহ')
    labelled.viewer.dispose()
  })

  it('reports webgl-unavailable instead of throwing, and draws nothing', async () => {
    stubWebGLUnavailable()
    const container = createSizedContainer()
    const failures: unknown[] = []
    const viewer = new LivingBodyViewer(container)
    viewer.on('load:failed', (payload) => failures.push(payload))
    await Promise.resolve()
    expect(failures).toEqual([
      expect.objectContaining({ reason: 'webgl-unavailable', key: null, slug: null }),
    ])
    expect(container.querySelector('canvas')).toBeNull()
    await viewer.load(createFixtureInput())
    expect(failures).toHaveLength(2)
    viewer.dispose()
  })
})

describe('LivingBodyViewer — loading', () => {
  it('loads the visible layers, leaves hidden ones lazy, and reports ready', async () => {
    const harness = track(mount())
    const ready = vi.fn()
    harness.viewer.on('ready', ready)
    await loadFixture(harness)

    const requested = harness.loader.requests.map((url) => url.split('/').pop())
    expect(requested.sort()).toEqual(
      ['skin.glb', 'skeleton.glb', 'arteries.glb', 'veins.glb', 'organs.glb'].sort(),
    )
    expect(ready).toHaveBeenCalledWith({ loaded: 5, failed: 0 })

    harness.viewer.setLayerVisible('muscles', true)
    await vi.waitFor(() =>
      expect(harness.loader.requests.some((u) => u.endsWith('muscles.glb'))).toBe(true),
    )
    expect(harness.viewer.isLayerVisible('muscles')).toBe(true)
  })

  it('reports a failed layer, carries on, and falls back to the procedural shell for skin', async () => {
    const harness = track(mount())
    const failures: unknown[] = []
    const ready = vi.fn()
    harness.viewer.on('load:failed', (payload) => failures.push(payload))
    harness.viewer.on('ready', ready)
    const input = createFixtureInput()
    await harness.viewer.load({
      ...input,
      layers: input.layers.map((layer) =>
        layer.key === 'skin' ? { ...layer, url: '/models/missing/skin.glb' } : layer,
      ),
    })
    expect(failures).toEqual([
      expect.objectContaining({ reason: 'model-not-found', key: 'skin', slug: null }),
    ])
    expect(ready).toHaveBeenCalledWith({ loaded: 4, failed: 1 })
    settle(harness.frames)
    expect(findByName(harness.renderer.scene, 'atlas-body-shell')).toBeDefined()
  })

  it('loads organs from their own GLBs when there is no organs layer', async () => {
    const harness = track(mount())
    const input = createFixtureInput()
    await harness.viewer.load({
      layers: input.layers.filter((layer) => layer.key !== 'organs'),
      organs: [
        {
          slug: 'heart',
          name: 'Heart',
          url: '/models/bp3d/organs/heart.glb',
          placement: { position: [0.08, 2.3, 0.12], size: 0.45, rotation: [0, 0, 0] },
        },
      ],
      paths: input.paths,
    })
    expect(harness.loader.requests).toContain('/models/bp3d/organs/heart.glb')
    settle(harness.frames)
    expect(findByName(harness.renderer.scene, 'living-organ:heart')).toBeDefined()
  })

  it('groups structure-only organs under one node named for the organ', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)
    const lungs = findByName(harness.renderer.scene, 'lungs')
    expect(lungs?.children.map((child) => child.name).sort()).toEqual([
      'lungs__left-lung',
      'lungs__right-lung',
    ])
    const ribs = findByName(harness.renderer.scene, 'rib-cage')
    expect(ribs?.children.length).toBe(9)
  })
})

describe('LivingBodyViewer — the loop', () => {
  it('renders on demand while paused and stops requesting frames once settled', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)
    expect(harness.frames.pending).toBe(0)
    const calls = harness.renderer.info.render.calls

    // A change draws exactly the frames it needs, then goes quiet again.
    harness.viewer.setXray(true)
    expect(harness.frames.pending).toBe(1)
    settle(harness.frames)
    expect(harness.renderer.info.render.calls).toBeGreaterThan(calls)
    expect(harness.frames.pending).toBe(0)
  })

  it('runs continuously only while playing', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)

    harness.viewer.play()
    const before = harness.renderer.info.render.calls
    for (let i = 0; i < 120; i++) {
      expect(harness.frames.pending).toBe(1)
      harness.frames.step(16)
    }
    expect(harness.renderer.info.render.calls - before).toBe(120)
    expect(harness.frames.pending).toBe(1)

    harness.viewer.pause()
    settle(harness.frames)
    expect(harness.frames.pending).toBe(0)
    const paused = harness.renderer.info.render.calls
    harness.frames.step(16)
    expect(harness.renderer.info.render.calls).toBe(paused)
  })

  it('advances the physiology only while playing, scaled by speed', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)
    const t0 = harness.viewer.vitals.time
    harness.frames.step(500)
    expect(harness.viewer.vitals.time).toBe(t0)

    harness.viewer.play()
    harness.frames.run(61, 16) // first frame only establishes the clock
    const normal = harness.viewer.vitals.time - t0
    expect(normal).toBeCloseTo(0.96, 2)

    harness.viewer.setSpeed(4)
    const t1 = harness.viewer.vitals.time
    harness.frames.run(60, 16)
    expect(harness.viewer.vitals.time - t1).toBeCloseTo(3.84, 2)
  })

  it('caps a long frame so a stalled tab resumes gently', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    harness.viewer.play()
    harness.frames.step(16)
    const t0 = harness.viewer.vitals.time
    harness.frames.step(5000)
    expect(harness.viewer.vitals.time - t0).toBeCloseTo(0.1, 5)
  })

  it('draws nothing and schedules nothing while the tab is hidden', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    harness.viewer.play()
    harness.frames.step(16)

    const hidden = vi.spyOn(document, 'hidden', 'get').mockReturnValue(true)
    const calls = harness.renderer.info.render.calls
    const time = harness.viewer.vitals.time
    harness.frames.step(16)
    expect(harness.frames.pending).toBe(0)
    expect(harness.renderer.info.render.calls).toBe(calls)
    expect(harness.viewer.vitals.time).toBe(time)

    hidden.mockReturnValue(false)
    document.dispatchEvent(new Event('visibilitychange'))
    expect(harness.frames.pending).toBe(1)
    harness.frames.step(16)
    expect(harness.renderer.info.render.calls).toBe(calls + 1)
  })

  it('autoplays once ready when asked to', async () => {
    const harness = track(mount({ reducedMotion: true, autoplay: true }))
    expect(harness.viewer.playing).toBe(false)
    await loadFixture(harness)
    expect(harness.viewer.playing).toBe(true)
  })

  it('clamps speed to 0.25..8 and reports playback changes', async () => {
    const harness = track(mount())
    const playback = vi.fn()
    harness.viewer.on('playback', playback)
    harness.viewer.setSpeed(20)
    expect(harness.viewer.speed).toBe(8)
    harness.viewer.setSpeed(0.01)
    expect(harness.viewer.speed).toBe(0.25)
    harness.viewer.play()
    harness.viewer.pause()
    expect(playback.mock.calls.map(([payload]) => payload)).toEqual([
      { playing: false, speed: 8 },
      { playing: false, speed: 0.25 },
      { playing: true, speed: 0.25 },
      { playing: false, speed: 0.25 },
    ])
  })
})

describe('LivingBodyViewer — physiology events and vitals', () => {
  it('forwards model events, with their keys and params, as they happen', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    const events: LivingEvent[] = []
    harness.viewer.on('event', (event) => events.push(event))

    harness.viewer.setScenario('stress')
    // Paused: the scenario change still reaches the host at once.
    expect(events.map((e) => e.key)).toEqual([
      'living.event.scenarioChanged',
      'living.event.nerve.sympathetic',
    ])
    expect(events[0]!.params).toEqual({ scenario: 'stress' })

    harness.viewer.setSpeed(8)
    harness.viewer.play()
    harness.frames.run(120, 50)
    const released = events.find((e) => e.key === 'living.event.adrenalineReleased')
    expect(released).toMatchObject({ organ: 'adrenal-glands', target: 'heart' })

    // …and the release has a picture: a hormone pulse is in flight.
    const pulses = findByName(harness.renderer.scene, 'living-hormone-pulses') as InstancedMesh
    expect(pulses).toBeInstanceOf(InstancedMesh)
  })

  it('emits vitals about four times a second while playing', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    const vitals: VitalsSnapshot[] = []
    harness.viewer.on('vitals', (v) => vitals.push(v))
    harness.viewer.play()
    harness.frames.run(126, 16) // ≈ 2 s
    expect(vitals.length).toBeGreaterThanOrEqual(Math.floor(2 / VITALS_INTERVAL_S) - 1)
    expect(vitals.length).toBeLessThanOrEqual(Math.ceil(2 / VITALS_INTERVAL_S) + 1)
    expect(vitals.at(-1)!.heartRate).toBeGreaterThan(60)
  })

  it('ignores unknown scenarios', async () => {
    const harness = track(mount())
    harness.viewer.setScenario('flying' as never)
    expect(harness.viewer.scenario).toBe('rest')
  })

  it('moves blood along the circulation while playing', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    harness.viewer.play()
    harness.frames.run(3, 16)
    const blood = findByName(harness.renderer.scene, 'living-blood-systemic') as InstancedMesh
    const read = (): number[] => Array.from(blood.instanceMatrix.array.slice(12, 15))
    const before = read()
    harness.frames.run(30, 16)
    expect(read()).not.toEqual(before)
    expect(blood.count).toBeGreaterThan(100)
  })

  it('beats the heart node in time with the model', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    harness.viewer.play()
    harness.frames.step(16)
    const heart = findByName(harness.renderer.scene, 'heart')!
    const scales = new Set<number>()
    for (let i = 0; i < 60; i++) {
      harness.frames.step(16)
      scales.add(Math.round(heart.scale.x * 1000))
    }
    expect(scales.size).toBeGreaterThan(5)
    // Reduced motion (the harness default) halves the 7 % squeeze.
    expect(Math.min(...scales)).toBeLessThan(975)
  })
})

describe('LivingBodyViewer — interaction', () => {
  it('selects an organ by clicking it and shows a named hover chip', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    await harness.viewer.focusOrgan('heart')
    settle(harness.frames)

    const selected = vi.fn()
    const hovered = vi.fn()
    harness.viewer.on('organ:selected', selected)
    harness.viewer.on('organ:hovered', hovered)

    firePointer(harness.canvas, 'pointermove', CENTRE)
    expect(hovered).toHaveBeenCalledWith({ slug: 'heart', name: 'Heart' })
    const chip = harness.container.querySelector<HTMLElement>('.living-body__hover-chip')
    expect(chip?.textContent).toBe('Heart')

    firePointer(harness.canvas, 'pointerdown', CENTRE)
    firePointer(harness.canvas, 'pointerup', CENTRE)
    expect(selected).toHaveBeenCalledWith({ slug: 'heart' })
  })

  it('lights only the selected organ, even where the GLB shared a material', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)
    harness.viewer.selectOrgan('heart')
    const heart = findByName(harness.renderer.scene, 'heart') as Mesh
    const stomach = findByName(harness.renderer.scene, 'stomach') as Mesh
    const heartMaterial = heart.material as MeshStandardMaterial
    const stomachMaterial = stomach.material as MeshStandardMaterial
    expect(heart.material).not.toBe(stomach.material)
    expect(heartMaterial.emissive.getHex()).not.toBe(0)
    expect(heartMaterial.emissiveIntensity).toBeGreaterThan(0.3)
    expect(stomachMaterial.emissive.getHex()).toBe(0)
  })

  it('emits organ:selected on change only, and clears on unknown slugs', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    const selected = vi.fn()
    harness.viewer.on('organ:selected', selected)
    harness.viewer.selectOrgan('heart')
    harness.viewer.selectOrgan('heart')
    harness.viewer.selectOrgan('nope')
    expect(selected.mock.calls).toEqual([[{ slug: 'heart' }], [{ slug: null }]])
  })

  it('X-ray brightens the skin rim and makes organs translucent', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    settle(harness.frames)
    const skin = findByName(harness.renderer.scene, 'skin__body') as Mesh
    const material = skin.material as ShaderMaterial
    expect(readUniform(material, 'uRimStrength')).toBeCloseTo(0.55)
    harness.viewer.setXray(true)
    expect(readUniform(material, 'uRimStrength')).toBeCloseTo(0.85)
    const liver = findByName(harness.renderer.scene, 'liver') as Mesh
    expect((liver.material as unknown as { opacity: number }).opacity).toBeCloseTo(
      XRAY_ORGAN_OPACITY,
    )
  })

  it('hiding the organs layer clears the selection', async () => {
    const harness = track(mount())
    await loadFixture(harness)
    harness.viewer.selectOrgan('liver')
    const selected = vi.fn()
    harness.viewer.on('organ:selected', selected)
    harness.viewer.setLayerVisible('organs', false)
    expect(selected).toHaveBeenCalledWith({ slug: null })
    expect(
      findByName(harness.renderer.scene ?? null, 'living-layer:organs')?.visible ?? false,
    ).toBe(false)
  })
})

describe('LivingBodyViewer — dispose', () => {
  it('frees every geometry and texture, the renderer, the canvas and pending frames', async () => {
    const live = liveRenderers.count
    const harness = mount({ reducedMotion: true })
    await loadFixture(harness)
    harness.viewer.setLayerVisible('muscles', true)
    await vi.waitFor(() =>
      expect(harness.loader.requests.some((u) => u.endsWith('muscles.glb'))).toBe(true),
    )
    await new Promise((resolve) => setTimeout(resolve, 5))
    harness.viewer.setScenario('eat')
    harness.viewer.play()
    harness.frames.run(30, 16)
    expect(harness.renderer.info.memory.geometries).toBeGreaterThan(10)
    expect(harness.renderer.info.memory.textures).toBeGreaterThan(0)

    const handler = vi.fn()
    harness.viewer.on('vitals', handler)
    harness.viewer.dispose()

    expect(harness.renderer.info.memory.geometries).toBe(0)
    expect(harness.renderer.info.memory.textures).toBe(0)
    expect(harness.renderer.disposed).toBe(true)
    expect(harness.renderer.contextLost).toBe(true)
    expect(liveRenderers.count).toBe(live)
    expect(harness.container.querySelector('canvas')).toBeNull()
    expect(harness.frames.pending).toBe(0)

    // Inert afterwards: no frames, no events, no throws.
    harness.viewer.play()
    harness.viewer.setScenario('run')
    harness.viewer.setLayerVisible('nerves', true)
    expect(harness.frames.pending).toBe(0)
    expect(handler).not.toHaveBeenCalled()
    harness.viewer.dispose()
  })

  it('discards a load that lands after dispose', async () => {
    const harness = mount()
    const pending = harness.viewer.load(createFixtureInput())
    harness.viewer.dispose()
    await pending
    await new Promise((resolve) => setTimeout(resolve, 5))
    expect(harness.renderer.info.memory.geometries).toBe(0)
  })
})

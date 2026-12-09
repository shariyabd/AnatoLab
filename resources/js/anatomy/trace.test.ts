import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Mesh, MeshStandardMaterial, Vector3, type Material } from 'three'
import { AnatomyViewer } from './AnatomyViewer'
import { PathTrace } from './trace'
import type { CameraState, OrganDto, TraceStep, ViewerOptions } from './types'
import { FakeWebGLRenderer, asRenderer } from './testing/fakeRenderer'
import {
  createFixtureLoader,
  createOrgan,
  createPerStructureFixtureModel,
  createPerStructureOrgan,
  type FixtureLoader,
} from './testing/fixtures'
import {
  createSizedContainer,
  restoreCanvasContext,
  sizeCanvas,
  stubPointerCapture,
  stubWebGLSupport,
} from './testing/dom'

/**
 * Handover 21, phase 2: the command primitives — multi-tone highlight,
 * framing, camera presets and state, and path tracing — against the real
 * viewer with a counting fake renderer.
 */

interface Harness {
  viewer: AnatomyViewer
  renderer: FakeWebGLRenderer
  container: HTMLElement
  loader: FixtureLoader
}

function mountViewer(
  options: ViewerOptions = { reducedMotion: true },
  loaderOptions: Parameters<typeof createFixtureLoader>[0] = {},
): Harness {
  const container = createSizedContainer(800, 600)
  const loader = createFixtureLoader(loaderOptions)
  let renderer: FakeWebGLRenderer | null = null
  const viewer = new AnatomyViewer(container, options, {
    createRenderer: (canvas) => {
      renderer = new FakeWebGLRenderer(canvas)
      return asRenderer(renderer)
    },
    createLoader: () => loader,
  })
  sizeCanvas(container.querySelector('canvas')!, 800, 600)
  return { viewer, renderer: renderer!, container, loader }
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

function traceInScene(harness: Harness): boolean {
  return harness.renderer.scene?.getObjectByName('trace') !== undefined
}

const HEART: OrganDto = createOrgan()
const [FRONT, BACK, TOP] = HEART.structures.map((structure) => structure.id) as [
  string,
  string,
  string,
]

describe('PathTrace', () => {
  it('maps progress to the node the pulse has reached', () => {
    const trace = new PathTrace(
      [new Vector3(0, 0, 0), new Vector3(1, 0, 0), new Vector3(2, 0, 0)],
      { color: '#ff0000' },
    )
    expect(trace.nodeCount).toBe(3)
    expect(trace.setProgress(0)).toBe(0)
    expect(trace.setProgress(0.6)).toBe(1)
    expect(trace.setProgress(1)).toBe(2)
    expect(trace.setProgress(Number.NaN)).toBe(0)
    trace.dispose()
  })

  it('has no pulse under reduced motion', () => {
    const trace = new PathTrace([new Vector3(0, 0, 0), new Vector3(1, 0, 0)], {
      color: '#ff0000',
      reducedMotion: true,
    })
    expect(trace.hasPulse).toBe(false)
    trace.dispose()
  })

  it('refuses a path of fewer than two points', () => {
    expect(() => new PathTrace([new Vector3()], { color: '#fff' })).toThrow()
  })
})

describe('AnatomyViewer — handover 21 primitives', () => {
  let harness: Harness | null = null

  beforeEach(() => {
    stubWebGLSupport()
    stubPointerCapture()
  })

  afterEach(() => {
    harness?.viewer.dispose()
    harness?.container.remove()
    harness = null
    restoreCanvasContext()
    document.body.replaceChildren()
  })

  describe('tracePath', () => {
    it('emits trace:step for every node, in order', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      const steps: TraceStep[] = []
      harness.viewer.on('trace:step', (step) => steps.push(step))

      await harness.viewer.tracePath([FRONT, TOP, BACK], { durationMs: 300 })

      expect(steps).toEqual([
        { index: 0, structureId: FRONT },
        { index: 1, structureId: TOP },
        { index: 2, structureId: BACK },
      ])
      expect(harness.viewer.hasTrace).toBe(true)
    })

    it('stops the render loop once the trace has finished', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      // Let the load's own fly-in settle first, so only the trace is measured.
      await sleep(1_200)
      await harness.viewer.tracePath([FRONT, TOP], { durationMs: 300 })

      // The settle window after the last tween, then nothing.
      await sleep(700)
      const before = harness.renderer.info.render.calls
      await sleep(250)
      expect(harness.renderer.info.render.calls).toBe(before)
      expect(traceInScene(harness)).toBe(true)
    })

    it('draws statically and emits every step at once under reduced motion', async () => {
      harness = mountViewer({ reducedMotion: true })
      await harness.viewer.loadOrgan(HEART)
      const steps: number[] = []
      harness.viewer.on('trace:step', ({ index }) => steps.push(index))

      await harness.viewer.tracePath([FRONT, TOP, BACK])

      expect(steps).toEqual([0, 1, 2])
      await vi.waitFor(() => expect(traceInScene(harness!)).toBe(true))
      const pulse = harness.renderer.scene!.getObjectByName('trace')!.children.length
      // Tube plus three nodes, and no pulse mesh.
      expect(pulse).toBe(4)
    })

    it('skips unknown ids and draws nothing with fewer than two left', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      await harness.viewer.tracePath([FRONT, 'not-on-this-organ'])

      expect(harness.viewer.hasTrace).toBe(false)
    })

    it('clearTrace cancels a running trace and frees its geometry', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      await vi.waitFor(() => expect(harness!.renderer.info.render.calls).toBeGreaterThan(0))
      const baseline = harness.renderer.info.memory.geometries

      const running = harness.viewer.tracePath([FRONT, TOP, BACK], { durationMs: 5_000 })
      await vi.waitFor(() => expect(traceInScene(harness!)).toBe(true))
      harness.viewer.clearTrace()
      await running

      expect(harness.viewer.hasTrace).toBe(false)
      expect(harness.renderer.info.memory.geometries).toBe(baseline)
    })

    it('works on a per-structure organ, through mesh centroids', async () => {
      harness = mountViewer(
        { reducedMotion: true },
        { createModel: createPerStructureFixtureModel },
      )
      const organ = createPerStructureOrgan()
      await harness.viewer.loadOrgan(organ)
      const ids = organ.structures.slice(0, 3).map((structure) => structure.id)
      const steps: string[] = []
      harness.viewer.on('trace:step', ({ structureId }) => steps.push(structureId))

      await harness.viewer.tracePath(ids)

      expect(steps).toEqual(ids)
    })

    it('is dropped with the organ', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      await harness.viewer.tracePath([FRONT, TOP])
      await harness.viewer.loadOrgan(createOrgan({ id: 'org_brain', modelUrl: '/brain.glb' }))
      expect(harness.viewer.hasTrace).toBe(false)
    })
  })

  describe('highlightStructures', () => {
    it('keeps two tones side by side and replaces within a tone', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      harness.viewer.highlightStructures([FRONT], 'primary')
      harness.viewer.highlightStructures([BACK, 'unknown'], 'secondary')
      expect([...harness.viewer.getHighlights()]).toEqual([
        [FRONT, 'primary'],
        [BACK, 'secondary'],
      ])

      harness.viewer.highlightStructures([TOP], 'primary')
      expect([...harness.viewer.getHighlights()]).toEqual([
        [BACK, 'secondary'],
        [TOP, 'primary'],
      ])

      harness.viewer.clearHighlights()
      expect(harness.viewer.getHighlights().size).toBe(0)
    })

    it('tints per-structure meshes on a clone and puts the shared material back', async () => {
      harness = mountViewer(
        { reducedMotion: true },
        { createModel: createPerStructureFixtureModel },
      )
      const organ = createPerStructureOrgan()
      await harness.viewer.loadOrgan(organ)
      const target = organ.structures[0]!
      const other = organ.structures[1]!
      const model = harness.loader.models[0]!
      const mesh = model.getObjectByName(target.modelObjectName!) as Mesh
      const otherMesh = model.getObjectByName(other.modelObjectName!) as Mesh
      const shared = mesh.material as Material

      harness.viewer.highlightStructures([target.id], 'secondary')

      expect(mesh.material).not.toBe(shared)
      expect(otherMesh.material).toBe(shared)
      expect((shared as MeshStandardMaterial).emissive.getHex()).toBe(0)

      harness.viewer.clearHighlights()
      expect(mesh.material).toBe(shared)
    })
  })

  describe('camera', () => {
    it('round-trips the camera state', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      const state: CameraState = { position: [1, 2, 5], target: [0, 0.5, 0], zoom: 1.5 }

      await harness.viewer.setCameraState(state)
      const read = harness.viewer.getCameraState()

      read.position.forEach((value, i) => expect(value).toBeCloseTo(state.position[i]!))
      read.target.forEach((value, i) => expect(value).toBeCloseTo(state.target[i]!))
      expect(read.zoom).toBeCloseTo(1.5)
    })

    it('refuses a state with non-finite numbers', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      const before = harness.viewer.getCameraState()

      await harness.viewer.setCameraState({
        position: [Number.NaN, 0, 0],
        target: [0, 0, 0],
        zoom: 1,
      })

      expect(harness.viewer.getCameraState()).toEqual(before)
    })

    it('orbits to presets deterministically, keeping the distance', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      await harness.viewer.setCameraState({ position: [0, 0, 6], target: [0, 0, 0], zoom: 1 })

      await harness.viewer.orbitTo({ preset: 'left' })
      const first = harness.viewer.getCameraState().position
      await harness.viewer.orbitTo({ preset: 'posterior' })
      await harness.viewer.orbitTo({ preset: 'left' })
      const second = harness.viewer.getCameraState().position

      second.forEach((value, i) => expect(value).toBeCloseTo(first[i]!))
      expect(first[0]).toBeCloseTo(6)
      expect(Math.hypot(...first)).toBeCloseTo(6)
    })

    it('clamps rotate angles', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      await harness.viewer.setCameraState({ position: [0, 0, 6], target: [0, 0, 0], zoom: 1 })

      await harness.viewer.orbitTo({ yaw: 0, pitch: 400 })

      const [, y] = harness.viewer.getCameraState().position
      expect(y).toBeCloseTo(6 * Math.sin((80 * Math.PI) / 180))
    })

    it('tweens an orbit and resolves when it arrives', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      await harness.viewer.setCameraState({ position: [0, 0, 6], target: [0, 0, 0], zoom: 1 })

      await harness.viewer.orbitTo({ preset: 'right' })

      const [x, , z] = harness.viewer.getCameraState().position
      expect(x).toBeCloseTo(-6, 3)
      expect(z).toBeCloseTo(0, 3)
    })

    it('frames several structures at once', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      await harness.viewer.frameStructures([FRONT, TOP])

      const { target } = harness.viewer.getCameraState()
      expect(target[1]).toBeGreaterThan(0)
      expect(target[2]).toBeGreaterThan(0)
    })
  })

  it('lists the guided tour as an animation', () => {
    harness = mountViewer()
    expect(harness.viewer.listAnimations()).toEqual(['tour'])
  })
})

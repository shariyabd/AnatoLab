import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  Group,
  Mesh,
  MeshBasicMaterial,
  MeshStandardMaterial,
  SphereGeometry,
  type Material,
  type Object3D,
  type Plane,
  type Texture,
} from 'three'
import { AnatomyViewer } from './AnatomyViewer'
import type { CapabilityDegraded, OrganDto, ViewState, ViewerOptions } from './types'
import { FakeWebGLRenderer, asRenderer } from './testing/fakeRenderer'
import {
  FIXTURE_RADIUS,
  createFixtureLoader,
  createFixtureModel,
  createOrgan,
  createPerStructureFixtureModel,
  createPerStructureOrgan,
  type FixtureLoader,
} from './testing/fixtures'
import {
  createSizedContainer,
  firePointer,
  restoreCanvasContext,
  sizeCanvas,
  stubPointerCapture,
  stubWebGLSupport,
} from './testing/dom'

/**
 * Handover 18 lane W1-VIEWER: the organ-switch state leaks, the crossfade and
 * camera fixes, and the C5 additions (labels, hide/show, normalised section,
 * `view:changed`, awaitable focus).
 */

const WIDTH = 800
const HEIGHT = 600

interface Harness {
  viewer: AnatomyViewer
  renderer: FakeWebGLRenderer
  container: HTMLElement
  canvas: HTMLCanvasElement
  loader: FixtureLoader
}

type TestMaterial = Material & {
  opacity: number
  transparent: boolean
  depthWrite: boolean
  clippingPlanes: Plane[] | null
  map?: Texture | null
}

function mountViewer(
  options: ViewerOptions = { reducedMotion: true },
  loaderOptions: Parameters<typeof createFixtureLoader>[0] = {},
): Harness {
  const container = createSizedContainer(WIDTH, HEIGHT)
  const loader = createFixtureLoader(loaderOptions)
  let renderer: FakeWebGLRenderer | null = null

  const viewer = new AnatomyViewer(container, options, {
    createRenderer: (canvas) => {
      renderer = new FakeWebGLRenderer(canvas)
      return asRenderer(renderer)
    },
    createLoader: () => loader,
  })

  const canvas = container.querySelector('canvas')!
  sizeCanvas(canvas, WIDTH, HEIGHT)

  return { viewer, renderer: renderer!, container, canvas, loader }
}

const HEART = createOrgan()
const BRAIN = createOrgan({
  id: 'org_brain',
  slug: 'brain',
  modelUrl: '/models/brain.glb',
})

/** The single material on the n-th model the loader handed out. */
function materialAt(harness: Harness, index: number): TestMaterial {
  const model = harness.loader.models.at(index)
  if (model === undefined) throw new Error(`No model at ${String(index)}.`)
  return (model.children[0] as Mesh).material as TestMaterial
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

async function nextFrame(renderer: FakeWebGLRenderer): Promise<void> {
  const before = renderer.info.render.calls
  await vi.waitFor(() => expect(renderer.info.render.calls).toBeGreaterThan(before))
}

async function settle(renderer: FakeWebGLRenderer): Promise<number> {
  await sleep(600)
  return renderer.info.render.calls
}

function cameraDistance(harness: Harness): number {
  const camera = harness.renderer.camera
  if (camera === null) throw new Error('Nothing has been drawn yet.')
  return camera.position.length()
}

function contactShadow(harness: Harness): MeshBasicMaterial {
  const scene = harness.renderer.scene
  if (scene === null) throw new Error('Nothing has been drawn yet.')
  const shadow = scene.getObjectByName('contact-shadow') as Mesh | undefined
  if (shadow === undefined) throw new Error('No contact shadow in the scene.')
  return shadow.material as MeshBasicMaterial
}

function isInScene(object: Object3D, harness: Harness): boolean {
  let current: Object3D | null = object
  while (current !== null) {
    if (current === harness.renderer.scene) return true
    current = current.parent
  }
  return false
}

const FRONT = HEART.structures[0]!.id
const BACK = HEART.structures[1]!.id
const TOP = HEART.structures[2]!.id

describe('AnatomyViewer — wave 10', () => {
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

  describe('organ switch does not leak view state', () => {
    it('re-applies an active section to the next organ', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setCrossSection(true)

      await harness.viewer.loadOrgan(BRAIN)

      expect(materialAt(harness, 1).clippingPlanes).toHaveLength(1)
    })

    it('does not bring a returning organ back cut when the section is off', async () => {
      // Section on over the heart, switch away, turn it off, come back: the
      // heart's cached material used to keep its stale clipping plane.
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setCrossSection(true)
      await harness.viewer.loadOrgan(BRAIN)
      harness.viewer.setCrossSection(false)

      await harness.viewer.loadOrgan(HEART)

      expect(harness.loader.models).toHaveLength(2)
      expect(materialAt(harness, 0).clippingPlanes).toBeNull()
    })

    it('restores the contact shadow an isolation dimmed', async () => {
      stubWebGLSupport({ twoD: true })
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      await nextFrame(harness.renderer)

      harness.viewer.isolateStructure(FRONT)
      expect(contactShadow(harness).opacity).toBeCloseTo(0.9 * 0.25, 5)

      await harness.viewer.loadOrgan(BRAIN)
      expect(contactShadow(harness).opacity).toBeCloseTo(0.9, 5)
    })

    it('does not leave a cached organ faded under reduced motion', async () => {
      harness = mountViewer({ reducedMotion: true })
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.isolateStructure(FRONT)
      expect(materialAt(harness, 0).opacity).toBeCloseTo(0.35, 5)

      await harness.viewer.loadOrgan(BRAIN)
      expect(materialAt(harness, 0).opacity).toBe(1)

      // And coming back does not take the faded state as the new baseline:
      // an isolate-and-release on the returning organ lands on 1, not 0.35.
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.isolateStructure(FRONT)
      harness.viewer.isolateStructure(null)
      expect(materialAt(harness, 0).opacity).toBe(1)
      expect(materialAt(harness, 0).transparent).toBe(false)
    })

    it("restores the model's own transparent and depthWrite after a crossfade", async () => {
      // A material authored transparent used to come back forced opaque.
      const createModel = (): Group => {
        const material = new MeshStandardMaterial({
          transparent: true,
          opacity: 1,
        })
        material.depthWrite = false
        const root = new Group()
        root.add(new Mesh(new SphereGeometry(1, 12, 8), material))
        return root
      }
      harness = mountViewer({ reducedMotion: false }, { createModel })
      await harness.viewer.loadOrgan(HEART)

      await harness.viewer.loadOrgan(BRAIN)

      const outgoing = materialAt(harness, 0)
      expect(outgoing.opacity).toBe(1)
      expect(outgoing.transparent).toBe(true)
      expect(outgoing.depthWrite).toBe(false)
    })

    it('restores an opaque organ exactly after a crossfade from isolation', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.isolateStructure(FRONT)

      await harness.viewer.loadOrgan(BRAIN)

      const outgoing = materialAt(harness, 0)
      expect(outgoing.opacity).toBe(1)
      expect(outgoing.transparent).toBe(false)
      expect(outgoing.depthWrite).toBe(true)
    })

    it('keeps an organ on stage when it is revisited mid-crossfade', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)

      const leaving = harness.viewer.loadOrgan(BRAIN)
      await sleep(40)
      await harness.viewer.loadOrgan(HEART)
      await leaving
      await sleep(450)
      await nextFrame(harness.renderer)

      const heart = harness.loader.models[0]!
      expect(isInScene(heart, harness)).toBe(true)
      expect(materialAt(harness, 0).opacity).toBe(1)
      expect(isInScene(harness.loader.models[1]!, harness)).toBe(false)
    })

    it('forgets hidden structures on a new organ', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setStructureVisible(FRONT, false)
      expect(harness.viewer.getHiddenStructures()).toEqual([FRONT])

      await harness.viewer.loadOrgan(BRAIN)

      expect(harness.viewer.getHiddenStructures()).toEqual([])
    })

    it('re-announces a section caveat that still applies to the new organ', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setCrossSection(true)
      const degraded: CapabilityDegraded[] = []
      harness.viewer.on('capability:degraded', (payload) => degraded.push(payload))

      await harness.viewer.loadOrgan(BRAIN)

      expect(degraded.map((entry) => entry.capability)).toEqual(['crossSection'])
    })
  })

  describe('camera', () => {
    it('resolves focusStructure once the camera has arrived', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      await sleep(750)

      const started = performance.now()
      await harness.viewer.focusStructure(TOP)

      expect(performance.now() - started).toBeGreaterThan(500)
      await nextFrame(harness.renderer)
      const at = harness.viewer.getStructureScreenPosition(TOP)!
      expect(Math.abs(at.x - WIDTH / 2)).toBeLessThan(WIDTH / 8)
      expect(Math.abs(at.y - HEIGHT / 2)).toBeLessThan(HEIGHT / 8)
    })

    it('resolves an interrupted focus rather than leaving it hanging', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)

      const first = harness.viewer.focusStructure(TOP)
      const second = harness.viewer.focusStructure(FRONT)

      await expect(Promise.all([first, second])).resolves.toBeDefined()
    })

    it('resolves immediately for an unknown id', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      await expect(harness.viewer.focusStructure('str_missing')).resolves.toBeUndefined()
    })

    it('eases a zoom step instead of jumping', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      await sleep(750)
      await nextFrame(harness.renderer)
      const before = cameraDistance(harness)

      harness.viewer.zoom(1)
      await nextFrame(harness.renderer)
      expect(cameraDistance(harness)).toBeGreaterThan(before * 0.8 + 0.01)

      await sleep(400)
      await nextFrame(harness.renderer)
      expect(cameraDistance(harness)).toBeCloseTo(before * 0.8, 1)
    })

    it('compounds quick zoom presses from where the last one is heading', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      await sleep(750)
      await nextFrame(harness.renderer)
      const before = cameraDistance(harness)

      harness.viewer.zoom(1)
      harness.viewer.zoom(1)
      await sleep(400)
      await nextFrame(harness.renderer)

      expect(cameraDistance(harness)).toBeCloseTo(before * 0.64, 1)
    })

    it('zooms instantly under reduced motion', async () => {
      harness = mountViewer({ reducedMotion: true })
      await harness.viewer.loadOrgan(HEART)
      await nextFrame(harness.renderer)
      const before = cameraDistance(harness)

      harness.viewer.zoom(-1)
      await nextFrame(harness.renderer)

      expect(cameraDistance(harness)).toBeCloseTo(before * 1.25, 3)
    })
  })

  describe('render quality', () => {
    it("gives every texture the renderer's anisotropy limit", async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      expect(materialAt(harness, 0).map?.anisotropy).toBe(8)
    })
  })

  describe('cross-section', () => {
    it('takes a normalised offset against the organ bounds', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      harness.viewer.setCrossSection(true, { axis: 'z', offset: 0.5 })

      const plane = materialAt(harness, 0).clippingPlanes![0]!
      expect(plane.normal.z).toBe(-1)
      expect(plane.constant).toBeCloseTo(0.5 * FIXTURE_RADIUS, 2)
    })

    it('keeps the original (enabled, axis, offset) signature in pivot space', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      const views: ViewState[] = []
      harness.viewer.on('view:changed', (view) => views.push(view))

      harness.viewer.setCrossSection(true, 'y', 0.2)

      const plane = materialAt(harness, 0).clippingPlanes![0]!
      expect(plane.normal.y).toBe(-1)
      expect(plane.constant).toBeCloseTo(0.2, 5)
      expect(views.at(-1)!.section).toMatchObject({ enabled: true, axis: 'y' })
      expect(views.at(-1)!.section.offset).toBeCloseTo(0.2 / FIXTURE_RADIUS, 2)
    })

    it('moves the offset without restating the axis', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      harness.viewer.setCrossSection(true, { axis: 'y' })
      harness.viewer.setCrossSection(true, { offset: -1 })

      const plane = materialAt(harness, 0).clippingPlanes![0]!
      expect(plane.normal.y).toBe(-1)
      expect(plane.constant).toBeCloseTo(-FIXTURE_RADIUS, 2)
    })

    it('hides dots on the clipped side of the plane, and brings them back', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      const at = harness.viewer.getStructureScreenPosition(FRONT)!
      expect(at.visible).toBe(true)

      // Axis z at offset 0 keeps z <= 0, so the front (+z) marker is cut away.
      harness.viewer.setCrossSection(true, { axis: 'z', offset: 0 })
      expect(harness.viewer.getStructureScreenPosition(FRONT)!.visible).toBe(false)

      const picked = vi.fn()
      harness.viewer.on('structure:picked', picked)
      firePointer(harness.canvas, 'pointerdown', at)
      firePointer(harness.canvas, 'pointerup', at)
      expect(picked).not.toHaveBeenCalled()

      harness.viewer.setCrossSection(false)
      await nextFrame(harness.renderer)
      expect(harness.viewer.getStructureScreenPosition(FRONT)!.visible).toBe(true)
    })
  })

  describe('structure visibility', () => {
    it('hides a dot from sight and from picking, and shows it again', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      const at = harness.viewer.getStructureScreenPosition(FRONT)!

      harness.viewer.setStructureVisible(FRONT, false)

      expect(harness.viewer.getHiddenStructures()).toEqual([FRONT])
      expect(harness.viewer.getStructureScreenPosition(FRONT)!.visible).toBe(false)
      const picked = vi.fn()
      harness.viewer.on('structure:picked', picked)
      firePointer(harness.canvas, 'pointerdown', at)
      firePointer(harness.canvas, 'pointerup', at)
      expect(picked).not.toHaveBeenCalled()

      harness.viewer.setStructureVisible(FRONT, true)
      await nextFrame(harness.renderer)
      expect(harness.viewer.getHiddenStructures()).toEqual([])
      expect(harness.viewer.getStructureScreenPosition(FRONT)!.visible).toBe(true)
    })

    it('ignores an id that is not on this organ', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)

      harness.viewer.setStructureVisible('str_missing', false)

      expect(harness.viewer.getHiddenStructures()).toEqual([])
    })

    it("hides a per-structure organ's mesh node too", async () => {
      harness = mountViewer(
        { reducedMotion: true },
        { createModel: createPerStructureFixtureModel },
      )
      const organ = createPerStructureOrgan()
      await harness.viewer.loadOrgan(organ)
      const target = organ.structures[0]!

      harness.viewer.setStructureVisible(target.id, false)

      const node = harness.loader.models[0]!.getObjectByName(target.modelObjectName!)!
      expect(node.visible).toBe(false)

      harness.viewer.setStructureVisible(target.id, true)
      expect(node.visible).toBe(true)
    })
  })

  describe('labels', () => {
    function overlay(): HTMLElement {
      const element = harness!.container.querySelector<HTMLElement>('.anatomy-viewer__labels')
      if (element === null) throw new Error('No label overlay.')
      return element
    }

    function chipFor(id: string): HTMLElement {
      const chip = overlay().querySelector<HTMLElement>(`[data-structure-id="${id}"]`)
      if (chip === null) throw new Error(`No chip for ${id}.`)
      return chip
    }

    it('is off by default and shows one chip and leader per structure when on', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      expect(overlay().hidden).toBe(true)

      harness.viewer.setLabelsVisible(true)
      await nextFrame(harness.renderer)

      expect(overlay().hidden).toBe(false)
      expect(overlay().querySelectorAll('.anatomy-viewer__label')).toHaveLength(3)
      expect(overlay().querySelectorAll('line')).toHaveLength(3)
      expect(chipFor(FRONT).textContent).toBe('Left ventricle')
      expect(chipFor(FRONT).getAttribute('aria-hidden')).toBeNull()
      expect(overlay().getAttribute('aria-hidden')).toBe('true')
    })

    it('fades chips with the same occlusion test as the dots', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setLabelsVisible(true)
      await nextFrame(harness.renderer)

      expect(chipFor(FRONT).style.visibility).toBe('visible')
      expect(Number(chipFor(FRONT).style.opacity)).toBeGreaterThan(0.9)
      expect(chipFor(FRONT).style.transform).toMatch(/translate3d\(/)
      // The back marker faces away from the camera.
      expect(chipFor(BACK).style.visibility).toBe('hidden')
    })

    it('hides the chip of a hidden structure', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setLabelsVisible(true)
      harness.viewer.setStructureVisible(FRONT, false)
      await nextFrame(harness.renderer)

      expect(chipFor(FRONT).style.visibility).toBe('hidden')
    })

    it('marks the selected structure', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setLabelsVisible(true)

      harness.viewer.selectStructure(TOP)

      expect(chipFor(TOP).classList.contains('is-selected')).toBe(true)
      expect(chipFor(FRONT).classList.contains('is-selected')).toBe(false)
    })

    it('keeps two neighbouring chips from overlapping', async () => {
      harness = mountViewer()
      const crowded: OrganDto = createOrgan({
        structures: [
          HEART.structures[0]!,
          { ...HEART.structures[0]!, id: 'str_next_door', name: 'Next door' },
        ],
      })
      await harness.viewer.loadOrgan(crowded)
      harness.viewer.setLabelsVisible(true)
      await nextFrame(harness.renderer)

      const y = (id: string): number =>
        Number(/translate3d\([-\d.]+px, ([-\d.]+)px/.exec(chipFor(id).style.transform)![1])
      expect(Math.abs(y(FRONT) - y('str_next_door'))).toBeGreaterThanOrEqual(22)
    })

    it('rebuilds chips for the next organ and removes them on dispose', async () => {
      harness = mountViewer()
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setLabelsVisible(true)

      await harness.viewer.loadOrgan(createOrgan({ ...BRAIN, structures: [HEART.structures[2]!] }))
      expect(overlay().querySelectorAll('.anatomy-viewer__label')).toHaveLength(1)
      expect(overlay().hidden).toBe(false)

      harness.viewer.dispose()
      expect(harness.container.querySelector('.anatomy-viewer__labels')).toBeNull()
    })
  })

  describe('view:changed', () => {
    it('reports layer, labels, section and auto-rotate — once per real change', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      const views: ViewState[] = []
      harness.viewer.on('view:changed', (view) => views.push(view))

      harness.viewer.setLayer('section')
      harness.viewer.setLayer('section')
      harness.viewer.setLabelsVisible(true)
      harness.viewer.setAutoRotate(true)
      harness.viewer.setLayer('solid')

      expect(views).toEqual([
        {
          layer: 'section',
          labels: false,
          section: { enabled: true, axis: 'x', offset: 0 },
          autoRotate: false,
        },
        {
          layer: 'section',
          labels: true,
          section: { enabled: true, axis: 'x', offset: 0 },
          autoRotate: false,
        },
        {
          layer: 'section',
          labels: true,
          section: { enabled: true, axis: 'x', offset: 0 },
          autoRotate: true,
        },
        {
          layer: 'solid',
          labels: true,
          section: { enabled: false, axis: 'x', offset: 0 },
          autoRotate: true,
        },
      ])
    })

    it('reports auto-rotate as refused under reduced motion', async () => {
      harness = mountViewer({ reducedMotion: true })
      await harness.viewer.loadOrgan(HEART)
      const views: ViewState[] = []
      harness.viewer.on('view:changed', (view) => views.push(view))

      harness.viewer.setAutoRotate(true)

      expect(views).toHaveLength(1)
      expect(views[0]!.autoRotate).toBe(false)
    })
  })

  describe('render-on-demand', () => {
    it('draws nothing while idle, even with labels and a section on', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.setLabelsVisible(true)
      harness.viewer.setCrossSection(true, { axis: 'y', offset: 0.3 })
      harness.viewer.selectStructure(FRONT)
      await nextFrame(harness.renderer)

      // The load's 700 ms fly-in plus the damping settle window, then quiet.
      await sleep(700)
      const settled = await settle(harness.renderer)
      await sleep(250)

      expect(harness.renderer.info.render.calls).toBe(settled)
    })

    it('settles after a zoom and after a crossfade', async () => {
      harness = mountViewer({ reducedMotion: false })
      await harness.viewer.loadOrgan(HEART)
      harness.viewer.zoom(1)
      await harness.viewer.loadOrgan(BRAIN)

      await sleep(700)
      const settled = await settle(harness.renderer)
      await sleep(250)

      expect(harness.renderer.info.render.calls).toBe(settled)
    })
  })
})

describe('the fixture model', () => {
  it('carries a colour map, so the anisotropy assertion has something to read', () => {
    const material = (createFixtureModel().children[0] as Mesh).material as MeshStandardMaterial
    expect(material.map).not.toBeNull()
  })
})

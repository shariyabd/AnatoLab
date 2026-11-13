import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  ACESFilmicToneMapping,
  Mesh,
  SRGBColorSpace,
  ShaderMaterial,
  Vector3,
  type Camera,
  type MeshStandardMaterial,
  type Object3D,
} from 'three'
import { BodyAtlasViewer, FADED_OPACITY, XRAY_ORGAN_OPACITY } from './BodyAtlasViewer'
import { LAYER_OBJECT_PREFIX, MODEL_OBJECT_PREFIX } from './BodyAtlasViewer'
import { BODY_SHELL_NAME } from './bodyShell'
import { readSkinUniform } from './layers'
import type { AtlasBodyDto, AtlasLayerKey, BodyAtlasOptions } from './types'
import { FIT_SIZE } from '../constants'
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
  FEMUR_AT,
  HEART,
  HEART_AT,
  SKULL_AT,
  STOMACH_AT,
  createAtlasLoader,
  createFixtureBody,
  layer,
  organDto,
  type AtlasFixtureLoader,
} from './testing/fixtures'

const WIDTH = 800
const HEIGHT = 600
const CORNER = { x: 4, y: 4 }

interface Harness {
  viewer: BodyAtlasViewer
  renderer: FakeWebGLRenderer
  container: HTMLElement
  canvas: HTMLCanvasElement
  loader: AtlasFixtureLoader
}

function mountAtlas(
  options: BodyAtlasOptions = { reducedMotion: true },
  loader = createAtlasLoader(),
): Harness {
  const container = createSizedContainer(WIDTH, HEIGHT)
  let renderer: FakeWebGLRenderer | null = null

  const viewer = new BodyAtlasViewer(container, options, {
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

async function nextFrame(renderer: FakeWebGLRenderer): Promise<void> {
  const before = renderer.info.render.calls
  await vi.waitFor(() => expect(renderer.info.render.calls).toBeGreaterThan(before))
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

async function drawnScene(harness: Harness): Promise<Object3D> {
  await vi.waitFor(() => expect(harness.renderer.scene).not.toBeNull())
  return harness.renderer.scene!
}

async function part(harness: Harness, name: string): Promise<Object3D> {
  const scene = await drawnScene(harness)
  const object = scene.getObjectByName(name)
  expect(object, name).toBeDefined()
  return object!
}

async function partMaterial(harness: Harness, name: string): Promise<MeshStandardMaterial> {
  const object = await part(harness, name)
  let material: MeshStandardMaterial | null = null
  object.traverse((child) => {
    if (child instanceof Mesh && material === null)
      material = child.material as MeshStandardMaterial
  })
  expect(material).not.toBeNull()
  return material!
}

async function skinMaterial(harness: Harness): Promise<ShaderMaterial> {
  const skin = (await part(harness, 'skin__whole-body')) as Mesh
  expect(skin.material).toBeInstanceOf(ShaderMaterial)
  return skin.material as ShaderMaterial
}

/** Where an atlas-space point lands on the canvas, through the last drawn camera. */
async function screenOf(
  harness: Harness,
  at: readonly number[],
): Promise<{ x: number; y: number }> {
  await nextFrame(harness.renderer)
  const camera = harness.renderer.camera as Camera
  camera.updateMatrixWorld()
  const ndc = new Vector3(at[0], at[1], at[2]).project(camera)
  return { x: ((ndc.x + 1) / 2) * WIDTH, y: ((1 - ndc.y) / 2) * HEIGHT }
}

async function click(harness: Harness, at: { x: number; y: number }): Promise<void> {
  firePointer(harness.canvas, 'pointerdown', at)
  firePointer(harness.canvas, 'pointerup', at)
}

function isShown(object: Object3D): boolean {
  let node: Object3D | null = object
  while (node !== null) {
    if (!node.visible) return false
    node = node.parent
  }
  return true
}

describe('BodyAtlasViewer', () => {
  let harness: Harness | null = null

  beforeEach(() => {
    liveRenderers.count = 0
    stubWebGLSupport()
    stubPointerCapture()
  })

  afterEach(() => {
    harness?.viewer.dispose()
    harness?.container.remove()
    harness = null
    restoreCanvasContext()
    vi.unstubAllGlobals()
    document.body.replaceChildren()
  })

  describe('loading', () => {
    it('loads the visible layers only, reports progress, then ready', async () => {
      harness = mountAtlas()
      const progress = vi.fn()
      const ready = vi.fn()
      harness.viewer.on('load:progress', progress)
      harness.viewer.on('ready', ready)

      await harness.viewer.loadBody(createFixtureBody())

      expect(harness.loader.requests).toEqual([
        '/body/skin.glb',
        '/body/skeleton.glb',
        '/body/organs.glb',
      ])
      expect(ready).toHaveBeenCalledOnce()
      expect(ready).toHaveBeenCalledWith({ loaded: 3, failed: 0 })
      expect(progress.mock.calls.at(-1)![0]).toEqual({ loaded: 3, total: 3, fraction: 1 })
      expect(harness.viewer.layerStatus('nerves')).toBe('idle')
      expect(harness.viewer.isLayerVisible('nerves')).toBe(false)
    })

    it('draws the layers in atlas space as they are, with the skin as a shader', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      const scene = await drawnScene(harness)
      expect(scene.getObjectByName(`${LAYER_OBJECT_PREFIX}organs`)).toBeDefined()
      const heart = await part(harness, 'heart')
      const centre = new Vector3()
      heart.children[0]!.getWorldPosition(centre)
      expect(centre.toArray()).toEqual([...HEART_AT])
      expect(harness.renderer.outputColorSpace).toBe(SRGBColorSpace)
      expect(harness.renderer.toneMapping).toBe(ACESFilmicToneMapping)
      expect((await skinMaterial(harness)).transparent).toBe(true)
      // The real skin loaded, so the procedural stand-in is not there.
      expect(scene.getObjectByName(BODY_SHELL_NAME)).toBeUndefined()
    })

    it('reports a failed layer, keeps the rest, and puts the body shell in for a failed skin', async () => {
      harness = mountAtlas()
      const failed = vi.fn()
      const ready = vi.fn()
      harness.viewer.on('load:failed', failed)
      harness.viewer.on('ready', ready)

      await harness.viewer.loadBody(
        createFixtureBody({
          layers: [
            layer('skin', { url: '/body/missing-skin.glb' }),
            layer('skeleton'),
            layer('organs'),
          ],
        }),
      )

      expect(failed).toHaveBeenCalledWith(
        expect.objectContaining({ reason: 'model-not-found', layer: 'skin', slug: null }),
      )
      expect(ready).toHaveBeenCalledWith({ loaded: 2, failed: 1 })
      const scene = await drawnScene(harness)
      expect(scene.getObjectByName(BODY_SHELL_NAME)).toBeDefined()
      expect(harness.viewer.layerStatus('skin')).toBe('failed')
    })

    it('places an organ the manifest does not know from its own model', async () => {
      harness = mountAtlas()
      const eye = organDto('eye', 'sensory', [], {
        source: {
          kind: 'model',
          url: '/models/eye.glb',
          placement: { position: [0.3, 4.3, 0.4], size: 0.25, rotation: [0, 0, 0], mirror: true },
        },
      })

      await harness.viewer.loadBody(createFixtureBody({ organs: [eye] }))

      expect(harness.loader.requests).toContain('/models/eye.glb')
      const primary = await part(harness, `${MODEL_OBJECT_PREFIX}eye`)
      const mirror = await part(harness, `${MODEL_OBJECT_PREFIX}eye:mirror`)
      expect(primary.position.toArray()).toEqual([0.3, 4.3, 0.4])
      expect(primary.scale.x).toBeCloseTo(0.25 / FIT_SIZE)
      expect(mirror.position.x).toBeCloseTo(-0.3)
      expect(mirror.scale.x).toBeCloseTo(-0.25 / FIT_SIZE)
    })

    it('replaces the whole body on a second loadBody', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.selectOrgan('heart')
      await harness.viewer.loadBody(createFixtureBody({ organs: [HEART] }))

      const scene = await drawnScene(harness)
      expect(scene.getObjectsByProperty('name', `${LAYER_OBJECT_PREFIX}organs`)).toHaveLength(1)
      harness.viewer.selectOrgan('stomach')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)
      harness.viewer.selectOrgan('stomach')
      expect(selected).not.toHaveBeenCalled()
    })
  })

  describe('WebGL unavailable', () => {
    it('emits load:failed with webgl-unavailable and never throws', async () => {
      stubWebGLUnavailable()
      const container = createSizedContainer()
      const viewer = new BodyAtlasViewer(container)
      const failed = vi.fn()
      viewer.on('load:failed', failed)

      await Promise.resolve()
      expect(failed).toHaveBeenCalledWith(
        expect.objectContaining({ reason: 'webgl-unavailable', layer: null, slug: null }),
      )
      expect(container.querySelector('canvas')).toBeNull()
      await expect(viewer.loadBody(createFixtureBody())).resolves.toBeUndefined()
      viewer.dispose()
      container.remove()
    })

    it('treats a renderer that throws on creation the same way', async () => {
      const container = createSizedContainer()
      const viewer = new BodyAtlasViewer(
        container,
        {},
        {
          createRenderer: () => {
            throw new Error('context cap')
          },
        },
      )
      const failed = vi.fn()
      viewer.on('load:failed', failed)
      await Promise.resolve()
      expect(failed).toHaveBeenCalledWith(expect.objectContaining({ reason: 'webgl-unavailable' }))
      viewer.dispose()
      container.remove()
    })
  })

  describe('layers', () => {
    it('downloads a hidden layer on its first show and reports each step', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const changed = vi.fn()
      harness.viewer.on('layer:changed', changed)

      await expect(harness.viewer.setLayerVisible('nerves', true)).resolves.toBe(true)

      expect(harness.loader.requests).toContain('/body/nerves.glb')
      expect(changed.mock.calls.map(([payload]) => payload)).toEqual([
        { key: 'nerves', visible: true, status: 'idle' },
        { key: 'nerves', visible: true, status: 'loading' },
        { key: 'nerves', visible: true, status: 'loaded' },
      ])
      expect(isShown(await part(harness, 'nerves__spinal-cord'))).toBe(true)

      await harness.viewer.setLayerVisible('nerves', false)
      await harness.viewer.setLayerVisible('nerves', true)
      expect(harness.loader.requests.filter((url) => url.includes('nerves'))).toHaveLength(1)
    })

    it('shows the layer of an organ selected while its layer is hidden', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      harness.viewer.selectOrgan('spinal-cord')
      expect(harness.viewer.isLayerVisible('nerves')).toBe(true)
      await vi.waitFor(() => expect(harness!.viewer.layerStatus('nerves')).toBe('loaded'))
      const material = await partMaterial(harness, 'nerves__spinal-cord')
      expect(material.emissiveIntensity).toBeCloseTo(0.4)
    })

    it('deselects an organ when its only layer is hidden', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.selectOrgan('skull')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      await harness.viewer.setLayerVisible('skeleton', false)
      expect(selected).toHaveBeenCalledWith({ slug: null })
      expect(isShown(await part(harness, 'skeleton__skull'))).toBe(false)
    })

    it('hides a part the organs layer also draws while the organs layer is on', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      const hyoid = await part(harness, 'skeleton__hyoid')
      expect(hyoid.visible).toBe(false)
      await harness.viewer.setLayerVisible('organs', false)
      expect(hyoid.visible).toBe(true)
    })
  })

  describe('sex', () => {
    it('shows the male set by default and swaps sets, refusing the hidden one', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      expect((await part(harness, 'uterus')).visible).toBe(false)
      expect((await part(harness, 'testes')).visible).toBe(true)
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)
      harness.viewer.selectOrgan('uterus')
      expect(selected).not.toHaveBeenCalled()

      harness.viewer.selectOrgan('testes')
      harness.viewer.setSex('female')
      expect(selected).toHaveBeenLastCalledWith({ slug: null })
      expect((await part(harness, 'uterus')).visible).toBe(true)
      expect((await part(harness, 'testes')).visible).toBe(false)
      harness.viewer.selectOrgan('uterus')
      expect(selected).toHaveBeenLastCalledWith({ slug: 'uterus' })
    })
  })

  describe('isolate, visibility and X-ray', () => {
    it('fades every other system to FADED_OPACITY, shows the layers it needs, and restores', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      harness.viewer.isolateSystem('nervous')
      expect(harness.viewer.isLayerVisible('nerves')).toBe(true)
      await vi.waitFor(() => expect(harness!.viewer.layerStatus('nerves')).toBe('loaded'))
      expect((await partMaterial(harness, 'heart')).opacity).toBeCloseTo(FADED_OPACITY)
      expect((await partMaterial(harness, 'skeleton__femur-left')).opacity).toBeCloseTo(
        FADED_OPACITY,
      )
      expect((await partMaterial(harness, 'nerves__spinal-cord')).opacity).toBe(1)

      harness.viewer.isolateSystem(null)
      expect((await partMaterial(harness, 'heart')).opacity).toBe(1)
    })

    it('stops faded parts answering the pointer', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const heart = await screenOf(harness, HEART_AT)
      harness.viewer.isolateSystem('digestive')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      await click(harness, heart)
      // The faded heart is skipped, and so is the faded skin behind it.
      expect(selected).not.toHaveBeenCalled()
      harness.viewer.isolateSystem(null)
      await click(harness, heart)
      expect(selected).toHaveBeenCalledWith({ slug: 'heart' })
    })

    it('hides a whole system, owned parts and unowned alike', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.selectOrgan('skull')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      harness.viewer.setSystemVisible('musculoskeletal', false)
      expect(selected).toHaveBeenCalledWith({ slug: null })
      expect((await part(harness, 'skeleton__skull')).visible).toBe(false)
      expect((await part(harness, 'skeleton__femur-left')).visible).toBe(false)
      expect((await part(harness, 'heart')).visible).toBe(true)

      harness.viewer.setSystemVisible('musculoskeletal', true)
      expect((await part(harness, 'skeleton__femur-left')).visible).toBe(true)
    })

    it('hides and shows one organ, refusing to select it while hidden', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.selectOrgan('heart')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      harness.viewer.setOrganVisible('heart', false)
      expect(selected).toHaveBeenCalledWith({ slug: null })
      expect((await part(harness, 'heart')).visible).toBe(false)
      harness.viewer.selectOrgan('heart')
      expect(selected).toHaveBeenCalledTimes(1)

      harness.viewer.setOrganVisible('heart', true)
      expect((await part(harness, 'heart')).visible).toBe(true)
    })

    it('makes organs translucent and the skin an outline under X-ray', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const skin = await skinMaterial(harness)
      const before = readSkinUniform(skin, 'uAlpha')!

      harness.viewer.setXray(true)
      const heart = await partMaterial(harness, 'heart')
      expect(heart.opacity).toBeCloseTo(XRAY_ORGAN_OPACITY)
      expect(heart.depthWrite).toBe(false)
      expect(readSkinUniform(skin, 'uAlpha')!).toBeLessThan(before)
      expect((await partMaterial(harness, 'skeleton__skull')).opacity).toBeLessThan(0.5)

      harness.viewer.setXray(false)
      expect((await partMaterial(harness, 'heart')).opacity).toBe(1)
    })

    it('drives the skin from the opacity slider: opaque at 1, gone at 0', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const skin = await skinMaterial(harness)

      harness.viewer.setBodyOpacity(1)
      expect(readSkinUniform(skin, 'uAlpha')).toBe(1)
      expect(skin.depthWrite).toBe(true)
      harness.viewer.setBodyOpacity(0)
      expect((await part(harness, 'skin__whole-body')).visible).toBe(false)
    })
  })

  describe('selection and hover', () => {
    it('selects the part under a click and clears on empty space', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      await click(harness, await screenOf(harness, HEART_AT))
      expect(selected).toHaveBeenLastCalledWith({ slug: 'heart' })

      await click(harness, await screenOf(harness, SKULL_AT))
      expect(selected).toHaveBeenLastCalledWith({ slug: 'skull' })

      await click(harness, CORNER)
      expect(selected).toHaveBeenLastCalledWith({ slug: null })
    })

    it('lets an opaque part nobody owns stop the click', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.selectOrgan('heart')
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      await click(harness, await screenOf(harness, FEMUR_AT))
      expect(selected).toHaveBeenCalledWith({ slug: null })
    })

    it('treats a drag as an orbit, not a click', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const at = await screenOf(harness, HEART_AT)
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      firePointer(harness.canvas, 'pointerdown', at)
      firePointer(harness.canvas, 'pointerup', { x: at.x + 40, y: at.y })
      expect(selected).not.toHaveBeenCalled()
    })

    it('glows the selected organ only, even when its GLB material is shared', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())

      harness.viewer.selectOrgan('heart')
      const heart = await partMaterial(harness, 'heart')
      const stomach = await partMaterial(harness, 'stomach')
      expect(heart).not.toBe(stomach)
      expect(heart.emissiveIntensity).toBeGreaterThan(0.3)
      expect(heart.emissive.getHex()).not.toBe(0)
      expect(stomach.emissive.getHex()).toBe(0)
      // Others dim, by colour, and stay solid.
      expect(stomach.opacity).toBe(1)
    })

    it('selects every part an organ owns, in every layer it lives in', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      await harness.viewer.setLayerVisible('organs', false)

      harness.viewer.selectOrgan('larynx')
      const hyoid = await partMaterial(harness, 'skeleton__hyoid')
      expect(hyoid.emissive.getHex()).not.toBe(0)
      expect((await partMaterial(harness, 'skeleton__skull')).emissive.getHex()).toBe(0)
    })

    it('emits organ:selected only on change and ignores unknown slugs', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      const selected = vi.fn()
      harness.viewer.on('organ:selected', selected)

      harness.viewer.selectOrgan('heart')
      harness.viewer.selectOrgan('heart')
      harness.viewer.selectOrgan('nope')
      expect(selected.mock.calls).toEqual([[{ slug: 'heart' }], [{ slug: null }]])
    })

    it('hovers under the pointer with a chip carrying the translated name', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody({ organs: [{ ...HEART, name: 'হৃৎপিণ্ড' }] }))
      const hovered = vi.fn()
      harness.viewer.on('organ:hovered', hovered)

      firePointer(harness.canvas, 'pointermove', await screenOf(harness, HEART_AT))
      await vi.waitFor(() =>
        expect(hovered).toHaveBeenCalledWith({ slug: 'heart', name: 'হৃৎপিণ্ড' }),
      )
      const chip = harness.container.querySelector<HTMLElement>('.body-atlas__hover-chip')!
      expect(chip.hidden).toBe(false)
      expect(chip.textContent).toBe('হৃৎপিণ্ড')
      expect(chip.style.fontFamily).toBe('inherit')
      expect((await partMaterial(harness, 'heart')).emissive.getHex()).not.toBe(0)
    })

    it('relabels without reloading', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody({ organs: [HEART] }))
      const requests = harness.loader.requests.length
      harness.viewer.relabel([{ ...HEART, name: 'হৃৎপিণ্ড' }])
      const hovered = vi.fn()
      harness.viewer.on('organ:hovered', hovered)

      harness.viewer.hoverOrgan('heart')
      expect(hovered).toHaveBeenCalledWith({ slug: 'heart', name: 'হৃৎপিণ্ড' })
      expect(harness.loader.requests).toHaveLength(requests)
    })

    it('hovers programmatically without a chip', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      harness.viewer.hoverOrgan('stomach')
      expect((await partMaterial(harness, 'stomach')).emissive.getHex()).not.toBe(0)
      expect(harness.container.querySelector('.body-atlas__hover-chip')).toBeNull()
    })
  })

  describe('camera', () => {
    it('focuses an organ instantly under reduced motion', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      await nextFrame(harness.renderer)

      await harness.viewer.focusOrgan('stomach')
      await nextFrame(harness.renderer)
      const camera = harness.renderer.camera!
      expect(camera.position.x).toBeCloseTo(STOMACH_AT[0], 1)
      expect(camera.position.distanceTo(new Vector3(...STOMACH_AT))).toBeLessThan(10)
    })

    it('waits for a hidden layer before flying to its organ', async () => {
      harness = mountAtlas({ reducedMotion: true }, createAtlasLoader(20))
      await harness.viewer.loadBody(createFixtureBody())

      await harness.viewer.focusOrgan('spinal-cord')
      expect(harness.viewer.layerStatus('nerves')).toBe('loaded')
      await nextFrame(harness.renderer)
      expect(harness.renderer.camera!.position.distanceTo(new Vector3(0, 1.5, -0.6))).toBeLessThan(
        12,
      )
    })

    it('tweens to an organ and resolves on arrival', async () => {
      harness = mountAtlas({ reducedMotion: false })
      await harness.viewer.loadBody(createFixtureBody())
      const started = performance.now()
      await harness.viewer.focusOrgan('stomach')
      expect(performance.now() - started).toBeGreaterThan(600)
    })

    it('resolves immediately for an unknown organ', async () => {
      harness = mountAtlas({ reducedMotion: false })
      await harness.viewer.loadBody(createFixtureBody())
      await expect(harness.viewer.focusOrgan('nope')).resolves.toBeUndefined()
    })
  })

  describe('render on demand', () => {
    it('stops drawing once idle and draws one frame per change', async () => {
      harness = mountAtlas()
      await harness.viewer.loadBody(createFixtureBody())
      await nextFrame(harness.renderer)
      await sleep(600)

      const idle = harness.renderer.info.render.calls
      await sleep(200)
      expect(harness.renderer.info.render.calls).toBe(idle)

      harness.viewer.selectOrgan('heart')
      await nextFrame(harness.renderer)
      const after = harness.renderer.info.render.calls
      await sleep(150)
      expect(harness.renderer.info.render.calls).toBe(after)
    })
  })

  describe('dispose', () => {
    it('frees every geometry, texture, renderer, listener and DOM node', async () => {
      harness = mountAtlas()
      const body: AtlasBodyDto = createFixtureBody()
      await harness.viewer.loadBody(body)
      await harness.viewer.setLayerVisible('nerves', true)
      firePointer(harness.canvas, 'pointermove', await screenOf(harness, HEART_AT))
      await nextFrame(harness.renderer)

      const { renderer, container, viewer } = harness
      expect(renderer.info.memory.geometries).toBeGreaterThan(0)
      expect(renderer.info.memory.textures).toBeGreaterThan(0)
      expect(liveRenderers.count).toBe(1)

      const late = vi.fn()
      viewer.on('organ:selected', late)
      viewer.dispose()

      expect(renderer.info.memory.geometries).toBe(0)
      expect(renderer.info.memory.textures).toBe(0)
      expect(renderer.disposed).toBe(true)
      expect(renderer.contextLost).toBe(true)
      expect(liveRenderers.count).toBe(0)
      expect(container.querySelector('canvas')).toBeNull()
      expect(container.querySelector('.body-atlas__hover-chip')).toBeNull()

      viewer.dispose()
      viewer.selectOrgan('heart')
      await expect(viewer.loadBody(body)).resolves.toBeUndefined()
      expect(late).not.toHaveBeenCalled()
    })

    it('frees a layer whose request lands after disposal', async () => {
      const loader = createAtlasLoader(40)
      harness = mountAtlas({ reducedMotion: true }, loader)
      const { viewer, renderer } = harness
      const failed = vi.fn()
      viewer.on('load:failed', failed)

      const loading = viewer.loadBody(createFixtureBody())
      viewer.dispose()
      await loading
      await sleep(60)

      expect(failed).not.toHaveBeenCalled()
      expect(renderer.info.memory.geometries).toBe(0)
    })
  })
})

// Keeps the layer-key import honest if the fixture shape drifts.
export type _LayerKeys = AtlasLayerKey

/**
 * `applyCondition`, `clearCondition` and `setCompareMode` through the real
 * viewer, on the fake renderer — handover 19 C5.
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Color, Mesh, type Material, type Object3D } from 'three'
import { AnatomyViewer } from '../AnatomyViewer'
import { FakeWebGLRenderer, asRenderer, liveRenderers } from '../testing/fakeRenderer'
import {
  createFixtureLoader,
  createOrgan,
  createPerStructureFixtureModel,
  createPerStructureOrgan,
  type FixtureLoader,
} from '../testing/fixtures'
import {
  createSizedContainer,
  restoreCanvasContext,
  sizeCanvas,
  stubPointerCapture,
  stubWebGLSupport,
} from '../testing/dom'
import { PATHOLOGY_PRESET_KEYS } from './presets'
import { isPatched, uniformsOf } from './materialPatch'
import { INCLUSIONS_NAME } from './inclusions'
import type { CapabilityDegraded, ConditionState, ViewerOptions } from '../types'

/** Adds the scissor calls the compare pass makes, and counts draws per frame. */
class ScissorRenderer extends FakeWebGLRenderer {
  scissorTest = false
  readonly scissors: [number, number, number, number][] = []
  setScissor(x: number, y: number, width: number, height: number): void {
    this.scissors.push([x, y, width, height])
  }
  setScissorTest(enabled: boolean): void {
    this.scissorTest = enabled
  }
}

interface Harness {
  viewer: AnatomyViewer
  renderer: ScissorRenderer
  container: HTMLElement
  loader: FixtureLoader
}

function mount(
  options: ViewerOptions = { reducedMotion: true },
  loaderOptions: Parameters<typeof createFixtureLoader>[0] = {},
): Harness {
  const container = createSizedContainer(800, 600)
  const loader = createFixtureLoader(loaderOptions)
  let renderer: ScissorRenderer | null = null
  const viewer = new AnatomyViewer(container, options, {
    createRenderer: (canvas) => {
      renderer = new ScissorRenderer(canvas)
      return asRenderer(renderer)
    },
    createLoader: () => loader,
  })
  sizeCanvas(container.querySelector('canvas')!, 800, 600)
  return { viewer, renderer: renderer!, container, loader }
}

async function nextFrame(renderer: FakeWebGLRenderer): Promise<void> {
  const before = renderer.info.render.calls
  await vi.waitFor(() => expect(renderer.info.render.calls).toBeGreaterThan(before))
}

function meshesOf(root: Object3D): Mesh[] {
  const meshes: Mesh[] = []
  root.traverse((object) => {
    if (object instanceof Mesh) meshes.push(object)
  })
  return meshes
}

function materialOf(mesh: Mesh): Material {
  return mesh.material as Material
}

describe('AnatomyViewer conditions', () => {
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
    document.body.replaceChildren()
  })

  it.each(PATHOLOGY_PRESET_KEYS)('applies and exactly clears "%s"', async (preset) => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!
    const original = materialOf(mesh) as Material & { color: Color; opacity: number }
    const colour = original.color.clone()
    const opacity = original.opacity

    const changes: ConditionState[] = []
    harness.viewer.on('condition:changed', (state) => changes.push(state))

    harness.viewer.applyCondition({ preset, intensity: 0.8 })
    const patched = materialOf(mesh)
    expect(patched).not.toBe(original)
    expect(isPatched(patched)).toBe(true)
    expect(uniformsOf(patched)?.paIntensity.value).toBeCloseTo(0.8)
    expect(changes.at(-1)?.condition).toMatchObject({ preset, intensity: 0.8, targetMode: 'whole' })
    await nextFrame(harness.renderer)

    let freed = false
    patched.addEventListener('dispose', () => (freed = true))
    harness.viewer.clearCondition()

    expect(materialOf(mesh)).toBe(original)
    expect(isPatched(original)).toBe(false)
    expect(original.color.equals(colour)).toBe(true)
    expect(original.opacity).toBe(opacity)
    expect(freed).toBe(true)
    expect(changes.at(-1)?.condition).toBeNull()
  })

  it('is deterministic: the same seed builds the same uniforms and stones', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!

    harness.viewer.applyCondition({ preset: 'stones', intensity: 1, seed: 77 })
    const first = JSON.stringify(uniformsOf(materialOf(mesh)))
    const stones = await drawnInclusions(harness)
    const firstMatrices = Array.from(stones.instanceMatrix.array)

    harness.viewer.clearCondition()
    harness.viewer.applyCondition({ preset: 'stones', intensity: 1, seed: 77 })
    expect(JSON.stringify(uniformsOf(materialOf(mesh)))).toBe(first)
    expect(Array.from((await drawnInclusions(harness)).instanceMatrix.array)).toEqual(firstMatrices)

    harness.viewer.applyCondition({ preset: 'stones', intensity: 1, seed: 78 })
    expect(JSON.stringify(uniformsOf(materialOf(mesh)))).not.toBe(first)
  })

  it('retunes intensity without rebuilding the patched materials', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!

    harness.viewer.applyCondition({ preset: 'inflammation', intensity: 0.3 })
    const patched = materialOf(mesh)
    harness.viewer.applyCondition({ preset: 'inflammation', intensity: 0.9 })

    expect(materialOf(mesh)).toBe(patched)
    expect(uniformsOf(patched)?.paIntensity.value).toBeCloseTo(0.9)
    expect(harness.viewer.getConditionState().condition?.intensity).toBe(0.9)
  })

  it('eases between intensities when motion is allowed', async () => {
    harness = mount({ reducedMotion: false })
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!

    harness.viewer.applyCondition({ preset: 'haemorrhage', intensity: 1 })
    const uniforms = uniformsOf(materialOf(mesh))!
    expect(uniforms.paIntensity.value).toBeLessThan(1)
    await vi.waitFor(() => expect(uniforms.paIntensity.value).toBe(1), { timeout: 2000 })

    const original = harness.loader.models[0]!
    harness.viewer.clearCondition()
    expect(isPatched(materialOf(mesh))).toBe(true)
    await vi.waitFor(() => expect(isPatched(materialOf(meshesOf(original)[0]!))).toBe(false), {
      timeout: 2000,
    })
  })

  it('adds stones to the scene and frees them on clear and on dispose', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    await nextFrame(harness.renderer)
    const baseline = harness.renderer.info.memory.geometries

    harness.viewer.applyCondition({ preset: 'stones', intensity: 1 })
    await drawnInclusions(harness)
    expect(harness.renderer.info.memory.geometries).toBe(baseline + 1)

    harness.viewer.clearCondition()
    expect(harness.renderer.info.memory.geometries).toBe(baseline)

    harness.viewer.applyCondition({ preset: 'cysts', intensity: 1 })
    await drawnInclusions(harness)
    const { renderer } = harness
    harness.viewer.dispose()
    expect(renderer.info.memory.geometries).toBe(0)
    expect(renderer.info.memory.textures).toBe(0)
  })

  it('draws two scissored passes only while compare is on and a condition shows', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const { renderer, viewer } = harness

    const framesOf = async (): Promise<number> => {
      await nextFrame(renderer)
      await new Promise((resolve) => setTimeout(resolve, 600))
      const before = renderer.info.render.calls
      viewer.highlightStructure(null)
      await nextFrame(renderer)
      await new Promise((resolve) => setTimeout(resolve, 50))
      return renderer.info.render.calls - before
    }

    viewer.setCompareMode({ enabled: true, split: 0.25 })
    expect(await framesOf()).toBe(1)

    viewer.applyCondition({ preset: 'tar-deposits', intensity: 1 })
    renderer.scissors.length = 0
    expect(await framesOf()).toBe(2)
    expect(renderer.scissors.slice(0, 2)).toEqual([
      [0, 0, 200, 600],
      [200, 0, 600, 600],
    ])
    expect(renderer.scissorTest).toBe(false)

    viewer.setCompareMode({ enabled: false })
    expect(await framesOf()).toBe(1)
  })

  it('shows the healthy materials in the left pass and the patched ones in the right', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!
    const original = materialOf(mesh)
    harness.viewer.applyCondition({ preset: 'cysts', intensity: 1 })
    const patched = materialOf(mesh)

    const seen: { material: Material; cysts: boolean }[] = []
    const render = harness.renderer.render.bind(harness.renderer)
    harness.renderer.render = (scene, camera) => {
      const group = scene.getObjectByName(INCLUSIONS_NAME)
      seen.push({ material: materialOf(mesh), cysts: group?.visible === true })
      render(scene, camera)
    }
    harness.viewer.setCompareMode({ enabled: true })
    await vi.waitFor(() => expect(seen.length).toBeGreaterThanOrEqual(2))

    expect(seen[0]).toEqual({ material: original, cysts: false })
    expect(seen[1]).toEqual({ material: patched, cysts: true })
    expect(materialOf(mesh)).toBe(patched)
  })

  it('reports compare state, the divider and pointer conversion', async () => {
    harness = mount()
    const changes: ConditionState[] = []
    harness.viewer.on('condition:changed', (state) => changes.push(state))

    expect(harness.viewer.getCompareDividerX()).toBeNull()
    harness.viewer.setCompareMode({ enabled: true, split: 0.3 })
    harness.viewer.setCompareMode({ enabled: true, split: 0.3 })
    expect(changes).toHaveLength(1)
    expect(changes[0]?.compare).toEqual({ enabled: true, split: 0.3 })
    expect(harness.viewer.getCompareDividerX()).toBeCloseTo(240)

    const canvas = harness.container.querySelector('canvas')!
    canvas.getBoundingClientRect = () =>
      ({ left: 100, top: 0, width: 800, height: 600, right: 900, bottom: 600 }) as DOMRect
    expect(harness.viewer.compareSplitFromClientX(500)).toBe(0.5)
    expect(harness.viewer.hitsCompareDivider(340)).toBe(true)
    expect(harness.viewer.hitsCompareDivider(400)).toBe(false)

    harness.viewer.setCompareMode({ enabled: true, split: 5 })
    expect(harness.viewer.getConditionState().compare.split).toBe(0.98)
  })

  it('limits the effect to one structure on a per-structure organ', async () => {
    harness = mount({ reducedMotion: true }, { createModel: createPerStructureFixtureModel })
    const organ = createPerStructureOrgan()
    await harness.viewer.loadOrgan(organ)
    const root = harness.loader.models[0]!
    const target = organ.structures[0]!
    const node = root.getObjectByName(target.modelObjectName!)!
    const second = root.getObjectByName(organ.structures[1]!.modelObjectName!)!
    const other = meshesOf(root).find((mesh) => !isWithin(mesh, node) && !isWithin(mesh, second))!
    const shared = materialOf(other)

    harness.viewer.applyCondition({ preset: 'inflammation', intensity: 1, target: target.slug })

    for (const mesh of meshesOf(node)) expect(isPatched(materialOf(mesh))).toBe(true)
    expect(materialOf(other)).toBe(shared)
    expect(harness.viewer.getConditionState().condition?.targetMode).toBe('structure')

    // A node name, as organ_conditions.target_structure stores it, works too.
    harness.viewer.applyCondition({
      preset: 'inflammation',
      intensity: 1,
      target: organ.structures[1]!.modelObjectName,
    })
    expect(materialOf(other)).toBe(shared)
    for (const mesh of meshesOf(node)) expect(materialOf(mesh)).toBe(shared)
    for (const mesh of meshesOf(second)) expect(isPatched(materialOf(mesh))).toBe(true)
    expect(harness.viewer.getConditionState().condition?.targetMode).toBe('structure')

    harness.viewer.clearCondition()
    for (const mesh of meshesOf(root)) expect(materialOf(mesh)).toBe(shared)
  })

  it('fades around the anchor on a single mesh, and falls back to the whole organ for an unknown target', async () => {
    harness = mount()
    const organ = createOrgan()
    await harness.viewer.loadOrgan(organ)
    const mesh = meshesOf(harness.loader.models[0]!)[0]!
    const degraded: CapabilityDegraded[] = []
    harness.viewer.on('capability:degraded', (payload) => degraded.push(payload))

    harness.viewer.applyCondition({
      preset: 'clouding',
      intensity: 1,
      target: organ.structures[0]!.id,
    })
    expect(harness.viewer.getConditionState().condition?.targetMode).toBe('region')
    expect(uniformsOf(materialOf(mesh))!.paRegion.value.w).toBeGreaterThan(0)

    // Content names targets `<organ>__<structure-slug>`; a single mesh has no
    // node names, so the bare slug must still find the structure's anchor.
    harness.viewer.applyCondition({
      preset: 'clouding',
      intensity: 1,
      target: `${organ.slug}__${organ.structures[0]!.slug}`,
    })
    expect(harness.viewer.getConditionState().condition?.targetMode).toBe('region')

    harness.viewer.applyCondition({ preset: 'clouding', intensity: 1, target: 'no-such-node' })
    expect(harness.viewer.getConditionState().condition?.targetMode).toBe('whole')
    expect(uniformsOf(materialOf(mesh))!.paRegion.value.w).toBe(0)
    expect(degraded.at(-1)?.capability).toBe('condition')
  })

  it('refuses an unknown preset without touching the organ', async () => {
    harness = mount()
    await harness.viewer.loadOrgan(createOrgan())
    const mesh = meshesOf(harness.loader.models[0]!)[0]!
    const original = materialOf(mesh)
    const degraded = vi.fn()
    harness.viewer.on('capability:degraded', degraded)

    harness.viewer.applyCondition({ preset: 'smoking' as never, intensity: 1 })
    expect(materialOf(mesh)).toBe(original)
    expect(degraded).toHaveBeenCalledWith(expect.objectContaining({ capability: 'condition' }))
  })

  it('waits for an organ still loading, and drops a condition on an organ switch', async () => {
    harness = mount({ reducedMotion: true }, { delayMs: 20 })
    const changes: ConditionState[] = []
    harness.viewer.on('condition:changed', (state) => changes.push(state))

    const loading = harness.viewer.loadOrgan(createOrgan())
    harness.viewer.applyCondition({ preset: 'atrophy', intensity: 0.6 })
    expect(harness.viewer.getConditionState().condition).toBeNull()
    await loading

    const first = meshesOf(harness.loader.models[0]!)[0]!
    expect(isPatched(materialOf(first))).toBe(true)
    expect(harness.viewer.getConditionState().condition?.preset).toBe('atrophy')

    await harness.viewer.loadOrgan(
      createOrgan({ id: 'org_lungs', slug: 'lungs', modelUrl: '/models/lungs.glb' }),
    )
    expect(isPatched(materialOf(first))).toBe(false)
    expect(changes.at(-1)?.condition).toBeNull()
    const second = meshesOf(harness.loader.models[1]!)[0]!
    expect(isPatched(materialOf(second))).toBe(false)
  })

  it('keeps following the viewer’s own material changes while a condition shows', async () => {
    harness = mount()
    const organ = createOrgan()
    await harness.viewer.loadOrgan(organ)
    const mesh = meshesOf(harness.loader.models[0]!)[0]!
    harness.viewer.applyCondition({ preset: 'thinning', intensity: 1 })
    const patched = materialOf(mesh) as Material & { clippingPlanes: unknown }

    harness.viewer.setCrossSection(true, { axis: 'y', offset: 0 })
    await nextFrame(harness.renderer)
    expect(patched.clippingPlanes).not.toBeNull()
    // Thinning needs a see-through wall whatever the organ's own setting.
    expect(patched.transparent).toBe(true)

    harness.viewer.isolateStructure(organ.structures[0]!.id)
    await nextFrame(harness.renderer)
    expect(patched.opacity).toBeLessThan(1)
  })
})

async function drawnInclusions(harness: Harness): Promise<import('three').InstancedMesh> {
  await nextFrame(harness.renderer)
  const group = harness.renderer.scene?.getObjectByName(INCLUSIONS_NAME)
  expect(group).toBeDefined()
  const mesh = group!.children[0] as import('three').InstancedMesh
  expect(mesh.count).toBeGreaterThan(0)
  return mesh
}

function isWithin(object: Object3D, root: Object3D): boolean {
  let current: Object3D | null = object
  while (current !== null) {
    if (current === root) return true
    current = current.parent
  }
  return false
}

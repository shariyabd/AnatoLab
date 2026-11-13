/**
 * The Living Body against the real BodyParts3D asset shape (handover 19, C1 as
 * shipped by A1-ASSEMBLE): flow networks, the organs layer's `sex` extras,
 * BodyParts3D rib node names, low-power switching and screen projection.
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Group, InstancedMesh, Mesh, MeshStandardMaterial, SphereGeometry, Vector3 } from 'three'
import { LivingBodyViewer, RIB_NODE } from './LivingBodyViewer'
import { toLivingLoadInput } from './manifest'
import { PROCEDURAL_PATHS, resolveBranches, resolvePaths } from './path'
import { BloodFlowEffect, ARTERIAL_RED, VENOUS_BLUE } from './effects/bloodFlow'
import { OrganPivot, type EffectContext } from './effects/context'
import { FakeWebGLRenderer, asRenderer } from '../testing/fakeRenderer'
import {
  createSizedContainer,
  restoreCanvasContext,
  sizeCanvas,
  stubPointerCapture,
  stubWebGLSupport,
} from '../testing/dom'
import {
  FIXTURE_MANIFEST,
  ManualFrames,
  createFixtureInput,
  createLivingLoader,
  createOrgansLayer,
} from './testing/fixtures'
import type { ModelLoader } from '../AssetManager'
import type { Bp3dManifest, LivingBodyOptions, LivingPathNetworks, Vec3 } from './types'

const WIDTH = 800
const HEIGHT = 600

/** The arterial network in C1 shape: `main` plus a carotid leaving it and an arm off the carotid. */
const NETWORKS: LivingPathNetworks = {
  systemicArterial: [
    { id: 'main', points: PROCEDURAL_PATHS.systemicArterial },
    {
      id: 'left-carotid',
      join: { start: 'main' },
      points: [
        [0.08, 2.82, 0.0],
        [0.1, 3.3, 0.05],
        [0.1, 3.9, 0.08],
      ],
    },
    {
      id: 'left-arm',
      join: { start: 'main' },
      points: [
        [0.1, 2.72, -0.16],
        [0.6, 2.9, -0.05],
        [1.2, 2.2, 0],
        [1.6, 1.2, 0],
      ],
    },
  ],
  systemicVenous: [
    { id: 'main', points: PROCEDURAL_PATHS.systemicVenous },
    {
      id: 'left-arm',
      join: { end: 'head-left' },
      points: [
        [1.6, 1.1, 0.05],
        [1.2, 2.1, 0.05],
        [0.3, 2.9, 0.05],
      ],
    },
    // Degenerate: must be dropped, not drawn at the origin.
    { id: 'broken', points: [[0, 0, 0]] },
  ],
}

/** The fixture organs layer plus one organ of each sex, tagged the way GLTFLoader tags extras. */
function organsWithSexes(): Group {
  const root = createOrgansLayer()
  const tagged = (slug: string, sex: string, at: Vec3): Mesh => {
    const organ = new Mesh(new SphereGeometry(0.08, 8, 6), new MeshStandardMaterial())
    organ.name = slug
    organ.userData['sex'] = sex
    organ.position.set(at[0], at[1], at[2])
    return organ
  }
  root.add(tagged('uterus', 'female', [0, 0.25, 0.02]))
  root.add(tagged('testes', 'male', [0, -0.35, 0.12]))
  return root
}

/** BodyParts3D's skeleton layer naming: `skeleton` → `skeleton__ribs-left` etc. */
function bp3dSkeleton(): Group {
  const root = new Group()
  root.name = 'skeleton'
  const bone = new MeshStandardMaterial()
  for (const name of [
    'skeleton__ribs-left',
    'skeleton__ribs-right',
    'skeleton__sternum',
    'skeleton__thoracic-spine',
    'skeleton__fibula-left',
    'skeleton__femur-left',
  ]) {
    const part = new Mesh(new SphereGeometry(0.05, 6, 4), bone)
    part.name = name
    part.position.set(name.includes('left') ? 0.3 : -0.3, name.includes('rib') ? 2.5 : 0, 0)
    root.add(part)
  }
  return root
}

function loaderWith(overrides: Record<string, () => Group>): ModelLoader {
  const base = createLivingLoader()
  return {
    load(url, onLoad, onProgress, onError) {
      const key = /body\/([a-z]+)\.glb$/.exec(url)?.[1]
      const make = key === undefined ? undefined : overrides[key]
      if (make !== undefined) {
        setTimeout(() => onLoad({ scene: make() }), 0)
        return
      }
      base.load(url, onLoad, onProgress, onError)
    },
  }
}

interface Harness {
  viewer: LivingBodyViewer
  container: HTMLElement
  frames: ManualFrames
  renderer: FakeWebGLRenderer
}

let viewers: LivingBodyViewer[] = []

function mount(
  options: LivingBodyOptions = { reducedMotion: true },
  loader: ModelLoader = loaderWith({ organs: organsWithSexes, skeleton: bp3dSkeleton }),
): Harness {
  const container = createSizedContainer(WIDTH, HEIGHT)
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
  sizeCanvas(container.querySelector('canvas')!, WIDTH, HEIGHT)
  viewers.push(viewer)
  return { viewer, container, frames, renderer: renderer! }
}

function sexedInput() {
  return createFixtureInput({
    organs: [
      ...createFixtureInput().organs,
      { slug: 'uterus', name: 'Uterus' },
      { slug: 'testes', name: 'Testes' },
    ],
    networks: NETWORKS,
  })
}

beforeEach(() => {
  stubWebGLSupport()
  stubPointerCapture()
  viewers = []
})

afterEach(() => {
  for (const viewer of viewers) viewer.dispose()
  restoreCanvasContext()
  document.body.replaceChildren()
  vi.restoreAllMocks()
})

describe('RIB_NODE', () => {
  it('matches BodyParts3D rib and sternum nodes and leaves other bones alone', () => {
    for (const name of [
      'skeleton__ribs-left',
      'skeleton__ribs-right',
      'skeleton__sternum',
      'rib-cage',
      'rib-cage__true-ribs',
      'rib-left-1',
      'costal-cartilages',
    ]) {
      expect(RIB_NODE.test(name), name).toBe(true)
    }
    for (const name of [
      'skeleton__fibula-left',
      'skeleton__thoracic-spine',
      'skeleton__femur-left',
      'skeleton__larynx-cartilages',
      'skeleton',
    ]) {
      expect(RIB_NODE.test(name), name).toBe(false)
    }
  })
})

describe('toLivingLoadInput — shipped manifest additions', () => {
  it('carries pathNetworks through and tags organs with the sex of their organs-layer node', () => {
    const manifest: Bp3dManifest = {
      ...FIXTURE_MANIFEST,
      organs: [
        ...FIXTURE_MANIFEST.organs,
        { slug: 'uterus', file: 'models/bp3d/organs/uterus.glb', system: 'reproductive' },
        { slug: 'testes', file: 'models/bp3d/organs/testes.glb', system: 'reproductive' },
      ],
      layers: FIXTURE_MANIFEST.layers.map((layer) =>
        layer.key === 'organs'
          ? {
              ...layer,
              nodes: [
                { node: 'heart', system: 'cardiovascular' },
                { node: 'uterus', system: 'reproductive', sex: 'female' },
                { node: 'testes', system: 'reproductive', sex: 'male' },
              ],
            }
          : layer,
      ),
      pathNetworks: NETWORKS,
    }

    const input = toLivingLoadInput(manifest)
    expect(input.networks?.systemicArterial?.map((line) => line.id)).toEqual([
      'main',
      'left-carotid',
      'left-arm',
    ])
    const bySlug = new Map(input.organs.map((organ) => [organ.slug, organ]))
    expect(bySlug.get('uterus')?.sex).toBe('female')
    expect(bySlug.get('testes')?.sex).toBe('male')
    expect(bySlug.get('heart')?.sex).toBeUndefined()
  })
})

describe('resolveBranches', () => {
  it('drops main and degenerate lines and keeps the joins', () => {
    const branches = resolveBranches(NETWORKS)
    expect(branches.systemicArterial.map((b) => [b.id, b.from, b.into])).toEqual([
      ['left-carotid', 'main', null],
      ['left-arm', 'main', null],
    ])
    expect(branches.systemicVenous.map((b) => b.id)).toEqual(['left-arm'])
    expect(branches.pulmonary).toEqual([])
    expect(resolveBranches(undefined).digestive).toEqual([])
  })
})

describe('BloodFlowEffect — network branches', () => {
  function context(): EffectContext {
    const organs = createOrgansLayer()
    organs.updateMatrixWorld(true)
    return {
      root: new Group(),
      paths: resolvePaths(FIXTURE_MANIFEST.paths, true),
      branches: resolveBranches(NETWORKS),
      lowPower: false,
      reducedMotion: false,
      pivot: (slug) => {
        const node = organs.getObjectByName(slug)
        return node === undefined ? null : new OrganPivot(node)
      },
      organCentre: (_slug, out) => out.set(0, 1.5, 0),
    }
  }

  it('adds one stream per branch, arterial red and venous blue, sharing the branch budget', () => {
    const effect = new BloodFlowEffect(context(), 100, 90)
    // systemic + pulmonary + 2 arterial branches + 1 venous branch
    expect(effect.fields).toHaveLength(5)
    const branchCells = effect.fields.slice(2).reduce((sum, field) => sum + field.count, 0)
    expect(branchCells).toBeGreaterThanOrEqual(88)
    expect(branchCells).toBeLessThanOrEqual(96)

    const model = { beatPhase: 0.2, heartRate: 70, cardiacOutput: 5 }
    effect.update(model as never, { simDt: 0.3, visualDt: 0.3 })

    const [carotid, arm, vein] = effect.fields.slice(2)
    expectColour(carotid!.colorOf(0), ARTERIAL_RED)
    expectColour(arm!.colorOf(1), ARTERIAL_RED)
    expectColour(vein!.colorOf(0), VENOUS_BLUE)

    // Every arm cell sits on (or within jitter of) the arm branch.
    const armPath = effect.circuitPaths[3]!
    for (let i = 0; i < arm!.count; i++) {
      const [x, y, z] = arm!.positionOf(i)
      const at = new Vector3(x, y, z)
      const nearest = armPath.sampleInto(armPath.nearestFraction(at), new Vector3())
      expect(nearest.distanceTo(at)).toBeLessThan(0.04)
    }
  })

  it('draws no branches without a budget or without networks, and halves them under low power', () => {
    expect(new BloodFlowEffect(context(), 100, 0).fields).toHaveLength(2)
    expect(
      new BloodFlowEffect({ ...context(), branches: resolveBranches(undefined) }, 100, 90).fields,
    ).toHaveLength(2)
    const low = new BloodFlowEffect({ ...context(), lowPower: true }, 100, 90)
    const cells = low.fields.slice(2).reduce((sum, field) => sum + field.count, 0)
    expect(cells).toBeLessThanOrEqual(50)
  })
})

describe('LivingBodyViewer — sex', () => {
  it('shows the male set by default and swaps sets on setSex', async () => {
    const harness = mount()
    await harness.viewer.load(sexedInput())
    const uterus = findOrgan(harness, 'uterus')
    const testes = findOrgan(harness, 'testes')

    expect(harness.viewer.sex).toBe('male')
    expect(testes.visible).toBe(true)
    expect(uterus.visible).toBe(false)

    harness.viewer.setSex('female')
    expect(harness.viewer.sex).toBe('female')
    expect(testes.visible).toBe(false)
    expect(uterus.visible).toBe(true)
  })

  it('releases a selection that the new sex hides, and refuses to select a hidden organ', async () => {
    const harness = mount({ reducedMotion: true, sex: 'female' })
    await harness.viewer.load(sexedInput())
    const selected: (string | null)[] = []
    harness.viewer.on('organ:selected', ({ slug }) => selected.push(slug))

    harness.viewer.selectOrgan('testes')
    expect(selected).toEqual([])

    harness.viewer.selectOrgan('uterus')
    harness.viewer.setSex('male')
    expect(selected).toEqual(['uterus', null])
  })
})

describe('LivingBodyViewer — BodyParts3D skeleton', () => {
  it('groups skeleton__ribs-* and skeleton__sternum into the breathing rib cage', async () => {
    const harness = mount()
    await harness.viewer.load(sexedInput())
    const scene = sceneOf(harness)
    const ribCage = scene.getObjectByName('rib-cage')
    expect(ribCage).toBeDefined()
    const parts = ribCage!.children.map((child) => child.name).sort()
    expect(parts).toEqual(['skeleton__ribs-left', 'skeleton__ribs-right', 'skeleton__sternum'])
  })
})

/** The fixture body plus three organs that other layers draw (C1 `coveredBy`). */
function coveredInput() {
  return createFixtureInput({
    organs: [
      ...createFixtureInput().organs,
      {
        slug: 'rib-cage',
        name: 'Rib cage',
        accentColor: '#c8b89a',
        parts: [
          { layer: 'skeleton', node: 'skeleton__sternum' },
          { layer: 'skeleton', node: 'skeleton__ribs-left' },
          { layer: 'skeleton', node: 'skeleton__ribs-right' },
        ],
      },
      {
        slug: 'vertebral-column',
        name: 'Vertebral column',
        parts: [{ layer: 'skeleton', node: 'skeleton__thoracic-spine' }],
      },
      {
        slug: 'peripheral-nerves',
        name: 'Peripheral nerves',
        parts: [{ layer: 'nerves', node: 'nerves__trunk' }],
      },
      { slug: 'skin', name: 'Skin', parts: [{ layer: 'skin', node: 'skin__body' }] },
    ],
  })
}

function meshNamed(harness: Harness, name: string): Mesh {
  const node = sceneOf(harness).getObjectByName(name)
  expect(node, name).toBeInstanceOf(Mesh)
  return node as Mesh
}

describe('LivingBodyViewer — organs other layers draw', () => {
  it('gives each layer organ its own material, so a glow never lights an unowned bone', async () => {
    const harness = mount()
    await harness.viewer.load(coveredInput())
    const sternum = meshNamed(harness, 'skeleton__sternum')
    const rib = meshNamed(harness, 'skeleton__ribs-left')
    const spine = meshNamed(harness, 'skeleton__thoracic-spine')
    const femur = meshNamed(harness, 'skeleton__femur-left')

    // One clone per organ per layer; the unowned femur keeps the layer's shared look.
    expect(sternum.material).toBe(rib.material)
    expect(sternum.material).not.toBe(femur.material)
    expect(spine.material).not.toBe(sternum.material)

    const selected: (string | null)[] = []
    harness.viewer.on('organ:selected', ({ slug }) => selected.push(slug))
    harness.viewer.selectOrgan('rib-cage')
    expect(selected).toEqual(['rib-cage'])
    const glow = (mesh: Mesh): number => (mesh.material as MeshStandardMaterial).emissiveIntensity
    expect(glow(sternum)).toBeGreaterThan(0.3)
    expect(glow(spine)).toBe(0)
    expect(glow(femur)).toBe(0)
    // The rest of the rib cage still breathes: its nodes stay in the moving group.
    expect(sternum.parent?.name).toBe('rib-cage')
  })

  it('follows the layer look under X-ray, and stands out when selected', async () => {
    const harness = mount()
    await harness.viewer.load(coveredInput())
    const spine = meshNamed(harness, 'skeleton__thoracic-spine')
    const femur = meshNamed(harness, 'skeleton__femur-left')
    harness.viewer.setXray(true)
    const material = spine.material as MeshStandardMaterial
    expect(material.transparent).toBe(true)
    expect(material.opacity).toBeCloseTo((femur.material as MeshStandardMaterial).opacity, 5)
    harness.viewer.selectOrgan('vertebral-column')
    expect(material.opacity).toBeGreaterThan(0.8)
  })

  it('switches a hidden layer on, downloads it, then selects the organ it draws', async () => {
    const harness = mount()
    await harness.viewer.load(coveredInput())
    expect(harness.viewer.isLayerVisible('nerves')).toBe(false)
    const layers: string[] = []
    const selected: (string | null)[] = []
    harness.viewer.on('layer:changed', ({ key, visible }) =>
      layers.push(`${key}:${String(visible)}`),
    )
    harness.viewer.on('organ:selected', ({ slug }) => selected.push(slug))

    harness.viewer.selectOrgan('peripheral-nerves')
    expect(layers).toEqual(['nerves:true'])
    expect(selected).toEqual([])
    await vi.waitFor(() => expect(selected).toEqual(['peripheral-nerves']))

    // Hiding the layer releases the selection: nothing of the organ is left on screen.
    harness.viewer.setLayerVisible('nerves', false)
    expect(selected).toEqual(['peripheral-nerves', null])
  })

  it('names the organ on hover in the language it was last given, without reloading', async () => {
    const harness = mount()
    await harness.viewer.load(coveredInput())
    const hovered: (string | undefined)[] = []
    harness.viewer.on('organ:hovered', ({ name }) => hovered.push(name))

    harness.viewer.hoverOrgan('rib-cage')
    harness.viewer.relabel([{ slug: 'rib-cage', name: 'বক্ষপিঞ্জর' }])
    harness.viewer.hoverOrgan(null)
    harness.viewer.hoverOrgan('rib-cage')
    expect(hovered).toEqual(['Rib cage', undefined, 'বক্ষপিঞ্জর'])
  })
})

describe('LivingBodyViewer — low power and projection', () => {
  it('rebuilds the particles at half density and caps the playing frame rate', async () => {
    const harness = mount({ reducedMotion: true, bloodParticles: 200, branchParticles: 100 })
    await harness.viewer.load(sexedInput())
    const cells = (): number =>
      particleMeshes(harness)
        .filter((mesh) => mesh.name.startsWith('living-blood'))
        .reduce((sum, mesh) => sum + mesh.count, 0)
    const full = cells()

    harness.viewer.setLowPower(true)
    expect(harness.viewer.lowPower).toBe(true)
    expect(cells()).toBeLessThan(full * 0.6)

    harness.frames.run(50)
    harness.viewer.play()
    const renders = harness.renderer.info.render.calls
    // 30 frames of 16 ms is ~0.5 s: at most ~15 draws at 30 fps (plus the first).
    for (let i = 0; i < 30; i++) harness.frames.step(16)
    const drawn = harness.renderer.info.render.calls - renders
    expect(drawn).toBeGreaterThan(8)
    expect(drawn).toBeLessThanOrEqual(17)

    harness.viewer.setLowPower(false)
    expect(cells()).toBe(full)
  })

  it('widens a focus shot by distanceScale', async () => {
    const harness = mount()
    await harness.viewer.load(sexedInput())
    const distanceAfter = async (scale: number): Promise<number> => {
      await harness.viewer.focusOrgan('stomach', { distanceScale: scale })
      harness.frames.run(20)
      const heart = harness.viewer.projectOrgan('heart')!
      const stomach = harness.viewer.projectOrgan('stomach')!
      return Math.hypot(heart.x - stomach.x, heart.y - stomach.y)
    }
    const close = await distanceAfter(1)
    const wide = await distanceAfter(2.5)
    // Further away, the heart and stomach sit closer together on screen.
    expect(wide).toBeLessThan(close * 0.6)
  })

  it('projects an organ centre onto the canvas, heart above bladder', async () => {
    const harness = mount()
    await harness.viewer.load(sexedInput())
    const heart = harness.viewer.projectOrgan('heart')
    const bladder = harness.viewer.projectOrgan('urinary-bladder')
    expect(heart?.onScreen).toBe(true)
    expect(heart!.x).toBeGreaterThan(0)
    expect(heart!.x).toBeLessThan(WIDTH)
    expect(heart!.y).toBeLessThan(bladder!.y)
    // An unknown slug still projects (atlas estimate), so an arc always has two ends.
    expect(harness.viewer.projectOrgan('pituitary-gland')).not.toBeNull()
  })
})

// ------------------------------------------------------------------ helpers

function expectColour(
  actual: [number, number, number],
  expected: { r: number; g: number; b: number },
) {
  expect(actual[0]).toBeCloseTo(expected.r, 5)
  expect(actual[1]).toBeCloseTo(expected.g, 5)
  expect(actual[2]).toBeCloseTo(expected.b, 5)
}

function sceneOf(harness: Harness): Group {
  harness.frames.run(5)
  const scene = harness.renderer.scene
  expect(scene).not.toBeNull()
  return scene as unknown as Group
}

function findOrgan(harness: Harness, slug: string) {
  harness.frames.run(5)
  const node = sceneOf(harness).getObjectByName(slug)
  expect(node, slug).toBeDefined()
  return node!
}

function particleMeshes(harness: Harness): InstancedMesh[] {
  harness.frames.run(5)
  const meshes: InstancedMesh[] = []
  sceneOf(harness).traverse((object) => {
    if (object instanceof InstancedMesh) meshes.push(object)
  })
  return meshes
}

/**
 * Procedural fixtures for the Living Body suite.
 *
 * The BodyParts3D assets (C1) come from a parallel lane and may not exist
 * yet, so the tests build their own body: small primitive meshes in atlas
 * space, named exactly as C1 names nodes (`<organ-slug>` and
 * `<organ-slug>__<structure-slug>`), plus a manifest in the C1 shape. Test-only;
 * not exported from `../index.ts`.
 */

import {
  BoxGeometry,
  CylinderGeometry,
  DataTexture,
  Group,
  Mesh,
  MeshStandardMaterial,
  RGBAFormat,
  SphereGeometry,
  type BufferGeometry,
  type Material,
} from 'three'
import type { ModelLoader } from '../../AssetManager'
import { PROCEDURAL_PATHS } from '../path'
import type { Bp3dManifest, LivingLayerKey, LivingLoadInput, Vec3 } from '../types'

function mesh(name: string, geometry: BufferGeometry, material: Material, at: Vec3): Mesh {
  const m = new Mesh(geometry, material)
  m.name = name
  m.position.set(at[0], at[1], at[2])
  return m
}

function texturedMaterial(color: number): MeshStandardMaterial {
  const texture = new DataTexture(new Uint8Array([200, 120, 110, 255]), 1, 1, RGBAFormat)
  texture.needsUpdate = true
  return new MeshStandardMaterial({ color, map: texture })
}

/** The organs layer: organ nodes in place, with one shared material and one structure-only organ. */
export function createOrgansLayer(): Group {
  const root = new Group()
  // Heart and stomach share a material on purpose: selecting one must not light the other.
  const shared = texturedMaterial(0xc85a50)
  root.add(mesh('heart', new SphereGeometry(0.22, 16, 12), shared, [0.08, 2.3, 0.12]))
  root.add(mesh('stomach', new SphereGeometry(0.2, 16, 12), shared, [0.32, 1.75, 0.12]))

  // Lungs arrive as structures only (no `lungs` node), as C1 allows.
  const lungMaterial = new MeshStandardMaterial({ color: 0xd8a0a0 })
  root.add(
    mesh('lungs__left-lung', new SphereGeometry(0.32, 16, 12), lungMaterial, [0.42, 2.45, 0]),
  )
  root.add(
    mesh('lungs__right-lung', new SphereGeometry(0.34, 16, 12), lungMaterial, [-0.42, 2.45, 0]),
  )

  const plain = (color: number): MeshStandardMaterial => new MeshStandardMaterial({ color })
  root.add(
    mesh('diaphragm', new CylinderGeometry(0.6, 0.6, 0.04, 20), plain(0xa05050), [0, 1.98, 0]),
  )
  root.add(mesh('liver', new SphereGeometry(0.3, 16, 12), plain(0x8a3b2e), [-0.32, 1.85, 0.1]))
  root.add(mesh('pancreas', new BoxGeometry(0.4, 0.08, 0.08), plain(0xe0b080), [0.12, 1.58, 0.02]))
  root.add(mesh('intestine', new SphereGeometry(0.4, 16, 12), plain(0xd09080), [0, 0.95, 0.18]))
  root.add(mesh('kidneys', new BoxGeometry(0.8, 0.25, 0.12), plain(0x7a3030), [0, 1.3, -0.2]))
  root.add(
    mesh('urinary-bladder', new SphereGeometry(0.12, 16, 12), plain(0xd0a060), [0, 0.15, 0.14]),
  )
  root.add(mesh('brain', new SphereGeometry(0.4, 16, 12), plain(0xe0c0c0), [0, 4.5, 0]))
  return root
}

export function createSkinLayer(): Group {
  const root = new Group()
  const body = new Mesh(new CylinderGeometry(0.8, 0.5, 9.6, 24, 8), texturedMaterial(0xecd9cb))
  body.name = 'skin__body'
  root.add(body)
  return root
}

export function createSkeletonLayer(): Group {
  const root = new Group()
  const bone = new MeshStandardMaterial({ color: 0xffffff })
  root.add(mesh('vertebral-column', new CylinderGeometry(0.05, 0.05, 4, 8), bone, [0, 2, -0.3]))
  for (let i = 0; i < 4; i++) {
    root.add(
      mesh(`rib-left-${String(i + 1)}`, new BoxGeometry(0.5, 0.03, 0.03), bone, [
        0.3,
        2.9 - i * 0.2,
        0,
      ]),
    )
    root.add(
      mesh(`rib-right-${String(i + 1)}`, new BoxGeometry(0.5, 0.03, 0.03), bone, [
        -0.3,
        2.9 - i * 0.2,
        0,
      ]),
    )
  }
  root.add(mesh('sternum', new BoxGeometry(0.06, 0.6, 0.03), bone, [0, 2.6, 0.3]))
  return root
}

export function createTubeLayer(name: string, x: number): Group {
  const root = new Group()
  root.add(
    mesh(`${name}__trunk`, new CylinderGeometry(0.03, 0.03, 6, 8), new MeshStandardMaterial(), [
      x,
      0,
      0,
    ]),
  )
  return root
}

export function createLayerScene(key: LivingLayerKey): Group {
  switch (key) {
    case 'organs':
      return createOrgansLayer()
    case 'skin':
      return createSkinLayer()
    case 'skeleton':
      return createSkeletonLayer()
    default:
      return createTubeLayer(key, key.length * 0.01)
  }
}

export interface LivingFixtureLoader extends ModelLoader {
  readonly requests: string[]
}

/**
 * Resolves `…/body/<layer>.glb` with that procedural layer and anything else
 * with a unit sphere (an organ's own FIT-space GLB). URLs containing
 * "missing" fail with a 404, "corrupt" with a decode error.
 */
export function createLivingLoader(delayMs = 0): LivingFixtureLoader {
  const requests: string[] = []
  return {
    requests,
    load(url, onLoad, onProgress, onError) {
      requests.push(url)
      setTimeout(() => {
        if (url.includes('missing')) {
          onError?.(new Error(`404 Not Found: ${url}`))
          return
        }
        if (url.includes('corrupt')) {
          onError?.(new Error('Invalid glTF: could not parse'))
          return
        }
        onProgress?.({ loaded: 512, total: 1024 } as ProgressEvent)
        const layer = /body\/([a-z]+)\.glb$/.exec(url)?.[1] as LivingLayerKey | undefined
        if (layer !== undefined) {
          onLoad({ scene: createLayerScene(layer) })
          return
        }
        const root = new Group()
        root.add(new Mesh(new SphereGeometry(1, 12, 8), texturedMaterial(0x9a6a5a)))
        onLoad({ scene: root })
      }, delayMs)
    },
  }
}

/** A manifest in the exact C1 shape, pointing at the procedural layers. */
export const FIXTURE_MANIFEST: Bp3dManifest = {
  version: 1,
  source: 'BodyParts3D 4.0',
  licence: 'CC BY-SA 2.1 JP (treated as share-alike)',
  attribution: ['fixture'],
  organs: [
    {
      slug: 'heart',
      file: 'models/bp3d/organs/heart.glb',
      system: 'cardiovascular',
      placement: { position: [0.08, 2.3, 0.12], size: 0.45, rotation: [0, 0, 0] },
      structures: [{ node: 'heart__left-ventricle', name: 'Left ventricle' }],
    },
    {
      slug: 'lungs',
      file: 'models/bp3d/organs/lungs.glb',
      system: 'respiratory',
      placement: { position: [0, 2.45, 0], size: 1.5, rotation: [0, 0, 0] },
    },
    {
      slug: 'stomach',
      file: 'models/bp3d/organs/stomach.glb',
      system: 'digestive',
      placement: { position: [0.32, 1.75, 0.12], size: 0.4, rotation: [0, 0, 0] },
    },
    {
      slug: 'urinary-bladder',
      file: 'models/bp3d/organs/urinary-bladder.glb',
      system: 'urinary',
      placement: { position: [0, 0.15, 0.14], size: 0.25, rotation: [0, 0, 0] },
    },
  ],
  layers: [
    { key: 'skin', file: 'models/bp3d/body/skin.glb' },
    { key: 'skeleton', file: 'models/bp3d/body/skeleton.glb' },
    { key: 'muscles', file: 'models/bp3d/body/muscles.glb' },
    { key: 'arteries', file: 'models/bp3d/body/arteries.glb' },
    { key: 'veins', file: 'models/bp3d/body/veins.glb' },
    { key: 'nerves', file: 'models/bp3d/body/nerves.glb' },
    { key: 'organs', file: 'models/bp3d/body/organs.glb' },
  ],
  paths: {
    systemicArterial: PROCEDURAL_PATHS.systemicArterial,
    systemicVenous: PROCEDURAL_PATHS.systemicVenous,
    pulmonary: PROCEDURAL_PATHS.pulmonary,
    airway: PROCEDURAL_PATHS.airway,
    digestive: PROCEDURAL_PATHS.digestive,
    spinal: PROCEDURAL_PATHS.spinal,
    urinary: PROCEDURAL_PATHS.urinary,
  },
  illustrative: [],
}

/** Load input for the whole fixture body, with names for the hover chip. */
export function createFixtureInput(overrides: Partial<LivingLoadInput> = {}): LivingLoadInput {
  return {
    layers: FIXTURE_MANIFEST.layers.map((layer) => ({
      key: layer.key as LivingLayerKey,
      url: `/${layer.file}`,
    })),
    organs: [
      { slug: 'heart', name: 'Heart', system: { slug: 'cardiovascular', color: '#d1584f' } },
      { slug: 'lungs', name: 'Lungs', system: { slug: 'respiratory', color: '#5a8fd1' } },
      { slug: 'stomach', name: 'Stomach', system: { slug: 'digestive', color: '#c89a4a' } },
      { slug: 'diaphragm', name: 'Diaphragm' },
      { slug: 'liver', name: 'Liver' },
      { slug: 'pancreas', name: 'Pancreas' },
      { slug: 'intestine', name: 'Intestine' },
      { slug: 'kidneys', name: 'Kidneys' },
      { slug: 'urinary-bladder', name: 'Urinary bladder' },
      { slug: 'brain', name: 'Brain' },
    ],
    paths: FIXTURE_MANIFEST.paths,
    ...overrides,
  }
}

/**
 * A hand-cranked `requestAnimationFrame`. `step(ms)` runs every pending
 * callback with a clock advanced by `ms`, exactly as a browser would at the
 * next vsync, so a test can count frames and assert that none are pending.
 */
export class ManualFrames {
  #next = 1
  #time = 1000
  readonly #pending = new Map<number, (time: number) => void>()
  requested = 0

  readonly request = (callback: (time: number) => void): number => {
    const handle = this.#next++
    this.#pending.set(handle, callback)
    this.requested += 1
    return handle
  }

  readonly cancel = (handle: number): void => {
    this.#pending.delete(handle)
  }

  readonly now = (): number => this.#time

  get pending(): number {
    return this.#pending.size
  }

  get time(): number {
    return this.#time
  }

  /** Advances the clock by `ms` and runs what was pending at that moment. */
  step(ms = 16): number {
    this.#time += ms
    const callbacks = [...this.#pending.values()]
    this.#pending.clear()
    for (const callback of callbacks) callback(this.#time)
    return callbacks.length
  }

  /** Runs up to `max` frames of `ms` each while any are pending; returns how many ran. */
  run(frames: number, ms = 16): number {
    let ran = 0
    for (let i = 0; i < frames && this.pending > 0; i++) ran += this.step(ms)
    return ran
  }
}

/**
 * Procedural fixtures for the Body Atlas suite: a tiny body in the C1 layer
 * shape (scene → `<layer>` → parts named `<layer>__<part>`, organs as
 * `<slug>` → `<slug>__<structure>`), in atlas space, plus a loader that serves
 * it. Test-only; not exported from `../index.ts`.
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
import { createFixtureModel } from '../../testing/fixtures'
import type { AtlasBodyDto, AtlasLayerDto, AtlasLayerKey, AtlasOrganDto, Vec3 } from '../types'

/** Where the fixture heart sits: the centre of the default framing. */
export const HEART_AT: Vec3 = [0, 1.55, 0]
export const STOMACH_AT: Vec3 = [1.3, 1.55, 0]
export const FEMUR_AT: Vec3 = [-1.3, 1.55, 0]
export const SKULL_AT: Vec3 = [0, 3.9, 0]

function mesh(name: string, geometry: BufferGeometry, material: Material, at: Vec3): Mesh {
  const m = new Mesh(geometry, material)
  m.name = name
  m.position.set(at[0], at[1], at[2])
  return m
}

function layerScene(key: AtlasLayerKey, parts: readonly (Mesh | Group)[]): Group {
  const scene = new Group()
  scene.name = key
  const root = new Group()
  // GLTFLoader renames the root node when the scene already carries the name.
  root.name = `${key}_1`
  root.add(...parts)
  scene.add(root)
  return scene
}

function organ(slug: string, structures: readonly Mesh[]): Group {
  const group = new Group()
  group.name = slug
  group.add(...structures)
  return group
}

function textured(color: number): MeshStandardMaterial {
  const texture = new DataTexture(new Uint8Array([200, 120, 110, 255]), 1, 1, RGBAFormat)
  texture.needsUpdate = true
  return new MeshStandardMaterial({ color, map: texture })
}

export function createLayerScene(key: AtlasLayerKey): Group {
  const plain = (color: number): MeshStandardMaterial => new MeshStandardMaterial({ color })
  switch (key) {
    case 'skin':
      return layerScene('skin', [
        mesh('skin__whole-body', new SphereGeometry(4.2, 24, 16), plain(0xe0b8a0), [0, 1.2, 0]),
      ])
    case 'skeleton': {
      const bone = plain(0xe8dcc8)
      return layerScene('skeleton', [
        mesh('skeleton__skull', new SphereGeometry(0.4, 16, 12), bone, SKULL_AT),
        mesh('skeleton__femur-left', new BoxGeometry(0.4, 0.8, 0.4), bone, FEMUR_AT),
        mesh('skeleton__hyoid', new BoxGeometry(0.1, 0.1, 0.1), bone, [0, 3.4, 0.2]),
      ])
    }
    case 'nerves':
      return layerScene('nerves', [
        mesh(
          'nerves__spinal-cord',
          new CylinderGeometry(0.05, 0.05, 3, 8),
          plain(0xe3c14b),
          [0, 1.5, -0.6],
        ),
      ])
    case 'organs': {
      // Heart and stomach share a material on purpose: selecting one must not light the other.
      const shared = textured(0xc85a50)
      return layerScene('organs', [
        organ('heart', [
          mesh('heart__left-ventricle', new SphereGeometry(0.5, 16, 12), shared, HEART_AT),
        ]),
        organ('stomach', [
          mesh('stomach__body', new SphereGeometry(0.35, 16, 12), shared, STOMACH_AT),
        ]),
        organ('larynx', [
          mesh(
            'larynx__epiglottis',
            new BoxGeometry(0.1, 0.1, 0.1),
            plain(0xd0a0a0),
            [0, 3.4, 0.2],
          ),
        ]),
        organ('uterus', [
          mesh('uterus__body', new SphereGeometry(0.2, 12, 8), plain(0xc07080), [0, 0.4, 0]),
        ]),
        organ('testes', [
          mesh('testes__left', new SphereGeometry(0.12, 12, 8), plain(0xc09080), [0, -0.4, 0.3]),
        ]),
      ])
    }
    default:
      return layerScene(key, [
        mesh(`${key}__part`, new BoxGeometry(0.2, 0.2, 0.2), plain(0x999999), [0, -3, 0]),
      ])
  }
}

export interface AtlasFixtureLoader extends ModelLoader {
  readonly requests: string[]
}

/**
 * Serves `/body/<layer>.glb` with the fixture layer and any other URL with the
 * FIT-space fixture sphere; a URL containing "missing" 404s.
 */
export function createAtlasLoader(delayMs = 0): AtlasFixtureLoader {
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
        onProgress?.({ loaded: 512, total: 1024 } as ProgressEvent)
        const layer = /\/body\/([a-z]+)\.glb$/.exec(url)?.[1] as AtlasLayerKey | undefined
        onLoad({ scene: layer === undefined ? createFixtureModel() : createLayerScene(layer) })
      }, delayMs)
    },
  }
}

export function layer(key: AtlasLayerKey, overrides: Partial<AtlasLayerDto> = {}): AtlasLayerDto {
  const systems: Partial<Record<AtlasLayerKey, string | null>> = {
    skin: 'integumentary',
    skeleton: 'musculoskeletal',
    nerves: 'nervous',
    organs: null,
  }
  return {
    key,
    url: `/body/${key}.glb`,
    bytes: 1000,
    visible: key !== 'nerves',
    system: systems[key] ?? null,
    ...(key === 'organs'
      ? {
          nodeSystems: {
            heart: 'cardiovascular',
            stomach: 'digestive',
            larynx: 'respiratory',
            uterus: 'reproductive',
            testes: 'reproductive',
          },
          sexNodes: { uterus: 'female', testes: 'male' },
        }
      : {}),
    ...(key === 'skeleton' ? { redundantNodes: ['skeleton__hyoid'] } : {}),
    ...overrides,
  }
}

export function organDto(
  slug: string,
  system: string,
  parts: readonly [AtlasLayerKey, string][],
  overrides: Partial<AtlasOrganDto> = {},
): AtlasOrganDto {
  return {
    id: `org_${slug}`,
    slug,
    name: slug.charAt(0).toUpperCase() + slug.slice(1).replace(/-/g, ' '),
    system: { slug: system, name: system, color: '#d1584f' },
    accentColor: '#d1584f',
    sex: null,
    source: { kind: 'layer', parts: parts.map(([layerKey, node]) => ({ layer: layerKey, node })) },
    ...overrides,
  }
}

export const HEART = organDto('heart', 'cardiovascular', [['organs', 'heart']])
export const STOMACH = organDto('stomach', 'digestive', [['organs', 'stomach']])
export const SKULL = organDto('skull', 'musculoskeletal', [['skeleton', 'skeleton__skull']])
export const SKIN = organDto('skin', 'integumentary', [['skin', 'skin__whole-body']])
export const SPINAL_CORD = organDto('spinal-cord', 'nervous', [['nerves', 'nerves__spinal-cord']])
export const LARYNX = organDto('larynx', 'respiratory', [
  ['organs', 'larynx'],
  ['skeleton', 'skeleton__hyoid'],
])
export const UTERUS = organDto('uterus', 'reproductive', [['organs', 'uterus']], { sex: 'female' })
export const TESTES = organDto('testes', 'reproductive', [['organs', 'testes']], { sex: 'male' })

export function createFixtureBody(overrides: Partial<AtlasBodyDto> = {}): AtlasBodyDto {
  return {
    layers: [layer('skin'), layer('skeleton'), layer('nerves'), layer('organs')],
    organs: [HEART, STOMACH, SKULL, SKIN, SPINAL_CORD, LARYNX, UTERUS, TESTES],
    ...overrides,
  }
}

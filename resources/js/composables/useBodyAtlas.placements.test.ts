import { afterAll, describe, expect, it } from 'vitest'
import {
  DoubleSide,
  Euler,
  Mesh,
  MeshBasicMaterial,
  Raycaster,
  Vector3,
  type BufferGeometry,
} from 'three'
import { createBodyShell, type AtlasPlacement } from '@/anatomy/atlas'
import PLACEMENTS_JSON from '../../../tests/Fixtures/atlas-placements.json'

/**
 * Visual QA without a browser: do the atlas placements put every organ inside
 * the body, and in anatomically sensible places relative to each other?
 *
 * Nothing here can see pixels, so each organ is modelled from two real inputs:
 *
 * - its **proportions**, read from the GLB itself. glTF requires min/max on the
 *   POSITION accessor, and every model is centred on its origin, so
 *   (max - min) / longest gives the organ's extent along each axis as a
 *   fraction of the longest one. Times `size`, that is its box in atlas units.
 * - the **body shell**, built by the real `createBodyShell`. A point is inside
 *   the body when a ray cast from it in each of the six axis directions hits
 *   the shell; a point outside misses in at least one.
 *
 * The placements under test are tests/Fixtures/atlas-placements.json — the
 * values this suite verified. tests/Feature/Atlas/AtlasPlacementsTest.php
 * checks OrganEditorialSeeder against the same file.
 */

type Placement = AtlasPlacement & { readonly mirror?: boolean }

const PLACEMENTS = Object.fromEntries(
  Object.entries(PLACEMENTS_JSON as Record<string, unknown>).filter(
    ([slug]) => !slug.startsWith('_'),
  ),
) as Record<string, Placement>

/**
 * Node's fs, reached without typing the whole front end against @types/node
 * (tsconfig types are `vite/client` only). Vitest runs from the repo root, so
 * the paths below are root-relative.
 */
const fs = (await import(/* @vite-ignore */ ['node', 'fs'].join(':'))) as {
  readFileSync(path: string): Uint8Array
}

/** Extent along x/y/z as a fraction of the longest axis, from the GLB header. */
function proportions(slug: string): Vector3 {
  const glb = fs.readFileSync(`public/models/${slug}.glb`)
  // GLB: 12-byte header, then the JSON chunk's length (uint32 LE), type, and body.
  const jsonLength = new DataView(glb.buffer, glb.byteOffset, glb.byteLength).getUint32(12, true)
  const gltf = JSON.parse(new TextDecoder().decode(glb.subarray(20, 20 + jsonLength))) as {
    meshes: { primitives: { attributes: { POSITION: number } }[] }[]
    accessors: { min: number[]; max: number[] }[]
  }
  const min = new Vector3()
  const max = new Vector3()
  min.set(Infinity, Infinity, Infinity)
  max.set(-Infinity, -Infinity, -Infinity)
  for (const mesh of gltf.meshes) {
    for (const primitive of mesh.primitives) {
      const accessor = gltf.accessors[primitive.attributes.POSITION]!
      min.min(new Vector3(...(accessor.min as [number, number, number])))
      max.max(new Vector3(...(accessor.max as [number, number, number])))
    }
  }
  const extent = max.sub(min)
  return extent.divideScalar(Math.max(extent.x, extent.y, extent.z))
}

interface OrganBox {
  readonly slug: string
  readonly centre: Vector3
  /** Half-extents in the organ's own frame. */
  readonly half: Vector3
  readonly rotation: Euler
  /** World-space axis-aligned bounds of the rotated box. */
  readonly min: Vector3
  readonly max: Vector3
}

function boxFor(slug: string, placement: Placement, mirrored = false): OrganBox {
  const [x, y, z] = placement.position
  const [rx, ry, rz] = placement.rotation
  const centre = new Vector3(mirrored ? -x : x, y, z)
  const rotation = mirrored ? new Euler(rx, -ry, -rz) : new Euler(rx, ry, rz)
  const half = proportions(slug).multiplyScalar(placement.size / 2)
  const min = new Vector3(Infinity, Infinity, Infinity)
  const max = new Vector3(-Infinity, -Infinity, -Infinity)
  for (const sx of [-1, 1]) {
    for (const sy of [-1, 1]) {
      for (const sz of [-1, 1]) {
        const corner = new Vector3(sx * half.x, sy * half.y, sz * half.z)
          .applyEuler(rotation)
          .add(centre)
        min.min(corner)
        max.max(corner)
      }
    }
  }
  return { slug, centre, half, rotation, min, max }
}

/**
 * Where the organ's surface is at its widest: the six axis extremes of its
 * ellipsoid, and the four extremes on the diagonals of its horizontal section
 * (the corners of a box are empty air for every organ here, so they are not
 * tested).
 */
function surfaceSamples(box: OrganBox): Vector3[] {
  const d = Math.SQRT1_2
  const local: [number, number, number][] = [
    [1, 0, 0],
    [-1, 0, 0],
    [0, 1, 0],
    [0, -1, 0],
    [0, 0, 1],
    [0, 0, -1],
    [d, 0, d],
    [d, 0, -d],
    [-d, 0, d],
    [-d, 0, -d],
  ]
  return local.map(([x, y, z]) =>
    new Vector3(x * box.half.x, y * box.half.y, z * box.half.z)
      .applyEuler(box.rotation)
      .add(box.centre),
  )
}

/** Inside the organ's ellipsoid (the organ's rough solid volume)? */
function insideEllipsoid(point: Vector3, box: OrganBox): boolean {
  const local = point
    .clone()
    .sub(box.centre)
    .applyEuler(new Euler(-box.rotation.x, -box.rotation.y, -box.rotation.z, 'ZYX'))
  return (local.x / box.half.x) ** 2 + (local.y / box.half.y) ** 2 + (local.z / box.half.z) ** 2 < 1
}

const shell = createBodyShell({ skeleton: false })
const skin = shell.group.children.find(
  (child): child is Mesh<BufferGeometry> => child instanceof Mesh,
)!
// Double-sided for the test only: from inside the body every ray meets a back face.
const probe = new Mesh(skin.geometry, new MeshBasicMaterial({ side: DoubleSide }))
const raycaster = new Raycaster()
const DIRECTIONS = [
  new Vector3(1, 0, 0),
  new Vector3(-1, 0, 0),
  new Vector3(0, 1, 0),
  new Vector3(0, -1, 0),
  new Vector3(0, 0, 1),
  new Vector3(0, 0, -1),
]

function enclosedByBody(point: Vector3): boolean {
  return DIRECTIONS.every((direction) => {
    raycaster.set(point, direction)
    return raycaster.intersectObject(probe, false).length > 0
  })
}

afterAll(() => {
  shell.dispose()
  probe.material.dispose()
})

const boxes = Object.fromEntries(
  Object.entries(PLACEMENTS).map(([slug, placement]) => [slug, boxFor(slug, placement)]),
) as Record<string, OrganBox>

function organ(slug: string): OrganBox {
  const box = boxes[slug]
  if (box === undefined) throw new Error(`No placement for ${slug}.`)
  return box
}

describe('atlas placements', () => {
  it('covers every published organ except skin, which is the shell', () => {
    expect(Object.keys(PLACEMENTS).sort()).toEqual([
      'brain',
      'eyeball',
      'heart',
      'intestine',
      'kidneys',
      'liver',
      'lungs',
      'pancreas',
    ])
  })

  it.each(Object.keys(PLACEMENTS))('puts the %s inside the body shell', (slug) => {
    const placement = PLACEMENTS[slug]!
    const instances = [boxFor(slug, placement)]
    if (placement.mirror === true) instances.push(boxFor(slug, placement, true))

    for (const box of instances) {
      expect(enclosedByBody(box.centre), `${slug} centre`).toBe(true)
      for (const point of surfaceSamples(box)) {
        expect(
          enclosedByBody(point),
          `${slug} surface point ${point.toArray().map((v) => v.toFixed(2))}`,
        ).toBe(true)
      }
    }
  })

  it('keeps every organ within the torso-and-head envelope (feet to crown)', () => {
    for (const box of Object.values(boxes)) {
      expect(box.min.y).toBeGreaterThan(-0.45) // above the perineum
      expect(box.max.y).toBeLessThan(5) // below the crown
    }
  })

  it('seats the brain in the head, above the chin and eyes', () => {
    const brain = organ('brain')
    expect(brain.min.y).toBeGreaterThan(3.9) // chin ≈ 3.7
    expect(brain.centre.y).toBeGreaterThan(organ('eyeball').centre.y)
    expect(Math.abs(brain.centre.x)).toBeLessThan(0.02)
  })

  it('puts the eyes at the front of the head, one each side, clear of the brain', () => {
    const eye = organ('eyeball')
    const mirrored = boxFor('eyeball', PLACEMENTS['eyeball']!, true)
    expect(PLACEMENTS['eyeball']!.mirror).toBe(true)
    expect(eye.centre.z).toBeGreaterThan(0.3)
    expect(Math.sign(eye.centre.x)).toBe(-Math.sign(mirrored.centre.x))
    expect(Math.abs(eye.centre.x)).toBeGreaterThan(0.12) // not fused at the midline
    expect(insideEllipsoid(eye.centre, organ('brain'))).toBe(false)
  })

  it('places the heart between the lungs, left of centre, resting on the diaphragm', () => {
    const heart = organ('heart')
    const lungs = organ('lungs')
    expect(heart.centre.x).toBeGreaterThan(0) // patient's left
    expect(heart.centre.x).toBeLessThan(lungs.max.x * 0.4)
    expect(heart.centre.y).toBeGreaterThan(lungs.min.y)
    expect(heart.centre.y).toBeLessThan(lungs.centre.y)
    expect(heart.min.y).toBeGreaterThan(lungs.min.y - 0.05)
    expect(heart.centre.z).toBeGreaterThanOrEqual(lungs.centre.z) // anterior mediastinum
  })

  it('tucks the liver under the right diaphragm, below the heart', () => {
    const liver = organ('liver')
    const heart = organ('heart')
    const lungs = organ('lungs')
    expect(liver.centre.x).toBeLessThan(0) // patient's right
    expect(liver.max.y).toBeLessThan(heart.centre.y)
    expect(liver.max.y).toBeGreaterThan(lungs.min.y) // touching the diaphragm, not floating low
    expect(liver.centre.y).toBeLessThan(lungs.min.y)
    expect(insideEllipsoid(heart.centre, liver)).toBe(false)
    expect(insideEllipsoid(liver.centre, heart)).toBe(false)
  })

  it('keeps the kidneys posterior and the pancreas in front of them', () => {
    const kidneys = organ('kidneys')
    const pancreas = organ('pancreas')
    expect(kidneys.centre.z).toBeLessThan(0)
    expect(kidneys.centre.y).toBeGreaterThan(1.0) // above the navel (≈ 1.2) band
    expect(kidneys.centre.y).toBeLessThan(organ('heart').min.y)
    expect(pancreas.centre.z).toBeGreaterThan(kidneys.centre.z)
    expect(pancreas.centre.y).toBeLessThan(organ('liver').centre.y)
  })

  it('fills the abdomen below with the intestine, clear of the organs above it', () => {
    const intestine = organ('intestine')
    expect(intestine.centre.y).toBeLessThan(organ('pancreas').centre.y)
    expect(intestine.max.y).toBeLessThan(organ('liver').centre.y)
    for (const slug of ['liver', 'kidneys', 'pancreas', 'heart']) {
      expect(insideEllipsoid(organ(slug).centre, intestine), slug).toBe(false)
      expect(insideEllipsoid(intestine.centre, organ(slug)), slug).toBe(false)
    }
  })
})

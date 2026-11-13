/**
 * Where a condition sits on an organ.
 *
 * The shader does the per-vertex and per-pixel work; this file decides the
 * handful of positions that feed it — the subject's centre and bounds, the
 * region around a single-mesh anchor, where a tumour rises, which way a
 * fracture runs — and samples points on the surface for stones and cysts. All
 * of it is seeded, so one seed on one organ always lands in the same place.
 *
 * Positions are in world space, which in the viewer is FIT_SIZE pivot space.
 */

import { Box3, BufferGeometry, Mesh, Vector3, type Object3D } from 'three'
import { createRandom, type PresetSpec } from './presets'
import type { PatchGeometry } from './materialPatch'

export interface SurfaceSample {
  readonly position: Vector3
  readonly normal: Vector3
}

/** What the condition is applied to, resolved by the viewer. */
export interface PathologySubject {
  /** Every mesh the effect covers — the whole organ, or one structure's meshes. */
  readonly meshes: readonly Mesh[]
  /** Bounds of those meshes, FIT space. */
  readonly bounds: Box3
  /** A single-mesh anchor to fade the effect around, or null. */
  readonly anchor: Vector3 | null
  /** True when the subject is one structure's own geometry, not the whole organ. */
  readonly isStructure: boolean
}

/**
 * What the controller knows about how the subject will be seen, beyond its
 * geometry. Both optional: without them placement is exactly as authored.
 */
export interface PlacementView {
  /** True when a surface point can be seen from the home camera. */
  readonly visible?: (point: Vector3) => boolean
  /** `meanThickness` of the subject, FIT units. */
  readonly thickness?: number
}

/** Every mesh at or under `root`, in traversal order (deterministic). */
export function collectMeshes(root: Object3D): Mesh[] {
  const meshes: Mesh[] = []
  root.traverse((object) => {
    if (object instanceof Mesh) meshes.push(object)
  })
  return meshes
}

export function boundsOf(meshes: readonly Mesh[]): Box3 {
  const box = new Box3()
  for (const mesh of meshes) box.expandByObject(mesh)
  return box
}

/**
 * How thick the subject is, FIT units: `3 × volume / area`, which is the radius
 * for a ball and 1.5 × the radius for a long tube. Summed over every mesh, so a
 * row of teeth reads as one tooth's thickness, not the span of the jaw.
 *
 * The presets are authored for organ-sized subjects (a kidney is about 1 thick).
 * A nerve, a vein or a vocal fold is fifty times thinner, and a 0.09 swell that
 * reads as "puffy" on a kidney turns a nerve into a hosepipe — so the patch
 * scales relief and displacement by this (see `featureScale`). Open meshes give
 * a smaller signed volume and therefore err thin, which is the safe side.
 */
export function meanThickness(meshes: readonly Mesh[]): number {
  let volume = 0
  let area = 0
  const a = new Vector3()
  const b = new Vector3()
  const c = new Vector3()
  const ab = new Vector3()
  const ac = new Vector3()
  for (const mesh of meshes) {
    const position = mesh.geometry.getAttribute('position')
    if (position === undefined) continue
    mesh.updateWorldMatrix(true, false)
    const index = mesh.geometry.getIndex()
    const triangles = index === null ? Math.floor(position.count / 3) : Math.floor(index.count / 3)
    let meshVolume = 0
    for (let t = 0; t < triangles; t += 1) {
      const i0 = index === null ? t * 3 : index.getX(t * 3)
      const i1 = index === null ? t * 3 + 1 : index.getX(t * 3 + 1)
      const i2 = index === null ? t * 3 + 2 : index.getX(t * 3 + 2)
      a.fromBufferAttribute(position, i0).applyMatrix4(mesh.matrixWorld)
      b.fromBufferAttribute(position, i1).applyMatrix4(mesh.matrixWorld)
      c.fromBufferAttribute(position, i2).applyMatrix4(mesh.matrixWorld)
      meshVolume += a.dot(ab.copy(b).cross(c)) / 6
      area += ab.subVectors(b, a).cross(ac.subVectors(c, a)).length() * 0.5
    }
    volume += Math.abs(meshVolume)
  }
  return area > 0 ? (3 * volume) / area : 0
}

/** Thickness a preset was authored at: an organ, FIT units. */
export const AUTHORED_THICKNESS = 0.8

/**
 * 0–1: how much of a preset's absolute relief and displacement a subject of
 * this thickness can carry. 1 for organ-sized subjects, down to 0.06 for the
 * thinnest nerve, so a swelling stays a swelling.
 */
export function featureScale(thickness: number): number {
  if (!(thickness > 0)) return 1
  return Math.min(1, Math.max(0.06, thickness / AUTHORED_THICKNESS))
}

/**
 * 0–1: how much of a preset's swelling and growth a subject carries. Four
 * times `featureScale`, capped: a nerve may thicken by half its own width
 * (that is what makes it read at whole-body scale), where the same share of
 * a kidney-sized swell would be absurd.
 */
export function shapeScale(thickness: number): number {
  return Math.min(1, featureScale(thickness) * 4)
}

/** Area-weighted cumulative distribution over a geometry's triangles, local space. */
const areaTables = new WeakMap<BufferGeometry, Float64Array>()

function areaTable(geometry: BufferGeometry): Float64Array {
  const cached = areaTables.get(geometry)
  if (cached !== undefined) return cached

  const position = geometry.getAttribute('position')
  const index = geometry.getIndex()
  const triangles = index === null ? Math.floor(position.count / 3) : Math.floor(index.count / 3)
  const table = new Float64Array(triangles)
  const a = new Vector3()
  const b = new Vector3()
  const c = new Vector3()
  let total = 0

  for (let t = 0; t < triangles; t += 1) {
    const i0 = index === null ? t * 3 : index.getX(t * 3)
    const i1 = index === null ? t * 3 + 1 : index.getX(t * 3 + 1)
    const i2 = index === null ? t * 3 + 2 : index.getX(t * 3 + 2)
    a.fromBufferAttribute(position, i0)
    b.fromBufferAttribute(position, i1)
    c.fromBufferAttribute(position, i2)
    total += b.sub(a).cross(c.sub(a)).length() * 0.5
    table[t] = total
  }

  areaTables.set(geometry, table)
  return table
}

function pickTriangle(table: Float64Array, value: number): number {
  let low = 0
  let high = table.length - 1
  while (low < high) {
    const mid = (low + high) >> 1
    if ((table[mid] ?? 0) < value) low = mid + 1
    else high = mid
  }
  return low
}

/**
 * Seeded, area-weighted points on the surface of `meshes`, in world space.
 *
 * `accept` filters candidates (a region, say); up to `count × 40` candidates are
 * drawn, so a filter that rejects almost everything returns fewer points rather
 * than looping forever.
 */
export function sampleSurface(
  meshes: readonly Mesh[],
  count: number,
  random: () => number,
  accept: (position: Vector3) => boolean = () => true,
): SurfaceSample[] {
  const usable = meshes.filter((mesh) => mesh.geometry.getAttribute('position') !== undefined)
  if (usable.length === 0 || count <= 0) return []

  const tables = usable.map((mesh) => {
    mesh.updateWorldMatrix(true, false)
    const table = areaTable(mesh.geometry)
    const scale = mesh.matrixWorld.getMaxScaleOnAxis()
    return { mesh, table, weight: (table[table.length - 1] ?? 0) * scale * scale }
  })
  const totalWeight = tables.reduce((sum, entry) => sum + entry.weight, 0)
  if (totalWeight <= 0) return []

  const samples: SurfaceSample[] = []
  const a = new Vector3()
  const b = new Vector3()
  const c = new Vector3()

  for (let attempt = 0; attempt < count * 40 && samples.length < count; attempt += 1) {
    let pick = random() * totalWeight
    let entry = tables[0]!
    for (const candidate of tables) {
      entry = candidate
      if (pick < candidate.weight) break
      pick -= candidate.weight
    }

    const { mesh, table } = entry
    if (table.length === 0) continue
    const triangle = pickTriangle(table, random() * (table[table.length - 1] ?? 0))
    const position = mesh.geometry.getAttribute('position')
    const index = mesh.geometry.getIndex()
    const i0 = index === null ? triangle * 3 : index.getX(triangle * 3)
    const i1 = index === null ? triangle * 3 + 1 : index.getX(triangle * 3 + 1)
    const i2 = index === null ? triangle * 3 + 2 : index.getX(triangle * 3 + 2)
    a.fromBufferAttribute(position, i0).applyMatrix4(mesh.matrixWorld)
    b.fromBufferAttribute(position, i1).applyMatrix4(mesh.matrixWorld)
    c.fromBufferAttribute(position, i2).applyMatrix4(mesh.matrixWorld)

    let u = random()
    let v = random()
    if (u + v > 1) {
      u = 1 - u
      v = 1 - v
    }
    const point = a
      .clone()
      .addScaledVector(b.clone().sub(a), u)
      .addScaledVector(c.clone().sub(a), v)
    if (!accept(point)) continue

    const normal = b.clone().sub(a).cross(c.clone().sub(a))
    if (normal.lengthSq() === 0) continue
    samples.push({ position: point, normal: normal.normalize() })
  }

  return samples
}

/**
 * The surface point nearest `target`, with its outward normal, from a seeded
 * sample of the surface. Anchors are already snapped to the surface; this is for
 * placing things *under* one, so an approximate nearest point is plenty.
 */
export function nearestSurface(
  meshes: readonly Mesh[],
  target: Vector3,
  random: () => number,
): SurfaceSample | null {
  const samples = sampleSurface(meshes, 600, random)
  let best: SurfaceSample | null = null
  let bestDistance = Infinity
  for (const sample of samples) {
    const distance = sample.position.distanceToSquared(target)
    if (distance < bestDistance) {
      bestDistance = distance
      best = sample
    }
  }
  return best
}

/** Seed → a noise-space offset, so two seeds give unrelated patterns. */
export function seedOffset(seed: number): Vector3 {
  const random = createRandom(seed * 7 + 13)
  return new Vector3(random() * 97, random() * 97, random() * 97)
}

/**
 * Everything positional the shader needs for one preset on one subject.
 *
 * - Region: a single-mesh anchor becomes a soft sphere of the preset's radius.
 * - Lump: rises at the anchor, or at a seeded point on the surface that faces
 *   the default camera (+z), so a student sees it without hunting for it.
 * - Crack: a plane across the subject's longest axis, tilted by the seed, through
 *   the anchor or the subject's centre.
 */
export function placeCondition(
  spec: PresetSpec,
  subject: PathologySubject,
  seed: number,
  view: PlacementView = {},
): PatchGeometry {
  const random = createRandom(seed)
  const bounds = subject.bounds.isEmpty()
    ? new Box3(new Vector3(-1, -1, -1), new Vector3(1, 1, 1))
    : subject.bounds
  const centre = bounds.getCenter(new Vector3())
  const size = bounds.getSize(new Vector3())

  const region =
    subject.anchor === null ? null : { centre: subject.anchor.clone(), radius: spec.regionRadius }

  let lumpCentre: Vector3 | null = null
  if (spec.lump !== undefined) {
    if (subject.anchor !== null) {
      lumpCentre = subject.anchor.clone()
    } else {
      const facing = (point: Vector3): boolean => {
        const z = (point.z - centre.z) / Math.max(size.z / 2, 1e-3)
        const y = (point.y - centre.y) / Math.max(size.y / 2, 1e-3)
        return z > 0.35 && Math.abs(y) < 0.6
      }
      // Where a student looking from the home camera can actually see it: on a
      // per-structure organ the front of the structure is often under its
      // neighbours (a tongue under the palate, a lobe under a gland).
      const visible = view.visible
      const seen =
        visible === undefined
          ? undefined
          : (sampleSurface(
              subject.meshes,
              1,
              random,
              (point) => facing(point) && visible(point),
            )[0] ?? sampleSurface(subject.meshes, 1, random, visible)[0])
      const front = seen ?? sampleSurface(subject.meshes, 1, random, facing)[0]
      lumpCentre = front?.position.clone() ?? centre.clone().setZ(bounds.max.z)
    }
  }

  let crack: PatchGeometry['crack'] = null
  if (spec.crack !== undefined) {
    const axis = longestAxis(size)
    const normal = axis.clone()
    const tiltA = (random() - 0.5) * 0.7
    const tiltB = (random() - 0.5) * 0.7
    const side = Math.abs(axis.y) > 0.9 ? new Vector3(1, 0, 0) : new Vector3(0, 1, 0)
    const other = axis.clone().cross(side).normalize()
    normal.addScaledVector(side, tiltA).addScaledVector(other, tiltB).normalize()
    const aim = centre.clone().addScaledVector(axis, (random() - 0.5) * 0.4 * size.dot(axis))
    // Through the subject itself: the middle of a row of ribs or a pair of
    // temporal bones is empty space, and a crack there cracks nothing.
    const through =
      subject.anchor ?? nearestSample(subject.meshes, aim, random, view.visible) ?? aim
    const tangent = side.clone().addScaledVector(normal, -side.dot(normal)).normalize()
    crack = { normal, constant: normal.dot(through), tangent }
  }

  return {
    centre: region?.centre.clone() ?? centre,
    boundsMin: bounds.min.clone(),
    boundsMax: bounds.max.clone(),
    region,
    lumpCentre,
    crack,
    seedOffset: seedOffset(seed),
    thickness: view.thickness ?? AUTHORED_THICKNESS,
  }
}

/** The seeded surface point nearest `aim`, preferring points the camera can see. */
function nearestSample(
  meshes: readonly Mesh[],
  aim: Vector3,
  random: () => number,
  visible?: (point: Vector3) => boolean,
): Vector3 | null {
  const all = sampleSurface(meshes, 48, random)
  const seen = visible === undefined ? all : all.filter((sample) => visible(sample.position))
  const pool = seen.length > 0 ? seen : all
  let best: Vector3 | null = null
  let distance = Infinity
  for (const sample of pool) {
    const d = sample.position.distanceToSquared(aim)
    if (d < distance) {
      distance = d
      best = sample.position
    }
  }
  return best?.clone() ?? null
}

function longestAxis(size: Vector3): Vector3 {
  if (size.x >= size.y && size.x >= size.z) return new Vector3(1, 0, 0)
  if (size.y >= size.z) return new Vector3(0, 1, 0)
  return new Vector3(0, 0, 1)
}

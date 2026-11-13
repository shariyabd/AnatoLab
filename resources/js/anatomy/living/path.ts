/**
 * An ordered polyline in atlas space, sampled by arc length.
 *
 * C1 ships every flow route (`manifest.paths`) as a plain list of points. The
 * effects move hundreds of particles along them every frame, so sampling must
 * not allocate: `sampleInto` writes into a caller-owned vector, and the lookup
 * is a binary search over precomputed cumulative lengths.
 */

import { Vector3 } from 'three'
import type { LivingPathKey, LivingPathNetworks, LivingPaths, Vec3 } from './types'

export class PolylinePath {
  readonly length: number
  readonly #points: Float32Array
  readonly #cumulative: Float32Array
  readonly #count: number

  constructor(points: readonly Vec3[]) {
    // Drop consecutive duplicates: a zero-length segment breaks the search.
    const kept: Vec3[] = []
    for (const point of points) {
      const last = kept.at(-1)
      if (
        last === undefined ||
        Math.hypot(point[0] - last[0], point[1] - last[1], point[2] - last[2]) > 1e-6
      ) {
        kept.push(point)
      }
    }

    this.#count = kept.length
    this.#points = new Float32Array(kept.length * 3)
    this.#cumulative = new Float32Array(Math.max(1, kept.length))
    let total = 0
    kept.forEach((point, index) => {
      this.#points[index * 3] = point[0]
      this.#points[index * 3 + 1] = point[1]
      this.#points[index * 3 + 2] = point[2]
      if (index > 0) {
        const previous = kept[index - 1]!
        total += Math.hypot(point[0] - previous[0], point[1] - previous[1], point[2] - previous[2])
      }
      this.#cumulative[index] = total
    })
    this.length = total
  }

  /** A path needs two distinct points to carry anything. */
  get usable(): boolean {
    return this.#count >= 2 && this.length > 0
  }

  get pointCount(): number {
    return this.#count
  }

  /** The path's vertices (after de-duplication), as fresh tuples. */
  toPoints(): Vec3[] {
    const points: Vec3[] = []
    for (let i = 0; i < this.#count; i++) {
      points.push([this.#points[i * 3]!, this.#points[i * 3 + 1]!, this.#points[i * 3 + 2]!])
    }
    return points
  }

  /** Writes the point at arc-length fraction `u` (clamped to 0..1) into `out`. */
  sampleInto(u: number, out: Vector3): Vector3 {
    if (this.#count === 0) return out.set(0, 0, 0)
    if (this.#count === 1 || this.length === 0) {
      return out.set(this.#points[0]!, this.#points[1]!, this.#points[2]!)
    }

    const distance = Math.min(1, Math.max(0, u)) * this.length
    let low = 0
    let high = this.#count - 1
    while (high - low > 1) {
      const mid = (low + high) >> 1
      if (this.#cumulative[mid]! <= distance) low = mid
      else high = mid
    }

    const start = this.#cumulative[low]!
    const span = this.#cumulative[high]! - start
    const t = span > 0 ? (distance - start) / span : 0
    const a = low * 3
    const b = high * 3
    return out.set(
      this.#points[a]! + (this.#points[b]! - this.#points[a]!) * t,
      this.#points[a + 1]! + (this.#points[b + 1]! - this.#points[a + 1]!) * t,
      this.#points[a + 2]! + (this.#points[b + 2]! - this.#points[a + 2]!) * t,
    )
  }

  /** Arc-length fraction of the path point nearest to `target`. */
  nearestFraction(target: Vector3): number {
    if (!this.usable) return 0
    let best = Number.POSITIVE_INFINITY
    let bestDistance = 0
    for (let i = 0; i < this.#count - 1; i++) {
      const ax = this.#points[i * 3]!
      const ay = this.#points[i * 3 + 1]!
      const az = this.#points[i * 3 + 2]!
      const dx = this.#points[i * 3 + 3]! - ax
      const dy = this.#points[i * 3 + 4]! - ay
      const dz = this.#points[i * 3 + 5]! - az
      const lengthSq = dx * dx + dy * dy + dz * dz
      let t =
        lengthSq > 0
          ? ((target.x - ax) * dx + (target.y - ay) * dy + (target.z - az) * dz) / lengthSq
          : 0
      t = Math.min(1, Math.max(0, t))
      const px = ax + dx * t - target.x
      const py = ay + dy * t - target.y
      const pz = az + dz * t - target.z
      const d = px * px + py * py + pz * pz
      if (d < best) {
        best = d
        bestDistance = this.#cumulative[i]! + Math.sqrt(lengthSq) * t
      }
    }
    return bestDistance / this.length
  }

  /**
   * One path through several parts in order. Where a part does not start at
   * the previous part's end, the straight segment between them is part of the
   * route — the capillary bed between an arterial and a venous path.
   */
  static concat(parts: readonly (readonly Vec3[])[]): PolylinePath {
    const points: Vec3[] = []
    for (const part of parts) points.push(...part)
    return new PolylinePath(points)
  }
}

/**
 * A plausible route set in atlas space (soles -5, crown 5, +x left, +z
 * anterior), matching the atlas body shell's proportions.
 *
 * Used when the manifest has not (yet) supplied a path, and by the tests as
 * the procedural fixture. Every route is ordered in the direction of flow.
 */
export const PROCEDURAL_PATHS: Readonly<Record<LivingPathKey, readonly Vec3[]>> = {
  // Left ventricle → ascending aorta → arch → descending aorta → left iliac → femoral → ankle.
  systemicArterial: [
    [0.08, 2.3, 0.12],
    [0.06, 2.62, 0.08],
    [0.08, 2.82, 0.0],
    [0.1, 2.72, -0.16],
    [0.07, 2.35, -0.22],
    [0.05, 1.8, -0.2],
    [0.03, 1.05, -0.13],
    [0.0, 0.35, -0.05],
    [0.22, 0.0, 0.03],
    [0.33, -0.8, 0.07],
    [0.34, -1.8, 0.05],
    [0.3, -2.6, -0.04],
    [0.3, -3.6, -0.02],
    [0.3, -4.55, 0.02],
  ],
  // Left foot → femoral vein → iliac → inferior vena cava → right atrium.
  systemicVenous: [
    [0.26, -4.6, 0.1],
    [0.24, -3.6, 0.04],
    [0.26, -2.6, 0.0],
    [0.3, -1.8, 0.09],
    [0.29, -0.8, 0.1],
    [0.17, 0.0, 0.05],
    [-0.05, 0.4, -0.06],
    [-0.08, 1.1, -0.1],
    [-0.1, 1.8, -0.1],
    [-0.07, 2.2, 0.02],
    [-0.04, 2.3, 0.1],
  ],
  // Right ventricle → pulmonary trunk → right lung → back → left lung → left atrium.
  pulmonary: [
    [0.0, 2.28, 0.18],
    [0.04, 2.6, 0.12],
    [-0.12, 2.68, 0.04],
    [-0.42, 2.6, 0.0],
    [-0.52, 2.2, 0.0],
    [-0.4, 1.95, 0.02],
    [-0.12, 2.25, 0.02],
    [0.14, 2.32, 0.0],
    [0.42, 2.6, 0.0],
    [0.52, 2.2, 0.0],
    [0.4, 1.95, 0.02],
    [0.1, 2.3, 0.02],
  ],
  // Nose → pharynx → trachea → carina → right main bronchus.
  airway: [
    [0.0, 4.3, 0.42],
    [0.0, 4.15, 0.25],
    [0.0, 3.9, 0.08],
    [0.0, 3.5, 0.08],
    [0.0, 3.0, 0.04],
    [0.0, 2.72, 0.0],
    [-0.22, 2.52, 0.0],
    [-0.38, 2.3, 0.0],
  ],
  // Mouth → oesophagus → stomach → duodenum → small-intestine loops → colon → rectum.
  digestive: [
    [0.0, 3.92, 0.4],
    [0.0, 3.82, 0.14],
    [0.0, 3.4, 0.0],
    [0.02, 2.7, -0.08],
    [0.08, 2.0, -0.05],
    [0.25, 1.86, 0.05],
    [0.4, 1.72, 0.15],
    [0.1, 1.56, 0.2],
    [-0.15, 1.5, 0.1],
    [0.2, 1.22, 0.25],
    [-0.2, 1.02, 0.25],
    [0.2, 0.82, 0.25],
    [-0.2, 0.62, 0.2],
    [-0.42, 0.5, 0.15],
    [-0.46, 1.3, 0.12],
    [0.45, 1.36, 0.18],
    [0.46, 0.5, 0.1],
    [0.0, 0.1, -0.1],
  ],
  // Brain → brainstem → cervical → thoracic → lumbar cord → cauda equina.
  spinal: [
    [0.0, 4.45, 0.0],
    [0.0, 3.95, -0.1],
    [0.0, 3.5, -0.2],
    [0.0, 2.9, -0.28],
    [0.0, 2.2, -0.3],
    [0.0, 1.4, -0.28],
    [0.0, 0.6, -0.26],
  ],
  // Left kidney → ureter → bladder.
  urinary: [
    [0.36, 1.32, -0.2],
    [0.3, 1.0, -0.14],
    [0.2, 0.55, -0.06],
    [0.05, 0.18, 0.12],
  ],
}

/** Every C1 path key, in a fixed order. */
export const PATH_KEYS: readonly LivingPathKey[] = [
  'systemicArterial',
  'systemicVenous',
  'pulmonary',
  'airway',
  'digestive',
  'spinal',
  'urinary',
]

/** Builds the effect paths, filling missing or degenerate ones from the procedural set. */
export function resolvePaths(
  paths: LivingPaths,
  fallback: boolean,
): Record<LivingPathKey, PolylinePath> {
  const resolved = {} as Record<LivingPathKey, PolylinePath>
  for (const key of PATH_KEYS) {
    const given = new PolylinePath(paths[key] ?? [])
    resolved[key] = given.usable || !fallback ? given : new PolylinePath(PROCEDURAL_PATHS[key])
  }
  return resolved
}

/** A usable branch of a flow network, ready to sample. */
export interface ResolvedBranch {
  readonly id: string
  readonly path: PolylinePath
  /** The line it leaves (its first point is on that line), if any. */
  readonly from: string | null
  /** The line it drains into (its last point is on that line), if any. */
  readonly into: string | null
}

/**
 * The branches of every network, without `main` (that is `paths[key]`) and
 * without degenerate lines. Missing networks resolve to no branches: the
 * branches are an embellishment, never a fallback requirement.
 */
export function resolveBranches(
  networks: LivingPathNetworks | undefined,
): Record<LivingPathKey, readonly ResolvedBranch[]> {
  const resolved = {} as Record<LivingPathKey, readonly ResolvedBranch[]>
  for (const key of PATH_KEYS) {
    const branches: ResolvedBranch[] = []
    for (const line of networks?.[key] ?? []) {
      if (line.id === 'main') continue
      const path = new PolylinePath(line.points)
      if (!path.usable) continue
      branches.push({
        id: line.id,
        path,
        from: line.join?.start ?? null,
        into: line.join?.end ?? null,
      })
    }
    resolved[key] = branches
  }
  return resolved
}

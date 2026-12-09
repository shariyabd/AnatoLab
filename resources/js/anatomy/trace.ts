/**
 * A traced path through structures: a tube through their centres with a
 * travelling pulse (handover 21).
 *
 * This class builds and positions geometry and nothing else. Timing, the
 * `trace:step` events and the render loop belong to the viewer, which tweens
 * `setProgress` only while a trace is animating — so a finished trace costs no
 * frames (render-on-demand, docs/project-context.md §2.4). Under reduced motion
 * the viewer never calls `setProgress` and the path is drawn statically with no
 * pulse.
 *
 * Owns every geometry and material it creates and frees them in `dispose()`
 * (docs/architecture.md §5.4 rule 6).
 */

import {
  CatmullRomCurve3,
  Color,
  Group,
  Mesh,
  MeshBasicMaterial,
  SphereGeometry,
  TubeGeometry,
  Vector3,
  type ColorRepresentation,
} from 'three'
import { FIT_SIZE } from './constants'

/** Tube radius, relative to the normalised organ. */
const TUBE_RADIUS = FIT_SIZE * 0.007
const NODE_RADIUS = FIT_SIZE * 0.016
const PULSE_RADIUS = FIT_SIZE * 0.022
/** Drawn over the organ, like the markers: a path behind the surface is still the path. */
const TRACE_RENDER_ORDER = 9

export interface PathTraceOptions {
  readonly color: ColorRepresentation
  /** No pulse mesh at all: the path is the information, the travel is decoration. */
  readonly reducedMotion?: boolean
}

export class PathTrace {
  readonly group = new Group()

  readonly #curve: CatmullRomCurve3
  /** Where each node sits along the curve, 0..1, so progress maps to a node index. */
  readonly #nodeAt: number[]
  readonly #pulse: Mesh<SphereGeometry, MeshBasicMaterial> | null
  readonly #disposables: { dispose(): void }[] = []
  #disposed = false

  /** `points` in world space, at least two. */
  constructor(points: readonly Vector3[], options: PathTraceOptions) {
    if (points.length < 2) throw new Error('A trace needs at least two points.')

    this.group.name = 'trace'
    this.group.renderOrder = TRACE_RENDER_ORDER

    const color = new Color(options.color)
    this.#curve = new CatmullRomCurve3(
      points.map((point) => point.clone()),
      false,
      'centripetal',
    )

    const tube = new TubeGeometry(this.#curve, Math.max(16, points.length * 24), TUBE_RADIUS, 8)
    const tubeMaterial = new MeshBasicMaterial({
      color,
      transparent: true,
      opacity: 0.85,
      depthTest: false,
      depthWrite: false,
    })
    const tubeMesh = new Mesh(tube, tubeMaterial)
    tubeMesh.renderOrder = TRACE_RENDER_ORDER
    this.group.add(tubeMesh)
    this.#disposables.push(tube, tubeMaterial)

    const nodeGeometry = new SphereGeometry(NODE_RADIUS, 12, 8)
    const nodeMaterial = new MeshBasicMaterial({ color, depthTest: false, depthWrite: false })
    this.#disposables.push(nodeGeometry, nodeMaterial)
    for (const point of points) {
      const node = new Mesh(nodeGeometry, nodeMaterial)
      node.position.copy(point)
      node.renderOrder = TRACE_RENDER_ORDER
      this.group.add(node)
    }

    this.#nodeAt = nodeParameters(this.#curve, points)

    if (options.reducedMotion === true) {
      this.#pulse = null
    } else {
      const pulseGeometry = new SphereGeometry(PULSE_RADIUS, 16, 12)
      const pulseMaterial = new MeshBasicMaterial({
        color: new Color(0xffffff).lerp(color, 0.35),
        depthTest: false,
        depthWrite: false,
      })
      this.#pulse = new Mesh(pulseGeometry, pulseMaterial)
      this.#pulse.renderOrder = TRACE_RENDER_ORDER + 1
      this.#pulse.position.copy(points[0]!)
      this.group.add(this.#pulse)
      this.#disposables.push(pulseGeometry, pulseMaterial)
    }
  }

  get nodeCount(): number {
    return this.#nodeAt.length
  }

  get hasPulse(): boolean {
    return this.#pulse !== null
  }

  /**
   * Moves the pulse to `t` (0..1, clamped) along the path and returns the index
   * of the last node it has reached.
   */
  setProgress(t: number): number {
    const progress = Number.isFinite(t) ? Math.min(1, Math.max(0, t)) : 0
    if (this.#pulse !== null && !this.#disposed) {
      this.#curve.getPointAt(progress, this.#pulse.position)
    }
    return this.nodeIndexAt(progress)
  }

  /** The last node at or before `t` along the path. */
  nodeIndexAt(t: number): number {
    let index = 0
    for (let i = 0; i < this.#nodeAt.length; i += 1) {
      if ((this.#nodeAt[i] ?? 1) <= t + 1e-6) index = i
    }
    return index
  }

  dispose(): void {
    if (this.#disposed) return
    this.#disposed = true
    this.group.removeFromParent()
    this.group.clear()
    for (const resource of this.#disposables) resource.dispose()
    this.#disposables.length = 0
  }
}

/**
 * Arc-length position of each control point on the curve. A centripetal
 * Catmull-Rom passes through its points, so sampling the curve finely and
 * taking the nearest sample is exact enough for "the pulse reached node i".
 */
function nodeParameters(curve: CatmullRomCurve3, points: readonly Vector3[]): number[] {
  const samples = Math.max(64, points.length * 64)
  const sampled = curve.getSpacedPoints(samples)
  const result: number[] = []
  let from = 0

  for (const [i, point] of points.entries()) {
    if (i === 0) {
      result.push(0)
      continue
    }
    if (i === points.length - 1) {
      result.push(1)
      continue
    }

    let best = from
    let bestDistance = Number.POSITIVE_INFINITY
    // Searching forward from the previous node keeps a path that doubles back
    // from matching an earlier pass through the same place.
    for (let s = from; s <= samples; s += 1) {
      const distance = sampled[s]!.distanceToSquared(point)
      if (distance < bestDistance) {
        bestDistance = distance
        best = s
      }
    }
    from = best
    result.push(best / samples)
  }

  return result
}

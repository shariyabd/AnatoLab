/**
 * What every Living Body effect is handed, and the one transform helper they
 * share.
 *
 * Effects never search the scene graph themselves: the viewer resolves organ
 * nodes (from the `organs` layer or an organ's own GLB) and hands them out as
 * `OrganPivot`s, so an effect works the same whether an organ arrived in the
 * body layer, was loaded on its own, or is missing entirely (then it gets
 * null and does nothing).
 */

import { Box3, Vector3, type Group, type Object3D } from 'three'
import type { PhysiologyModel } from '../PhysiologyModel'
import type { PolylinePath, ResolvedBranch } from '../path'
import type { LivingPathKey, Vec3 } from '../types'

export interface FrameInfo {
  /** Simulated seconds this frame (real seconds × speed). */
  readonly simDt: number
  /**
   * Seconds for event-driven visuals (nerve and hormone pulses). Tempered by
   * speed so a pulse stays watchable at 8× and does not crawl at 0.25×.
   */
  readonly visualDt: number
}

export interface EffectContext {
  /** Parent for every object an effect creates. */
  readonly root: Group
  readonly paths: Readonly<Record<LivingPathKey, PolylinePath>>
  /** Network branches per route (C1 `pathNetworks`, `main` excluded); empty lists when absent. */
  readonly branches: Readonly<Record<LivingPathKey, readonly ResolvedBranch[]>>
  readonly lowPower: boolean
  readonly reducedMotion: boolean
  /** The organ's transform handle, or null when the organ is not in the scene. */
  pivot(slug: string): OrganPivot | null
  /** World centre of an organ; an atlas-space estimate when it is not loaded. */
  organCentre(slug: string, out: Vector3): Vector3
}

export interface LivingEffect {
  update(model: PhysiologyModel, frame: FrameInfo): void
  dispose(): void
}

/**
 * Atlas-space estimates of where organs sit (soles -5, crown 5, +x left,
 * +z anterior), matching the atlas body shell. Hormone pulses need both ends
 * even when a gland's model has not loaded.
 */
export const ORGAN_FALLBACK_CENTRES: Readonly<Record<string, Vec3>> = {
  heart: [0.08, 2.3, 0.12],
  lungs: [0, 2.4, 0],
  diaphragm: [0, 1.95, 0],
  brain: [0, 4.5, 0],
  'spinal-cord': [0, 2.2, -0.3],
  'pituitary-gland': [0, 4.3, 0.05],
  'thyroid-gland': [0, 3.42, 0.15],
  'adrenal-glands': [0.3, 1.55, -0.2],
  pancreas: [0.12, 1.58, 0.02],
  liver: [-0.32, 1.85, 0.1],
  stomach: [0.32, 1.75, 0.12],
  intestine: [0, 0.95, 0.18],
  esophagus: [0.02, 3.0, -0.06],
  tongue: [0, 3.9, 0.3],
  kidneys: [0.34, 1.3, -0.2],
  'urinary-bladder': [0, 0.15, 0.14],
  skin: [0, 2.2, 0.45],
}

/**
 * Scales and nudges one organ node about its own centre.
 *
 * A node's origin is wherever the exporter left it, rarely the organ's centre,
 * so scaling `node.scale` alone would make a heart pulse swing sideways. For a
 * uniform scale s about pivot p (in the parent's space), the node's position
 * must become p + s·(position − p); that is exact whatever the node's own
 * rotation and scale, which is why only uniform scale is offered.
 */
export class OrganPivot {
  readonly node: Object3D
  readonly #basePosition: Vector3
  readonly #baseScale: Vector3
  readonly #pivot: Vector3
  /** One world unit downwards, expressed in the parent's space. */
  readonly #down: Vector3
  readonly #worldCentre: Vector3

  constructor(node: Object3D) {
    this.node = node
    this.#basePosition = node.position.clone()
    this.#baseScale = node.scale.clone()

    node.updateWorldMatrix(true, true)
    const box = new Box3().setFromObject(node)
    const centre = box.isEmpty()
      ? node.getWorldPosition(new Vector3())
      : box.getCenter(new Vector3())
    this.#worldCentre = centre.clone()

    const parent = node.parent
    if (parent === null) {
      this.#pivot = centre.clone()
      this.#down = new Vector3(0, -1, 0)
    } else {
      this.#pivot = parent.worldToLocal(centre.clone())
      const below = parent.worldToLocal(centre.clone().add(new Vector3(0, -1, 0)))
      this.#down = below.sub(this.#pivot)
    }
  }

  /** The organ's centre in world space when it was bound. */
  get worldCentre(): Vector3 {
    return this.#worldCentre
  }

  /** Uniform `scale` about the organ's centre, then `drop` world units downwards. No allocation. */
  apply(scale: number, drop = 0): void {
    const node = this.node
    node.position
      .copy(this.#basePosition)
      .sub(this.#pivot)
      .multiplyScalar(scale)
      .add(this.#pivot)
      .addScaledVector(this.#down, drop)
    node.scale.copy(this.#baseScale).multiplyScalar(scale)
  }

  reset(): void {
    this.node.position.copy(this.#basePosition)
    this.node.scale.copy(this.#baseScale)
  }
}

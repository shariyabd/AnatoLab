/**
 * Digestion: a food bolus travels the digestive path phase by phase —
 * chewed in the mouth, swallowed down the oesophagus, churned in the stomach,
 * pushed through the small intestine, and absorbed away along the colon — while
 * the stomach and intestine move with it (gastric peristalsis ≈ 3/min, small
 * intestinal segmentation ≈ 10/min).
 *
 * Where the stomach is on the path is measured, not assumed: the path point
 * nearest the stomach's centre (the loaded model, or the atlas estimate).
 */

import {
  AdditiveBlending,
  Color,
  IcosahedronGeometry,
  Mesh,
  MeshBasicMaterial,
  MeshStandardMaterial,
  Vector3,
} from 'three'
import { smooth } from '../curves'
import type { PhysiologyModel } from '../PhysiologyModel'
import type { DigestionPhase } from '../types'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

const BOLUS_RADIUS = 0.08
/** The halo around the bolus, as a multiple of its radius. */
const HALO_SCALE = 1.9
/**
 * The bolus is drawn after the skin and without a depth test: the oesophagus
 * runs behind the heart and the stomach sits under the ribs and liver, so a
 * depth-tested meal would vanish the moment it is swallowed. The halo makes it
 * read as "inside", not "stuck on the front".
 */
const BOLUS_RENDER_ORDER = 13
const FOOD = new Color('#b98a5a')
const CHYME = new Color('#d9c27a')
/** Share of the path after the stomach that is small intestine. */
const SMALL_INTESTINE_SHARE = 0.62
/** Seconds per gastric contraction (~3 per minute). */
const GASTRIC_PERIOD_S = 20
/** Seconds per segmentation contraction (~10 per minute in the jejunum). */
const SEGMENTATION_PERIOD_S = 6
const CHEW_HZ = 1.4

export class DigestionEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #bolus: Mesh
  readonly #material: MeshStandardMaterial
  readonly #halo: Mesh
  readonly #haloMaterial: MeshBasicMaterial
  readonly #point = new Vector3()
  readonly #centre = new Vector3()
  #stomachU: number | null = null
  #phase: DigestionPhase = 'none'
  /** Last bolus path fraction, or null when hidden; read by tests. */
  position: number | null = null

  constructor(context: EffectContext) {
    this.#context = context
    this.#material = new MeshStandardMaterial({
      color: FOOD,
      roughness: 0.75,
      metalness: 0,
      emissive: new Color('#6a4520'),
      emissiveIntensity: 0.55,
      transparent: true,
      opacity: 0.95,
      depthTest: false,
      depthWrite: false,
    })
    const geometry = new IcosahedronGeometry(BOLUS_RADIUS, 2)
    this.#bolus = new Mesh(geometry, this.#material)
    this.#bolus.name = 'living-food-bolus'
    this.#bolus.visible = false
    this.#bolus.renderOrder = BOLUS_RENDER_ORDER + 1

    this.#haloMaterial = new MeshBasicMaterial({
      color: '#ffb35c',
      transparent: true,
      opacity: 0.28,
      blending: AdditiveBlending,
      depthTest: false,
      depthWrite: false,
      toneMapped: false,
    })
    this.#halo = new Mesh(geometry, this.#haloMaterial)
    this.#halo.name = 'living-food-bolus-halo'
    this.#halo.scale.setScalar(HALO_SCALE)
    this.#halo.renderOrder = BOLUS_RENDER_ORDER
    this.#bolus.add(this.#halo)
    context.root.add(this.#bolus)
  }

  update(model: PhysiologyModel, _frame: FrameInfo): void {
    const path = this.#context.paths.digestive
    const phase = model.digestionPhase
    const progress = model.digestionProgress
    const time = model.time

    if (phase !== this.#phase) {
      this.#phase = phase
      this.#material.color.copy(phase === 'chewing' || phase === 'swallowing' ? FOOD : CHYME)
    }

    const stomach = this.#context.pivot('stomach')
    const intestine = this.#context.pivot('intestine')
    const motion = this.#context.reducedMotion ? 0.5 : 1
    stomach?.apply(
      phase === 'stomach'
        ? 1 + 0.025 * motion * Math.sin((2 * Math.PI * time) / GASTRIC_PERIOD_S)
        : 1,
    )
    intestine?.apply(
      phase === 'smallIntestine' || phase === 'absorption'
        ? 1 + 0.012 * motion * Math.sin((2 * Math.PI * time) / SEGMENTATION_PERIOD_S)
        : 1,
    )

    if (phase === 'none' || !path.usable) {
      this.#bolus.visible = false
      this.position = null
      return
    }

    const stomachU = this.#stomachFraction()
    const intestineEnd = stomachU + (1 - stomachU) * SMALL_INTESTINE_SHARE
    let u = 0
    let size = 1
    switch (phase) {
      case 'chewing':
        u = 0
        size = 1 + 0.12 * Math.abs(Math.sin(Math.PI * CHEW_HZ * time))
        break
      case 'swallowing':
        u = smooth(progress) * stomachU
        break
      case 'stomach':
        u = stomachU
        size = 1.15 - 0.3 * progress
        break
      case 'smallIntestine':
        u = stomachU + (intestineEnd - stomachU) * progress
        size = 0.8 - 0.1 * progress
        break
      case 'absorption':
        u = intestineEnd + (1 - intestineEnd) * progress
        size = 0.7 * (1 - 0.65 * progress)
        break
    }

    path.sampleInto(u, this.#point)
    this.#bolus.position.copy(this.#point)
    this.#bolus.scale.setScalar(size)
    this.#bolus.visible = true
    this.position = u
  }

  #stomachFraction(): number {
    if (this.#stomachU === null) {
      this.#context.organCentre('stomach', this.#centre)
      this.#stomachU = this.#context.paths.digestive.nearestFraction(this.#centre)
    }
    return this.#stomachU
  }

  /** Forget the measured stomach position; the viewer calls this when organs (re)load. */
  invalidate(): void {
    this.#stomachU = null
  }

  dispose(): void {
    this.#context.pivot('stomach')?.reset()
    this.#context.pivot('intestine')?.reset()
    this.#bolus.removeFromParent()
    this.#bolus.geometry.dispose()
    this.#material.dispose()
    this.#haloMaterial.dispose()
  }
}

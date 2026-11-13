/**
 * Breathing: the lungs inflate, the diaphragm descends, the rib cage and the
 * front of the chest rise, and a thin stream of air moves in and out of the
 * airway — all on the respiratory waveform of `../curves` (an eased active
 * inhale, an exponential passive exhale), synced to the model's rate. Depth
 * follows tidal volume, so a runner's breaths are visibly bigger, and smoke
 * turns the air stream grey.
 */

import { Color, Vector3 } from 'three'
import { breathInflation } from '../curves'
import type { PhysiologyModel } from '../PhysiologyModel'
import { ParticleField, createRandom } from './particles'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

/** Lung scale gain at full inflation of a resting (500 mL) breath. */
export const LUNG_AMPLITUDE = 0.035
/** Diaphragm descent, atlas units, for a resting breath (~1.5 cm in a 1.75 m body). */
export const DIAPHRAGM_DROP = 0.06
const RIB_AMPLITUDE = 0.012
const AIR_PARTICLES = 28
const AIR_CLEAN = new Color('#cfe6ff')
const AIR_SMOKE = new Color('#8a8580')

/** Breath depth relative to a 500 mL resting breath; √ so a 2 L breath is 2× the travel, not 4×. */
export function breathDepth(tidalVolume: number): number {
  return Math.sqrt(Math.min(3200, Math.max(250, tidalVolume)) / 500)
}

export class BreathingEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #onChestRise: (amount: number) => void
  readonly #air: ParticleField
  readonly #offsets: Float32Array
  readonly #jitter: Float32Array
  readonly #point = new Vector3()
  readonly #color = new Color()
  readonly #motion: number
  #previousInflation: number | null = null
  #flow = 0
  /** Last lung inflation 0..1 × depth; read by tests. */
  inflation = 0

  constructor(context: EffectContext, onChestRise: (amount: number) => void) {
    this.#context = context
    this.#onChestRise = onChestRise
    this.#motion = context.reducedMotion ? 0.5 : 1

    const count = context.lowPower ? AIR_PARTICLES / 2 : AIR_PARTICLES
    this.#air = new ParticleField(context.root, {
      count,
      name: 'living-airflow',
      color: '#cfe6ff',
      glow: true,
      opacity: 0.55,
      detail: 0,
    })
    const random = createRandom(0xa11)
    this.#offsets = new Float32Array(count)
    this.#jitter = new Float32Array(count * 3)
    for (let i = 0; i < count; i++) {
      this.#offsets[i] = i / count
      this.#jitter[i * 3] = (random() - 0.5) * 0.05
      this.#jitter[i * 3 + 1] = (random() - 0.5) * 0.05
      this.#jitter[i * 3 + 2] = (random() - 0.5) * 0.05
    }
  }

  update(model: PhysiologyModel, _frame: FrameInfo): void {
    const b = breathInflation(model.breathPhase, model.respiratoryRate)
    const depth = breathDepth(model.tidalVolume) * this.#motion
    this.inflation = b * depth

    this.#context.pivot('lungs')?.apply(1 + LUNG_AMPLITUDE * this.inflation)
    this.#context.pivot('diaphragm')?.apply(1, DIAPHRAGM_DROP * this.inflation)
    this.#context.pivot('rib-cage')?.apply(1 + RIB_AMPLITUDE * this.inflation)
    this.#onChestRise(this.inflation)

    // Air moves with the *change* in inflation: in while inhaling, out after.
    const previous = this.#previousInflation ?? b
    this.#previousInflation = b
    this.#flow += (b - previous) * 0.9 * depth
    this.#updateAir(model.airwayIrritation)
  }

  #updateAir(irritation: number): void {
    const path = this.#context.paths.airway
    const air = this.#air
    if (!path.usable) {
      for (let i = 0; i < air.count; i++) air.hide(i)
      air.commit()
      return
    }

    this.#color.lerpColors(AIR_CLEAN, AIR_SMOKE, Math.min(1, irritation))
    air.material.color.copy(this.#color)

    for (let i = 0; i < air.count; i++) {
      const u = wrap(this.#offsets[i]! + this.#flow)
      path.sampleInto(u, this.#point)
      // Thin at the nose, spreading as the stream reaches the bronchi.
      const size = 0.012 + 0.01 * u
      air.set(
        i,
        this.#point.x + this.#jitter[i * 3]! * u,
        this.#point.y + this.#jitter[i * 3 + 1]! * u,
        this.#point.z + this.#jitter[i * 3 + 2]! * u,
        size,
      )
    }
    air.commit()
  }

  dispose(): void {
    this.#context.pivot('lungs')?.reset()
    this.#context.pivot('diaphragm')?.reset()
    this.#context.pivot('rib-cage')?.reset()
    this.#onChestRise(0)
    this.#air.dispose()
  }
}

function wrap(x: number): number {
  return x - Math.floor(x)
}

/**
 * The bladder fills from the kidneys: its node grows with volume (a sphere's
 * radius goes with the cube root of what it holds), and drops of urine run
 * down the ureter at a rate that follows the kidneys' output — so dehydration
 * visibly slows the drip and ADH is something a student can watch working.
 */

import { Vector3 } from 'three'
import type { PhysiologyModel } from '../PhysiologyModel'
import { ParticleField } from './particles'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

const DROPS = 8
/** Simulated seconds a drop takes from kidney to bladder. */
const DROP_TRAVEL_S = 2.6
/** Seconds between drops at 1 mL/min. */
const DROP_INTERVAL_AT_1ML = 1.6

/** Bladder node scale for a fill fraction (1 = working capacity). */
export function bladderScaleFor(fraction: number): number {
  const f = Math.min(1.3, Math.max(0, fraction))
  return Math.min(1.35, Math.max(0.7, Math.cbrt((0.25 + f) / 0.65)))
}

export class BladderEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #drops: ParticleField
  readonly #age: Float32Array
  readonly #point = new Vector3()
  #untilNext = 0
  #next = 0
  scale = 1

  constructor(context: EffectContext) {
    this.#context = context
    this.#drops = new ParticleField(context.root, {
      count: DROPS,
      name: 'living-urine',
      color: '#f1d45a',
      opacity: 0.9,
      detail: 0,
    })
    this.#age = new Float32Array(DROPS).fill(-1)
  }

  update(model: PhysiologyModel, frame: FrameInfo): void {
    this.scale = bladderScaleFor(model.bladderFraction)
    this.#context.pivot('urinary-bladder')?.apply(this.scale)

    const path = this.#context.paths.urinary
    const drops = this.#drops
    if (!path.usable) {
      for (let i = 0; i < drops.count; i++) drops.hide(i)
      drops.commit()
      return
    }

    this.#untilNext -= frame.simDt
    if (this.#untilNext <= 0) {
      this.#untilNext = DROP_INTERVAL_AT_1ML / Math.max(0.1, model.urineOutput)
      this.#age[this.#next] = 0
      this.#next = (this.#next + 1) % drops.count
    }

    for (let i = 0; i < drops.count; i++) {
      const age = this.#age[i]!
      if (age < 0) {
        drops.hide(i)
        continue
      }
      const next = age + frame.simDt
      if (next >= DROP_TRAVEL_S) {
        this.#age[i] = -1
        drops.hide(i)
        continue
      }
      this.#age[i] = next
      path.sampleInto(next / DROP_TRAVEL_S, this.#point)
      drops.set(i, this.#point.x, this.#point.y, this.#point.z, 0.018)
    }
    drops.commit()
  }

  dispose(): void {
    this.#context.pivot('urinary-bladder')?.reset()
    this.#drops.dispose()
  }
}

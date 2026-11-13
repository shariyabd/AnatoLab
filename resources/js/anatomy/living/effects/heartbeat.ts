/**
 * The heartbeat: the heart node contracts with each beat, on the cardiac
 * waveform of `../curves` — a fast ventricular squeeze, a slower relaxation,
 * the atrial kick before it and a slight early-diastolic overshoot — never a
 * sine. Synced to the model's beat phase, so the pulse on screen is the heart
 * rate on the vitals panel.
 */

import { cardiacContraction } from '../curves'
import type { PhysiologyModel } from '../PhysiologyModel'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

/** Peak fractional shrink at full ventricular contraction. */
export const HEARTBEAT_AMPLITUDE = 0.07

/** The heart's scale at a beat phase and rate (1 = relaxed). */
export function heartScaleAt(
  phase: number,
  heartRate: number,
  amplitude = HEARTBEAT_AMPLITUDE,
): number {
  return 1 - amplitude * cardiacContraction(phase, heartRate)
}

export class HeartbeatEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #amplitude: number
  /** Last applied scale; read by tests and by nothing else. */
  scale = 1

  constructor(context: EffectContext) {
    this.#context = context
    // Reduced motion keeps the beat (it *is* the lesson) but halves its travel.
    this.#amplitude = HEARTBEAT_AMPLITUDE * (context.reducedMotion ? 0.5 : 1)
  }

  update(model: PhysiologyModel, _frame: FrameInfo): void {
    const pivot = this.#context.pivot('heart')
    this.scale = heartScaleAt(model.beatPhase, model.heartRate, this.#amplitude)
    pivot?.apply(this.scale)
  }

  dispose(): void {
    this.#context.pivot('heart')?.reset()
  }
}

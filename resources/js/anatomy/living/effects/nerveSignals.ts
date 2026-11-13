/**
 * Nerve signals: short glowing impulses running along the spinal route.
 *
 * Fired by the model's events — a sympathetic discharge runs down the cord, a
 * bladder-stretch or cough signal runs up it, a swallow is a brief brainstem
 * burst — and a quiet background of traffic whose rate follows adrenaline, so
 * a stressed body is visibly a busier nervous system. Each impulse is a head
 * and a fading tail of instances in one additive draw call.
 */

import { Vector3 } from 'three'
import type { PhysiologyModel } from '../PhysiologyModel'
import { ParticleField } from './particles'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

const MAX_PULSES = 16
const TAIL = 4
const TAIL_STEP = 0.025
const PULSE_SIZE = 0.032
/** Visual seconds for an impulse to cross the whole cord. */
const CROSSING_S = 0.9

export type NerveDirection = 'descending' | 'ascending'

interface Pulse {
  active: boolean
  from: number
  to: number
  age: number
  duration: number
}

export class NerveSignalsEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #field: ParticleField
  readonly #pulses: Pulse[] = []
  readonly #point = new Vector3()
  #next = 0
  #ambient = 0
  #ambientCount = 0

  constructor(context: EffectContext) {
    this.#context = context
    this.#field = new ParticleField(context.root, {
      count: MAX_PULSES * TAIL,
      name: 'living-nerve-impulses',
      color: '#ffd36b',
      glow: true,
      opacity: 0.95,
      detail: 1,
    })
    for (let i = 0; i < MAX_PULSES; i++) {
      this.#pulses.push({ active: false, from: 0, to: 1, age: 0, duration: 1 })
    }
  }

  /** Starts an impulse over a stretch of the cord (fractions of the spinal path). */
  fire(from: number, to: number): void {
    const pulse = this.#pulses[this.#next]!
    this.#next = (this.#next + 1) % MAX_PULSES
    pulse.active = true
    pulse.from = from
    pulse.to = to
    pulse.age = 0
    pulse.duration = Math.max(0.2, Math.abs(to - from) * CROSSING_S)
  }

  fireDirection(direction: NerveDirection, reach = 1): void {
    if (direction === 'descending') this.fire(0, reach)
    else this.fire(reach, 0)
  }

  get activeCount(): number {
    return this.#pulses.filter((p) => p.active).length
  }

  update(model: PhysiologyModel, frame: FrameInfo): void {
    // Background traffic: ~0.3/s at rest, a few per second under adrenaline.
    const rate = 0.3 + Math.max(0, model.adrenaline - 40) / 120
    this.#ambient += rate * frame.simDt
    while (this.#ambient >= 1) {
      this.#ambient -= 1
      this.#ambientCount += 1
      // Alternate efferent (down) and afferent (up), over varying lengths.
      const reach = 0.35 + 0.65 * (((this.#ambientCount * 7) % 10) / 10)
      this.fireDirection(this.#ambientCount % 2 === 0 ? 'descending' : 'ascending', reach)
    }

    const path = this.#context.paths.spinal
    const field = this.#field
    for (let p = 0; p < MAX_PULSES; p++) {
      const pulse = this.#pulses[p]!
      if (pulse.active) {
        pulse.age += frame.visualDt
        if (pulse.age >= pulse.duration) pulse.active = false
      }
      for (let k = 0; k < TAIL; k++) {
        const index = p * TAIL + k
        if (!pulse.active || !path.usable) {
          field.hide(index)
          continue
        }
        const t = pulse.age / pulse.duration
        const direction = pulse.to >= pulse.from ? 1 : -1
        const u = pulse.from + (pulse.to - pulse.from) * t - direction * k * TAIL_STEP
        if ((u - pulse.from) * direction < 0) {
          field.hide(index)
          continue
        }
        path.sampleInto(u, this.#point)
        // Fade in and out over the run; the tail tapers.
        const envelope = Math.sin(Math.PI * Math.min(1, t))
        field.set(
          index,
          this.#point.x,
          this.#point.y,
          this.#point.z,
          PULSE_SIZE * envelope * (1 - k / TAIL),
        )
      }
    }
    field.commit()
  }

  dispose(): void {
    this.#field.dispose()
  }
}

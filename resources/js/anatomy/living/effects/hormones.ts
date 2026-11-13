/**
 * Hormones: soft glowing pulses carried from a gland to its target — insulin
 * from the pancreas to the liver, adrenaline from the adrenals to the heart,
 * ADH from the pituitary to the kidneys. They travel an arc in front of the
 * body (the bloodstream is everywhere; the arc says "carried, not wired"),
 * slower and softer than a nerve impulse, which is the lesson.
 */

import { Color, Vector3 } from 'three'
import type { PhysiologyModel } from '../PhysiologyModel'
import { ParticleField } from './particles'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

const MAX_PULSES = 10
const TRAIL = 5
const TRAIL_STEP = 0.035
const PULSE_SIZE = 0.05
/** Visual seconds from gland to target. */
const TRAVEL_S = 2.4

export const HORMONE_COLORS: Readonly<Record<string, string>> = {
  insulin: '#f2c14e',
  adrenaline: '#ff7a3d',
  adh: '#a88bff',
}

interface Pulse {
  active: boolean
  age: number
  readonly from: Vector3
  readonly to: Vector3
  readonly control: Vector3
  readonly color: Color
}

export class HormonesEffect implements LivingEffect {
  readonly #context: EffectContext
  readonly #field: ParticleField
  readonly #pulses: Pulse[] = []
  readonly #point = new Vector3()
  #next = 0

  constructor(context: EffectContext) {
    this.#context = context
    this.#field = new ParticleField(context.root, {
      count: MAX_PULSES * TRAIL,
      name: 'living-hormone-pulses',
      glow: true,
      opacity: 0.8,
      detail: 1,
    })
    for (let i = 0; i < MAX_PULSES; i++) {
      this.#pulses.push({
        active: false,
        age: 0,
        from: new Vector3(),
        to: new Vector3(),
        control: new Vector3(),
        color: new Color(),
      })
    }
  }

  /** Sends one pulse of `hormone` (a key of HORMONE_COLORS) from `gland` to `target` (organ slugs). */
  release(hormone: string, gland: string, target: string): void {
    const pulse = this.#pulses[this.#next]!
    this.#next = (this.#next + 1) % MAX_PULSES
    this.#context.organCentre(gland, pulse.from)
    this.#context.organCentre(target, pulse.to)
    // Bow the arc forward and up, clear of the organs between the two.
    pulse.control.copy(pulse.from).add(pulse.to).multiplyScalar(0.5).add(ARC_LIFT)
    pulse.color.set(HORMONE_COLORS[hormone] ?? '#ffffff')
    pulse.age = 0
    pulse.active = true
  }

  get activeCount(): number {
    return this.#pulses.filter((p) => p.active).length
  }

  update(_model: PhysiologyModel, frame: FrameInfo): void {
    const field = this.#field
    for (let p = 0; p < MAX_PULSES; p++) {
      const pulse = this.#pulses[p]!
      if (pulse.active) {
        pulse.age += frame.visualDt
        if (pulse.age >= TRAVEL_S) pulse.active = false
      }
      for (let k = 0; k < TRAIL; k++) {
        const index = p * TRAIL + k
        const t = pulse.age / TRAVEL_S - k * TRAIL_STEP
        if (!pulse.active || t < 0) {
          field.hide(index)
          continue
        }
        bezierInto(pulse.from, pulse.control, pulse.to, t, this.#point)
        // Swell out of the gland, soften into the target.
        const envelope = Math.sin(Math.PI * Math.min(1, t)) * 0.7 + 0.3
        field.set(
          index,
          this.#point.x,
          this.#point.y,
          this.#point.z,
          PULSE_SIZE * envelope * (1 - k / (TRAIL + 1)),
        )
        field.setColor(index, pulse.color.r, pulse.color.g, pulse.color.b)
      }
    }
    field.commit(true)
  }

  dispose(): void {
    this.#field.dispose()
  }
}

const ARC_LIFT = new Vector3(0, 0.25, 0.55)

function bezierInto(a: Vector3, c: Vector3, b: Vector3, t: number, out: Vector3): Vector3 {
  const s = 1 - t
  return out.set(
    s * s * a.x + 2 * s * t * c.x + t * t * b.x,
    s * s * a.y + 2 * s * t * c.y + t * t * b.y,
    s * s * a.z + 2 * s * t * c.z + t * t * b.z,
  )
}

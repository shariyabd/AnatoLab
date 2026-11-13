/**
 * Blood flow: instanced cells moving along the circulation routes of C1.
 *
 * Two circuits, one draw call each:
 *
 * - **Systemic** — the arterial path, then the straight bridge from its end to
 *   the venous path's start (the capillary bed), then the venous path back to
 *   the heart. Cells are arterial red, shade through the capillaries, and
 *   return venous blue.
 * - **Pulmonary** — out to the lungs blue, back to the heart red.
 *
 * - **Branches** — when the manifest carries flow networks (C1
 *   `pathNetworks`), the carotids, arms, the other leg and the renal vessels
 *   run their own one-way streams at the same speed: arterial branches red,
 *   venous branches blue, pulmonary branches shading across the lung. A body
 *   whose arms and head stay empty looks drawn, not alive.
 *
 * Speed is proportional to cardiac output (heart rate × stroke volume), and
 * surges with each ventricular ejection, so a run is visibly a faster, harder
 * circulation. Each cell is a fixed offset along its circuit plus a fixed
 * lateral jitter; one distance accumulator moves them all, so a frame is a
 * loop of float writes and nothing else.
 */

import { Color, Vector3 } from 'three'
import { cardiacContraction } from '../curves'
import { PolylinePath } from '../path'
import type { PhysiologyModel } from '../PhysiologyModel'
import { ParticleField, createRandom } from './particles'
import type { EffectContext, FrameInfo, LivingEffect } from './context'

/** Atlas units per second at a resting cardiac output of 5 L/min (≈ 20 cm/s in a 1.75 m body). */
export const BASE_FLOW_SPEED = 1.1
const REST_CARDIAC_OUTPUT = 5
export const ARTERIAL_RED = new Color('#d8322b')
export const VENOUS_BLUE = new Color('#3b5bd6')
/** Share of the cells that run the pulmonary circuit. */
const PULMONARY_SHARE = 0.3
const CELL_SIZE = 0.026
const JITTER = 0.035
/** Branch vessels are narrower than the aorta and cava: smaller cells, tighter stream. */
const BRANCH_CELL_SIZE = 0.021
const BRANCH_JITTER = 0.018
/** No branch is left with fewer cells than this, however short. */
const MIN_BRANCH_CELLS = 6
export const DEFAULT_BRANCH_PARTICLES = 260

interface Circuit {
  readonly path: PolylinePath
  readonly size: number
  readonly field: ParticleField
  readonly offsets: Float32Array
  readonly jitter: Float32Array
  /** Fraction where the colour starts to change, and where it has finished. */
  readonly shadeFrom: number
  readonly shadeTo: number
  /** Direction of the change: red→blue (systemic) or blue→red (pulmonary). */
  readonly fromColor: Color
  readonly toColor: Color
}

export class BloodFlowEffect implements LivingEffect {
  readonly #circuits: Circuit[] = []
  readonly #point = new Vector3()
  readonly #color = new Color()
  #travelled = 0
  /** Last flow speed in atlas units/s; read by tests. */
  speed = 0

  constructor(context: EffectContext, particles: number, branchParticles = 0) {
    const total = Math.max(0, Math.floor(particles * (context.lowPower ? 0.5 : 1)))
    const random = createRandom(0xb100d)
    const { systemicArterial, systemicVenous, pulmonary } = context.paths

    const systemicParts = [systemicArterial, systemicVenous].filter((p) => p.usable)
    if (systemicParts.length > 0) {
      const path = PolylinePath.concat(systemicParts.map((p) => p.toPoints()))
      // Where arterial ends and venous begins, as fractions of the whole loop.
      const arterial = systemicArterial.usable ? systemicArterial.length : 0
      const venous = systemicVenous.usable ? systemicVenous.length : 0
      const bridge = Math.max(0, path.length - arterial - venous)
      const shadeFrom = path.length > 0 ? arterial / path.length : 0.5
      const shadeTo =
        path.length > 0 ? (arterial + Math.max(bridge, 0.02 * path.length)) / path.length : 0.5
      const count = Math.round(total * (pulmonary.usable ? 1 - PULMONARY_SHARE : 1))
      this.#circuits.push(
        buildCircuit(context, 'living-blood-systemic', path, count, random, {
          shadeFrom: systemicArterial.usable ? shadeFrom : 0,
          shadeTo: systemicArterial.usable ? Math.min(1, shadeTo) : 0,
          fromColor: ARTERIAL_RED,
          toColor: VENOUS_BLUE,
        }),
      )
    }

    if (pulmonary.usable) {
      const count = systemicParts.length > 0 ? Math.round(total * PULMONARY_SHARE) : total
      this.#circuits.push(
        buildCircuit(context, 'living-blood-pulmonary', pulmonary, count, random, {
          // Oxygen is picked up across the lung capillaries, mid-route.
          shadeFrom: 0.42,
          shadeTo: 0.58,
          fromColor: VENOUS_BLUE,
          toColor: ARTERIAL_RED,
        }),
      )
    }

    this.#buildBranches(context, branchParticles, random)
  }

  /** One stream per network branch, cells shared out by length. */
  #buildBranches(context: EffectContext, particles: number, random: () => number): void {
    const budget = Math.max(0, Math.floor(particles * (context.lowPower ? 0.5 : 1)))
    if (budget === 0) return
    const { systemicArterial, systemicVenous, pulmonary } = context.branches
    const all = [
      ...systemicArterial.map((b) => ({ branch: b, kind: 'arterial' as const })),
      ...systemicVenous.map((b) => ({ branch: b, kind: 'venous' as const })),
      ...pulmonary.map((b) => ({ branch: b, kind: 'pulmonary' as const })),
    ]
    const totalLength = all.reduce((sum, { branch }) => sum + branch.path.length, 0)
    if (totalLength <= 0) return

    for (const { branch, kind } of all) {
      const count = Math.max(
        MIN_BRANCH_CELLS,
        Math.round((budget * branch.path.length) / totalLength),
      )
      // Systemic branches keep one colour end to end; a pulmonary branch picks
      // up oxygen mid-lung like the main pulmonary route.
      const colour = kind === 'venous' ? VENOUS_BLUE : ARTERIAL_RED
      const shade =
        kind === 'pulmonary'
          ? { shadeFrom: 0.42, shadeTo: 0.58, fromColor: VENOUS_BLUE, toColor: ARTERIAL_RED }
          : { shadeFrom: 0, shadeTo: 1, fromColor: colour, toColor: colour }
      this.#circuits.push(
        buildCircuit(
          context,
          `living-blood-${kind}-${branch.id}`,
          branch.path,
          count,
          random,
          shade,
          BRANCH_CELL_SIZE,
          BRANCH_JITTER,
        ),
      )
    }
  }

  /** The particle fields, for tests. */
  get fields(): readonly ParticleField[] {
    return this.#circuits.map((c) => c.field)
  }

  get circuitPaths(): readonly PolylinePath[] {
    return this.#circuits.map((c) => c.path)
  }

  /** Where cell `i` of circuit `circuit` is, as a fraction of its route; for tests. */
  fractionOf(circuit: number, i: number): number {
    const c = this.#circuits[circuit]
    if (c === undefined || c.path.length === 0) return 0
    return wrap(c.offsets[i]! + this.#travelled / c.path.length)
  }

  update(model: PhysiologyModel, frame: FrameInfo): void {
    const ejection = Math.max(0, cardiacContraction(model.beatPhase, model.heartRate))
    this.speed =
      BASE_FLOW_SPEED * (model.cardiacOutput / REST_CARDIAC_OUTPUT) * (0.6 + 0.8 * ejection)
    this.#travelled += this.speed * frame.simDt

    for (const circuit of this.#circuits) this.#updateCircuit(circuit)
  }

  #updateCircuit(circuit: Circuit): void {
    const { path, field, offsets, jitter, size } = circuit
    const shift = path.length > 0 ? this.#travelled / path.length : 0
    const span = Math.max(1e-6, circuit.shadeTo - circuit.shadeFrom)

    for (let i = 0; i < field.count; i++) {
      const u = wrap(offsets[i]! + shift)
      path.sampleInto(u, this.#point)
      field.set(
        i,
        this.#point.x + jitter[i * 3]!,
        this.#point.y + jitter[i * 3 + 1]!,
        this.#point.z + jitter[i * 3 + 2]!,
        size,
      )
      const t = Math.min(1, Math.max(0, (u - circuit.shadeFrom) / span))
      this.#color.lerpColors(circuit.fromColor, circuit.toColor, t)
      field.setColor(i, this.#color.r, this.#color.g, this.#color.b)
    }
    field.commit(true)
  }

  dispose(): void {
    for (const circuit of this.#circuits) circuit.field.dispose()
    this.#circuits.length = 0
  }
}

function buildCircuit(
  context: EffectContext,
  name: string,
  path: PolylinePath,
  count: number,
  random: () => number,
  shade: Pick<Circuit, 'shadeFrom' | 'shadeTo' | 'fromColor' | 'toColor'>,
  size = CELL_SIZE,
  spread = JITTER,
): Circuit {
  const field = new ParticleField(context.root, { count, name, detail: 0, color: '#d8322b' })
  const offsets = new Float32Array(count)
  const jitter = new Float32Array(count * 3)
  for (let i = 0; i < count; i++) {
    // Even spacing plus a little noise: a stream, not a queue.
    offsets[i] = (i + random() * 0.8) / Math.max(1, count)
    jitter[i * 3] = (random() - 0.5) * 2 * spread
    jitter[i * 3 + 1] = (random() - 0.5) * 2 * spread
    jitter[i * 3 + 2] = (random() - 0.5) * 2 * spread
  }
  return { path, size, field, offsets, jitter, ...shade }
}

function wrap(x: number): number {
  return x - Math.floor(x)
}

/**
 * A pool of small instanced spheres, written straight into the instance
 * buffers.
 *
 * Every moving thing in the Living Body — blood cells, air, nerve impulses,
 * hormone pulses, urine drops — is one of these: one geometry, one material,
 * one draw call however many particles it holds. Per-frame updates write floats
 * into the existing `instanceMatrix` / `instanceColor` arrays; nothing is
 * allocated after construction.
 */

import {
  AdditiveBlending,
  Color,
  DynamicDrawUsage,
  IcosahedronGeometry,
  InstancedBufferAttribute,
  InstancedMesh,
  MeshBasicMaterial,
  NormalBlending,
  type Group,
} from 'three'

export interface ParticleFieldOptions {
  readonly count: number
  readonly name: string
  readonly color?: string
  /** Additive glow (nerves, hormones) rather than an opaque-ish body (blood). */
  readonly glow?: boolean
  readonly opacity?: number
  /** Icosahedron detail: 0 = 20 triangles, 1 = 80. Default 1. */
  readonly detail?: number
  /** Draw order; glows go after the translucent skin and ignore depth, so they read through it. */
  readonly renderOrder?: number
}

export class ParticleField {
  readonly mesh: InstancedMesh
  readonly material: MeshBasicMaterial
  readonly count: number
  readonly #matrices: Float32Array
  readonly #colors: Float32Array
  readonly #colorAttribute: InstancedBufferAttribute

  constructor(parent: Group, options: ParticleFieldOptions) {
    this.count = Math.max(0, Math.floor(options.count))
    const geometry = new IcosahedronGeometry(1, options.detail ?? 1)
    const glow = options.glow === true
    this.material = new MeshBasicMaterial({
      color: 0xffffff,
      transparent: glow || (options.opacity ?? 1) < 1,
      opacity: options.opacity ?? 1,
      blending: glow ? AdditiveBlending : NormalBlending,
      depthWrite: !glow,
      // A glow is a signal, not tissue: a hormone leaving the pancreas behind
      // the stomach, or an impulse down the cord behind the spine, must read
      // through what lies in front of it.
      depthTest: !glow,
      toneMapped: false,
    })

    const mesh = new InstancedMesh(geometry, this.material, Math.max(1, this.count))
    mesh.name = options.name
    mesh.count = this.count
    // Particles move every frame and span the whole body; a stale bounding
    // sphere would cull them wrongly, and recomputing one per frame costs more
    // than drawing them.
    mesh.frustumCulled = false
    mesh.renderOrder = options.renderOrder ?? (glow ? 12 : 1)
    mesh.instanceMatrix.setUsage(DynamicDrawUsage)
    this.#matrices = mesh.instanceMatrix.array as Float32Array
    this.#matrices.fill(0)

    this.#colors = new Float32Array(Math.max(1, this.count) * 3)
    const base = new Color(options.color ?? '#ffffff')
    for (let i = 0; i < this.count; i++) {
      this.#colors[i * 3] = base.r
      this.#colors[i * 3 + 1] = base.g
      this.#colors[i * 3 + 2] = base.b
    }
    this.#colorAttribute = new InstancedBufferAttribute(this.#colors, 3)
    this.#colorAttribute.setUsage(DynamicDrawUsage)
    mesh.instanceColor = this.#colorAttribute

    this.mesh = mesh
    parent.add(mesh)
  }

  /** Places particle `i` at (x, y, z) with uniform `scale`; scale 0 hides it. */
  set(i: number, x: number, y: number, z: number, scale: number): void {
    const m = this.#matrices
    const o = i * 16
    m[o] = scale
    m[o + 1] = 0
    m[o + 2] = 0
    m[o + 3] = 0
    m[o + 4] = 0
    m[o + 5] = scale
    m[o + 6] = 0
    m[o + 7] = 0
    m[o + 8] = 0
    m[o + 9] = 0
    m[o + 10] = scale
    m[o + 11] = 0
    m[o + 12] = x
    m[o + 13] = y
    m[o + 14] = z
    m[o + 15] = 1
  }

  hide(i: number): void {
    this.set(i, 0, 0, 0, 0)
  }

  setColor(i: number, r: number, g: number, b: number): void {
    const c = this.#colors
    c[i * 3] = r
    c[i * 3 + 1] = g
    c[i * 3 + 2] = b
  }

  /** Reads back particle `i`'s position; for tests. */
  positionOf(i: number): [number, number, number] {
    const o = i * 16
    return [this.#matrices[o + 12]!, this.#matrices[o + 13]!, this.#matrices[o + 14]!]
  }

  scaleOf(i: number): number {
    return this.#matrices[i * 16]!
  }

  colorOf(i: number): [number, number, number] {
    return [this.#colors[i * 3]!, this.#colors[i * 3 + 1]!, this.#colors[i * 3 + 2]!]
  }

  /** Flags the buffers for upload. Call once per frame after writing. */
  commit(colors = false): void {
    this.mesh.instanceMatrix.needsUpdate = true
    if (colors) this.#colorAttribute.needsUpdate = true
  }

  dispose(): void {
    this.mesh.removeFromParent()
    this.mesh.geometry.dispose()
    this.material.dispose()
    this.mesh.dispose()
  }
}

/** Deterministic PRNG (mulberry32), so particle layouts are the same on every load. */
export function createRandom(seed: number): () => number {
  let state = seed >>> 0
  return () => {
    state = (state + 0x6d2b79f5) >>> 0
    let t = state
    t = Math.imul(t ^ (t >>> 15), t | 1)
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61)
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

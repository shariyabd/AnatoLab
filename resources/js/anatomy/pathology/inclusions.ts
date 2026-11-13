/**
 * Things a condition puts *inside* or *on* an organ: stones and cysts.
 *
 * One `InstancedMesh` per condition — one draw call however many stones — built
 * from one seeded geometry. Instance transforms are kept at unit scale and
 * rescaled by intensity, so a slider drag rewrites a few matrices and nothing
 * else. Everything here is owned by the condition and freed by `dispose()`.
 */

import {
  Group,
  IcosahedronGeometry,
  InstancedMesh,
  Matrix4,
  MeshPhysicalMaterial,
  MeshStandardMaterial,
  Quaternion,
  SphereGeometry,
  Vector3,
  type BufferGeometry,
  type Material,
  type Plane,
} from 'three'
import { createRandom, type InclusionKind } from './presets'
import { sampleSurface, type PathologySubject, type SurfaceSample } from './geometryFx'

/** Named so tests and the viewer can find the group in the scene. */
export const INCLUSIONS_NAME = 'pathology-inclusions'

interface Placement {
  readonly position: Vector3
  readonly rotation: Quaternion
  readonly size: number
}

export class PathologyInclusions {
  readonly group = new Group()
  readonly kind: InclusionKind
  readonly #mesh: InstancedMesh
  readonly #geometry: BufferGeometry
  readonly #material: Material & { clippingPlanes: Plane[] | null }
  readonly #placements: Placement[]
  readonly #matrix = new Matrix4()
  readonly #scale = new Vector3()
  #disposed = false

  constructor(kind: InclusionKind, subject: PathologySubject, seed: number) {
    this.kind = kind
    this.group.name = INCLUSIONS_NAME
    const random = createRandom(seed * 31 + 7)

    this.#placements =
      kind === 'stones' ? placeStones(subject, random) : placeCysts(subject, random)
    this.#geometry = kind === 'stones' ? stoneGeometry(random) : new SphereGeometry(1, 28, 18)
    this.#material = kind === 'stones' ? stoneMaterial() : cystMaterial()

    this.#mesh = new InstancedMesh(
      this.#geometry,
      this.#material,
      Math.max(1, this.#placements.length),
    )
    this.#mesh.name = `${INCLUSIONS_NAME}:${kind}`
    this.#mesh.count = this.#placements.length
    // Cysts are see-through and drawn after the organ; stones are opaque and
    // drawn with it, which is what lets them show through a translucent wall.
    this.#mesh.renderOrder = kind === 'cysts' ? 2 : 0
    this.#mesh.frustumCulled = false
    this.group.add(this.#mesh)
    this.setIntensity(0)
  }

  get count(): number {
    return this.#placements.length
  }

  get mesh(): InstancedMesh {
    return this.#mesh
  }

  /** Scales every instance by intensity; 0 hides them outright. */
  setIntensity(intensity: number): void {
    if (this.#disposed) return
    const grow = Math.max(0, Math.min(1, intensity))
    // Stones grow from small to full; cysts swell a little more steeply.
    const factor = this.kind === 'stones' ? 0.35 + 0.65 * grow : 0.2 + 0.8 * grow
    for (let index = 0; index < this.#placements.length; index += 1) {
      const placement = this.#placements[index]!
      const size = placement.size * factor
      this.#scale.set(size, size * (this.kind === 'stones' ? 0.8 : 1), size)
      this.#matrix.compose(placement.position, placement.rotation, this.#scale)
      this.#mesh.setMatrixAt(index, this.#matrix)
    }
    this.#mesh.instanceMatrix.needsUpdate = true
    this.#mesh.visible = grow > 0.001 && this.#placements.length > 0
  }

  setVisible(visible: boolean): void {
    this.group.visible = visible
  }

  setClippingPlanes(planes: Plane[] | null): void {
    if (this.#material.clippingPlanes === planes) return
    this.#material.clippingPlanes = planes
  }

  dispose(): void {
    if (this.#disposed) return
    this.#disposed = true
    this.group.removeFromParent()
    this.group.clear()
    this.#geometry.dispose()
    this.#material.dispose()
    this.#mesh.dispose()
  }
}

/**
 * A cluster of 4–7 stones just under the surface: under the anchor on a single
 * mesh, at the centre of a target structure, or under a seeded front-facing
 * point when the whole organ is the subject. One or two strays sit apart from
 * the cluster, as they do.
 */
function placeStones(subject: PathologySubject, random: () => number): Placement[] {
  const bounds = subject.bounds
  const size = bounds.getSize(new Vector3())
  const span = Math.max(size.x, size.y, size.z, 0.2)
  // A floor, so stones in a small gland are still stones and not grit.
  const base = Math.min(0.2, Math.max(0.06, span * 0.07))

  const centres: Vector3[] = []
  const surface = sampleSurface(subject.meshes, 8, random, (point) =>
    subject.anchor === null ? true : point.distanceTo(subject.anchor) < 0.6,
  )

  if (subject.anchor !== null) {
    const under = nearestTo(surface, subject.anchor)
    centres.push(
      under === null
        ? subject.anchor.clone()
        : under.position.clone().addScaledVector(under.normal, -base * 1.6),
    )
  } else if (subject.isStructure) {
    // A structure of its own (a renal pelvis node, a gallbladder): the middle
    // of it is inside it.
    centres.push(bounds.getCenter(new Vector3()))
  } else {
    for (const sample of surface.slice(0, 2)) {
      centres.push(sample.position.clone().addScaledVector(sample.normal, -base * 1.6))
    }
  }
  if (centres.length === 0) centres.push(bounds.getCenter(new Vector3()))

  const placements: Placement[] = []
  const total = 4 + Math.floor(random() * 4)
  for (let index = 0; index < total; index += 1) {
    const centre = centres[index % centres.length]!
    const stray = index === total - 1 && total > 5
    const spread = base * (stray ? 3.2 : 1.4)
    const offset = new Vector3(random() - 0.5, random() - 0.5, random() - 0.5).multiplyScalar(
      spread * 2,
    )
    placements.push({
      position: centre.clone().add(offset),
      rotation: new Quaternion().setFromAxisAngle(
        new Vector3(random() - 0.5, random() - 0.5, random() - 0.5).normalize(),
        random() * Math.PI * 2,
      ),
      size: base * (index === 0 ? 1.15 : 0.45 + random() * 0.55),
    })
  }
  return placements
}

/** 6–14 domes of varied size on the surface, pushed out so each bulges. */
function placeCysts(subject: PathologySubject, random: () => number): Placement[] {
  const size = subject.bounds.getSize(new Vector3())
  const span = Math.max(size.x, size.y, size.z, 0.2)
  const base = Math.min(0.26, Math.max(0.05, span * 0.085))
  const count = 10 + Math.floor(random() * 9)
  const samples = sampleSurface(subject.meshes, count, random, (point) =>
    subject.anchor === null ? true : point.distanceTo(subject.anchor) < 1.0,
  )

  return samples.map((sample, index) => {
    const radius = base * (index === 0 ? 1.25 : 0.35 + random() * 0.75)
    return {
      position: sample.position.clone().addScaledVector(sample.normal, radius * 0.25),
      rotation: new Quaternion(),
      size: radius,
    }
  })
}

function nearestTo(samples: readonly SurfaceSample[], target: Vector3): SurfaceSample | null {
  let best: SurfaceSample | null = null
  let distance = Infinity
  for (const sample of samples) {
    const d = sample.position.distanceToSquared(target)
    if (d < distance) {
      distance = d
      best = sample
    }
  }
  return best
}

/** An icosphere with seeded vertex jitter: faceted and irregular, like a calculus. */
function stoneGeometry(random: () => number): BufferGeometry {
  const geometry = new IcosahedronGeometry(1, 2)
  const position = geometry.getAttribute('position')
  const offsets = new Map<string, number>()
  const point = new Vector3()
  const lobes = [
    new Vector3(random() - 0.5, random() - 0.5, random() - 0.5).normalize(),
    new Vector3(random() - 0.5, random() - 0.5, random() - 0.5).normalize(),
  ]

  for (let index = 0; index < position.count; index += 1) {
    point.fromBufferAttribute(position, index)
    // Non-indexed geometry: coincident vertices must move together or the
    // stone tears open along every edge.
    const key = `${point.x.toFixed(4)},${point.y.toFixed(4)},${point.z.toFixed(4)}`
    let scale = offsets.get(key)
    if (scale === undefined) {
      const lobe = lobes.reduce((sum, axis) => sum + Math.max(0, point.dot(axis)) ** 3 * 0.35, 0)
      scale = 0.78 + random() * 0.3 + lobe
      offsets.set(key, scale)
    }
    point.multiplyScalar(scale)
    position.setXYZ(index, point.x, point.y, point.z)
  }
  geometry.computeVertexNormals()
  return geometry
}

function stoneMaterial(): MeshStandardMaterial {
  return new MeshStandardMaterial({
    color: 0xb58a4e,
    roughness: 0.82,
    metalness: 0,
    flatShading: true,
  })
}

function cystMaterial(): MeshPhysicalMaterial {
  return new MeshPhysicalMaterial({
    color: 0xf1d88e,
    roughness: 0.12,
    metalness: 0,
    transparent: true,
    opacity: 0.62,
    depthWrite: false,
    clearcoat: 1,
    clearcoatRoughness: 0.08,
    sheen: 0.4,
    sheenColor: 0xfff4d6,
  })
}

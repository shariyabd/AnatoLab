/**
 * One condition on one organ: the patched materials, their shared uniforms and
 * any inclusions — and the exact way back to healthy.
 *
 * The viewer's own material registry keeps pointing at the organ's original
 * materials, and keeps changing them: isolation fades their opacity, a section
 * gives them clipping planes, the wireframe layer, a simulation tint. So the
 * originals stay authoritative and `sync()` copies that state onto the patched
 * clones before each frame. Clearing puts the originals back on every mesh and
 * disposes only what this class created — clones and inclusions — never a
 * texture, which the clone shares with the original and the asset cache owns.
 */

import {
  DoubleSide,
  FrontSide,
  Group,
  Mesh as ThreeMesh,
  MeshBasicMaterial,
  Raycaster,
  Vector3,
  type Material,
  type Mesh,
  type Object3D,
  type Plane,
} from 'three'
import { FIT_SIZE } from '../constants'
import type { PathologyPreset } from '../types'
import { PATHOLOGY_PRESETS, createRandom, type PresetSpec } from './presets'
import {
  createPathologyUniforms,
  createPatchedMaterial,
  type PathologyUniforms,
} from './materialPatch'
import {
  collectMeshes,
  meanThickness,
  placeCondition,
  sampleSurface,
  type PathologySubject,
} from './geometryFx'
import { PathologyInclusions } from './inclusions'

/** The subset of material state the viewer changes and a clone must follow. */
type Mirrored = Material & {
  color?: { copy(source: unknown): unknown }
  emissive?: { copy(source: unknown): unknown }
  wireframe?: boolean
  clippingPlanes: Plane[] | null
}

interface Swap {
  readonly mesh: Mesh
  readonly original: Material | Material[]
  readonly patched: Material | Material[]
}

/**
 * Where the viewer's camera starts (AnatomyViewer's home view): in front of the
 * organ and a little above it. "Can the student see it" is asked from here.
 */
export const HOME_VIEW = new Vector3(0, FIT_SIZE * 0.25, FIT_SIZE * 1.55)

/** Opacity left on the structures around a hidden target. */
export const GHOST_OPACITY = 0.12

/** Share of a target's surface that must be hidden before its surroundings are ghosted. */
const HIDDEN_SHARE = 0.4

interface Ghost {
  readonly mesh: Mesh
  readonly original: Material | Material[]
  readonly ghost: Material | Material[]
}

export interface ConditionSetup {
  readonly preset: PathologyPreset
  readonly subject: PathologySubject
  readonly seed: number
}

export class PathologyController {
  /** Added to the viewer's model group once; inclusions live under it. */
  readonly group = new Group()

  #spec: PresetSpec | null = null
  #setup: ConditionSetup | null = null
  #uniforms: PathologyUniforms | null = null
  #swaps: Swap[] = []
  /** original → patched, so meshes that shared a material still share one. */
  #pairs = new Map<Material, Material>()
  #inclusions: PathologyInclusions | null = null
  /** Structures faded so a hidden target shows through; kept in both compare halves. */
  #ghosts: Ghost[] = []
  #ghostPairs = new Map<Material, Material>()
  #intensity = 0
  #showingCondition = true

  constructor() {
    this.group.name = 'pathology'
  }

  get active(): boolean {
    return this.#setup !== null
  }

  get setup(): ConditionSetup | null {
    return this.#setup
  }

  get intensity(): number {
    return this.#intensity
  }

  get inclusions(): PathologyInclusions | null {
    return this.#inclusions
  }

  /** Every patched material, for tests and disposal accounting. */
  get patchedMaterials(): readonly Material[] {
    return [...this.#pairs.values()]
  }

  /** Meshes faded around a hidden target, for tests. */
  get ghostedMeshes(): readonly Mesh[] {
    return this.#ghosts.map((ghost) => ghost.mesh)
  }

  /**
   * Patches the subject's meshes for `preset`, at intensity 0. Replaces any
   * condition already applied. The caller tweens `setIntensity` up.
   *
   * A target structure that sits under its neighbours as seen from the home
   * camera — vocal folds inside the larynx, a parathyroid behind the thyroid —
   * would change invisibly, so its neighbours are faded to a ghost for as long
   * as the condition is on (in both halves of compare, so healthy and unhealthy
   * are the same view).
   */
  apply(setup: ConditionSetup): void {
    this.clear()

    const spec = PATHOLOGY_PRESETS[setup.preset]
    const occluders = setup.subject.isStructure ? neighboursOf(setup.subject.meshes) : []
    const visible = occluders.length > 0 ? visibilityFrom(HOME_VIEW, occluders) : undefined
    const placement = placeCondition(spec, setup.subject, setup.seed, {
      visible,
      thickness: meanThickness(setup.subject.meshes),
    })
    const uniforms = createPathologyUniforms(spec, placement)

    this.#spec = spec
    this.#setup = setup
    this.#uniforms = uniforms
    this.#intensity = 0

    for (const mesh of setup.subject.meshes) {
      const original = mesh.material
      const patched = Array.isArray(original)
        ? original.map((material) => this.#patchedFor(material, uniforms))
        : this.#patchedFor(original, uniforms)
      this.#swaps.push({ mesh, original, patched })
      mesh.material = patched
    }

    if (spec.inclusions !== undefined) {
      this.#inclusions = new PathologyInclusions(spec.inclusions, setup.subject, setup.seed)
      this.group.add(this.#inclusions.group)
    }

    if (visible !== undefined && isMostlyHidden(setup.subject, visible, setup.seed)) {
      for (const mesh of occluders) {
        const original = mesh.material
        const ghost = Array.isArray(original)
          ? original.map((material) => this.#ghostFor(material))
          : this.#ghostFor(original)
        this.#ghosts.push({ mesh, original, ghost })
        mesh.material = ghost
      }
    }

    this.#showingCondition = true
    this.sync()
  }

  setIntensity(intensity: number): void {
    const value = Math.max(0, Math.min(1, intensity))
    this.#intensity = value
    if (this.#uniforms !== null) this.#uniforms.paIntensity.value = value
    this.#inclusions?.setIntensity(value)
  }

  /** Compare pass: the organ exactly as it was, inclusions hidden. */
  showHealthy(): void {
    if (!this.#showingCondition) return
    this.#showingCondition = false
    for (const swap of this.#swaps) {
      if (swap.mesh.material === swap.patched) swap.mesh.material = swap.original
    }
    this.#inclusions?.setVisible(false)
  }

  showCondition(): void {
    if (this.#showingCondition) return
    this.#showingCondition = true
    for (const swap of this.#swaps) {
      if (swap.mesh.material === swap.original) swap.mesh.material = swap.patched
    }
    this.#inclusions?.setVisible(true)
  }

  /**
   * Copies the viewer-driven state of each original onto its clone. Cheap —
   * a handful of assignments per material — and needs no recompile: clipping
   * plane count and wireframe are tracked by the renderer itself.
   */
  sync(): void {
    const needsWindow = (this.#spec?.surface?.translucency ?? 0) > 0
    let clipping: Plane[] | null = null

    for (const [original, patched] of this.#pairs) {
      const source = original as Mirrored
      const target = patched as Mirrored
      if (source.color !== undefined) target.color?.copy(source.color)
      if (source.emissive !== undefined) target.emissive?.copy(source.emissive)
      target.opacity = source.opacity
      target.transparent = source.transparent || needsWindow
      target.depthWrite = source.depthWrite
      target.side = source.side
      target.visible = source.visible
      if (source.wireframe !== undefined) target.wireframe = source.wireframe
      target.clippingPlanes = source.clippingPlanes
      clipping ??= source.clippingPlanes
    }

    for (const [original, ghost] of this.#ghostPairs) {
      const source = original as Mirrored
      const target = ghost as Mirrored
      if (source.color !== undefined) target.color?.copy(source.color)
      target.opacity = source.opacity * GHOST_OPACITY
      target.transparent = true
      target.depthWrite = false
      // One layer per surface: a double-sided ghost stacks two, and a few
      // wrapped structures stacked that way are opaque again.
      target.side = FrontSide
      target.visible = source.visible
      if (source.wireframe !== undefined) target.wireframe = source.wireframe
      target.clippingPlanes = source.clippingPlanes
    }

    if (this.#inclusions !== null) {
      this.#inclusions.setClippingPlanes(clipping)
      this.#inclusions.group.visible = this.#showingCondition && this.#subjectVisible()
    }
  }

  /** Restores every original material and frees everything this created. */
  clear(): void {
    this.showCondition()
    // Unconditionally: the viewer drops any hover clone before clearing, and a
    // mesh left in anything but its own material would be a leak.
    for (const swap of this.#swaps) swap.mesh.material = swap.original
    this.#swaps = []

    for (const patched of this.#pairs.values()) patched.dispose()
    this.#pairs = new Map()

    for (const ghost of this.#ghosts) {
      if (ghost.mesh.material === ghost.ghost) ghost.mesh.material = ghost.original
    }
    this.#ghosts = []
    for (const ghost of this.#ghostPairs.values()) ghost.dispose()
    this.#ghostPairs = new Map()

    this.#inclusions?.dispose()
    this.#inclusions = null
    this.group.clear()

    this.#spec = null
    this.#setup = null
    this.#uniforms = null
    this.#intensity = 0
    this.#showingCondition = true
  }

  dispose(): void {
    this.clear()
    this.group.removeFromParent()
  }

  #patchedFor(original: Material, uniforms: PathologyUniforms): Material {
    const existing = this.#pairs.get(original)
    if (existing !== undefined) return existing
    const patched = createPatchedMaterial(original, uniforms)
    this.#pairs.set(original, patched)
    return patched
  }

  #ghostFor(original: Material): Material {
    const existing = this.#ghostPairs.get(original)
    if (existing !== undefined) return existing
    const ghost = original.clone()
    ghost.transparent = true
    ghost.depthWrite = false
    ghost.side = FrontSide
    ghost.opacity = original.opacity * GHOST_OPACITY
    this.#ghostPairs.set(original, ghost)
    return ghost
  }

  /** A structure subject hidden by isolation hides its stones too. */
  #subjectVisible(): boolean {
    const meshes = this.#setup?.subject.meshes ?? []
    return meshes.some((mesh) => {
      let node: Mesh['parent'] | Mesh = mesh
      while (node !== null) {
        if (!node.visible) return false
        node = node.parent
      }
      return true
    })
  }
}

/** World-space centre of the anchor, for callers holding a `Vec3` tuple. */
export function toVector(tuple: readonly [number, number, number]): Vector3 {
  return new Vector3(tuple[0], tuple[1], tuple[2])
}

/**
 * Every other mesh of the organ the subject belongs to: the model root is the
 * subject's topmost ancestor below the scene.
 */
function neighboursOf(subjectMeshes: readonly Mesh[]): Mesh[] {
  const first = subjectMeshes[0]
  if (first === undefined) return []
  let root: Object3D = first
  while (root.parent !== null && !(root.parent as Object3D & { isScene?: boolean }).isScene) {
    root = root.parent
  }
  const own = new Set<Mesh>(subjectMeshes)
  return collectMeshes(root).filter((mesh) => !own.has(mesh) && mesh.visible)
}

/**
 * True when nothing in `occluders` lies between a point and `eye`.
 *
 * Tested against double-sided stand-ins that share the occluders' geometry and
 * world matrix: a structure wrapped inside another (a uterine body inside the
 * wall around it) is seen from the inside of that wrapper, and a front-side
 * material would let the ray out through its back faces.
 */
function visibilityFrom(eye: Vector3, occluders: readonly Mesh[]): (point: Vector3) => boolean {
  const both = new MeshBasicMaterial({ side: DoubleSide })
  const proxies = occluders.map((mesh) => {
    const proxy = new ThreeMesh(mesh.geometry, both)
    proxy.matrixAutoUpdate = false
    proxy.matrixWorld.copy(mesh.matrixWorld)
    return proxy
  })
  const raycaster = new Raycaster()
  const direction = new Vector3()
  const origin = new Vector3()
  return (point) => {
    direction.subVectors(eye, point)
    const distance = direction.length()
    if (distance < 1e-6) return true
    direction.divideScalar(distance)
    origin.copy(point).addScaledVector(direction, 1e-3)
    raycaster.set(origin, direction)
    raycaster.far = distance
    return raycaster.intersectObjects(proxies, false).length === 0
  }
}

function isMostlyHidden(
  subject: PathologySubject,
  visible: (point: Vector3) => boolean,
  seed: number,
): boolean {
  // Every sample counts, front and back: only the neighbours are tested, so
  // the far side of the structure is hidden only if something else is behind
  // it too — and the exported meshes' winding is not reliable enough to
  // pick out a front by normal.
  const samples = sampleSurface(subject.meshes, 24, createRandom(seed * 13 + 5))
  if (samples.length === 0) return false
  const hidden = samples.filter((sample) => !visible(sample.position)).length
  return hidden / samples.length >= HIDDEN_SHARE
}

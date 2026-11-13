import { describe, expect, it } from 'vitest'
import {
  BoxGeometry,
  CylinderGeometry,
  Group,
  Mesh,
  MeshStandardMaterial,
  Scene,
  SphereGeometry,
  Vector3,
  type Material,
} from 'three'
import { PATHOLOGY_PRESETS } from './presets'
import {
  AUTHORED_THICKNESS,
  boundsOf,
  collectMeshes,
  featureScale,
  meanThickness,
  placeCondition,
  shapeScale,
  type PathologySubject,
} from './geometryFx'
import { accentOf, createPathologyUniforms, fitFor } from './materialPatch'
import { GHOST_OPACITY, PathologyController } from './PathologyController'

function subjectOf(meshes: Mesh[], isStructure = true): PathologySubject {
  return { meshes, bounds: boundsOf(meshes), anchor: null, isStructure }
}

/** A scene like the viewer's: scene → model group → organ root → structure meshes. */
function organ(...meshes: Mesh[]): { scene: Scene; root: Group } {
  const scene = new Scene()
  const modelGroup = new Group()
  const root = new Group()
  scene.add(modelGroup)
  modelGroup.add(root)
  for (const mesh of meshes) root.add(mesh)
  scene.updateMatrixWorld(true)
  return { scene, root }
}

describe('subject thickness', () => {
  it('measures a ball as its radius and a thin tube as a fraction of its length', () => {
    const ball = new Mesh(new SphereGeometry(1, 64, 48))
    expect(meanThickness([ball])).toBeCloseTo(1, 1)

    const nerve = new Mesh(new CylinderGeometry(0.01, 0.01, 3, 24, 1, false))
    expect(meanThickness([nerve])).toBeLessThan(0.02)
    expect(meanThickness([])).toBe(0)
  })

  it('keeps organ-sized subjects at full strength and scales thin ones down', () => {
    expect(featureScale(1)).toBe(1)
    expect(featureScale(0)).toBe(1)
    expect(featureScale(AUTHORED_THICKNESS / 4)).toBeCloseTo(0.25, 5)
    expect(featureScale(0.0001)).toBe(0.06)
    // Swelling keeps four times more, so a thin nerve still visibly thickens.
    expect(shapeScale(AUTHORED_THICKNESS / 8)).toBeCloseTo(0.5, 5)
    expect(shapeScale(10)).toBe(1)
  })

  it('leaves an organ-sized subject exactly as authored', () => {
    expect(fitFor(AUTHORED_THICKNESS).toArray()).toEqual([1, 1, 0, 1])
    const thin = fitFor(0.01).toArray()
    expect(thin[0]).toBeCloseTo(shapeScale(0.01), 6)
    expect(thin[0]).toBeLessThan(0.3)
    expect(thin[1]).toBeGreaterThan(3)
    expect(thin[2]).toBeGreaterThan(0)
    expect(thin[3]).toBeGreaterThanOrEqual(0.45)
  })

  it('lays a flat accent only over thin subjects, and never for local presets', () => {
    const spec = PATHOLOGY_PRESETS.atrophy
    const geometry = placeCondition(spec, subjectOf([new Mesh(new SphereGeometry(1, 16, 12))]), 1)
    expect(createPathologyUniforms(spec, geometry).paFitDetail.value.y).toBe(0)
    const thin = createPathologyUniforms(spec, { ...geometry, thickness: 0.01 })
    expect(thin.paFitDetail.value.y).toBeGreaterThan(0.4)
    expect(thin.paAccent.value.w).toBe(1)

    for (const key of ['tumour-mass', 'fracture', 'stones', 'cysts'] as const) {
      expect(accentOf(PATHOLOGY_PRESETS[key])).toBeUndefined()
    }
    expect(accentOf(PATHOLOGY_PRESETS['tar-deposits'])).toBeDefined()
  })
})

describe('placement on a split subject', () => {
  it('runs a fracture through bone, not through the gap between two bones', () => {
    const left = new Mesh(new BoxGeometry(0.4, 0.4, 0.4))
    const right = new Mesh(new BoxGeometry(0.4, 0.4, 0.4))
    left.position.set(-1.5, 0, 0)
    right.position.set(1.5, 0, 0)
    organ(left, right)

    const placed = placeCondition(PATHOLOGY_PRESETS.fracture, subjectOf([left, right]), 3)
    const crack = placed.crack!
    // The plane cuts across x; its offset must land inside one of the bones.
    const x = crack.constant / crack.normal.x
    expect(Math.abs(Math.abs(x) - 1.5)).toBeLessThan(0.45)
  })

  it('puts a mass where the camera can see it, deterministically', () => {
    const target = new Mesh(new SphereGeometry(0.5, 32, 24))
    const lid = new Mesh(new BoxGeometry(3, 3, 0.1))
    lid.position.set(-1.2, 0, 0.8) // covers the left of the target's front
    organ(target, lid)
    const visible = (point: Vector3): boolean => point.x > 0
    const a = placeCondition(PATHOLOGY_PRESETS['tumour-mass'], subjectOf([target]), 5, { visible })
    const b = placeCondition(PATHOLOGY_PRESETS['tumour-mass'], subjectOf([target]), 5, { visible })
    expect(a.lumpCentre!.x).toBeGreaterThan(0)
    expect(a.lumpCentre!.toArray()).toEqual(b.lumpCentre!.toArray())
  })
})

describe('ghosting around a hidden target', () => {
  function wrapped(): { inner: Mesh; outer: Mesh; beside: Mesh; material: Material } {
    const material = new MeshStandardMaterial()
    const inner = new Mesh(new SphereGeometry(0.3, 24, 16), material)
    inner.name = 'organ__inner'
    const outer = new Mesh(new SphereGeometry(1.2, 32, 24), material.clone())
    outer.name = 'organ__outer'
    const beside = new Mesh(new SphereGeometry(0.3, 16, 12), material.clone())
    beside.name = 'organ__beside'
    beside.position.set(2.5, 0, 0)
    organ(inner, outer, beside)
    return { inner, outer, beside, material }
  }

  it('fades the neighbours of a structure sealed inside another, then restores them', () => {
    const { inner, outer, beside } = wrapped()
    const outerMaterial = outer.material
    const controller = new PathologyController()
    controller.apply({ preset: 'inflammation', subject: subjectOf([inner]), seed: 1 })

    expect(controller.ghostedMeshes).toContain(outer)
    expect(outer.material).not.toBe(outerMaterial)
    controller.sync()
    const ghost = outer.material as Material
    expect(ghost.transparent).toBe(true)
    expect(ghost.depthWrite).toBe(false)
    expect(ghost.opacity).toBeCloseTo(GHOST_OPACITY, 5)

    // Healthy half of compare keeps the same ghost: both halves are one view.
    controller.showHealthy()
    expect(outer.material).toBe(ghost)
    controller.showCondition()

    let freed = false
    ghost.addEventListener('dispose', () => (freed = true))
    controller.clear()
    expect(outer.material).toBe(outerMaterial)
    expect(beside.material).not.toBe(ghost)
    expect(controller.ghostedMeshes).toHaveLength(0)
    expect(freed).toBe(true)
  })

  it('leaves a structure in plain view, and a whole organ, alone', () => {
    const { outer, beside } = wrapped()
    const controller = new PathologyController()
    controller.apply({ preset: 'inflammation', subject: subjectOf([beside]), seed: 1 })
    expect(controller.ghostedMeshes).toHaveLength(0)

    const everything = collectMeshes(outer.parent!)
    controller.apply({ preset: 'inflammation', subject: subjectOf(everything, false), seed: 1 })
    expect(controller.ghostedMeshes).toHaveLength(0)
    controller.dispose()
  })
})

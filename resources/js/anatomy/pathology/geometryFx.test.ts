import { describe, expect, it } from 'vitest'
import { Box3, Group, Matrix4, Mesh, MeshStandardMaterial, SphereGeometry, Vector3 } from 'three'
import { PATHOLOGY_PRESETS, createRandom } from './presets'
import { boundsOf, collectMeshes, placeCondition, sampleSurface, seedOffset } from './geometryFx'
import { PathologyInclusions } from './inclusions'
import {
  clampSplit,
  dividerX,
  hitsDivider,
  renderSplit,
  splitFromClientX,
  supportsScissor,
} from './compare'
import type { PathologySubject } from './geometryFx'
import type { Camera, Scene } from 'three'

const RADIUS = 1.9

function sphereSubject(anchor: Vector3 | null = null): PathologySubject {
  const mesh = new Mesh(new SphereGeometry(RADIUS, 48, 32), new MeshStandardMaterial())
  const root = new Group()
  root.add(mesh)
  root.updateWorldMatrix(true, true)
  const meshes = collectMeshes(root)
  return { meshes, bounds: boundsOf(meshes), anchor, isStructure: false }
}

describe('surface sampling', () => {
  it('returns points on the surface with outward normals', () => {
    const subject = sphereSubject()
    const samples = sampleSurface(subject.meshes, 50, createRandom(3))
    expect(samples).toHaveLength(50)
    for (const sample of samples) {
      expect(sample.position.length()).toBeGreaterThan(RADIUS * 0.97)
      expect(sample.position.length()).toBeLessThanOrEqual(RADIUS + 1e-6)
      expect(sample.normal.dot(sample.position.clone().normalize())).toBeGreaterThan(0.9)
    }
  })

  it('is deterministic by seed', () => {
    const subject = sphereSubject()
    const a = sampleSurface(subject.meshes, 10, createRandom(11)).map((s) => s.position.toArray())
    const b = sampleSurface(subject.meshes, 10, createRandom(11)).map((s) => s.position.toArray())
    const c = sampleSurface(subject.meshes, 10, createRandom(12)).map((s) => s.position.toArray())
    expect(b).toEqual(a)
    expect(c).not.toEqual(a)
  })

  it('honours a filter and gives up rather than looping when it rejects everything', () => {
    const subject = sphereSubject()
    const top = sampleSurface(subject.meshes, 20, createRandom(5), (p) => p.y > 1)
    expect(top.length).toBe(20)
    for (const sample of top) expect(sample.position.y).toBeGreaterThan(1)

    expect(sampleSurface(subject.meshes, 5, createRandom(5), () => false)).toEqual([])
    expect(sampleSurface([], 5, createRandom(5))).toEqual([])
  })

  it('samples in world space, following the mesh transform', () => {
    const subject = sphereSubject()
    const mesh = subject.meshes[0]!
    mesh.applyMatrix4(new Matrix4().makeTranslation(10, 0, 0))
    mesh.updateWorldMatrix(true, false)
    const samples = sampleSurface(subject.meshes, 5, createRandom(1))
    for (const sample of samples) expect(sample.position.x).toBeGreaterThan(10 - RADIUS - 1e-6)
  })
})

describe('placeCondition', () => {
  it('turns a single-mesh anchor into a region of the preset radius', () => {
    const anchor = new Vector3(0, 0, RADIUS)
    const placed = placeCondition(PATHOLOGY_PRESETS.clouding, sphereSubject(anchor), 7)
    expect(placed.region?.centre.toArray()).toEqual([0, 0, RADIUS])
    expect(placed.region?.radius).toBe(PATHOLOGY_PRESETS.clouding.regionRadius)
    expect(placed.centre.toArray()).toEqual([0, 0, RADIUS])
  })

  it('places a tumour on the front of the organ, deterministically', () => {
    const a = placeCondition(PATHOLOGY_PRESETS['tumour-mass'], sphereSubject(), 9)
    const b = placeCondition(PATHOLOGY_PRESETS['tumour-mass'], sphereSubject(), 9)
    expect(a.lumpCentre).not.toBeNull()
    expect(a.lumpCentre!.z).toBeGreaterThan(0)
    expect(b.lumpCentre!.toArray()).toEqual(a.lumpCentre!.toArray())
    expect(a.crack).toBeNull()
  })

  it('runs a fracture plane across the longest axis, tilted by the seed', () => {
    const subject = sphereSubject()
    const tall: PathologySubject = {
      ...subject,
      bounds: new Box3(new Vector3(-0.3, -1.9, -0.3), new Vector3(0.3, 1.9, 0.3)),
    }
    const placed = placeCondition(PATHOLOGY_PRESETS.fracture, tall, 4)
    expect(placed.crack).not.toBeNull()
    expect(Math.abs(placed.crack!.normal.y)).toBeGreaterThan(0.8)
    expect(placed.crack!.normal.length()).toBeCloseTo(1, 5)
    expect(Math.abs(placed.crack!.tangent.dot(placed.crack!.normal))).toBeLessThan(1e-6)

    const other = placeCondition(PATHOLOGY_PRESETS.fracture, tall, 5)
    expect(other.crack!.normal.toArray()).not.toEqual(placed.crack!.normal.toArray())
  })

  it('maps seeds to distinct noise offsets', () => {
    expect(seedOffset(1).toArray()).toEqual(seedOffset(1).toArray())
    expect(seedOffset(1).toArray()).not.toEqual(seedOffset(2).toArray())
  })
})

describe('inclusions', () => {
  it.each(['stones', 'cysts'] as const)('builds seeded %s that scale with intensity', (kind) => {
    const a = new PathologyInclusions(kind, sphereSubject(), 21)
    const b = new PathologyInclusions(kind, sphereSubject(), 21)
    expect(a.count).toBeGreaterThanOrEqual(kind === 'stones' ? 4 : 6)

    a.setIntensity(1)
    b.setIntensity(1)
    expect(Array.from(a.mesh.instanceMatrix.array)).toEqual(Array.from(b.mesh.instanceMatrix.array))
    expect(a.mesh.visible).toBe(true)

    const full = new Matrix4()
    const half = new Matrix4()
    a.mesh.getMatrixAt(0, full)
    a.setIntensity(0.5)
    a.mesh.getMatrixAt(0, half)
    expect(new Vector3().setFromMatrixScale(half).x).toBeLessThan(
      new Vector3().setFromMatrixScale(full).x,
    )

    a.setIntensity(0)
    expect(a.mesh.visible).toBe(false)

    a.dispose()
    b.dispose()
  })

  it('puts stones under the anchor, inside the surface', () => {
    const anchor = new Vector3(0, 0, RADIUS)
    const stones = new PathologyInclusions('stones', sphereSubject(anchor), 3)
    stones.setIntensity(1)
    const matrix = new Matrix4()
    const position = new Vector3()
    stones.mesh.getMatrixAt(0, matrix)
    position.setFromMatrixPosition(matrix)
    expect(position.length()).toBeLessThan(RADIUS)
    expect(position.distanceTo(anchor)).toBeLessThan(0.8)
    stones.dispose()
  })

  it('frees its geometry and material on dispose', () => {
    const cysts = new PathologyInclusions('cysts', sphereSubject(), 8)
    let freed = 0
    cysts.mesh.geometry.addEventListener('dispose', () => (freed += 1))
    ;(cysts.mesh.material as MeshStandardMaterial).addEventListener('dispose', () => (freed += 1))
    cysts.dispose()
    cysts.dispose()
    expect(freed).toBe(2)
    expect(cysts.group.children).toHaveLength(0)
  })
})

describe('compare geometry', () => {
  it('clamps and converts the split', () => {
    expect(clampSplit(-1)).toBe(0.02)
    expect(clampSplit(2)).toBe(0.98)
    expect(clampSplit(Number.NaN)).toBe(0.5)
    expect(splitFromClientX(300, { left: 100, width: 400 })).toBe(0.5)
    expect(splitFromClientX(300, { left: 100, width: 0 })).toBe(0.5)
    expect(dividerX(0.25, 800)).toBe(200)
    expect(hitsDivider(305, { left: 100, width: 400 }, 0.5)).toBe(true)
    expect(hitsDivider(340, { left: 100, width: 400 }, 0.5)).toBe(false)
  })

  it('draws two scissored passes, healthy first, and always ends on the condition', () => {
    const log: string[] = []
    const renderer = {
      render: () => log.push('render'),
      setScissor: (x: number, _y: number, w: number) => log.push(`scissor:${x}:${w}`),
      setScissorTest: (on: boolean) => log.push(`test:${String(on)}`),
    }
    expect(supportsScissor(renderer)).toBe(true)
    expect(supportsScissor({ render: () => undefined })).toBe(false)

    renderSplit(renderer as never, {} as Scene, {} as Camera, 800, 600, 0.25, {
      showHealthy: () => log.push('healthy'),
      showCondition: () => log.push('condition'),
    })

    expect(log).toEqual([
      'test:true',
      'healthy',
      'scissor:0:200',
      'render',
      'condition',
      'scissor:200:600',
      'render',
      'condition',
      'test:false',
    ])
  })
})

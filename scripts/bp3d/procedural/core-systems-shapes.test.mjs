import { describe, expect, it } from 'vitest'

import { signedVolume, triangleCount } from '../lib/geometry.mjs'
import {
  blurField,
  directionBinner,
  dropSpecks,
  icosphere,
  mergeMeshes,
  orientedEllipsoid,
  pointIndex,
  profiledTube,
  spiralPoints,
  surfaceNets,
  voxelGrid,
} from './core-systems-shapes.mjs'

/** Every edge shared by exactly two triangles. */
function isClosed(mesh) {
  const edges = new Map()
  for (let i = 0; i < mesh.indices.length; i += 3) {
    for (const [a, b] of [
      [0, 1],
      [1, 2],
      [2, 0],
    ]) {
      const u = mesh.indices[i + a]
      const v = mesh.indices[i + b]
      const key = u < v ? `${u}_${v}` : `${v}_${u}`
      edges.set(key, (edges.get(key) ?? 0) + 1)
    }
  }
  return [...edges.values()].every((count) => count === 2)
}

describe('profiledTube', () => {
  it('is a closed tube whose radius follows the profile', () => {
    const curve = Array.from({ length: 11 }, (_, i) => [0, i / 10, 0])
    const tube = profiledTube(curve, (t) => 0.1 + 0.1 * t, { segments: 12 })

    expect(isClosed(tube)).toBe(true)
    expect(triangleCount(tube)).toBe(10 * 12 * 2 + 2 * 12)

    const radiusAt = (row) => Math.hypot(tube.positions[row * 36], tube.positions[row * 36 + 2])
    expect(radiusAt(0)).toBeCloseTo(0.1, 5)
    expect(radiusAt(10)).toBeCloseTo(0.2, 5)
  })

  it('widens the section along the requested direction', () => {
    const curve = [
      [0, 0, 0],
      [0, 1, 0],
    ]
    const tube = profiledTube(curve, () => 0.1, { segments: 16, aspect: 2, wide: [1, 0, 0] })
    let maxX = 0
    let maxZ = 0
    for (let i = 0; i < 16; i++) {
      maxX = Math.max(maxX, Math.abs(tube.positions[i * 3]))
      maxZ = Math.max(maxZ, Math.abs(tube.positions[i * 3 + 2]))
    }
    expect(maxX).toBeCloseTo(0.2, 5)
    expect(maxZ).toBeCloseTo(0.1, 2)
  })
})

describe('orientedEllipsoid', () => {
  it('is closed and has the requested half-axes along the requested directions', () => {
    const shape = orientedEllipsoid(
      [1, 2, 3],
      [
        [[1, 1, 0], 0.5],
        [[0, 0, 1], 0.2],
        [[1, -1, 0], 0.1],
      ],
      3,
    )
    expect(isClosed(shape)).toBe(true)
    let reach = 0
    for (let i = 0; i < shape.positions.length; i += 3) {
      const d = [shape.positions[i] - 1, shape.positions[i + 1] - 2, shape.positions[i + 2] - 3]
      reach = Math.max(reach, Math.abs((d[0] + d[1]) / Math.SQRT2))
    }
    expect(reach).toBeCloseTo(0.5, 3)
  })
})

describe('spiralPoints', () => {
  it('turns the requested number of times, narrowing and rising', () => {
    const points = spiralPoints([0, 0, 0], [0, 0, 1], [1, 0, 0], {
      turns: 2.75,
      r0: 1,
      r1: 0.25,
      height: 2,
      steps: 110,
    })
    expect(points[0]).toEqual([1, 0, 0])
    const last = points[points.length - 1]
    expect(last[2]).toBeCloseTo(2, 6)
    expect(Math.hypot(last[0], last[1])).toBeCloseTo(0.25, 6)
  })
})

describe('surfaceNets', () => {
  it('turns a voxel ball into a closed, outward-wound surface of about the right size', () => {
    const grid = voxelGrid([-1, -1, -1], [1, 1, 1], 0.05)
    let field = new Float32Array(grid.total)
    for (let k = 0; k < grid.n[2]; k++)
      for (let j = 0; j < grid.n[1]; j++)
        for (let i = 0; i < grid.n[0]; i++) {
          const p = [i, j, k].map((c, axis) => grid.min[axis] + (c + 0.5) * grid.size)
          if (Math.hypot(...p) < 0.6) field[grid.index(i, j, k)] = 1
        }
    field = blurField(grid, field)
    const surface = surfaceNets(grid, field, 0.5)

    expect(isClosed(surface)).toBe(true)
    const volume = signedVolume(surface)
    expect(volume).toBeGreaterThan(0)
    expect(volume).toBeGreaterThan(0.8 * ((4 / 3) * Math.PI * 0.6 ** 3))
    expect(volume).toBeLessThan(1.2 * ((4 / 3) * Math.PI * 0.6 ** 3))
  })
})

describe('dropSpecks', () => {
  it('keeps the large piece and drops the small one', () => {
    const big = orientedEllipsoid(
      [0, 0, 0],
      [
        [[1, 0, 0], 1],
        [[0, 1, 0], 1],
        [[0, 0, 1], 1],
      ],
      4,
    )
    const speck = orientedEllipsoid(
      [5, 0, 0],
      [
        [[1, 0, 0], 0.1],
        [[0, 1, 0], 0.1],
        [[0, 0, 1], 0.1],
      ],
      0,
    )
    const kept = dropSpecks(mergeMeshes([big, speck]), 0.05)
    expect(triangleCount(kept)).toBe(triangleCount(big))
  })
})

describe('directionBinner and pointIndex', () => {
  it('bins a direction to the nearest icosphere vertex', () => {
    const sphere = icosphere(2)
    const bin = directionBinner(sphere, 16)
    const v = bin([0, 1, 0])
    const p = [sphere.positions[v * 3], sphere.positions[v * 3 + 1], sphere.positions[v * 3 + 2]]
    expect(p[1]).toBeGreaterThan(0.9)
  })

  it('finds the nearest labelled point', () => {
    const nearest = pointIndex(
      [
        [0, 0, 0],
        [1, 0, 0],
        [0, 1, 0],
      ],
      ['a', 'b', 'c'],
      0.1,
    )
    expect(nearest([0.9, 0.1, 0]).label).toBe('b')
    expect(nearest([0.1, 0.8, 0]).label).toBe('c')
  })
})

import { describe, expect, it } from 'vitest'

import { meshBounds, signedVolume, triangleCount } from '../lib/geometry.mjs'
import {
  clipByPlane,
  compact,
  ellipsoidMesh,
  splitByLabel,
  sweepMesh,
  TISSUES,
  tissueMaterial,
} from './frame-repro-kit.mjs'

/** Every edge of a closed, consistently wound mesh appears once in each direction. */
function isClosedAndConsistent(mesh) {
  const edges = new Map()
  for (let i = 0; i < mesh.indices.length; i += 3) {
    for (let k = 0; k < 3; k++) {
      const a = mesh.indices[i + k]
      const b = mesh.indices[i + ((k + 1) % 3)]
      const key = `${a}_${b}`
      edges.set(key, (edges.get(key) ?? 0) + 1)
    }
  }
  for (const [key, count] of edges) {
    const [a, b] = key.split('_')
    if (count !== 1 || edges.get(`${b}_${a}`) !== 1) return false
  }
  return true
}

describe('frame-repro kit', () => {
  it('builds a closed, outward ellipsoid', () => {
    const mesh = ellipsoidMesh([0, 0, 0], [1, 2, 0.5])
    expect(isClosedAndConsistent(mesh)).toBe(true)
    expect(signedVolume(mesh)).toBeGreaterThan(0)
    // Volume of an ellipsoid is 4/3·π·abc ≈ 4.19; the tessellation is a little under.
    expect(signedVolume(mesh)).toBeGreaterThan(3.8)
    expect(signedVolume(mesh)).toBeLessThan(4.2)
  })

  it('sweeps a closed, outward tube with the requested cross-section', () => {
    const mesh = sweepMesh(
      [
        [0, 0, 0],
        [0, 1, 0],
        [0, 2, 0],
      ],
      () => ({ a: 0.3, b: 0.1 }),
      { side: [1, 0, 0], segments: 32 },
    )
    const bounds = meshBounds(mesh)
    expect(isClosedAndConsistent(mesh)).toBe(true)
    expect(signedVolume(mesh)).toBeGreaterThan(0)
    expect(bounds.max[0]).toBeCloseTo(0.3, 3)
    expect(bounds.max[2]).toBeCloseTo(0.1, 3)
  })

  it('clips with a plane, caps the cut and keeps the solid closed', () => {
    const sphere = ellipsoidMesh([0, 0, 0], [1, 1, 1], undefined, 24, 36)
    const upper = clipByPlane(sphere, [0, 1, 0], 0.25)
    const bounds = meshBounds(upper)

    expect(bounds.min[1]).toBeCloseTo(0.25, 5)
    expect(bounds.max[1]).toBeCloseTo(1, 5)
    expect(isClosedAndConsistent(upper)).toBe(true)
    // Spherical cap of height h = 0.75: π·h²·(3r − h)/3 ≈ 1.325.
    expect(signedVolume(upper)).toBeGreaterThan(1.2)
    expect(signedVolume(upper)).toBeLessThan(1.35)
  })

  it('splits by a centroid label and drops null labels', () => {
    const sphere = ellipsoidMesh([0, 0, 0], [1, 1, 1])
    const pieces = splitByLabel(sphere, ([x, y]) => (y > 0.9 ? null : x < 0 ? 'right' : 'left'))
    const total = triangleCount(sphere)
    const kept = triangleCount(pieces.get('left')) + triangleCount(pieces.get('right'))

    expect(kept).toBeLessThan(total)
    expect(meshBounds(pieces.get('right')).max[0]).toBeLessThan(0.3)
    expect(meshBounds(pieces.get('left')).min[0]).toBeGreaterThan(-0.3)
  })

  it('compacts away unused vertices', () => {
    const positions = Float32Array.from([0, 0, 0, 9, 9, 9, 1, 0, 0, 0, 1, 0])
    const mesh = compact(positions, [0, 2, 3])
    expect(mesh.positions).toHaveLength(9)
    expect(meshBounds(mesh).max).toEqual([1, 1, 0])
  })

  it('has a material for every tissue key', () => {
    for (const key of Object.keys(TISSUES)) {
      expect(tissueMaterial(key).color).toMatch(/^#[0-9a-f]{6}$/i)
    }
    expect(() => tissueMaterial('nope')).toThrow()
  })
})

import { describe, expect, it } from 'vitest'

import { meshBounds, signedVolume } from '../lib/geometry.mjs'
import {
  clipAtHeight,
  lobulate,
  mirrorX,
  orientedEllipsoid,
  resample,
  sweptBody,
} from './viscera-common.mjs'

/** Every edge of a closed, consistently wound surface is used once in each direction. */
function isClosedAndConsistent(mesh) {
  const edges = new Map()
  const { indices } = mesh
  for (let i = 0; i < indices.length; i += 3) {
    for (const [a, b] of [
      [indices[i], indices[i + 1]],
      [indices[i + 1], indices[i + 2]],
      [indices[i + 2], indices[i]],
    ]) {
      const key = `${a}>${b}`
      edges.set(key, (edges.get(key) ?? 0) + 1)
    }
  }
  for (const [key, count] of edges) {
    const [a, b] = key.split('>')
    if (count !== 1 || edges.get(`${b}>${a}`) !== 1) return false
  }
  return true
}

describe('viscera shapes', () => {
  it('sweeps a closed, outward-wound body whose caps agree with its wall', () => {
    const body = sweptBody(
      [
        [0, 0, 0],
        [0, 0.5, 0.05],
        [0, 1, 0],
      ],
      () => [0.2, 0.1],
      { samples: 24, segments: 16 },
    )

    expect(isClosedAndConsistent(body)).toBe(true)
    expect(signedVolume(body)).toBeGreaterThan(0)

    const bounds = meshBounds(body)
    expect(bounds.min[1]).toBeCloseTo(0, 3)
    expect(bounds.max[1]).toBeCloseTo(1, 3)
    // `ra` runs along `side` (x by default), `rb` square to it.
    expect(bounds.max[0]).toBeGreaterThan(bounds.max[2])
  })

  it('builds an oriented ellipsoid of the right volume', () => {
    const ellipsoid = orientedEllipsoid(
      [1, 2, 3],
      [0.3, 0.2, 0.1],
      [
        [0, 1, 0],
        [1, 0, 0],
      ],
    )
    const exact = (4 / 3) * Math.PI * 0.3 * 0.2 * 0.1

    expect(isClosedAndConsistent(ellipsoid)).toBe(true)
    expect(signedVolume(ellipsoid)).toBeGreaterThan(exact * 0.95)
    expect(signedVolume(ellipsoid)).toBeLessThan(exact * 1.01)
    // The first axis is +y, so the long half-axis lies along y.
    const bounds = meshBounds(ellipsoid)
    expect(bounds.max[1] - bounds.min[1]).toBeCloseTo(0.6, 2)
  })

  it('mirrors across the midline and stays outward-wound', () => {
    const left = orientedEllipsoid([0.5, 0, 0], [0.1, 0.2, 0.1])
    const right = mirrorX(left)

    expect(meshBounds(right).max[0]).toBeCloseTo(-meshBounds(left).min[0], 5)
    expect(signedVolume(right)).toBeGreaterThan(0)
  })

  it('lobulates deterministically and only by the amplitude', () => {
    const ellipsoid = orientedEllipsoid([0, 0, 0], [0.2, 0.2, 0.2])
    const a = lobulate(ellipsoid, 0.01, 60, 7)
    const b = lobulate(ellipsoid, 0.01, 60, 7)

    expect(Array.from(a.positions)).toEqual(Array.from(b.positions))
    let largest = 0
    for (let i = 0; i < a.positions.length; i++) {
      largest = Math.max(largest, Math.abs(a.positions[i] - ellipsoid.positions[i]))
    }
    expect(largest).toBeGreaterThan(0)
    expect(largest).toBeLessThanOrEqual(0.01 * Math.sqrt(6) + 1e-6)
  })

  it('clips at a height with a clean planar cut', () => {
    const body = sweptBody(
      [
        [0, 0, 0],
        [0, 1, 0],
      ],
      () => [0.1, 0.1],
    )
    const upper = clipAtHeight(body, 0.4, 'above')
    const lower = clipAtHeight(body, 0.4, 'below')

    expect(meshBounds(upper).min[1]).toBeCloseTo(0.4, 5)
    expect(meshBounds(lower).max[1]).toBeCloseTo(0.4, 5)
  })

  it('resamples a polyline evenly by arc length', () => {
    const points = resample(
      [
        [0, 0, 0],
        [1, 0, 0],
        [1, 3, 0],
      ],
      5,
    )

    expect(points).toHaveLength(5)
    expect(points[0]).toEqual([0, 0, 0])
    expect(points[2][0]).toBeCloseTo(1, 6)
    expect(points[2][1]).toBeCloseTo(1, 6)
    expect(points[4]).toEqual([1, 3, 0])
  })
})

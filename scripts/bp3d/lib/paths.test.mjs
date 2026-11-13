/**
 * The Living Body flow-path geometry (lib/paths.mjs), the path-network
 * builder's joins, the manifest merge of path networks and the organs-layer
 * selection rules — all on synthetic meshes, no BodyParts3D download needed.
 */

import { describe, expect, it } from 'vitest'

import { mergeFragments } from './manifest.mjs'
import { allocateTriangles, elementOwners, selectStructures } from './organs-layer.mjs'
import { buildPathNetworks } from './path-networks.mjs'
import {
  appendSegment,
  createInsideTest,
  geodesicCentreline,
  orderPieces,
  resample,
  smoothPolyline,
} from './paths.mjs'
import { smoothCurve, tubeMesh } from './procedural.mjs'

const distance = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2])

/** An axis-aligned box surface, outward wound. */
function box(min, max) {
  const [x0, y0, z0] = min
  const [x1, y1, z1] = max
  const positions = new Float32Array([
    x0,
    y0,
    z0,
    x1,
    y0,
    z0,
    x1,
    y1,
    z0,
    x0,
    y1,
    z0,
    x0,
    y0,
    z1,
    x1,
    y0,
    z1,
    x1,
    y1,
    z1,
    x0,
    y1,
    z1,
  ])
  const indices = new Uint32Array([
    0, 2, 1, 0, 3, 2, 4, 5, 6, 4, 6, 7, 0, 1, 5, 0, 5, 4, 3, 7, 6, 3, 6, 2, 0, 4, 7, 0, 7, 3, 1, 2,
    6, 1, 6, 5,
  ])
  return { positions, indices }
}

/** An L-shaped tube: up the y axis, then along +x — a bend a straight fit gets wrong. */
function bentTube() {
  const curve = smoothCurve(
    [
      [0, 0, 0],
      [0, 1, 0],
      [0.1, 1.2, 0],
      [1, 1.2, 0],
    ],
    0.02,
  )
  return tubeMesh(curve, 0.05, 12)
}

describe('geodesicCentreline', () => {
  it('follows a bent tube from its start to its far end', () => {
    const line = geodesicCentreline(bentTube(), [0, -0.1, 0], { step: 0.03 })

    expect(line.length).toBeGreaterThan(20)
    expect(distance(line[0], [0, 0, 0])).toBeLessThan(0.08)
    expect(distance(line[line.length - 1], [1, 1.2, 0])).toBeLessThan(0.08)
    // Every point stays near the tube's axis: within its radius of the curve.
    const axis = smoothCurve(
      [
        [0, 0, 0],
        [0, 1, 0],
        [0.1, 1.2, 0],
        [1, 1.2, 0],
      ],
      0.01,
    )
    for (const point of line) {
      const nearest = Math.min(...axis.map((a) => distance(a, point)))
      expect(nearest).toBeLessThan(0.05)
    }
  })

  it('stops where it comes closest to an explicit end', () => {
    const line = geodesicCentreline(bentTube(), [0, 0, 0], { step: 0.03, end: [0, 0.6, 0] })
    expect(distance(line[line.length - 1], [0, 0.6, 0])).toBeLessThan(0.08)
    expect(Math.max(...line.map((p) => p[1]))).toBeLessThan(0.7)
  })
})

describe('polyline helpers', () => {
  it('drops the part of the next segment that doubles back over the join', () => {
    const joined = appendSegment(
      [
        [0, 0, 0],
        [1, 0, 0],
      ],
      [
        [0.9, 0, 0],
        [1, 0, 0],
        [2, 0, 0],
      ],
    )
    expect(joined).toEqual([
      [0, 0, 0],
      [1, 0, 0],
      [2, 0, 0],
    ])
  })

  it('resamples at a uniform spacing and keeps both ends', () => {
    const out = resample(
      [
        [0, 0, 0],
        [1, 0, 0],
      ],
      0.25,
    )
    expect(out).toHaveLength(5)
    expect(out[0]).toEqual([0, 0, 0])
    expect(out[4]).toEqual([1, 0, 0])
  })

  it('smooths without moving the ends', () => {
    const zigzag = Array.from({ length: 11 }, (_, i) => [i, i % 2 === 0 ? 0 : 1, 0])
    const smooth = smoothPolyline(zigzag, 2, 2)
    expect(smooth[0]).toEqual([0, 0, 0])
    expect(smooth[10]).toEqual([10, 0, 0])
    expect(Math.abs(smooth[5][1] - 0.5)).toBeLessThan(0.2)
  })
})

describe('createInsideTest', () => {
  // The skin is a shell: an outer and an inner surface.
  const shell = {
    positions: new Float32Array([
      ...box([-1, -1, -1], [1, 1, 1]).positions,
      ...box([-0.9, -0.9, -0.9], [0.9, 0.9, 0.9]).positions,
    ]),
    indices: new Uint32Array([
      ...box([-1, -1, -1], [1, 1, 1]).indices,
      ...box([0, 0, 0], [1, 1, 1]).indices.map((i) => i + 8),
    ]),
  }
  const inside = createInsideTest(shell, { cell: 0.25 })

  it('counts a point enclosed by a two-surface skin as inside', () => {
    expect(inside([0, 0, 0])).toBe(true)
    expect(inside([0.3, -0.5, 0.2])).toBe(true)
  })

  it('rejects points outside the skin', () => {
    expect(inside([1.5, 0, 0])).toBe(false)
    expect(inside([0, 0, 2])).toBe(false)
    expect(inside([0, 3, 0])).toBe(false)
  })

  it('rejects the gap between two limbs, which only one axis encloses', () => {
    const limbs = {
      positions: new Float32Array([
        ...box([-2, -1, -1], [-1, 1, 1]).positions,
        ...box([1, -1, -1], [2, 1, 1]).positions,
      ]),
      indices: new Uint32Array([
        ...box([0, 0, 0], [1, 1, 1]).indices,
        ...box([0, 0, 0], [1, 1, 1]).indices.map((i) => i + 8),
      ]),
    }
    expect(createInsideTest(limbs, { cell: 0.25 })([0, 0, 0])).toBe(false)
  })
})

describe('orderPieces', () => {
  it('finds the route through shuffled, flipped pieces', () => {
    const pieces = [
      {
        id: 'c',
        ends: [
          [3, 0, 0],
          [2.1, 0, 0],
        ],
      },
      {
        id: 'a',
        ends: [
          [0.1, 0, 0],
          [1, 0, 0],
        ],
      },
      {
        id: 'b',
        ends: [
          [2, 0, 0],
          [1.1, 0, 0],
        ],
      },
    ]
    expect(orderPieces(pieces, [0, 0, 0], [3.1, 0, 0])).toEqual([
      { id: 'a', reversed: false },
      { id: 'b', reversed: true },
      { id: 'c', reversed: true },
    ])
  })
})

describe('buildPathNetworks', () => {
  const context = {
    geometryOf: () => {
      throw new Error('no geometry in this test')
    },
    structureCentre: () => [0, 0, 0],
    nerveItems: [],
    insideBody: (point) => Math.abs(point[0]) < 2,
    expand: () => new Set(),
  }

  it('starts a branch on its parent and ends a tributary on its target', () => {
    const { networks, problems } = buildPathNetworks(context, {
      urinary: [
        {
          id: 'main',
          name: 'Main',
          segments: [{ point: [0, 1, 0] }, { point: [0, 0, 0] }, { point: [0, -1, 0] }],
        },
        {
          id: 'branch',
          name: 'Branch',
          join: { start: 'main' },
          segments: [{ point: [1, 0.02, 0] }],
        },
        {
          id: 'tributary',
          name: 'Tributary',
          join: { end: 'main' },
          segments: [{ point: [-1, 0.5, 0] }, { point: [-0.5, 0.3, 0] }],
        },
      ],
    })

    expect(problems).toEqual([])
    const [main, branch, tributary] = networks.urinary
    expect(main.id).toBe('main')
    expect(main.points.some((p) => p.every((v, i) => v === branch.points[0][i]))).toBe(true)
    const end = tributary.points[tributary.points.length - 1]
    expect(main.points.some((p) => p.every((v, i) => v === end[i]))).toBe(true)
  })

  it('reports points outside the body', () => {
    const { problems } = buildPathNetworks(context, {
      airway: [
        { id: 'main', name: 'Main', segments: [{ point: [0, 0, 0] }, { point: [3, 0, 0] }] },
      ],
    })
    expect(problems).toHaveLength(1)
    expect(problems[0]).toMatch(/airway\/main: \d+ of \d+ points outside the skin/)
  })
})

describe('mergeFragments path networks', () => {
  const network = [
    {
      id: 'main',
      name: 'Main',
      points: [
        [0, 0, 0],
        [0, 1, 0],
      ],
    },
  ]

  it('carries a fragment’s networks into the manifest', () => {
    const manifest = mergeFragments([
      { group: 'paths', paths: { urinary: network[0].points }, pathNetworks: { urinary: network } },
    ])
    expect(manifest.pathNetworks).toEqual({ urinary: network })
    expect(manifest.paths.urinary).toEqual(network[0].points)
  })

  it('refuses a network declared by two fragments', () => {
    expect(() =>
      mergeFragments([
        { group: 'a', pathNetworks: { urinary: network } },
        { group: 'b', pathNetworks: { urinary: network } },
      ]),
    ).toThrow(/declared by more than one fragment/)
  })
})

describe('organs layer selection', () => {
  const rows = [
    {
      slug: 'larynx',
      structures: [
        { node: 'larynx__hyoid-bone', elements: ['FJ1'] },
        { node: 'larynx__epiglottis', elements: ['FJ2'] },
      ],
    },
    {
      slug: 'tongue',
      structures: [
        { node: 'tongue__apex', elements: ['FJ3'] },
        { node: 'tongue__body', elements: ['FJ3'] },
        { node: 'tongue__hyoid-bone', elements: ['FJ1'] },
        { node: 'tongue__muscles', elements: ['FJ3', 'FJ4', 'FJ2'] },
      ],
    },
    {
      slug: 'parathyroid-glands',
      structures: [
        { node: 'parathyroid-glands__thyroid-right-lobe', elements: [] },
        { node: 'parathyroid-glands__right-superior-parathyroid', elements: [] },
      ],
    },
  ]
  const owner = elementOwners(rows)

  it('draws a shared element once, in the earlier organ', () => {
    const tongue = selectStructures(rows[1], 1, owner)
    expect(tongue.dropped).toEqual(['tongue__hyoid-bone'])
    expect(tongue.keep.has('tongue__apex')).toBe(true)
    expect(tongue.keep.has('tongue__body')).toBe(true)
    expect(tongue.partial).toEqual(['tongue__muscles'])
  })

  it('drops procedural duplicates and keeps other procedural nodes', () => {
    const parathyroid = selectStructures(rows[2], 2, owner)
    expect(parathyroid.dropped).toEqual(['parathyroid-glands__thyroid-right-lobe'])
    expect(parathyroid.keep.has('parathyroid-glands__right-superior-parathyroid')).toBe(true)
  })

  it('shares the triangle budget by size, with a floor, within the budget', () => {
    const targets = allocateTriangles(
      [
        { triangles: 100_000, scale: 0.4 },
        { triangles: 100_000, scale: 0.04 },
        { triangles: 30, scale: 0.01 },
      ],
      20_000,
    )
    expect(targets.reduce((a, b) => a + b, 0)).toBeLessThanOrEqual(20_000)
    expect(targets[0]).toBeGreaterThan(targets[1] * 5)
    expect(targets[2]).toBe(30)
  })
})

/**
 * The BodyParts3D pipeline's pure parts: OBJ parsing, the shared-element
 * partition rule, the atlas transform, region splitting and the manifest merge.
 * None of these need the 200 MB source download, so they run in the normal
 * Vitest suite.
 */

import { describe, expect, it } from 'vitest'

import { createAtlasFrame } from './atlas.mjs'
import { mergeFragments } from './manifest.mjs'
import { parseObj, parseObjHeader } from './obj.mjs'
import { partitionBySeeds, signedVolume, triangleCount, weldMesh } from './geometry.mjs'
import { resolveOrgan, validateMap } from './resolve.mjs'

const OBJ = `#
# File ID : FJ0001
# Concept ID : FMA7148
# English name : Stomach
# Bounds(mm): (-1.000000,-2.000000,3.000000)-(4.000000,5.000000,6.000000)
#
v 0 0 0
v 1 0 0
v 0 1 0
v 0 0 1
vn 0 0 1
f 1//1 2//2 3//3
f 1//1 3//3 4//4 2//2
`

describe('parseObj', () => {
  it('reads the BodyParts3D header', () => {
    expect(parseObjHeader(OBJ)).toEqual({
      elementId: 'FJ0001',
      fma: 'FMA7148',
      name: 'Stomach',
      bounds: { min: [-1, -2, 3], max: [4, 5, 6] },
    })
  })

  it('reads positions and fan-triangulates polygons', () => {
    const { positions, indices } = parseObj(OBJ)
    expect(positions.length).toBe(12)
    expect([...indices]).toEqual([0, 1, 2, 0, 2, 3, 0, 3, 1])
  })

  it('rejects a face that points past the vertex list', () => {
    expect(() => parseObj('v 0 0 0\nf 1 2 3\n')).toThrow(/references vertex/)
  })
})

describe('atlas frame', () => {
  const frame = createAtlasFrame({ min: [-300, -250, -80], max: [300, 50, 1640] })

  it('puts the soles at −5 and the crown at +5', () => {
    expect(frame.toAtlas(0, 0, -80)[1]).toBeCloseTo(-5)
    expect(frame.toAtlas(0, 0, 1640)[1]).toBeCloseTo(5)
  })

  it('keeps the patient’s left on +x and turns posterior (+Y) into −z', () => {
    const [x, , z] = frame.toAtlas(100, 50, 800)
    expect(x).toBeGreaterThan(0)
    expect(z).toBeLessThan(0)
  })

  it('is a rotation, not a reflection: winding and enclosed volume keep their sign', () => {
    // A tetrahedron wound outward in the body frame.
    const mesh = {
      positions: Float32Array.from([0, 0, 0, 100, 0, 0, 0, 100, 0, 0, 0, 100]),
      indices: Uint32Array.from([0, 2, 1, 0, 1, 3, 0, 3, 2, 1, 2, 3]),
    }
    const before = signedVolume(mesh)
    const after = signedVolume({
      positions: frame.positionsToAtlas(mesh.positions),
      indices: mesh.indices,
    })
    expect(before).toBeGreaterThan(0)
    expect(after).toBeGreaterThan(0)
  })
})

/** A source double: concept → elements, no files. */
function fakeSource(concepts) {
  const elements = new Set(Object.values(concepts).flat())
  return {
    expand: (token) =>
      token.startsWith('FJ')
        ? new Set(elements.has(token) ? [token] : [])
        : new Set(concepts[token] ?? []),
    elementInfo: (id) => ({ name: id }),
  }
}

describe('resolveOrgan — the shared-element rule', () => {
  const source = fakeSource({
    FMA1: ['FJ1', 'FJ2', 'FJ3', 'FJ4'], // heart
    FMA2: ['FJ1', 'FJ2'], // right ventricle
    FMA3: ['FJ2', 'FJ3'], // tricuspid valve (shares FJ2)
    FMA9: ['FJ9'],
  })

  it('gives each element to the most specific structure, ties to the first listed', () => {
    const { structures } = resolveOrgan(source, {
      slug: 'heart',
      rootConcepts: ['FMA1'],
      structures: [
        { slug: 'right-ventricle', name: 'RV', concepts: ['FMA2'] },
        { slug: 'tricuspid-valve', name: 'TV', concepts: ['FMA3'] },
        { slug: 'wall', name: 'Wall', concepts: ['FMA1'] },
      ],
    })

    const by = Object.fromEntries(structures.map((s) => [s.slug, s.elements]))
    expect(by['right-ventricle']).toEqual(['FJ1', 'FJ2']) // FJ2: tie of size 2 → first listed
    expect(by['tricuspid-valve']).toEqual(['FJ3'])
    expect(by.wall).toEqual(['FJ4']) // "heart" (size 4) loses every contested element
  })

  it('a direct element id is the most specific claim of all', () => {
    const { structures } = resolveOrgan(source, {
      slug: 'heart',
      structures: [
        { slug: 'right-ventricle', name: 'RV', concepts: ['FMA2'] },
        { slug: 'patch', name: 'Patch', concepts: ['FJ2'] },
      ],
    })
    expect(structures.find((s) => s.slug === 'patch').elements).toEqual(['FJ2'])
  })

  it('fails on root elements no structure claims, unless a remainder is declared', () => {
    const organ = {
      slug: 'heart',
      rootConcepts: ['FMA1'],
      structures: [{ slug: 'right-ventricle', name: 'RV', concepts: ['FMA2'] }],
    }
    expect(() => resolveOrgan(source, organ)).toThrow(/belong to no structure/)

    const { structures } = resolveOrgan(source, {
      ...organ,
      remainder: { slug: 'other', name: 'Other' },
    })
    expect(structures.at(-1)).toMatchObject({ slug: 'other', elements: ['FJ3', 'FJ4'] })
  })

  it('fails on a concept with no elements, and on a structure that loses everything', () => {
    expect(() =>
      resolveOrgan(source, {
        slug: 'x',
        structures: [{ slug: 'a', name: 'A', concepts: ['FMA404'] }],
      }),
    ).toThrow(/no elements/)
    expect(() =>
      resolveOrgan(source, {
        slug: 'x',
        structures: [
          { slug: 'a', name: 'A', concepts: ['FJ9'] },
          { slug: 'b', name: 'B', concepts: ['FMA9'] },
        ],
      }),
    ).toThrow(/lost every element/)
  })

  it('takes region elements out of whole-element claims', () => {
    const { structures, regionGroups } = resolveOrgan(source, {
      slug: 'stomach',
      structures: [
        { slug: 'fundus', name: 'Fundus', region: { of: 'FMA9', seed: [0.5, 1, 0.5] } },
        { slug: 'body', name: 'Body', region: { of: 'FMA9', seed: [0.5, 0, 0.5] } },
        { slug: 'artery', name: 'Artery', concepts: ['FMA3'] },
      ],
    })
    expect(regionGroups.get('FMA9')).toEqual(['fundus', 'body'])
    expect(structures.find((s) => s.slug === 'artery').elements).toEqual(['FJ2', 'FJ3'])
  })
})

describe('validateMap', () => {
  it('reports every problem at once', () => {
    const problems = validateMap({
      organs: [
        {
          slug: 'Bad Slug',
          system: 'nope',
          structures: [
            { slug: 'a', name: '', concepts: ['X1'], region: { of: 'FMA1', seed: [0, 0, 0] } },
          ],
        },
      ],
    })
    expect(problems.join('\n')).toMatch(/kebab-case/)
    expect(problems.join('\n')).toMatch(/system must be/)
    expect(problems.join('\n')).toMatch(/name is required/)
    expect(problems.join('\n')).toMatch(/exactly one of "concepts" or "region"/)
  })
})

describe('partitionBySeeds', () => {
  // A 2×1 strip of four triangles along x, split down the middle.
  const strip = weldMesh({
    positions: Float32Array.from([0, 0, 0, 1, 0, 0, 2, 0, 0, 0, 1, 0, 1, 1, 0, 2, 1, 0]),
    indices: Uint32Array.from([0, 1, 4, 0, 4, 3, 1, 2, 5, 1, 5, 4]),
  })

  it('cuts along the bisector plane and loses no area', () => {
    const [left, right] = partitionBySeeds(strip, [
      [0.2, 0.5, 0],
      [1.6, 0.5, 0],
    ])
    const maxX = (mesh) => Math.max(...mesh.positions.filter((_, i) => i % 3 === 0))
    const minX = (mesh) => Math.min(...mesh.positions.filter((_, i) => i % 3 === 0))
    expect(maxX(left)).toBeCloseTo(0.9)
    expect(minX(right)).toBeCloseTo(0.9)
    expect(triangleCount(left)).toBeGreaterThan(0)
    expect(triangleCount(right)).toBeGreaterThan(0)
  })

  it('moves the cut toward the seed whose weight is lower', () => {
    const [left] = partitionBySeeds(
      strip,
      [
        [0.2, 0.5, 0],
        [1.6, 0.5, 0],
      ],
      [-0.5, 0],
    )
    const maxX = Math.max(...left.positions.filter((_, i) => i % 3 === 0))
    expect(maxX).toBeLessThan(0.9)
  })
})

describe('mergeFragments', () => {
  const organ = (slug) => ({ slug, file: `models/bp3d/organs/${slug}.glb`, structures: [] })

  it('merges groups, sorts organs and collects the illustrative list', () => {
    const manifest = mergeFragments([
      { group: 'b', organs: [organ('stomach')], layers: [], paths: {} },
      {
        group: 'a',
        organs: [{ ...organ('uterus'), illustrative: true }, organ('heart')],
        layers: [],
        paths: {},
      },
    ])
    expect(manifest.organs.map((o) => o.slug)).toEqual(['heart', 'stomach', 'uterus'])
    expect(manifest.illustrative).toEqual(['uterus'])
    expect(manifest.attribution[0]).toMatch(/Attribution-Share Alike 2\.1 Japan/)
  })

  it('refuses an organ built by two groups', () => {
    expect(() =>
      mergeFragments([
        { group: 'a', organs: [organ('heart')] },
        { group: 'b', organs: [organ('heart')] },
      ]),
    ).toThrow(/built by both/)
  })
})

describe('procedural geometry', () => {
  it('builds a closed tube whose volume matches a cylinder', async () => {
    const { smoothCurve, tubeMesh } = await import('./procedural.mjs')
    const curve = smoothCurve([
      [0, 0, 0],
      [0, 1, 0],
      [0, 2, 0],
    ])
    const mesh = tubeMesh(curve, 0.1, 32)
    // π r² h, a 32-gon slightly under the circle.
    expect(Math.abs(signedVolume(mesh))).toBeCloseTo(Math.PI * 0.01 * 2, 2)
  })

  it('finds the vertebral canal as the widest midline gap', async () => {
    const { createPointResolver } = await import('./procedural.mjs')
    // A "vertebra": a body at z −0.1…0 and an arch at z −0.5…−0.4 — the canal is between.
    const slab = (z0, z1) => [
      [-0.2, 0, z0],
      [0.2, 0, z0],
      [-0.2, 0.2, z0],
      [0.2, 0.2, z0],
      [-0.2, 0, z1],
      [0.2, 0, z1],
      [-0.2, 0.2, z1],
      [0.2, 0.2, z1],
      [0, 0.1, z0],
      [0, 0.1, z1],
    ]
    const points = [...slab(-0.1, 0), ...slab(-0.5, -0.4)]
    const mesh = { positions: Float32Array.from(points.flat()), indices: new Uint32Array(0) }
    const resolve = createPointResolver(() => mesh)
    const [x, , z] = resolve({ canal: 'FJ1', v: 0.5 })
    expect(x).toBeCloseTo(0)
    expect(z).toBeCloseTo(-0.25)
  })
})

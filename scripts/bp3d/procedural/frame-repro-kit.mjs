/**
 * Shared build kit for the frame-repro lane (handover 19, wave A, lane
 * A1-MAP-FRAME-REPRO): skin, skull, rib cage, vertebral column, pelvis, hand,
 * knee joint, biceps, and the male and female reproductive organs.
 *
 * What it adds on top of `scripts/bp3d/lib/build.mjs` — without changing it:
 *
 *   1. **Per-structure tissue materials.** The core writes one material per
 *      organ (its system colour). A hand or a knee is bone, cartilage, ligament
 *      and muscle; drawn in one colour the muscles read as bone. A map
 *      structure may carry `"tissue": "<key>"` (ignored by the core); this kit
 *      writes one glTF material per tissue. Geometry, budgets, placement and
 *      anchors are computed exactly as `buildOrgan` computes them, so a core
 *      rebuild of the same map changes the colours and nothing else.
 *   2. **Organs the map format cannot express**: the skin split into body
 *      regions by landmark rules, the knee joint cut out of whole bones by
 *      planes, and the procedural female organs (decision D7).
 *
 * Provenance is explicit per organ: `bp3d` files carry the BodyParts3D
 * share-alike copyright (register BPD-03); `procedural` files carry this
 * project's own-work copyright (register PRC-02) and never the BodyParts3D
 * one; a `hybrid` file (the knee) is BodyParts3D geometry plus illustrative
 * procedural structures, so it is BPD-03 and every procedural node is flagged
 * `illustrative` in the GLB and the manifest.
 */

import { createHash } from 'node:crypto'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'

import { repoRoot } from '../../lib/config.mjs'
import { createIO } from '../../lib/io.mjs'
import { checkNormalisation, countTriangles, measureBounds } from '../../lib/measure.mjs'
import { structureNodeName } from '../../lib/structureNodes.mjs'
import { REGISTER_ID, fitTriangleBudget } from '../lib/build.mjs'
import {
  boundsCentre,
  boundsSize,
  computeNormals,
  flipWinding,
  mapPositions,
  meshBounds,
  mergeBounds,
  nearestVertex,
  signedVolume,
  surfaceCentroid,
  triangleCount,
} from '../lib/geometry.mjs'
import { writeGlb } from '../lib/glb.mjs'
import { LAYER_TISSUE, SYSTEM_TISSUE } from '../lib/palette.mjs'

/** Register row for this lane's own procedural organ geometry (docs/asset-register.md §7). */
export const PROCEDURAL_ORGAN_REGISTER_ID = 'PRC-02'

export const PROCEDURAL_COPYRIGHT =
  'AnatoLab — own work. Procedural, illustrative model; not derived from BodyParts3D or any scan.'

/**
 * Specimen colours per tissue. Bone and muscle reuse the layer colours so an
 * organ and the full-body layer it sits in agree.
 */
export const TISSUES = {
  bone: { ...LAYER_TISSUE.skeleton },
  teeth: { color: '#f3eee1', roughness: 0.35 },
  cartilage: { color: '#bcd2d0', roughness: 0.35 },
  disc: { color: '#c9d6cf', roughness: 0.45 },
  ligament: { color: '#f2ecdc', roughness: 0.3 },
  muscle: { ...LAYER_TISSUE.muscles },
  artery: { ...LAYER_TISSUE.arteries },
  vein: { ...LAYER_TISSUE.veins },
  skin: { ...SYSTEM_TISSUE.integumentary },
  testis: { color: '#e3c9bd', roughness: 0.45 },
  epididymis: { color: '#c98f86', roughness: 0.5 },
  gland: { color: '#c7907a', roughness: 0.5 },
  vesicle: { color: '#d3a58c', roughness: 0.5 },
  erectile: { color: '#c47a78', roughness: 0.5 },
  glans: { color: '#cf8a88', roughness: 0.45 },
  uterus: { color: '#c98590', roughness: 0.5 },
  peritoneum: { color: '#e6c0b8', roughness: 0.4 },
  ovary: { color: '#e5cbbd', roughness: 0.5 },
  follicle: { color: '#f2e6c4', roughness: 0.25 },
  'corpus-luteum': { color: '#d8a83c', roughness: 0.45 },
  tube: { color: '#d88e98', roughness: 0.45 },
  fimbria: { color: '#cf7482', roughness: 0.45 },
  vagina: { color: '#c77a86', roughness: 0.5 },
  mucosa: { color: '#b85e6e', roughness: 0.4 },
}

export function tissueMaterial(key) {
  const tissue = TISSUES[key]
  if (!tissue) throw new Error(`No tissue "${key}" in frame-repro-kit TISSUES.`)
  return { name: `${key}-tissue`, ...tissue }
}

const round = (value, places = 4) => Number(value.toFixed(places))
const roundVector = (vector, places = 4) => vector.map((value) => round(value, places))

function sha256(bytes) {
  return createHash('sha256').update(bytes).digest('hex')
}

/** Winds a closed procedural surface outward, as the core does per element. */
export function outward(mesh) {
  return signedVolume(mesh) < 0 ? flipWinding(mesh) : mesh
}

/**
 * Rewrites a GLB's asset block so a procedural file never carries the
 * BodyParts3D copyright that `writeGlb` stamps on everything.
 */
async function restampProcedural(bytes, extras) {
  const io = await createIO()
  const document = await io.readBinary(bytes)
  const asset = document.getRoot().getAsset()
  asset.copyright = PROCEDURAL_COPYRIGHT
  asset.extras = {
    source: 'AnatoLab procedural (scripts/bp3d/procedural)',
    licence: 'Own work',
    registerId: PROCEDURAL_ORGAN_REGISTER_ID,
    illustrative: true,
    ...extras,
  }
  const out = await io.writeBinary(document)
  const written = await io.readBinary(out)
  return { bytes: out, triangles: countTriangles(written), bounds: measureBounds(written) }
}

/**
 * Parts in atlas space → `public/models/bp3d/organs/<slug>.glb` + manifest row.
 *
 * Mirrors `buildOrgan` in scripts/bp3d/lib/build.mjs step for step (budget
 * fit, atlas placement, FIT normalisation, surface-snapped anchors, byte
 * retry), adding a material per part and the provenance stamp.
 *
 * @param {object} organ { slug, name, system, triangleBudget?, byteBudget? }
 * @param {Array<{ slug, name, fma?: string[], mesh, tissue: string, elements?: string[],
 *                 region?: boolean, lockBorder?: boolean, illustrative?: boolean }>} parts
 * @param {{ fitSize, budgets, provenance: 'bp3d'|'procedural'|'hybrid', log? }} options
 */
export async function buildOrganFromParts(organ, parts, { fitSize, budgets, provenance, log }) {
  const sourceTriangles = parts.reduce((total, part) => total + triangleCount(part.mesh), 0)
  let triangleBudget = Math.min(organ.triangleBudget ?? 100_000, budgets.maxTriangles)
  const byteBudget = Math.min(organ.byteBudget ?? budgets.maxModelBytes, budgets.maxModelBytes)
  const procedural = provenance === 'procedural'
  const registerId = procedural ? PROCEDURAL_ORGAN_REGISTER_ID : REGISTER_ID

  const materials = Object.fromEntries(
    [...new Set(parts.map((part) => part.tissue))].map((key) => [key, tissueMaterial(key)]),
  )

  for (let attempt = 0; attempt < 8; attempt++) {
    const reduced = await fitTriangleBudget(
      parts.map((part) => ({ mesh: part.mesh, lockBorder: part.lockBorder === true })),
      triangleBudget,
    )

    const atlasBounds = mergeBounds(reduced.map(meshBounds))
    const centre = boundsCentre(atlasBounds)
    const longest = Math.max(...boundsSize(atlasBounds))
    const scale = fitSize / longest

    const children = []
    const structures = []

    reduced.forEach((mesh, index) => {
      const part = parts[index]
      const fitMesh = mapPositions(mesh, (x, y, z) => [
        (x - centre[0]) * scale,
        (y - centre[1]) * scale,
        (z - centre[2]) * scale,
      ])
      const node = structureNodeName(organ.slug, part.slug)

      children.push({
        name: node,
        mesh: { ...fitMesh, normals: computeNormals(fitMesh) },
        material: part.tissue,
        ...(part.illustrative ? { extras: { illustrative: true } } : {}),
      })

      structures.push({
        node,
        name: part.name,
        fma: part.fma ?? [],
        anchor: roundVector(nearestVertex(fitMesh, surfaceCentroid(fitMesh))),
        elements: part.elements ?? [],
        ...(part.region ? { region: true } : {}),
        ...(part.illustrative ? { illustrative: true } : {}),
      })
    })

    const illustrativeNodes = structures.filter((s) => s.illustrative).map((s) => s.node)
    let written = await writeGlb({ name: organ.slug, children }, materials, {
      registerId,
      extras: {
        organ: organ.slug,
        ...(illustrativeNodes.length > 0 && !procedural
          ? { illustrativeNodes, illustrativeRegisterId: PROCEDURAL_ORGAN_REGISTER_ID }
          : {}),
      },
    })

    if (procedural) written = await restampProcedural(written.bytes, { organ: organ.slug })

    if (written.bytes.byteLength > byteBudget) {
      const next = Math.floor(triangleBudget * (byteBudget / written.bytes.byteLength) * 0.92)
      log?.(
        `  ${organ.slug}: ${written.bytes.byteLength} bytes > ${byteBudget}; retrying at ${next}`,
      )
      triangleBudget = next
      continue
    }

    const normalisation = checkNormalisation(written.bounds, fitSize)
    if (!normalisation.ok) {
      throw new Error(`${organ.slug}: not normalised — ${normalisation.failures.join('; ')}`)
    }

    const file = `models/bp3d/organs/${organ.slug}.glb`
    const absolute = resolve(repoRoot, 'public', file)
    mkdirSync(dirname(absolute), { recursive: true })
    writeFileSync(absolute, written.bytes)

    return {
      slug: organ.slug,
      name: organ.name ?? organ.slug,
      file,
      system: organ.system,
      registerId,
      bytes: written.bytes.byteLength,
      triangles: written.triangles,
      sourceTriangles,
      sha256: sha256(written.bytes),
      placement: {
        position: roundVector(centre),
        size: round(longest),
        rotation: [0, 0, 0],
      },
      structures,
      // The same row shape as every other lane's: an organ with any
      // illustrative geometry is `illustrative` and names the register row
      // that covers it; which structures are is on the structures themselves.
      ...(procedural || illustrativeNodes.length > 0
        ? { illustrative: true, illustrativeRegisterId: PROCEDURAL_ORGAN_REGISTER_ID }
        : {}),
    }
  }

  throw new Error(`${organ.slug}: could not meet the ${byteBudget}-byte budget.`)
}

// ---------------------------------------------------------------------------
// Mesh utilities the core does not have.
// ---------------------------------------------------------------------------

/**
 * Splits a mesh by a label per triangle (computed from the triangle's
 * centroid). Returns Map<label, mesh>, each compacted. Triangles labelled
 * `null` are dropped.
 */
export function splitByLabel(mesh, labelOf) {
  const { positions: p, indices } = mesh
  const buckets = new Map()

  for (let i = 0; i < indices.length; i += 3) {
    const a = indices[i] * 3
    const b = indices[i + 1] * 3
    const c = indices[i + 2] * 3
    const centroid = [0, 1, 2].map((axis) => (p[a + axis] + p[b + axis] + p[c + axis]) / 3)
    const label = labelOf(centroid)
    if (label === null) continue
    if (!buckets.has(label)) buckets.set(label, [])
    buckets.get(label).push(indices[i], indices[i + 1], indices[i + 2])
  }

  const out = new Map()
  for (const [label, list] of buckets) out.set(label, compact(p, list))
  return out
}

/** Keeps only the vertices `indexList` uses, re-indexed. */
export function compact(positions, indexList) {
  const remap = new Map()
  const outPositions = []
  const outIndices = new Uint32Array(indexList.length)
  indexList.forEach((index, i) => {
    let next = remap.get(index)
    if (next === undefined) {
      next = remap.size
      remap.set(index, next)
      outPositions.push(positions[index * 3], positions[index * 3 + 1], positions[index * 3 + 2])
    }
    outIndices[i] = next
  })
  return { positions: Float32Array.from(outPositions), indices: outIndices }
}

/**
 * Cuts a closed, outward-wound mesh with the plane `n · p = d` and keeps the
 * side where `n · p ≥ d`. Straddling triangles are clipped exactly, and the
 * cut is capped (each boundary loop fanned from its centroid), so a bone cut
 * out of a whole femur stays a closed solid rather than an open shell.
 */
export function clipByPlane(mesh, normal, offset) {
  const { positions: p, indices } = mesh
  const distance = (i) =>
    normal[0] * p[i * 3] + normal[1] * p[i * 3 + 1] + normal[2] * p[i * 3 + 2] - offset

  const outPositions = Array.from(p)
  const outIndices = []
  const edgePoint = new Map()
  const segments = [] // [from, to] on the plane, in the kept triangles' winding

  const cut = (i, j) => {
    const key = i < j ? `${i}_${j}` : `${j}_${i}`
    if (edgePoint.has(key)) return edgePoint.get(key)
    const di = distance(i)
    const dj = distance(j)
    const t = di / (di - dj)
    const index = outPositions.length / 3
    for (let axis = 0; axis < 3; axis++) {
      outPositions.push(p[i * 3 + axis] + (p[j * 3 + axis] - p[i * 3 + axis]) * t)
    }
    edgePoint.set(key, index)
    return index
  }

  for (let t = 0; t < indices.length; t += 3) {
    const tri = [indices[t], indices[t + 1], indices[t + 2]]
    const inside = tri.map((i) => distance(i) >= 0)
    const count = inside.filter(Boolean).length

    if (count === 3) {
      outIndices.push(...tri)
      continue
    }
    if (count === 0) continue

    // Walk the triangle's edges in winding order, Sutherland–Hodgman style.
    const polygon = []
    let enter = null
    let leave = null
    for (let k = 0; k < 3; k++) {
      const a = tri[k]
      const b = tri[(k + 1) % 3]
      const ina = inside[k]
      const inb = inside[(k + 1) % 3]
      if (ina) polygon.push(a)
      if (ina !== inb) {
        const point = cut(a, b)
        polygon.push(point)
        if (ina) leave = point
        else enter = point
      }
    }

    for (let k = 1; k < polygon.length - 1; k++) {
      outIndices.push(polygon[0], polygon[k], polygon[k + 1])
    }
    // Boundary runs from where the surface leaves the kept side to where it re-enters.
    if (leave !== null && enter !== null) segments.push([leave, enter])
  }

  // Chain the segments into loops and cap each one.
  const next = new Map(segments.map(([from, to]) => [from, to]))
  const visited = new Set()
  for (const [start] of segments) {
    if (visited.has(start)) continue
    const loop = []
    let current = start
    while (current !== undefined && !visited.has(current)) {
      visited.add(current)
      loop.push(current)
      current = next.get(current)
    }
    if (loop.length < 3) continue
    const centre = [0, 1, 2].map(
      (axis) => loop.reduce((sum, index) => sum + outPositions[index * 3 + axis], 0) / loop.length,
    )
    const centreIndex = outPositions.length / 3
    outPositions.push(...centre)
    for (let k = 0; k < loop.length; k++) {
      // The loop runs in the kept surface's winding; the cap faces the cut side.
      outIndices.push(centreIndex, loop[(k + 1) % loop.length], loop[k])
    }
  }

  return compact(Float32Array.from(outPositions), outIndices)
}

// ---------------------------------------------------------------------------
// Procedural surfaces.
// ---------------------------------------------------------------------------

export const vec = {
  add: (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]],
  sub: (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]],
  scale: (a, s) => [a[0] * s, a[1] * s, a[2] * s],
  dot: (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2],
  cross: (a, b) => [
    a[1] * b[2] - a[2] * b[1],
    a[2] * b[0] - a[0] * b[2],
    a[0] * b[1] - a[1] * b[0],
  ],
  length: (a) => Math.hypot(a[0], a[1], a[2]),
  normalise: (a) => {
    const l = Math.hypot(a[0], a[1], a[2]) || 1
    return [a[0] / l, a[1] / l, a[2] / l]
  },
  lerp: (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t],
}

/**
 * Sweeps an elliptical cross-section along a curve and closes both ends.
 *
 * @param {number[][]} curve points (≥ 2)
 * @param {(t: number) => { a: number, b: number }} profile half-axes at curve parameter t (0…1);
 *   `a` lies along the frame's side vector, `b` along its normal
 * @param {{ segments?: number, side?: number[] }} options `side` orients the ellipse's `a`
 *   axis at the start (projected onto the plane normal to the curve), then parallel-transported
 */
export function sweepMesh(curve, profile, { segments = 24, side = [1, 0, 0] } = {}) {
  const count = curve.length
  const positions = []
  const indices = []

  let tangent = vec.normalise(vec.sub(curve[1], curve[0]))
  let u = vec.normalise(vec.sub(side, vec.scale(tangent, vec.dot(side, tangent))))

  for (let i = 0; i < count; i++) {
    const next = curve[Math.min(i + 1, count - 1)]
    const previous = curve[Math.max(i - 1, 0)]
    const newTangent = vec.normalise(vec.sub(next, previous))
    u = vec.normalise(vec.sub(u, vec.scale(newTangent, vec.dot(u, newTangent))))
    tangent = newTangent
    const w = vec.cross(tangent, u)
    const { a, b } = profile(count > 1 ? i / (count - 1) : 0)

    for (let s = 0; s < segments; s++) {
      const angle = (s / segments) * Math.PI * 2
      const ca = Math.cos(angle) * a
      const sb = Math.sin(angle) * b
      positions.push(
        curve[i][0] + u[0] * ca + w[0] * sb,
        curve[i][1] + u[1] * ca + w[1] * sb,
        curve[i][2] + u[2] * ca + w[2] * sb,
      )
    }
  }

  for (let i = 0; i < count - 1; i++) {
    for (let s = 0; s < segments; s++) {
      const a = i * segments + s
      const b = i * segments + ((s + 1) % segments)
      const c = (i + 1) * segments + s
      const d = (i + 1) * segments + ((s + 1) % segments)
      indices.push(a, c, b, b, c, d)
    }
  }

  const startCap = positions.length / 3
  positions.push(...curve[0])
  const endCap = positions.length / 3
  positions.push(...curve[count - 1])
  const last = (count - 1) * segments
  for (let s = 0; s < segments; s++) {
    const n = (s + 1) % segments
    indices.push(startCap, s, n)
    indices.push(endCap, last + n, last + s)
  }

  return outward({ positions: Float32Array.from(positions), indices: Uint32Array.from(indices) })
}

/** A UV ellipsoid with radii along the given orthonormal axes. */
export function ellipsoidMesh(
  centre,
  radii,
  axes = [
    [1, 0, 0],
    [0, 1, 0],
    [0, 0, 1],
  ],
  rings = 18,
  sectors = 28,
) {
  const positions = []
  const indices = []
  for (let r = 0; r <= rings; r++) {
    const phi = (r / rings) * Math.PI
    for (let s = 0; s < sectors; s++) {
      const theta = (s / sectors) * Math.PI * 2
      const local = [
        Math.sin(phi) * Math.cos(theta),
        Math.cos(phi),
        Math.sin(phi) * Math.sin(theta),
      ]
      const point = [0, 1, 2].map(
        (k) =>
          centre[k] +
          axes[0][k] * local[0] * radii[0] +
          axes[1][k] * local[1] * radii[1] +
          axes[2][k] * local[2] * radii[2],
      )
      positions.push(...point)
    }
  }
  for (let r = 0; r < rings; r++) {
    for (let s = 0; s < sectors; s++) {
      const a = r * sectors + s
      const b = r * sectors + ((s + 1) % sectors)
      const c = (r + 1) * sectors + s
      const d = (r + 1) * sectors + ((s + 1) % sectors)
      indices.push(a, b, c, b, d, c)
    }
  }
  return outward(
    weld({ positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }),
  )
}

/** Welds coincident vertices (the poles of a UV sphere) and drops degenerate triangles. */
export function weld(mesh, epsilon = 1e-6) {
  const { positions: p, indices } = mesh
  const lookup = new Map()
  const remap = new Uint32Array(p.length / 3)
  const out = []
  const q = (v) => Math.round(v / epsilon)
  for (let i = 0; i < p.length / 3; i++) {
    const key = `${q(p[i * 3])}_${q(p[i * 3 + 1])}_${q(p[i * 3 + 2])}`
    let index = lookup.get(key)
    if (index === undefined) {
      index = out.length / 3
      lookup.set(key, index)
      out.push(p[i * 3], p[i * 3 + 1], p[i * 3 + 2])
    }
    remap[i] = index
  }
  const list = []
  for (let i = 0; i < indices.length; i += 3) {
    const a = remap[indices[i]]
    const b = remap[indices[i + 1]]
    const c = remap[indices[i + 2]]
    if (a !== b && b !== c && a !== c) list.push(a, b, c)
  }
  return { positions: Float32Array.from(out), indices: Uint32Array.from(list) }
}

/** Centripetal-ish Catmull-Rom through control points, `samples` points per span. */
export function spline(points, samples = 12) {
  if (points.length < 2) return points.map((point) => [...point])
  const extended = [
    vec.sub(vec.scale(points[0], 2), points[1]),
    ...points,
    vec.sub(vec.scale(points[points.length - 1], 2), points[points.length - 2]),
  ]
  const out = []
  for (let i = 1; i < extended.length - 2; i++) {
    const [p0, p1, p2, p3] = [extended[i - 1], extended[i], extended[i + 1], extended[i + 2]]
    for (let s = 0; s < samples; s++) {
      const t = s / samples
      const t2 = t * t
      const t3 = t2 * t
      out.push(
        [0, 1, 2].map(
          (k) =>
            0.5 *
            (2 * p1[k] +
              (-p0[k] + p2[k]) * t +
              (2 * p0[k] - 5 * p1[k] + 4 * p2[k] - p3[k]) * t2 +
              (-p0[k] + 3 * p1[k] - 3 * p2[k] + p3[k]) * t3),
        ),
      )
    }
  }
  out.push([...points[points.length - 1]])
  return out
}

/** Applies an affine frame: local [x, y, z] → origin + x·X + y·Y + z·Z. */
export function placeMesh(mesh, origin, X, Y, Z) {
  return mapPositions(mesh, (x, y, z) => [
    origin[0] + X[0] * x + Y[0] * y + Z[0] * z,
    origin[1] + X[1] * x + Y[1] * y + Z[1] * z,
    origin[2] + X[2] * x + Y[2] * y + Z[2] * z,
  ])
}

/** Deterministic pseudo-random numbers from a string seed. */
export function random(seed) {
  let h = 2166136261
  for (let i = 0; i < seed.length; i++) h = Math.imul(h ^ seed.charCodeAt(i), 16777619)
  return () => {
    h = Math.imul(h ^ (h >>> 15), 2246822507)
    h = Math.imul(h ^ (h >>> 13), 3266489909)
    h ^= h >>> 16
    return (h >>> 0) / 4294967296
  }
}

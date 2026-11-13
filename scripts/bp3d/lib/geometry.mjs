/**
 * Plain indexed-triangle geometry: `{ positions: Float32Array, indices: Uint32Array }`.
 *
 * Everything the pipeline does to a BodyParts3D element between parsing and
 * glTF — merge, weld, split, simplify, normals, measure — as pure functions,
 * so the maths is unit-testable without a glTF document or a source download.
 */

import { MeshoptSimplifier } from 'meshoptimizer'

export function emptyMesh() {
  return { positions: new Float32Array(0), indices: new Uint32Array(0) }
}

export function triangleCount(mesh) {
  return mesh.indices.length / 3
}

/** Concatenates meshes into one, re-basing indices. */
export function mergeMeshes(meshes) {
  let vertexTotal = 0
  let indexTotal = 0

  for (const mesh of meshes) {
    vertexTotal += mesh.positions.length
    indexTotal += mesh.indices.length
  }

  const positions = new Float32Array(vertexTotal)
  const indices = new Uint32Array(indexTotal)
  let vertexOffset = 0
  let indexOffset = 0

  for (const mesh of meshes) {
    positions.set(mesh.positions, vertexOffset)

    const base = vertexOffset / 3
    for (let i = 0; i < mesh.indices.length; i++) indices[indexOffset + i] = mesh.indices[i] + base

    vertexOffset += mesh.positions.length
    indexOffset += mesh.indices.length
  }

  return { positions, indices }
}

/**
 * Merges vertices that share a position (to within `epsilon`), and drops
 * triangles that collapse as a result.
 *
 * BodyParts3D elements are already mostly shared-vertex, but merged elements
 * and region splits are not, and the simplifier treats an unwelded seam as a
 * border it must not move — which shows up as cracks and wasted triangles.
 */
export function weldMesh(mesh, epsilon = 1e-4) {
  const { positions, indices } = mesh
  const remap = new Uint32Array(positions.length / 3)
  const lookup = new Map()
  const welded = []

  for (let v = 0; v < positions.length / 3; v++) {
    const x = positions[v * 3]
    const y = positions[v * 3 + 1]
    const z = positions[v * 3 + 2]
    const key = `${Math.round(x / epsilon)},${Math.round(y / epsilon)},${Math.round(z / epsilon)}`
    let target = lookup.get(key)

    if (target === undefined) {
      target = welded.length / 3
      lookup.set(key, target)
      welded.push(x, y, z)
    }

    remap[v] = target
  }

  const kept = []

  for (let i = 0; i < indices.length; i += 3) {
    const a = remap[indices[i]]
    const b = remap[indices[i + 1]]
    const c = remap[indices[i + 2]]
    if (a === b || b === c || a === c) continue
    kept.push(a, b, c)
  }

  return compactMesh({ positions: Float32Array.from(welded), indices: Uint32Array.from(kept) })
}

/** Drops vertices no triangle references, keeping index order. */
export function compactMesh(mesh) {
  const { positions, indices } = mesh
  const remap = new Int32Array(positions.length / 3).fill(-1)
  const kept = []
  const out = new Uint32Array(indices.length)

  for (let i = 0; i < indices.length; i++) {
    const v = indices[i]

    if (remap[v] === -1) {
      remap[v] = kept.length / 3
      kept.push(positions[v * 3], positions[v * 3 + 1], positions[v * 3 + 2])
    }

    out[i] = remap[v]
  }

  return { positions: Float32Array.from(kept), indices: out }
}

/** Applies `fn(x, y, z) → [x, y, z]` to every position. */
export function mapPositions(mesh, fn) {
  const positions = new Float32Array(mesh.positions.length)

  for (let i = 0; i < positions.length; i += 3) {
    const [x, y, z] = fn(mesh.positions[i], mesh.positions[i + 1], mesh.positions[i + 2])
    positions[i] = x
    positions[i + 1] = y
    positions[i + 2] = z
  }

  return { positions, indices: mesh.indices }
}

export function flipWinding(mesh) {
  const indices = new Uint32Array(mesh.indices)

  for (let i = 0; i < indices.length; i += 3) {
    const b = indices[i + 1]
    indices[i + 1] = indices[i + 2]
    indices[i + 2] = b
  }

  return { positions: mesh.positions, indices }
}

/**
 * Six times the signed volume enclosed by the mesh, divided by six — positive
 * when triangles wind counter-clockwise seen from outside. Meaningful for closed
 * meshes; for an open one it is only a hint.
 */
export function signedVolume(mesh) {
  const { positions: p, indices } = mesh
  let volume = 0

  for (let i = 0; i < indices.length; i += 3) {
    const a = indices[i] * 3
    const b = indices[i + 1] * 3
    const c = indices[i + 2] * 3
    volume +=
      p[a] * (p[b + 1] * p[c + 2] - p[b + 2] * p[c + 1]) -
      p[a + 1] * (p[b] * p[c + 2] - p[b + 2] * p[c]) +
      p[a + 2] * (p[b] * p[c + 1] - p[b + 1] * p[c])
  }

  return volume / 6
}

export function meshBounds(mesh) {
  const min = [Infinity, Infinity, Infinity]
  const max = [-Infinity, -Infinity, -Infinity]
  const { positions } = mesh

  for (let i = 0; i < positions.length; i += 3) {
    for (let axis = 0; axis < 3; axis++) {
      const value = positions[i + axis]
      if (value < min[axis]) min[axis] = value
      if (value > max[axis]) max[axis] = value
    }
  }

  return { min, max }
}

export function mergeBounds(boundsList) {
  const min = [Infinity, Infinity, Infinity]
  const max = [-Infinity, -Infinity, -Infinity]

  for (const bounds of boundsList) {
    for (let axis = 0; axis < 3; axis++) {
      min[axis] = Math.min(min[axis], bounds.min[axis])
      max[axis] = Math.max(max[axis], bounds.max[axis])
    }
  }

  return { min, max }
}

export function boundsCentre(bounds) {
  return bounds.min.map((value, axis) => (value + bounds.max[axis]) / 2)
}

export function boundsSize(bounds) {
  return bounds.min.map((value, axis) => bounds.max[axis] - value)
}

/** Area-weighted centroid of the surface — not of the vertices, which cluster. */
export function surfaceCentroid(mesh) {
  const { positions: p, indices } = mesh
  const sum = [0, 0, 0]
  let area = 0

  for (let i = 0; i < indices.length; i += 3) {
    const a = indices[i] * 3
    const b = indices[i + 1] * 3
    const c = indices[i + 2] * 3
    const ux = p[b] - p[a]
    const uy = p[b + 1] - p[a + 1]
    const uz = p[b + 2] - p[a + 2]
    const vx = p[c] - p[a]
    const vy = p[c + 1] - p[a + 1]
    const vz = p[c + 2] - p[a + 2]
    const cross = Math.hypot(uy * vz - uz * vy, uz * vx - ux * vz, ux * vy - uy * vx) / 2

    for (let axis = 0; axis < 3; axis++) {
      sum[axis] += (cross * (p[a + axis] + p[b + axis] + p[c + axis])) / 3
    }

    area += cross
  }

  if (area === 0) return boundsCentre(meshBounds(mesh))

  return sum.map((value) => value / area)
}

/**
 * The vertex of the mesh nearest a point.
 *
 * Anchors are snapped to the surface because the centroid of a curved or
 * hollow structure (a C-shaped stomach, a ring of cartilage) can lie in empty
 * space, and a hotspot floating beside the thing it names teaches nothing.
 */
export function nearestVertex(mesh, point) {
  const { positions } = mesh
  let best = null
  let bestDistance = Infinity

  for (let i = 0; i < positions.length; i += 3) {
    const dx = positions[i] - point[0]
    const dy = positions[i + 1] - point[1]
    const dz = positions[i + 2] - point[2]
    const distance = dx * dx + dy * dy + dz * dz

    if (distance < bestDistance) {
      bestDistance = distance
      best = [positions[i], positions[i + 1], positions[i + 2]]
    }
  }

  return best ?? [...point]
}

/**
 * Splits a mesh's surface between seed points, nearest seed wins.
 *
 * The region mechanism for organs that BodyParts3D models as one element (the
 * stomach is FJ2564, one closed surface): a map names anatomical regions by a
 * seed point each, and the surface is cut along the Voronoi planes between the
 * seeds. Triangles wholly inside one cell are kept as they are; a triangle a
 * cell boundary crosses is clipped against that cell's half-spaces, so every
 * seam is a clean planar cut rather than a staircase of whole triangles.
 * Deterministic; a point equidistant from two seeds goes to the one listed
 * first.
 *
 * @param {Array<number[]>} seeds points in the same space as the mesh
 * @param {number[]} weights power-diagram weights (squared length units); positive
 *   grows a cell, negative shrinks it
 * @returns {Array<{positions: Float32Array, indices: Uint32Array}>} one mesh per seed
 */
export function partitionBySeeds(mesh, seeds, weights = seeds.map(() => 0)) {
  const { positions: p, indices } = mesh
  const nearest = (x, y, z) => {
    let best = 0
    let bestDistance = Infinity
    seeds.forEach((seed, index) => {
      const distance = (x - seed[0]) ** 2 + (y - seed[1]) ** 2 + (z - seed[2]) ** 2 - weights[index]
      if (distance < bestDistance) {
        bestDistance = distance
        best = index
      }
    })
    return best
  }

  const vertexCell = new Int32Array(p.length / 3)
  for (let v = 0; v < vertexCell.length; v++)
    vertexCell[v] = nearest(p[v * 3], p[v * 3 + 1], p[v * 3 + 2])

  const whole = seeds.map(() => [])
  const clipped = seeds.map(() => [])

  // Half-space of cell i against seed j (a power diagram, so a weight grows or
  // shrinks a cell): 2·x·(sj − si) ≤ |sj|² − |si|² − wj + wi.
  const plane = (i, j) => {
    const si = seeds[i]
    const sj = seeds[j]
    const normal = [2 * (sj[0] - si[0]), 2 * (sj[1] - si[1]), 2 * (sj[2] - si[2])]
    const offset =
      sj[0] ** 2 +
      sj[1] ** 2 +
      sj[2] ** 2 -
      (si[0] ** 2 + si[1] ** 2 + si[2] ** 2) -
      weights[j] +
      weights[i]
    return { normal, offset }
  }

  const clip = (polygon, { normal, offset }) => {
    const out = []
    const side = (q) => normal[0] * q[0] + normal[1] * q[1] + normal[2] * q[2] - offset

    for (let k = 0; k < polygon.length; k++) {
      const a = polygon[k]
      const b = polygon[(k + 1) % polygon.length]
      const da = side(a)
      const db = side(b)

      if (da <= 0) out.push(a)
      if (da <= 0 !== db <= 0) {
        const t = da / (da - db)
        out.push([a[0] + t * (b[0] - a[0]), a[1] + t * (b[1] - a[1]), a[2] + t * (b[2] - a[2])])
      }
    }

    return out
  }

  for (let t = 0; t < indices.length; t += 3) {
    const a = indices[t]
    const b = indices[t + 1]
    const c = indices[t + 2]

    if (vertexCell[a] === vertexCell[b] && vertexCell[b] === vertexCell[c]) {
      whole[vertexCell[a]].push(a, b, c)
      continue
    }

    const triangle = [a, b, c].map((v) => [p[v * 3], p[v * 3 + 1], p[v * 3 + 2]])

    seeds.forEach((_, i) => {
      let polygon = triangle
      for (let j = 0; j < seeds.length && polygon.length >= 3; j++) {
        if (j !== i) polygon = clip(polygon, plane(i, j))
      }
      if (polygon.length < 3) return

      for (let k = 1; k + 1 < polygon.length; k++)
        clipped[i].push(polygon[0], polygon[k], polygon[k + 1])
    })
  }

  return seeds.map((_, i) => {
    const kept = compactMesh({ positions: mesh.positions, indices: Uint32Array.from(whole[i]) })
    if (clipped[i].length === 0) return kept

    const extra = {
      positions: Float32Array.from(clipped[i].flat()),
      indices: Uint32Array.from(clipped[i].map((_, k) => k)),
    }

    return weldMesh(mergeMeshes([kept, extra]), 1e-5)
  })
}

/**
 * One level of midpoint subdivision followed by Taubin smoothing.
 *
 * For the handful of BodyParts3D elements that are too coarse to read as
 * organic at FIT_SIZE (the stomach is 1,810 triangles): it quadruples the
 * triangle count and rounds the facets off without shrinking the volume the
 * way plain Laplacian smoothing does. Borders are held still, so a region split
 * still meets its neighbour.
 */
export function refineMesh(mesh, { iterations = 1, smoothing = 6, scheme = 'midpoint' } = {}) {
  let current = weldMesh(mesh)
  const subdivide = scheme === 'loop' ? subdivideLoop : subdivideMidpoint

  for (let level = 0; level < iterations; level++) current = subdivide(current)

  return taubinSmooth(current, smoothing)
}

/**
 * One level of Loop subdivision: the approximating scheme, so a very coarse
 * closed source (the urinary bladder is a few hundred triangles) comes out
 * rounded instead of as the flat facets midpoint subdivision keeps. Border
 * edges and vertices are left where midpoint subdivision would put them, so a
 * region border still meets its neighbour.
 */
function subdivideLoop(mesh) {
  const count = mesh.positions.length / 3
  const p = mesh.positions
  const edgeFaces = new Map()
  const neighbours = Array.from({ length: count }, () => new Set())
  const key = (a, b) => (a < b ? `${a}_${b}` : `${b}_${a}`)

  for (let i = 0; i < mesh.indices.length; i += 3) {
    for (let corner = 0; corner < 3; corner++) {
      const a = mesh.indices[i + corner]
      const b = mesh.indices[i + ((corner + 1) % 3)]
      const opposite = mesh.indices[i + ((corner + 2) % 3)]
      const k = key(a, b)
      if (!edgeFaces.has(k)) edgeFaces.set(k, [])
      edgeFaces.get(k).push(opposite)
      neighbours[a].add(b)
      neighbours[b].add(a)
    }
  }

  const border = new Set()
  for (const [k, opposite] of edgeFaces) {
    if (opposite.length !== 1) continue
    const [a, b] = k.split('_').map(Number)
    border.add(a)
    border.add(b)
  }

  const positions = new Array(count * 3)
  for (let v = 0; v < count; v++) {
    const n = neighbours[v].size
    if (border.has(v) || n < 3) {
      for (let axis = 0; axis < 3; axis++) positions[v * 3 + axis] = p[v * 3 + axis]
      continue
    }
    const beta = n === 3 ? 3 / 16 : 3 / (8 * n)
    for (let axis = 0; axis < 3; axis++) {
      let sum = 0
      for (const u of neighbours[v]) sum += p[u * 3 + axis]
      positions[v * 3 + axis] = (1 - n * beta) * p[v * 3 + axis] + beta * sum
    }
  }

  const midpoints = new Map()
  const edgePoint = (a, b) => {
    const k = key(a, b)
    let index = midpoints.get(k)
    if (index !== undefined) return index
    index = positions.length / 3
    const opposite = edgeFaces.get(k)
    for (let axis = 0; axis < 3; axis++) {
      positions.push(
        opposite.length === 2
          ? (3 / 8) * (p[a * 3 + axis] + p[b * 3 + axis]) +
              (1 / 8) * (p[opposite[0] * 3 + axis] + p[opposite[1] * 3 + axis])
          : (p[a * 3 + axis] + p[b * 3 + axis]) / 2,
      )
    }
    midpoints.set(k, index)
    return index
  }

  const indices = []
  for (let i = 0; i < mesh.indices.length; i += 3) {
    const a = mesh.indices[i]
    const b = mesh.indices[i + 1]
    const c = mesh.indices[i + 2]
    const ab = edgePoint(a, b)
    const bc = edgePoint(b, c)
    const ca = edgePoint(c, a)
    indices.push(a, ab, ca, ab, b, bc, ca, bc, c, ab, bc, ca)
  }

  return { positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }
}

function subdivideMidpoint(mesh) {
  const positions = Array.from(mesh.positions)
  const midpoints = new Map()
  const indices = []

  const midpoint = (a, b) => {
    const key = a < b ? `${a}_${b}` : `${b}_${a}`
    let index = midpoints.get(key)

    if (index === undefined) {
      index = positions.length / 3
      positions.push(
        (positions[a * 3] + positions[b * 3]) / 2,
        (positions[a * 3 + 1] + positions[b * 3 + 1]) / 2,
        (positions[a * 3 + 2] + positions[b * 3 + 2]) / 2,
      )
      midpoints.set(key, index)
    }

    return index
  }

  for (let i = 0; i < mesh.indices.length; i += 3) {
    const a = mesh.indices[i]
    const b = mesh.indices[i + 1]
    const c = mesh.indices[i + 2]
    const ab = midpoint(a, b)
    const bc = midpoint(b, c)
    const ca = midpoint(c, a)
    indices.push(a, ab, ca, ab, b, bc, ca, bc, c, ab, bc, ca)
  }

  return { positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }
}

function borderVertices(mesh) {
  const edges = new Map()

  for (let i = 0; i < mesh.indices.length; i += 3) {
    for (let corner = 0; corner < 3; corner++) {
      const a = mesh.indices[i + corner]
      const b = mesh.indices[i + ((corner + 1) % 3)]
      const key = a < b ? `${a}_${b}` : `${b}_${a}`
      edges.set(key, (edges.get(key) ?? 0) + 1)
    }
  }

  const border = new Set()

  for (const [key, count] of edges) {
    if (count !== 1) continue
    const [a, b] = key.split('_').map(Number)
    border.add(a)
    border.add(b)
  }

  return border
}

function taubinSmooth(mesh, passes) {
  const vertexCount = mesh.positions.length / 3
  const neighbours = Array.from({ length: vertexCount }, () => new Set())

  for (let i = 0; i < mesh.indices.length; i += 3) {
    const a = mesh.indices[i]
    const b = mesh.indices[i + 1]
    const c = mesh.indices[i + 2]
    neighbours[a].add(b).add(c)
    neighbours[b].add(a).add(c)
    neighbours[c].add(a).add(b)
  }

  const fixed = borderVertices(mesh)
  let positions = new Float32Array(mesh.positions)

  const step = (factor) => {
    const next = new Float32Array(positions)

    for (let v = 0; v < vertexCount; v++) {
      if (fixed.has(v) || neighbours[v].size === 0) continue

      const average = [0, 0, 0]
      for (const n of neighbours[v]) {
        average[0] += positions[n * 3]
        average[1] += positions[n * 3 + 1]
        average[2] += positions[n * 3 + 2]
      }

      for (let axis = 0; axis < 3; axis++) {
        const mean = average[axis] / neighbours[v].size
        next[v * 3 + axis] = positions[v * 3 + axis] + factor * (mean - positions[v * 3 + axis])
      }
    }

    positions = next
  }

  for (let pass = 0; pass < passes; pass++) {
    step(0.5)
    step(-0.53)
  }

  return { positions, indices: mesh.indices }
}

/**
 * Reduces a mesh toward `targetTriangles` with meshoptimizer.
 *
 * The error bound starts tight and is relaxed only as far as needed to reach
 * the target, so an element that can be halved cheaply is not flattened just
 * because another one needed to be. `lockBorder` is for region splits: their
 * cut edges are shared with a neighbouring region and must not move.
 */
export async function simplifyMesh(mesh, targetTriangles, { lockBorder = false } = {}) {
  await MeshoptSimplifier.ready

  const current = triangleCount(mesh)
  const target = Math.max(4, Math.floor(targetTriangles))

  if (current <= target) return mesh

  const flags = lockBorder ? ['LockBorder'] : []
  let best = mesh.indices

  for (const error of [0.002, 0.005, 0.01, 0.02, 0.05, 0.1, 0.25, 1]) {
    const [indices] = MeshoptSimplifier.simplify(
      mesh.indices,
      mesh.positions,
      3,
      target * 3,
      error,
      flags,
    )

    best = indices
    if (indices.length / 3 <= target * 1.05) break
  }

  return compactMesh({ positions: mesh.positions, indices: new Uint32Array(best) })
}

/** Angle-agnostic, area-weighted smooth vertex normals. */
export function computeNormals(mesh) {
  const { positions: p, indices } = mesh
  const normals = new Float32Array(p.length)

  for (let i = 0; i < indices.length; i += 3) {
    const a = indices[i] * 3
    const b = indices[i + 1] * 3
    const c = indices[i + 2] * 3
    const ux = p[b] - p[a]
    const uy = p[b + 1] - p[a + 1]
    const uz = p[b + 2] - p[a + 2]
    const vx = p[c] - p[a]
    const vy = p[c + 1] - p[a + 1]
    const vz = p[c + 2] - p[a + 2]
    const nx = uy * vz - uz * vy
    const ny = uz * vx - ux * vz
    const nz = ux * vy - uy * vx

    for (const v of [a, b, c]) {
      normals[v] += nx
      normals[v + 1] += ny
      normals[v + 2] += nz
    }
  }

  for (let i = 0; i < normals.length; i += 3) {
    const length = Math.hypot(normals[i], normals[i + 1], normals[i + 2]) || 1
    normals[i] /= length
    normals[i + 1] /= length
    normals[i + 2] /= length
  }

  return normals
}

/**
 * An ordered centreline for a roughly tubular mesh: vertices binned along the
 * principal axis, each bin averaged. Used for the Living Body flow paths — a
 * vessel or a gut segment becomes a polyline particles can follow.
 */
export function centreline(mesh, samples = 8) {
  const { positions } = mesh
  const count = positions.length / 3
  if (count === 0) return []

  const mean = [0, 0, 0]
  for (let i = 0; i < positions.length; i += 3) {
    mean[0] += positions[i]
    mean[1] += positions[i + 1]
    mean[2] += positions[i + 2]
  }
  mean.forEach((_, axis) => (mean[axis] /= count))

  // Covariance, then the dominant eigenvector by power iteration.
  const cov = [0, 0, 0, 0, 0, 0, 0, 0, 0]
  for (let i = 0; i < positions.length; i += 3) {
    const d = [positions[i] - mean[0], positions[i + 1] - mean[1], positions[i + 2] - mean[2]]
    for (let r = 0; r < 3; r++) for (let c = 0; c < 3; c++) cov[r * 3 + c] += d[r] * d[c]
  }

  let axis = [1, 1, 1]
  for (let iteration = 0; iteration < 32; iteration++) {
    const next = [0, 1, 2].map(
      (r) => cov[r * 3] * axis[0] + cov[r * 3 + 1] * axis[1] + cov[r * 3 + 2] * axis[2],
    )
    const length = Math.hypot(...next) || 1
    axis = next.map((value) => value / length)
  }

  let minT = Infinity
  let maxT = -Infinity
  const ts = new Float64Array(count)

  for (let v = 0; v < count; v++) {
    const t =
      (positions[v * 3] - mean[0]) * axis[0] +
      (positions[v * 3 + 1] - mean[1]) * axis[1] +
      (positions[v * 3 + 2] - mean[2]) * axis[2]
    ts[v] = t
    if (t < minT) minT = t
    if (t > maxT) maxT = t
  }

  const bins = Array.from({ length: samples }, () => [0, 0, 0, 0])
  const span = maxT - minT || 1

  for (let v = 0; v < count; v++) {
    const bin = Math.max(0, Math.min(samples - 1, Math.floor(((ts[v] - minT) / span) * samples)))
    bins[bin][0] += positions[v * 3]
    bins[bin][1] += positions[v * 3 + 1]
    bins[bin][2] += positions[v * 3 + 2]
    bins[bin][3] += 1
  }

  return bins
    .filter((bin) => bin[3] > 0)
    .map((bin) => [bin[0] / bin[3], bin[1] / bin[3], bin[2] / bin[3]])
}

/**
 * The vertex of `mesh` closest to any vertex of `landmark` — where two
 * structures meet. Brute force over a coarse sample of the landmark, which is
 * plenty for placing a region seed.
 */
export function closestPointTo(mesh, landmark) {
  const step = Math.max(1, Math.floor(landmark.positions.length / 3 / 2000))
  let best = null
  let bestDistance = Infinity

  for (let j = 0; j < landmark.positions.length / 3; j += step) {
    const point = [
      landmark.positions[j * 3],
      landmark.positions[j * 3 + 1],
      landmark.positions[j * 3 + 2],
    ]
    const candidate = nearestVertex(mesh, point)
    const distance = Math.hypot(
      candidate[0] - point[0],
      candidate[1] - point[1],
      candidate[2] - point[2],
    )

    if (distance < bestDistance) {
      bestDistance = distance
      best = candidate
    }
  }

  return best ?? boundsCentre(meshBounds(mesh))
}

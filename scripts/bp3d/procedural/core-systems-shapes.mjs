/**
 * Shape primitives for the core-systems procedural organs (lungs, ear,
 * spinal cord, peripheral nerves). Pure functions over the pipeline's plain
 * `{ positions: Float32Array, indices: Uint32Array }` meshes, atlas space.
 *
 * Kept beside the organ modules rather than in lib/procedural.mjs so this lane
 * does not edit a file the other map lanes build with.
 */

import { mergeMeshes } from '../lib/geometry.mjs'
import { smoothCurve, sphereMesh } from '../lib/procedural.mjs'

export const add = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]]
export const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]]
export const scale = (a, s) => [a[0] * s, a[1] * s, a[2] * s]
export const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2]
export const cross = (a, b) => [
  a[1] * b[2] - a[2] * b[1],
  a[2] * b[0] - a[0] * b[2],
  a[0] * b[1] - a[1] * b[0],
]
export const length = (a) => Math.hypot(a[0], a[1], a[2])
export const normalise = (a) => scale(a, 1 / (length(a) || 1))
export const lerp = (a, b, t) => [
  a[0] + (b[0] - a[0]) * t,
  a[1] + (b[1] - a[1]) * t,
  a[2] + (b[2] - a[2]) * t,
]
export const mirrorX = (p) => [-p[0], p[1], p[2]]

/** Arc-length parameter 0…1 of every point of a polyline. */
export function arcParameters(curve) {
  const t = [0]
  for (let i = 1; i < curve.length; i++) t.push(t[i - 1] + length(sub(curve[i], curve[i - 1])))
  const total = t[t.length - 1] || 1
  return t.map((value) => value / total)
}

/**
 * A closed tube along a polyline with a radius that is any function of arc
 * length (and of the point itself: `radiusAt(t, point)`), and an optional elliptical section: `aspect` > 1 widens the tube
 * along `wide` (a world direction, projected into each section) — a spinal
 * cord is wider side to side than front to back.
 *
 * Parallel-transport frames, capped ends (a cap is skipped where the radius
 * there is ~0, which closes a tapering tip by itself).
 */
export function profiledTube(
  curve,
  radiusAt,
  { segments = 12, aspect = 1, wide = [1, 0, 0] } = {},
) {
  const count = curve.length
  const t = arcParameters(curve)
  const positions = []
  const indices = []

  let tangent = normalise(sub(curve[Math.min(1, count - 1)], curve[0]))
  let normal = normalise(cross(tangent, Math.abs(tangent[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]))

  for (let i = 0; i < count; i++) {
    const next = curve[Math.min(i + 1, count - 1)]
    const previous = curve[Math.max(i - 1, 0)]
    tangent = normalise(sub(next, previous))
    normal = normalise(sub(normal, scale(tangent, dot(normal, tangent))))
    let u = normal
    let v = cross(tangent, normal)
    if (aspect !== 1) {
      // Align the section's first axis with the wide direction.
      const projected = sub(wide, scale(tangent, dot(wide, tangent)))
      if (length(projected) > 1e-6) {
        u = normalise(projected)
        v = cross(tangent, u)
      }
    }

    const r = Math.max(radiusAt(t[i], curve[i]), 1e-5)
    for (let s = 0; s < segments; s++) {
      const angle = (s / segments) * Math.PI * 2
      const a = Math.cos(angle) * r * aspect
      const b = Math.sin(angle) * r
      positions.push(
        curve[i][0] + u[0] * a + v[0] * b,
        curve[i][1] + u[1] * a + v[1] * b,
        curve[i][2] + u[2] * a + v[2] * b,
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

  const capStart = positions.length / 3
  positions.push(...curve[0])
  const capEnd = positions.length / 3
  positions.push(...curve[count - 1])
  const last = (count - 1) * segments
  for (let s = 0; s < segments; s++) {
    const next = (s + 1) % segments
    indices.push(capStart, s, next)
    indices.push(capEnd, last + next, last + s)
  }

  return { positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }
}

/** A smooth tube through control points: Catmull-Rom, then `profiledTube`. */
export function tubeThrough(points, radiusAt, options = {}) {
  const curve = smoothCurve(points, options.step ?? 0.01)
  const radius = typeof radiusAt === 'number' ? () => radiusAt : radiusAt
  return profiledTube(curve, radius, options)
}

/** A linear taper r0 → r1 as a radius function. */
export const taper = (r0, r1) => (t) => r0 + (r1 - r0) * t

export function ellipsoid(centre, radii, detail = 3) {
  return sphereMesh(centre, 1, detail, radii)
}

/** A torus arc: `sweep` radians of a ring of radius R around `axis` at `centre`. */
export function torusArc(centre, axis, start, R, r, sweep, { segments = 10, steps = 48 } = {}) {
  const n = normalise(axis)
  const e1 = normalise(sub(start, scale(n, dot(start, n))))
  const e2 = cross(n, e1)
  const curve = []
  for (let i = 0; i <= steps; i++) {
    const angle = (i / steps) * sweep
    curve.push(add(centre, add(scale(e1, Math.cos(angle) * R), scale(e2, Math.sin(angle) * R))))
  }
  return profiledTube(curve, () => r, { segments })
}

export { mergeMeshes }

/**
 * An icosphere with its vertex adjacency — the direction grid the lung
 * envelope is fitted on.
 */
export function icosphere(detail) {
  const unit = sphereMesh([0, 0, 0], 1, detail)
  const count = unit.positions.length / 3
  const neighbours = Array.from({ length: count }, () => new Set())
  for (let i = 0; i < unit.indices.length; i += 3) {
    const [a, b, c] = [unit.indices[i], unit.indices[i + 1], unit.indices[i + 2]]
    neighbours[a].add(b).add(c)
    neighbours[b].add(a).add(c)
    neighbours[c].add(a).add(b)
  }
  return { ...unit, neighbours: neighbours.map((set) => [...set]) }
}

/**
 * Nearest icosphere vertex for any direction, through a lookup grid on the
 * six faces of a cube (the exact nearest vertex of each cell centre).
 */
export function directionBinner(sphere, resolution = 40) {
  const count = sphere.positions.length / 3
  const table = new Int32Array(6 * resolution * resolution)
  const nearest = (d) => {
    let best = 0
    let bestDot = -Infinity
    for (let v = 0; v < count; v++) {
      const value =
        sphere.positions[v * 3] * d[0] +
        sphere.positions[v * 3 + 1] * d[1] +
        sphere.positions[v * 3 + 2] * d[2]
      if (value > bestDot) {
        bestDot = value
        best = v
      }
    }
    return best
  }

  const faceDirection = (face, a, b) => {
    switch (face) {
      case 0:
        return [1, b, -a]
      case 1:
        return [-1, b, a]
      case 2:
        return [a, 1, -b]
      case 3:
        return [a, -1, b]
      case 4:
        return [a, b, 1]
      default:
        return [-a, b, -1]
    }
  }

  for (let face = 0; face < 6; face++) {
    for (let i = 0; i < resolution; i++) {
      for (let j = 0; j < resolution; j++) {
        const a = ((i + 0.5) / resolution) * 2 - 1
        const b = ((j + 0.5) / resolution) * 2 - 1
        table[(face * resolution + i) * resolution + j] = nearest(
          normalise(faceDirection(face, a, b)),
        )
      }
    }
  }

  return (d) => {
    const ax = Math.abs(d[0])
    const ay = Math.abs(d[1])
    const az = Math.abs(d[2])
    let face
    let a
    let b
    if (ax >= ay && ax >= az) {
      face = d[0] > 0 ? 0 : 1
      a = d[0] > 0 ? -d[2] / ax : d[2] / ax
      b = d[1] / ax
    } else if (ay >= az) {
      face = d[1] > 0 ? 2 : 3
      a = d[0] / ay
      b = d[1] > 0 ? -d[2] / ay : d[2] / ay
    } else {
      face = d[2] > 0 ? 4 : 5
      a = d[2] > 0 ? d[0] / az : -d[0] / az
      b = d[1] / az
    }
    const i = Math.min(resolution - 1, Math.max(0, Math.floor(((a + 1) / 2) * resolution)))
    const j = Math.min(resolution - 1, Math.max(0, Math.floor(((b + 1) / 2) * resolution)))
    return table[(face * resolution + i) * resolution + j]
  }
}

/**
 * Nearest-point queries over a fixed point set, through a uniform grid.
 * `labels[i]` is returned for the nearest point.
 */
export function pointIndex(points, labels, cell = 0.03) {
  const grid = new Map()
  const key = (x, y, z) => `${x},${y},${z}`
  points.forEach((p, index) => {
    const k = key(Math.floor(p[0] / cell), Math.floor(p[1] / cell), Math.floor(p[2] / cell))
    if (!grid.has(k)) grid.set(k, [])
    grid.get(k).push(index)
  })

  return (q) => {
    const cx = Math.floor(q[0] / cell)
    const cy = Math.floor(q[1] / cell)
    const cz = Math.floor(q[2] / cell)
    let best = -1
    let bestDistance = Infinity
    for (let ring = 0; ring < 64; ring++) {
      for (let x = cx - ring; x <= cx + ring; x++) {
        for (let y = cy - ring; y <= cy + ring; y++) {
          for (let z = cz - ring; z <= cz + ring; z++) {
            if (Math.max(Math.abs(x - cx), Math.abs(y - cy), Math.abs(z - cz)) !== ring) continue
            const bucket = grid.get(key(x, y, z))
            if (!bucket) continue
            for (const index of bucket) {
              const p = points[index]
              const distance = (p[0] - q[0]) ** 2 + (p[1] - q[1]) ** 2 + (p[2] - q[2]) ** 2
              if (distance < bestDistance) {
                bestDistance = distance
                best = index
              }
            }
          }
        }
      }
      // Once something is found, one more ring guarantees the true nearest.
      if (best >= 0 && Math.sqrt(bestDistance) < ring * cell) break
    }
    return best < 0 ? null : { label: labels[best], distance: Math.sqrt(bestDistance) }
  }
}

/** Every vertex of a mesh as [x, y, z]; `stride` > 1 samples every n-th. */
export function meshPoints(mesh, stride = 1) {
  const points = []
  for (let i = 0; i < mesh.positions.length / 3; i += stride) {
    points.push([mesh.positions[i * 3], mesh.positions[i * 3 + 1], mesh.positions[i * 3 + 2]])
  }
  return points
}

/** Triangles of `mesh` whose label (per triangle) equals `label`, as a new compact mesh. */
export function selectTriangles(mesh, keep) {
  const remap = new Map()
  const positions = []
  const indices = []
  for (let i = 0; i < mesh.indices.length; i += 3) {
    if (!keep(i / 3)) continue
    for (let k = 0; k < 3; k++) {
      const v = mesh.indices[i + k]
      if (!remap.has(v)) {
        remap.set(v, positions.length / 3)
        positions.push(mesh.positions[v * 3], mesh.positions[v * 3 + 1], mesh.positions[v * 3 + 2])
      }
      indices.push(remap.get(v))
    }
  }
  return { positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }
}

/**
 * An ellipsoid with arbitrary axes: `axes` = three [direction, radius] pairs
 * (directions orthonormalised in order).
 */
export function orientedEllipsoid(centre, axes, detail = 3) {
  const e1 = normalise(axes[0][0])
  const e2 = normalise(sub(axes[1][0], scale(e1, dot(axes[1][0], e1))))
  const e3 = cross(e1, e2)
  const [r1, r2, r3] = [axes[0][1], axes[1][1], axes[2][1]]
  const unit = sphereMesh([0, 0, 0], 1, detail)
  const positions = new Float32Array(unit.positions.length)
  for (let i = 0; i < unit.positions.length; i += 3) {
    const [a, b, c] = [
      unit.positions[i] * r1,
      unit.positions[i + 1] * r2,
      unit.positions[i + 2] * r3,
    ]
    for (let axis = 0; axis < 3; axis++) {
      positions[i + axis] = centre[axis] + e1[axis] * a + e2[axis] * b + e3[axis] * c
    }
  }
  return { positions, indices: unit.indices }
}

/**
 * Points of a conical spiral: `turns` turns around `axis` from `base`,
 * radius r0 → r1, rising `height` along the axis. `start` fixes the phase.
 */
export function spiralPoints(base, axis, start, { turns, r0, r1, height, steps = 160 }) {
  const n = normalise(axis)
  const e1 = normalise(sub(start, scale(n, dot(start, n))))
  const e2 = cross(n, e1)
  const points = []
  for (let i = 0; i <= steps; i++) {
    const t = i / steps
    const angle = t * turns * Math.PI * 2
    const r = r0 + (r1 - r0) * t
    points.push(
      add(
        base,
        add(
          scale(n, height * t),
          add(scale(e1, Math.cos(angle) * r), scale(e2, Math.sin(angle) * r)),
        ),
      ),
    )
  }
  return points
}

/**
 * A regular voxel grid over a box: `index(i, j, k)`, `centre(i, j, k)` and the
 * voxel containing a point.
 */
export function voxelGrid(min, max, size) {
  const n = [0, 1, 2].map((axis) => Math.max(2, Math.ceil((max[axis] - min[axis]) / size) + 1))
  const index = (i, j, k) => (k * n[1] + j) * n[0] + i
  const cell = (p) => [0, 1, 2].map((axis) => Math.floor((p[axis] - min[axis]) / size))
  const inside = (i, j, k) => i >= 0 && j >= 0 && k >= 0 && i < n[0] && j < n[1] && k < n[2]
  return { min, size, n, total: n[0] * n[1] * n[2], index, cell, inside }
}

/** Marks every voxel a mesh's surface passes through (triangles sampled finer than a voxel). */
export function rasteriseSurface(grid, mesh, mark) {
  const p = mesh.positions
  const step = grid.size * 0.6
  for (let t = 0; t < mesh.indices.length; t += 3) {
    const a = [p[mesh.indices[t] * 3], p[mesh.indices[t] * 3 + 1], p[mesh.indices[t] * 3 + 2]]
    const b = [
      p[mesh.indices[t + 1] * 3],
      p[mesh.indices[t + 1] * 3 + 1],
      p[mesh.indices[t + 1] * 3 + 2],
    ]
    const c = [
      p[mesh.indices[t + 2] * 3],
      p[mesh.indices[t + 2] * 3 + 1],
      p[mesh.indices[t + 2] * 3 + 2],
    ]
    const divisions = Math.max(
      1,
      Math.ceil(Math.max(length(sub(b, a)), length(sub(c, a)), length(sub(c, b))) / step),
    )
    for (let u = 0; u <= divisions; u++) {
      for (let v = 0; v <= divisions - u; v++) {
        const w = divisions - u - v
        const q = [0, 1, 2].map((axis) => (a[axis] * u + b[axis] * v + c[axis] * w) / divisions)
        const [i, j, k] = grid.cell(q)
        if (grid.inside(i, j, k)) mark(grid.index(i, j, k))
      }
    }
  }
}

/** One pass of a 3×3×3 box blur over a scalar field on the grid. */
export function blurField(grid, field) {
  const [nx, ny, nz] = grid.n
  let current = field
  for (let axis = 0; axis < 3; axis++) {
    const next = new Float32Array(current.length)
    const stride = axis === 0 ? 1 : axis === 1 ? nx : nx * ny
    const limit = grid.n[axis]
    for (let k = 0; k < nz; k++) {
      for (let j = 0; j < ny; j++) {
        for (let i = 0; i < nx; i++) {
          const at = grid.index(i, j, k)
          const coordinate = axis === 0 ? i : axis === 1 ? j : k
          let sum = current[at]
          let count = 1
          if (coordinate > 0) {
            sum += current[at - stride]
            count++
          }
          if (coordinate < limit - 1) {
            sum += current[at + stride]
            count++
          }
          next[at] = sum / count
        }
      }
    }
    current = next
  }
  return current
}

/**
 * Surface nets: the iso-surface `field = iso` of a scalar field sampled at
 * voxel centres, as a closed, consistently outward-wound triangle mesh (the
 * inside is where field > iso). One vertex per boundary cell, at the mean of
 * its edge crossings; one quad per crossing edge.
 */
export function surfaceNets(grid, field, iso = 0.5) {
  const [nx, ny, nz] = grid.n
  const { min, size } = grid
  const vertexOf = new Int32Array((nx - 1) * (ny - 1) * (nz - 1)).fill(-1)
  const cellIndex = (i, j, k) => (k * (ny - 1) + j) * (nx - 1) + i
  const positions = []
  const corners = [
    [0, 0, 0],
    [1, 0, 0],
    [0, 1, 0],
    [1, 1, 0],
    [0, 0, 1],
    [1, 0, 1],
    [0, 1, 1],
    [1, 1, 1],
  ]
  const edges = [
    [0, 1],
    [2, 3],
    [4, 5],
    [6, 7],
    [0, 2],
    [1, 3],
    [4, 6],
    [5, 7],
    [0, 4],
    [1, 5],
    [2, 6],
    [3, 7],
  ]

  for (let k = 0; k < nz - 1; k++) {
    for (let j = 0; j < ny - 1; j++) {
      for (let i = 0; i < nx - 1; i++) {
        const values = corners.map(([a, b, c]) => field[grid.index(i + a, j + b, k + c)] - iso)
        let inside = 0
        for (const value of values) if (value > 0) inside++
        if (inside === 0 || inside === 8) continue
        const sum = [0, 0, 0]
        let crossings = 0
        for (const [e0, e1] of edges) {
          const v0 = values[e0]
          const v1 = values[e1]
          if (v0 > 0 === v1 > 0) continue
          const t = v0 / (v0 - v1)
          for (let axis = 0; axis < 3; axis++) {
            sum[axis] += corners[e0][axis] + (corners[e1][axis] - corners[e0][axis]) * t
          }
          crossings++
        }
        vertexOf[cellIndex(i, j, k)] = positions.length / 3
        positions.push(
          min[0] + (i + sum[0] / crossings) * size,
          min[1] + (j + sum[1] / crossings) * size,
          min[2] + (k + sum[2] / crossings) * size,
        )
      }
    }
  }

  const indices = []
  const quad = (a, b, c, d, flip) => {
    if (a < 0 || b < 0 || c < 0 || d < 0) return
    if (flip) indices.push(a, c, b, a, d, c)
    else indices.push(a, b, c, a, c, d)
  }

  for (let k = 1; k < nz - 1; k++) {
    for (let j = 1; j < ny - 1; j++) {
      for (let i = 1; i < nx - 1; i++) {
        const here = field[grid.index(i, j, k)] > iso
        // Edge along +x from voxel (i, j, k): cells sharing it vary in j and k.
        if (i < nx - 1 && here !== field[grid.index(i + 1, j, k)] > iso) {
          quad(
            vertexOf[cellIndex(i, j - 1, k - 1)],
            vertexOf[cellIndex(i, j, k - 1)],
            vertexOf[cellIndex(i, j, k)],
            vertexOf[cellIndex(i, j - 1, k)],
            !here,
          )
        }
        if (j < ny - 1 && here !== field[grid.index(i, j + 1, k)] > iso) {
          quad(
            vertexOf[cellIndex(i - 1, j, k - 1)],
            vertexOf[cellIndex(i - 1, j, k)],
            vertexOf[cellIndex(i, j, k)],
            vertexOf[cellIndex(i, j, k - 1)],
            !here,
          )
        }
        if (k < nz - 1 && here !== field[grid.index(i, j, k + 1)] > iso) {
          quad(
            vertexOf[cellIndex(i - 1, j - 1, k)],
            vertexOf[cellIndex(i, j - 1, k)],
            vertexOf[cellIndex(i, j, k)],
            vertexOf[cellIndex(i - 1, j, k)],
            !here,
          )
        }
      }
    }
  }

  return { positions: Float32Array.from(positions), indices: Uint32Array.from(indices) }
}

/** Drops connected pieces smaller than `minFraction` of the mesh's triangles (specks, islands). */
export function dropSpecks(mesh, minFraction = 0.02) {
  const count = mesh.positions.length / 3
  const parent = Int32Array.from({ length: count }, (_, i) => i)
  const find = (v) => {
    while (parent[v] !== v) {
      parent[v] = parent[parent[v]]
      v = parent[v]
    }
    return v
  }
  for (let i = 0; i < mesh.indices.length; i += 3) {
    const a = find(mesh.indices[i])
    for (const other of [mesh.indices[i + 1], mesh.indices[i + 2]]) {
      const b = find(other)
      if (a !== b) parent[b] = a
    }
  }
  const sizes = new Map()
  for (let i = 0; i < mesh.indices.length; i += 3) {
    const root = find(mesh.indices[i])
    sizes.set(root, (sizes.get(root) ?? 0) + 1)
  }
  const triangles = mesh.indices.length / 3
  return selectTriangles(
    mesh,
    (t) => sizes.get(find(mesh.indices[t * 3])) >= triangles * minFraction,
  )
}

/**
 * Procedural, clearly-illustrative geometry for what BodyParts3D 4.0 does not
 * segment — handover 19 decision D7.
 *
 * BodyParts3D has no spinal cord (only its central canal), no peripheral nerves
 * beyond the orbit, and no lymph nodes or lymphatic vessels. The nerves and
 * lymphatic layers still have to show those, so they are drawn here as smooth
 * tubes and node clusters, **placed from BodyParts3D landmarks** (a point inside
 * a named bone's bounding box, or the vertebral canal found in a vertebra's
 * own geometry) so they sit where they belong in this body. Every node built
 * here is flagged `illustrative` in the GLB extras and in the manifest, and is
 * registered as this project's own work, never as BodyParts3D.
 *
 * ## Point specs (atlas space)
 *
 *   [x, y, z]                                a literal atlas point
 *   { "at": token, "u": [u, v, w] }          inside the token's bounding box —
 *                                            u right→left, v inferior→superior,
 *                                            w posterior→anterior, each 0…1
 *   { "canal": token, "v": 0.5 }             the vertebral canal of a vertebra,
 *                                            at height fraction v of its box
 *   { "along": token, "t": 0.5 }             on the token's long axis (its
 *                                            centreline), t 0 = lowest end, 1 = top
 *   { "mean": [spec, spec, …] }              the average of other specs
 *   any of the above + "offset": [dx, dy, dz]
 *
 * ## Items
 *
 *   { "slug", "name", "kind": "tube", "radius": r | [r0, r1], "points": [spec…] }
 *   { "slug", "name", "kind": "nodes", "radius": r, "clusters": [{ "at": spec, "count": n, "spread": s }] }
 *   "mirror": "<slug>" (+ "mirrorName") adds the same item reflected across x = 0.
 */

import { boundsSize, centreline, meshBounds, mergeMeshes } from './geometry.mjs'

/** Resolves every point spec against the source. `geometryOf(token)` → atlas mesh. */
export function createPointResolver(geometryOf) {
  const boxes = new Map()
  const canals = new Map()

  const box = (token) => {
    if (!boxes.has(token)) boxes.set(token, meshBounds(geometryOf(token)))
    return boxes.get(token)
  }

  const canal = (token, v) => {
    const key = `${token}@${v}`
    if (canals.has(key)) return canals.get(key)

    const mesh = geometryOf(token)
    const bounds = meshBounds(mesh)
    const size = boundsSize(bounds)
    const cx = (bounds.min[0] + bounds.max[0]) / 2
    const y = bounds.min[1] + v * size[1]
    const band = Math.max(size[1] * 0.3, 0.01)
    const zs = []

    for (let i = 0; i < mesh.positions.length; i += 3) {
      if (Math.abs(mesh.positions[i] - cx) > size[0] * 0.06) continue
      if (Math.abs(mesh.positions[i + 1] - y) > band) continue
      zs.push(mesh.positions[i + 2])
    }

    zs.sort((a, b) => a - b)

    // The canal is the widest empty stretch along the midline, front to back:
    // between the back of the vertebral body and the front of the arch.
    let best = { gap: -1, z: (bounds.min[2] + bounds.max[2]) / 2 }
    for (let i = 1; i < zs.length; i++) {
      const gap = zs[i] - zs[i - 1]
      if (gap > best.gap) best = { gap, z: (zs[i] + zs[i - 1]) / 2 }
    }

    const point = [cx, y, best.z]
    canals.set(key, point)
    return point
  }

  const axes = new Map()
  const along = (token, t) => {
    if (!axes.has(token)) {
      // The long axis of a bone or vessel, ordered from its lowest end up.
      const line = centreline(geometryOf(token), 24)
      axes.set(token, line[0][1] <= line[line.length - 1][1] ? line : [...line].reverse())
    }
    const line = axes.get(token)
    const position = Math.min(Math.max(t, 0), 1) * (line.length - 1)
    const i = Math.min(Math.floor(position), line.length - 2)
    const f = position - i
    return line[i].map((value, axis) => value + (line[i + 1][axis] - value) * f)
  }

  const resolve = (spec) => {
    let point

    if (Array.isArray(spec)) {
      point = [...spec]
    } else if (spec.mean) {
      const points = spec.mean.map(resolve)
      point = [0, 1, 2].map((axis) => points.reduce((sum, p) => sum + p[axis], 0) / points.length)
    } else if (spec.along) {
      point = along(spec.along, spec.t ?? 0.5)
    } else if (spec.canal) {
      point = canal(spec.canal, spec.v ?? 0.5)
    } else if (spec.at) {
      const bounds = box(spec.at)
      const size = boundsSize(bounds)
      point = (spec.u ?? [0.5, 0.5, 0.5]).map(
        (fraction, axis) => bounds.min[axis] + fraction * size[axis],
      )
    } else {
      throw new Error(`Unreadable point spec ${JSON.stringify(spec)}.`)
    }

    if (spec.offset) point = point.map((value, axis) => value + spec.offset[axis])

    return point
  }

  return resolve
}

/** Centripetal Catmull-Rom through the points, sampled every `step` atlas units. */
export function smoothCurve(points, step = 0.02) {
  if (points.length < 2) return points.map((point) => [...point])

  const extended = [
    points[0].map((value, axis) => 2 * value - points[1][axis]),
    ...points,
    points[points.length - 1].map((value, axis) => 2 * value - points[points.length - 2][axis]),
  ]
  const out = []

  for (let i = 1; i < extended.length - 2; i++) {
    const [p0, p1, p2, p3] = [extended[i - 1], extended[i], extended[i + 1], extended[i + 2]]
    const length = Math.hypot(p2[0] - p1[0], p2[1] - p1[1], p2[2] - p1[2])
    const samples = Math.max(2, Math.ceil(length / step))

    for (let s = 0; s < samples; s++) {
      const t = s / samples
      const t2 = t * t
      const t3 = t2 * t
      out.push(
        [0, 1, 2].map(
          (axis) =>
            0.5 *
            (2 * p1[axis] +
              (-p0[axis] + p2[axis]) * t +
              (2 * p0[axis] - 5 * p1[axis] + 4 * p2[axis] - p3[axis]) * t2 +
              (-p0[axis] + 3 * p1[axis] - 3 * p2[axis] + p3[axis]) * t3),
        ),
      )
    }
  }

  out.push([...points[points.length - 1]])
  return out
}

const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]]
const cross = (a, b) => [
  a[1] * b[2] - a[2] * b[1],
  a[2] * b[0] - a[0] * b[2],
  a[0] * b[1] - a[1] * b[0],
]
const normalise = (a) => {
  const length = Math.hypot(...a) || 1
  return a.map((value) => value / length)
}

/**
 * A closed tube along a curve: parallel-transport frames (no twisting), a
 * radius that tapers linearly from r0 to r1, and flat end caps.
 */
export function tubeMesh(curve, radius, segments = 10) {
  const [r0, r1] = Array.isArray(radius) ? radius : [radius, radius]
  const positions = []
  const indices = []
  const count = curve.length

  let tangent = normalise(sub(curve[Math.min(1, count - 1)], curve[0]))
  let normal = normalise(cross(tangent, Math.abs(tangent[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]))

  for (let i = 0; i < count; i++) {
    const next = curve[Math.min(i + 1, count - 1)]
    const previous = curve[Math.max(i - 1, 0)]
    const newTangent = normalise(sub(next, previous))
    // Parallel transport: remove the component of the old normal along the new tangent.
    const dot = normal[0] * newTangent[0] + normal[1] * newTangent[1] + normal[2] * newTangent[2]
    normal = normalise([
      normal[0] - dot * newTangent[0],
      normal[1] - dot * newTangent[1],
      normal[2] - dot * newTangent[2],
    ])
    tangent = newTangent
    const binormal = cross(tangent, normal)
    const r = r0 + (r1 - r0) * (count > 1 ? i / (count - 1) : 0)

    for (let s = 0; s < segments; s++) {
      const angle = (s / segments) * Math.PI * 2
      const c = Math.cos(angle) * r
      const d = Math.sin(angle) * r
      positions.push(
        curve[i][0] + normal[0] * c + binormal[0] * d,
        curve[i][1] + normal[1] * c + binormal[1] * d,
        curve[i][2] + normal[2] * c + binormal[2] * d,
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

  // End caps: a centre vertex each, fanned.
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

/** An icosphere, `detail` subdivisions. */
export function sphereMesh(centre, radius, detail = 2, stretch = [1, 1, 1]) {
  const t = (1 + Math.sqrt(5)) / 2
  let vertices = [
    [-1, t, 0],
    [1, t, 0],
    [-1, -t, 0],
    [1, -t, 0],
    [0, -1, t],
    [0, 1, t],
    [0, -1, -t],
    [0, 1, -t],
    [t, 0, -1],
    [t, 0, 1],
    [-t, 0, -1],
    [-t, 0, 1],
  ].map(normalise)
  let faces = [
    [0, 11, 5],
    [0, 5, 1],
    [0, 1, 7],
    [0, 7, 10],
    [0, 10, 11],
    [1, 5, 9],
    [5, 11, 4],
    [11, 10, 2],
    [10, 7, 6],
    [7, 1, 8],
    [3, 9, 4],
    [3, 4, 2],
    [3, 2, 6],
    [3, 6, 8],
    [3, 8, 9],
    [4, 9, 5],
    [2, 4, 11],
    [6, 2, 10],
    [8, 6, 7],
    [9, 8, 1],
  ]

  for (let level = 0; level < detail; level++) {
    const cache = new Map()
    const midpoint = (a, b) => {
      const key = a < b ? `${a}_${b}` : `${b}_${a}`
      if (!cache.has(key)) {
        vertices.push(normalise(vertices[a].map((value, axis) => (value + vertices[b][axis]) / 2)))
        cache.set(key, vertices.length - 1)
      }
      return cache.get(key)
    }
    faces = faces.flatMap(([a, b, c]) => {
      const ab = midpoint(a, b)
      const bc = midpoint(b, c)
      const ca = midpoint(c, a)
      return [
        [a, ab, ca],
        [b, bc, ab],
        [c, ca, bc],
        [ab, bc, ca],
      ]
    })
  }

  return {
    positions: Float32Array.from(
      vertices.flatMap((vertex) =>
        vertex.map((value, axis) => centre[axis] + value * radius * stretch[axis]),
      ),
    ),
    indices: Uint32Array.from(faces.flat()),
  }
}

/** Deterministic pseudo-random numbers from a string seed. */
function random(seed) {
  let h = 2166136261
  for (let i = 0; i < seed.length; i++) h = Math.imul(h ^ seed.charCodeAt(i), 16777619)
  return () => {
    h = Math.imul(h ^ (h >>> 15), 2246822507)
    h = Math.imul(h ^ (h >>> 13), 3266489909)
    h ^= h >>> 16
    return (h >>> 0) / 4294967296
  }
}

const mirrorPoint = (point) => [-point[0], point[1], point[2]]

/**
 * Every procedural item of a layer → `[{ slug, name, mesh, illustrative: true }]`.
 */
export function buildProcedural(items, resolvePoint) {
  const out = []

  for (const item of items) {
    const variants = [{ slug: item.slug, name: item.name, flip: false }]
    if (item.mirror)
      variants.push({ slug: item.mirror, name: item.mirrorName ?? item.name, flip: true })

    for (const variant of variants) {
      const place = (spec) => {
        const point = resolvePoint(spec)
        return variant.flip ? mirrorPoint(point) : point
      }

      let mesh

      if (item.kind === 'tube') {
        const curve = smoothCurve(item.points.map(place), item.step ?? 0.02)
        mesh = tubeMesh(curve, item.radius, item.segments ?? 10)
      } else if (item.kind === 'nodes') {
        const next = random(`${item.slug}`)
        const spheres = []

        for (const cluster of item.clusters) {
          const centre = place(cluster.at)
          for (let n = 0; n < (cluster.count ?? 1); n++) {
            const spread = cluster.spread ?? 0
            const offset = [next() - 0.5, next() - 0.5, next() - 0.5].map(
              (value) => value * 2 * spread,
            )
            if (variant.flip) offset[0] = -offset[0]
            const r = (item.radius ?? 0.025) * (0.75 + next() * 0.5)
            spheres.push(
              sphereMesh(
                centre.map((value, axis) => value + offset[axis]),
                r,
                item.detail ?? 2,
                [1, 1.35, 0.85],
              ),
            )
          }
        }

        mesh = mergeMeshes(spheres)
      } else {
        throw new Error(`Procedural item ${item.slug}: unknown kind "${item.kind}".`)
      }

      out.push({ slug: variant.slug, name: variant.name, mesh, illustrative: true })
    }
  }

  return out
}

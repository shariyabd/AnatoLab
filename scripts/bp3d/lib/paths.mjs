/**
 * Living Body flow paths — handover 19 contract C1 — as pure geometry.
 *
 * A vessel, gut segment or airway in BodyParts3D is a closed tube surface. Its
 * centreline is found by **geodesic level sets**: walk the surface outward from
 * the end blood (or food, or air) enters by, bin the vertices by their surface
 * distance from that end, and average each bin. On a tube every bin is a ring
 * around the lumen, so its average is a point on the axis — and, unlike a
 * straight principal-axis fit, the rings follow a curve: the aortic arch, the
 * C of the duodenum, a loop of ileum. Where the tube branches, a bin falls
 * apart into one ring per branch; the ring heading toward the segment's goal
 * is kept.
 *
 * `createInsideTest` answers "is this point inside the body?" against the skin.
 * BodyParts3D models the skin as a shell with an inner and an outer surface, so
 * ray parity cannot be used; a point is inside when the skin encloses it —
 * rays along +x, −x, +z and −z all meet it. That also rejects the gaps between
 * the arms and the trunk and between the thighs.
 */

const distance = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2])

/** Vertex adjacency (CSR) from triangle indices, with edge lengths. */
function adjacency(mesh) {
  const { positions: p, indices } = mesh
  const count = p.length / 3
  const degree = new Uint32Array(count + 1)
  for (let i = 0; i < indices.length; i += 3) {
    for (let e = 0; e < 3; e++) {
      degree[indices[i + e]] += 2
    }
  }
  const offsets = new Uint32Array(count + 1)
  for (let v = 0; v < count; v++) offsets[v + 1] = offsets[v] + degree[v]
  const fill = offsets.slice(0, count)
  const neighbours = new Uint32Array(offsets[count])
  for (let i = 0; i < indices.length; i += 3) {
    for (let e = 0; e < 3; e++) {
      const a = indices[i + e]
      const b = indices[i + ((e + 1) % 3)]
      neighbours[fill[a]++] = b
      neighbours[fill[b]++] = a
    }
  }
  const length = (a, b) =>
    Math.hypot(p[a * 3] - p[b * 3], p[a * 3 + 1] - p[b * 3 + 1], p[a * 3 + 2] - p[b * 3 + 2])
  return { count, offsets, neighbours, length }
}

/** Surface (edge-graph) distance from one vertex to every other. Unreachable = Infinity. */
export function geodesicDistances(mesh, source) {
  const graph = adjacency(mesh)
  const dist = new Float64Array(graph.count).fill(Infinity)
  const previous = new Int32Array(graph.count).fill(-1)
  const heap = [] // [distance, vertex] binary min-heap

  const push = (d, v) => {
    heap.push([d, v])
    let i = heap.length - 1
    while (i > 0) {
      const parent = (i - 1) >> 1
      if (heap[parent][0] <= heap[i][0]) break
      ;[heap[parent], heap[i]] = [heap[i], heap[parent]]
      i = parent
    }
  }
  const pop = () => {
    const top = heap[0]
    const last = heap.pop()
    if (heap.length > 0) {
      heap[0] = last
      let i = 0
      for (;;) {
        const l = 2 * i + 1
        const r = l + 1
        let smallest = i
        if (l < heap.length && heap[l][0] < heap[smallest][0]) smallest = l
        if (r < heap.length && heap[r][0] < heap[smallest][0]) smallest = r
        if (smallest === i) break
        ;[heap[smallest], heap[i]] = [heap[i], heap[smallest]]
        i = smallest
      }
    }
    return top
  }

  dist[source] = 0
  push(0, source)
  while (heap.length > 0) {
    const [d, v] = pop()
    if (d > dist[v]) continue
    for (let k = graph.offsets[v]; k < graph.offsets[v + 1]; k++) {
      const n = graph.neighbours[k]
      const next = d + graph.length(v, n)
      if (next < dist[n]) {
        dist[n] = next
        previous[n] = v
        push(next, n)
      }
    }
  }

  return { dist, previous, graph }
}

export function nearestVertexIndex(mesh, point) {
  const p = mesh.positions
  let best = 0
  let bestDistance = Infinity
  for (let v = 0; v < p.length / 3; v++) {
    const d =
      (p[v * 3] - point[0]) ** 2 + (p[v * 3 + 1] - point[1]) ** 2 + (p[v * 3 + 2] - point[2]) ** 2
    if (d < bestDistance) {
      bestDistance = d
      best = v
    }
  }
  return best
}

/**
 * The centreline of a tube-like mesh from the end nearest `start`.
 *
 * `end` (optional) is where the segment should head; with no `end`, the line
 * heads for the surface point farthest from the start. The shortest surface
 * path to that goal picks, in every distance bin, the ring the line follows —
 * so at a branch the trunk toward the goal is kept and side branches (the
 * genicular arteries off the popliteal, say) never pull the line sideways.
 *
 * @returns {number[][]} ordered points, first near `start`
 */
export function geodesicCentreline(mesh, start, { step = 0.04, end = null } = {}) {
  const count = mesh.positions.length / 3
  if (count === 0) return []
  const p = mesh.positions
  const seed = nearestVertexIndex(mesh, start)
  const { dist, previous, graph } = geodesicDistances(mesh, seed)

  let target
  if (end === null) {
    target = seed
    for (let v = 0; v < count; v++) {
      if (Number.isFinite(dist[v]) && dist[v] > dist[target]) target = v
    }
  } else {
    // The reachable vertex nearest the goal (another component cannot be walked to).
    let best = Infinity
    target = seed
    for (let v = 0; v < count; v++) {
      if (!Number.isFinite(dist[v])) continue
      const d = distance([p[v * 3], p[v * 3 + 1], p[v * 3 + 2]], end)
      if (d < best) {
        best = d
        target = v
      }
    }
  }

  const binOf = new Int32Array(count).fill(-1)
  for (let v = 0; v < count; v++) {
    if (Number.isFinite(dist[v])) binOf[v] = Math.floor(dist[v] / step)
  }

  // Rings: connected pieces of each bin.
  const parent = new Int32Array(count)
  for (let v = 0; v < count; v++) parent[v] = v
  const find = (v) => {
    while (parent[v] !== v) {
      parent[v] = parent[parent[v]]
      v = parent[v]
    }
    return v
  }
  for (let v = 0; v < count; v++) {
    if (binOf[v] < 0) continue
    for (let k = graph.offsets[v]; k < graph.offsets[v + 1]; k++) {
      const n = graph.neighbours[k]
      if (binOf[n] === binOf[v]) {
        const a = find(v)
        const b = find(n)
        if (a !== b) parent[a] = b
      }
    }
  }

  // The shortest surface path, seed → target, names one ring per bin.
  const chosen = new Map()
  for (let v = target; v !== -1; v = previous[v]) chosen.set(binOf[v], find(v))

  const sums = new Map()
  for (let v = 0; v < count; v++) {
    if (binOf[v] < 0) continue
    const root = find(v)
    if (chosen.get(binOf[v]) !== root) continue
    if (!sums.has(root)) sums.set(root, [0, 0, 0, 0, binOf[v]])
    const sum = sums.get(root)
    sum[0] += p[v * 3]
    sum[1] += p[v * 3 + 1]
    sum[2] += p[v * 3 + 2]
    sum[3] += 1
  }

  return [...sums.values()]
    .sort((a, b) => a[4] - b[4])
    .map((sum) => [sum[0] / sum[3], sum[1] / sum[3], sum[2] / sum[3]])
}

/** Joins `next` onto `line`, dropping the part of `next` that doubles back over the join. */
export function appendSegment(line, next) {
  if (next.length === 0) return line
  if (line.length === 0) return [...next]
  const last = line[line.length - 1]
  let from = 0
  for (let i = 1; i < Math.min(next.length, 8); i++) {
    if (distance(next[i], last) < distance(next[from], last)) from = i
  }
  // Keep the nearest point only if it is ahead of the join, not on it.
  const start = distance(next[from], last) < 1e-3 ? from + 1 : from
  return [...line, ...next.slice(start)]
}

/** Uniform arc-length resampling. */
export function resample(points, spacing) {
  if (points.length < 2) return points.map((point) => [...point])
  const out = [[...points[0]]]
  let carry = 0
  for (let i = 1; i < points.length; i++) {
    const a = points[i - 1]
    const b = points[i]
    const length = distance(a, b)
    if (length === 0) continue
    let t = spacing - carry
    while (t <= length) {
      const f = t / length
      out.push([a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f, a[2] + (b[2] - a[2]) * f])
      t += spacing
    }
    carry = length - (t - spacing)
  }
  const last = points[points.length - 1]
  if (distance(out[out.length - 1], last) > spacing * 0.25) out.push([...last])
  else out[out.length - 1] = [...last]
  return out
}

/** Moving-average smoothing with fixed ends — removes the bin-to-bin jitter. */
export function smoothPolyline(points, radius = 2, passes = 2) {
  let current = points.map((point) => [...point])
  for (let pass = 0; pass < passes; pass++) {
    current = current.map((point, i) => {
      if (i === 0 || i === current.length - 1) return point
      const reach = Math.min(radius, i, current.length - 1 - i)
      const sum = [0, 0, 0]
      for (let k = -reach; k <= reach; k++) {
        for (let axis = 0; axis < 3; axis++) sum[axis] += current[i + k][axis]
      }
      return sum.map((value) => value / (2 * reach + 1))
    })
  }
  return current
}

/** The point of any of `polylines` nearest `point`. */
export function nearestOnPolylines(polylines, point) {
  let best = null
  let bestDistance = Infinity
  for (const line of polylines) {
    for (const candidate of line) {
      const d = distance(candidate, point)
      if (d < bestDistance) {
        bestDistance = d
        best = candidate
      }
    }
  }
  return best
}

/**
 * Point-in-body test against the skin: enclosed along ±x and ±z. A grid over
 * the perpendicular plane means each ray only meets the triangles in its cell.
 */
export function createInsideTest(mesh, { cell = 0.05 } = {}) {
  const { positions: p, indices } = mesh

  const buildGrid = (u, v) => {
    const grid = new Map()
    for (let t = 0; t < indices.length; t += 3) {
      const a = indices[t] * 3
      const b = indices[t + 1] * 3
      const c = indices[t + 2] * 3
      const minU = Math.floor(Math.min(p[a + u], p[b + u], p[c + u]) / cell)
      const maxU = Math.floor(Math.max(p[a + u], p[b + u], p[c + u]) / cell)
      const minV = Math.floor(Math.min(p[a + v], p[b + v], p[c + v]) / cell)
      const maxV = Math.floor(Math.max(p[a + v], p[b + v], p[c + v]) / cell)
      for (let i = minU; i <= maxU; i++) {
        for (let j = minV; j <= maxV; j++) {
          const key = `${i},${j}`
          if (!grid.has(key)) grid.set(key, [])
          grid.get(key).push(t)
        }
      }
    }
    return grid
  }

  // Rays along w (the remaining axis); the grid is over (u, v).
  const planes = [
    { u: 0, v: 1, w: 2 },
    { u: 2, v: 1, w: 0 },
  ].map((plane) => ({ ...plane, grid: buildGrid(plane.u, plane.v) }))

  const hits = (plane, point) => {
    const { u, v, w, grid } = plane
    // A hair off-grid, so a ray never runs exactly through a shared edge.
    const pu = point[u] + 1.37e-6
    const pv = point[v] + 2.71e-6
    const list = grid.get(`${Math.floor(pu / cell)},${Math.floor(pv / cell)}`) ?? []
    let above = 0
    let below = 0
    for (const t of list) {
      const a = indices[t] * 3
      const b = indices[t + 1] * 3
      const c = indices[t + 2] * 3
      const x1 = p[a + u] - pu
      const y1 = p[a + v] - pv
      const x2 = p[b + u] - pu
      const y2 = p[b + v] - pv
      const x3 = p[c + u] - pu
      const y3 = p[c + v] - pv
      const d1 = x1 * y2 - x2 * y1
      const d2 = x2 * y3 - x3 * y2
      const d3 = x3 * y1 - x1 * y3
      const inside = (d1 >= 0 && d2 >= 0 && d3 >= 0) || (d1 <= 0 && d2 <= 0 && d3 <= 0)
      if (!inside) continue
      const area = d1 + d2 + d3
      if (area === 0) continue
      const depth = (d2 * p[a + w] + d3 * p[b + w] + d1 * p[c + w]) / area
      if (depth > point[w]) above++
      else below++
    }
    return [above > 0, below > 0]
  }

  return (point) => planes.every((plane) => hits(plane, point).every(Boolean))
}

/**
 * Orders loose tube pieces into one route — BodyParts3D's small intestine is
 * 55 separate pieces that do not quite touch. An open travelling-salesman tour
 * from `start` to `finish` over the pieces, each entered at either end:
 * nearest-neighbour first, then or-opt (move one piece, either way round) and
 * 2-opt (reverse a run, which also flips its pieces) until nothing shortens it. `group` is the anatomical order (proximal →
 * distal); walking back a group costs `groupPenalty`, so the tour stays
 * jejunum-then-ileum without being forced piece by piece.
 *
 * @param {Array<{ id: string, ends: [number[], number[]], group?: number }>} pieces
 * @returns {Array<{ id: string, reversed: boolean }>} reversed = enter at ends[1]
 */
export function orderPieces(pieces, start, finish, { groupPenalty = 0.3 } = {}) {
  const n = pieces.length
  if (n === 0) return []
  const entry = (k, reversed) => pieces[k].ends[reversed ? 1 : 0]
  const exit = (k, reversed) => pieces[k].ends[reversed ? 0 : 1]
  const group = (k) => pieces[k].group ?? 0

  const cost = (tour) => {
    let total = distance(start, entry(tour[0].k, tour[0].r))
    for (let i = 1; i < tour.length; i++) {
      const a = tour[i - 1]
      const b = tour[i]
      total += distance(exit(a.k, a.r), entry(b.k, b.r))
      total += Math.max(0, group(a.k) - group(b.k)) * groupPenalty
    }
    const last = tour[tour.length - 1]
    return total + distance(exit(last.k, last.r), finish)
  }

  // Nearest neighbour, preferring the current group.
  const left = new Set(pieces.map((_, k) => k))
  let tour = []
  let at = start
  while (left.size > 0) {
    const current = tour.length > 0 ? group(tour[tour.length - 1].k) : -Infinity
    let best = null
    for (const k of left) {
      for (const r of [false, true]) {
        const score =
          distance(at, entry(k, r)) +
          Math.max(0, current - group(k)) * groupPenalty +
          Math.max(0, group(k) - Math.max(current, 0) - 1) * groupPenalty
        if (best === null || score < best.score) best = { k, r, score }
      }
    }
    tour.push({ k: best.k, r: best.r })
    left.delete(best.k)
    at = exit(best.k, best.r)
  }

  let bestCost = cost(tour)
  for (let improved = true, rounds = 0; improved && rounds < 200; rounds++) {
    improved = false
    // Or-opt: move one piece elsewhere, either way round.
    for (let i = 0; i < n; i++) {
      const rest = [...tour.slice(0, i), ...tour.slice(i + 1)]
      for (let j = 0; j <= rest.length; j++) {
        for (const r of [false, true]) {
          const candidate = [...rest.slice(0, j), { k: tour[i].k, r }, ...rest.slice(j)]
          const c = cost(candidate)
          if (c < bestCost - 1e-9) {
            tour = candidate
            bestCost = c
            improved = true
          }
        }
      }
    }
    // 2-opt: reverse a run.
    for (let i = 0; i < n; i++) {
      for (let j = i; j < n; j++) {
        const candidate = [
          ...tour.slice(0, i),
          ...tour
            .slice(i, j + 1)
            .reverse()
            .map((step) => ({ k: step.k, r: !step.r })),
          ...tour.slice(j + 1),
        ]
        const c = cost(candidate)
        if (c < bestCost - 1e-9) {
          tour = candidate
          bestCost = c
          improved = true
        }
      }
    }
  }

  return tour.map((step) => ({ id: pieces[step.k].id, reversed: step.r }))
}

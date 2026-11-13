/**
 * `lungs` — airway from BodyParts3D, lung lobes procedural.
 *
 * BodyParts3D 4.0 models the trachea, both main bronchi and all eighteen
 * segmental bronchial trees, but no lung tissue at all. So:
 *
 *   - trachea, carina, main bronchi, bronchial tree — BodyParts3D (BPD-03);
 *   - the five lobes — procedural, clearly illustrative (PRC-04, handover 19 D7).
 *
 * The lobes are not a guessed shape. A lung fills its pleural cavity, and the
 * walls of that cavity are all in BodyParts3D: ribs, costal cartilages,
 * intercostal and transversus thoracis muscles, sternum, thoracic vertebrae,
 * diaphragm, heart, great vessels, oesophagus and trachea. On a 2 mm voxel
 * grid, every lobe's own segmental bronchi seed a growth that stops at those
 * walls, at the convex hull of the bony cage (so a gap between two ribs cannot
 * leak), and at ~6 cm from the nearest bronchus (less upward, where the
 * thoracic inlet is open). Where two lobes meet, the lobe whose bronchi
 * arrived first keeps the tissue — so the fissures fall where the airway puts
 * them. Each lung is then tidied (opening, closing), its outer surface is
 * taken from the voxels blurred to ~8 mm, and each lobe is cut from it with a
 * thin fissure left between neighbours.
 */

import { meshBounds, partitionBySeeds } from '../lib/geometry.mjs'
import {
  blurField,
  dropSpecks,
  meshPoints,
  mergeMeshes,
  rasteriseSurface,
  surfaceNets,
  voxelGrid,
} from './core-systems-shapes.mjs'
import { level, spinalColumn } from './spinal-cord.mjs'

const MM = 1 / 171.95

const TRACHEA = 'FJ2541'
const RIGHT_MAIN_BRONCHUS = 'FJ2539'
const LEFT_MAIN_BRONCHUS = 'FJ2450'

const SIDES = [
  {
    side: 'right',
    lobes: [
      ['right-superior-lobe', 'Right superior (upper) lobe', 'FMA7333', 'FMA31744'],
      ['right-middle-lobe', 'Right middle lobe', 'FMA7383', 'FMA31741'],
      ['right-inferior-lobe', 'Right inferior (lower) lobe', 'FMA7337', 'FMA31747'],
    ],
  },
  {
    side: 'left',
    lobes: [
      ['left-superior-lobe', 'Left superior (upper) lobe', 'FMA7370', 'FMA31746'],
      ['left-inferior-lobe', 'Left inferior (lower) lobe', 'FMA7371', 'FMA31748'],
    ],
  },
]

/** The walls of the pleural cavities, by English element name. */
const WALLS = new RegExp(
  [
    '\\brib$',
    'costal cartilage',
    'intercostal muscle',
    'transversus thoracis',
    'thoracic vertebra',
    'intervertebral disk of .*thoracic',
    '^manubrium',
    'body of sternum',
    'xiphoid',
    '^diaphragm',
    '^esophagus|oesophag',
    '^trachea',
    'arch of aorta',
    'ascending aorta',
    'descending thoracic aorta',
    'superior vena cava',
    'inferior vena cava',
    'wall of (left|right) atrium',
    'wall of ventricle',
    'pulmonary trunk',
    'brachiocephalic (vein|trunk)',
    'thymus',
    'clavicle',
  ].join('|'),
  'i',
)

/** Voxel size of the pleural-cavity fill: 2 mm. */
const VOXEL = 2 * MM
/**
 * How far lung tissue may reach from its nearest bronchus where no wall stops
 * it — less upward, where the thoracic inlet is open: the apex rises only
 * 2–3 cm above the highest apical bronchi.
 */
const REACH = 60 * MM
const UPWARD = 1.8

/** The bony thoracic cage: an outer bound the lungs never cross, gaps or not. */
const CAGE = /\brib$|costal cartilage|^manubrium|body of sternum|xiphoid|thoracic vertebra/i
/** The lungs stay this far inside the rib cage's hull (ribs and pleura). */
const CAGE_INSET = 3 * MM

/** 2D convex hull (monotone chain) of [x, z] points. */
function hull2d(points) {
  const sorted = [...points].sort((a, b) => a[0] - b[0] || a[1] - b[1])
  const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0])
  const lower = []
  for (const p of sorted) {
    while (lower.length >= 2 && cross(lower[lower.length - 2], lower[lower.length - 1], p) <= 0)
      lower.pop()
    lower.push(p)
  }
  const upper = []
  for (const p of [...sorted].reverse()) {
    while (upper.length >= 2 && cross(upper[upper.length - 2], upper[upper.length - 1], p) <= 0)
      upper.pop()
    upper.push(p)
  }
  return [...lower.slice(0, -1), ...upper.slice(0, -1)]
}

/** Inside a counter-clockwise convex polygon by at least `inset`. */
function insideHull(hull, x, z, inset) {
  for (let i = 0; i < hull.length; i++) {
    const a = hull[i]
    const b = hull[(i + 1) % hull.length]
    const ex = b[0] - a[0]
    const ez = b[1] - a[1]
    const side = (ex * (z - a[1]) - ez * (x - a[0])) / (Math.hypot(ex, ez) || 1)
    if (side < inset) return false
  }
  return true
}

/**
 * Per voxel row (height), which (x, z) columns lie inside the rib cage: the
 * convex hull of the cage's points within ±8 mm of that height. Above the
 * first ribs the highest hull is carried upward.
 */
function cageColumns(grid, cagePoints) {
  const [nx, ny, nz] = grid.n
  const rows = new Array(ny).fill(null)
  for (let j = 0; j < ny; j++) {
    const y = grid.min[1] + (j + 0.5) * grid.size
    const slab = cagePoints.filter((p) => Math.abs(p[1] - y) < 8 * MM).map((p) => [p[0], p[2]])
    rows[j] = slab.length >= 12 ? hull2d(slab) : null
  }
  // Carry the top hull upward (apex region), the bottom hull downward.
  let last = null
  for (let j = 0; j < ny; j++) {
    if (rows[j]) last = rows[j]
    else if (last) rows[j] = last
  }
  last = null
  for (let j = ny - 1; j >= 0; j--) {
    if (rows[j]) last = rows[j]
    else rows[j] = last
  }

  const allowed = new Uint8Array(grid.total)
  for (let j = 0; j < ny; j++) {
    const hull = rows[j]
    if (!hull) continue
    for (let k = 0; k < nz; k++) {
      for (let i = 0; i < nx; i++) {
        const x = grid.min[0] + (i + 0.5) * grid.size
        const z = grid.min[2] + (k + 0.5) * grid.size
        if (insideHull(hull, x, z, CAGE_INSET)) allowed[grid.index(i, j, k)] = 1
      }
    }
  }
  return allowed
}

/**
 * The pleural cavities as voxels, grown from the bronchial trees.
 *
 * Every lobe's segmental bronchi seed a breadth-first growth (26-connected)
 * that stops at any wall voxel and at REACH from the nearest bronchus; where
 * two lobes meet, the one that arrived first keeps the voxel. So a lobe is the
 * part of its lung aerated by its own bronchi, and the lungs fill their
 * cavities to the ribs, the diaphragm and the mediastinum without a single
 * hand-placed point.
 *
 * @returns {{ grid, label: Int8Array }} label −1 = not lung, else lobe index
 */
function growLobes(lobes, walls, cagePoints, floorY) {
  const all = lobes.flatMap((lobe) => lobe.points)
  const min = [0, 1, 2].map((axis) => Math.min(...all.map((p) => p[axis])) - REACH - 4 * VOXEL)
  const max = [0, 1, 2].map((axis) => Math.max(...all.map((p) => p[axis])) + REACH + 4 * VOXEL)
  const grid = voxelGrid(min, max, VOXEL)

  const wall = new Uint8Array(grid.total)
  for (const mesh of walls) rasteriseSurface(grid, mesh, (at) => (wall[at] = 1))

  // Thicken walls by one voxel so the growth cannot slip between samples.
  const [nx, ny, nz] = grid.n
  const thick = Uint8Array.from(wall)
  for (let k = 1; k < nz - 1; k++)
    for (let j = 1; j < ny - 1; j++)
      for (let i = 1; i < nx - 1; i++) {
        if (!wall[grid.index(i, j, k)]) continue
        for (let dk = -1; dk <= 1; dk++)
          for (let dj = -1; dj <= 1; dj++)
            for (let di = -1; di <= 1; di++) thick[grid.index(i + di, j + dj, k + dk)] = 1
      }

  const allowed = cageColumns(grid, cagePoints)
  const floorRow = Math.floor((floorY - grid.min[1]) / grid.size)

  const label = new Int8Array(grid.total).fill(-1)
  // The bronchial voxel each lung voxel grew from: growth stops at a true
  // (Euclidean) distance REACH from it, so open edges come out rounded.
  const origin = new Int32Array(grid.total).fill(-1)
  let frontier = []
  lobes.forEach((lobe, index) => {
    for (const p of lobe.points) {
      const [i, j, k] = grid.cell(p)
      if (!grid.inside(i, j, k)) continue
      const at = grid.index(i, j, k)
      if (label[at] !== -1) continue
      label[at] = index
      origin[at] = at
      frontier.push(at)
    }
  })

  const reach2 = (REACH / VOXEL) ** 2
  const coordinates = (at) => [at % nx, Math.floor(at / nx) % ny, Math.floor(at / (nx * ny))]
  const limit = Math.ceil(REACH / VOXEL) * 2
  const neighbours = []
  for (let dk = -1; dk <= 1; dk++)
    for (let dj = -1; dj <= 1; dj++)
      for (let di = -1; di <= 1; di++)
        if (di || dj || dk) neighbours.push(di + dj * nx + dk * nx * ny)

  for (let step = 1; step <= limit && frontier.length > 0; step++) {
    const next = []
    for (const at of frontier) {
      const i = at % nx
      const j = Math.floor(at / nx) % ny
      const k = Math.floor(at / (nx * ny))
      if (i === 0 || j === 0 || k === 0 || i === nx - 1 || j === ny - 1 || k === nz - 1) continue
      const [si, sj, sk] = coordinates(origin[at])
      for (const offset of neighbours) {
        const to = at + offset
        if (label[to] !== -1 || thick[to] || !allowed[to]) continue
        const [ti, tj, tk] = coordinates(to)
        if (tj < floorRow) continue
        const rise = tj > sj ? (tj - sj) * UPWARD : tj - sj
        if ((ti - si) ** 2 + rise ** 2 + (tk - sk) ** 2 > reach2) continue
        label[to] = label[at]
        origin[to] = origin[at]
        next.push(to)
      }
    }
    frontier = next
  }

  return { grid, label }
}

/** 26-connected BFS distance (in steps) from the voxels where `seed` is set, up to `limit`. */
function stepsFrom(grid, seed, limit) {
  const [nx, ny, nz] = grid.n
  const distance = new Uint8Array(grid.total).fill(255)
  let frontier = []
  for (let at = 0; at < grid.total; at++) {
    if (seed[at]) {
      distance[at] = 0
      frontier.push(at)
    }
  }
  for (let step = 1; step <= limit && frontier.length > 0; step++) {
    const next = []
    for (const at of frontier) {
      const i = at % nx
      const j = Math.floor(at / nx) % ny
      const k = Math.floor(at / (nx * ny))
      for (let dk = -1; dk <= 1; dk++) {
        if (k + dk < 0 || k + dk >= nz) continue
        for (let dj = -1; dj <= 1; dj++) {
          if (j + dj < 0 || j + dj >= ny) continue
          for (let di = -1; di <= 1; di++) {
            if (i + di < 0 || i + di >= nx) continue
            const to = at + di + dj * nx + dk * nx * ny
            if (distance[to] !== 255) continue
            distance[to] = step
            next.push(to)
          }
        }
      }
    }
    frontier = next
  }
  return distance
}

const dilate = (grid, mask, r) => {
  const d = stepsFrom(grid, mask, r)
  return Uint8Array.from(d, (value) => (value <= r ? 1 : 0))
}
const erode = (grid, mask, r) => {
  const d = stepsFrom(
    grid,
    Uint8Array.from(mask, (value) => 1 - value),
    r,
  )
  return Uint8Array.from(d, (value) => (value > r ? 1 : 0))
}

/**
 * Tidies one lung's voxels the way a pleural surface is tidy: an opening
 * removes thin spurs that crept between ribs or along a recess, a closing
 * fills pits and rib grooves; voxels the closing adds take the lobe of their
 * nearest labelled neighbour.
 */
function tidyLung(grid, label, lobeIndices) {
  const mask = Uint8Array.from(label, (value) => (lobeIndices.includes(value) ? 1 : 0))
  const opened = dilate(grid, erode(grid, mask, 3), 3)
  const closed = erode(grid, dilate(grid, opened, 4), 4)

  const [nx, ny] = grid.n
  const result = new Int8Array(grid.total).fill(-1)
  let frontier = []
  for (let at = 0; at < grid.total; at++) {
    if (closed[at] && mask[at] && opened[at]) {
      result[at] = label[at]
      frontier.push(at)
    }
  }
  while (frontier.length > 0) {
    const next = []
    for (const at of frontier) {
      for (const offset of [1, -1, nx, -nx, nx * ny, -nx * ny]) {
        const to = at + offset
        if (to < 0 || to >= grid.total || !closed[to] || result[to] !== -1) continue
        result[to] = result[at]
        next.push(to)
      }
    }
    frontier = next
  }
  return result
}

const blurTimes = (grid, field, times) => {
  let out = field
  for (let pass = 0; pass < times; pass++) out = blurField(grid, out)
  return out
}

/**
 * One lung's lobes as smooth closed surfaces. The outer (pleural) surface is
 * the 0.5 level of the lung's voxels blurred to ~8 mm, which irons out the
 * voxel steps and rib ridges; each lobe is that lung cut where its share of
 * the local voxels drops below ~half, which leaves a thin fissure between
 * neighbouring lobes.
 */
function lungLobeSurfaces(grid, label, lobeIndices, tissue) {
  const mask = Float32Array.from(label, (value) => (lobeIndices.includes(value) ? 1 : 0))
  const lung = blurTimes(grid, mask, 24)
  const local = blurTimes(grid, mask, 3)
  return lobeIndices.map((index) => {
    const own = blurTimes(
      grid,
      Float32Array.from(label, (value) => (value === index ? 1 : 0)),
      3,
    )
    const field = new Float32Array(grid.total)
    for (let at = 0; at < grid.total; at++) {
      const share = local[at] > 1e-3 ? own[at] / local[at] : 0
      field[at] = Math.min(lung[at], share - 0.06)
      // Every lobe's field, kept: the bronchial tree is clipped against it.
      if (field[at] > tissue[at]) tissue[at] = field[at]
    }
    return dropSpecks(surfaceNets(grid, field, 0.5), 0.03)
  })
}

/** A lobe field's level the bronchial tree must stay above: ~3 mm inside the pleura. */
const TREE_INSIDE = 0.64
/** Near the hilum the lobar bronchi leave the lung on purpose: kept within this of a main bronchus. */
const HILUM_REACH = 26 * MM

/** Trilinear sample of a corner-sampled voxel field (surfaceNets' convention). */
function sampleField(grid, field, p) {
  const [nx, ny, nz] = grid.n
  const f = [0, 1, 2].map((axis) => (p[axis] - grid.min[axis]) / grid.size)
  const i = Math.min(nx - 2, Math.max(0, Math.floor(f[0])))
  const j = Math.min(ny - 2, Math.max(0, Math.floor(f[1])))
  const k = Math.min(nz - 2, Math.max(0, Math.floor(f[2])))
  const [u, v, w] = [f[0] - i, f[1] - j, f[2] - k].map((t) => Math.min(1, Math.max(0, t)))
  let sum = 0
  for (let c = 0; c < 8; c++) {
    const a = c & 1
    const b = (c >> 1) & 1
    const d = (c >> 2) & 1
    sum +=
      field[grid.index(i + a, j + b, k + d)] * (a ? u : 1 - u) * (b ? v : 1 - v) * (d ? w : 1 - w)
  }
  return sum
}

/**
 * The segmental bronchi reach almost to the pleura in BodyParts3D, and past it
 * where the procedural lobes (blurred to ~8 mm) fall short of the real cavity
 * — so their tips poked out through the lobe surfaces as white stubs. Every
 * triangle with a vertex outside the lobes (or in a fissure) is dropped, except
 * near the hilum, where the lobar bronchi run outside the lung to the main
 * bronchi by design. Small pieces left floating are dropped too.
 */
function clipTreeToLobes(grid, tissue, tree, hilum) {
  const nearHilum = new Uint8Array(grid.total)
  for (const mesh of hilum) rasteriseSurface(grid, mesh, (at) => (nearHilum[at] = 1))
  const hilumSteps = stepsFrom(grid, nearHilum, Math.ceil(HILUM_REACH / grid.size))
  const reach = Math.ceil(HILUM_REACH / grid.size)

  const count = tree.positions.length / 3
  const keep = new Uint8Array(count)
  for (let v = 0; v < count; v++) {
    const p = [tree.positions[v * 3], tree.positions[v * 3 + 1], tree.positions[v * 3 + 2]]
    const [i, j, k] = grid.cell(p)
    const hilar = grid.inside(i, j, k) && hilumSteps[grid.index(i, j, k)] <= reach
    keep[v] = hilar || sampleField(grid, tissue, p) >= TREE_INSIDE ? 1 : 0
  }

  const indices = []
  for (let t = 0; t < tree.indices.length; t += 3) {
    const [a, b, c] = [tree.indices[t], tree.indices[t + 1], tree.indices[t + 2]]
    if (keep[a] && keep[b] && keep[c]) indices.push(a, b, c)
  }
  return dropSpecks({ positions: tree.positions, indices: Uint32Array.from(indices) }, 0.002)
}

export async function build(context) {
  // Intercostal and transversus thoracis muscles by concept too: the right-side
  // intercostal elements carry no English name in the index.
  const wallElements = new Set([
    ...context.elementsNamed(WALLS),
    ...context.elementsOf('FMA13354'),
    ...context.elementsOf('FMA9760'),
  ])
  const walls = [
    ...[...wallElements].sort().map((id) => context.geometryOf(id)),
    // The lung roots: main bronchi and pulmonary arteries stay outside the lobes.
    ...[RIGHT_MAIN_BRONCHUS, LEFT_MAIN_BRONCHUS, 'FJ2924', 'FJ3019'].map((token) =>
      context.geometryOf(token),
    ),
  ]

  const lobeStructures = []
  const treeMeshes = []
  const treeElements = []
  const lobes = []

  for (const { lobes: sideLobes } of SIDES) {
    for (const [slug, name, fma, token] of sideLobes) {
      const mesh = context.geometryOf(token)
      treeMeshes.push(mesh)
      treeElements.push(...context.elementsOf(token))
      lobes.push({ slug, name, fma, points: meshPoints(mesh) })
    }
  }

  const cagePoints = context
    .elementsNamed(CAGE)
    .flatMap((id) => meshPoints(context.geometryOf(id), 2))
  // The lowest the lung bases reach, at the back: the level of T11.
  const floorY = level(spinalColumn(context), 'T11').canal[1]
  const { grid, label: grown } = growLobes(lobes, walls, cagePoints, floorY)
  // Tidy each lung on its own (so the closing never bridges the mediastinum);
  // where the two tidied lungs would meet, the right one's voxel is kept.
  const right = tidyLung(grid, grown, [0, 1, 2])
  const left = tidyLung(grid, grown, [3, 4])
  const label = Int8Array.from(right, (value, at) => (value !== -1 ? value : left[at]))
  const tissue = new Float32Array(grid.total)
  const surfaces = [
    ...lungLobeSurfaces(grid, label, [0, 1, 2], tissue),
    ...lungLobeSurfaces(grid, label, [3, 4], tissue),
  ]
  lobes.forEach((lobe, index) => {
    const mesh = surfaces[index]
    if (mesh.indices.length === 0) throw new Error(`lungs: lobe ${lobe.slug} is empty.`)
    lobeStructures.push({
      slug: lobe.slug,
      name: lobe.name,
      fma: [lobe.fma],
      mesh,
      illustrative: true,
    })
  })

  // Trachea and carina: the carina is the ridge at the bifurcation, so the
  // trachea's lowest part is cut off as its own region.
  const trachea = context.geometryOf(TRACHEA)
  const tracheaBounds = meshBounds(trachea)
  const top = [
    (tracheaBounds.min[0] + tracheaBounds.max[0]) / 2,
    tracheaBounds.max[1],
    (tracheaBounds.min[2] + tracheaBounds.max[2]) / 2,
  ]
  const bottom = [top[0], tracheaBounds.min[1], top[2]]
  const height = tracheaBounds.max[1] - tracheaBounds.min[1]
  const [tracheaProper, carina] = partitionBySeeds(
    trachea,
    [top, bottom],
    [0, -(height * height) * 0.84],
  )

  return {
    slug: 'lungs',
    name: 'Lungs',
    system: 'respiratory',
    triangleBudget: 130_000,
    structures: [
      {
        slug: 'trachea',
        name: 'Trachea',
        fma: ['FMA7394'],
        mesh: tracheaProper,
        elements: [TRACHEA],
      },
      {
        slug: 'carina',
        name: 'Carina of the trachea',
        fma: ['FMA7465'],
        mesh: carina,
        elements: [TRACHEA],
      },
      {
        slug: 'right-main-bronchus',
        name: 'Right main bronchus',
        fma: ['FMA7395'],
        mesh: context.geometryOf(RIGHT_MAIN_BRONCHUS),
        elements: [RIGHT_MAIN_BRONCHUS],
      },
      {
        slug: 'left-main-bronchus',
        name: 'Left main bronchus',
        fma: ['FMA7396'],
        mesh: context.geometryOf(LEFT_MAIN_BRONCHUS),
        elements: [LEFT_MAIN_BRONCHUS],
      },
      ...lobeStructures,
      {
        slug: 'bronchial-tree',
        name: 'Bronchial tree (lobar and segmental bronchi)',
        fma: ['FMA26661', 'FMA26662'],
        mesh: clipTreeToLobes(grid, tissue, mergeMeshes(treeMeshes), [
          context.geometryOf(RIGHT_MAIN_BRONCHUS),
          context.geometryOf(LEFT_MAIN_BRONCHUS),
        ]),
        elements: [...new Set(treeElements)].sort(),
      },
    ],
  }
}

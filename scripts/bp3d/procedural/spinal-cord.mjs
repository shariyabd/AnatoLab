/**
 * `spinal-cord` — a procedural, clearly illustrative spinal cord (handover 19
 * D7: BodyParts3D 4.0 has no spinal cord, only the central canal of the
 * medulla). Own work, register row PRC-04.
 *
 * Placement is taken from BodyParts3D bone, not guessed: the vertebral canal
 * of every vertebra C1…L5 is found in that vertebra's own geometry (a midline
 * ray front to back crosses the vertebral body, then the canal, then the
 * lamina — the canal is the gap between the second and third crossing), and
 * the sacral canal is taken just in front of the sacrum's posterior surface.
 *
 * Proportions follow the adult cord: ~45 cm long, ending as the conus
 * medullaris at the L1/L2 disc; wider side to side than front to back; a
 * cervical enlargement (C4–T1 segments, ~13 mm wide) and a lumbar
 * enlargement (T11–T12 vertebral level); cord segments lie above their
 * vertebrae, so the cervical part ends at C7, the thoracic part at T9/T10,
 * the lumbar part at T12 and the sacral segments form the conus at L1.
 * 31 pairs of spinal nerves (8 cervical, 12 thoracic, 5 lumbar, 5 sacral,
 * 1 coccygeal) leave through their intervertebral or sacral foramina; the
 * lumbar and sacral roots first run down the canal as the cauda equina.
 */

import { boundsSize, meshBounds, mergeMeshes } from '../lib/geometry.mjs'
import { smoothCurve } from '../lib/procedural.mjs'
import { lerp, profiledTube, tubeThrough } from './core-systems-shapes.mjs'

export const VERTEBRAE = [
  ['C1', 'FJ3176'],
  ['C2', 'FJ3177'],
  ['C3', 'FJ3161'],
  ['C4', 'FJ3164'],
  ['C5', 'FJ3167'],
  ['C6', 'FJ3170'],
  ['C7', 'FJ3172'],
  ['T1', 'FJ3158'],
  ['T2', 'FJ3160'],
  ['T3', 'FJ3163'],
  ['T4', 'FJ3166'],
  ['T5', 'FJ3169'],
  ['T6', 'FJ3171'],
  ['T7', 'FJ3173'],
  ['T8', 'FJ3174'],
  ['T9', 'FJ3175'],
  ['T10', 'FJ3154'],
  ['T11', 'FJ3155'],
  ['T12', 'FJ3156'],
  ['L1', 'FJ3157'],
  ['L2', 'FJ3159'],
  ['L3', 'FJ3162'],
  ['L4', 'FJ3165'],
  ['L5', 'FJ3168'],
]
export const SACRUM = 'FJ3393'

/** z of every crossing of the vertical-plane line (x, y) with the mesh, front (+z) first. */
function crossings(mesh, x, y) {
  const p = mesh.positions
  const index = mesh.indices
  const zs = []
  for (let i = 0; i < index.length; i += 3) {
    const a = index[i] * 3
    const b = index[i + 1] * 3
    const c = index[i + 2] * 3
    const ax = p[a] - x
    const ay = p[a + 1] - y
    const bx = p[b] - x
    const by = p[b + 1] - y
    const cx = p[c] - x
    const cy = p[c + 1] - y
    const d1 = ax * by - ay * bx
    const d2 = bx * cy - by * cx
    const d3 = cx * ay - cy * ax
    if ((d1 > 0 && d2 > 0 && d3 > 0) || (d1 < 0 && d2 < 0 && d3 < 0)) {
      const w = d1 + d2 + d3
      zs.push((d2 * p[a + 2] + d3 * p[b + 2] + d1 * p[c + 2]) / w)
    }
  }
  return zs.sort((u, v) => v - u)
}

/**
 * Per vertebra: its box, and the centre of its vertebral canal.
 */
export function spinalColumn(context) {
  const levels = VERTEBRAE.map(([name, token]) => {
    const mesh = context.geometryOf(token)
    const bounds = meshBounds(mesh)
    const size = boundsSize(bounds)
    const cx = (bounds.min[0] + bounds.max[0]) / 2
    const found = []

    for (const v of [0.3, 0.4, 0.5, 0.6, 0.7]) {
      const y = bounds.min[1] + v * size[1]
      for (const dx of [0.002, -0.004, 0.008]) {
        const zs = crossings(mesh, cx + dx, y)
        if (zs.length < 4) continue
        const gap = zs[1] - zs[2]
        if (gap < 0.04 || gap > 0.22) continue
        found.push([cx, y, (zs[1] + zs[2]) / 2, gap])
        break
      }
    }

    if (found.length === 0) throw new Error(`spinal-cord: no vertebral canal found in ${name}.`)

    const mean = [0, 1, 2, 3].map(
      (axis) => found.reduce((sum, point) => sum + point[axis], 0) / found.length,
    )
    return {
      name,
      token,
      bounds,
      canal: [mean[0], bounds.min[1] + 0.5 * size[1], mean[2]],
      depth: mean[3],
    }
  })

  // A light median smoothing of z: one noisy vertebra should not kink the cord.
  const zs = levels.map((level) => level.canal[2])
  levels.forEach((level, i) => {
    const window = zs.slice(Math.max(0, i - 1), i + 2).sort((a, b) => a - b)
    level.canal[2] = window[Math.floor(window.length / 2)]
  })

  const sacrum = context.geometryOf(SACRUM)
  const sacrumBounds = meshBounds(sacrum)
  const sacrumSize = boundsSize(sacrumBounds)
  const sacralCanal = []
  for (const v of [0.72, 0.6, 0.48, 0.36, 0.24, 0.12]) {
    const y = sacrumBounds.min[1] + v * sacrumSize[1]
    const zs = crossings(sacrum, 0.002, y)
    if (zs.length < 2) continue
    const front = zs[0]
    const back = zs[zs.length - 1]
    sacralCanal.push({
      v,
      point: [0, y, back + Math.min(0.045, (front - back) * 0.4)],
      front,
      back,
    })
  }

  return { levels, sacrum: { bounds: sacrumBounds, canal: sacralCanal } }
}

export const level = (column, name) => column.levels.find((entry) => entry.name === name)
export const top = (entry) => entry.bounds.max[1]
export const bottom = (entry) => entry.bounds.min[1]

/**
 * The intervertebral foramen a spinal nerve leaves through, on one side
 * (sign +1 = patient's left): lateral to the canal, a little in front of it.
 */
export function foramen(column, nerve, sign) {
  const group = nerveGroup(nerve)
  const n = Number(nerve.slice(group.length))
  let y
  let z
  let half

  if (group === 'C') {
    // C1–C7 leave above their vertebra; C8 below C7.
    const entry = n <= 7 ? level(column, `C${n}`) : level(column, 'C7')
    y = n <= 7 ? top(entry) - 0.008 : bottom(entry) + 0.005
    z = entry.canal[2] + 0.02
    half = 0.07
  } else if (group === 'T' || group === 'L') {
    const entry = level(column, `${group}${n}`)
    y = bottom(entry) + 0.012
    z = entry.canal[2] + 0.025
    half = group === 'T' ? 0.068 : 0.085
  } else {
    // Sacral foramina (anterior) S1–S4, S5 and Co1 at the sacral hiatus.
    const canal = column.sacrum.canal
    const index = Math.min(n - 1, canal.length - 1)
    const entry = canal[group === 'S' ? index : canal.length - 1]
    y = entry.point[1] - (group === 'Co' ? 0.03 : 0)
    z = entry.front - 0.01
    half = group === 'S' ? 0.085 - n * 0.008 : 0.03
  }

  return [sign * half, y, z]
}

/** 'C' | 'T' | 'L' | 'S' | 'Co' */
export const nerveGroup = (nerve) => (nerve.startsWith('Co') ? 'Co' : nerve[0])

export const NERVES = [
  ...Array.from({ length: 8 }, (_, i) => `C${i + 1}`),
  ...Array.from({ length: 12 }, (_, i) => `T${i + 1}`),
  ...Array.from({ length: 5 }, (_, i) => `L${i + 1}`),
  ...Array.from({ length: 5 }, (_, i) => `S${i + 1}`),
  'Co1',
]

/** The cord's centreline, foramen magnum → L1/L2, densely sampled. */
export function cordCentreline(column) {
  const c1 = level(column, 'C1')
  const points = [
    [c1.canal[0], top(c1) + 0.045, c1.canal[2] + 0.01],
    ...column.levels.filter((entry) => entry.name !== 'L5').map((entry) => entry.canal),
  ]
  return smoothCurve(points, 0.006)
}

export async function build(context) {
  const column = spinalColumn(context)
  const levelY = (name, where = 'mid') => {
    const entry = level(column, name)
    return where === 'top' ? top(entry) : where === 'bottom' ? bottom(entry) : entry.canal[1]
  }

  // Cord landmarks along its length (atlas y).
  const yTop = top(level(column, 'C1')) + 0.045
  const yCervical = levelY('C7', 'bottom')
  const yThoracic = (levelY('T9', 'bottom') + levelY('T10', 'top')) / 2
  const yLumbar = levelY('T12')
  const yConus = levelY('L1', 'bottom') - 0.01

  const centre = cordCentreline(column).filter((point) => point[1] >= yConus)

  /** Half-depth (front to back) and width ratio of the cord at height y. */
  const profile = [
    [yTop, 0.026, 1.25],
    [levelY('C2'), 0.024, 1.3],
    [levelY('C4'), 0.024, 1.5],
    [levelY('C6'), 0.025, 1.6],
    [levelY('T1'), 0.021, 1.45],
    [levelY('T4'), 0.018, 1.25],
    [levelY('T9'), 0.018, 1.2],
    [levelY('T11'), 0.022, 1.2],
    [levelY('T12'), 0.022, 1.15],
    [levelY('L1', 'top'), 0.016, 1.05],
    [yConus + 0.02, 0.006, 1],
    [yConus, 0.002, 1],
  ]
  const sample = (y, column_) => {
    for (let i = 0; i < profile.length - 1; i++) {
      const [y0, r0, a0] = profile[i]
      const [y1, r1, a1] = profile[i + 1]
      if (y <= y0 && y >= y1) {
        const t = (y0 - y) / (y0 - y1 || 1)
        return column_ === 1 ? r0 + (r1 - r0) * t : a0 + (a1 - a0) * t
      }
    }
    return y > profile[0][0] ? profile[0][column_] : profile[profile.length - 1][column_]
  }

  // The width ratio varies along the cord, so each part is swept with the
  // mean ratio of its own range (the ranges are short enough for it not to show).
  const part = (from, to, overlap = 0.004) => {
    const points = centre.filter((point) => point[1] <= from + overlap && point[1] >= to - overlap)
    const meanAspect =
      points.reduce((sum, point) => sum + sample(point[1], 2), 0) / Math.max(points.length, 1)
    return profiledTube(points, (_, point) => sample(point[1], 1), {
      segments: 20,
      aspect: meanAspect,
      wide: [1, 0, 0],
    })
  }

  const cervical = part(yTop, yCervical)
  const thoracic = part(yCervical, yThoracic)
  const lumbar = part(yThoracic, yLumbar)
  const conus = part(yLumbar, yConus, 0.002)

  // Filum terminale: conus tip → down the lumbar and sacral canal → coccyx.
  const conusTip = centre[centre.length - 1]
  const filumPoints = [
    conusTip,
    level(column, 'L2').canal,
    level(column, 'L3').canal,
    level(column, 'L4').canal,
    level(column, 'L5').canal,
    ...column.sacrum.canal.map((entry) => entry.point),
  ]
  const filum = tubeThrough(filumPoints, 0.0035, { segments: 8, step: 0.01 })

  // Spinal nerves and cauda equina.
  const cordPointAt = (y) => {
    let best = centre[0]
    for (const point of centre) if (Math.abs(point[1] - y) < Math.abs(best[1] - y)) best = point
    return best
  }
  const origin = (nerve) => {
    const group = nerveGroup(nerve)
    const n = Number(nerve.slice(group.length))
    if (group === 'C') return lerp([0, yTop - 0.02, 0], [0, yCervical, 0], (n - 1) / 8)[1]
    if (group === 'T') return yCervical - ((yCervical - yThoracic) * (n - 0.5)) / 12
    if (group === 'L') return yThoracic - ((yThoracic - yLumbar) * (n - 0.5)) / 5
    if (group === 'S') return yLumbar - ((yLumbar - yConus) * (n - 0.5)) / 6
    return yConus + 0.004
  }

  const nerveMeshes = []
  const caudaMeshes = []

  for (const nerve of NERVES) {
    const group = nerveGroup(nerve)
    const n = Number(nerve.slice(group.length))
    const descending = group === 'L' || group === 'S' || group === 'Co'

    for (const sign of [1, -1]) {
      const exit = foramen(column, nerve, sign)
      const oy = origin(nerve)
      const cord = cordPointAt(oy)
      const surface = sample(oy, 1) * sample(oy, 2)
      const start = [cord[0] + sign * surface * 0.85, oy, cord[2]]
      const radius =
        group === 'C' && n >= 5 ? 0.0075 : group === 'L' || group === 'S' ? 0.0075 : 0.006

      // Beyond the foramen: out and forward, then turning down.
      // Beyond the foramen: the spinal nerve trunk and the start of its
      // ventral ramus — out and forward, then following the body wall down.
      const path = {
        C: [
          [0.05, -0.025, 0.03],
          [0.12, -0.07, 0.06],
          [0.19, -0.13, 0.07],
        ],
        T: [
          [0.05, -0.02, -0.01],
          [0.12, -0.045, -0.01],
          [0.2, -0.075, 0.03],
        ],
        L: [
          [0.05, -0.04, 0.04],
          [0.1, -0.1, 0.07],
          [0.14, -0.2, 0.1],
        ],
        S: [
          [0.05, -0.03, 0.02],
          [0.1, -0.07, 0.01],
          [0.14, -0.14, 0],
        ],
        Co: [
          [0.03, -0.03, 0.01],
          [0.06, -0.06, 0.01],
        ],
      }[group]
      const outward = path.map(([dx, dy, dz]) => [exit[0] + sign * dx, exit[1] + dy, exit[2] + dz])

      if (descending) {
        // Cauda equina: down the canal beside the filum, to just above the foramen.
        const lateral = sign * (0.01 + ((n + (group === 'S' ? 5 : 0)) % 6) * 0.004)
        const canalAtExit =
          group === 'L'
            ? level(column, `L${n}`).canal
            : column.sacrum.canal[
                group === 'Co'
                  ? column.sacrum.canal.length - 1
                  : Math.min(n - 1, column.sacrum.canal.length - 1)
              ].point
        const above = [lateral, exit[1] + 0.03, canalAtExit[2]]
        const mid = [lateral * 0.8, (start[1] + above[1]) / 2, (cord[2] + canalAtExit[2]) / 2]
        caudaMeshes.push(
          tubeThrough([start, mid, above], radius * 0.7, { segments: 6, step: 0.015 }),
        )
        nerveMeshes.push(
          tubeThrough([above, exit, ...outward], radius, { segments: 8, step: 0.01 }),
        )
      } else {
        nerveMeshes.push(
          tubeThrough([start, exit, ...outward], radius, { segments: 8, step: 0.008 }),
        )
      }
    }
  }

  const illustrative = true
  return {
    slug: 'spinal-cord',
    name: 'Spinal cord',
    system: 'nervous',
    triangleBudget: 90_000,
    structures: [
      {
        slug: 'cervical-part',
        name: 'Cervical part (with the cervical enlargement)',
        fma: ['FMA71166', 'FMA74893'],
        mesh: cervical,
        illustrative,
      },
      {
        slug: 'thoracic-part',
        name: 'Thoracic part',
        fma: ['FMA71167'],
        mesh: thoracic,
        illustrative,
      },
      {
        slug: 'lumbar-part',
        name: 'Lumbar part (with the lumbar enlargement)',
        fma: ['FMA71168', 'FMA74895'],
        mesh: lumbar,
        illustrative,
      },
      {
        slug: 'conus-medullaris',
        name: 'Conus medullaris',
        fma: ['FMA74897'],
        mesh: conus,
        illustrative,
      },
      {
        slug: 'cauda-equina',
        name: 'Cauda equina',
        fma: ['FMA52590'],
        mesh: mergeMeshes(caudaMeshes),
        illustrative,
      },
      {
        slug: 'filum-terminale',
        name: 'Filum terminale',
        fma: ['FMA83977'],
        mesh: filum,
        illustrative,
      },
      {
        slug: 'spinal-nerves',
        name: 'Spinal nerves (31 pairs)',
        fma: ['FMA5858'],
        mesh: mergeMeshes(nerveMeshes),
        illustrative,
      },
    ],
  }
}

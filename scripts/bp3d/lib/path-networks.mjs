/**
 * The Living Body flow networks — handover 19 contract C1, `paths`.
 *
 * Each key is a **network**: an ordered list of polylines in atlas space, in
 * flow direction. The first polyline (`id: "main"`) is the key's principal
 * route and is also what `manifest.paths[key]` carries, so a consumer that
 * wants one line per key reads `paths` unchanged; `manifest.pathNetworks[key]`
 * adds the branches (the other leg, both arms, the carotids, the second lung…).
 *
 * A branch that leaves another polyline (`join.start`) begins exactly on a
 * point of it; one that drains into another (`join.end`) ends exactly on a
 * point of it. So a particle can hop between polylines at a shared point.
 *
 * Segments, in flow order:
 *
 *   { vessel: token, end?: spec }   centreline of a tube (lib/paths.mjs), from
 *                                   the end nearest where the line has got to
 *   { chain: [token, …], finish? } loose tube pieces (the small intestine's 55),
 *                                   ordered by lib/paths.mjs orderPieces — tokens
 *                                   give the anatomical order, `finish` the exit
 *   { point: spec }                 one waypoint
 *   { nerve: slug }                 the waypoints of a nerves-layer tube
 *                                   (map/layers.json), so impulses run inside it
 *
 * Point specs are those of lib/procedural.mjs, plus
 *   { centroid: token }             area-weighted centre of a concept/element
 *   { structure: node }             centre of a shipped organ structure
 *                                   (e.g. "stomach__body"), read from its GLB
 *
 * Every point is checked to lie inside the skin before the network is kept.
 */

import { boundsSize, meshBounds, surfaceCentroid, weldMesh, mergeMeshes } from './geometry.mjs'
import {
  appendSegment,
  createInsideTest,
  geodesicCentreline,
  nearestOnPolylines,
  nearestVertexIndex,
  orderPieces,
  resample,
  smoothPolyline,
} from './paths.mjs'
import { createPointResolver } from './procedural.mjs'

/** Particle spacing along every polyline, atlas units (≈ 5 mm). */
export const PATH_SPACING = 0.03

const LV = { centroid: 'FJ2422' }
const RV = { centroid: 'FJ2423' }
const RA = { centroid: 'FJ2424' }
const LA = { centroid: 'FJ2425' }
const OROPHARYNX = { mean: [{ centroid: 'FJ2742' }, { centroid: 'FJ2754' }], offset: [0, 0, 0.02] }
const MOUTH = [
  { point: { at: 'FJ2814', u: [0.5, 0.5, 0.35] } },
  { point: { at: 'FJ2761', u: [0.5, 1, 0.65], offset: [0, 0.012, 0] } },
  { point: { at: 'FJ2761', u: [0.5, 1, 0.25], offset: [0, 0.01, 0] } },
]

export const NETWORKS = {
  systemicArterial: [
    {
      id: 'main',
      name: 'Left ventricle → aorta → left leg',
      segments: [
        { point: LV },
        {
          point: { mean: [{ centroid: 'FJ2426' }, { centroid: 'FJ2431' }, { centroid: 'FJ2435' }] },
        },
        { vessel: 'FJ3413' },
        { vessel: 'FJ3411' },
        { vessel: 'FJ1931' },
        { vessel: 'FJ1932' },
        { vessel: 'FJ3464' },
        { vessel: 'FJ3466' },
        { vessel: 'FJ2074' },
        { vessel: 'FJ2086', end: { at: 'FJ2086', u: [0.5, 0, 0.5] } },
        { vessel: 'FJ2087', end: { at: 'FJ2087', u: [0.5, 0, 0.5] } },
      ],
    },
    {
      id: 'right-leg',
      name: 'Aortic bifurcation → right leg',
      join: { start: 'main' },
      segments: [
        { vessel: 'FJ3565' },
        { vessel: 'FJ3567' },
        { vessel: 'FJ2143' },
        { vessel: 'FJ2170', end: { at: 'FJ2170', u: [0.5, 0, 0.5] } },
        { vessel: 'FJ2172', end: { at: 'FJ2172', u: [0.5, 0, 0.5] } },
      ],
    },
    {
      id: 'right-carotid',
      name: 'Brachiocephalic trunk → right carotid → brain',
      join: { start: 'main' },
      segments: [{ vessel: 'FJ3417' }, { vessel: 'FJ3564' }, { vessel: 'FJ1682' }],
    },
    {
      id: 'left-carotid',
      name: 'Aortic arch → left carotid → brain',
      join: { start: 'main' },
      segments: [{ vessel: 'FJ3483' }, { vessel: 'FJ1682M' }],
    },
    {
      id: 'right-arm',
      name: 'Right subclavian → right arm',
      join: { start: 'right-carotid' },
      segments: [
        { vessel: 'FJ3579' },
        { vessel: 'FJ2268' },
        { vessel: 'FJ2271' },
        { vessel: 'FJ2294', end: { at: 'FJ2294', u: [0.5, 0, 0.5] } },
      ],
    },
    {
      id: 'left-arm',
      name: 'Left subclavian → left arm',
      join: { start: 'main' },
      segments: [
        { vessel: 'FJ3479' },
        { vessel: 'FJ2216' },
        { vessel: 'FJ2219' },
        { vessel: 'FJ2242', end: { at: 'FJ2242', u: [0.5, 0, 0.5] } },
      ],
    },
    {
      id: 'left-renal',
      name: 'Left renal artery → left kidney',
      join: { start: 'main' },
      segments: [{ vessel: 'FJ3476' }, { point: { at: 'FJ3145', u: [0.55, 0.5, 0.5] } }],
    },
    {
      id: 'right-renal',
      name: 'Right renal artery → right kidney',
      join: { start: 'main' },
      segments: [{ vessel: 'FJ3576' }, { point: { at: 'FJ3147', u: [0.45, 0.5, 0.5] } }],
    },
  ],

  systemicVenous: [
    {
      id: 'main',
      name: 'Left leg → inferior vena cava → right atrium',
      segments: [
        { point: { at: 'FJ2118', u: [0.5, 0.02, 0.5] } },
        { vessel: 'FJ2118' },
        { vessel: 'FJ2117' },
        { vessel: 'FJ2102' },
        { vessel: 'FJ3484' },
        { vessel: 'FJ3465' },
        { vessel: 'FJ3659' },
        { vessel: 'FJ3441' },
        { point: RA },
      ],
    },
    {
      id: 'right-leg',
      name: 'Right leg → inferior vena cava',
      join: { end: 'main' },
      segments: [
        { point: { at: 'FJ2173', u: [0.5, 0.02, 0.5] } },
        { vessel: 'FJ2173' },
        { vessel: 'FJ2171' },
        { vessel: 'FJ2144' },
        { vessel: 'FJ3568' },
        { vessel: 'FJ3566' },
      ],
    },
    {
      id: 'head-left',
      name: 'Left jugular → superior vena cava → right atrium',
      segments: [
        { point: { at: 'FJ3485', u: [0.5, 1, 0.5] } },
        { vessel: 'FJ3485' },
        { vessel: 'FJ3482' },
        { vessel: 'FJ3645' },
        { point: RA },
      ],
    },
    {
      id: 'head-right',
      name: 'Right jugular → superior vena cava',
      join: { end: 'head-left' },
      segments: [
        { point: { at: 'FJ3585', u: [0.5, 1, 0.5] } },
        { vessel: 'FJ3585' },
        { vessel: 'FJ3583' },
      ],
    },
    {
      id: 'left-arm',
      name: 'Left arm → subclavian vein',
      join: { end: 'head-left' },
      segments: [
        { point: { along: 'FJ2218', t: 0 } },
        { vessel: 'FJ2218', end: { at: 'FJ2218', u: [0.2, 1, 0.5] } },
        { vessel: 'FJ2217' },
        { vessel: 'FJ3486' },
      ],
    },
    {
      id: 'right-arm',
      name: 'Right arm → subclavian vein',
      join: { end: 'head-right' },
      segments: [
        { point: { along: 'FJ2270', t: 0 } },
        { vessel: 'FJ2270', end: { at: 'FJ2270', u: [0.8, 1, 0.5] } },
        { vessel: 'FJ2269' },
        { vessel: 'FJ3587' },
      ],
    },
    {
      id: 'left-renal',
      name: 'Left kidney → renal vein → inferior vena cava',
      join: { end: 'main' },
      segments: [{ point: { at: 'FJ3145', u: [0.55, 0.5, 0.5] } }, { vessel: 'FJ3477' }],
    },
    {
      id: 'right-renal',
      name: 'Right kidney → renal vein → inferior vena cava',
      join: { end: 'main' },
      segments: [{ point: { at: 'FJ3147', u: [0.45, 0.5, 0.5] } }, { vessel: 'FJ3577' }],
    },
    {
      id: 'hepatic-portal',
      name: 'Gut → portal vein → liver → hepatic vein',
      join: { end: 'main' },
      segments: [
        { point: { at: 'FJ3082', u: [0.5, 0, 0.5] } },
        { vessel: 'FJ3082' },
        { point: { structure: 'liver__right-lobe' } },
        { point: { at: 'FJ2414', u: [0.4, 0.3, 0.6] } },
        { vessel: 'FJ2414', end: { at: 'FJ2414', u: [0.9, 1, 0.1] } },
      ],
    },
  ],

  pulmonary: [
    {
      id: 'main',
      name: 'Right ventricle → left lung → left atrium',
      segments: [
        { point: RV },
        { vessel: 'FJ2966' },
        { vessel: 'FJ2924', end: { centroid: 'FJ2445' } },
        { point: { centroid: 'FJ2445' } },
        { point: { centroid: 'FJ2442' } },
        { point: { centroid: 'FJ2955' } },
        { point: LA },
      ],
    },
    {
      id: 'left-upper-lobe',
      name: 'Left upper lobe loop',
      join: { start: 'main' },
      segments: [
        { point: { centroid: 'FJ2443' } },
        { point: { centroid: 'FJ2444' } },
        { point: { centroid: 'FJ2925' } },
        { point: LA },
      ],
    },
    {
      id: 'right-lung',
      name: 'Pulmonary trunk → right lung → left atrium',
      join: { start: 'main' },
      segments: [
        { vessel: 'FJ3019', end: { centroid: 'FJ2455' } },
        { point: { centroid: 'FJ2455' } },
        { point: { centroid: 'FJ2452' } },
        { point: { centroid: 'FJ3040' } },
        { point: LA },
      ],
    },
    {
      id: 'right-upper-lobe',
      name: 'Right upper lobe loop',
      join: { start: 'right-lung' },
      segments: [
        { point: { centroid: 'FJ2453' } },
        { point: { centroid: 'FJ2454' } },
        { point: { centroid: 'FJ3020' } },
        { point: LA },
      ],
    },
  ],

  airway: [
    {
      id: 'main',
      name: 'Nose → larynx → trachea → left lung',
      segments: [
        { point: { mean: [{ centroid: 'FJ2554' }, { centroid: 'FJ2555' }] } },
        { point: { mean: [{ centroid: 'FJ3263' }, { centroid: 'FJ3369' }], offset: [0, 0.02, 0] } },
        { point: { at: 'FJ3395', u: [0.5, 0.35, 0.02] } },
        { point: OROPHARYNX },
        { point: { at: 'FJ2770', u: [0.5, 0.6, 0.1], offset: [0, 0, -0.02] } },
        { point: { at: 'FJ2808', u: [0.5, 0.45, 0.45] } },
        { point: { at: 'FJ2440', u: [0.5, 0.5, 0.5] } },
        { vessel: 'FJ2541' },
        { vessel: 'FJ2450', end: { centroid: 'FJ2445' } },
        { point: { centroid: 'FJ2445' } },
      ],
    },
    {
      id: 'mouth',
      name: 'Mouth → pharynx',
      join: { end: 'main' },
      segments: MOUTH,
    },
    {
      id: 'right-lung',
      name: 'Carina → right main bronchus → right lung',
      join: { start: 'main' },
      segments: [
        { vessel: 'FJ2539', end: { centroid: 'FJ2455' } },
        { point: { centroid: 'FJ2455' } },
      ],
    },
    {
      id: 'left-upper-lobe',
      name: 'Left main bronchus → left upper lobe',
      join: { start: 'main' },
      segments: [{ point: { centroid: 'FJ2443' } }, { point: { centroid: 'FJ2444' } }],
    },
    {
      id: 'right-upper-lobe',
      name: 'Right main bronchus → right upper lobe',
      join: { start: 'right-lung' },
      segments: [{ point: { centroid: 'FJ2453' } }, { point: { centroid: 'FJ2454' } }],
    },
  ],

  digestive: [
    {
      id: 'main',
      name: 'Mouth → oesophagus → stomach → intestines → rectum',
      segments: [
        ...MOUTH,
        { point: OROPHARYNX },
        { point: { at: 'FJ2808', u: [0.5, 0.5, 0], offset: [0, 0, -0.05] } },
        { vessel: 'FJ2563' },
        { point: { structure: 'stomach__cardia' } },
        { point: { structure: 'stomach__body' } },
        { point: { structure: 'stomach__pyloric-antrum' } },
        { point: { structure: 'stomach__pyloric-canal' } },
        { point: { structure: 'stomach__pylorus' } },
        { vessel: 'FJ2573' },
        {
          chain: ['FMA16981', 'FMA16982', 'FMA16983', 'FMA14964', 'FMA14965', 'FMA14966', 'FJ2599'],
          finish: { at: 'FJ2566', u: [0.8, 0.1, 0.5] },
        },
        { vessel: 'FJ2566', end: { at: 'FJ2566', u: [0.6, 1, 0.6] } },
        { vessel: 'FJ2572' },
        { vessel: 'FJ2567', end: { at: 'FJ2567', u: [0.3, 0, 0.3] } },
        { vessel: 'FJ2571', end: { at: 'FJ2571', u: [0.5, 0, 0.5] } },
      ],
    },
  ],

  spinal: [
    {
      id: 'main',
      name: 'Right motor cortex → brainstem → spinal cord → left sciatic nerve',
      segments: [
        { point: { centroid: 'FJ1801' } },
        { point: { centroid: 'FJ1751' } },
        { point: { centroid: 'FJ1817' } },
        { point: { centroid: 'FJ1822' } },
        { point: { centroid: 'FJ1831' } },
        { nerve: 'spinal-cord' },
        { point: { canal: 'FJ3168', v: 0.5 } },
        { nerve: 'sciatic-nerve-left' },
        { nerve: 'tibial-nerve-left' },
      ],
    },
    {
      id: 'left-motor-cortex',
      name: 'Left motor cortex → brainstem',
      join: { end: 'main' },
      segments: [
        { point: { centroid: 'FJ1800' } },
        { point: { centroid: 'FJ1750' } },
        { point: { centroid: 'FJ1770' } },
        { point: { centroid: 'FJ1775' } },
        { point: { centroid: 'FJ1769' } },
      ],
    },
    {
      id: 'right-leg',
      name: 'Right sciatic and tibial nerves',
      join: { start: 'main' },
      segments: [{ nerve: 'sciatic-nerve-right' }, { nerve: 'tibial-nerve-right' }],
    },
    {
      id: 'left-arm',
      name: 'Left median nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'median-nerve-left' }],
    },
    {
      id: 'right-arm',
      name: 'Right median nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'median-nerve-right' }],
    },
    {
      id: 'left-femoral',
      name: 'Left femoral nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'femoral-nerve-left' }],
    },
    {
      id: 'right-femoral',
      name: 'Right femoral nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'femoral-nerve-right' }],
    },
    {
      id: 'left-vagus',
      name: 'Left vagus nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'vagus-nerve-left' }],
    },
    {
      id: 'right-vagus',
      name: 'Right vagus nerve',
      join: { start: 'main' },
      segments: [{ nerve: 'vagus-nerve-right' }],
    },
  ],

  urinary: [
    {
      id: 'main',
      name: 'Left kidney → ureter → bladder → urethra',
      segments: [
        { point: { at: 'FJ3145', u: [0.8, 0.5, 0.45] } },
        { point: { at: 'FJ3145', u: [0.3, 0.45, 0.6] } },
        { vessel: 'FJ3144' },
        { point: { centroid: 'FJ3149' } },
        { vessel: 'FJ3148' },
      ],
    },
    {
      id: 'right-kidney',
      name: 'Right kidney → ureter → bladder',
      join: { end: 'main' },
      segments: [
        { point: { at: 'FJ3147', u: [0.2, 0.5, 0.45] } },
        { point: { at: 'FJ3147', u: [0.7, 0.45, 0.6] } },
        { vessel: 'FJ3146' },
        { point: { centroid: 'FJ3149' } },
      ],
    },
  ],
}

/**
 * @param {object} context
 *   geometryOf(token) → atlas mesh (merged, welded) · structureCentre(node) → atlas point
 *   nerveItems: the nerves layer's procedural items · insideBody(point) → boolean
 */
export function buildPathNetworks(context, networks = NETWORKS) {
  const { geometryOf, structureCentre, nerveItems, insideBody } = context
  const baseResolve = createPointResolver(geometryOf)
  const centroids = new Map()

  const resolvePoint = (spec) => {
    if (Array.isArray(spec)) return [...spec]
    let point
    if (spec.centroid) {
      if (!centroids.has(spec.centroid))
        centroids.set(spec.centroid, surfaceCentroid(geometryOf(spec.centroid)))
      point = centroids.get(spec.centroid)
    } else if (spec.structure) {
      point = structureCentre(spec.structure)
    } else if (spec.mean) {
      const points = spec.mean.map(resolvePoint)
      point = [0, 1, 2].map((axis) => points.reduce((sum, p) => sum + p[axis], 0) / points.length)
    } else {
      return baseResolve(spec)
    }
    return spec.offset ? point.map((value, axis) => value + spec.offset[axis]) : [...point]
  }

  const nervePoints = (slug) => {
    for (const item of nerveItems) {
      if (item.slug === slug) return item.points.map(resolvePoint)
      if (item.mirror === slug) return item.points.map(resolvePoint).map(([x, y, z]) => [-x, y, z])
    }
    throw new Error(`No nerves-layer item "${slug}".`)
  }

  const vesselFrom = (token, from, end) => {
    const mesh = geometryOf(token)
    if (mesh.positions.length === 0) throw new Error(`"${token}" has no geometry.`)
    const size = Math.max(...boundsSize(meshBounds(mesh)))
    const step = Math.min(0.04, Math.max(0.012, size / 12))
    return geodesicCentreline(mesh, from, { step, end: end ? resolvePoint(end) : null })
  }

  const result = {}
  const problems = []

  for (const [key, definitions] of Object.entries(networks)) {
    const built = new Map()

    for (const definition of definitions) {
      let line = []
      const label = `${key}/${definition.id}`
      const parents = definition.join?.start ? [built.get(definition.join.start)] : []
      if (definition.join?.start && !parents[0]) throw new Error(`${label}: unknown parent.`)

      for (const segment of definition.segments) {
        if (segment.point) {
          const point = resolvePoint(segment.point)
          if (line.length === 0 && parents.length > 0) line.push(nearestOnPolylines(parents, point))
          line = appendSegment(line, [point])
        } else if (segment.nerve) {
          const points = nervePoints(segment.nerve)
          if (line.length === 0 && parents.length > 0)
            line.push(nearestOnPolylines(parents, points[0]))
          line = appendSegment(line, points)
        } else if (segment.vessel) {
          let from = line[line.length - 1]
          if (from === undefined) {
            if (parents.length === 0) throw new Error(`${label}: a vessel cannot open a line.`)
            // Leave the parent where it comes closest to this vessel.
            const mesh = geometryOf(segment.vessel)
            let best = Infinity
            for (const candidate of parents[0]) {
              const v = nearestVertexIndex(mesh, candidate)
              const d = Math.hypot(
                mesh.positions[v * 3] - candidate[0],
                mesh.positions[v * 3 + 1] - candidate[1],
                mesh.positions[v * 3 + 2] - candidate[2],
              )
              if (d < best) {
                best = d
                from = candidate
              }
            }
            line.push(from)
          }
          line = appendSegment(line, vesselFrom(segment.vessel, from, segment.end))
        } else if (segment.chain) {
          // Loose pieces: find each piece's two ends, order them, then follow each.
          const pieces = []
          segment.chain.forEach((token, group) => {
            for (const id of [...context.expand(token)].sort()) {
              if (pieces.some((piece) => piece.id === id)) continue
              const mesh = geometryOf(id)
              const out = geodesicCentreline(mesh, surfaceCentroid(mesh), { step: 0.02 })
              const back = geodesicCentreline(mesh, out[out.length - 1], { step: 0.02 })
              pieces.push({ id, group, ends: [back[0], back[back.length - 1]] })
            }
          })
          const finish = segment.finish
            ? resolvePoint(segment.finish)
            : pieces[pieces.length - 1].ends[1]
          const order = orderPieces(pieces, line[line.length - 1], finish, {
            groupPenalty: segment.groupPenalty ?? 0.3,
          })
          let jumps = 0
          for (const { id, reversed } of order) {
            const piece = pieces.find((candidate) => candidate.id === id)
            const [from, to] = reversed ? [piece.ends[1], piece.ends[0]] : piece.ends
            const gap = Math.hypot(
              ...from.map((value, axis) => value - line[line.length - 1][axis]),
            )
            jumps += gap
            const mesh = geometryOf(id)
            const size = Math.max(...boundsSize(meshBounds(mesh)))
            line = appendSegment(
              line,
              geodesicCentreline(mesh, from, {
                step: Math.min(0.04, Math.max(0.012, size / 12)),
                end: to,
              }),
            )
          }
          context.log?.(
            `  ${label}: ${pieces.length} pieces joined across ${jumps.toFixed(2)} units of gaps`,
          )
        } else {
          throw new Error(`${label}: unreadable segment ${JSON.stringify(segment)}.`)
        }
      }

      let points = smoothPolyline(resample(line, PATH_SPACING / 2), 3, 2)
      points = resample(points, PATH_SPACING)

      if (definition.join?.end) {
        const target = built.get(definition.join.end)
        if (!target) throw new Error(`${label}: unknown join target.`)
        points.push(nearestOnPolylines([target], points[points.length - 1]))
      }
      if (parents.length > 0) points[0] = line[0]

      points = points.map((point) => point.map((value) => Number(value.toFixed(3))))
      const outside = points.filter((point) => !insideBody(point))
      if (outside.length > 0) {
        problems.push(
          `${label}: ${outside.length} of ${points.length} points outside the skin (first ${JSON.stringify(outside[0])})`,
        )
      }

      built.set(definition.id, points)
    }

    result[key] = definitions.map((definition) => ({
      id: definition.id,
      name: definition.name,
      ...(definition.join ? { join: definition.join } : {}),
      points: built.get(definition.id),
    }))
  }

  return { networks: result, problems }
}

/** Tokens → merged, welded atlas meshes, cached. `element(id)` → one element in atlas space. */
export function createGeometryOf(source, element) {
  const merged = new Map()
  return (token) => {
    if (!merged.has(token)) {
      const ids = [...source.expand(token)].sort()
      if (ids.length === 0) throw new Error(`"${token}" has no elements.`)
      merged.set(
        token,
        ids.length === 1 ? element(ids[0]) : weldMesh(mergeMeshes(ids.map((id) => element(id)))),
      )
    }
    return merged.get(token)
  }
}

export { createInsideTest }

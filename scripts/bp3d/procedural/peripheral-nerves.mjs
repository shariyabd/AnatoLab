/**
 * `peripheral-nerves` — the major nerves of the body as one whole-body
 * network, procedural and clearly illustrative (handover 19 D7: BodyParts3D
 * 4.0 segments no peripheral nerve outside the orbit). Own work, register PRC-04.
 *
 * Every nerve is routed through BodyParts3D landmarks — the intervertebral
 * foramina found in the vertebrae themselves (spinal-cord.mjs), the clavicle,
 * humerus, radius, ulna, hip bone, femur, tibia, fibula, heart, oesophagus,
 * diaphragm and stomach — so it lies where it belongs in this body. The limb
 * routes are the same point specs the body `nerves` layer uses
 * (scripts/bp3d/map/layers.json), so the organ and the layer agree; the
 * brachial plexus, the phrenic nerves and both vagus nerves are routed here.
 *
 * Each structure is the left and the right nerve together.
 */

import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { repoRoot } from '../../lib/config.mjs'
import { mergeMeshes } from '../lib/geometry.mjs'
import { lerp, mirrorX, taper, tubeThrough } from './core-systems-shapes.mjs'
import { foramen, level, spinalColumn } from './spinal-cord.mjs'

/** The limb nerve routes of the body nerves layer, by slug (left side). */
function layerRoutes() {
  const layers = JSON.parse(readFileSync(resolve(repoRoot, 'scripts/bp3d/map/layers.json'), 'utf8'))
  const nerves = layers.layers.find((layer) => layer.key === 'nerves')
  return Object.fromEntries((nerves?.procedural ?? []).map((item) => [item.slug, item]))
}

export async function build(context) {
  const point = context.resolvePoint
  const column = spinalColumn(context)
  const routes = layerRoutes()
  const route = (slug) => {
    const item = routes[slug]
    if (!item) throw new Error(`peripheral-nerves: the nerves layer has no "${slug}" route.`)
    return item
  }

  /** Both sides of a route given as left-side atlas points. */
  const pair = (leftPoints, radius, segments = 10) => {
    const left = tubeThrough(leftPoints, radius, { segments, step: 0.01 })
    const right = tubeThrough(leftPoints.map(mirrorX), radius, { segments, step: 0.01 })
    return mergeMeshes([left, right])
  }
  const widen = (radius, factor) =>
    Array.isArray(radius) ? taper(radius[0] * factor, radius[1] * factor) : radius * factor

  // --- Brachial plexus: roots C5–T1 → the point below the clavicle where the
  // limb routes begin → the axilla at the head of the humerus.
  const armStart = point(route('median-nerve-left').points[1])
  const axilla = point(route('median-nerve-left').points[2])
  const plexusRoots = ['C5', 'C6', 'C7', 'C8', 'T1'].map((nerve, index) => {
    const exit = foramen(column, nerve, 1)
    const trunk = lerp(exit, armStart, 0.45)
    trunk[1] += (2 - index) * 0.012
    return [exit, trunk, armStart, lerp(armStart, axilla, 0.5), axilla]
  })
  const brachialPlexus = mergeMeshes(
    plexusRoots.map((points) => pair(points, taper(0.011, 0.016), 8)),
  )

  // --- Arm nerves: the layer routes from the clavicle onward (the plexus
  // replaces their first, spinal, point).
  const limb = (slug, factor = 1.25, from = 1) => {
    const item = route(slug)
    const points = item.points.slice(from).map(point)
    return pair(points, widen(item.radius, factor))
  }
  const median = limb('median-nerve-left')
  const ulnar = limb('ulnar-nerve-left')
  const radial = limb('radial-nerve-left')

  // --- Lower limb. Femoral: from the L2–L4 foramina (lumbar plexus).
  const femoralItem = route('femoral-nerve-left')
  const lumbarRoots = ['L2', 'L3', 'L4'].map((nerve) => foramen(column, nerve, 1))
  const femoralPoints = [
    lumbarRoots.reduce((sum, p) => sum.map((value, axis) => value + p[axis] / 3), [0, 0, 0]),
    ...femoralItem.points.slice(1).map(point),
  ]
  femoralPoints[0][0] += 0.04
  femoralPoints[0][2] += 0.05
  const femoral = pair(femoralPoints, taper(0.022, 0.014))

  // The sciatic starts at the sacrum; tibial and common fibular begin where
  // it divides above the knee — all three keep their whole route.
  const sciatic = limb('sciatic-nerve-left', 1.5, 0)
  const tibial = limb('tibial-nerve-left', 1.2, 0)
  const fibular = limb('common-fibular-nerve-left', 1.2, 0)

  // --- Phrenic nerves: C3–C5 → down the front of the neck → over the
  // pericardium (left) / along the superior vena cava and right atrium
  // (right) → the dome of the diaphragm they supply.
  const c4 = level(column, 'C4')
  const c7 = level(column, 'C7')
  const neck = (sign, entry, dx, dz) => [sign * dx, entry.canal[1], entry.canal[2] + dz]
  const leftPhrenic = [
    foramen(column, 'C4', 1),
    neck(1, c4, 0.1, 0.16),
    neck(1, c7, 0.11, 0.24),
    point({ at: 'FJ3411', u: [1, 0.5, 0.6], offset: [0.04, 0, 0] }),
    point({ at: 'FJ2428', u: [1, 0.65, 0.55], offset: [0.02, 0, 0] }),
    point({ at: 'FJ2428', u: [0.95, 0.15, 0.6], offset: [0.02, -0.02, 0] }),
    point({ at: 'FJ3131', u: [0.78, 0.9, 0.62] }),
  ]
  const rightPhrenic = [
    foramen(column, 'C4', -1),
    neck(-1, c4, 0.1, 0.16),
    neck(-1, c7, 0.11, 0.24),
    point({ at: 'FJ3645', u: [0, 0.6, 0.5], offset: [-0.02, 0, 0] }),
    point({ at: 'FJ2439', u: [0, 0.6, 0.5], offset: [-0.02, 0, 0] }),
    point({ at: 'FJ2439', u: [0, 0.1, 0.5], offset: [-0.02, 0, 0] }),
    point({ at: 'FJ3131', u: [0.22, 0.95, 0.6] }),
  ]
  const phrenic = mergeMeshes([
    tubeThrough(leftPhrenic, 0.008, { segments: 8, step: 0.01 }),
    tubeThrough(rightPhrenic, 0.008, { segments: 8, step: 0.01 }),
  ])

  // --- Vagus nerves: skull base → carotid sheath → left over the aortic arch,
  // right over the subclavian artery → behind the lung roots → along the
  // oesophagus → through the oesophageal hiatus → stomach.
  const c1 = level(column, 'C1')
  const c3 = level(column, 'C3')
  const t4 = level(column, 'T4')
  const oesophagus = (t, dx, dz = 0) => point({ along: 'FMA7131', t, offset: [dx, 0, dz] })
  const leftVagus = [
    [0.1, c1.canal[1] + 0.03, c1.canal[2] + 0.22],
    [0.11, c3.canal[1], c3.canal[2] + 0.27],
    [0.1, c7.canal[1], c7.canal[2] + 0.3],
    point({ at: 'FJ3411', u: [0.9, 0.7, 0.75], offset: [0.02, 0, 0] }),
    [0.07, t4.canal[1] - 0.05, t4.canal[2] + 0.3],
    oesophagus(0.35, 0.02, 0.03),
    oesophagus(0.12, 0.01, 0.03),
    point({ at: 'FJ2564', u: [0.55, 0.9, 0.7] }),
    point({ at: 'FJ2564', u: [0.45, 0.6, 0.85] }),
  ]
  const rightVagus = [
    [-0.1, c1.canal[1] + 0.03, c1.canal[2] + 0.22],
    [-0.11, c3.canal[1], c3.canal[2] + 0.27],
    [-0.1, c7.canal[1], c7.canal[2] + 0.3],
    [-0.08, t4.canal[1] + 0.05, t4.canal[2] + 0.22],
    [-0.04, t4.canal[1] - 0.06, t4.canal[2] + 0.2],
    oesophagus(0.35, -0.02, -0.03),
    oesophagus(0.12, -0.01, -0.03),
    point({ at: 'FJ2564', u: [0.5, 0.85, 0.25] }),
    point({ at: 'FJ2564', u: [0.4, 0.55, 0.2] }),
  ]
  const vagus = mergeMeshes([
    tubeThrough(leftVagus, 0.009, { segments: 8, step: 0.01 }),
    tubeThrough(rightVagus, 0.009, { segments: 8, step: 0.01 }),
  ])

  const illustrative = true
  return {
    slug: 'peripheral-nerves',
    name: 'Peripheral nerves',
    system: 'nervous',
    triangleBudget: 110_000,
    structures: [
      {
        slug: 'brachial-plexus',
        name: 'Brachial plexus',
        fma: ['FMA5906'],
        mesh: brachialPlexus,
        illustrative,
      },
      { slug: 'median-nerve', name: 'Median nerve', fma: ['FMA14385'], mesh: median, illustrative },
      { slug: 'ulnar-nerve', name: 'Ulnar nerve', fma: ['FMA37319'], mesh: ulnar, illustrative },
      { slug: 'radial-nerve', name: 'Radial nerve', fma: ['FMA37069'], mesh: radial, illustrative },
      {
        slug: 'phrenic-nerve',
        name: 'Phrenic nerve',
        fma: ['FMA6191'],
        mesh: phrenic,
        illustrative,
      },
      {
        slug: 'vagus-nerve',
        name: 'Vagus nerve (cranial nerve X)',
        fma: ['FMA5731'],
        mesh: vagus,
        illustrative,
      },
      {
        slug: 'femoral-nerve',
        name: 'Femoral nerve',
        fma: ['FMA16486'],
        mesh: femoral,
        illustrative,
      },
      {
        slug: 'sciatic-nerve',
        name: 'Sciatic nerve',
        fma: ['FMA19034'],
        mesh: sciatic,
        illustrative,
      },
      { slug: 'tibial-nerve', name: 'Tibial nerve', fma: ['FMA19035'], mesh: tibial, illustrative },
      {
        slug: 'common-fibular-nerve',
        name: 'Common fibular (peroneal) nerve',
        fma: ['FMA19039'],
        mesh: fibular,
        illustrative,
      },
    ],
  }
}

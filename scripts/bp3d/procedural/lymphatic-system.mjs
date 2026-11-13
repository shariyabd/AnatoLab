/**
 * Lymphatic system — the whole-body network, framed as one organ (handover 19 D7).
 *
 * BodyParts3D 4.0 segments the spleen and the thymus but no lymph nodes and no
 * lymphatic vessels. The network is therefore drawn procedurally (register
 * PRC-03, every such node flagged illustrative), placed from this body's
 * skeleton and great veins:
 *
 *   - the ducts, the cisterna chyli and the cervical, axillary, mediastinal,
 *     abdominal and inguinal node groups are the **same** items the body
 *     `lymphatic` layer draws (scripts/bp3d/map/layers.json), read from there so
 *     the organ and the layer can never disagree;
 *   - added here: the right lymphatic duct, the jugular and lumbar trunks, the
 *     submandibular, cubital, iliac and popliteal nodes and the main collecting
 *     vessels of the limbs (hand → axilla, foot → groin), which make the
 *     drainage pattern readable as a network.
 *
 * The spleen (FJ2561) and the thymus (FJ3150/FJ3151) are real BodyParts3D
 * geometry. Left and right counterparts share one structure, so the model
 * reads as a system rather than a list of forty nodes.
 */

import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { repoRoot } from '../../lib/config.mjs'
import { MAP_DIR } from '../lib/manifest.mjs'
import { buildProcedural } from '../lib/procedural.mjs'
import { mirrorX, tube, vec } from './viscera-common.mjs'

const HUMERUS = 'FJ3262'
const RADIUS = 'FJ3277'
const ULNA = 'FJ3286'
const THIRD_METACARPAL = 'FJ3246'
const HIP_BONE = 'FJ3288'
const FEMUR = 'FJ3259'
const TIBIA = 'FJ3282'
const FIRST_METATARSAL = 'FJ3241'
const LEFT_INTERNAL_JUGULAR = 'FJ3485'
const LEFT_SUBCLAVIAN_VEIN = 'FJ3486'
const MANDIBLE = 'FJ3289'
const THIRD_CERVICAL = 'FJ3161'
const SEVENTH_CERVICAL = 'FJ3172'
const SECOND_LUMBAR = 'FJ3159'
const THIRD_LUMBAR = 'FJ3162'

/** Where the left inguinal nodes sit (same spec as the layer's cluster). */
const LEFT_INGUINAL = { at: HIP_BONE, u: [0.5, 0.15, 1], offset: [0, -0.06, 0.05] }

function layerItems() {
  const layers = JSON.parse(readFileSync(resolve(repoRoot, MAP_DIR, 'layers.json'), 'utf8'))
  const lymphatic = layers.layers.find((layer) => layer.key === 'lymphatic')
  if (!lymphatic?.procedural) throw new Error('map/layers.json has no lymphatic procedural items.')
  return lymphatic.procedural
}

/** Items added for the organ view; same spec language as the layer (lib/procedural.mjs). */
const EXTRA_ITEMS = [
  {
    slug: 'popliteal-nodes-left',
    name: 'Left popliteal lymph nodes',
    mirror: 'popliteal-nodes-right',
    kind: 'nodes',
    radius: 0.022,
    clusters: [{ at: { along: FEMUR, t: 0.03, offset: [0, 0.02, -0.09] }, count: 3, spread: 0.03 }],
  },
  {
    slug: 'upper-limb-vessels-left',
    name: 'Left upper-limb lymphatic vessels',
    mirror: 'upper-limb-vessels-right',
    kind: 'tube',
    radius: [0.007, 0.01],
    points: [
      { along: THIRD_METACARPAL, t: 0.3, offset: [0, 0, 0.035] },
      {
        mean: [
          { along: RADIUS, t: 0.08 },
          { along: ULNA, t: 0.08 },
        ],
        offset: [0, 0, 0.06],
      },
      {
        mean: [
          { along: RADIUS, t: 0.55 },
          { along: ULNA, t: 0.55 },
        ],
        offset: [-0.02, 0, 0.07],
      },
      { along: HUMERUS, t: 0.06, offset: [-0.06, 0, 0.06] },
      { along: HUMERUS, t: 0.5, offset: [-0.08, 0, 0.03] },
      { at: HUMERUS, u: [0, 0.8, 0.5], offset: [-0.12, 0, 0] },
    ],
  },
  {
    slug: 'lower-limb-vessels-left',
    name: 'Left lower-limb lymphatic vessels',
    mirror: 'lower-limb-vessels-right',
    kind: 'tube',
    radius: [0.008, 0.011],
    points: [
      { along: FIRST_METATARSAL, t: 0.5, offset: [0, 0.035, 0] },
      { at: TIBIA, u: [0.1, 0.04, 0.85] },
      { along: TIBIA, t: 0.5, offset: [-0.06, 0, 0.02] },
      { along: FEMUR, t: 0.03, offset: [-0.08, 0, 0] },
      { along: FEMUR, t: 0.5, offset: [-0.09, 0, 0.05] },
      LEFT_INGUINAL,
    ],
  },
  {
    slug: 'cubital-nodes-left',
    name: 'Left cubital lymph nodes',
    mirror: 'cubital-nodes-right',
    kind: 'nodes',
    radius: 0.018,
    clusters: [
      { at: { along: HUMERUS, t: 0.08, offset: [-0.065, 0, 0.05] }, count: 2, spread: 0.02 },
    ],
  },
  {
    slug: 'submandibular-nodes-left',
    name: 'Left submandibular lymph nodes',
    mirror: 'submandibular-nodes-right',
    kind: 'nodes',
    radius: 0.02,
    clusters: [{ at: { at: MANDIBLE, u: [0.82, 0.08, 0.55] }, count: 3, spread: 0.03 }],
  },
  {
    slug: 'iliac-nodes-left',
    name: 'Left iliac lymph nodes',
    mirror: 'iliac-nodes-right',
    kind: 'nodes',
    radius: 0.024,
    clusters: [
      { at: { at: HIP_BONE, u: [0.3, 0.45, 0.75] }, count: 3, spread: 0.04 },
      { at: { at: HIP_BONE, u: [0.2, 0.75, 0.6] }, count: 2, spread: 0.03 },
    ],
  },
  {
    // Lumbar trunk: inguinal and iliac nodes up along the iliac vessels to the cisterna chyli.
    slug: 'lumbar-trunk-left',
    name: 'Left lumbar lymphatic trunk',
    mirror: 'lumbar-trunk-right',
    kind: 'tube',
    radius: [0.009, 0.011],
    points: [
      LEFT_INGUINAL,
      { at: HIP_BONE, u: [0.3, 0.45, 0.75] },
      { at: HIP_BONE, u: [0.2, 0.75, 0.6] },
      { canal: THIRD_LUMBAR, v: 0.5, offset: [0.07, 0, 0.3] },
      { canal: SECOND_LUMBAR, v: 0.5, offset: [0.03, 0, 0.28] },
    ],
  },
  {
    // Jugular trunk: the deep cervical chain down to the venous angle.
    slug: 'jugular-trunk-left',
    name: 'Left jugular lymphatic trunk',
    mirror: 'jugular-trunk-right',
    kind: 'tube',
    radius: 0.009,
    points: [
      { at: MANDIBLE, u: [0.82, 0.08, 0.55] },
      { canal: THIRD_CERVICAL, v: 0.5, offset: [0.2, 0, 0.29] },
      { canal: SEVENTH_CERVICAL, v: 0.5, offset: [0.22, 0, 0.26] },
      { at: LEFT_SUBCLAVIAN_VEIN, u: [0.1, 0.6, 0.5] },
    ],
  },
]

/** Which procedural items make up which structure. */
const GROUPS = [
  ['thoracic-duct', 'Thoracic duct', ['FMA5031'], ['thoracic-duct']],
  ['cisterna-chyli', 'Cisterna chyli', ['FMA5835'], ['cisterna-chyli']],
  [
    'lymphatic-trunks',
    'Jugular and lumbar lymphatic trunks',
    ['FMA12250', 'FMA12765'],
    ['jugular-trunk-left', 'jugular-trunk-right', 'lumbar-trunk-left', 'lumbar-trunk-right'],
  ],
  [
    'cervical-lymph-nodes',
    'Cervical and submandibular lymph nodes',
    ['FMA228927', 'FMA61224'],
    [
      'cervical-nodes-left',
      'cervical-nodes-right',
      'submandibular-nodes-left',
      'submandibular-nodes-right',
    ],
  ],
  [
    'axillary-lymph-nodes',
    'Axillary and cubital lymph nodes',
    ['FMA276805', 'FMA44315'],
    ['axillary-nodes-left', 'axillary-nodes-right', 'cubital-nodes-left', 'cubital-nodes-right'],
  ],
  ['mediastinal-lymph-nodes', 'Mediastinal lymph nodes', ['FMA12774'], ['mediastinal-nodes']],
  [
    'abdominal-lymph-nodes',
    'Abdominal and pelvic lymph nodes (para-aortic, mesenteric, iliac)',
    ['FMA277687', 'FMA12793', 'FMA16646'],
    ['abdominal-nodes', 'iliac-nodes-left', 'iliac-nodes-right'],
  ],
  [
    'inguinal-lymph-nodes',
    'Inguinal lymph nodes',
    ['FMA44226'],
    ['inguinal-nodes-left', 'inguinal-nodes-right'],
  ],
  [
    'popliteal-lymph-nodes',
    'Popliteal lymph nodes',
    ['FMA44227'],
    ['popliteal-nodes-left', 'popliteal-nodes-right'],
  ],
  [
    'upper-limb-lymphatic-vessels',
    'Upper-limb lymphatic vessels',
    ['FMA30315'],
    ['upper-limb-vessels-left', 'upper-limb-vessels-right'],
  ],
  [
    'lower-limb-lymphatic-vessels',
    'Lower-limb lymphatic vessels',
    ['FMA30315'],
    ['lower-limb-vessels-left', 'lower-limb-vessels-right'],
  ],
]

/**
 * The organ is seen whole-body in one frame (about 10 atlas units tall), where
 * the layer's true-scale nodes and ducts are a pixel wide. They are thickened
 * here for legibility — this is an illustrative diagram of the network, and
 * says so in every node it draws.
 */
const LEGIBILITY = { nodes: 2.2, tube: 3 }

const thicken = (item) => {
  const factor = LEGIBILITY[item.kind] ?? 1
  const radius = item.radius ?? 0.025
  return {
    ...item,
    radius: Array.isArray(radius) ? radius.map((r) => r * factor) : radius * factor,
  }
}

export function build(context) {
  const items = buildProcedural([...layerItems(), ...EXTRA_ITEMS].map(thicken), context.point)
  const bySlug = new Map(items.map((item) => [item.slug, item.mesh]))

  const structures = GROUPS.map(([slug, name, fma, parts]) => {
    const meshes = parts.map((part) => {
      if (!bySlug.has(part)) throw new Error(`lymphatic-system: no procedural item "${part}".`)
      return bySlug.get(part)
    })
    return { slug, name, fma, mesh: context.mergeMeshes(meshes), illustrative: true }
  })

  // Right lymphatic duct: the short trunk that drains the right arm, the right
  // side of the head and chest into the right venous angle — the mirror image
  // of the thoracic duct's last centimetre on the left.
  const leftAngle = context.point({ at: LEFT_SUBCLAVIAN_VEIN, u: [0.1, 0.6, 0.5] })
  const rightLymphaticDuct = mirrorX(
    tube(
      [
        vec.add(
          context.point({ at: LEFT_INTERNAL_JUGULAR, u: [0.5, 0.1, 0.5] }),
          [0.03, -0.01, -0.03],
        ),
        vec.add(leftAngle, [0.015, 0.012, -0.012]),
        leftAngle,
      ],
      0.012 * LEGIBILITY.tube,
    ),
  )
  structures.splice(1, 0, {
    slug: 'right-lymphatic-duct',
    name: 'Right lymphatic duct',
    fma: ['FMA5832'],
    mesh: rightLymphaticDuct,
    illustrative: true,
  })

  structures.push(
    {
      slug: 'spleen',
      name: 'Spleen',
      fma: ['FMA7196'],
      mesh: context.bp3d(['FJ2561'], { refine: 1 }),
      elements: context.elements(['FJ2561']),
    },
    {
      slug: 'thymus',
      name: 'Thymus',
      fma: ['FMA9607'],
      mesh: context.bp3d(['FJ3150', 'FJ3151'], { refine: 1 }),
      elements: context.elements(['FJ3150', 'FJ3151']),
    },
  )

  return {
    slug: 'lymphatic-system',
    name: 'Lymphatic System',
    system: 'lymphatic',
    triangleBudget: 120000,
    structures,
  }
}

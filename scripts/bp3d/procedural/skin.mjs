/**
 * Skin (integumentary) — BodyParts3D FJ2810, the whole-body skin surface,
 * divided into the body regions a student learns (head, neck, chest, abdomen,
 * back, and the four limbs).
 *
 * Why not a map `region` split: the map's regions are a Voronoi diagram (nearest
 * seed, planar cuts). The arms hang beside the trunk, so no set of single seeds
 * separates "upper limb" from "chest wall" — the upper arm is nearer the chest
 * seed than the forearm seed. Here each triangle is labelled by landmark rules
 * instead, with every threshold read from BodyParts3D bones of this same body
 * (mandible, occipital bone, manubrium, C7, xiphoid, hip bones), so the
 * boundaries follow the anatomical ones: the jawline and superior nuchal line,
 * the clavicles and C7, the deltopectoral / axillary junction, the costal
 * margin, the inguinal line and iliac crest.
 *
 * Geometry is BodyParts3D (register BPD-03); only the division is ours.
 */

import { elementInAtlas } from '../lib/build.mjs'
import { boundsSize, meshBounds } from '../lib/geometry.mjs'
import { splitByLabel } from './frame-repro-kit.mjs'

const SKIN = 'FJ2810'

export const SKIN_ORGAN = {
  slug: 'skin',
  name: 'Skin',
  system: 'integumentary',
  triangleBudget: 110_000,
}

export const SKIN_STRUCTURES = [
  { slug: 'head', name: 'Skin of the head and face', fma: ['FMA12166'] },
  { slug: 'neck', name: 'Skin of the neck', fma: ['FMA23021'] },
  { slug: 'chest', name: 'Skin of the chest', fma: ['FMA10461'] },
  { slug: 'abdomen', name: 'Skin of the abdomen and pelvis', fma: ['FMA22988'] },
  { slug: 'back', name: 'Skin of the back', fma: ['FMA10462'] },
  { slug: 'right-upper-limb', name: 'Skin of the right upper limb', fma: ['FMA23103'] },
  { slug: 'left-upper-limb', name: 'Skin of the left upper limb', fma: ['FMA23104'] },
  { slug: 'right-lower-limb', name: 'Skin of the right lower limb', fma: ['FMA23105'] },
  { slug: 'left-lower-limb', name: 'Skin of the left lower limb', fma: ['FMA23106'] },
]

const clamp01 = (value) => Math.min(1, Math.max(0, value))
const lerp = (a, b, t) => a + (b - a) * t

/** Piecewise-linear lookup in [[y, value], …] sorted by descending y. */
function table(rows, y) {
  if (y >= rows[0][0]) return rows[0][1]
  for (let i = 1; i < rows.length; i++) {
    if (y >= rows[i][0]) {
      const [y0, v0] = rows[i - 1]
      const [y1, v1] = rows[i]
      return lerp(v1, v0, (y - y1) / (y0 - y1))
    }
  }
  return rows[rows.length - 1][1]
}

function boxOf(source, frame, id, cache) {
  const bounds = meshBounds(elementInAtlas(source, frame, id, cache))
  return { ...bounds, size: boundsSize(bounds) }
}

/**
 * The medial edge of the hanging arm, |x| in atlas units by height — measured
 * from horizontal slices of FJ2810 (the gap between trunk and arm), expressed
 * relative to the humerus so it moves with the body frame.
 */
function armBoundary(humerus) {
  const shoulder = humerus.max[1] // top of the humeral head
  const elbow = humerus.min[1]
  const span = shoulder - elbow
  const at = (fraction) => elbow + fraction * span
  return [
    [shoulder + 0.3, 0.95],
    [at(0.8), 0.96],
    [at(0.6), 1.07],
    [at(0.5), 1.07],
    [at(0.33), 0.97],
    [at(0.1), 0.93],
    [elbow - 0.25, 0.94],
    [elbow - 0.65, 1.02],
    [elbow - 1.05, 1.1],
    [elbow - 1.45, 1.12],
    [elbow - 2.3, 1.1],
  ]
}

/** @returns parts ready for buildOrganFromParts */
export function skinParts(source, frame, cache) {
  const skin = elementInAtlas(source, frame, SKIN, cache)

  const mandible = boxOf(source, frame, 'FJ3289', cache)
  const occipital = boxOf(source, frame, 'FJ3309', cache)
  const manubrium = boxOf(source, frame, 'FJ3290', cache)
  const c7 = boxOf(source, frame, 'FJ3172', cache)
  const xiphoid = boxOf(source, frame, 'FJ3153', cache)
  const humerus = boxOf(source, frame, 'FJ3368', cache) // right humerus
  const hip = boxOf(source, frame, 'FJ3152', cache) // right hip bone

  // Head: above the line from the lower border of the mandible (front) to the
  // base of the occipital bone (back).
  const chin = { y: mandible.min[1], z: mandible.max[2] }
  const nape = { y: occipital.min[1] + occipital.size[1] * 0.15, z: occipital.min[2] }
  const headCut = (z) => lerp(nape.y, chin.y, clamp01((z - nape.z) / (chin.z - nape.z)))

  // Neck: above the line from the jugular notch (top of the manubrium) to the
  // C7 spinous process, rising laterally along the clavicle.
  const notch = { y: manubrium.max[1], z: manubrium.max[2] }
  const vertebraProminens = { y: c7.max[1] - c7.size[1] * 0.35, z: c7.min[2] }
  const neckCut = (x, z) =>
    lerp(
      vertebraProminens.y,
      notch.y,
      clamp01((z - vertebraProminens.z) / (notch.z - vertebraProminens.z)),
    ) +
    0.14 * Math.abs(x)

  const arm = armBoundary(humerus)
  const shoulderTop = humerus.max[1] + 0.32

  // Chest | abdomen at the costal margin, approximated by the xiphoid's level.
  const costalMargin = xiphoid.min[1]

  // Lower limb: below the inguinal line in front and the iliac crest behind.
  const pubicLevel = hip.min[1] + hip.size[1] * 0.22
  const crest = hip.max[1] - 0.05
  const legCutFront = (ax) => lerp(pubicLevel, crest - 0.25, clamp01((ax - 0.1) / 0.65))
  const legCutBack = (ax) => lerp(pubicLevel + 0.1, crest, clamp01((ax - 0.08) / 0.6))

  // Front | back of the trunk: the mid-coronal plane, measured per height band.
  const { positions } = skin
  const bands = new Map()
  for (let i = 0; i < positions.length; i += 3) {
    if (Math.abs(positions[i]) > 0.3) continue
    const band = Math.round(positions[i + 1] / 0.1)
    const current = bands.get(band) ?? [Infinity, -Infinity]
    current[0] = Math.min(current[0], positions[i + 2])
    current[1] = Math.max(current[1], positions[i + 2])
    bands.set(band, current)
  }
  const coronal = (y) => {
    const range = bands.get(Math.round(y / 0.1))
    return range ? (range[0] + range[1]) / 2 : 0
  }

  const labelOf = ([x, y, z]) => {
    const ax = Math.abs(x)
    const side = x < 0 ? 'right' : 'left'

    if (y > headCut(z) && ax < 0.6) return 'head'
    if (y < shoulderTop && ax > table(arm, y)) return `${side}-upper-limb`
    if (y > neckCut(x, z)) return 'neck'

    // External genitalia and the perineum belong to the trunk (abdomen and pelvis).
    if (ax < 0.12 && y > pubicLevel - 0.95 && y < pubicLevel + 0.1 && z > coronal(y) - 0.2) {
      return 'abdomen'
    }
    const blend = clamp01((coronal(y) + 0.15 - z) / 0.3) // 0 in front, 1 behind
    const legCut = lerp(legCutFront(ax), legCutBack(ax), blend)
    if (y < legCut) return `${side}-lower-limb`

    if (z < coronal(y)) return 'back'
    return y > costalMargin ? 'chest' : 'abdomen'
  }

  const pieces = splitByLabel(skin, labelOf)

  return SKIN_STRUCTURES.map((structure) => {
    const mesh = pieces.get(structure.slug)
    if (!mesh || mesh.indices.length === 0)
      throw new Error(`skin: region "${structure.slug}" is empty.`)
    return {
      ...structure,
      mesh,
      tissue: 'skin',
      elements: [SKIN],
      region: true,
      lockBorder: true,
    }
  })
}

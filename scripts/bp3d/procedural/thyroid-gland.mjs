/**
 * Thyroid gland — procedural, illustrative (handover 19 D7; register PRC-03).
 *
 * BodyParts3D 4.0 has no thyroid tissue (only the thyroid *cartilage* and the
 * inferior thyroid arteries), so the gland is drawn here, sized from standard
 * adult proportions (each lobe ≈ 5 × 2 × 2 cm, isthmus ≈ 2 cm tall across
 * tracheal rings 2–4) and placed from the real larynx and trachea of this body:
 * every coordinate is an offset from the lower border of the cricoid
 * cartilage, so the lobes sit either side of the trachea, their upper poles
 * beside the thyroid cartilage, the isthmus in front of the upper rings.
 *
 * Structures: right and left lobes, isthmus and pyramidal lobe (procedural);
 * superior thyroid arteries (procedural); inferior thyroid arteries
 * (BodyParts3D FJ2209 / FJ2210, real geometry); and, as the landmarks a
 * student finds the gland by, the thyroid and cricoid cartilages and the upper
 * trachea (BodyParts3D, the trachea cut below the gland's lower poles).
 */

import {
  clipAtHeight,
  lobulate,
  mirrorX,
  orientedEllipsoid,
  sweptBody,
  tube,
  vec,
} from './viscera-common.mjs'

const CRICOID = 'FJ2440'
const THYROID_CARTILAGE = 'FJ2808'
const TRACHEA = 'FJ2541'
const HYOID = 'FJ2772'

/** Atlas-space offsets (units: 1 = 171.95 mm) from the cricoid's lower border. */
const LEFT_LOBE_SPINE = [
  [0.098, -0.15, -0.006],
  [0.108, -0.085, -0.002],
  [0.104, -0.01, -0.012],
  [0.09, 0.07, -0.026],
  [0.078, 0.115, -0.036],
]

/**
 * The gland's parts in atlas space — shared with the parathyroid model, which
 * shows the same lobes as its context.
 */
export function thyroidGeometry(context) {
  const base = context.point({ at: CRICOID, u: [0.5, 0, 0.5] })
  const at = (offset) => vec.add(base, offset)

  // Lobe: widest in its lower third, tapering to a pointed upper pole.
  const lobeProfile = (t) => [0.052 * (1 - 0.5 * t ** 1.5), 0.046 * (1 - 0.45 * t ** 1.5)]
  const leftLobe = lobulate(
    sweptBody(LEFT_LOBE_SPINE.map(at), lobeProfile, {
      side: [1, 0, 0],
      samples: 44,
      segments: 32,
      blunt: 0.45,
    }),
    0.0018,
    140,
    3,
  )
  const rightLobe = mirrorX(leftLobe)

  // Isthmus: a band across the front of tracheal rings 2–3, its ends buried in the lobes.
  const isthmus = lobulate(
    sweptBody(
      [
        at([-0.09, -0.078, 0.028]),
        at([-0.045, -0.072, 0.05]),
        at([0, -0.07, 0.058]),
        at([0.045, -0.072, 0.05]),
        at([0.09, -0.078, 0.028]),
      ],
      () => [0.024, 0.011],
      { side: [0, 1, 0], samples: 36, segments: 20, blunt: 0.2 },
    ),
    0.0012,
    160,
    5,
  )

  // Pyramidal lobe: a slender upward process from the isthmus, just left of the
  // midline, towards the thyroid cartilage (present in about half of people).
  const pyramidal = lobulate(
    sweptBody(
      [
        at([0.004, -0.07, 0.058]),
        at([0.012, -0.02, 0.078]),
        at([0.016, 0.04, 0.1]),
        at([0.018, 0.075, 0.108]),
      ],
      (t) => [0.011 * (1 - 0.45 * t), 0.008 * (1 - 0.4 * t)],
      { side: [1, 0, 0], samples: 28, segments: 16, blunt: 0.4 },
    ),
    0.001,
    180,
    7,
  )

  return { base, at, leftLobe, rightLobe, isthmus, pyramidal }
}

/**
 * The posterior surface of a lobe at a given height: the most posterior vertex
 * within a small window around (x, y). Used to seat the parathyroids.
 */
export function posteriorSurface(mesh, x, y, window = 0.012) {
  let best = null
  const p = mesh.positions
  for (let i = 0; i < p.length; i += 3) {
    if (Math.abs(p[i] - x) > window || Math.abs(p[i + 1] - y) > window) continue
    if (best === null || p[i + 2] < best[2]) best = [p[i], p[i + 1], p[i + 2]]
  }
  if (best === null) throw new Error(`No lobe surface near x=${x}, y=${y}.`)
  return best
}

export function build(context) {
  const { at, leftLobe, rightLobe, isthmus, pyramidal } = thyroidGeometry(context)

  // Superior thyroid artery: first branch of the external carotid, near the tip of
  // the greater horn of the hyoid; runs down and forward to the upper pole.
  const origin = vec.add(context.point({ at: HYOID, u: [0.95, 0.3, 0.3] }), [0.035, -0.01, 0])
  const leftSuperiorArtery = tube(
    [
      origin,
      vec.add(origin, [-0.012, -0.05, 0.01]),
      at([0.092, 0.13, -0.01]),
      at([0.098, 0.085, 0.02]),
      at([0.094, 0.03, 0.04]),
    ],
    [0.0065, 0.0045],
    { segments: 12 },
  )

  // A small bulge where each artery enters the upper pole keeps the tube from
  // looking like it ends in mid-air.
  const leftEntry = orientedEllipsoid(at([0.094, 0.03, 0.04]), [0.006, 0.006, 0.006], undefined, 2)

  const superiorArteries = context.mergeMeshes([
    leftSuperiorArtery,
    leftEntry,
    mirrorX(context.mergeMeshes([leftSuperiorArtery, leftEntry])),
  ])
  const upperTrachea = clipAtHeight(context.bp3d([TRACHEA]), at([0, -0.2, 0])[1], 'above')

  return {
    slug: 'thyroid-gland',
    name: 'Thyroid Gland',
    system: 'endocrine',
    triangleBudget: 70000,
    structures: [
      {
        slug: 'right-lobe',
        name: 'Right lobe',
        fma: ['FMA13368'],
        mesh: rightLobe,
        illustrative: true,
      },
      {
        slug: 'left-lobe',
        name: 'Left lobe',
        fma: ['FMA13369'],
        mesh: leftLobe,
        illustrative: true,
      },
      { slug: 'isthmus', name: 'Isthmus', fma: ['FMA49178'], mesh: isthmus, illustrative: true },
      {
        slug: 'pyramidal-lobe',
        name: 'Pyramidal lobe',
        fma: ['FMA49180'],
        mesh: pyramidal,
        illustrative: true,
      },
      {
        slug: 'superior-thyroid-arteries',
        name: 'Superior thyroid arteries',
        fma: ['FMA49486', 'FMA49487'],
        mesh: superiorArteries,
        illustrative: true,
      },
      {
        slug: 'inferior-thyroid-arteries',
        name: 'Inferior thyroid arteries',
        fma: ['FMA10697', 'FMA10680'],
        mesh: context.bp3d(['FJ2209', 'FJ2210'], { refine: 1 }),
        elements: context.elements(['FJ2209', 'FJ2210']),
      },
      {
        slug: 'thyroid-cartilage',
        name: 'Thyroid cartilage',
        fma: ['FMA55099'],
        mesh: context.bp3d([THYROID_CARTILAGE]),
        elements: context.elements([THYROID_CARTILAGE]),
      },
      {
        slug: 'cricoid-cartilage',
        name: 'Cricoid cartilage',
        fma: ['FMA9615'],
        mesh: context.bp3d([CRICOID]),
        elements: context.elements([CRICOID]),
      },
      {
        slug: 'trachea',
        name: 'Trachea (upper part)',
        fma: ['FMA7394'],
        mesh: upperTrachea,
        elements: context.elements([TRACHEA]),
        open: true,
      },
    ],
  }
}

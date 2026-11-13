/**
 * Parathyroid glands — procedural, illustrative (handover 19 D7; register PRC-03).
 *
 * BodyParts3D 4.0 has no parathyroid geometry. The four glands are drawn at
 * their usual adult size (about 6 × 4 × 2 mm each) on the posterior surface of
 * the thyroid lobes built by thyroid-gland.mjs: the superior pair at the level
 * of the cricoid cartilage, the inferior pair near the lower poles. The thyroid
 * lobes and isthmus are included as context, so the glands are seen where a
 * student has to look for them — behind the thyroid.
 */

import { lobulate, orientedEllipsoid, vec } from './viscera-common.mjs'
import { posteriorSurface, thyroidGeometry } from './thyroid-gland.mjs'

/** Half-axes (atlas units): ≈ 4.8 mm transverse, 6.9 mm vertical, 2.8 mm deep. */
const GLAND_RADII = [0.014, 0.02, 0.008]

function gland(lobe, x, y, seed) {
  const surface = posteriorSurface(lobe, x, y)
  // Half-embedded in the thyroid capsule: centre just behind the surface.
  const centre = vec.add(surface, [0, 0, -0.004])
  return lobulate(
    orientedEllipsoid(
      centre,
      GLAND_RADII,
      [
        [1, 0, 0],
        [0, 1, 0],
      ],
      3,
    ),
    0.0008,
    260,
    seed,
  )
}

export function build(context) {
  const { base, leftLobe, rightLobe, isthmus } = thyroidGeometry(context)

  const superiorY = base[1] + 0.035
  const inferiorY = base[1] - 0.12

  return {
    slug: 'parathyroid-glands',
    name: 'Parathyroid Glands',
    system: 'endocrine',
    triangleBudget: 50000,
    structures: [
      {
        slug: 'right-superior-parathyroid',
        name: 'Right superior parathyroid gland',
        fma: ['FMA55560'],
        mesh: gland(rightLobe, base[0] - 0.088, superiorY, 11),
        illustrative: true,
      },
      {
        slug: 'right-inferior-parathyroid',
        name: 'Right inferior parathyroid gland',
        fma: ['FMA55562'],
        mesh: gland(rightLobe, base[0] - 0.102, inferiorY, 12),
        illustrative: true,
      },
      {
        slug: 'left-superior-parathyroid',
        name: 'Left superior parathyroid gland',
        fma: ['FMA55561'],
        mesh: gland(leftLobe, base[0] + 0.088, superiorY, 13),
        illustrative: true,
      },
      {
        slug: 'left-inferior-parathyroid',
        name: 'Left inferior parathyroid gland',
        fma: ['FMA55563'],
        mesh: gland(leftLobe, base[0] + 0.102, inferiorY, 14),
        illustrative: true,
      },
      {
        slug: 'thyroid-right-lobe',
        name: 'Right lobe of thyroid gland',
        fma: ['FMA13368'],
        mesh: rightLobe,
        illustrative: true,
      },
      {
        slug: 'thyroid-left-lobe',
        name: 'Left lobe of thyroid gland',
        fma: ['FMA13369'],
        mesh: leftLobe,
        illustrative: true,
      },
      {
        slug: 'thyroid-isthmus',
        name: 'Isthmus of thyroid gland',
        fma: ['FMA49178'],
        mesh: isthmus,
        illustrative: true,
      },
    ],
  }
}

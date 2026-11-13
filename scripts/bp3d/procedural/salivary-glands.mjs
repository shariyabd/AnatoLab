/**
 * Salivary glands — the three major pairs (handover 19 D7).
 *
 * BodyParts3D 4.0 has the submandibular and sublingual glands (FJ2766/FJ2768,
 * FJ2765/FJ2767 — real geometry, refined because the source meshes are coarse)
 * but no parotid gland and no ducts. The parotids — the largest pair — and the
 * parotid (Stensen's) and submandibular (Wharton's) ducts are therefore drawn
 * here as clearly-flagged illustrative geometry (register PRC-03), sized from
 * adult proportions (parotid ≈ 5.8 cm tall, 3.4 cm across) and placed from this
 * body's mandible and external ear: in front of and below the ear, over the
 * back of the mandibular ramus; the duct crosses the masseter a finger's
 * breadth below the zygomatic arch and turns in towards the upper second molar.
 */

import { lobulate, mirrorX, sweptBody, tube, vec } from './viscera-common.mjs'

const LEFT_SUBMANDIBULAR = 'FJ2766'
const RIGHT_SUBMANDIBULAR = 'FJ2768'
const LEFT_SUBLINGUAL = 'FJ2765'
const RIGHT_SUBLINGUAL = 'FJ2767'
const MANDIBLE = 'FJ3289'

export function build(context) {
  // Every offset below is from the corner of the mandible's bounding box that is
  // highest, furthest to the patient's left and furthest back (the left condyle).
  const corner = context.point({ at: MANDIBLE, u: [1, 1, 0] })
  const at = (offset) => vec.add(corner, offset)

  // Left parotid, from its lower tail (behind the angle of the mandible) up to
  // its upper pole in front of the ear.
  const leftParotid = lobulate(
    sweptBody(
      [
        at([-0.024, -0.358, 0.003]),
        at([-0.004, -0.283, 0.018]),
        at([0.006, -0.193, 0.063]),
        at([0.001, -0.113, 0.118]),
        at([-0.009, -0.048, 0.123]),
      ],
      (t) => [
        0.03 + 0.07 * Math.sin(Math.PI * Math.min(1, t * 1.25)) ** 0.8 + 0.015 * t,
        0.026 + 0.01 * Math.sin(Math.PI * t),
      ],
      { side: [0, 0, 1], samples: 48, segments: 32, blunt: 0.3 },
    ),
    0.0025,
    90,
    51,
  )

  const leftParotidDuct = tube(
    [
      at([0.006, -0.183, 0.143]),
      at([-0.009, -0.183, 0.213]),
      at([-0.029, -0.183, 0.283]),
      at([-0.079, -0.178, 0.323]),
      at([-0.119, -0.173, 0.333]),
    ],
    0.008,
    { segments: 12 },
  )

  const leftSubmandibularDuct = tube(
    [
      context.point({ at: LEFT_SUBMANDIBULAR, u: [0.3, 0.7, 0.8] }),
      context.point({ at: LEFT_SUBLINGUAL, u: [0.0, 0.8, 0.45] }),
      context.point({ at: LEFT_SUBLINGUAL, u: [-0.25, 0.9, 1.1] }),
    ],
    0.0055,
    { segments: 10 },
  )

  const refined = (token) => context.bp3d([token], { refine: 2 })

  return {
    slug: 'salivary-glands',
    name: 'Salivary Glands',
    system: 'digestive',
    triangleBudget: 70000,
    structures: [
      {
        slug: 'right-parotid-gland',
        name: 'Right parotid gland',
        fma: ['FMA59797'],
        mesh: mirrorX(leftParotid),
        illustrative: true,
      },
      {
        slug: 'left-parotid-gland',
        name: 'Left parotid gland',
        fma: ['FMA59798'],
        mesh: leftParotid,
        illustrative: true,
      },
      {
        slug: 'right-submandibular-gland',
        name: 'Right submandibular gland',
        fma: ['FMA59802'],
        mesh: refined(RIGHT_SUBMANDIBULAR),
        elements: context.elements([RIGHT_SUBMANDIBULAR]),
      },
      {
        slug: 'left-submandibular-gland',
        name: 'Left submandibular gland',
        fma: ['FMA59803'],
        mesh: refined(LEFT_SUBMANDIBULAR),
        elements: context.elements([LEFT_SUBMANDIBULAR]),
      },
      {
        slug: 'right-sublingual-gland',
        name: 'Right sublingual gland',
        fma: ['FMA59804'],
        mesh: refined(RIGHT_SUBLINGUAL),
        elements: context.elements([RIGHT_SUBLINGUAL]),
      },
      {
        slug: 'left-sublingual-gland',
        name: 'Left sublingual gland',
        fma: ['FMA59805'],
        mesh: refined(LEFT_SUBLINGUAL),
        elements: context.elements([LEFT_SUBLINGUAL]),
      },
      {
        slug: 'parotid-ducts',
        name: 'Parotid ducts',
        fma: ['FMA10420'],
        mesh: context.mergeMeshes([leftParotidDuct, mirrorX(leftParotidDuct)]),
        illustrative: true,
      },
      {
        slug: 'submandibular-ducts',
        name: 'Submandibular ducts',
        fma: ['FMA86266'],
        mesh: context.mergeMeshes([leftSubmandibularDuct, mirrorX(leftSubmandibularDuct)]),
        illustrative: true,
      },
    ],
  }
}

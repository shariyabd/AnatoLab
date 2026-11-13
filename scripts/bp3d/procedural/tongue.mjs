/**
 * `tongue` — all BodyParts3D (BPD-03), nothing procedural.
 *
 * It is built here rather than from map/core-systems.json because the
 * BodyParts3D tongue (FJ2761) is a 524-triangle block: the map's `refine`
 * (subdivide first, then one short Taubin pass) leaves its facets showing. Here
 * it is subdivided and smoothed level by level, which rounds it into a
 * tongue without moving it, and then split into tip, body and root the same
 * way the map's regions are (lib/geometry.mjs `partitionBySeeds`, seeds in the
 * element's own box). The extrinsic muscles and the hyoid are BodyParts3D
 * elements, unchanged.
 */

import { boundsSize, meshBounds, partitionBySeeds, refineMesh } from '../lib/geometry.mjs'

const TONGUE = 'FJ2761'
const HYOID = 'FJ2772'

export async function build(context) {
  let tongue = context.geometryOf(TONGUE)
  for (let level = 0; level < 3; level++)
    tongue = refineMesh(tongue, { iterations: 1, smoothing: 8 })

  const bounds = meshBounds(tongue)
  const size = boundsSize(bounds)
  const seed = (u, v, w) => [
    bounds.min[0] + u * size[0],
    bounds.min[1] + v * size[1],
    bounds.min[2] + w * size[2],
  ]
  const diagonal2 = size[0] ** 2 + size[1] ** 2 + size[2] ** 2
  // w runs posterior → anterior: the tip is the front, the root the back third.
  const [apex, body, root] = partitionBySeeds(
    tongue,
    [seed(0.5, 0.55, 1), seed(0.5, 0.8, 0.6), seed(0.5, 0.5, 0.1)],
    [-0.02 * diagonal2, 0, 0],
  )

  return {
    slug: 'tongue',
    name: 'Tongue',
    system: 'sensory',
    triangleBudget: 60_000,
    structures: [
      {
        slug: 'apex',
        name: 'Tip (apex) of the tongue',
        fma: ['FMA54649'],
        mesh: apex,
        elements: [TONGUE],
      },
      {
        slug: 'body',
        name: 'Body of the tongue (oral part)',
        fma: ['FMA54644'],
        mesh: body,
        elements: [TONGUE],
      },
      {
        slug: 'root',
        name: 'Root of the tongue (pharyngeal part)',
        fma: ['FMA54645'],
        mesh: root,
        elements: [TONGUE],
      },
      {
        slug: 'genioglossus',
        name: 'Genioglossus muscles',
        fma: ['FMA46690'],
        mesh: context.geometryOf('FMA46690'),
        elements: context.elementsOf('FMA46690'),
      },
      {
        slug: 'hyoglossus',
        name: 'Hyoglossus muscles',
        fma: ['FMA46691'],
        mesh: context.geometryOf('FMA46691'),
        elements: context.elementsOf('FMA46691'),
      },
      {
        slug: 'hyoid-bone',
        name: 'Hyoid bone',
        fma: ['FMA52749'],
        mesh: context.geometryOf(HYOID),
        elements: [HYOID],
      },
    ],
  }
}

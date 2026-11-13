/**
 * `vascular-system` — the whole-body vessel network as one organ with regional
 * structures (docs/organ-taxonomy.md §3.1). All BodyParts3D geometry, register
 * BPD-03; nothing here is procedural.
 *
 * Built by core-systems-build.mjs rather than from map/core-systems.json only
 * because `build.mjs --organs-layer` puts every map organ into
 * body/organs.glb, and a whole-body vessel tree there would duplicate the
 * arteries and veins layers and take most of the organs layer's triangle
 * budget. The organ itself goes through the pipeline's own `buildOrgan`.
 *
 * Regions are assigned the same way the arteries and veins layers assign
 * their parts (lib/build.mjs `layerParts`: first matching rule wins, by FMA
 * concept, English name, or atlas-space zone), with the same pools and zone
 * heights, so a structure here and a part of those layers agree.
 */

import { layerParts } from '../lib/build.mjs'

const CORONARY =
  'coronary|interventricular|marginal|diagonal|circumflex branch|sinoatrial|atrioventricular|conus'
const PULMONARY_ARTERY =
  'pulmonary|segmental artery|lingular|lobar artery|basal artery|apical artery|apicoposterior|superior artery'
const CARDIAC_VEIN = 'cardiac vein|coronary sinus|posterior vein of left ventricle|marginal vein'
const PULMONARY_VEIN =
  'pulmonary vein|segmental vein|lingular vein|basal vein|apical vein|apicoposterior|subsegmental'

/**
 * Head and neck arteries begin where the arteries layer puts them: atlas y 3.4
 * (the thoracic inlet). BodyParts3D has no head or neck veins above the
 * internal jugular stumps, so the veins are grouped by name instead.
 */
const NECK = 3.4
/** Pelvis and legs: below atlas y 0.95 (the aortic bifurcation). */
const PELVIS = 0.95

export const STRUCTURES = [
  ['aorta', 'Aorta', ['FMA3734']],
  ['venae-cavae', 'Superior and inferior venae cavae', ['FMA4720', 'FMA10951']],
  ['pulmonary-vessels', 'Pulmonary arteries and veins', ['FMA45842', 'FMA49907']],
  ['coronary-vessels', 'Coronary arteries and cardiac veins', ['FMA49893', 'FMA12846']],
  ['carotid-arteries', 'Carotid and other head and neck arteries', ['FMA3939']],
  ['jugular-veins', 'Internal jugular and brachiocephalic veins', ['FMA4724', 'FMA4723']],
  ['hepatic-portal-vein', 'Hepatic portal vein', ['FMA50735']],
  ['femoral-arteries', 'Iliac and femoral arteries (pelvis and legs)', ['FMA70248']],
  ['other-arteries', 'Arteries of the arms and trunk', ['FMA49894']],
  ['other-veins', 'Veins of the arms, trunk and legs', ['FMA49895']],
]

export async function build(context) {
  const { source, frame } = context

  const arteries = layerParts(
    source,
    {
      key: 'vascular-arteries',
      concepts: ['FMA50720', 'FMA3734'],
      parts: [
        { slug: 'aorta', concepts: ['FMA3734'] },
        { slug: 'coronary-vessels', match: CORONARY },
        { slug: 'pulmonary-vessels', match: PULMONARY_ARTERY },
        { slug: 'carotid-arteries', zone: { y: [NECK, 6] } },
        { slug: 'femoral-arteries', zone: { y: [-5.2, PELVIS] } },
      ],
      fallback: 'other-arteries',
    },
    frame,
  )

  const veins = layerParts(
    source,
    {
      key: 'vascular-veins',
      concepts: ['FMA50723', 'FMA10951', 'FMA4720', 'FMA50735'],
      parts: [
        { slug: 'venae-cavae', concepts: ['FMA10951', 'FMA4720'] },
        { slug: 'hepatic-portal-vein', concepts: ['FMA50735'] },
        { slug: 'coronary-vessels', match: CARDIAC_VEIN },
        { slug: 'pulmonary-vessels', match: PULMONARY_VEIN },
        { slug: 'jugular-veins', match: 'jugular|brachiocephalic vein' },
      ],
      fallback: 'other-veins',
    },
    frame,
  )

  const elements = new Map(STRUCTURES.map(([slug]) => [slug, []]))
  for (const part of [...arteries, ...veins]) elements.get(part.slug).push(...part.elements)

  const structures = STRUCTURES.map(([slug, name, fma]) => {
    const claimed = [...new Set(elements.get(slug))].sort()
    if (claimed.length === 0) throw new Error(`vascular-system: "${slug}" matched no element.`)
    return { slug, name, fma, concepts: claimed }
  })

  return {
    bp3dOrgan: {
      slug: 'vascular-system',
      name: 'Vascular system',
      system: 'cardiovascular',
      rootConcepts: structures.flatMap((structure) => structure.concepts),
      triangleBudget: 150_000,
      structures,
    },
  }
}

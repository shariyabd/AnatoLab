/**
 * Map file → which elements make up which structure.
 *
 * ## The map format — `scripts/bp3d/map/<group>.json`
 *
 * ```json
 * { "organs": [{
 *     "slug": "stomach", "name": "Stomach", "system": "digestive",
 *     "rootConcepts": ["FMA7148"],
 *     "structures": [
 *       { "slug": "left-gastric-artery", "name": "Left gastric artery", "concepts": ["FMA14768"] },
 *       { "slug": "fundus", "name": "Fundus", "fma": ["FMA14561"],
 *         "region": { "of": "FMA7148", "seed": [0.85, 0.95, 0.4] } }
 *     ],
 *     "remainder": { "slug": "other", "name": "Other parts" },   // optional
 *     "exclude": ["FMA…" | "FJ…"],                                // optional
 *     "triangleBudget": 60000, "refine": 1, "smoothing": 6,       // optional
 *     "subdivision": "loop"                                       // optional (default midpoint)
 * }] }
 * ```
 *
 * A token in `concepts`, `rootConcepts`, `exclude` or `region.of` is an FMA
 * concept id (`FMA7148`, either tree) or a single element id (`FJ2564`).
 *
 * ## Shared elements — the partition rule
 *
 * BodyParts3D elements are shared between concepts (FJ2421 belongs to 26 of
 * them), so a naive union gives two structures the same triangles and picking
 * becomes a coin toss. Every element is therefore assigned to exactly ONE
 * structure of the organ:
 *
 *   1. the structure whose claiming token is **most specific** wins — the token
 *      that expands to the fewest elements (an element id counts as 1);
 *   2. on a tie, the structure listed **first** in the map wins.
 *
 * So "right ventricle" beats "heart" for a ventricle wall element without the
 * map author having to subtract anything, and the outcome is deterministic.
 *
 * ## Regions — splitting an organ BodyParts3D models as one element
 *
 * A structure with `region` takes a share of the triangles of `region.of`
 * rather than whole elements. All region structures with the same `of` split
 * that geometry between them by nearest seed (a Voronoi partition of the
 * surface). `seed` is normalised to the bounding box of the `of` geometry in
 * **atlas orientation**: `[u, v, w]` with u 0→1 patient's right → left, v 0→1
 * inferior → superior, w 0→1 posterior → anterior. Instead of `seed`, a region
 * may give `near: <token>`: its seed is then the point of the `of` surface
 * closest to that concept — "the cardia is where the oesophagus meets the
 * stomach" written as data, which survives a re-segmentation better than a
 * hand-placed coordinate. An optional `weight` (−1…1, a fraction of the `of`
 * geometry's squared diagonal) grows (+) or shrinks (−) a region's cell — a
 * power diagram — for a region that is small next to its neighbours. Elements consumed by a
 * region are never also claimed as whole elements. `fma` on a region structure
 * is the concept it depicts, for the manifest; it is not used for geometry.
 *
 * ## Coverage
 *
 * Elements of `rootConcepts` that no structure claims go to `remainder` when
 * one is declared, and fail the build otherwise — an unclaimed element is
 * geometry that would silently vanish from the organ.
 */

import { isSlug } from '../../lib/structureNodes.mjs'
import { isConceptId, isElementId } from './source.mjs'

export const SYSTEMS = [
  'cardiovascular',
  'respiratory',
  'nervous',
  'digestive',
  'urinary',
  'sensory',
  'integumentary',
  'musculoskeletal',
  'endocrine',
  'lymphatic',
  'reproductive',
]

function isToken(value) {
  return isConceptId(value) || isElementId(value)
}

/**
 * Structural validation of a whole map file. Returns every problem at once.
 */
export function validateMap(map, label = 'map') {
  const problems = []
  const organs = Array.isArray(map?.organs) ? map.organs : null

  if (organs === null) return [`${label}: "organs" must be an array.`]

  const seenOrgans = new Set()

  organs.forEach((organ, organIndex) => {
    const where = `${label} organs[${organIndex}]${organ?.slug ? ` (${organ.slug})` : ''}`

    if (!isSlug(organ?.slug)) problems.push(`${where}: slug must be lowercase kebab-case.`)
    if (seenOrgans.has(organ?.slug)) problems.push(`${where}: duplicate organ slug.`)
    seenOrgans.add(organ?.slug)

    if (!SYSTEMS.includes(organ?.system)) {
      problems.push(`${where}: system must be one of ${SYSTEMS.join(', ')}.`)
    }

    for (const key of ['rootConcepts', 'exclude']) {
      if (organ?.[key] === undefined) continue
      if (!Array.isArray(organ[key]) || !organ[key].every(isToken)) {
        problems.push(`${where}: ${key} must be an array of FMA or FJ ids.`)
      }
    }

    if (!Array.isArray(organ?.structures) || organ.structures.length === 0) {
      problems.push(`${where}: structures must be a non-empty array.`)
      return
    }

    const seenStructures = new Set()

    organ.structures.forEach((structure, structureIndex) => {
      const at = `${where} structures[${structureIndex}]${structure?.slug ? ` (${structure.slug})` : ''}`

      if (!isSlug(structure?.slug)) problems.push(`${at}: slug must be lowercase kebab-case.`)
      if (seenStructures.has(structure?.slug)) problems.push(`${at}: duplicate structure slug.`)
      seenStructures.add(structure?.slug)

      if (typeof structure?.name !== 'string' || structure.name.trim() === '') {
        problems.push(`${at}: name is required.`)
      }

      const hasConcepts = Array.isArray(structure?.concepts) && structure.concepts.length > 0
      const hasRegion = structure?.region !== undefined

      if (hasConcepts === hasRegion) {
        problems.push(`${at}: give exactly one of "concepts" or "region".`)
      }

      if (hasConcepts && !structure.concepts.every(isToken)) {
        problems.push(`${at}: concepts must be FMA or FJ ids.`)
      }

      if (hasRegion) {
        const { of, seed, near } = structure.region
        if (!isToken(of)) problems.push(`${at}: region.of must be an FMA or FJ id.`)
        if ((seed === undefined) === (near === undefined)) {
          problems.push(`${at}: region needs exactly one of "seed" or "near".`)
        } else if (near !== undefined && !isToken(near)) {
          problems.push(`${at}: region.near must be an FMA or FJ id.`)
        } else if (
          seed !== undefined &&
          (!Array.isArray(seed) ||
            seed.length !== 3 ||
            !seed.every((n) => typeof n === 'number' && n >= -0.5 && n <= 1.5))
        ) {
          problems.push(`${at}: region.seed must be [u, v, w], each roughly within 0…1.`)
        }
        if (
          structure.region.weight !== undefined &&
          (typeof structure.region.weight !== 'number' || Math.abs(structure.region.weight) > 1)
        ) {
          problems.push(`${at}: region.weight must be a number within −1…1.`)
        }
      }

      if (
        structure?.fma !== undefined &&
        (!Array.isArray(structure.fma) || !structure.fma.every(isConceptId))
      ) {
        problems.push(`${at}: fma must be an array of FMA ids.`)
      }
    })

    if (organ.remainder !== undefined) {
      if (!isSlug(organ.remainder?.slug) || typeof organ.remainder?.name !== 'string') {
        problems.push(`${where}: remainder needs a kebab-case slug and a name.`)
      } else if (seenStructures.has(organ.remainder.slug)) {
        problems.push(`${where}: remainder slug "${organ.remainder.slug}" is already a structure.`)
      }
    }
  })

  return problems
}

/**
 * Resolves one organ definition against the source.
 *
 * @returns {{
 *   structures: Array<{ slug: string, name: string, fma: string[],
 *                       elements: string[],
 *                       region: null | { of: string, seed: number[] | null, near: string | null, weight: number, index: number } }>,
 *   regionGroups: Map<string, string[]>,
 *   regionElements: string[],
 *   warnings: string[],
 * }}
 */
export function resolveOrgan(source, organ) {
  const problems = []
  const warnings = []
  const expandChecked = (token, where) => {
    const elements = source.expand(token)
    if (elements.size === 0)
      problems.push(`${organ.slug}: ${where} "${token}" has no elements in the source.`)
    return elements
  }

  const excluded = new Set()
  for (const token of organ.exclude ?? []) {
    for (const element of expandChecked(token, 'exclude')) excluded.add(element)
  }

  // Regions first: whatever they consume is off the table for whole-element claims.
  const regionGroups = new Map()
  const regionElements = new Set()

  organ.structures.forEach((structure) => {
    if (!structure.region) return

    const { of } = structure.region
    if (!regionGroups.has(of)) {
      regionGroups.set(of, [])
      for (const element of expandChecked(of, 'region.of')) {
        if (!excluded.has(element)) regionElements.add(element)
      }
    }
    regionGroups.get(of).push(structure.slug)
  })

  // Whole-element claims, with the specificity rule.
  const winner = new Map() // element → { structure index, specificity }

  organ.structures.forEach((structure, index) => {
    if (structure.region) return

    for (const token of structure.concepts) {
      const elements = expandChecked(token, `structure ${structure.slug} concept`)
      const specificity = elements.size

      for (const element of elements) {
        if (excluded.has(element) || regionElements.has(element)) continue

        const current = winner.get(element)
        if (
          current === undefined ||
          specificity < current.specificity ||
          (specificity === current.specificity && index < current.index)
        ) {
          winner.set(element, { index, specificity })
        }
      }
    }
  })

  const structures = organ.structures.map((structure, index) => ({
    slug: structure.slug,
    name: structure.name,
    fma: structure.fma ?? (structure.concepts ?? []).filter(isConceptId),
    elements: [],
    region: structure.region
      ? {
          of: structure.region.of,
          seed: structure.region.seed ?? null,
          near: structure.region.near ?? null,
          weight: structure.region.weight ?? 0,
          index: regionGroups.get(structure.region.of).indexOf(structure.slug),
        }
      : null,
    _index: index,
  }))

  for (const [element, { index }] of [...winner.entries()].sort(([a], [b]) => a.localeCompare(b))) {
    structures[index].elements.push(element)
  }

  for (const structure of structures) {
    if (structure.region === null && structure.elements.length === 0) {
      problems.push(
        `${organ.slug}: structure "${structure.slug}" lost every element to a more specific ` +
          'structure. Give it a more specific concept, or drop it.',
      )
    }
  }

  // Coverage of the organ root.
  const unclaimed = []
  for (const token of organ.rootConcepts ?? []) {
    for (const element of expandChecked(token, 'rootConcepts')) {
      if (excluded.has(element) || regionElements.has(element) || winner.has(element)) continue
      if (!unclaimed.includes(element)) unclaimed.push(element)
    }
  }

  if (unclaimed.length > 0) {
    if (organ.remainder) {
      structures.push({
        slug: organ.remainder.slug,
        name: organ.remainder.name,
        fma: [],
        elements: unclaimed.sort(),
        region: null,
        _index: structures.length,
      })
    } else {
      const names = unclaimed
        .slice(0, 12)
        .map((id) => `${id} ${source.elementInfo(id)?.name ?? ''}`.trim())
        .join('; ')
      problems.push(
        `${organ.slug}: ${unclaimed.length} element(s) of rootConcepts belong to no structure ` +
          `(${names}${unclaimed.length > 12 ? '; …' : ''}). Claim them or declare "remainder".`,
      )
    }
  }

  if (problems.length > 0) {
    const error = new Error(problems.join('\n'))
    error.problems = problems
    throw error
  }

  for (const structure of structures) delete structure._index

  return { structures, regionGroups, regionElements: [...regionElements].sort(), warnings }
}

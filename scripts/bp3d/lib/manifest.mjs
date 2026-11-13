/**
 * `public/models/bp3d/manifest.json` — handover 19 contract C1 — and the
 * per-group fragments it is merged from.
 *
 * Several lanes build organs at the same time (one map group each), so no lane
 * edits the manifest directly. A build writes **its own fragment**,
 * `scripts/bp3d/fragments/<group>.json`, and then regenerates the manifest by
 * merging every fragment on disk. Merging is deterministic (organs sorted by
 * slug, layers in LAYER_ORDER), so whichever lane merges last produces the same
 * file anyone else would have — the lanes never overwrite each other's rows.
 *
 * Fragment shape:
 *   { "group": "pilot", "organs": [ <organ row> ], "layers": [ <layer row> ], "paths": { … },
 *     "pathNetworks"?: { <key>: [{ id, name, join?, points }] } }
 *
 * `paths[key]` is one flat polyline per key (the network's "main" route);
 * `pathNetworks[key]` is the whole network, main first — see lib/path-networks.mjs.
 *
 * A slug that appears in two fragments fails the merge rather than one silently
 * winning.
 */

import {
  existsSync,
  mkdirSync,
  readFileSync,
  readdirSync,
  renameSync,
  writeFileSync,
} from 'node:fs'
import { dirname, join, resolve } from 'node:path'

import { repoRoot } from '../../lib/config.mjs'
import { ATLAS_SPACE } from './atlas.mjs'
import { ATTRIBUTIONS, LICENCE_LABEL, SOURCE_LABEL } from './glb.mjs'

export const BP3D_DIR = 'public/models/bp3d'
export const BP3D_MANIFEST = `${BP3D_DIR}/manifest.json`
export const FRAGMENT_DIR = 'scripts/bp3d/fragments'
export const MAP_DIR = 'scripts/bp3d/map'

/** Layer order in the manifest: outermost last, so a viewer can load in this order. */
export const LAYER_ORDER = [
  'skeleton',
  'organs',
  'arteries',
  'veins',
  'nerves',
  'lymphatic',
  'muscles',
  'skin',
]

export const PATH_KEYS = [
  'systemicArterial',
  'systemicVenous',
  'pulmonary',
  'airway',
  'digestive',
  'spinal',
  'urinary',
]

/** Writes via a temporary file and a rename, so a reader never sees half a file. */
export function writeJsonAtomic(path, value) {
  mkdirSync(dirname(path), { recursive: true })
  const temporary = `${path}.${process.pid}.tmp`
  // Short numeric arrays (points, anchors, bounds) on one line: the flow paths
  // alone are thousands of points, and one number per line triples the file.
  const text = JSON.stringify(value, null, 2).replace(
    /\[\s+(-?[\d.e+-]+),\s+(-?[\d.e+-]+),\s+(-?[\d.e+-]+)\s+\]/g,
    '[$1, $2, $3]',
  )
  writeFileSync(temporary, `${text}\n`, 'utf8')
  renameSync(temporary, path)
}

export function fragmentPath(group) {
  return resolve(repoRoot, FRAGMENT_DIR, `${group}.json`)
}

export function readFragment(group) {
  const path = fragmentPath(group)
  if (!existsSync(path)) return { group, organs: [], layers: [], paths: {} }
  return JSON.parse(readFileSync(path, 'utf8'))
}

/** Replaces this group's fragment rows — organs by slug, layers by key — keeping the rest. */
export function writeFragment(
  group,
  { organs = [], layers = [], paths = null, pathNetworks = null },
) {
  const current = readFragment(group)
  const organSlugs = new Set(organs.map((organ) => organ.slug))
  const layerKeys = new Set(layers.map((layer) => layer.key))

  const next = {
    group,
    organs: [
      ...(current.organs ?? []).filter((organ) => !organSlugs.has(organ.slug)),
      ...organs,
    ].sort((a, b) => a.slug.localeCompare(b.slug)),
    layers: [
      ...(current.layers ?? []).filter((layer) => !layerKeys.has(layer.key)),
      ...layers,
    ].sort((a, b) => LAYER_ORDER.indexOf(a.key) - LAYER_ORDER.indexOf(b.key)),
    paths: paths ?? current.paths ?? {},
    ...((pathNetworks ?? current.pathNetworks)
      ? { pathNetworks: pathNetworks ?? current.pathNetworks }
      : {}),
  }

  writeJsonAtomic(fragmentPath(group), next)

  return next
}

export function listFragments() {
  const directory = resolve(repoRoot, FRAGMENT_DIR)
  if (!existsSync(directory)) return []

  return readdirSync(directory)
    .filter((name) => name.endsWith('.json'))
    .sort()
    .map((name) => JSON.parse(readFileSync(join(directory, name), 'utf8')))
}

/**
 * Every fragment → the manifest. Throws on a slug or layer claimed twice.
 */
export function mergeFragments(fragments) {
  const organs = new Map()
  const layers = new Map()
  const paths = Object.fromEntries(PATH_KEYS.map((key) => [key, []]))
  const pathNetworks = {}
  const problems = []

  for (const fragment of fragments) {
    for (const organ of fragment.organs ?? []) {
      if (organs.has(organ.slug)) {
        problems.push(
          `organ "${organ.slug}" is built by both "${organs.get(organ.slug).group}" and "${fragment.group}".`,
        )
        continue
      }
      organs.set(organ.slug, { ...organ, group: fragment.group })
    }

    for (const layer of fragment.layers ?? []) {
      if (layers.has(layer.key)) {
        problems.push(`layer "${layer.key}" is built by more than one fragment.`)
        continue
      }
      layers.set(layer.key, layer)
    }

    for (const [key, polyline] of Object.entries(fragment.paths ?? {})) {
      if (!PATH_KEYS.includes(key)) {
        problems.push(`fragment "${fragment.group}" declares unknown path "${key}".`)
        continue
      }
      if (polyline.length > 0 && paths[key].length > 0) {
        problems.push(`path "${key}" is declared by more than one fragment.`)
        continue
      }
      if (polyline.length > 0) paths[key] = polyline
    }

    for (const [key, network] of Object.entries(fragment.pathNetworks ?? {})) {
      if (!PATH_KEYS.includes(key)) {
        problems.push(`fragment "${fragment.group}" declares unknown path network "${key}".`)
        continue
      }
      if (pathNetworks[key]) {
        problems.push(`path network "${key}" is declared by more than one fragment.`)
        continue
      }
      pathNetworks[key] = network
    }
  }

  if (problems.length > 0)
    throw new Error(`Cannot merge the BodyParts3D manifest:\n  ${problems.join('\n  ')}`)

  const organRows = [...organs.values()].sort((a, b) => a.slug.localeCompare(b.slug))

  return {
    version: 1,
    source: SOURCE_LABEL,
    licence: LICENCE_LABEL,
    attribution: ATTRIBUTIONS,
    registerId: 'BPD-03',
    atlasSpace: { ...ATLAS_SPACE },
    organs: organRows,
    layers: [...layers.values()].sort(
      (a, b) => LAYER_ORDER.indexOf(a.key) - LAYER_ORDER.indexOf(b.key),
    ),
    paths,
    pathNetworks: Object.fromEntries(
      PATH_KEYS.filter((key) => pathNetworks[key]).map((key) => [key, pathNetworks[key]]),
    ),
    illustrative: organRows
      .filter((organ) => organ.illustrative === true)
      .map((organ) => organ.slug),
  }
}

/** Regenerates the manifest from every fragment on disk. */
export function rebuildManifest() {
  const manifest = mergeFragments(listFragments())
  writeJsonAtomic(resolve(repoRoot, BP3D_MANIFEST), manifest)
  return manifest
}

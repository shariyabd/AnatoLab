#!/usr/bin/env node
/**
 * BodyParts3D → AnatoLab models — handover 19, contract C1.
 *
 *   node scripts/bp3d/build.mjs --group=<name> [--only=<slug>[,<slug>]]
 *       Builds every organ in scripts/bp3d/map/<name>.json into
 *       public/models/bp3d/organs/<slug>.glb, writes the group's fragment
 *       (scripts/bp3d/fragments/<name>.json) and re-merges
 *       public/models/bp3d/manifest.json.
 *
 *   node scripts/bp3d/build.mjs --layers [--only=skin,skeleton]
 *       Builds the full-body layers in scripts/bp3d/map/layers.json into
 *       public/models/bp3d/body/<layer>.glb (atlas space).
 *
 *   node scripts/bp3d/build.mjs --organs-layer
 *       Builds public/models/bp3d/body/organs.glb from the shipped organ GLBs
 *       (every organ in the merged manifest that no other layer already draws),
 *       in atlas space. Run it after every organ build.
 *
 *   node scripts/bp3d/build.mjs --paths
 *       Computes the Living Body flow networks (lib/path-networks.mjs) from the
 *       vessel, airway, gut and urinary meshes, checks every point lies inside
 *       the skin, and writes them to the "paths" fragment.
 *
 *   node scripts/bp3d/build.mjs --inspect=<FMA…|FJ…>[,…]
 *       Prints what a concept or element resolves to — for map authors.
 *
 *   node scripts/bp3d/build.mjs --search=<regex>
 *       Lists concepts and elements whose name matches — for map authors.
 *
 * Options: --source=<dir> (default $BP3D_SOURCE, else ~/.cache/anatolab/bp3d),
 *          --dry-run (resolve and report, write nothing), --no-manifest.
 */

import { existsSync, readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { parseArgs } from 'node:util'

import { readBudgets, readFitSize, repoRoot } from '../lib/config.mjs'
import { formatBytes } from '../lib/measure.mjs'
import { createIO } from '../lib/io.mjs'
import { FRAME_CONCEPT, createAtlasFrame, frameBoundsFromSource } from './lib/atlas.mjs'
import { buildLayer, buildOrgan, elementInAtlas } from './lib/build.mjs'
import { surfaceCentroid } from './lib/geometry.mjs'
import {
  MAP_DIR,
  listFragments,
  mergeFragments,
  rebuildManifest,
  writeFragment,
} from './lib/manifest.mjs'
import { buildOrgansLayerFromGlbs, readOrganInAtlas } from './lib/organs-layer.mjs'
import { buildPathNetworks, createGeometryOf, createInsideTest } from './lib/path-networks.mjs'
import { resolveOrgan, validateMap } from './lib/resolve.mjs'
import { defaultSourceDir, openSource } from './lib/source.mjs'

const { values: args } = parseArgs({
  options: {
    group: { type: 'string' },
    only: { type: 'string' },
    layers: { type: 'boolean' },
    'organs-layer': { type: 'boolean' },
    paths: { type: 'boolean' },
    inspect: { type: 'string' },
    search: { type: 'string' },
    source: { type: 'string' },
    'dry-run': { type: 'boolean' },
    'no-manifest': { type: 'boolean' },
    help: { type: 'boolean', short: 'h' },
  },
})

if (
  args.help ||
  (!args.group &&
    !args.layers &&
    !args['organs-layer'] &&
    !args.paths &&
    !args.inspect &&
    !args.search)
) {
  console.log(readFileSync(new URL(import.meta.url), 'utf8').split('*/')[0])
  process.exit(args.help ? 0 : 1)
}

const log = (message) => console.log(message)
const only = args.only
  ? new Set(
      args.only
        .split(',')
        .map((slug) => slug.trim())
        .filter(Boolean),
    )
  : null

const source = openSource(args.source ?? defaultSourceDir())
log(`source: ${source.root} (${source.listElements().length} elements)`)

// ---------------------------------------------------------------------------
// Map-author helpers.
// ---------------------------------------------------------------------------

if (args.inspect) {
  for (const token of args.inspect.split(',').map((t) => t.trim())) {
    const elements = [...source.expand(token)].sort()
    console.log(`\n${token} ${source.conceptName(token) ?? ''} — ${elements.length} element(s)`)
    for (const id of elements) {
      const info = source.elementInfo(id)
      console.log(
        `  ${id.padEnd(8)} ${String(info?.triangles ?? '').padStart(7)} tris  ${info?.fma ?? ''}  ${info?.name ?? ''}`,
      )
    }
  }
  process.exit(0)
}

if (args.search) {
  const pattern = new RegExp(args.search, 'i')
  const seen = new Set()
  console.log('\nelements:')
  for (const id of source.listElements()) {
    const info = source.elementInfo(id)
    if (info?.name && pattern.test(info.name)) {
      console.log(
        `  ${id.padEnd(8)} ${String(info.triangles).padStart(7)} tris  ${info.fma}  ${info.name}`,
      )
      seen.add(info.fma)
    }
  }
  console.log('\nconcepts (with element count):')
  for (const file of ['partof_parts_list_e.txt', 'isa_parts_list_e.txt']) {
    const path = resolve(source.root, file)
    if (!existsSync(path)) continue
    for (const line of readFileSync(path, 'utf8').split('\n').slice(1)) {
      const [concept, , name] = line.split('\t')
      if (!name || !pattern.test(name) || seen.has(concept)) continue
      seen.add(concept)
      const count = source.expand(concept).size
      if (count > 0) console.log(`  ${concept.padEnd(10)} ${String(count).padStart(4)}  ${name}`)
    }
  }
  process.exit(0)
}

// ---------------------------------------------------------------------------
// Builds.
// ---------------------------------------------------------------------------

const fitSize = readFitSize()
const budgets = readBudgets()
const frame = createAtlasFrame(frameBoundsFromSource(source))
const cache = new Map()

log(`atlas frame: ${frame.millimetresPerUnit.toFixed(2)} mm per unit; FIT_SIZE ${fitSize}`)

function readMap(name) {
  const path = resolve(repoRoot, MAP_DIR, `${name}.json`)
  if (!existsSync(path)) throw new Error(`No map file ${MAP_DIR}/${name}.json.`)
  return JSON.parse(readFileSync(path, 'utf8'))
}

let failed = false

if (args.group) {
  const map = readMap(args.group)
  const problems = validateMap(map, `${args.group}.json`)
  if (problems.length > 0) {
    console.error(problems.join('\n'))
    process.exit(1)
  }

  const organs = map.organs.filter((organ) => only === null || only.has(organ.slug))
  if (only !== null && organs.length !== only.size) {
    console.error(`--only names organs that ${args.group}.json does not contain.`)
    process.exit(1)
  }

  const rows = []

  for (const organ of organs) {
    const started = Date.now()
    try {
      if (args['dry-run']) {
        const { structures } = resolveOrgan(source, organ)
        log(`• ${organ.slug}: ${structures.length} structures`)
        for (const structure of structures) {
          log(
            `    ${structure.slug.padEnd(28)} ${structure.region ? `region of ${structure.region.of}` : `${structure.elements.length} element(s)`}`,
          )
        }
        continue
      }

      const row = await buildOrgan(source, frame, organ, { fitSize, budgets, cache, log })
      rows.push(row)
      log(
        `✓ ${organ.slug.padEnd(20)} ${formatBytes(row.bytes).padStart(9)}  ` +
          `${row.triangles.toLocaleString('en-GB').padStart(8)} tris  ` +
          `${row.structures.length} structures  ${Date.now() - started} ms`,
      )
    } catch (error) {
      failed = true
      console.error(`✗ ${organ.slug}: ${error.message}`)
    }
  }

  if (!args['dry-run'] && rows.length > 0) writeFragment(args.group, { organs: rows })
}

if (args.layers) {
  const map = readMap('layers')
  const layers = map.layers.filter((layer) => only === null || only.has(layer.key))
  const rows = []

  for (const layer of layers) {
    const started = Date.now()
    try {
      if (args['dry-run']) continue
      const row = await buildLayer(source, frame, layer, { cache, log })
      rows.push(row)
      log(
        `✓ layer ${layer.key.padEnd(10)} ${formatBytes(row.bytes).padStart(9)}  ` +
          `${row.triangles.toLocaleString('en-GB').padStart(8)} tris  ${row.nodes.length} nodes  ${Date.now() - started} ms`,
      )
    } catch (error) {
      failed = true
      console.error(`✗ layer ${layer.key}: ${error.message}`)
    }
  }

  if (!args['dry-run'] && rows.length > 0) writeFragment('layers', { layers: rows })
}

if (args['organs-layer']) {
  // Assembled from the shipped organ GLBs (lib/organs-layer.mjs), so the
  // procedural and lane-built organs are in the body too, with their colours.
  if (!args['dry-run']) {
    try {
      const settings = readMap('layers').organsLayer ?? {}
      const organRows = mergeFragments(listFragments()).organs
      const row = await buildOrgansLayerFromGlbs(organRows, {
        fitSize,
        triangleBudget: settings.triangleBudget ?? 400_000,
        byteBudget: settings.byteBudget ?? 6 * 1024 * 1024,
        log,
      })
      writeFragment('organs-layer', { layers: [row] })
      log(
        `✓ layer organs     ${formatBytes(row.bytes).padStart(9)}  ${row.triangles.toLocaleString('en-GB')} tris  ${row.nodes.length} organs`,
      )
    } catch (error) {
      failed = true
      console.error(`✗ organs layer: ${error.message}`)
    }
  }
}

if (args.paths && !args['dry-run']) {
  try {
    const started = Date.now()
    const element = (id) => elementInAtlas(source, frame, id, cache)
    const geometryOf = createGeometryOf(source, element)
    const insideBody = createInsideTest(geometryOf(FRAME_CONCEPT))
    const organRows = mergeFragments(listFragments()).organs
    const io = await createIO()
    const centres = new Map()
    for (const row of organRows.filter((row) => row.slug === 'stomach' || row.slug === 'liver')) {
      for (const part of await readOrganInAtlas(io, row, fitSize))
        centres.set(part.node, surfaceCentroid(part.mesh))
    }
    const structureCentre = (node) => {
      if (!centres.has(node)) throw new Error(`No shipped structure "${node}".`)
      return centres.get(node)
    }
    const nerveItems =
      readMap('layers').layers.find((layer) => layer.key === 'nerves')?.procedural ?? []

    const { networks, problems } = buildPathNetworks({
      geometryOf,
      structureCentre,
      nerveItems,
      insideBody,
      expand: (token) => source.expand(token),
      log,
    })
    for (const [key, network] of Object.entries(networks)) {
      log(
        `✓ path ${key.padEnd(18)} ${network.map((line) => `${line.id} ${line.points.length}`).join(' · ')}`,
      )
    }
    if (problems.length > 0) throw new Error(`points outside the body:\n  ${problems.join('\n  ')}`)

    const paths = Object.fromEntries(
      Object.entries(networks).map(([key, network]) => [key, network[0].points]),
    )
    writeFragment('paths', { paths, pathNetworks: networks })
    log(`  paths built in ${Date.now() - started} ms`)
  } catch (error) {
    failed = true
    console.error(`✗ paths: ${error.message}`)
  }
}

if (
  !args['dry-run'] &&
  !args['no-manifest'] &&
  (args.group || args.layers || args['organs-layer'] || args.paths)
) {
  const manifest = rebuildManifest()
  log(
    `manifest: ${manifest.organs.length} organ(s), ${manifest.layers.length} layer(s) → public/models/bp3d/manifest.json`,
  )
}

process.exit(failed ? 1 : 0)

#!/usr/bin/env node
/**
 * Builds every organ of the frame-repro group (handover 19, lane
 * A1-MAP-FRAME-REPRO) and writes the group's manifest fragment.
 *
 *   node scripts/bp3d/procedural/frame-repro.mjs [--only=<slug>,…] [--no-manifest]
 *
 * Map organs — scripts/bp3d/map/frame-repro.json: skull, rib-cage,
 *   vertebral-column, pelvis, hand, biceps-brachii, testes, prostate-gland, penis.
 *   Resolved and partitioned by the core pipeline (organGeometry), then written
 *   with one material per tissue (`tissue` on the organ / structure). Geometry,
 *   anchors and placement equal `build.mjs --group=frame-repro`; only the
 *   colours differ, so either command leaves a valid manifest.
 * Custom organs — the map format cannot express them:
 *   skin          BodyParts3D FJ2810 divided by landmark rules (skin.mjs)
 *   knee-joint    BodyParts3D bones cut to the joint + illustrative soft tissue (knee-joint.mjs)
 *   uterus, ovaries, uterine-tubes, vagina
 *                 procedural, illustrative, own work (female-pelvis.mjs; decision D7)
 *
 * Rows go to scripts/bp3d/fragments/frame-repro.json through the pipeline's
 * writeFragment (rows replaced by slug), then the manifest is re-merged.
 * Options: --source=<dir> (default $BP3D_SOURCE), --no-manifest.
 */

import { existsSync, readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { parseArgs } from 'node:util'

import { readBudgets, readFitSize, repoRoot } from '../../lib/config.mjs'
import { formatBytes } from '../../lib/measure.mjs'
import { createAtlasFrame, frameBoundsFromSource } from '../lib/atlas.mjs'
import { organGeometry } from '../lib/build.mjs'
import { MAP_DIR, rebuildManifest, writeFragment } from '../lib/manifest.mjs'
import { validateMap } from '../lib/resolve.mjs'
import { defaultSourceDir, openSource } from '../lib/source.mjs'
import { FEMALE_ORGANS, femaleLayout } from './female-pelvis.mjs'
import { buildOrganFromParts, TISSUES } from './frame-repro-kit.mjs'
import { KNEE_ORGAN, kneeParts } from './knee-joint.mjs'
import { SKIN_ORGAN, skinParts } from './skin.mjs'

export const GROUP = 'frame-repro'

const { values: args } = parseArgs({
  options: {
    only: { type: 'string' },
    source: { type: 'string' },
    'no-manifest': { type: 'boolean' },
    help: { type: 'boolean', short: 'h' },
  },
})

if (args.help) {
  console.log(readFileSync(new URL(import.meta.url), 'utf8').split('*/')[0])
  process.exit(0)
}

const only = args.only
  ? new Set(
      args.only
        .split(',')
        .map((slug) => slug.trim())
        .filter(Boolean),
    )
  : null
const wanted = (slug) => only === null || only.has(slug)
const log = (message) => console.log(message)

const source = openSource(args.source ?? defaultSourceDir())
const frame = createAtlasFrame(frameBoundsFromSource(source))
const fitSize = readFitSize()
const budgets = readBudgets()
const cache = new Map()

const mapPath = resolve(repoRoot, MAP_DIR, `${GROUP}.json`)
if (!existsSync(mapPath)) throw new Error(`No map file ${MAP_DIR}/${GROUP}.json.`)
const map = JSON.parse(readFileSync(mapPath, 'utf8'))
const problems = validateMap(map, `${GROUP}.json`)
for (const organ of map.organs) {
  for (const key of [organ.tissue, ...organ.structures.map((structure) => structure.tissue)]) {
    if (key !== undefined && !TISSUES[key]) problems.push(`${organ.slug}: unknown tissue "${key}".`)
  }
}
if (problems.length > 0) {
  console.error(problems.join('\n'))
  process.exit(1)
}

const custom = [
  { organ: SKIN_ORGAN, provenance: 'bp3d', parts: () => skinParts(source, frame, cache) },
  { organ: KNEE_ORGAN, provenance: 'hybrid', parts: () => kneeParts(source, frame, cache) },
  ...FEMALE_ORGANS.map((organ) => ({
    organ,
    provenance: 'procedural',
    parts: () => organ.build(femaleLayout(source, frame, cache)),
  })),
]

const known = new Set([
  ...map.organs.map((organ) => organ.slug),
  ...custom.map((entry) => entry.organ.slug),
])
const unknown = [...(only ?? [])].filter((slug) => !known.has(slug))
if (unknown.length > 0) {
  console.error(`Not in the ${GROUP} group: ${unknown.join(', ')}`)
  process.exit(1)
}

const rows = []
let failed = false

async function run(slug, build) {
  const started = Date.now()
  try {
    const row = await build()
    rows.push(row)
    log(
      `✓ ${slug.padEnd(20)} ${formatBytes(row.bytes).padStart(9)}  ` +
        `${row.triangles.toLocaleString('en-GB').padStart(8)} tris  ${row.structures.length} structures  ` +
        `${row.registerId}${row.illustrative ? ' illustrative' : ''}  ${Date.now() - started} ms`,
    )
  } catch (error) {
    failed = true
    console.error(`✗ ${slug}: ${error.stack ?? error.message}`)
  }
}

for (const organ of map.organs.filter((candidate) => wanted(candidate.slug))) {
  await run(organ.slug, async () => {
    const { resolved, meshes } = organGeometry(source, frame, organ, cache)
    const bySlug = new Map(organ.structures.map((structure) => [structure.slug, structure]))
    const parts = resolved.structures.map((structure) => ({
      slug: structure.slug,
      name: structure.name,
      fma: structure.fma,
      mesh: meshes.get(structure.slug).mesh,
      lockBorder: meshes.get(structure.slug).lockBorder,
      tissue: bySlug.get(structure.slug)?.tissue ?? organ.tissue ?? 'bone',
      elements: structure.elements,
      region: structure.region !== null,
    }))
    return buildOrganFromParts(organ, parts, { fitSize, budgets, provenance: 'bp3d', log })
  })
}

for (const entry of custom.filter((candidate) => wanted(candidate.organ.slug))) {
  await run(entry.organ.slug, () =>
    buildOrganFromParts(entry.organ, entry.parts(), {
      fitSize,
      budgets,
      provenance: entry.provenance,
      log,
    }),
  )
}

if (rows.length > 0) writeFragment(GROUP, { organs: rows })
if (rows.length > 0 && !args['no-manifest']) {
  const manifest = rebuildManifest()
  log(
    `manifest: ${manifest.organs.length} organ(s), ${manifest.layers.length} layer(s), illustrative: ${manifest.illustrative.join(', ') || '—'}`,
  )
}

process.exit(failed ? 1 : 0)

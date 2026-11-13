#!/usr/bin/env node
/**
 * The viscera organs that `scripts/bp3d/build.mjs --group=viscera` cannot build
 * from a map file alone — handover 19, lane A1-MAP-VISCERA.
 *
 *   node scripts/bp3d/procedural/viscera-build.mjs [--only=tonsils,thyroid-gland]
 *        [--source=<dir>] [--no-manifest] [--atlas-out=<dir>]
 *
 * | organ                | why it is built here                                                  |
 * | -------------------- | --------------------------------------------------------------------- |
 * | `thyroid-gland`      | no thyroid tissue in BodyParts3D 4.0; lobes, isthmus, pyramidal lobe  |
 * |                      | and superior arteries procedural, inferior arteries real              |
 * | `parathyroid-glands` | no parathyroid geometry; wholly procedural                            |
 * | `tonsils`            | no tonsillar tissue; the ring is procedural, tongue and uvula real    |
 * | `lymphatic-system`   | no lymph nodes or vessels; network procedural, spleen and thymus real |
 * | `salivary-glands`    | no parotid gland or ducts; submandibular and sublingual glands real   |
 *
 * Every other viscera organ is plain BodyParts3D and lives in
 * scripts/bp3d/map/viscera.json. Rows from both go into the same fragment,
 * `scripts/bp3d/fragments/viscera.json`, through the pipeline's `writeFragment`
 * (rows replaced by slug), so neither build overwrites the other's organs; the
 * manifest is then re-merged from every fragment.
 *
 * `--atlas-out` also writes each organ in atlas space to <dir>/<slug>.glb for
 * composite QA renders; those files are never named by the manifest, so keep
 * them out of public/models/bp3d.
 */

import { resolve } from 'node:path'
import { parseArgs } from 'node:util'

import { readBudgets, readFitSize } from '../../lib/config.mjs'
import { formatBytes } from '../../lib/measure.mjs'
import { createAtlasFrame, frameBoundsFromSource } from '../lib/atlas.mjs'
import { rebuildManifest, writeFragment } from '../lib/manifest.mjs'
import { defaultSourceDir, openSource } from '../lib/source.mjs'
import { createVisceraContext, writeVisceraOrgan } from './viscera-common.mjs'

export const GROUP = 'viscera'

/** Organ modules, in build order. Each exports `build(context)` → organ spec. */
const MODULES = {
  'thyroid-gland': './thyroid-gland.mjs',
  'parathyroid-glands': './parathyroid-glands.mjs',
  tonsils: './tonsils.mjs',
  'lymphatic-system': './lymphatic-system.mjs',
  'salivary-glands': './salivary-glands.mjs',
}

const { values: args } = parseArgs({
  options: {
    only: { type: 'string' },
    source: { type: 'string' },
    'no-manifest': { type: 'boolean' },
    'atlas-out': { type: 'string' },
  },
})

const only = args.only
  ? args.only
      .split(',')
      .map((slug) => slug.trim())
      .filter(Boolean)
  : Object.keys(MODULES)

const unknown = only.filter((slug) => !MODULES[slug])
if (unknown.length > 0) {
  console.error(`Not built here: ${unknown.join(', ')}. Known: ${Object.keys(MODULES).join(', ')}`)
  process.exit(1)
}

const source = openSource(args.source ?? defaultSourceDir())
const frame = createAtlasFrame(frameBoundsFromSource(source))
const context = createVisceraContext(source, frame)
const fitSize = readFitSize()
const budgets = readBudgets()
const log = (message) => console.log(message)
const atlasOut = args['atlas-out'] ? resolve(args['atlas-out']) : undefined

console.log(`source: ${source.root}; FIT_SIZE ${fitSize}`)

const rows = []
let failed = false

for (const slug of only) {
  const started = Date.now()
  try {
    const module = await import(MODULES[slug])
    const spec = module.build(context)
    const row = await writeVisceraOrgan(spec, { fitSize, budgets, log, atlasOut })
    rows.push(row)
    log(
      `✓ ${slug.padEnd(20)} ${formatBytes(row.bytes).padStart(9)}  ` +
        `${row.triangles.toLocaleString('en-GB').padStart(8)} tris  ` +
        `${row.structures.length} structures${row.illustrative ? '  (illustrative)' : ''}  ` +
        `${Date.now() - started} ms`,
    )
  } catch (error) {
    failed = true
    console.error(`✗ ${slug}: ${error.stack ?? error.message}`)
  }
}

if (rows.length > 0) writeFragment(GROUP, { organs: rows })

if (!args['no-manifest'] && rows.length > 0) {
  const manifest = rebuildManifest()
  log(`manifest: ${manifest.organs.length} organ(s) → public/models/bp3d/manifest.json`)
}

process.exit(failed ? 1 : 0)

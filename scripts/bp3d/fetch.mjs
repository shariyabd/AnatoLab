#!/usr/bin/env node
/**
 * Downloads the BodyParts3D 4.0 archive and FMA index files into a source
 * directory OUTSIDE the repository (docs/asset-register.md BPD-01, BPD-02), and
 * unzips them into the layout scripts/bp3d/lib/source.mjs expects.
 *
 *   node scripts/bp3d/fetch.mjs [--source=<dir>] [--no-isa]
 *
 * Default directory: $BP3D_SOURCE, else ~/.cache/anatolab/bp3d. Idempotent: a
 * file already present at the expected size is not downloaded again.
 *
 * `--no-isa` skips the 143 MB is-a archive. Without it the source has only the
 * 1,258 part-of elements — no spleen, no testis, almost no named muscles and no
 * peripheral nerves — so the body layers need it.
 */

import { execFileSync } from 'node:child_process'
import { createWriteStream, existsSync, mkdirSync, statSync } from 'node:fs'
import { join, resolve } from 'node:path'
import { Readable } from 'node:stream'
import { pipeline } from 'node:stream/promises'
import { parseArgs } from 'node:util'

import { repoRoot } from '../lib/config.mjs'
import { defaultSourceDir } from './lib/source.mjs'

const BASE = 'https://dbarchive.biosciencedbc.jp/data/bodyparts3d/LATEST'

/** name → expected byte size where it is pinned by the adoption record. */
const ARCHIVES = [
  { name: 'partof_BP3D_4.0_obj_99.zip', bytes: 64_888_505, directory: 'partof_BP3D_4.0_obj_99' },
  {
    name: 'isa_BP3D_4.0_obj_99.zip',
    bytes: null,
    directory: 'isa_BP3D_4.0_obj_99',
    optional: 'isa',
  },
]
const TABLES = [
  'partof_element_parts.txt',
  'partof_parts_list_e.txt',
  'partof_inclusion_relation_list.txt',
  'isa_element_parts.txt',
  'isa_parts_list_e.txt',
  'isa_inclusion_relation_list.txt',
]

const { values: args } = parseArgs({
  options: { source: { type: 'string' }, 'no-isa': { type: 'boolean' } },
})

const root = resolve(args.source ?? defaultSourceDir())

if (root === repoRoot || root.startsWith(`${repoRoot}/`)) {
  console.error(
    'The BodyParts3D source must live outside the repository (docs/asset-register.md BPD-01).',
  )
  process.exit(1)
}

mkdirSync(root, { recursive: true })

async function download(name, expectedBytes) {
  const target = join(root, name)

  if (existsSync(target) && (expectedBytes === null || statSync(target).size === expectedBytes)) {
    console.log(`= ${name} already present`)
    return target
  }

  console.log(`↓ ${name}`)
  const response = await fetch(`${BASE}/${name}`)
  if (!response.ok || !response.body) throw new Error(`${name}: HTTP ${response.status}`)

  await pipeline(Readable.fromWeb(response.body), createWriteStream(target))

  const size = statSync(target).size
  if (expectedBytes !== null && size !== expectedBytes) {
    throw new Error(
      `${name}: ${size} bytes, expected ${expectedBytes} — the archive has changed; re-read its licence before using it.`,
    )
  }

  return target
}

for (const table of TABLES) await download(table, null)

for (const archive of ARCHIVES) {
  if (archive.optional === 'isa' && args['no-isa']) continue

  const path = await download(archive.name, archive.bytes)
  if (!existsSync(join(root, archive.directory))) {
    console.log(`⇲ unzipping ${archive.name}`)
    execFileSync('unzip', ['-q', '-o', path, '-d', root], { stdio: 'inherit' })
  }
}

console.log(
  `\nSource ready: ${root}\nBuild with BP3D_SOURCE=${root} node scripts/bp3d/build.mjs --group=<name>`,
)

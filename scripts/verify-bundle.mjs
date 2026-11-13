#!/usr/bin/env node
/**
 * Enforces the initial-JavaScript budget and the chunking it depends on —
 * docs/architecture.md §15.1, and one of handover 14's release checks.
 *
 * The budget is "initial page JS, excluding the Three.js chunk, under 200 KB
 * gzip". Three parts of that sentence are load-bearing, and this script is
 * mostly the business of getting them right:
 *
 * - **Initial** means what the browser must download and execute before the
 *   page it asked for can render: the Inertia entry, that page's own chunk,
 *   and everything either of them imports statically. A dynamic import is not
 *   initial — that is the whole reason for splitting one.
 * - **Excluding the Three.js chunk** means the 3D layer: the `three`,
 *   `three-addons` and `gsap` chunks vite.config.ts splits out, plus the viewer
 *   bridge (useAnatomyViewer) and whatever it pulls in statically. A page that
 *   shows a viewer is measured on everything except the 3D layer it loads to
 *   show one.
 * - **Gzip**, because that is what crosses the network. Measured at level 9,
 *   which is within a couple of percent of what a server will send and does
 *   not require guessing at one.
 *
 * The budget alone would pass a build that had quietly stopped splitting, so
 * the chunking is asserted too:
 *
 * 1. exactly one `three` chunk exists, and no other chunk carries a copy of
 *    three.js core — the organ viewer and the body atlas must share it;
 * 2. the entry's static graph contains no 3D chunk, so pages without a viewer
 *    never download three.js;
 * 3. a `vendor` chunk (vue, @inertiajs, axios) exists and is loaded by the
 *    entry, so repeat visits and app-only deploys reuse it from cache;
 * 4. the glTF loader, the meshopt/Draco/KTX2 decoders and the Basis transcoder
 *    are reachable only through dynamic imports — no page loads them up front.
 *
 * The budget is read from config/anatomy.php, like the model budgets, so the
 * number lives in one place (scripts/lib/config.mjs).
 *
 * Usage:
 *   npm run build && node scripts/verify-bundle.mjs
 *   node scripts/verify-bundle.mjs --json            machine-readable, for a report
 *   node scripts/verify-bundle.mjs --build-dir DIR   verify a build written elsewhere
 */

import { existsSync, readFileSync } from 'node:fs'
import { gzipSync } from 'node:zlib'
import { resolve } from 'node:path'
import { parseArgs } from 'node:util'

import { BUILD_DIR, readBudgets, repoRoot } from './lib/config.mjs'

/**
 * The manual chunks vite.config.ts names. Vite keys them `_<name>-<hash>.js`
 * in the manifest; the hash changes with the content, the stem does not.
 */
const chunkKey = (name) => new RegExp(`^_${name}-[A-Za-z0-9_-]{8}\\.js$`)

const THREE_CORE = chunkKey('three')
const THREE_3D_LAYER = [THREE_CORE, chunkKey('three-addons'), chunkKey('gsap')]
const VENDOR = chunkKey('vendor')

/**
 * The viewer bridge. Invariant 3 makes resources/js/anatomy/ reachable only
 * through it (and the atlas composable), so its static closure is viewer code.
 * Matched loosely enough to survive Vite emitting it under its source path,
 * which is what happens if only one page ever imports it.
 */
const VIEWER_BRIDGE =
  /(^|\/)_?useAnatomyViewer[.-][^/]*\.js$|^resources\/js\/composables\/useAnatomyViewer\.ts$/

/** Loaders and decoders that must stay behind a dynamic import. */
const ON_DEMAND = /gltfLoader|GLTFLoader|KTX2Loader|DRACOLoader|draco|meshopt|basis_transcoder/i

/**
 * three.js core registers itself as `window.__THREE__` (src/Three.Core.js).
 * A second chunk containing the string is a second copy of three.js.
 */
const THREE_SIGNATURE = '__THREE__'

const failures = []

function readBuilt(buildDir, file) {
  const path = resolve(buildDir, file)

  if (!existsSync(path)) {
    failures.push(`${file} is in the build manifest but not on disk`)

    return null
  }

  return readFileSync(path)
}

function sizes(buildDir, file) {
  const contents = readBuilt(buildDir, file)

  if (contents === null) return { raw: 0, gzip: 0 }

  return { raw: contents.byteLength, gzip: gzipSync(contents, { level: 9 }).byteLength }
}

/**
 * Every chunk the browser loads before `key` can run: the chunk itself and its
 * static imports, transitively. Dynamic imports are deliberately not followed.
 */
function staticClosure(manifest, key, seen = new Set()) {
  if (seen.has(key)) return seen

  const chunk = manifest[key]

  if (chunk === undefined) {
    failures.push(`the build manifest references "${key}", which it does not contain`)

    return seen
  }

  seen.add(key)

  for (const imported of chunk.imports ?? []) staticClosure(manifest, imported, seen)

  return seen
}

function formatBytes(bytes) {
  return `${(bytes / 1024).toFixed(1)} KB`
}

function main() {
  const { values } = parseArgs({
    options: {
      json: { type: 'boolean', default: false },
      'build-dir': { type: 'string', default: BUILD_DIR },
    },
  })

  const buildDir = resolve(repoRoot, values['build-dir'])
  const manifestPath = resolve(buildDir, 'manifest.json')

  if (!existsSync(manifestPath)) {
    console.error(
      `\n  ✗ ${manifestPath} is missing. Run \`npm run build\` before verifying the bundle.\n`,
    )
    process.exit(1)
  }

  const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'))
  const budget = readBudgets().maxInitialJsGzipBytes
  const keys = Object.keys(manifest)
  const jsKeys = keys.filter((key) => manifest[key].file.endsWith('.js'))

  const entry = keys.find((key) => manifest[key].isEntry === true && key.endsWith('.ts'))

  if (entry === undefined) {
    console.error('\n  ✗ the build manifest has no JavaScript entry point.\n')
    process.exit(1)
  }

  // Everything the entry itself costs. Computed first because shared chunks
  // statically import the entry back (it hosts Vite's preload helper) and the
  // viewer bridge imports `vendor`; excluding those along with Three.js would
  // credit every page with bytes it certainly does pay.
  const entryChunks = staticClosure(manifest, entry)

  // ── 1. One three.js, shared by both viewers ───────────────────────────────
  const threeCores = keys.filter((key) => THREE_CORE.test(key))

  if (threeCores.length !== 1) {
    failures.push(
      `expected exactly one "three" chunk, found ${String(threeCores.length)}. ` +
        'vite.config.ts manualChunks should put three/build and three/src in one chunk.',
    )
  }

  const threeCopies = jsKeys.filter((key) =>
    readBuilt(buildDir, manifest[key].file)?.includes(THREE_SIGNATURE),
  )

  for (const key of threeCopies) {
    if (!THREE_CORE.test(key)) {
      failures.push(
        `${manifest[key].file} contains a copy of three.js core outside the "three" chunk — ` +
          'the organ viewer and the body atlas would download it twice',
      )
    }
  }

  // ── The 3D layer, excluded from the budget ────────────────────────────────
  const threeSeeds = keys.filter(
    (key) => VIEWER_BRIDGE.test(key) || THREE_3D_LAYER.some((pattern) => pattern.test(key)),
  )

  const threeChunks = new Set()
  for (const seed of threeSeeds) {
    for (const key of staticClosure(manifest, seed)) {
      if (!entryChunks.has(key)) threeChunks.add(key)
    }
  }

  // ── 2. Pages without a viewer never download three.js ─────────────────────
  for (const key of entryChunks) {
    if (threeChunks.has(key) || THREE_3D_LAYER.some((pattern) => pattern.test(key))) {
      failures.push(
        `the entry statically imports ${manifest[key].file}: every page would download the 3D layer`,
      )
    }
  }

  // ── 3. Vendor split and loaded by the entry ───────────────────────────────
  const vendor = keys.find((key) => VENDOR.test(key))

  if (vendor === undefined) {
    failures.push('no "vendor" chunk — vue/@inertiajs/axios are no longer split from app code')
  } else if (!entryChunks.has(vendor)) {
    failures.push('the "vendor" chunk is not a static import of the entry')
  }

  // ── Per-page initial JS ───────────────────────────────────────────────────
  // Every page is measured, not just the heaviest: the budget is per page, and
  // "the average page is fine" is not the claim docs/architecture.md §15.1
  // makes.
  const gzipOf = new Map()
  const gzipped = (key) => {
    if (!gzipOf.has(key)) gzipOf.set(key, sizes(buildDir, manifest[key].file).gzip)

    return gzipOf.get(key)
  }

  const pages = keys.filter((key) => key.startsWith('resources/js/Pages/'))

  const rows = pages
    .map((page) => {
      const closure = staticClosure(manifest, page)
      for (const key of entryChunks) closure.add(key)

      // ── 4. Decoders only on demand ──────────────────────────────────────
      for (const key of closure) {
        if (ON_DEMAND.test(key) || ON_DEMAND.test(manifest[key].file)) {
          failures.push(
            `${page.replace('resources/js/Pages/', '')} statically loads ${manifest[key].file}; ` +
              'loaders and decoders must stay behind a dynamic import',
          )
        }
      }

      const uses3d = [...closure].some((key) => threeChunks.has(key))
      const counted = [...closure].filter((key) => !threeChunks.has(key))
      const bytes = counted.reduce((total, key) => total + gzipped(key), 0)

      return {
        page: page.replace('resources/js/Pages/', ''),
        bytes,
        chunks: counted.length,
        uses3d,
      }
    })
    .sort((a, b) => b.bytes - a.bytes)

  for (const row of rows) {
    if (row.bytes > budget) {
      failures.push(
        `${row.page}: ${formatBytes(row.bytes)} of initial JS, over the ` +
          `${formatBytes(budget)} budget`,
      )
    }
  }

  const threeBytes = [...threeChunks].reduce((total, key) => total + gzipped(key), 0)

  // The named chunks, for the report.
  const named = [
    ['entry', entry],
    ['vendor', vendor],
    ['three', threeCores[0]],
    ...[['three-addons'], ['gsap']].map(([name]) => [
      name,
      keys.find((key) => chunkKey(name).test(key)),
    ]),
    ...jsKeys.filter((key) => ON_DEMAND.test(key)).map((key) => ['on demand', key]),
  ]
    .filter(([, key]) => key !== undefined)
    .map(([role, key]) => ({
      role,
      file: manifest[key].file,
      ...sizes(buildDir, manifest[key].file),
    }))

  if (values.json) {
    console.log(
      JSON.stringify(
        {
          budgetBytes: budget,
          threeLayerBytes: threeBytes,
          chunks: named,
          worst: rows[0] ?? null,
          pages: rows,
          failures,
        },
        null,
        2,
      ),
    )
    process.exit(failures.length === 0 ? 0 : 1)
  }

  console.log(`\nNamed chunks`)
  for (const chunk of named) {
    console.log(
      `  ${chunk.role.padEnd(14)}${chunk.file.replace('assets/', '').padEnd(40)}` +
        `${formatBytes(chunk.raw).padStart(10)} raw ${formatBytes(chunk.gzip).padStart(10)} gzip`,
    )
  }

  console.log(`\nInitial JS per page, gzipped, excluding the 3D layer`)
  console.log(`  budget: ${formatBytes(budget)}`)
  console.log(
    `  3D layer (three + addons + gsap + viewer, not counted): ${formatBytes(threeBytes)}`,
  )
  console.log(
    `  pages that load it: ${String(rows.filter((row) => row.uses3d).length)} of ${String(rows.length)}\n`,
  )

  for (const row of rows.slice(0, 5)) {
    console.log(
      `  ${row.bytes > budget ? '✗' : '✓'} ${row.page.padEnd(28)}` +
        `${formatBytes(row.bytes).padStart(10)}  (${String(row.chunks)} chunks)` +
        `${row.uses3d ? '  + 3D layer' : ''}`,
    )
  }

  if (rows.length > 5) console.log(`    … ${String(rows.length - 5)} more, all smaller\n`)
  else console.log('')

  if (failures.length === 0) {
    console.log(`  ✓ ${String(rows.length)} pages within budget; chunking as expected\n`)
    process.exit(0)
  }

  console.error(`\n  ✗ ${String(failures.length)} failure${failures.length === 1 ? '' : 's'}:`)
  for (const failure of failures) console.error(`      ${failure}`)
  console.error('')
  process.exit(1)
}

main()

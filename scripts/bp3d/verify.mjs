#!/usr/bin/env node
/**
 * Re-verifies everything under public/models/bp3d against its manifest —
 * handover 19 contract C1. Reads the files, never the build's word for them.
 *
 *   node scripts/bp3d/verify.mjs
 *
 * Organs:  file exists · sha256 and bytes match · < 2 MB and < 150k triangles
 *          (config/anatomy.php) · longest axis = FIT_SIZE, centred · one root node
 *          named <slug> · every mesh node named <slug>__<structure> · the nodes
 *          are exactly the manifest's structures · anchors inside the FIT cube ·
 *          placement finite and inside the body · illustrative flags agree: the
 *          GLB's node extras = the manifest's illustrative structures; the row is
 *          `illustrative` (with a PRC-* illustrativeRegisterId) exactly when any
 *          structure is, and is then in the top-level `illustrative` list.
 * Layers:  file exists · sha256 and bytes match · per-layer byte budget
 *          (scripts/bp3d/map/layers.json) · every mesh node <layer>__<part> (or,
 *          in the organs layer, <organ>__<structure> under <organ>) · geometry
 *          inside atlas space · all layers together ≤ 16 MB · in the organs
 *          layer, the illustrative node list = the GLB's flagged nodes, and
 *          each organ entry is illustrative exactly when its organ row is.
 * Paths:   every contract key present; known keys; every point of every path
 *          and path-network polyline inside atlas space AND inside the body
 *          (enclosed by the shipped skin layer); each network starts with
 *          "main" = paths[key]; joined branches start/end on their parent.
 * Files:   no GLB under public/models/bp3d that the manifest does not name;
 *          the manifest equals the merge of scripts/bp3d/fragments/*.json;
 *          registerId has a row in docs/asset-register.md; every shipped file
 *          has a line in its §7 "Shipped files" table naming its register rows.
 */

import { existsSync, readFileSync, readdirSync } from 'node:fs'
import { join, resolve } from 'node:path'

import { readBudgets, readFitSize, repoRoot } from '../lib/config.mjs'
import { createIO } from '../lib/io.mjs'
import {
  checkNormalisation,
  countTriangles,
  formatBytes,
  hashFile,
  measureBounds,
} from '../lib/measure.mjs'
import {
  describeStructureExport,
  diffStructureNodes,
  parseStructureNodeName,
} from '../lib/structureNodes.mjs'
import { dequantize } from '@gltf-transform/functions'

import { ATTRIBUTION_SHIPPED } from './lib/glb.mjs'
import { mergeMeshes } from './lib/geometry.mjs'
import { createInsideTest } from './lib/paths.mjs'
import {
  BP3D_DIR,
  BP3D_MANIFEST,
  MAP_DIR,
  PATH_KEYS,
  listFragments,
  mergeFragments,
} from './lib/manifest.mjs'

/** All body layers together (handover 19 C1). */
export const TOTAL_LAYER_BYTES = 16 * 1024 * 1024
/** Atlas space is 10 units tall; nothing may sit meaningfully outside it. */
const ATLAS_LIMIT = 5.05

const failures = []
const fail = (message) => failures.push(message)

const fitSize = readFitSize()
const budgets = readBudgets()
const manifestPath = resolve(repoRoot, BP3D_MANIFEST)

if (!existsSync(manifestPath)) {
  console.error(`✗ ${BP3D_MANIFEST} does not exist. Run node scripts/bp3d/build.mjs first.`)
  process.exit(1)
}

const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'))
const io = await createIO()

// --- Manifest header ---------------------------------------------------------

if (manifest.version !== 1) fail(`manifest version is ${manifest.version}, expected 1`)
if (!Array.isArray(manifest.attribution) || !manifest.attribution.includes(ATTRIBUTION_SHIPPED)) {
  fail('manifest attribution does not carry the CC BY-SA 2.1 JP string verbatim')
}
const atlas = manifest.atlasSpace ?? {}
if (
  atlas.height !== 10 ||
  atlas.soles !== -5 ||
  atlas.crown !== 5 ||
  atlas.leftIsPositiveX !== true ||
  atlas.anteriorIsPositiveZ !== true
) {
  fail('manifest atlasSpace is not {height 10, soles −5, crown 5, +x left, +z anterior}')
}

const register = readFileSync(resolve(repoRoot, 'docs/asset-register.md'), 'utf8')
if (!register.includes(manifest.registerId ?? '∅'))
  fail(`registerId ${manifest.registerId} has no row in docs/asset-register.md`)

const inAtlas = (point) =>
  point.length === 3 && point.every((n) => Number.isFinite(n) && Math.abs(n) <= ATLAS_LIMIT)

async function readChecked(row, label) {
  const path = resolve(repoRoot, 'public', row.file)
  if (!existsSync(path)) {
    fail(`${label}: ${row.file} does not exist`)
    return null
  }

  const bytes = readFileSync(path)
  if (bytes.byteLength !== row.bytes)
    fail(`${label}: ${bytes.byteLength} bytes on disk, manifest says ${row.bytes}`)
  if (row.sha256 && (await hashFile(path)) !== row.sha256)
    fail(`${label}: sha256 does not match the manifest`)

  return io.readBinary(new Uint8Array(bytes))
}

// --- Organs ------------------------------------------------------------------

const referenced = new Set()
const report = []

for (const organ of manifest.organs ?? []) {
  const label = `organ ${organ.slug}`
  if (organ.file.startsWith('models/bp3d/')) referenced.add(organ.file)

  const document = await readChecked(organ, label)
  if (!document) continue

  const triangles = countTriangles(document)
  if (triangles !== organ.triangles)
    fail(`${label}: ${triangles} triangles, manifest says ${organ.triangles}`)
  if (triangles > budgets.maxTriangles)
    fail(`${label}: ${triangles} triangles exceeds ${budgets.maxTriangles}`)
  if (organ.bytes > budgets.maxModelBytes)
    fail(`${label}: ${formatBytes(organ.bytes)} exceeds ${formatBytes(budgets.maxModelBytes)}`)

  const normalisation = checkNormalisation(measureBounds(document), fitSize)
  if (!normalisation.ok) fail(`${label}: ${normalisation.failures.join('; ')}`)

  const described = describeStructureExport(document, organ.slug)
  for (const problem of described.failures) fail(`${label}: ${problem}`)
  if (described.rootNode !== organ.slug)
    fail(`${label}: root node is "${described.rootNode}", expected "${organ.slug}"`)

  const { missing, extra } = diffStructureNodes(
    organ.structures.map((structure) => structure.node),
    described.structureNodes,
  )
  if (missing.length > 0)
    fail(`${label}: manifest structures missing from the file: ${missing.join(', ')}`)
  if (extra.length > 0)
    fail(`${label}: nodes in the file the manifest does not list: ${extra.join(', ')}`)

  const half = fitSize / 2 + fitSize * 0.002
  for (const structure of organ.structures) {
    if (!structure.anchor?.every((n) => Number.isFinite(n) && Math.abs(n) <= half)) {
      fail(`${label}: anchor of ${structure.node} is outside the FIT cube`)
    }
  }

  // Illustrative flags: one truth, stated the same way in the file and the manifest.
  const flaggedNodes = document
    .getRoot()
    .listNodes()
    .filter((node) => node.getExtras()?.illustrative === true)
    .map((node) => node.getName())
    .filter((name) => parseStructureNodeName(name) !== null)
    .sort()
  const flaggedRows = organ.structures
    .filter((structure) => structure.illustrative === true)
    .map((structure) => structure.node)
    .sort()
  if (JSON.stringify(flaggedNodes) !== JSON.stringify(flaggedRows))
    fail(`${label}: illustrative structures differ between the GLB node extras and the manifest`)
  const anyIllustrative = flaggedRows.length > 0
  if ((organ.illustrative === true) !== anyIllustrative)
    fail(
      `${label}: illustrative is ${organ.illustrative ?? 'unset'}, but ${flaggedRows.length} structure(s) are illustrative`,
    )
  if (anyIllustrative && !/^PRC-\d+$/.test(organ.illustrativeRegisterId ?? ''))
    fail(`${label}: illustrative, but illustrativeRegisterId is not a PRC-* register row`)
  if ((manifest.illustrative ?? []).includes(organ.slug) !== anyIllustrative)
    fail(`${label}: the top-level illustrative list disagrees with the organ row`)

  const { position, size, rotation } = organ.placement ?? {}
  if (!position || !inAtlas(position))
    fail(`${label}: placement.position is missing or outside atlas space`)
  if (!(size > 0 && size <= 10)) fail(`${label}: placement.size ${size} is not within 0…10`)
  if (!Array.isArray(rotation) || rotation.length !== 3)
    fail(`${label}: placement.rotation must be [x, y, z]`)

  report.push(
    `  ${organ.slug.padEnd(22)} ${formatBytes(organ.bytes).padStart(9)}  ${triangles.toLocaleString('en-GB').padStart(8)} tris  ${organ.structures.length} structures`,
  )
}

// --- Layers ------------------------------------------------------------------

const layerBudgets = new Map()
const layersMapPath = resolve(repoRoot, MAP_DIR, 'layers.json')
if (existsSync(layersMapPath)) {
  const layersMap = JSON.parse(readFileSync(layersMapPath, 'utf8'))
  for (const layer of layersMap.layers ?? []) layerBudgets.set(layer.key, layer.byteBudget)
  if (layersMap.organsLayer?.byteBudget)
    layerBudgets.set('organs', layersMap.organsLayer.byteBudget)
}

let layerBytes = 0

for (const layer of manifest.layers ?? []) {
  const label = `layer ${layer.key}`
  referenced.add(layer.file)
  layerBytes += layer.bytes

  const document = await readChecked(layer, label)
  if (!document) continue

  const budget = layerBudgets.get(layer.key)
  if (budget !== undefined && layer.bytes > budget)
    fail(`${label}: ${formatBytes(layer.bytes)} exceeds its ${formatBytes(budget)} budget`)

  for (const node of document.getRoot().listNodes()) {
    if (node.getMesh() === null) continue
    const parsed = parseStructureNodeName(node.getName())
    if (parsed === null) {
      fail(`${label}: mesh node "${node.getName()}" is not named <prefix>__<part>`)
    } else if (layer.key !== 'organs' && parsed.organSlug !== layer.key) {
      fail(`${label}: mesh node "${node.getName()}" does not start with "${layer.key}__"`)
    }
  }

  const bounds = measureBounds(document)
  if (!inAtlas(bounds.min) || !inAtlas(bounds.max)) fail(`${label}: geometry leaves atlas space`)

  if (layer.key === 'organs') {
    const flagged = document
      .getRoot()
      .listNodes()
      .filter((node) => node.getMesh() !== null && node.getExtras()?.illustrative === true)
      .map((node) => node.getName())
      .sort()
    if (JSON.stringify(flagged) !== JSON.stringify([...(layer.illustrative ?? [])].sort()))
      fail(`${label}: its illustrative node list differs from the GLB's flagged nodes`)
    for (const entry of layer.nodes ?? []) {
      const row = (manifest.organs ?? []).find((organ) => organ.slug === entry.node)
      if (row && (entry.illustrative === true) !== (row.illustrative === true))
        fail(`${label}: ${entry.node} is illustrative in one of the layer and its organ row only`)
    }
  }

  report.push(
    `  layer ${layer.key.padEnd(16)} ${formatBytes(layer.bytes).padStart(9)}  ${countTriangles(document).toLocaleString('en-GB').padStart(8)} tris`,
  )
}

if (layerBytes > TOTAL_LAYER_BYTES)
  fail(`all layers together are ${formatBytes(layerBytes)}, over ${formatBytes(TOTAL_LAYER_BYTES)}`)

// --- Paths -------------------------------------------------------------------

// Every flow point must lie inside the body: enclosed by the shipped skin layer
// along ±x and ±z (lib/paths.mjs createInsideTest).
let insideBody = null
const skinRow = (manifest.layers ?? []).find((layer) => layer.key === 'skin')
if (skinRow && existsSync(resolve(repoRoot, 'public', skinRow.file))) {
  const skinDocument = await io.read(resolve(repoRoot, 'public', skinRow.file))
  await skinDocument.transform(dequantize())
  const meshes = []
  for (const node of skinDocument.getRoot().listNodes()) {
    const mesh = node.getMesh()
    if (mesh === null) continue
    const m = node.getWorldMatrix()
    for (const primitive of mesh.listPrimitives()) {
      const source = primitive.getAttribute('POSITION').getArray()
      const positions = new Float32Array(source.length)
      for (let i = 0; i < source.length; i += 3) {
        const [x, y, z] = [source[i], source[i + 1], source[i + 2]]
        positions[i] = m[0] * x + m[4] * y + m[8] * z + m[12]
        positions[i + 1] = m[1] * x + m[5] * y + m[9] * z + m[13]
        positions[i + 2] = m[2] * x + m[6] * y + m[10] * z + m[14]
      }
      meshes.push({ positions, indices: Uint32Array.from(primitive.getIndices().getArray()) })
    }
  }
  insideBody = createInsideTest(mergeMeshes(meshes))
} else {
  fail('paths: no skin layer to check that flow points lie inside the body')
}

const checkPolyline = (label, polyline) => {
  if (!Array.isArray(polyline) || polyline.length < 2) {
    fail(`${label} has fewer than two points`)
    return
  }
  if (!polyline.every((point) => Array.isArray(point) && inAtlas(point))) {
    fail(`${label} has a point outside atlas space`)
    return
  }
  if (insideBody) {
    const outside = polyline.filter((point) => !insideBody(point))
    if (outside.length > 0)
      fail(
        `${label}: ${outside.length} point(s) outside the body, first ${JSON.stringify(outside[0])}`,
      )
  }
}

for (const [key, polyline] of Object.entries(manifest.paths ?? {})) {
  if (!PATH_KEYS.includes(key)) fail(`path "${key}" is not a contract path key`)
  checkPolyline(`path "${key}"`, polyline)
}
for (const key of PATH_KEYS) {
  if (!manifest.paths?.[key]?.length) fail(`path "${key}" is missing or empty`)
}

let networkLines = 0
for (const [key, network] of Object.entries(manifest.pathNetworks ?? {})) {
  if (!PATH_KEYS.includes(key)) fail(`path network "${key}" is not a contract path key`)
  if (!Array.isArray(network) || network[0]?.id !== 'main') {
    fail(`path network "${key}" must start with its "main" polyline`)
    continue
  }
  if (JSON.stringify(network[0].points) !== JSON.stringify(manifest.paths?.[key]))
    fail(`path network "${key}": "main" is not the same polyline as paths.${key}`)
  const ids = new Set()
  for (const line of network) {
    networkLines++
    const label = `path ${key}/${line.id}`
    if (ids.has(line.id)) fail(`${label}: duplicate id`)
    ids.add(line.id)
    checkPolyline(label, line.points)
    const onLine = (target, point) =>
      network
        .find((candidate) => candidate.id === target)
        ?.points.some((p) => p.every((value, axis) => value === point[axis])) === true
    if (line.join?.start && !onLine(line.join.start, line.points[0]))
      fail(`${label}: does not start on "${line.join.start}"`)
    if (line.join?.end && !onLine(line.join.end, line.points[line.points.length - 1]))
      fail(`${label}: does not end on "${line.join.end}"`)
  }
}

// --- Files ↔ manifest ↔ fragments -------------------------------------------

for (const sub of ['organs', 'body']) {
  const directory = resolve(repoRoot, BP3D_DIR, sub)
  if (!existsSync(directory)) continue
  for (const name of readdirSync(directory)) {
    if (!name.endsWith('.glb')) continue
    const file = `models/bp3d/${sub}/${name}`
    if (!referenced.has(file)) fail(`${join('public', file)} is not named by the manifest`)
  }
}

// docs/asset-register.md §7 "Shipped files" names every file and the rows covering it.
for (const file of [...referenced, 'models/bp3d/manifest.json']) {
  const row = register.split('\n').find((line) => line.startsWith(`| \`public/${file}\``))
  if (!row) {
    fail(`public/${file} has no row in docs/asset-register.md §7 "Shipped files"`)
    continue
  }
  const organ = (manifest.organs ?? []).find((candidate) => candidate.file === file)
  for (const id of [organ?.registerId, organ?.illustrativeRegisterId].filter(Boolean)) {
    if (!row.includes(id)) fail(`public/${file}: its register row does not name ${id}`)
  }
}

try {
  const merged = mergeFragments(listFragments())
  const strip = (value) => JSON.stringify(value)
  if (
    strip(merged.organs) !== strip(manifest.organs) ||
    strip(merged.layers) !== strip(manifest.layers) ||
    strip(merged.paths) !== strip(manifest.paths) ||
    strip(merged.pathNetworks) !== strip(manifest.pathNetworks ?? {})
  ) {
    fail(
      'the manifest is not the merge of scripts/bp3d/fragments/*.json — rerun any build (without --no-manifest) to re-merge',
    )
  }
} catch (error) {
  fail(error.message)
}

console.log(report.join('\n'))
console.log(`  all layers: ${formatBytes(layerBytes)} of ${formatBytes(TOTAL_LAYER_BYTES)}`)

if (failures.length > 0) {
  console.error(`\n✗ ${failures.length} problem(s):\n  ${failures.join('\n  ')}`)
  process.exit(1)
}

console.log(
  `\n✓ ${manifest.organs.length} organ(s), ${manifest.layers.length} layer(s), ${Object.keys(manifest.paths ?? {}).length} path(s), ${networkLines} network polyline(s) verified`,
)

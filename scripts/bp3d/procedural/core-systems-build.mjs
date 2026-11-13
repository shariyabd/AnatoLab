#!/usr/bin/env node
/**
 * The core-systems organs that `scripts/bp3d/build.mjs --group=core-systems`
 * cannot build from a map file alone — handover 19, lane A1-MAP-CORE-SYSTEMS.
 *
 *   node scripts/bp3d/procedural/core-systems-build.mjs [--only=lungs,ear] [--source=<dir>]
 *
 * | organ               | why it is built here                                                        |
 * | ------------------- | --------------------------------------------------------------------------- |
 * | `lungs`             | BodyParts3D 4.0 has the airway and bronchial trees but no lung tissue; the   |
 * |                     | five lobes are procedural (fitted inside the real rib cage, see lungs.mjs)  |
 * | `ear`               | BodyParts3D has the auricle only; middle and inner ear are procedural       |
 * | `spinal-cord`       | BodyParts3D has no spinal cord; wholly procedural                           |
 * | `peripheral-nerves` | BodyParts3D has no limb or trunk nerves; wholly procedural                  |
 * | `vascular-system`   | all BodyParts3D, but a whole-body vessel network must stay out of the       |
 * |                     | body/organs.glb layer (it would duplicate the arteries and veins layers),   |
 * |                     | and `--organs-layer` takes every organ in every map file                    |
 * | `tongue`            | all BodyParts3D, but its 524-triangle tongue needs level-by-level      |
 * |                     | smoothing that the map's `refine` does not do (tongue.mjs)              |
 *
 * Every procedural node is flagged `illustrative` — in the GLB node extras and
 * in the manifest structure row — and the organ row carries
 * `illustrative: true` + `illustrativeRegisterId: 'PRC-04'` (this project's own
 * work, docs/asset-register.md §7). A wholly procedural organ is written with
 * register id PRC-04 and no BodyParts3D attribution in its glTF asset block:
 * nothing in it came from BodyParts3D, and claiming otherwise would be false
 * provenance. An organ that mixes both keeps the BodyParts3D (share-alike)
 * attribution, because part of it is derived from BodyParts3D.
 *
 * Rows go into the group's own fragment, `scripts/bp3d/fragments/core-systems.json`,
 * through the pipeline's `writeFragment` (rows replaced by slug), so this
 * script and `build.mjs --group=core-systems` never overwrite each other's
 * organs; then the manifest is re-merged from every fragment.
 */

import { createHash } from 'node:crypto'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { parseArgs } from 'node:util'

import { Document, Logger } from '@gltf-transform/core'
import { meshopt } from '@gltf-transform/functions'
import { MeshoptEncoder } from 'meshoptimizer'

import { readBudgets, readFitSize, repoRoot } from '../../lib/config.mjs'
import { createIO } from '../../lib/io.mjs'
import {
  checkNormalisation,
  countTriangles,
  formatBytes,
  measureBounds,
} from '../../lib/measure.mjs'
import { structureNodeName } from '../../lib/structureNodes.mjs'
import { createAtlasFrame, frameBoundsFromSource } from '../lib/atlas.mjs'
import { REGISTER_ID, buildOrgan, elementInAtlas, fitTriangleBudget } from '../lib/build.mjs'
import {
  boundsCentre,
  boundsSize,
  computeNormals,
  flipWinding,
  mapPositions,
  meshBounds,
  mergeBounds,
  mergeMeshes,
  nearestVertex,
  signedVolume,
  surfaceCentroid,
  triangleCount,
  weldMesh,
} from '../lib/geometry.mjs'
import { writeGlb } from '../lib/glb.mjs'
import { rebuildManifest, writeFragment } from '../lib/manifest.mjs'
import { systemMaterial } from '../lib/palette.mjs'
import { createPointResolver } from '../lib/procedural.mjs'
import { defaultSourceDir, openSource } from '../lib/source.mjs'

export const GROUP = 'core-systems'
/** This lane's register row for procedural geometry (docs/asset-register.md §7). */
export const PROCEDURAL_REGISTER_ID = 'PRC-04'

/** Organ modules, in build order. Each exports `build(context)`. */
const MODULES = {
  lungs: './lungs.mjs',
  ear: './ear.mjs',
  'spinal-cord': './spinal-cord.mjs',
  'peripheral-nerves': './peripheral-nerves.mjs',
  'vascular-system': './vascular-system.mjs',
  tongue: './tongue.mjs',
}

const PROCEDURAL_COPYRIGHT =
  'AnatoLab procedural illustrative model — own work (docs/asset-register.md, PRC-04). ' +
  'Not derived from BodyParts3D geometry; placed using BodyParts3D landmarks.'

const round = (value, places = 4) => Number(value.toFixed(places))
const roundVector = (vector, places = 4) => vector.map((value) => round(value, places))

/**
 * A GLB whose every node is procedural: same tree, materials and compression as
 * lib/glb.mjs `writeGlb`, but with this project's provenance in the asset block.
 */
async function writeProceduralGlb(tree, materials, extras) {
  const document = new Document().setLogger(new Logger(Logger.Verbosity.WARN))
  const buffer = document.createBuffer()
  const root = document.getRoot()
  const asset = root.getAsset()
  asset.generator = 'AnatoLab scripts/bp3d/procedural'
  asset.copyright = PROCEDURAL_COPYRIGHT
  asset.extras = {
    source: 'AnatoLab procedural',
    registerId: PROCEDURAL_REGISTER_ID,
    illustrative: true,
    ...extras,
  }

  const cache = new Map()
  const material = (key) => {
    if (!cache.has(key)) {
      const spec = materials[key]
      const linear = (hex) => {
        const value = Number.parseInt(hex.replace('#', ''), 16)
        return [(value >> 16) & 255, (value >> 8) & 255, value & 255].map((channel) => {
          const c = channel / 255
          return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
        })
      }
      cache.set(
        key,
        document
          .createMaterial(spec.name ?? key)
          .setBaseColorFactor([...linear(spec.color), 1])
          .setRoughnessFactor(spec.roughness ?? 0.6)
          .setMetallicFactor(0),
      )
    }
    return cache.get(key)
  }

  const build = (spec) => {
    const node = document.createNode(spec.name)
    if (spec.mesh && spec.mesh.indices.length > 0) {
      const { positions, normals, indices } = spec.mesh
      const primitive = document
        .createPrimitive()
        .setAttribute(
          'POSITION',
          document.createAccessor().setType('VEC3').setArray(positions).setBuffer(buffer),
        )
        .setAttribute(
          'NORMAL',
          document.createAccessor().setType('VEC3').setArray(normals).setBuffer(buffer),
        )
        .setIndices(
          document
            .createAccessor()
            .setType('SCALAR')
            .setArray(
              positions.length / 3 <= 65535 ? Uint16Array.from(indices) : Uint32Array.from(indices),
            )
            .setBuffer(buffer),
        )
        .setMaterial(material(spec.material))
      node.setMesh(document.createMesh(spec.name).addPrimitive(primitive))
    }
    if (spec.extras) node.setExtras(spec.extras)
    for (const child of spec.children ?? []) node.addChild(build(child))
    return node
  }

  const scene = document.createScene(tree.name)
  scene.addChild(build(tree))
  root.setDefaultScene(scene)

  await MeshoptEncoder.ready
  await document.transform(meshopt({ encoder: MeshoptEncoder, level: 'high' }))

  const io = await createIO()
  const bytes = await io.writeBinary(document)
  const written = await io.readBinary(bytes)

  return { bytes, triangles: countTriangles(written), bounds: measureBounds(written) }
}

/** True when every edge of the mesh is shared by exactly two triangles. */
function isClosed(mesh) {
  const edges = new Map()
  for (let i = 0; i < mesh.indices.length; i += 3) {
    for (const [a, b] of [
      [0, 1],
      [1, 2],
      [2, 0],
    ]) {
      const u = mesh.indices[i + a]
      const v = mesh.indices[i + b]
      const key = u < v ? `${u}_${v}` : `${v}_${u}`
      edges.set(key, (edges.get(key) ?? 0) + 1)
    }
  }
  for (const count of edges.values()) if (count !== 2) return false
  return true
}

/**
 * One organ spec → `public/models/bp3d/organs/<slug>.glb` + its manifest row.
 *
 * spec: { slug, name, system, triangleBudget?, byteBudget?,
 *         structures: [{ slug, name, fma, mesh (atlas space), elements, illustrative }] }
 */
export async function writeSpecOrgan(spec, { fitSize, budgets, log = () => {} }) {
  // A closed piece is wound outward by its signed volume. An open piece (a
  // region cut from a BodyParts3D element) keeps the winding it was cut with:
  // its signed volume means nothing, and flipping it would turn it inside out.
  const structures = spec.structures.map((structure) => {
    let mesh = weldMesh(structure.mesh)
    if (isClosed(mesh) && signedVolume(mesh) < 0) mesh = flipWinding(mesh)
    return { ...structure, mesh }
  })

  const anyReal = structures.some((structure) => !structure.illustrative)
  const anyIllustrative = structures.some((structure) => structure.illustrative)
  const parts = structures.map((structure) => ({ mesh: structure.mesh }))
  const sourceTriangles = parts.reduce((total, part) => total + triangleCount(part.mesh), 0)

  let triangleBudget = Math.min(spec.triangleBudget ?? 100_000, budgets.maxTriangles)
  const byteBudget = Math.min(spec.byteBudget ?? budgets.maxModelBytes, budgets.maxModelBytes)

  for (let attempt = 0; attempt < 8; attempt++) {
    const reduced = await fitTriangleBudget(parts, triangleBudget)
    const atlasBounds = mergeBounds(reduced.map(meshBounds))
    const centre = boundsCentre(atlasBounds)
    const longest = Math.max(...boundsSize(atlasBounds))
    const scale = fitSize / longest

    const children = []
    const rows = []

    reduced.forEach((mesh, index) => {
      const structure = structures[index]
      const fitMesh = mapPositions(mesh, (x, y, z) => [
        (x - centre[0]) * scale,
        (y - centre[1]) * scale,
        (z - centre[2]) * scale,
      ])
      const node = structureNodeName(spec.slug, structure.slug)

      children.push({
        name: node,
        mesh: { ...fitMesh, normals: computeNormals(fitMesh) },
        material: 'tissue',
        ...(structure.illustrative ? { extras: { illustrative: true } } : {}),
      })

      rows.push({
        node,
        name: structure.name,
        fma: structure.fma ?? [],
        anchor: roundVector(nearestVertex(fitMesh, surfaceCentroid(fitMesh))),
        elements: structure.elements ?? [],
        ...(structure.illustrative ? { illustrative: true } : {}),
      })
    })

    const tree = { name: spec.slug, children }
    const materials = { tissue: systemMaterial(spec.system) }
    const written = anyReal
      ? await writeGlb(tree, materials, {
          registerId: REGISTER_ID,
          extras: {
            organ: spec.slug,
            ...(anyIllustrative
              ? {
                  illustrativeRegisterId: PROCEDURAL_REGISTER_ID,
                  illustrativeNodes: rows.filter((row) => row.illustrative).map((row) => row.node),
                }
              : {}),
          },
        })
      : await writeProceduralGlb(tree, materials, { organ: spec.slug })

    if (written.bytes.byteLength > byteBudget) {
      const next = Math.floor(triangleBudget * (byteBudget / written.bytes.byteLength) * 0.92)
      log(`  ${spec.slug}: ${written.bytes.byteLength} bytes > ${byteBudget}; retrying at ${next}`)
      triangleBudget = next
      continue
    }

    const normalisation = checkNormalisation(written.bounds, fitSize)
    if (!normalisation.ok) {
      throw new Error(`${spec.slug}: not normalised — ${normalisation.failures.join('; ')}`)
    }

    const file = `models/bp3d/organs/${spec.slug}.glb`
    const absolute = resolve(repoRoot, 'public', file)
    mkdirSync(dirname(absolute), { recursive: true })
    writeFileSync(absolute, written.bytes)

    return {
      slug: spec.slug,
      name: spec.name,
      file,
      system: spec.system,
      registerId: anyReal ? REGISTER_ID : PROCEDURAL_REGISTER_ID,
      bytes: written.bytes.byteLength,
      triangles: written.triangles,
      sourceTriangles,
      sha256: createHash('sha256').update(written.bytes).digest('hex'),
      placement: { position: roundVector(centre), size: round(longest), rotation: [0, 0, 0] },
      structures: rows,
      ...(anyIllustrative
        ? { illustrative: true, illustrativeRegisterId: PROCEDURAL_REGISTER_ID }
        : {}),
    }
  }

  throw new Error(`${spec.slug}: could not meet the ${byteBudget}-byte budget.`)
}

/** What every organ module receives. */
export function createContext(source, frame) {
  const cache = new Map()
  const geometryCache = new Map()

  /** A token (FMA concept or FJ element) → one welded, outward-wound atlas-space mesh. */
  const geometryOf = (token) => {
    if (!geometryCache.has(token)) {
      const elements = [...source.expand(token)].sort()
      if (elements.length === 0) throw new Error(`"${token}" has no elements in the source.`)
      geometryCache.set(
        token,
        weldMesh(mergeMeshes(elements.map((id) => elementInAtlas(source, frame, id, cache)))),
      )
    }
    return geometryCache.get(token)
  }

  /** Element ids whose English name matches `pattern`. */
  const elementsNamed = (pattern) =>
    source.listElements().filter((id) => pattern.test(source.elementInfo(id)?.name ?? ''))

  return {
    source,
    frame,
    cache,
    geometryOf,
    elementsNamed,
    elementsOf: (token) => [...source.expand(token)].sort(),
    resolvePoint: createPointResolver(geometryOf),
  }
}

async function main() {
  const { values: args } = parseArgs({
    options: {
      only: { type: 'string' },
      source: { type: 'string' },
      'no-manifest': { type: 'boolean' },
    },
  })

  const only = args.only ? new Set(args.only.split(',').map((slug) => slug.trim())) : null
  const unknown = [...(only ?? [])].filter((slug) => !(slug in MODULES))
  if (unknown.length > 0) {
    console.error(
      `Unknown organ(s): ${unknown.join(', ')}. Known: ${Object.keys(MODULES).join(', ')}`,
    )
    process.exit(1)
  }

  const source = openSource(args.source ?? defaultSourceDir())
  const frame = createAtlasFrame(frameBoundsFromSource(source))
  const fitSize = readFitSize()
  const budgets = readBudgets()
  const context = createContext(source, frame)
  const log = (message) => console.log(message)

  const rows = []
  let failed = false

  for (const [slug, path] of Object.entries(MODULES)) {
    if (only !== null && !only.has(slug)) continue
    const started = Date.now()
    try {
      const module = await import(path)
      const result = await module.build(context)
      const row = result.bp3dOrgan
        ? await buildOrgan(source, frame, result.bp3dOrgan, {
            fitSize,
            budgets,
            cache: context.cache,
            log,
          })
        : await writeSpecOrgan(result, { fitSize, budgets, log })
      rows.push(row)
      log(
        `✓ ${slug.padEnd(20)} ${formatBytes(row.bytes).padStart(9)}  ` +
          `${row.triangles.toLocaleString('en-GB').padStart(8)} tris  ` +
          `${row.structures.length} structures${row.illustrative ? '  (illustrative)' : ''}  ${Date.now() - started} ms`,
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
}

if (import.meta.url === `file://${process.argv[1]}`) await main()

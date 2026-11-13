/**
 * Shared kit for the viscera organs that `scripts/bp3d/build.mjs --group=viscera`
 * cannot build from a map file alone — handover 19, lane A1-MAP-VISCERA.
 *
 * Two things live here:
 *
 * 1. **Shapes.** Small, deterministic generators for glandular tissue that
 *    BodyParts3D 4.0 does not segment (thyroid, parathyroids, tonsils, parotid,
 *    lymph nodes): a swept body with an elliptical cross-section, an oriented
 *    ellipsoid, a lobulated surface. All in atlas space, placed from BodyParts3D
 *    landmarks by the organ modules.
 * 2. **The organ writer.** One organ spec → FIT-normalised GLB + manifest row,
 *    in the same shape `lib/build.mjs buildOrgan` produces, so the manifest,
 *    the verifier and the seeders treat these organs like any other.
 *
 * Provenance is decided per file, never guessed:
 *   - every node the organ module marks `illustrative` is this project's own
 *     work (register PRC-03) and is flagged in the node extras and the manifest;
 *   - a file with **no** BodyParts3D geometry carries this project's copyright
 *     and register id PRC-03, and no BodyParts3D attribution (it would be false);
 *   - a file that mixes both keeps the BodyParts3D share-alike copyright,
 *     because part of it is derived from BodyParts3D, and lists its
 *     illustrative nodes in the asset extras.
 */

import { createHash } from 'node:crypto'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'

import { Document, Logger } from '@gltf-transform/core'
import { meshopt } from '@gltf-transform/functions'
import { MeshoptEncoder } from 'meshoptimizer'

import { repoRoot } from '../../lib/config.mjs'
import { createIO } from '../../lib/io.mjs'
import { checkNormalisation, countTriangles, measureBounds } from '../../lib/measure.mjs'
import { structureNodeName } from '../../lib/structureNodes.mjs'
import { REGISTER_ID, elementInAtlas, fitTriangleBudget } from '../lib/build.mjs'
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
  partitionBySeeds,
  refineMesh,
  signedVolume,
  surfaceCentroid,
  triangleCount,
  weldMesh,
} from '../lib/geometry.mjs'
import { hexToLinear, writeGlb } from '../lib/glb.mjs'
import { systemMaterial } from '../lib/palette.mjs'
import { createPointResolver, smoothCurve, sphereMesh, tubeMesh } from '../lib/procedural.mjs'

/**
 * This lane's own-work register row (docs/asset-register.md §7). Not the
 * pipeline's PRC-01, which covers the procedural items of the body layers.
 */
export const PROCEDURAL_REGISTER_ID = 'PRC-03'

export const PROCEDURAL_COPYRIGHT =
  'AnatoLab procedural illustrative model — own work (docs/asset-register.md, PRC-03). ' +
  'Not derived from BodyParts3D geometry; placed using BodyParts3D landmarks.'

const round = (value, places = 4) => Number(value.toFixed(places))
const roundVector = (vector, places = 4) => vector.map((value) => round(value, places))

// ---------------------------------------------------------------------------
// Context: BodyParts3D geometry and landmarks, in atlas space.
// ---------------------------------------------------------------------------

/**
 * What every viscera organ module receives.
 *
 * `bp3d(tokens, { refine })` is real BodyParts3D geometry (one welded,
 * outward-wound mesh); `point(spec)` resolves a landmark spec
 * (lib/procedural.mjs) against it; `elements(tokens)` lists the element ids
 * behind the tokens, for the manifest.
 */
export function createVisceraContext(source, frame) {
  const cache = new Map()
  const geometryCache = new Map()

  const expandAll = (tokens) => {
    const ids = new Set()
    for (const token of tokens) {
      const expanded = source.expand(token)
      if (expanded.size === 0) throw new Error(`"${token}" has no elements in the source.`)
      for (const id of expanded) ids.add(id)
    }
    return [...ids].sort()
  }

  const geometryOf = (token) => {
    if (!geometryCache.has(token)) {
      const meshes = expandAll([token]).map((id) => elementInAtlas(source, frame, id, cache))
      geometryCache.set(token, weldMesh(mergeMeshes(meshes)))
    }
    return geometryCache.get(token)
  }

  const bp3d = (tokens, { refine = 0 } = {}) => {
    let mesh = weldMesh(
      mergeMeshes(expandAll(tokens).map((id) => elementInAtlas(source, frame, id, cache))),
    )
    if (refine > 0) mesh = refineMesh(mesh, { iterations: refine })
    return mesh
  }

  return {
    source,
    frame,
    geometryOf,
    bp3d,
    elements: expandAll,
    mergeMeshes,
    point: createPointResolver(geometryOf),
  }
}

// ---------------------------------------------------------------------------
// Vector helpers.
// ---------------------------------------------------------------------------

const add = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]]
const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]]
const scale = (a, s) => [a[0] * s, a[1] * s, a[2] * s]
const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2]
const cross = (a, b) => [
  a[1] * b[2] - a[2] * b[1],
  a[2] * b[0] - a[0] * b[2],
  a[0] * b[1] - a[1] * b[0],
]
const normalise = (a) => scale(a, 1 / (Math.hypot(...a) || 1))

export const vec = { add, sub, scale, dot, cross, normalise }

/** Resamples a polyline to `count` points evenly spaced by arc length. */
export function resample(points, count) {
  const lengths = [0]
  for (let i = 1; i < points.length; i++) {
    lengths.push(lengths[i - 1] + Math.hypot(...sub(points[i], points[i - 1])))
  }
  const total = lengths[lengths.length - 1]
  const out = []
  let j = 0

  for (let k = 0; k < count; k++) {
    const target = (total * k) / (count - 1)
    while (j < points.length - 2 && lengths[j + 1] < target) j++
    const span = lengths[j + 1] - lengths[j] || 1
    const f = Math.min(Math.max((target - lengths[j]) / span, 0), 1)
    out.push(add(points[j], scale(sub(points[j + 1], points[j]), f)))
  }

  return out
}

// ---------------------------------------------------------------------------
// Shapes (atlas space). Every generator returns a closed, outward-wound mesh.
// ---------------------------------------------------------------------------

function outward(mesh) {
  const welded = weldMesh(mesh)
  return signedVolume(welded) < 0 ? flipWinding(welded) : welded
}

/**
 * A body swept along a spine: elliptical cross-sections whose half-axes come
 * from `profile(t)` → `[ra, rb]` (t 0 → 1 along the spine), `ra` measured
 * along `side` (projected square to the spine), `rb` square to both. The ends
 * close smoothly — the radius falls to zero as `sin(πt)^blunt` — so a gland
 * lobe reads as a rounded pole, not a cut pipe.
 */
export function sweptBody(
  spine,
  profile,
  { side = [1, 0, 0], samples = 40, segments = 28, blunt = 0.35 } = {},
) {
  const curve = resample(smoothCurve(spine, 0.005), samples)
  const positions = []
  const indices = []
  const rings = samples - 2 // the two end samples become pole vertices

  for (let i = 1; i <= rings; i++) {
    const t = i / (samples - 1)
    const tangent = normalise(sub(curve[Math.min(i + 1, samples - 1)], curve[i - 1]))
    const normal = normalise(sub(side, scale(tangent, dot(side, tangent))))
    const binormal = cross(tangent, normal)
    const closing = Math.sin(Math.PI * t) ** blunt
    const [ra, rb] = profile(t).map((r) => r * closing)

    for (let s = 0; s < segments; s++) {
      const angle = (s / segments) * Math.PI * 2
      const point = add(
        curve[i],
        add(scale(normal, Math.cos(angle) * ra), scale(binormal, Math.sin(angle) * rb)),
      )
      positions.push(...point)
    }
  }

  for (let r = 0; r < rings - 1; r++) {
    for (let s = 0; s < segments; s++) {
      const a = r * segments + s
      const b = r * segments + ((s + 1) % segments)
      const c = (r + 1) * segments + s
      const d = (r + 1) * segments + ((s + 1) % segments)
      indices.push(a, c, b, b, c, d)
    }
  }

  const start = positions.length / 3
  positions.push(...curve[0])
  const end = positions.length / 3
  positions.push(...curve[samples - 1])
  const last = (rings - 1) * segments

  // Same winding as the side wall (both are flipped together by `outward`).
  for (let s = 0; s < segments; s++) {
    const next = (s + 1) % segments
    indices.push(start, s, next)
    indices.push(end, last + next, last + s)
  }

  return outward({ positions: Float32Array.from(positions), indices: Uint32Array.from(indices) })
}

/**
 * An ellipsoid with half-axes `radii` along the (orthonormalised) `axes`
 * — `axes[0]` first, `axes[1]` squared against it, the third their cross.
 */
export function orientedEllipsoid(
  centre,
  radii,
  axes = [
    [1, 0, 0],
    [0, 1, 0],
  ],
  detail = 3,
) {
  const a = normalise(axes[0])
  const b = normalise(sub(axes[1], scale(a, dot(axes[1], a))))
  const c = cross(a, b)
  const unit = sphereMesh([0, 0, 0], 1, detail)
  const mesh = mapPositions(unit, (x, y, z) =>
    add(centre, add(scale(a, x * radii[0]), add(scale(b, y * radii[1]), scale(c, z * radii[2])))),
  )
  return outward(mesh)
}

/** A smooth tube through landmark points (a vessel or a duct). */
export function tube(points, radius, { step = 0.004, segments = 12 } = {}) {
  return outward(tubeMesh(smoothCurve(points, step), radius, segments))
}

/**
 * Lobulated surface: every vertex pushed along its normal by a smooth,
 * deterministic noise of amplitude `amplitude` (atlas units) and spatial
 * frequency `frequency` (waves per atlas unit). Glands are lobulated; a
 * perfectly smooth ellipsoid reads as plastic.
 */
export function lobulate(mesh, amplitude, frequency, seed = 1) {
  const normals = computeNormals(mesh)
  const p = mesh.positions
  const out = new Float32Array(p.length)

  // A sum of plane waves in six seeded directions: isotropic bumps, no stripes.
  const random = seededRandom(`lobulate-${seed}`)
  const waves = Array.from({ length: 6 }, () => {
    const direction = normalise([random() - 0.5, random() - 0.5, random() - 0.5])
    return { direction, phase: random() * Math.PI * 2, scale: 0.8 + random() * 0.5 }
  })

  for (let i = 0; i < p.length; i += 3) {
    const point = [p[i], p[i + 1], p[i + 2]]
    let n = 0
    for (const wave of waves) {
      n += Math.sin(dot(wave.direction, point) * frequency * wave.scale + wave.phase)
    }
    const d = (amplitude * n) / Math.sqrt(waves.length)
    out[i] = p[i] + normals[i] * d
    out[i + 1] = p[i + 1] + normals[i + 1] * d
    out[i + 2] = p[i + 2] + normals[i + 2] * d
  }

  return { positions: out, indices: mesh.indices }
}

/** Deterministic pseudo-random numbers from a string seed. */
export function seededRandom(seed) {
  let h = 2166136261
  for (let i = 0; i < seed.length; i++) h = Math.imul(h ^ seed.charCodeAt(i), 16777619)
  return () => {
    h = Math.imul(h ^ (h >>> 15), 2246822507)
    h = Math.imul(h ^ (h >>> 13), 3266489909)
    h ^= h >>> 16
    return (h >>> 0) / 4294967296
  }
}

/**
 * The part of a mesh above (`keep: 'above'`) or below a horizontal plane at
 * atlas height `y` — a clean planar cut (lib/geometry.mjs partitionBySeeds).
 * The result is open at the cut; mark its structure `open: true`.
 */
export function clipAtHeight(mesh, y, keep = 'above') {
  const centre = boundsCentre(meshBounds(mesh))
  const [above, below] = partitionBySeeds(mesh, [
    [centre[0], y + 0.05, centre[2]],
    [centre[0], y - 0.05, centre[2]],
  ])
  return keep === 'above' ? above : below
}

/** Mirrors atlas geometry across the midline (patient's left ↔ right). */
export function mirrorX(mesh) {
  return outward(mapPositions(mesh, (x, y, z) => [-x, y, z]))
}

export { mergeMeshes }

// ---------------------------------------------------------------------------
// The organ writer.
// ---------------------------------------------------------------------------

/** Same tree, materials and compression as lib/glb.mjs writeGlb, with our provenance. */
async function writeOwnWorkGlb(tree, materials, extras) {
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

  const materialByKey = new Map()
  const material = (key) => {
    if (!materialByKey.has(key)) {
      const spec = materials[key]
      materialByKey.set(
        key,
        document
          .createMaterial(spec.name ?? key)
          .setBaseColorFactor([...hexToLinear(spec.color), 1])
          .setRoughnessFactor(spec.roughness ?? 0.6)
          .setMetallicFactor(spec.metallic ?? 0),
      )
    }
    return materialByKey.get(key)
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

/**
 * One organ spec → `public/models/bp3d/organs/<slug>.glb` + its manifest row.
 *
 * spec: { slug, name, system, triangleBudget?, byteBudget?,
 *         structures: [{ slug, name, fma, mesh (atlas space), elements?, illustrative?, open? }] }
 *
 * `atlasOut`, when given, also writes the organ in atlas space (for composite
 * QA renders against the body layers); it is never part of the manifest.
 */
export async function writeVisceraOrgan(spec, { fitSize, budgets, log = () => {}, atlasOut }) {
  // Closed surfaces are wound outward; a mesh cut open on purpose (`open`) keeps
  // the winding its source had, because an open mesh has no enclosed volume to test.
  const structures = spec.structures.map((structure) => ({
    ...structure,
    mesh: structure.open ? weldMesh(structure.mesh) : outward(structure.mesh),
  }))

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
    const factor = fitSize / longest

    const children = []
    const rows = []

    reduced.forEach((mesh, index) => {
      const structure = structures[index]
      const fitMesh = mapPositions(mesh, (x, y, z) => [
        (x - centre[0]) * factor,
        (y - centre[1]) * factor,
        (z - centre[2]) * factor,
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
    const illustrativeNodes = rows.filter((row) => row.illustrative).map((row) => row.node)
    const written = anyReal
      ? await writeGlb(tree, materials, {
          registerId: REGISTER_ID,
          extras: {
            organ: spec.slug,
            ...(anyIllustrative
              ? { illustrativeRegisterId: PROCEDURAL_REGISTER_ID, illustrativeNodes }
              : {}),
          },
        })
      : await writeOwnWorkGlb(tree, materials, { organ: spec.slug })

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

    if (atlasOut) {
      const atlasTree = {
        name: spec.slug,
        children: reduced.map((mesh, index) => ({
          name: structureNodeName(spec.slug, structures[index].slug),
          mesh: { ...mesh, normals: computeNormals(mesh) },
          material: 'tissue',
        })),
      }
      const atlas = await writeOwnWorkGlb(atlasTree, materials, { organ: spec.slug, qa: true })
      const target = resolve(atlasOut, `${spec.slug}.glb`)
      mkdirSync(dirname(target), { recursive: true })
      writeFileSync(target, atlas.bytes)
    }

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

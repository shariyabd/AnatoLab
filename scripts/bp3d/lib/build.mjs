/**
 * The build steps shared by organs, body layers and the organs layer:
 * elements → atlas space → (refine) → partition → simplify to budget →
 * (normalise to FIT) → GLB → manifest row.
 */

import { createHash } from 'node:crypto'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'

import { repoRoot } from '../../lib/config.mjs'
import { checkNormalisation } from '../../lib/measure.mjs'
import { structureNodeName } from '../../lib/structureNodes.mjs'
import {
  boundsCentre,
  boundsSize,
  closestPointTo,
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
  simplifyMesh,
  surfaceCentroid,
  triangleCount,
  weldMesh,
} from './geometry.mjs'
import { writeGlb } from './glb.mjs'
import { buildProcedural, createPointResolver } from './procedural.mjs'
import { BP3D_DIR } from './manifest.mjs'
import { layerMaterial, systemMaterial } from './palette.mjs'
import { resolveOrgan } from './resolve.mjs'

export const REGISTER_ID = 'BPD-03'
/** Procedural illustrative geometry: this project's own work (docs/asset-register.md). */
export const PROCEDURAL_REGISTER_ID = 'PRC-01'

const round = (value, places = 4) => Number(value.toFixed(places))
const roundVector = (vector, places = 4) => vector.map((value) => round(value, places))

/**
 * One element in atlas space, wound outward.
 *
 * BodyParts3D elements are closed surfaces; a negative enclosed volume means
 * the file winds its triangles inward, which would light the inside of the
 * organ and back-face-cull the outside. Flipped per element, because the
 * archive is not consistent about it.
 */
export function elementInAtlas(source, frame, id, cache) {
  if (cache?.has(id)) return cache.get(id)

  const { positions, indices } = source.readElement(id)
  let mesh = weldMesh({ positions: frame.positionsToAtlas(positions), indices })

  if (signedVolume(mesh) < 0) mesh = flipWinding(mesh)

  cache?.set(id, mesh)

  return mesh
}

function elementsInAtlas(source, frame, ids, cache) {
  return mergeMeshes(ids.map((id) => elementInAtlas(source, frame, id, cache)))
}

/**
 * Brings a set of meshes under a triangle budget, proportionally, relaxing the
 * per-mesh share until the total fits.
 *
 * @param {Array<{ mesh: object, lockBorder?: boolean }>} parts
 */
export async function fitTriangleBudget(parts, budget, { minimumPerPart = 24 } = {}) {
  const sourceTotal = parts.reduce((total, part) => total + triangleCount(part.mesh), 0)

  if (sourceTotal <= budget) return parts.map((part) => part.mesh)

  let ratio = budget / sourceTotal
  let result = parts.map((part) => part.mesh)

  for (let attempt = 0; attempt < 6; attempt++) {
    result = []

    for (const part of parts) {
      const count = triangleCount(part.mesh)
      const target = Math.max(Math.min(count, minimumPerPart), Math.floor(count * ratio))
      result.push(await simplifyMesh(part.mesh, target, { lockBorder: part.lockBorder === true }))
    }

    const total = result.reduce((sum, mesh) => sum + triangleCount(mesh), 0)
    if (total <= budget) break

    ratio *= (budget / total) * 0.97
  }

  return result
}

function writeFile(relativePath, bytes) {
  const absolute = resolve(repoRoot, relativePath)
  mkdirSync(dirname(absolute), { recursive: true })
  writeFileSync(absolute, bytes)
  return absolute
}

function sha256(bytes) {
  return createHash('sha256').update(bytes).digest('hex')
}

/**
 * Resolves an organ into per-structure meshes in atlas space, before any
 * budget is applied.
 */
export function organGeometry(source, frame, organ, cache) {
  const resolved = resolveOrgan(source, organ)
  const meshes = new Map()

  for (const structure of resolved.structures) {
    if (structure.region) continue

    let mesh = weldMesh(elementsInAtlas(source, frame, structure.elements, cache))
    if (organ.refine)
      mesh = refineMesh(mesh, {
        iterations: organ.refine,
        smoothing: organ.smoothing,
        scheme: organ.subdivision,
      })
    meshes.set(structure.slug, { mesh, lockBorder: false })
  }

  for (const [of, slugs] of resolved.regionGroups) {
    let whole = weldMesh(elementsInAtlas(source, frame, [...source.expand(of)].sort(), cache))
    if (organ.refine)
      whole = refineMesh(whole, {
        iterations: organ.refine,
        smoothing: organ.smoothing,
        scheme: organ.subdivision,
      })

    const bounds = meshBounds(whole)
    const size = boundsSize(bounds)
    const seeds = slugs.map((slug) => {
      const { region } = resolved.structures.find((candidate) => candidate.slug === slug)

      if (region.near !== null) {
        const landmark = elementsInAtlas(
          source,
          frame,
          [...source.expand(region.near)].sort(),
          cache,
        )
        return closestPointTo(whole, landmark)
      }

      return region.seed.map((fraction, axis) => bounds.min[axis] + fraction * size[axis])
    })

    // `weight` is a fraction of the squared diagonal of the `of` geometry, so a
    // map value means the same thing for a stomach and for a femur.
    const diagonalSquared = size[0] ** 2 + size[1] ** 2 + size[2] ** 2
    const weights = slugs.map(
      (slug) =>
        (resolved.structures.find((candidate) => candidate.slug === slug).region.weight ?? 0) *
        diagonalSquared,
    )

    partitionBySeeds(whole, seeds, weights).forEach((piece, index) => {
      if (piece.indices.length === 0) {
        throw new Error(
          `${organ.slug}: region "${slugs[index]}" received no triangles — its seed is ` +
            'closer to nothing than every other seed. Move it.',
        )
      }
      meshes.set(slugs[index], { mesh: piece, lockBorder: true })
    })

    const regionElements = [...source.expand(of)].sort()
    for (const slug of slugs) {
      resolved.structures.find((candidate) => candidate.slug === slug).elements = regionElements
    }
  }

  return { resolved, meshes }
}

/**
 * Builds `public/models/bp3d/organs/<slug>.glb` and returns its manifest row.
 */
export async function buildOrgan(
  source,
  frame,
  organ,
  { fitSize, budgets, cache, log = () => {} },
) {
  const { resolved, meshes } = organGeometry(source, frame, organ, cache)
  const order = resolved.structures.map((structure) => structure.slug)
  const parts = order.map((slug) => meshes.get(slug))
  const sourceTriangles = parts.reduce((total, part) => total + triangleCount(part.mesh), 0)

  let triangleBudget = Math.min(organ.triangleBudget ?? 100_000, budgets.maxTriangles)
  const byteBudget = Math.min(organ.byteBudget ?? budgets.maxModelBytes, budgets.maxModelBytes)

  for (let attempt = 0; attempt < 8; attempt++) {
    const reduced = await fitTriangleBudget(parts, triangleBudget)

    // Placement: the organ's box in atlas space, before FIT normalisation.
    const atlasBounds = mergeBounds(reduced.map(meshBounds))
    const centre = boundsCentre(atlasBounds)
    const longest = Math.max(...boundsSize(atlasBounds))
    const scale = fitSize / longest

    const children = []
    const structures = []

    reduced.forEach((mesh, index) => {
      const structure = resolved.structures[index]
      const fitMesh = mapPositions(mesh, (x, y, z) => [
        (x - centre[0]) * scale,
        (y - centre[1]) * scale,
        (z - centre[2]) * scale,
      ])
      const node = structureNodeName(organ.slug, structure.slug)

      children.push({
        name: node,
        mesh: { ...fitMesh, normals: computeNormals(fitMesh) },
        material: 'tissue',
      })

      structures.push({
        node,
        name: structure.name,
        fma: structure.fma,
        anchor: roundVector(nearestVertex(fitMesh, surfaceCentroid(fitMesh))),
        elements: structure.elements,
        ...(structure.region ? { region: true } : {}),
      })
    })

    const written = await writeGlb(
      { name: organ.slug, children },
      { tissue: systemMaterial(organ.system) },
      { registerId: REGISTER_ID, extras: { organ: organ.slug } },
    )

    if (written.bytes.byteLength > byteBudget) {
      const next = Math.floor(triangleBudget * (byteBudget / written.bytes.byteLength) * 0.92)
      log(
        `  ${organ.slug}: ${written.bytes.byteLength} bytes > ${byteBudget}; ` +
          `retrying at ${next} triangles`,
      )
      triangleBudget = next
      continue
    }

    const normalisation = checkNormalisation(written.bounds, fitSize)
    if (!normalisation.ok) {
      throw new Error(`${organ.slug}: not normalised — ${normalisation.failures.join('; ')}`)
    }

    const file = `models/bp3d/organs/${organ.slug}.glb`
    writeFile(`public/${file}`, written.bytes)

    return {
      slug: organ.slug,
      name: organ.name ?? organ.slug,
      file,
      system: organ.system,
      registerId: REGISTER_ID,
      bytes: written.bytes.byteLength,
      triangles: written.triangles,
      sourceTriangles,
      sha256: sha256(written.bytes),
      placement: {
        position: roundVector(centre),
        size: round(longest),
        rotation: [0, 0, 0],
      },
      structures,
      ...(organ.illustrative ? { illustrative: true } : {}),
    }
  }

  throw new Error(`${organ.slug}: could not meet the ${byteBudget}-byte budget.`)
}

/**
 * Elements of a body layer, grouped into parts.
 *
 * A part claims an element when its *identity* test and its *zone* test both
 * pass. Identity: the element is in one of `concepts`, or its English name
 * (OBJ header) matches `match` (case-insensitive regex); a part with neither
 * accepts any element. Zone: the centre of the element's bounds, in atlas
 * space, lies inside `zone` — `{ x?, y?, z?, absX?: [min, max] }`.
 * The first part that claims an element wins; anything unclaimed goes to
 * `fallback`, and with no fallback the build fails.
 */
export function layerParts(source, layer, frame = null) {
  const excluded = new Set()
  for (const token of layer.exclude ?? [])
    for (const element of source.expand(token)) excluded.add(element)

  const pool = new Set()
  for (const token of layer.concepts) {
    const elements = source.expand(token)
    if (elements.size === 0) throw new Error(`layer ${layer.key}: "${token}" has no elements.`)
    for (const element of elements) if (!excluded.has(element)) pool.add(element)
  }

  const parts = layer.parts.map((part) => ({
    ...part,
    conceptElements: part.concepts
      ? new Set(part.concepts.flatMap((token) => [...source.expand(token)]))
      : null,
    pattern: part.match ? new RegExp(part.match, 'i') : null,
    elements: [],
  }))
  const fallback = layer.fallback
    ? { slug: layer.fallback, name: layer.fallbackName ?? 'Other', elements: [] }
    : null
  const unmatched = []

  const centreOf = (element) => {
    const bounds = source.elementInfo(element)?.bounds
    if (!bounds || frame === null) return null
    const a = frame.toAtlas(...bounds.min)
    const b = frame.toAtlas(...bounds.max)
    return a.map((value, axis) => (value + b[axis]) / 2)
  }

  const within = (value, range) => range === undefined || (value >= range[0] && value <= range[1])

  for (const element of [...pool].sort()) {
    const name = source.elementInfo(element)?.name ?? ''
    const centre = centreOf(element)
    const part = parts.find((candidate) => {
      const byIdentity =
        (candidate.conceptElements === null && candidate.pattern === null) ||
        candidate.conceptElements?.has(element) === true ||
        (candidate.pattern !== null && candidate.pattern.test(name))
      if (!byIdentity) return false
      if (!candidate.zone) return true
      if (centre === null) return false
      return (
        within(centre[0], candidate.zone.x) &&
        within(centre[1], candidate.zone.y) &&
        within(centre[2], candidate.zone.z) &&
        within(Math.abs(centre[0]), candidate.zone.absX)
      )
    })

    if (part) part.elements.push(element)
    else if (fallback) fallback.elements.push(element)
    else unmatched.push(`${element} ${name}`)
  }

  if (unmatched.length > 0) {
    throw new Error(
      `layer ${layer.key}: ${unmatched.length} element(s) match no part and there is no fallback: ` +
        unmatched.slice(0, 15).join('; '),
    )
  }

  // Parts sharing a slug (one anatomical part defined by several rules) merge.
  const merged = new Map()
  for (const part of [...parts, ...(fallback ? [fallback] : [])]) {
    if (part.elements.length === 0) continue
    const existing = merged.get(part.slug)
    if (existing) existing.elements.push(...part.elements)
    else merged.set(part.slug, { slug: part.slug, name: part.name, elements: [...part.elements] })
  }

  return [...merged.values()]
}

/**
 * Builds `public/models/bp3d/body/<layer>.glb` in atlas space.
 */
export async function buildLayer(source, frame, layer, { cache, log = () => {} }) {
  const sourced = (layer.concepts ?? []).length > 0 ? layerParts(source, layer, frame) : []
  const resolvePoint = createPointResolver((token) =>
    elementsInAtlas(source, frame, [...source.expand(token)].sort(), cache),
  )
  const procedural = buildProcedural(layer.procedural ?? [], resolvePoint).map((item) => ({
    ...item,
    mesh: signedVolume(item.mesh) < 0 ? flipWinding(item.mesh) : item.mesh,
  }))

  const parts = [
    ...sourced.map((part) => ({
      slug: part.slug,
      name: part.name ?? part.slug,
      elements: part.elements,
      mesh: weldMesh(elementsInAtlas(source, frame, part.elements, cache)),
      illustrative: false,
    })),
    ...procedural.map((item) => ({ ...item, elements: [] })),
  ]

  const seen = new Set()
  for (const part of parts) {
    if (seen.has(part.slug))
      throw new Error(`layer ${layer.key}: part "${part.slug}" is defined twice.`)
    seen.add(part.slug)
  }

  const meshes = parts.map((part) => ({ mesh: part.mesh }))
  const sourceTriangles = meshes.reduce((total, part) => total + triangleCount(part.mesh), 0)

  let triangleBudget = layer.triangleBudget
  const byteBudget = layer.byteBudget

  for (let attempt = 0; attempt < 8; attempt++) {
    const reduced = await fitTriangleBudget(meshes, triangleBudget)
    const children = reduced.map((mesh, index) => ({
      name: structureNodeName(layer.key, parts[index].slug),
      mesh: { ...mesh, normals: computeNormals(mesh) },
      material: 'tissue',
      ...(parts[index].illustrative ? { extras: { illustrative: true } } : {}),
    }))

    const written = await writeGlb(
      { name: layer.key, children },
      { tissue: layerMaterial(layer.key) },
      { registerId: REGISTER_ID, extras: { layer: layer.key, space: 'atlas' } },
    )

    if (written.bytes.byteLength > byteBudget) {
      const next = Math.floor(triangleBudget * (byteBudget / written.bytes.byteLength) * 0.92)
      log(
        `  ${layer.key}: ${written.bytes.byteLength} bytes > ${byteBudget}; retrying at ${next} triangles`,
      )
      triangleBudget = next
      continue
    }

    const file = `models/bp3d/body/${layer.key}.glb`
    writeFile(`public/${file}`, written.bytes)

    const illustrative = parts
      .filter((part) => part.illustrative)
      .map((part) => structureNodeName(layer.key, part.slug))

    return {
      key: layer.key,
      name: layer.name ?? layer.key,
      file,
      registerId: REGISTER_ID,
      bytes: written.bytes.byteLength,
      triangles: written.triangles,
      sourceTriangles,
      sha256: sha256(written.bytes),
      bounds: { min: roundVector(written.bounds.min), max: roundVector(written.bounds.max) },
      nodes: parts.map((part) => ({
        node: structureNodeName(layer.key, part.slug),
        name: part.name,
        elements: part.elements.length,
        ...(part.illustrative ? { illustrative: true } : {}),
      })),
      ...(illustrative.length > 0
        ? { illustrative, illustrativeRegisterId: PROCEDURAL_REGISTER_ID }
        : {}),
    }
  }

  throw new Error(`layer ${layer.key}: could not meet the ${byteBudget}-byte budget.`)
}

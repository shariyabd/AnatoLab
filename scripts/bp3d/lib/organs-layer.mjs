/**
 * The full-body `organs` layer — handover 19 contract C1 — assembled from the
 * organ GLBs every lane has already shipped.
 *
 * Why from the GLBs rather than from BodyParts3D: a third of the organs are
 * not in any map file (the lungs' lobes, the ear's inner parts, the thyroid,
 * parathyroids, tonsils, salivary glands and the female organs are procedural
 * or mixed builds), and several map organs are rebuilt by lane scripts with
 * per-tissue materials. The shipped GLB is the one truth for every organ, and
 * its manifest `placement` puts it back exactly where the atlas frame had it
 * (atlas = position + p · size / FIT_SIZE, rotation always zero).
 *
 * Rules:
 *
 * - **Covered organs are left out.** An organ whose tissue another body layer
 *   already draws (skin, bones, limb muscles, the vessel tree, the nerves, the
 *   lymphatic network) would be drawn twice; it is listed in the layer row's
 *   `coveredBy` instead, so a viewer can map a selection to that layer.
 * - **Shared elements are drawn once.** Two organs may claim the same
 *   BodyParts3D element (the hyoid in the larynx and the tongue, the trachea in
 *   the lungs and the thyroid). The structure whose own element list is
 *   smallest owns it, ties to the earlier organ (slug order), as in
 *   `lib/resolve.mjs`. A structure that owns none of its elements is dropped; a
 *   structure that owns only some is kept whole (the GLB no longer knows which
 *   triangles came from which element) and reported.
 * - **Single-sided organs are mirrored.** The eyeball and ear are built from
 *   the left side only; the layer adds the right one as `<slug>__mirror-<part>`
 *   nodes, reflected across x = 0, flagged `mirrorOf` in their extras.
 * - **Triangles follow size.** Every organ GLB has 10k–150k triangles
 *   regardless of how big the organ is in the body, so each structure's share
 *   of the budget is weighted by its source triangles × the organ's atlas scale.
 */

import { createHash } from 'node:crypto'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'

import { dequantize } from '@gltf-transform/functions'

import { repoRoot } from '../../lib/config.mjs'
import { createIO } from '../../lib/io.mjs'
import { computeNormals, flipWinding, simplifyMesh, triangleCount, weldMesh } from './geometry.mjs'
import { writeGlb } from './glb.mjs'
import { LAYER_TISSUE } from './palette.mjs'

export const ORGANS_LAYER_FILE = 'models/bp3d/body/organs.glb'

/** Organs another body layer already draws → that layer's key. */
export const COVERED_BY_LAYER = Object.freeze({
  skin: 'skin',
  skull: 'skeleton',
  'rib-cage': 'skeleton',
  'vertebral-column': 'skeleton',
  pelvis: 'skeleton',
  hand: 'skeleton',
  'knee-joint': 'skeleton',
  'biceps-brachii': 'muscles',
  'vascular-system': 'arteries',
  'lymphatic-system': 'lymphatic',
  'spinal-cord': 'nerves',
  'peripheral-nerves': 'nerves',
})

/** Organs modelled from one side only; the layer adds the other side. */
export const MIRRORED_ORGANS = Object.freeze(['eyeball', 'ear'])

/** Procedural duplicates of another organ's procedural nodes (no elements to compare). */
export const DUPLICATE_NODES = Object.freeze([
  'parathyroid-glands__thyroid-right-lobe',
  'parathyroid-glands__thyroid-left-lobe',
  'parathyroid-glands__thyroid-isthmus',
])

/** The body in BodyParts3D is male; female organs are illustrative and flagged. */
export const ORGAN_SEX = Object.freeze({
  uterus: 'female',
  ovaries: 'female',
  'uterine-tubes': 'female',
  vagina: 'female',
  testes: 'male',
  'prostate-gland': 'male',
  penis: 'male',
})

const ARTERY = /(^|-)(arter(y|ies)|aorta|pulmonary-trunk)(-|$)/
const VEIN = /(^|-)(veins?|vena|venae|cavae?|portal-vein)(-|$)/

const round = (value, places = 4) => Number(value.toFixed(places))
const roundVector = (vector, places = 4) => vector.map((value) => round(value, places))

function linearToHex(rgb) {
  return `#${rgb
    .slice(0, 3)
    .map((c) => {
      const s = c <= 0.0031308 ? c * 12.92 : 1.055 * c ** (1 / 2.4) - 0.055
      return Math.round(Math.min(1, Math.max(0, s)) * 255)
        .toString(16)
        .padStart(2, '0')
    })
    .join('')}`
}

function applyMatrix(positions, m) {
  const out = new Float32Array(positions.length)
  for (let i = 0; i < positions.length; i += 3) {
    const [x, y, z] = [positions[i], positions[i + 1], positions[i + 2]]
    out[i] = m[0] * x + m[4] * y + m[8] * z + m[12]
    out[i + 1] = m[1] * x + m[5] * y + m[9] * z + m[13]
    out[i + 2] = m[2] * x + m[6] * y + m[10] * z + m[14]
  }
  return out
}

/**
 * One organ GLB → its structure meshes in atlas space, with their materials.
 * @returns {Promise<Array<{ node, mesh, material: { color, roughness, metallic, doubleSided, name }, extras }>>}
 */
export async function readOrganInAtlas(io, row, fitSize) {
  const document = await io.read(resolve(repoRoot, 'public', row.file))
  await document.transform(dequantize())

  const scale = row.placement.size / fitSize
  const [px, py, pz] = row.placement.position
  const parts = []

  for (const node of document.getRoot().listNodes()) {
    const mesh = node.getMesh()
    if (mesh === null) continue
    const matrix = node.getWorldMatrix()

    for (const primitive of mesh.listPrimitives()) {
      const fit = applyMatrix(primitive.getAttribute('POSITION').getArray(), matrix)
      const positions = new Float32Array(fit.length)
      for (let i = 0; i < fit.length; i += 3) {
        positions[i] = px + fit[i] * scale
        positions[i + 1] = py + fit[i + 1] * scale
        positions[i + 2] = pz + fit[i + 2] * scale
      }
      const indexAccessor = primitive.getIndices()
      const indices = indexAccessor
        ? Uint32Array.from(indexAccessor.getArray())
        : Uint32Array.from({ length: positions.length / 3 }, (_, i) => i)

      const material = primitive.getMaterial()
      parts.push({
        node: node.getName(),
        mesh: weldMesh({ positions, indices }, 1e-5),
        material: {
          name: material?.getName() || `${row.slug}-tissue`,
          color: linearToHex(material?.getBaseColorFactor() ?? [0.6, 0.4, 0.4, 1]),
          roughness: material?.getRoughnessFactor() ?? 0.5,
          metallic: material?.getMetallicFactor() ?? 0,
          doubleSided: material?.getDoubleSided() ?? false,
        },
        extras: node.getExtras() ?? {},
      })
    }
  }

  return parts
}

/** element → the organ/structure that draws it (fewest elements wins, ties to the earlier organ). */
export function elementOwners(rows) {
  const owner = new Map()
  rows.forEach((row, organIndex) => {
    for (const structure of row.structures) {
      const specificity = (structure.elements ?? []).length
      for (const element of structure.elements ?? []) {
        const current = owner.get(element)
        if (current === undefined || specificity < current.specificity) {
          owner.set(element, { organIndex, node: structure.node, specificity })
        }
      }
    }
  })
  return owner
}

/**
 * Which structures of `row` the layer draws. Pure, for the tests.
 * @returns {{ keep: Set<string>, dropped: string[], partial: string[] }}
 */
export function selectStructures(row, organIndex, owner) {
  const keep = new Set()
  const dropped = []
  const partial = []

  for (const structure of row.structures) {
    if (DUPLICATE_NODES.includes(structure.node)) {
      dropped.push(structure.node)
      continue
    }
    const elements = structure.elements ?? []
    if (elements.length === 0) {
      keep.add(structure.node)
      continue
    }
    const owned = elements.filter((element) => {
      const o = owner.get(element)
      return o?.organIndex === organIndex && o.node === structure.node
    })
    // Region pieces of one element all share it; the owner is the first listed,
    // but its siblings belong to the same organ and must stay.
    const sameOrgan = elements.filter((element) => owner.get(element)?.organIndex === organIndex)
    if (owned.length === 0 && sameOrgan.length === 0) {
      dropped.push(structure.node)
    } else {
      keep.add(structure.node)
      if (sameOrgan.length < elements.length) partial.push(structure.node)
    }
  }

  return { keep, dropped, partial }
}

/** Budget share per part: source triangles × atlas scale, floor `minimum`, relaxed to fit. */
export function allocateTriangles(parts, budget, minimum = 48) {
  const weights = parts.map((part) => part.triangles * part.scale)
  const total = weights.reduce((sum, weight) => sum + weight, 0)
  let factor = budget / (total || 1)

  for (let attempt = 0; attempt < 20; attempt++) {
    const targets = parts.map((part, i) =>
      Math.min(
        part.triangles,
        Math.max(Math.min(part.triangles, minimum), Math.floor(weights[i] * factor)),
      ),
    )
    const sum = targets.reduce((a, b) => a + b, 0)
    if (sum <= budget || attempt === 19) return targets
    factor *= (budget / sum) * 0.99
  }
  return parts.map((part) => part.triangles)
}

function mirrorX(mesh) {
  const positions = Float32Array.from(mesh.positions)
  for (let i = 0; i < positions.length; i += 3) positions[i] = -positions[i]
  return flipWinding({ positions, indices: mesh.indices })
}

/**
 * Builds public/models/bp3d/body/organs.glb from the organ rows of the merged
 * manifest and returns its layer row.
 */
export async function buildOrgansLayerFromGlbs(
  organRows,
  { fitSize, triangleBudget, byteBudget, log = () => {} },
) {
  const io = await createIO()
  const rows = [...organRows]
    .filter((row) => !(row.slug in COVERED_BY_LAYER))
    .sort((a, b) => a.slug.localeCompare(b.slug))
  const owner = elementOwners(rows)

  const organs = []
  const parts = []

  for (const [organIndex, row] of rows.entries()) {
    const { keep, dropped, partial } = selectStructures(row, organIndex, owner)
    if (dropped.length > 0) log(`  ${row.slug}: drawn by another organ — ${dropped.join(', ')}`)
    if (partial.length > 0)
      log(`  ${row.slug}: shares some elements, kept whole — ${partial.join(', ')}`)

    const read = await readOrganInAtlas(io, row, fitSize)
    const multiMaterial = new Set(read.map((part) => part.material.color)).size > 1
    const scale = row.placement.size / fitSize
    const structureByNode = new Map(row.structures.map((s) => [s.node, s]))
    const children = []

    const add = (part, name, mesh, extras) => {
      const structure = structureByNode.get(part.node)
      // A one-colour organ gets its vessels in vessel colours, so the heart's
      // aorta and the liver's portal vein read as vessels in the body view.
      const slug = part.node.split('__')[1] ?? ''
      let material = { ...part.material }
      if (!multiMaterial && ARTERY.test(slug)) material = { ...material, ...LAYER_TISSUE.arteries }
      else if (!multiMaterial && VEIN.test(slug)) material = { ...material, ...LAYER_TISSUE.veins }
      const materialKey = `${row.slug}:${material.name}:${material.color}`
      const entry = {
        name,
        mesh,
        materialKey,
        material,
        triangles: triangleCount(mesh),
        scale,
        lockBorder: true,
        extras: {
          ...(structure?.illustrative || part.extras.illustrative ? { illustrative: true } : {}),
          ...extras,
        },
      }
      parts.push(entry)
      children.push(entry)
    }

    for (const part of read) {
      if (!keep.has(part.node)) continue
      add(part, part.node, part.mesh, {})
      if (MIRRORED_ORGANS.includes(row.slug)) {
        const structure = part.node.split('__')[1]
        add(part, `${row.slug}__mirror-${structure}`, mirrorX(part.mesh), {
          mirrorOf: part.node,
          side: 'right',
        })
      }
    }

    if (children.length > 0) organs.push({ row, children })
  }

  const sourceTriangles = parts.reduce((sum, part) => sum + part.triangles, 0)
  let budget = triangleBudget

  for (let attempt = 0; attempt < 6; attempt++) {
    const targets = allocateTriangles(parts, Math.floor(budget * 0.97))
    const reduced = new Map()
    for (const [i, part] of parts.entries()) {
      reduced.set(part, await simplifyMesh(part.mesh, targets[i], { lockBorder: part.lockBorder }))
    }

    const materials = {}
    for (const part of parts) materials[part.materialKey] = part.material

    const tree = {
      name: 'organs',
      children: organs.map(({ row, children }) => ({
        name: row.slug,
        extras: {
          system: row.system,
          ...(row.illustrative ? { illustrative: true } : {}),
          ...(ORGAN_SEX[row.slug] ? { sex: ORGAN_SEX[row.slug] } : {}),
        },
        children: children.map((child) => {
          const mesh = reduced.get(child)
          return {
            name: child.name,
            mesh: { ...mesh, normals: computeNormals(mesh) },
            material: child.materialKey,
            ...(Object.keys(child.extras).length > 0 ? { extras: child.extras } : {}),
          }
        }),
      })),
    }

    const illustrativeNodes = parts.filter((p) => p.extras.illustrative).map((p) => p.name)
    const written = await writeGlb(tree, materials, {
      registerId: 'BPD-03',
      extras: {
        layer: 'organs',
        space: 'atlas',
        illustrativeNodes,
        note: 'Illustrative nodes are AnatoLab procedural work (PRC-02, PRC-03, PRC-04), not BodyParts3D.',
      },
    })

    if (written.bytes.byteLength > byteBudget) {
      budget = Math.floor(budget * (byteBudget / written.bytes.byteLength) * 0.92)
      log(`  organs layer over its byte budget; retrying at ${budget} triangles`)
      continue
    }

    const path = resolve(repoRoot, 'public', ORGANS_LAYER_FILE)
    mkdirSync(dirname(path), { recursive: true })
    writeFileSync(path, written.bytes)

    return {
      key: 'organs',
      name: 'Organs',
      file: ORGANS_LAYER_FILE,
      registerId: 'BPD-03',
      bytes: written.bytes.byteLength,
      triangles: written.triangles,
      sourceTriangles,
      sha256: createHash('sha256').update(written.bytes).digest('hex'),
      bounds: { min: roundVector(written.bounds.min), max: roundVector(written.bounds.max) },
      nodes: organs.map(({ row, children }) => ({
        node: row.slug,
        name: row.name,
        system: row.system,
        ...(row.illustrative ? { illustrative: true } : {}),
        ...(row.illustrative
          ? { illustrativeRegisterId: row.illustrativeRegisterId ?? row.registerId }
          : {}),
        ...(ORGAN_SEX[row.slug] ? { sex: ORGAN_SEX[row.slug] } : {}),
        children: children.map((child) => child.name),
      })),
      illustrative: illustrativeNodes,
      coveredBy: { ...COVERED_BY_LAYER },
    }
  }

  throw new Error(`organs layer: could not meet the ${byteBudget}-byte budget.`)
}

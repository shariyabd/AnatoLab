/**
 * Node tree + indexed meshes → a compressed GLB, measured with the same code
 * the rest of the pipeline uses (scripts/lib/measure.mjs).
 *
 * The tree is plain data:
 *
 *   { name: 'stomach', children: [
 *       { name: 'stomach__fundus', mesh: { positions, normals, indices }, material: 'tissue' },
 *   ] }
 *
 * Geometry is written already in its final space — FIT space for an organ,
 * atlas space for a body layer — so the file needs no normalisation pivot and
 * the verifier's bounds check reads the numbers the build intended.
 */

import { Document, Logger } from '@gltf-transform/core'
import { meshopt } from '@gltf-transform/functions'
import { MeshoptEncoder } from 'meshoptimizer'

import { createIO } from '../../lib/io.mjs'
import { countTriangles, measureBounds } from '../../lib/measure.mjs'

export const ATTRIBUTION_SHIPPED =
  'BodyParts3D, © The Database Center for Life Science licensed under CC Attribution-Share Alike 2.1 Japan'
export const ATTRIBUTION_ALTERNATE =
  'BodyParts3D, © The Database Center for Life Science licensed under CC Attribution 4.0 International'
export const ATTRIBUTIONS = [ATTRIBUTION_SHIPPED, ATTRIBUTION_ALTERNATE]
export const LICENCE_LABEL = 'CC BY-SA 2.1 JP (treated as share-alike)'
export const SOURCE_LABEL = 'BodyParts3D 4.0'

/** sRGB hex → linear RGB, which is what glTF baseColorFactor holds. */
export function hexToLinear(hex) {
  const value = Number.parseInt(hex.replace('#', ''), 16)
  return [(value >> 16) & 255, (value >> 8) & 255, value & 255].map((channel) => {
    const c = channel / 255
    return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
  })
}

/**
 * @param {object} tree root node spec
 * @param {Record<string, { color: string, roughness?: number, metallic?: number }>} materials
 * @param {{ registerId?: string, extras?: object }} meta
 * @returns {Promise<{ bytes: Uint8Array, triangles: number, bounds: object }>}
 */
export async function writeGlb(tree, materials, meta = {}) {
  // WARN, as in scripts/lib/io.mjs: the transforms otherwise narrate every pass.
  const document = new Document().setLogger(new Logger(Logger.Verbosity.WARN))
  const buffer = document.createBuffer()
  const root = document.getRoot()

  const asset = root.getAsset()
  asset.generator = 'AnatoLab scripts/bp3d'
  asset.copyright = `${ATTRIBUTION_SHIPPED}. Derived by AnatoLab; same licence (share-alike).`
  asset.extras = {
    source: SOURCE_LABEL,
    licence: LICENCE_LABEL,
    attribution: ATTRIBUTIONS,
    ...(meta.registerId ? { registerId: meta.registerId } : {}),
    ...(meta.extras ?? {}),
  }

  const materialByKey = new Map()
  const material = (key) => {
    if (!materialByKey.has(key)) {
      const spec = materials[key]
      if (!spec) throw new Error(`No material "${key}" is defined.`)

      materialByKey.set(
        key,
        document
          .createMaterial(spec.name ?? key)
          .setBaseColorFactor([...hexToLinear(spec.color), 1])
          .setRoughnessFactor(spec.roughness ?? 0.6)
          .setMetallicFactor(spec.metallic ?? 0)
          .setDoubleSided(spec.doubleSided ?? false),
      )
    }

    return materialByKey.get(key)
  }

  const build = (spec) => {
    const node = document.createNode(spec.name)

    if (spec.mesh && spec.mesh.indices.length > 0) {
      const { positions, normals, indices } = spec.mesh
      const vertexCount = positions.length / 3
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
            .setArray(vertexCount <= 65535 ? Uint16Array.from(indices) : Uint32Array.from(indices))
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

  // Measure the file as written, not the document we built: quantisation moves
  // bounds by a hair and the verifier will read the file.
  const written = await io.readBinary(bytes)

  return { bytes, triangles: countTriangles(written), bounds: measureBounds(written) }
}

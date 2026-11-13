/**
 * BodyParts3D body frame → atlas space.
 *
 * **Atlas space** (handover 18 C1, handover 19 C1): y up, body height 10 units,
 * soles at y = −5, crown at y = +5, +x is the patient's LEFT, +z is anterior.
 *
 * **The BodyParts3D frame**, verified against the data rather than assumed
 * (element header bounds, millimetres):
 *
 *   +X = patient's left   — left kidney FJ3145 spans x 32.8…90.4, right kidney
 *                           FJ3147 spans x −87.6…−30.4; the stomach FJ2564 lies
 *                           mostly at +x (−29…106)
 *   +Y = posterior        — the face is at the most negative y (upper gingiva
 *                           FJ1252 y −182…−128; skin y −247…45), and the
 *                           kidneys (retroperitoneal) sit behind the stomach
 *   +Z = superior         — skin FJ2810 spans z −78 (soles) … 1641 (crown)
 *
 * Both frames are right-handed — (left, posterior, up) and (left, up, anterior)
 * — so the map between them is a proper rotation about x, not a reflection:
 *
 *   atlas.x =  (X − cx) · s
 *   atlas.y =  (Z − zmin) · s − 5
 *   atlas.z = −(Y − cy) · s
 *
 * with s = 10 / (zmax − zmin) of the skin, and (cx, cy) the centre of the skin's
 * bounding box in the horizontal plane. The rotation matrix has determinant +1,
 * so triangle winding survives the transform unchanged.
 */

/** FMA concept whose bounding box defines the frame: the whole-body skin. */
export const FRAME_CONCEPT = 'FMA7163'

export const ATLAS_SPACE = Object.freeze({
  height: 10,
  soles: -5,
  crown: 5,
  leftIsPositiveX: true,
  anteriorIsPositiveZ: true,
})

/**
 * Builds the transform from the skin's bounds (millimetres, body frame).
 *
 * @param {{ min: number[], max: number[] }} bounds
 */
export function createAtlasFrame(bounds) {
  const [minX, minY, minZ] = bounds.min
  const [maxX, maxY, maxZ] = bounds.max
  const height = maxZ - minZ

  if (!(height > 0)) throw new Error('The frame concept has no vertical extent.')

  const scale = ATLAS_SPACE.height / height
  const cx = (minX + maxX) / 2
  const cy = (minY + maxY) / 2

  /** One point, body frame (mm) → atlas units. */
  const toAtlas = (x, y, z) => [
    (x - cx) * scale,
    (z - minZ) * scale + ATLAS_SPACE.soles,
    -(y - cy) * scale,
  ]

  /** A packed xyz array, in place-free: returns a new Float32Array. */
  const positionsToAtlas = (positions) => {
    const out = new Float32Array(positions.length)

    for (let i = 0; i < positions.length; i += 3) {
      out[i] = (positions[i] - cx) * scale
      out[i + 1] = (positions[i + 2] - minZ) * scale + ATLAS_SPACE.soles
      out[i + 2] = -(positions[i + 1] - cy) * scale
    }

    return out
  }

  return {
    scale,
    millimetresPerUnit: 1 / scale,
    origin: { cx, cy, minZ },
    toAtlas,
    positionsToAtlas,
  }
}

/** Bounds of every element of the frame concept, merged. */
export function frameBoundsFromSource(source) {
  const elements = [...source.expand(FRAME_CONCEPT)]

  if (elements.length === 0) {
    throw new Error(`The frame concept ${FRAME_CONCEPT} (skin) has no elements in the source.`)
  }

  const min = [Infinity, Infinity, Infinity]
  const max = [-Infinity, -Infinity, -Infinity]

  for (const id of elements) {
    const { positions } = source.readElement(id)

    for (let i = 0; i < positions.length; i += 3) {
      for (let axis = 0; axis < 3; axis++) {
        const value = positions[i + axis]
        if (value < min[axis]) min[axis] = value
        if (value > max[axis]) max[axis] = value
      }
    }
  }

  return { min, max }
}

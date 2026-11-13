/**
 * Placement maths: from a normalised GLB to its place in the body.
 *
 * Pure functions over `Object3D` transforms, split out so the one piece of
 * arithmetic every organ placement depends on can be tested without a viewer.
 */

import type { Object3D } from 'three'
import { FIT_SIZE } from '../constants'
import type { AtlasPlacement } from './types'

/**
 * Uniform scale for a placement. Every model's longest axis already measures
 * FIT_SIZE (the asset manager guarantees it), so this is the only factor
 * needed to make that axis measure `size` atlas units.
 */
export function atlasScaleFor(size: number): number {
  if (!Number.isFinite(size) || size <= 0) return 1 / FIT_SIZE
  return size / FIT_SIZE
}

/**
 * Writes a placement onto an object's transform.
 *
 * `mirrored` reflects the whole transform across the midsagittal plane
 * (x = 0). Written out, reflecting T·R·S by M = diag(-1, 1, 1) is
 *
 *   M·T·R·S = T(-x, y, z) · (M·R·M) · (M·S)
 *
 * and conjugating an XYZ Euler rotation by M negates its y and z angles, while
 * M·S is S with its x component negated. So a mirrored instance is the same
 * placement with x, rotation.y, rotation.z and scale.x negated — which gives a
 * true mirror image (a left eye from a right eye) rather than a copy that is
 * merely moved across. Three flips the triangle winding itself for a negative
 * determinant, so the mirrored mesh still lights and culls correctly.
 */
export function applyPlacement(
  object: Object3D,
  placement: AtlasPlacement,
  mirrored = false,
): void {
  const [x, y, z] = placement.position
  const [rx, ry, rz] = placement.rotation
  const scale = atlasScaleFor(placement.size)
  const sign = mirrored ? -1 : 1

  object.position.set(x * sign, y, z)
  object.rotation.set(rx, ry * sign, rz * sign, 'XYZ')
  object.scale.set(scale * sign, scale, scale)
  object.updateMatrixWorld(true)
}

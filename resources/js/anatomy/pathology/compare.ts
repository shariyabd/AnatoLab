/**
 * Split-screen compare: the healthy organ left of the divider, the condition
 * right of it, on one canvas and one camera.
 *
 * Two scissored passes of the same scene. Between them the caller swaps the
 * organ's materials (healthy ↔ patched) and hides or shows the inclusions, so
 * the two halves are the same model from the same eye and the divider is a
 * true before/after rather than two viewers drifting out of step.
 *
 * The divider handle is the host's to draw; this provides the geometry for it.
 */

import type { Camera, Scene, WebGLRenderer } from 'three'

/** Default divider position — dead centre. */
export const DEFAULT_SPLIT = 0.5

/** Keeps a sliver of each side visible, so neither half can vanish under the handle. */
export const MIN_SPLIT = 0.02
export const MAX_SPLIT = 0.98

export function clampSplit(split: number): number {
  if (!Number.isFinite(split)) return DEFAULT_SPLIT
  return Math.min(MAX_SPLIT, Math.max(MIN_SPLIT, split))
}

/** A pointer's clientX → split 0–1 across `rect`. */
export function splitFromClientX(clientX: number, rect: { left: number; width: number }): number {
  if (rect.width <= 0) return DEFAULT_SPLIT
  return clampSplit((clientX - rect.left) / rect.width)
}

/** The divider's x, in CSS pixels from the canvas's left edge. */
export function dividerX(split: number, width: number): number {
  return clampSplit(split) * width
}

/** True when `clientX` is within `tolerance` CSS pixels of the divider. */
export function hitsDivider(
  clientX: number,
  rect: { left: number; width: number },
  split: number,
  tolerance = 14,
): boolean {
  return Math.abs(clientX - rect.left - dividerX(split, rect.width)) <= tolerance
}

/** The two things the caller does between passes. */
export interface ComparePasses {
  showHealthy(): void
  showCondition(): void
}

/** The renderer methods split rendering uses. A test double may lack scissoring. */
type ScissorRenderer = Pick<WebGLRenderer, 'render' | 'setScissor' | 'setScissorTest'>

export function supportsScissor(renderer: unknown): renderer is ScissorRenderer {
  const candidate = renderer as Partial<ScissorRenderer> | null
  return (
    candidate !== null &&
    typeof candidate.setScissor === 'function' &&
    typeof candidate.setScissorTest === 'function'
  )
}

/**
 * Draws one compare frame: healthy on [0, split), condition on [split, 1].
 * `width` and `height` are CSS pixels, which is what `setScissor` takes.
 * Always leaves the condition showing and the scissor test off.
 */
export function renderSplit(
  renderer: ScissorRenderer,
  scene: Scene,
  camera: Camera,
  width: number,
  height: number,
  split: number,
  passes: ComparePasses,
): void {
  const x = Math.round(dividerX(split, width))

  renderer.setScissorTest(true)
  try {
    passes.showHealthy()
    renderer.setScissor(0, 0, x, height)
    renderer.render(scene, camera)

    passes.showCondition()
    renderer.setScissor(x, 0, Math.max(0, width - x), height)
    renderer.render(scene, camera)
  } finally {
    passes.showCondition()
    renderer.setScissorTest(false)
  }
}

/**
 * The Body Atlas contract — handover 18 C6, moved onto the real BodyParts3D
 * body by handover 19 (lane B-ATLAS-V2).
 *
 * Framework-free like the rest of `resources/js/anatomy/`: the only consumer is
 * the bridge composable `resources/js/composables/useBodyAtlas.ts`, which hands
 * the viewer a fully-formed `AtlasBodyDto` and never lets it fetch anything but
 * the model URLs inside it (docs/engineering.md invariant 3).
 *
 * ## Atlas space
 *
 * One shared scene, y up, measured against a 10-unit body (C1 `atlasSpace`):
 *
 * - soles at y = -5, crown at y = +5;
 * - +x is the patient's **left** (the camera faces the patient, so it appears on
 *   the viewer's right, as in every anatomical plate);
 * - +z is anterior, towards the default camera.
 *
 * ## Where an organ comes from
 *
 * The body is drawn from the C1 layer GLBs, which are already in atlas space:
 * skin, skeleton, muscles, arteries, veins, nerves, lymphatics and organs. An
 * organ is **a set of named nodes in those layers** — the heart is the node
 * `heart` in the organs layer; the skull is `skeleton__skull` and
 * `skeleton__mandible` in the skeleton layer, because the organs layer leaves
 * out what another layer already draws (C1 `coveredBy`).
 *
 * An organ the manifest does not know can still be placed from its own
 * FIT-normalised GLB (`source.kind === 'model'`): scale is `size / FIT_SIZE`.
 */

import type { Vec3 } from '../types'

export type { Unsubscribe, Vec3 } from '../types'

export type AtlasLayerKey =
  'skin' | 'skeleton' | 'muscles' | 'arteries' | 'veins' | 'nerves' | 'lymphatic' | 'organs'

/**
 * BodyParts3D is a male body; the female reproductive organs are illustrative
 * and sit in the same pelvis, so only one set is ever shown.
 */
export type AtlasSex = 'male' | 'female'

export interface AtlasSystemDto {
  readonly slug: string
  readonly name: string
  /** A UI colour (hex). Used for the hover chip swatch, never to repaint tissue. */
  readonly color: string
}

export interface AtlasPlacement {
  /** Where the organ's centre sits, in atlas units. */
  readonly position: Vec3
  /** Length of the organ's longest axis, in atlas units. Scale = size / FIT_SIZE. */
  readonly size: number
  /** Euler angles in **radians**, XYZ order, applied to the normalised model. */
  readonly rotation: Vec3
  /**
   * Adds a second instance mirrored across the midsagittal plane (x = 0) — one
   * eyeball placement gives two eyes. Both instances pick as this organ.
   */
  readonly mirror?: boolean
}

export interface AtlasLayerDto {
  readonly key: AtlasLayerKey
  /** The layer GLB, in atlas space. */
  readonly url: string
  /** Download size, so a host can say what a toggle will cost. */
  readonly bytes: number
  /** Shown on load. A hidden layer is not downloaded until it is first shown. */
  readonly visible: boolean
  /** The body system of every node no organ claims (the femur is musculoskeletal). */
  readonly system: string | null
  /** Per-node systems where they differ from `system` (the organs layer). */
  readonly nodeSystems?: Readonly<Record<string, string>>
  /** Nodes that belong to one sex; hidden while the other sex is shown. */
  readonly sexNodes?: Readonly<Record<string, AtlasSex>>
  /**
   * Nodes the organs layer also draws (the spleen in the lymphatic layer).
   * Hidden while the organs layer is visible, so nothing is drawn twice.
   */
  readonly redundantNodes?: readonly string[]
}

export interface AtlasPartRef {
  readonly layer: AtlasLayerKey
  /** A direct child of the layer root: `heart`, `skeleton__skull`. */
  readonly node: string
}

export type AtlasOrganSource =
  | { readonly kind: 'layer'; readonly parts: readonly AtlasPartRef[] }
  | { readonly kind: 'model'; readonly url: string; readonly placement: AtlasPlacement }

export interface AtlasOrganDto {
  readonly id: string
  readonly slug: string
  /** Already translated; the hover chip shows it as given. */
  readonly name: string
  readonly system: AtlasSystemDto
  readonly accentColor: string
  readonly sex: AtlasSex | null
  readonly source: AtlasOrganSource
}

export interface AtlasBodyDto {
  readonly layers: readonly AtlasLayerDto[]
  readonly organs: readonly AtlasOrganDto[]
}

export interface BodyAtlasOptions {
  /** Honour `prefers-reduced-motion`: camera jumps, no auto-rotate. */
  readonly reducedMotion?: boolean
  /** Cheaper context: no MSAA, pixel ratio capped at 1. */
  readonly lowPower?: boolean
  /** Accessible name of the canvas. The library never localises; the host passes it. */
  readonly canvasLabel?: string
}

export type AtlasFailureReason =
  'webgl-unavailable' | 'model-not-found' | 'decode-failed' | 'network'

export type AtlasLayerStatus = 'idle' | 'loading' | 'loaded' | 'failed'

export interface AtlasEventMap {
  /** Selection changed, from a click or from `selectOrgan`. */
  'organ:selected': { slug: string | null }
  /** Hover changed. `name` is present whenever `slug` is. */
  'organ:hovered': { slug: string | null; name?: string }
  /**
   * Progress over the initial load (the visible layers plus any organ placed
   * from its own model). `loaded` and `total` count items settled; `fraction`
   * folds in byte progress, for a smooth bar.
   */
  'load:progress': { loaded: number; total: number; fraction: number }
  /**
   * A layer (`layer` set) or a model-placed organ (`slug` set) failed, or the
   * atlas cannot render at all (both null, reason `webgl-unavailable`). One
   * failure never stops the rest. `detail` is an English diagnostic, not copy.
   */
  'load:failed': {
    reason: AtlasFailureReason
    detail: string
    layer: AtlasLayerKey | null
    slug: string | null
  }
  /** A layer was shown or hidden, or its download moved on. */
  'layer:changed': { key: AtlasLayerKey; visible: boolean; status: AtlasLayerStatus }
  /** The initial load has settled. Fires once per `loadBody` call that completes. */
  ready: { loaded: number; failed: number }
}

export type AtlasEventName = keyof AtlasEventMap

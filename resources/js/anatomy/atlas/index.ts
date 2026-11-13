/**
 * Public surface of the Body Atlas (handover 18 C6, handover 19 B-ATLAS-V2).
 *
 * Only `resources/js/composables/useBodyAtlas.ts` should import from here,
 * exactly as only `useAnatomyViewer.ts` imports `../index.ts`
 * (docs/engineering.md invariant 3).
 */

export {
  BodyAtlasViewer,
  FADED_OPACITY,
  HOME_TARGET_Y,
  XRAY_ORGAN_OPACITY,
  type BodyAtlasDependencies,
} from './BodyAtlasViewer'
export {
  ATLAS_LAYER_KEYS,
  DEFAULT_BODY_OPACITY,
  XRAY_LAYER_OPACITY,
  isAtlasLayerKey,
} from './layers'
export { atlasScaleFor, applyPlacement } from './placement'
export {
  createBodyShell,
  createFloorDisc,
  type BodyShell,
  type BodyShellOptions,
} from './bodyShell'
export type * from './types'

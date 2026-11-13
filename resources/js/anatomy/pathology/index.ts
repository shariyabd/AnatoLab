/**
 * Healthy vs unhealthy visuals (handover 19, contract C5).
 *
 * Framework-free, like the rest of `anatomy/`: no Vue, no fetch. The viewer
 * drives it through `applyCondition`, `clearCondition` and `setCompareMode`;
 * nothing outside `AnatomyViewer` needs the classes here.
 */

export {
  PATHOLOGY_PRESETS,
  PATHOLOGY_PRESET_KEYS,
  PATTERN_KIND,
  createRandom,
  defaultSeed,
  isPathologyPreset,
  type ColourMix,
  type InclusionKind,
  type PatternKind,
  type PresetSpec,
  type RegionBias,
} from './presets'
export {
  PATHOLOGY_PROGRAM_KEY,
  createPathologyUniforms,
  createPatchedMaterial,
  installPatch,
  isPatched,
  patchShader,
  uniformsOf,
  type PatchGeometry,
  type PatchReport,
  type PatchableShader,
  type PathologyUniforms,
} from './materialPatch'
export {
  boundsOf,
  collectMeshes,
  nearestSurface,
  placeCondition,
  sampleSurface,
  seedOffset,
  type PathologySubject,
  type SurfaceSample,
} from './geometryFx'
export { INCLUSIONS_NAME, PathologyInclusions } from './inclusions'
export {
  DEFAULT_SPLIT,
  MAX_SPLIT,
  MIN_SPLIT,
  clampSplit,
  dividerX,
  hitsDivider,
  renderSplit,
  splitFromClientX,
  supportsScissor,
  type ComparePasses,
} from './compare'
export { PathologyController, toVector, type ConditionSetup } from './PathologyController'

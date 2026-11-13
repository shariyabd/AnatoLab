/**
 * Public surface of the Living Body (handover 19 contract C6).
 *
 * Only `resources/js/composables/useLivingBody.ts` should import from here,
 * exactly as only `useBodyAtlas.ts` imports `../atlas` (docs/engineering.md
 * invariant 3).
 */

export {
  LivingBodyViewer,
  DEFAULT_BLOOD_PARTICLES,
  VITALS_INTERVAL_S,
  type LivingBodyDependencies,
} from './LivingBodyViewer'
export {
  PhysiologyModel,
  BLADDER_CAPACITY_ML,
  BLADDER_FIRST_URGE_ML,
  BLADDER_STRONG_URGE_ML,
  DIGESTION_DURATIONS,
} from './PhysiologyModel'
export {
  SCENARIOS,
  SCENARIO_KEYS,
  MIN_SPEED,
  MAX_SPEED,
  clampSpeed,
  isScenarioKey,
  type ScenarioTargets,
} from './scenarios'
export { LIVING_EVENT_KEYS } from './events'
export { DEFAULT_LAYER_VISIBILITY } from './layers'
export {
  PROCEDURAL_PATHS,
  PATH_KEYS,
  PolylinePath,
  resolveBranches,
  type ResolvedBranch,
} from './path'
export { toLivingLoadInput, type ManifestMappingOptions } from './manifest'
export { HORMONE_COLORS } from './effects/hormones'
export { DEFAULT_BRANCH_PARTICLES } from './effects/bloodFlow'
export type * from './types'

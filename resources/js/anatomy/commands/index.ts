/**
 * The AI → 3D command bridge (handover 21): the runner, its guards, and their types.
 */

export {
  ViewerCommandRunner,
  type CommandViewer,
  type RunnerContext,
  type RunnerHooks,
  type RunOptions,
} from './ViewerCommandRunner'
export {
  MAX_HIGHLIGHT,
  MAX_TRACE,
  MIN_TRACE,
  VIEWER_ACTION_TYPES,
  guardAction,
  type GuardResult,
  type SkipReason,
} from './actionGuards'

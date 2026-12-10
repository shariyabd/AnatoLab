/**
 * "Show me" demonstrations (handover 30, program §4.9): the script shape and
 * the ports `DemonstrationPlayer` plays it through.
 *
 * Framework-free and type-only apart from constants, like the rest of
 * `resources/js/anatomy/`. The server builds every script from published
 * pathways; actions are already validated there and are re-validated by
 * `ViewerCommandRunner` behind the executor port.
 */

import type { CameraState, RunReport, ViewerAction } from '../types'

export type DemonstrationStepKind = 'explain' | 'action' | 'predict' | 'pause'

export const DEMONSTRATION_STEP_KINDS: readonly DemonstrationStepKind[] = [
  'explain',
  'action',
  'predict',
  'pause',
]

export interface DemonstrationStep {
  readonly kind: DemonstrationStepKind
  readonly text?: string
  readonly actions?: readonly ViewerAction[]
  /** Handover 28's seam; ignored until it lands (a predict step plays as a pause). */
  readonly predictionSlug?: string
  readonly organSlug?: string
}

export interface DemonstrationScript {
  readonly title: string
  readonly pathwaySlug?: string
  readonly steps: readonly DemonstrationStep[]
}

/** useViewerCommands' return value satisfies this. */
export interface DemonstrationExecutor {
  run(actions: readonly unknown[]): Promise<RunReport>
  cancel(): void
}

/** Resolves when the text has been spoken, or its caption time has elapsed; rejects never. */
export interface DemonstrationNarrator {
  say(text: string, signal: AbortSignal): Promise<void>
  pause(): void
  resume(): void
  stop(): void
}

export interface DemonstrationCamera {
  get(): CameraState | null
  set(state: CameraState): Promise<void>
}

export type DemonstrationState = 'idle' | 'playing' | 'paused' | 'waiting' | 'ended'

export interface DemonstrationEventMap {
  step: { index: number; step: DemonstrationStep }
  state: { state: DemonstrationState }
  waiting: { index: number; kind: 'pause' | 'predict'; predictionSlug?: string }
  skipped: { index: number; report: RunReport }
  ended: { stepsSeen: number }
}

export type DemonstrationEvent = keyof DemonstrationEventMap

export type Unsubscribe = () => void

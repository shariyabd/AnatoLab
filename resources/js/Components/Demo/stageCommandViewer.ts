/**
 * A `CommandViewer` over a `ViewerStage`, for hosts that mount the stage and
 * play demonstrations (handover 30; reused by handovers 31 and 32).
 *
 * The same mapping as Explore's inline adapter, plus the camera state the
 * player needs to restore the view on exit. Pure: it closes over a getter,
 * because a stage's template ref is bound after setup, and resolves to a
 * no-op when there is no stage.
 */

import type { CommandViewer } from '@/composables/useViewerCommands'
import type { DemonstrationCamera } from '@/anatomy/commands/demonstration'
import type {
  CameraState,
  HighlightTone,
  OrbitTarget,
  StructureId,
  TraceOptions,
  ViewerLayer,
} from '@/anatomy/types'

/** What this adapter needs from a mounted `ViewerStage`. */
export interface CommandStage {
  focusStructure(id: StructureId): Promise<void> | void
  isolateStructure(id: StructureId | null): void
  setLayer(layer: ViewerLayer): void
  setStructureVisible(id: StructureId, visible: boolean): void
  triggerAnimation(id: string): Promise<void> | void
  highlightStructures(ids: readonly StructureId[], tone: HighlightTone): void
  clearHighlights(): void
  orbitTo(target: OrbitTarget): Promise<void>
  tracePath(ids: readonly StructureId[], options?: TraceOptions): Promise<void>
  clearTrace(): void
  listAnimations(): string[]
  getCameraState(): CameraState | null
  setCameraState(state: CameraState, options?: { animate?: boolean }): Promise<void>
}

export type StageCommandViewer = CommandViewer & {
  getCameraState(): CameraState
  setCameraState(state: CameraState, options?: { readonly animate?: boolean }): Promise<void>
}

const ORIGIN: CameraState = { position: [0, 0, 0], target: [0, 0, 0], zoom: 1 }

export function stageCommandViewer(
  getStage: () => CommandStage | null | undefined,
): StageCommandViewer {
  const stage = () => getStage() ?? null

  return {
    focusStructure: async (id) => {
      await stage()?.focusStructure(id)
    },
    isolateStructure: (id) => stage()?.isolateStructure(id),
    setLayer: (layer) => stage()?.setLayer(layer),
    setStructureVisible: (id, visible) => stage()?.setStructureVisible(id, visible),
    triggerAnimation: async (id) => {
      await stage()?.triggerAnimation(id)
    },
    highlightStructures: (ids, tone) => stage()?.highlightStructures(ids, tone),
    clearHighlights: () => stage()?.clearHighlights(),
    orbitTo: (target) => stage()?.orbitTo(target) ?? Promise.resolve(),
    tracePath: (ids, options) => stage()?.tracePath(ids, options) ?? Promise.resolve(),
    clearTrace: () => stage()?.clearTrace(),
    listAnimations: () => stage()?.listAnimations() ?? [],
    getCameraState: () => stage()?.getCameraState() ?? ORIGIN,
    setCameraState: (state, options) =>
      stage()?.setCameraState(state, options === undefined ? undefined : { ...options }) ??
      Promise.resolve(),
  }
}

/** The camera port `useDemonstration` takes, over the same stage. */
export function stageDemonstrationCamera(
  getStage: () => CommandStage | null | undefined,
): DemonstrationCamera {
  return {
    get: () => getStage()?.getCameraState() ?? null,
    set: (state) => getStage()?.setCameraState(state) ?? Promise.resolve(),
  }
}

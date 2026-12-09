/**
 * The Vue bridge to `ViewerCommandRunner` (handover 21).
 *
 * A page hands it a viewer (or a getter for one — Explore's stage mounts
 * after setup) and the hooks for actions the viewer cannot run itself, and
 * gets back `run`, `replay`, `isRunning` and `lastReport`. Every tutor action
 * reaches the 3D model through here and the runner, and nowhere else.
 *
 * A new run cancels the one in flight, so asking twice never leaves two
 * choreographies fighting over the camera. Only the run's start, end and
 * report are reactive: nothing here updates per frame or per trace step, so a
 * trace re-renders no Vue component.
 */

import { onScopeDispose, ref, shallowRef } from 'vue'
import { ViewerCommandRunner, type CommandViewer, type RunnerHooks } from '@/anatomy/commands'
import type { RunReport, StructureId } from '@/anatomy/types'

export type { CommandViewer, RunnerHooks }

export interface UseViewerCommandsOptions {
  /** The loaded organ's structure ids, for the runner's re-check. */
  readonly structureIds?: () => Iterable<StructureId>
}

export function useViewerCommands(
  viewer: CommandViewer | (() => CommandViewer | null),
  hooks: RunnerHooks = {},
  options: UseViewerCommandsOptions = {},
) {
  const isRunning = ref(false)
  const lastReport = shallowRef<RunReport | null>(null)

  let controller: AbortController | null = null
  let lastActions: readonly unknown[] = []
  let generation = 0

  function resolveViewer(): CommandViewer | null {
    return typeof viewer === 'function' ? viewer() : viewer
  }

  /** Runs `actions`, cancelling any run in flight. Resolves with the report. */
  async function run(actions: readonly unknown[]): Promise<RunReport> {
    controller?.abort()

    const target = resolveViewer()
    lastActions = actions

    if (target === null) {
      const report: RunReport = {
        executed: 0,
        skipped: actions.map((_, index) => ({ index, reason: 'unsupported' })),
        cancelled: false,
      }
      lastReport.value = report
      return report
    }

    const current = new AbortController()
    controller = current
    generation += 1
    const mine = generation
    isRunning.value = true

    const runner = new ViewerCommandRunner(target, hooks, { structureIds: options.structureIds })

    try {
      const report = await runner.run(actions, { signal: current.signal })
      if (mine === generation) lastReport.value = report
      return report
    } finally {
      if (mine === generation) {
        isRunning.value = false
        controller = null
      }
    }
  }

  /** Runs the most recent actions again, from the start. */
  function replay(): Promise<RunReport> {
    return run(lastActions)
  }

  function cancel(): void {
    controller?.abort()
  }

  onScopeDispose(cancel)

  return { run, replay, cancel, isRunning, lastReport }
}

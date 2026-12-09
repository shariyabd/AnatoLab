import { describe, expect, it } from 'vitest'
import { effectScope } from 'vue'
import { useViewerCommands, type CommandViewer } from './useViewerCommands'

function fakeViewer(): CommandViewer & { calls: string[]; gate: (() => void) | null } {
  const calls: string[] = []
  const viewer = {
    calls,
    gate: null as (() => void) | null,
    focusStructure: (id: string) => {
      calls.push(`focus:${id}`)
      return Promise.resolve()
    },
    isolateStructure: () => undefined,
    setLayer: () => undefined,
    setStructureVisible: () => undefined,
    triggerAnimation: () => Promise.resolve(),
    tracePath: (ids: readonly string[]) => {
      calls.push(`trace:${ids.join(',')}`)
      return new Promise<void>((resolve) => {
        viewer.gate = resolve
      })
    },
    clearTrace: () => {
      calls.push('clearTrace')
    },
  }
  return viewer
}

describe('useViewerCommands', () => {
  it('runs, reports and replays', async () => {
    const scope = effectScope()
    const viewer = fakeViewer()
    const commands = scope.run(() => useViewerCommands(viewer))!

    const report = await commands.run([{ type: 'focus', structureId: '1' }])
    expect(report.executed).toBe(1)
    expect(commands.lastReport.value).toEqual(report)
    expect(commands.isRunning.value).toBe(false)

    await commands.replay()
    expect(viewer.calls).toEqual(['focus:1', 'focus:1'])
    scope.stop()
  })

  it('cancels the run in flight when a new one starts', async () => {
    const scope = effectScope()
    const viewer = fakeViewer()
    const commands = scope.run(() => useViewerCommands(() => viewer))!

    const first = commands.run([{ type: 'trace', structureIds: ['1', '2'] }])
    await Promise.resolve()
    expect(commands.isRunning.value).toBe(true)

    const second = commands.run([{ type: 'focus', structureId: '3' }])
    expect((await first).cancelled).toBe(true)
    expect((await second).executed).toBe(1)
    expect(viewer.calls).toEqual(['trace:1,2', 'clearTrace', 'focus:3'])
    expect(commands.isRunning.value).toBe(false)
    scope.stop()
  })

  it('reports everything skipped when there is no viewer yet', async () => {
    const scope = effectScope()
    const commands = scope.run(() => useViewerCommands(() => null))!

    const report = await commands.run([{ type: 'clear' }])
    expect(report).toEqual({
      executed: 0,
      skipped: [{ index: 0, reason: 'unsupported' }],
      cancelled: false,
    })
    scope.stop()
  })
})

import { describe, expect, it, vi } from 'vitest'
import { ViewerCommandRunner, type CommandViewer } from './ViewerCommandRunner'
import { guardAction } from './actionGuards'
import type { OrbitTarget, StructureId } from '../types'

/**
 * Handover 21, phase 4: the runner is the only path from actions to the
 * viewer. A fake viewer records every call, in order.
 */

interface Deferred {
  promise: Promise<void>
  resolve: () => void
}

function deferred(): Deferred {
  let resolve!: () => void
  const promise = new Promise<void>((done) => {
    resolve = done
  })
  return { promise, resolve }
}

class FakeViewer implements CommandViewer {
  readonly calls: string[] = []
  traceGate: Deferred | null = null
  tracing = false

  focusStructure(id: StructureId): Promise<void> {
    this.calls.push(`focus:${id}`)
    return Promise.resolve().then(() => {
      this.calls.push(`focus-done:${id}`)
    })
  }
  isolateStructure(id: StructureId | null): void {
    this.calls.push(`isolate:${String(id)}`)
  }
  setLayer(layer: string): void {
    this.calls.push(`layer:${layer}`)
  }
  setStructureVisible(id: StructureId, visible: boolean): void {
    this.calls.push(`visible:${id}:${String(visible)}`)
  }
  triggerAnimation(id: string): Promise<void> {
    this.calls.push(`animate:${id}`)
    return Promise.resolve()
  }
  highlightStructures(ids: readonly StructureId[], tone: string): void {
    this.calls.push(`highlight:${ids.join(',')}:${tone}`)
  }
  clearHighlights(): void {
    this.calls.push('clearHighlights')
  }
  orbitTo(target: OrbitTarget): Promise<void> {
    this.calls.push(
      'preset' in target
        ? `orbit:${target.preset}`
        : `orbit:${String(target.yaw)},${String(target.pitch)}`,
    )
    return Promise.resolve()
  }
  tracePath(ids: readonly StructureId[]): Promise<void> {
    this.calls.push(`trace:${ids.join(',')}`)
    this.tracing = true
    return this.traceGate?.promise ?? Promise.resolve()
  }
  clearTrace(): void {
    this.calls.push('clearTrace')
    this.tracing = false
  }
  listAnimations(): string[] {
    return ['tour']
  }
}

const IDS = ['1', '2', '3']
const context = { structureIds: () => IDS }

describe('ViewerCommandRunner', () => {
  it('runs actions sequentially, awaiting the ones that return a promise', async () => {
    const viewer = new FakeViewer()
    const runner = new ViewerCommandRunner(viewer, {}, context)

    const report = await runner.run([
      { type: 'focus', structureId: '1' },
      { type: 'highlight', structureIds: ['1', '2'], tone: 'secondary' },
      { type: 'camera', preset: 'left' },
      { type: 'rotate', yaw: 30, pitch: 10 },
      { type: 'layer', layer: 'wireframe' },
      { type: 'visibility', structureId: '3', visible: false },
      { type: 'isolate', structureId: '2' },
      { type: 'animate', animationId: 'tour' },
      { type: 'trace', structureIds: ['1', '2', '3'] },
      { type: 'clear' },
    ])

    expect(viewer.calls).toEqual([
      'focus:1',
      'focus-done:1',
      'highlight:1,2:secondary',
      'orbit:left',
      'orbit:30,10',
      'layer:wireframe',
      'visible:3:false',
      'isolate:2',
      'animate:tour',
      'trace:1,2,3',
      'clearHighlights',
      'clearTrace',
      'isolate:null',
    ])
    expect(report).toEqual({ executed: 10, skipped: [], cancelled: false })
  })

  it('skips unknown and malformed actions with reasons, and never throws', async () => {
    const viewer = new FakeViewer()
    const runner = new ViewerCommandRunner(viewer, {}, context)

    const report = await runner.run([
      null,
      'focus',
      { type: 'eval', code: 'alert(1)' },
      { type: 'focus' },
      { type: 'focus', structureId: '999' },
      { type: 'rotate', yaw: Number.NaN, pitch: 0 },
      { type: 'camera', preset: 'top' },
      { type: 'animate', animationId: 'heartbeat' },
      { type: 'trace', structureIds: ['1', '999'] },
      { type: 'highlight', structureIds: ['999'] },
      { type: 'focus', structureId: '2' },
    ])

    expect(report.executed).toBe(1)
    expect(report.skipped).toEqual([
      { index: 0, reason: 'malformed' },
      { index: 1, reason: 'malformed' },
      { index: 2, reason: 'unknown-type' },
      { index: 3, reason: 'malformed' },
      { index: 4, reason: 'unknown-structure' },
      { index: 5, reason: 'malformed' },
      { index: 6, reason: 'malformed' },
      { index: 7, reason: 'unknown-animation' },
      { index: 8, reason: 'unknown-structure' },
      { index: 9, reason: 'unknown-structure' },
    ])
    expect(viewer.calls).toEqual(['focus:2', 'focus-done:2'])
  })

  it('reports a failing viewer call as a skip, not an exception', async () => {
    const viewer = new FakeViewer()
    viewer.focusStructure = () => Promise.reject(new Error('boom'))
    const report = await new ViewerCommandRunner(viewer).run([{ type: 'focus', structureId: '1' }])

    expect(report.skipped).toEqual([{ index: 0, reason: 'failed' }])
  })

  it('skips hook actions with hook-unavailable when the host has none', async () => {
    const viewer = new FakeViewer()
    const report = await new ViewerCommandRunner(viewer, {}, context).run([
      { type: 'compare', structureIds: ['1', '2'] },
      { type: 'relate', structureId: '1' },
      { type: 'simulate', simulationSlug: 'heart-rate' },
    ])

    expect(report.skipped.map((skip) => skip.reason)).toEqual([
      'hook-unavailable',
      'hook-unavailable',
      'hook-unavailable',
    ])
  })

  it('hands compare, relate and simulate to the host hooks', async () => {
    const hooks = { onCompare: vi.fn(), onRelate: vi.fn(), onSimulate: vi.fn() }
    const report = await new ViewerCommandRunner(new FakeViewer(), hooks, context).run([
      { type: 'compare', structureIds: ['1', '2'] },
      { type: 'relate', structureId: '3' },
      { type: 'simulate', simulationSlug: 'heart-rate' },
    ])

    expect(report.executed).toBe(3)
    expect(hooks.onCompare).toHaveBeenCalledWith(['1', '2'])
    expect(hooks.onRelate).toHaveBeenCalledWith('3')
    expect(hooks.onSimulate).toHaveBeenCalledWith('heart-rate')
  })

  it('cancels mid-trace, clears the trace, and runs nothing after', async () => {
    const viewer = new FakeViewer()
    viewer.traceGate = deferred()
    const controller = new AbortController()
    const runner = new ViewerCommandRunner(viewer, {}, context)

    const running = runner.run(
      [
        { type: 'trace', structureIds: ['1', '2'] },
        { type: 'focus', structureId: '3' },
      ],
      { signal: controller.signal },
    )
    await Promise.resolve()
    expect(viewer.tracing).toBe(true)

    controller.abort()
    // Cleared synchronously, before anything else can draw.
    expect(viewer.tracing).toBe(false)

    const report = await running
    expect(report.cancelled).toBe(true)
    expect(report.executed).toBe(0)
    expect(report.skipped).toEqual([
      { index: 0, reason: 'cancelled' },
      { index: 1, reason: 'cancelled' },
    ])
    expect(viewer.calls).not.toContain('focus:3')
  })

  it('does not re-check ids when no organ is given', async () => {
    const viewer = new FakeViewer()
    const report = await new ViewerCommandRunner(viewer).run([
      { type: 'isolate', structureId: 'x' },
    ])
    expect(report.executed).toBe(1)
  })

  it('skips a primitive an older viewer lacks', async () => {
    const minimal: CommandViewer = {
      focusStructure: () => Promise.resolve(),
      isolateStructure: () => undefined,
      setLayer: () => undefined,
      setStructureVisible: () => undefined,
      triggerAnimation: () => Promise.resolve(),
    }
    const report = await new ViewerCommandRunner(minimal).run([
      { type: 'highlight', structureIds: ['1'] },
      { type: 'camera', preset: 'left' },
      { type: 'trace', structureIds: ['1', '2'] },
      { type: 'animate', animationId: 'tour' },
    ])

    expect(report.skipped.map((skip) => skip.reason)).toEqual([
      'unsupported',
      'unsupported',
      'unsupported',
      'unknown-animation',
    ])
  })
})

describe('guardAction', () => {
  it('narrows but never widens', () => {
    expect(guardAction({ type: 'rotate', yaw: 999, pitch: -999 })).toEqual({
      ok: true,
      action: { type: 'rotate', yaw: 180, pitch: -80 },
    })
    expect(
      guardAction({ type: 'highlight', structureIds: ['1', 2, '3', '4', '5', '6', '7', '8'] }),
    ).toEqual({
      ok: true,
      action: { type: 'highlight', structureIds: ['1', '3', '4', '5', '6', '7'], tone: 'primary' },
    })
    expect(guardAction({ type: 'compare', structureIds: ['1', '1'] })).toEqual({
      ok: false,
      reason: 'malformed',
    })
    expect(guardAction({ type: 'simulate', simulationSlug: 'javascript:alert(1)' }).ok).toBe(false)
    expect(guardAction({ type: 'visibility', structureId: '1', visible: 'no' }).ok).toBe(false)
    expect(guardAction(['focus']).ok).toBe(false)
  })
})

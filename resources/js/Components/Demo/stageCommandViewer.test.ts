import { describe, expect, it, vi } from 'vitest'
import type ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import {
  stageCommandViewer,
  stageDemonstrationCamera,
  type CommandStage,
} from './stageCommandViewer'
import type { CameraState } from '@/anatomy/types'

/**
 * Handover 30 phase 5: the stage adapter 31 and 32 reuse.
 */

// A mounted ViewerStage satisfies what the adapter needs (checked by vue-tsc).
type Satisfies<T extends CommandStage> = T
export type StageIsCommandStage = Satisfies<InstanceType<typeof ViewerStage>>

function fakeStage(): CommandStage & { calls: string[] } {
  const calls: string[] = []
  const camera: CameraState = { position: [0, 0, 4], target: [0, 0, 0], zoom: 1 }
  return {
    calls,
    focusStructure: vi.fn(async (id) => void calls.push(`focus:${id}`)),
    isolateStructure: (id) => void calls.push(`isolate:${id}`),
    setLayer: (layer) => void calls.push(`layer:${layer}`),
    setStructureVisible: (id, visible) => void calls.push(`visible:${id}:${visible}`),
    triggerAnimation: async (id) => void calls.push(`animate:${id}`),
    highlightStructures: (ids, tone) => void calls.push(`highlight:${ids.join(',')}:${tone}`),
    clearHighlights: () => void calls.push('clearHighlights'),
    orbitTo: async () => void calls.push('orbit'),
    tracePath: async (ids) => void calls.push(`trace:${ids.join(',')}`),
    clearTrace: () => void calls.push('clearTrace'),
    listAnimations: () => ['tour'],
    getCameraState: () => camera,
    setCameraState: async () => void calls.push('setCamera'),
  }
}

describe('stageCommandViewer', () => {
  it('maps every command onto the stage, camera included', async () => {
    const stage = fakeStage()
    const viewer = stageCommandViewer(() => stage)

    await viewer.focusStructure('1')
    viewer.highlightStructures?.(['1', '2'], 'primary')
    viewer.clearHighlights?.()
    await viewer.tracePath?.(['1', '2'])
    viewer.clearTrace?.()
    await viewer.orbitTo?.({ preset: 'anterior' })
    viewer.setLayer('wireframe')
    await viewer.setCameraState(viewer.getCameraState())

    expect(stage.calls).toEqual([
      'focus:1',
      'highlight:1,2:primary',
      'clearHighlights',
      'trace:1,2',
      'clearTrace',
      'orbit',
      'layer:wireframe',
      'setCamera',
    ])
    expect(viewer.listAnimations?.()).toEqual(['tour'])
  })

  it('is a no-op without a stage', async () => {
    const viewer = stageCommandViewer(() => null)

    await expect(viewer.focusStructure('1')).resolves.toBeUndefined()
    expect(viewer.listAnimations?.()).toEqual([])
    expect(stageDemonstrationCamera(() => null).get()).toBeNull()
  })

  it('exposes the camera as a demonstration port', async () => {
    const stage = fakeStage()
    const camera = stageDemonstrationCamera(() => stage)

    expect(camera.get()).toEqual({ position: [0, 0, 4], target: [0, 0, 0], zoom: 1 })
    await camera.set({ position: [1, 1, 1], target: [0, 0, 0], zoom: 1 })
    expect(stage.calls).toEqual(['setCamera'])
  })
})

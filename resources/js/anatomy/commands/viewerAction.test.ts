import { describe, expect, expectTypeOf, it } from 'vitest'
import type { ViewerAction, ViewerActionType } from '../types'

/**
 * Handover 21, phase 1: the action vocabulary is closed at the type level.
 *
 * `describeAction` switches over every member with an exhaustive `never`
 * check, so adding a type to the union without handling it — or handling one
 * the union does not have — fails `vue-tsc` before it fails a test.
 */
function describeAction(action: ViewerAction): string {
  switch (action.type) {
    case 'focus':
      return `focus ${action.structureId}`
    case 'highlight':
      return `highlight ${action.structureIds.join(',')} ${action.tone ?? 'primary'}`
    case 'isolate':
      return `isolate ${action.structureId}`
    case 'clear':
      return 'clear'
    case 'camera':
      return `camera ${action.preset}`
    case 'rotate':
      return `rotate ${String(action.yaw)} ${String(action.pitch)}`
    case 'layer':
      return `layer ${action.layer}`
    case 'visibility':
      return `visibility ${action.structureId} ${String(action.visible)}`
    case 'animate':
      return `animate ${action.animationId}`
    case 'trace':
      return `trace ${action.structureIds.join(',')}`
    case 'compare':
      return `compare ${action.structureIds[0]} ${action.structureIds[1]}`
    case 'relate':
      return `relate ${action.structureId}`
    case 'simulate':
      return `simulate ${action.simulationSlug}`
    default: {
      const unreachable: never = action
      return unreachable
    }
  }
}

const ALL_TYPES = [
  'focus',
  'highlight',
  'isolate',
  'clear',
  'camera',
  'rotate',
  'layer',
  'visibility',
  'animate',
  'trace',
  'compare',
  'relate',
  'simulate',
] as const satisfies readonly ViewerActionType[]

describe('ViewerAction', () => {
  it('has exactly the thirteen types of the closed vocabulary', () => {
    expectTypeOf<ViewerActionType>().toEqualTypeOf<(typeof ALL_TYPES)[number]>()
    expect(ALL_TYPES).toHaveLength(13)
  })

  it('is handled exhaustively', () => {
    expect(describeAction({ type: 'camera', preset: 'anterior' })).toBe('camera anterior')
    expect(describeAction({ type: 'compare', structureIds: ['1', '2'] })).toBe('compare 1 2')
    expect(describeAction({ type: 'clear' })).toBe('clear')
  })
})

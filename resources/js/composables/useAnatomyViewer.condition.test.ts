import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, ref } from 'vue'
import { mount } from '@vue/test-utils'
import { PATHOLOGY_PRESET_KEYS, useAnatomyViewer } from './useAnatomyViewer'
import { createOrgan } from '@/anatomy/testing/fixtures'
import { lastFakeViewer, resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import type { ConditionState } from '@/anatomy/types'

/**
 * Handover 19 C5 wiring: the condition commands reach the viewer unchanged and
 * `condition:changed` becomes `conditionState`.
 */
vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

function mountHost(onChange?: (state: ConditionState) => void) {
  let api: ReturnType<typeof useAnatomyViewer> | null = null
  const Host = defineComponent({
    setup() {
      const container = ref<HTMLElement | null>(null)
      api = useAnatomyViewer({
        container,
        organ: ref(createOrgan()),
        reducedMotion: true,
        on: onChange === undefined ? {} : { 'condition:changed': onChange },
      })
      return () => h('div', { ref: container })
    },
  })
  const wrapper = mount(Host)
  return { wrapper, api: () => api! }
}

describe('useAnatomyViewer — conditions', () => {
  beforeEach(() => resetFakeViewers())

  it('re-exports the eighteen preset keys', () => {
    expect(PATHOLOGY_PRESET_KEYS).toHaveLength(18)
    expect(PATHOLOGY_PRESET_KEYS).toContain('tar-deposits')
  })

  it('forwards the commands and mirrors condition:changed as state', async () => {
    const seen = vi.fn()
    const { wrapper, api } = mountHost(seen)
    await nextTick()
    const viewer = lastFakeViewer()

    expect(api().conditionState.value).toEqual({
      condition: null,
      compare: { enabled: false, split: 0.5 },
    })

    api().applyCondition({
      preset: 'fatty-infiltration',
      intensity: 0.7,
      target: 'liver__left-lobe',
    })
    expect(viewer.calls).toContain('applyCondition:fatty-infiltration:0.7:liver__left-lobe')
    expect(api().conditionState.value.condition).toMatchObject({
      preset: 'fatty-infiltration',
      intensity: 0.7,
      target: 'liver__left-lobe',
    })
    expect(seen).toHaveBeenCalledTimes(1)

    api().setCompareMode({ enabled: true, split: 0.4 })
    expect(api().conditionState.value.compare).toEqual({ enabled: true, split: 0.4 })
    expect(api().getCompareDividerX()).toBeCloseTo(320)
    expect(api().compareSplitFromClientX(200)).toBe(0.25)
    expect(api().hitsCompareDivider(325)).toBe(true)

    api().clearCondition()
    expect(api().conditionState.value.condition).toBeNull()
    expect(viewer.calls).toContain('clearCondition')

    wrapper.unmount()
    expect(api().compareSplitFromClientX(200)).toBe(0.4)
    expect(api().getCompareDividerX()).toBeNull()
  })

  it('clears a condition notice once the condition is gone', async () => {
    const { api } = mountHost()
    await nextTick()
    const viewer = lastFakeViewer()

    viewer.emit('capability:degraded', { capability: 'condition', reason: 'Whole organ.' })
    expect(api().degraded.value?.capability).toBe('condition')

    api().applyCondition({ preset: 'stones', intensity: 1 })
    api().clearCondition()
    expect(api().degraded.value).toBeNull()
  })
})

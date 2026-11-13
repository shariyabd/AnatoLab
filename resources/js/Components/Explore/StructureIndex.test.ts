import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import StructureIndex from './StructureIndex.vue'
import { createOrgan } from '@/anatomy/testing/fixtures'

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const { testPage } = await import('@/Components/Explore/testing/i18nPage')
  return { ...(await importOriginal<object>()), usePage: () => testPage }
})

/**
 * The structure list: one select button per structure, always; an eye per
 * structure only while there is a viewer to hide things in (handover 18).
 */
const HEART = createOrgan()

function mountIndex(props: Record<string, unknown> = {}) {
  return mount(StructureIndex, {
    props: {
      structures: HEART.structures,
      selectedId: null,
      accentColor: HEART.accentColor,
      ...props,
    },
  })
}

function selectButtons(wrapper: ReturnType<typeof mountIndex>) {
  return wrapper.findAll('button[aria-pressed]')
}

describe('selecting', () => {
  it('offers every structure as a real button, name first', () => {
    const buttons = selectButtons(mountIndex())

    expect(buttons).toHaveLength(HEART.structures.length)
    expect(buttons[0]?.text()).toContain(HEART.structures[0]?.name ?? '')
  })

  it('emits select and highlights on hover and focus', async () => {
    const wrapper = mountIndex()
    const aorta = selectButtons(wrapper)[2]

    await aorta?.trigger('click')
    await aorta?.trigger('focus')
    await wrapper.findAll('li')[2]?.trigger('mouseenter')

    expect(wrapper.emitted('select')?.[0]).toEqual(['str_aorta'])
    expect(wrapper.emitted('hover')).toEqual([['str_aorta'], ['str_aorta']])
  })
})

describe('hide and show', () => {
  it('offers no eye when there is no viewer to hide things in', () => {
    expect(mountIndex({ canHide: false }).find('[data-visibility-toggle]').exists()).toBe(false)
  })

  it('hides a structure, and shows a hidden one', async () => {
    const wrapper = mountIndex({ canHide: true, hiddenIds: ['str_aorta'] })
    const toggles = wrapper.findAll('[data-visibility-toggle]')

    expect(toggles[0]?.attributes('aria-label')).toBe(`Hide ${HEART.structures[0]?.name ?? ''}`)
    expect(toggles[2]?.attributes('aria-label')).toBe('Show Aorta')

    await toggles[0]?.trigger('click')
    await toggles[2]?.trigger('click')

    expect(wrapper.emitted('toggle-visibility')).toEqual([
      [HEART.structures[0]?.id, false],
      ['str_aorta', true],
    ])
  })

  it('offers Show all only while something is hidden', async () => {
    expect(mountIndex({ canHide: true }).text()).not.toContain('Show all')

    const wrapper = mountIndex({ canHide: true, hiddenIds: ['str_aorta'] })
    const showAll = wrapper.findAll('button').find((button) => button.text().includes('Show all'))
    await showAll?.trigger('click')

    expect(wrapper.emitted('show-all')).toHaveLength(1)
  })
})

it('says so when the organ has no structures', () => {
  expect(mountIndex({ structures: [] }).text()).toContain('No structures yet')
})

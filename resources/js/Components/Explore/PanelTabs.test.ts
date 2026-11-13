import { describe, expect, it } from 'vitest'
import { defineComponent, h, onMounted } from 'vue'
import { mount } from '@vue/test-utils'
import PanelTabs from './PanelTabs.vue'

/**
 * The Explore panel's tabs keep a visited panel alive, and do not build a
 * lazy one until it is first opened (handover 18) — so a tutor conversation
 * survives a look at the Overview.
 */
let mounts = 0
const Counter = defineComponent({
  setup() {
    onMounted(() => (mounts += 1))
    return () => h('p', 'tutor body')
  },
})

const TABS = [
  { key: 'overview', label: 'Overview' },
  { key: 'tutor', label: 'Tutor' },
] as const

function mountTabs() {
  mounts = 0
  return mount(PanelTabs, {
    props: {
      tabs: TABS,
      label: 'About this organ',
      lazy: ['tutor'],
      modelValue: 'overview',
      'onUpdate:modelValue': (value: string) => wrapper.setProps({ modelValue: value }),
    },
    slots: { overview: () => h('p', 'overview body'), tutor: () => h(Counter) },
    attachTo: document.body,
  })
}

let wrapper: ReturnType<typeof mountTabs>

describe('panel tabs', () => {
  it('does not build a lazy panel until it is opened, then keeps it', async () => {
    wrapper = mountTabs()
    expect(mounts).toBe(0)

    await wrapper.findAll('[role="tab"]')[1]?.trigger('click')
    expect(mounts).toBe(1)
    expect(wrapper.text()).toContain('tutor body')

    await wrapper.findAll('[role="tab"]')[0]?.trigger('click')
    await wrapper.findAll('[role="tab"]')[1]?.trigger('click')
    expect(mounts).toBe(1)

    wrapper.unmount()
  })

  it('follows the tabs pattern: selection, roving tabindex and arrow keys', async () => {
    wrapper = mountTabs()
    const tabs = wrapper.findAll('[role="tab"]')

    expect(tabs[0]?.attributes('aria-selected')).toBe('true')
    expect(tabs[1]?.attributes('tabindex')).toBe('-1')

    await tabs[0]?.trigger('keydown', { key: 'ArrowRight' })

    expect(wrapper.findAll('[role="tab"]')[1]?.attributes('aria-selected')).toBe('true')
    expect(document.activeElement).toBe(wrapper.findAll('[role="tab"]')[1]?.element)

    wrapper.unmount()
  })
})

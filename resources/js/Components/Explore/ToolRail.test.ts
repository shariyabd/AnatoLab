import { describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import ToolRail from './ToolRail.vue'

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const { testPage } = await import('@/Components/Explore/testing/i18nPage')
  return { ...(await importOriginal<object>()), usePage: () => testPage }
})

/**
 * The rail's one job: never offer a control the viewer will not honour
 * (handover 15 Phase 3, docs/architecture.md §5.3).
 *
 * These are behaviour, not markup shape — what is asserted is which controls
 * exist, never how they are laid out (docs/engineering.md §9).
 */
function mountRail(props: Record<string, unknown> = {}) {
  return mount(ToolRail, {
    props: {
      disabled: false,
      layer: 'solid',
      isolated: false,
      hasSelection: false,
      degraded: {},
      ...props,
    },
  })
}

function captions(wrapper: ReturnType<typeof mountRail>): string[] {
  return wrapper
    .get('[role="toolbar"]')
    .findAll('button')
    .map((button) => button.text().trim())
}

describe('what the rail offers', () => {
  it('offers the reference rail, every button a real viewer command', () => {
    // Fullscreen is absent because jsdom has no Fullscreen API, and Focus
    // because nothing is selected; both are covered below.
    expect(captions(mountRail())).toEqual([
      'Rotate',
      'Zoom in',
      'Zoom out',
      'Labels',
      'Section',
      'Wireframe',
      'Reset',
    ])
  })

  it('removes Rotate under reduced motion, because the viewer refuses it', () => {
    expect(captions(mountRail({ reducedMotion: true }))).not.toContain('Rotate')
  })

  it('removes Labels from an organ with no structures to name', () => {
    expect(captions(mountRail({ hasStructures: false }))).not.toContain('Labels')
  })

  it('offers Fullscreen only where the stage can go full screen', () => {
    expect(captions(mountRail())).not.toContain('Expand')
    expect(captions(mountRail({ canFullscreen: true }))).toContain('Expand')
    expect(captions(mountRail({ canFullscreen: true, fullscreen: true }))).toContain('Exit')
  })

  it('removes Focus until there is something to focus on, rather than grey it out', () => {
    expect(captions(mountRail())).not.toContain('Focus')
    expect(captions(mountRail({ hasSelection: true }))).toContain('Focus')
  })

  it('takes the whole rail away when there is no usable viewer under it', () => {
    const wrapper = mountRail({ disabled: true })

    expect(wrapper.find('[role="toolbar"]').exists()).toBe(false)
  })
})

describe('capability:degraded', () => {
  it('keeps a tool whose caption already states the reduction, and shows the reason', () => {
    /*
     | Named for what it asserts. All three of the rail's capabilities caption
     | their own reduction, so the removal branch has nothing to fire on today;
     | writing a test that pretended otherwise would be testing the harness. It
     | fires the first time the viewer reports a capability whose caption does
     | not admit what it does — see the component's header for why that rule is
     | not "hide on any degraded signal".
     */
    const wrapper = mount(ToolRail, {
      props: {
        disabled: false,
        layer: 'solid',
        isolated: false,
        hasSelection: true,
        degraded: { isolate: 'Other structures are dimmed rather than hidden.' },
      },
    })

    // Focus captions its reduction, so it stays and the reason is shown.
    expect(captions(wrapper)).toContain('Focus')
    expect(wrapper.text()).toContain('dimmed rather than hidden')
  })

  it('shows the viewer’s own explanation rather than swallowing it', () => {
    const wrapper = mountRail({
      degraded: {
        layers: 'These models carry no layer information.',
        crossSection: 'The cut is whole-organ.',
      },
    })

    expect(wrapper.text()).toContain('These models carry no layer information.')
    expect(wrapper.text()).toContain('The cut is whole-organ.')
  })

  it('says nothing at all when the viewer has reported nothing', () => {
    expect(mountRail().text()).not.toContain('models')
  })
})

describe('the layer buttons are one piece of state', () => {
  it('marks the active layer pressed and offers the way back to solid', async () => {
    const wrapper = mountRail({ layer: 'wireframe' })

    const wireframe = wrapper
      .get('[role="toolbar"]')
      .findAll('button')
      .find((button) => button.text().includes('Wireframe'))

    expect(wireframe?.attributes('aria-pressed')).toBe('true')

    await wireframe?.trigger('click')

    // Back to solid, not on again: the viewer holds one layer, so the button
    // is a toggle against `solid` rather than a member of a radio group that
    // could be turned on twice.
    expect(wrapper.emitted('update:layer')?.[0]).toEqual(['solid'])
  })

  it('switching layers turns the other one off, because the viewer holds one', async () => {
    const wrapper = mountRail({ layer: 'section' })

    const wireframe = wrapper
      .get('[role="toolbar"]')
      .findAll('button')
      .find((button) => button.text().includes('Wireframe'))

    await wireframe?.trigger('click')

    expect(wrapper.emitted('update:layer')?.[0]).toEqual(['wireframe'])
  })
})

function tool(wrapper: ReturnType<typeof mountRail>, caption: string) {
  const button = wrapper
    .get('[role="toolbar"]')
    .findAll('button')
    .find((candidate) => candidate.text().includes(caption))
  if (button === undefined) throw new Error(`No tool captioned "${caption}".`)
  return button
}

describe('the toggles', () => {
  it('reports Rotate and Labels as pressed from the viewer state, and asks to flip them', async () => {
    const wrapper = mountRail({ autoRotate: true, labels: false })

    expect(tool(wrapper, 'Rotate').attributes('aria-pressed')).toBe('true')
    expect(tool(wrapper, 'Labels').attributes('aria-pressed')).toBe('false')

    await tool(wrapper, 'Rotate').trigger('click')
    await tool(wrapper, 'Labels').trigger('click')

    expect(wrapper.emitted('toggle-auto-rotate')).toHaveLength(1)
    expect(wrapper.emitted('update:labels')?.[0]).toEqual([true])
  })

  it('asks for fullscreen', async () => {
    const wrapper = mountRail({ canFullscreen: true })

    await tool(wrapper, 'Expand').trigger('click')

    expect(wrapper.emitted('toggle-fullscreen')).toHaveLength(1)
  })
})

describe('the section popover', () => {
  it('turns the cut on and opens its controls in one click', async () => {
    const wrapper = mountRail()

    await tool(wrapper, 'Section').trigger('click')
    expect(wrapper.emitted('update:layer')?.[0]).toEqual(['section'])

    // The host answers by passing the new layer down.
    await wrapper.setProps({ layer: 'section' })

    expect(wrapper.find('#viewer-section-controls').exists()).toBe(true)
    expect(tool(wrapper, 'Section').attributes('aria-expanded')).toBe('true')
  })

  it('moves the cut live: axis and depth go straight to the viewer', async () => {
    const wrapper = mountRail()
    await tool(wrapper, 'Section').trigger('click')
    await wrapper.setProps({ layer: 'section', section: { axis: 'x', offset: 0 } })

    const axisZ = wrapper
      .get('#viewer-section-controls')
      .findAll('[role="radio"]')
      .find((radio) => radio.text() === 'Z')
    await axisZ?.trigger('click')

    const slider = wrapper.get('input[type="range"]')
    await slider.setValue('0.4')

    expect(wrapper.emitted('section')).toEqual([[{ axis: 'z' }], [{ offset: 0.4 }]])
  })

  it('removes the cut from inside the popover', async () => {
    const wrapper = mountRail()
    await tool(wrapper, 'Section').trigger('click')
    await wrapper.setProps({ layer: 'section' })

    const remove = wrapper
      .get('#viewer-section-controls')
      .findAll('button')
      .find((button) => button.text() === 'Remove cut')
    await remove?.trigger('click')

    expect(wrapper.emitted('update:layer')?.at(-1)).toEqual(['solid'])
    await nextTick()
    expect(wrapper.find('#viewer-section-controls').exists()).toBe(false)
  })

  it('closes when the cut is turned off elsewhere', async () => {
    const wrapper = mountRail()
    await tool(wrapper, 'Section').trigger('click')
    await wrapper.setProps({ layer: 'section' })

    await wrapper.setProps({ layer: 'wireframe' })

    expect(wrapper.find('#viewer-section-controls').exists()).toBe(false)
  })
})

describe('the notes', () => {
  it('can be dismissed one at a time', async () => {
    const wrapper = mountRail({ degraded: { layers: 'Wireframe only.' } })

    await wrapper.get('button[aria-label="Dismiss this note"]').trigger('click')

    expect(wrapper.emitted('dismiss-note')?.[0]).toEqual(['layers'])
  })
})

describe('keyboard', () => {
  it('walks the toolbar with the arrow keys', async () => {
    const wrapper = mount(ToolRail, {
      props: {
        disabled: false,
        layer: 'solid',
        isolated: false,
        hasSelection: false,
        degraded: {},
      },
      attachTo: document.body,
    })
    const buttons = wrapper.get('[role="toolbar"]').findAll('button')

    ;(buttons[0]?.element as HTMLButtonElement).focus()
    await wrapper.get('[role="toolbar"]').trigger('keydown', { key: 'ArrowDown' })

    expect(document.activeElement).toBe(buttons[1]?.element)

    wrapper.unmount()
  })
})

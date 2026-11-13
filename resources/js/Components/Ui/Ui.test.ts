import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiInput,
  UiModal,
  UiPageHeader,
  UiProgressRing,
  UiSegmented,
  UiSelect,
  UiStat,
  UiSwitch,
  UiTabs,
  UiTextarea,
  UiTooltip,
} from './index'

const playCue = vi.hoisted(() => vi.fn())
const pageProps = vi.hoisted(() => ({ locale: 'en', messages: {} as Record<string, string> }))

vi.mock('@/lib/sound', () => ({ playCue }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => ({ props: pageProps }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href, 'data-inertia-link': '' }, this.$slots.default?.() as never)
    },
  }),
}))

afterEach(() => {
  document.body.innerHTML = ''
  playCue.mockClear()
  pageProps.locale = 'en'
})

describe('UiButton', () => {
  it('renders a primary button on the AA-safe accent-strong fill', () => {
    const wrapper = mount(UiButton, { slots: { default: 'Start' } })
    const button = wrapper.get('button')

    expect(button.attributes('type')).toBe('button')
    expect(button.classes().join(' ')).toContain('bg-[var(--color-accent-strong)]')
    expect(button.classes().join(' ')).toContain('text-[var(--color-on-accent)]')
    expect(button.classes().join(' ')).not.toContain('bg-[var(--color-accent)]')
  })

  it('renders an Inertia link when given an href', () => {
    const wrapper = mount(UiButton, { props: { href: '/explore' }, slots: { default: 'Go' } })

    expect(wrapper.get('a').attributes('href')).toBe('/explore')
  })

  it('is busy, disabled and silent while loading', async () => {
    const wrapper = mount(UiButton, {
      props: { loading: true, sound: 'select' },
      slots: { default: 'Save' },
    })
    const button = wrapper.get('button')

    expect(button.attributes('aria-busy')).toBe('true')
    expect(button.attributes('disabled')).toBeDefined()

    await button.trigger('click')
    expect(wrapper.emitted('click')).toBeUndefined()
    expect(playCue).not.toHaveBeenCalled()
  })

  it('emits click and plays its cue', async () => {
    const wrapper = mount(UiButton, { props: { sound: 'select' }, slots: { default: 'Go' } })

    await wrapper.get('button').trigger('click')

    expect(wrapper.emitted('click')).toHaveLength(1)
    expect(playCue).toHaveBeenCalledWith('select')
  })

  it('renders square when icon-only', () => {
    const wrapper = mount(UiButton, { props: { icon: 'plus' }, attrs: { 'aria-label': 'Add' } })

    expect(wrapper.get('button').classes()).toContain('size-10')
    expect(wrapper.get('button').attributes('aria-label')).toBe('Add')
  })
})

describe('UiBadge and UiCard', () => {
  it('maps a tone to its ink-on-soft pair', () => {
    const wrapper = mount(UiBadge, { props: { tone: 'success' }, slots: { default: 'Passed' } })

    expect(wrapper.classes().join(' ')).toContain('text-[var(--color-success-ink)]')
    expect(wrapper.text()).toBe('Passed')
  })

  it('renders a card as a link with a hover lift when given an href', () => {
    const wrapper = mount(UiCard, { props: { href: '/lessons' }, slots: { default: 'Body' } })

    expect(wrapper.get('a').attributes('href')).toBe('/lessons')
    expect(wrapper.classes().join(' ')).toContain('hover:-translate-y-0.5')
  })
})

describe('form controls', () => {
  it('labels an input and wires its error to aria-describedby', async () => {
    const wrapper = mount(UiInput, {
      props: { label: 'Email', error: 'Required', modelValue: '' },
      attrs: { name: 'email' },
    })
    const input = wrapper.get('input')
    const label = wrapper.get('label')

    expect(label.attributes('for')).toBe(input.attributes('id'))
    expect(input.attributes('name')).toBe('email')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(wrapper.get(`#${input.attributes('aria-describedby') ?? ''}`).text()).toBe('Required')

    await input.setValue('a@b.c')
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['a@b.c'])
  })

  it('renders select options and a disabled placeholder', () => {
    const wrapper = mount(UiSelect, {
      props: {
        label: 'Organ',
        placeholder: 'Choose…',
        modelValue: null,
        options: [
          { value: 'heart', label: 'Heart' },
          { value: 'lungs', label: 'Lungs' },
        ],
      },
    })

    const options = wrapper.findAll('option')
    expect(options).toHaveLength(3)
    expect(options[0]?.attributes('disabled')).toBeDefined()
  })

  it('counts characters against maxlength', () => {
    const wrapper = mount(UiTextarea, { props: { modelValue: 'hello', maxlength: 200 } })

    expect(wrapper.text()).toContain('5 / 200')
  })

  it('counts in Bangla digits under bn', () => {
    pageProps.locale = 'bn'
    const wrapper = mount(UiTextarea, { props: { modelValue: 'hello', maxlength: 200 } })

    expect(wrapper.text()).toContain('৫ / ২০০')
  })

  it('toggles a switch and reports its state as aria-checked', async () => {
    const wrapper = mount(UiSwitch, { props: { label: 'Timed', modelValue: false } })
    const button = wrapper.get('[role="switch"]')

    expect(button.attributes('aria-checked')).toBe('false')
    await button.trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true])
  })
})

describe('UiSegmented', () => {
  it('uses one tab stop and moves selection with the arrow keys', async () => {
    const wrapper = mount(UiSegmented, {
      attachTo: document.body,
      props: {
        label: 'Mode',
        modelValue: 'practice',
        options: [
          { value: 'practice', label: 'Practice' },
          { value: 'exam', label: 'Exam' },
        ],
      },
    })
    const radios = wrapper.findAll('[role="radio"]')

    expect(radios.map((radio) => radio.attributes('tabindex'))).toEqual(['0', '-1'])

    await radios[0]?.trigger('keydown', { key: 'ArrowRight' })
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['exam'])

    await wrapper.setProps({ modelValue: 'exam' })
    expect(radios[1]?.attributes('aria-checked')).toBe('true')
    expect(radios[1]?.attributes('tabindex')).toBe('0')
  })
})

describe('UiTabs', () => {
  it('wires tabs to one panel and renders the named slot', async () => {
    const wrapper = mount(UiTabs, {
      props: {
        label: 'Sections',
        modelValue: 'a',
        tabs: [
          { key: 'a', label: 'Alpha' },
          { key: 'b', label: 'Beta' },
        ],
        'onUpdate:modelValue': (value: string) => wrapper.setProps({ modelValue: value }),
      },
      slots: { a: '<p>alpha body</p>', b: '<p>beta body</p>' },
    })

    const panel = wrapper.get('[role="tabpanel"]')
    const tab = wrapper.get('[role="tab"][aria-selected="true"]')

    expect(panel.attributes('aria-labelledby')).toBe(tab.attributes('id'))
    expect(tab.attributes('aria-controls')).toBe(panel.attributes('id'))
    expect(panel.text()).toBe('alpha body')

    await tab.trigger('keydown', { key: 'End' })
    expect(wrapper.get('[role="tabpanel"]').text()).toBe('beta body')
  })
})

describe('UiModal', () => {
  it('teleports to body as a labelled modal, traps focus and closes on Escape', async () => {
    const opener = document.createElement('button')
    document.body.appendChild(opener)
    opener.focus()

    const wrapper = mount(UiModal, {
      attachTo: document.body,
      props: {
        title: 'Start exam',
        open: false,
        'onUpdate:open': (value: boolean) => wrapper.setProps({ open: value }),
      },
      slots: { default: '<button id="inside">Confirm</button>' },
    })

    await wrapper.setProps({ open: true })
    await nextTick()
    await nextTick()

    const dialog = document.body.querySelector('[role="dialog"]')
    expect(dialog?.getAttribute('aria-modal')).toBe('true')
    const labelledBy = dialog?.getAttribute('aria-labelledby') ?? ''
    expect(document.getElementById(labelledBy)?.textContent?.trim()).toBe('Start exam')
    expect(dialog?.contains(document.activeElement)).toBe(true)
    expect(document.body.style.overflow).toBe('hidden')
    expect(playCue).toHaveBeenCalledWith('open')

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await nextTick()

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false])
    expect(wrapper.emitted('close')).toHaveLength(1)
    expect(document.activeElement).toBe(opener)
    expect(document.body.style.overflow).toBe('')

    wrapper.unmount()
  })

  it('ignores Escape and the backdrop when not dismissible', async () => {
    const wrapper = mount(UiModal, {
      attachTo: document.body,
      props: { title: 'Locked', open: true, dismissible: false },
    })
    await nextTick()
    await nextTick()

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(wrapper.emitted('update:open')).toBeUndefined()

    wrapper.unmount()
  })
})

describe('display primitives', () => {
  it('exposes progress to assistive tech and clamps it', () => {
    const wrapper = mount(UiProgressRing, { props: { value: 140, label: 'Mastery' } })
    const ring = wrapper.get('[role="progressbar"]')

    expect(ring.attributes('aria-label')).toBe('Mastery')
    expect(ring.attributes('aria-valuetext')).toBe('100%')
    expect(wrapper.text()).toContain('100%')
  })

  it('shows and announces the percent in Bangla digits under bn', () => {
    pageProps.locale = 'bn'
    const wrapper = mount(UiProgressRing, { props: { value: 72, label: 'দক্ষতা' } })

    expect(wrapper.get('[role="progressbar"]').attributes('aria-valuetext')).toBe('৭২%')
    expect(wrapper.text()).toContain('৭২%')
  })

  it('renders a stat with a signed trend in words', () => {
    const wrapper = mount(UiStat, { props: { label: 'Streak', value: 7, trend: -4 } })

    expect(wrapper.text()).toContain('7')
    expect(wrapper.text()).toContain('−4%')
  })

  it('gives a page exactly one h1 with its eyebrow and lead', () => {
    const wrapper = mount(UiPageHeader, {
      props: { title: 'Exams', eyebrow: 'Assessment', lead: 'Timed and proctored.' },
      slots: { actions: '<button>New</button>' },
    })

    expect(wrapper.findAll('h1')).toHaveLength(1)
    expect(wrapper.text()).toContain('Assessment')
    expect(wrapper.text()).toContain('Timed and proctored.')
    expect(wrapper.find('button').exists()).toBe(true)
  })

  it('renders an empty state with its actions', () => {
    const wrapper = mount(UiEmptyState, {
      props: { title: 'No exams yet' },
      slots: { actions: '<button>Start</button>' },
    })

    expect(wrapper.get('h3').text()).toBe('No exams yet')
    expect(wrapper.find('button').exists()).toBe(true)
  })

  it('describes its trigger and shows on focus', async () => {
    const wrapper = mount(UiTooltip, {
      attachTo: document.body,
      props: { text: 'Reset the camera' },
      slots: { default: '<button aria-label="Reset">R</button>' },
    })
    const trigger = wrapper.get('button')
    const tip = wrapper.get('[role="tooltip"]')

    expect(trigger.attributes('aria-describedby')).toBe(tip.attributes('id'))

    await trigger.trigger('focusin')
    expect(tip.classes()).toContain('opacity-100')

    await trigger.trigger('keydown', { key: 'Escape' })
    expect(tip.classes()).toContain('opacity-0')

    wrapper.unmount()
  })
})

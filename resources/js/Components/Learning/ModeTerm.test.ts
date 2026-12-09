import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ModeTerm from './ModeTerm.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

const BASE = {
  name: 'Left Ventricle',
  taTerm: 'Ventriculus sinister',
  description: 'The thick-walled chamber that pumps oxygenated blood into the aorta.',
}

function inMode(mode: string): void {
  page.props = { ...i18nPageProps('en'), learningMode: { mode, narrator: 'none' } }
}

describe('ModeTerm', () => {
  beforeEach(() => inMode('student'))

  it('shows the standard description in student mode, with no extras', () => {
    const wrapper = mount(ModeTerm, {
      props: { ...BASE, explorerDescription: 'The strong pump.', advancedNotes: 'Notes.' },
    })

    expect(wrapper.text()).toBe(BASE.description)
    expect(wrapper.find('i').exists()).toBe(false)
  })

  it('shows the simple text in explorer mode when present', () => {
    inMode('explorer')
    const wrapper = mount(ModeTerm, {
      props: { ...BASE, explorerDescription: 'The strong pump that sends blood to the body.' },
    })

    expect(wrapper.text()).toBe('The strong pump that sends blood to the body.')
    expect(wrapper.find('[data-simplified="true"]').exists()).toBe(true)
  })

  it('falls back to the standard description in explorer mode', () => {
    inMode('explorer')
    const wrapper = mount(ModeTerm, { props: { ...BASE, explorerDescription: null } })

    expect(wrapper.text()).toBe(BASE.description)
    expect(wrapper.find('[data-simplified]').exists()).toBe(false)
  })

  it('shows the name, the italic TA term and the notes in advanced mode', () => {
    inMode('advanced')
    const wrapper = mount(ModeTerm, {
      props: { ...BASE, advancedNotes: 'Wall roughly three times the thickness of the right.' },
    })

    expect(wrapper.attributes('data-mode-term')).toBe('advanced')
    expect(wrapper.get('i').text()).toBe('Ventriculus sinister')
    expect(wrapper.get('i').attributes('lang')).toBe('la')
    expect(wrapper.text()).toContain('Left Ventricle')
    expect(wrapper.text()).toContain('Advanced notes')
    expect(wrapper.text()).toContain('Wall roughly three times the thickness of the right.')
  })

  it('renders nothing when there is nothing to show', () => {
    const wrapper = mount(ModeTerm, { props: { ...BASE, description: null } })

    expect(wrapper.html()).toBe('<!--v-if-->')
  })
})

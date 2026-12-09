import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ModePicker from './ModePicker.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

describe('ModePicker', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
  })

  it('renders three illustrated cards as one radio group', () => {
    const wrapper = mount(ModePicker, { props: { modelValue: 'student', legend: 'Mode' } })
    const radios = wrapper.findAll('input[type="radio"]')

    expect(wrapper.find('legend').text()).toBe('Mode')
    expect(radios).toHaveLength(3)
    expect(radios.map((radio) => (radio.element as HTMLInputElement).value)).toEqual([
      'explorer',
      'student',
      'advanced',
    ])
    expect(new Set(radios.map((radio) => radio.attributes('name'))).size).toBe(1)
    expect(wrapper.findAll('svg')).toHaveLength(3)
    expect(wrapper.text()).toContain('Explorer')
    expect(wrapper.text()).toContain('Advanced')
  })

  it('checks the current mode and emits the new one', async () => {
    const wrapper = mount(ModePicker, { props: { modelValue: 'student', legend: 'Mode' } })

    expect((wrapper.find('input[value="student"]').element as HTMLInputElement).checked).toBe(true)

    await wrapper.find('input[value="explorer"]').setValue(true)

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['explorer'])
  })

  it('speaks Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mount(ModePicker, { props: { modelValue: 'explorer', legend: 'ধরন' } })

    expect(wrapper.text()).toContain('অনুসন্ধানী')
  })
})

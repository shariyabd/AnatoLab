import { beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick, reactive } from 'vue'
import { mount } from '@vue/test-utils'
import TranslationTabs from './TranslationTabs.vue'
import { seedTranslations, translatedCount } from './translations'
import { i18nPageProps } from '@/i18n/testing'
import type { ContentTranslation } from '@/types/admin'

/**
 * The editors' English | বাংলা tabs (handover 19, lane C4): the Bangla tab
 * shows each field's English next to an input for its translation, writes
 * into the form's `translations.<locale>` object, and opens itself when the
 * server rejects a Bangla field.
 */
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

const ORGAN: ContentTranslation = {
  locale: 'bn',
  fields: [
    { field: 'name', source: 'Heart', value: 'হৃৎপিণ্ড', max: 255, multiline: false },
    { field: 'tagline', source: 'The pump', value: '', max: 255, multiline: false },
    {
      field: 'description',
      source: 'A muscular organ.',
      value: '',
      max: 5000,
      multiline: true,
    },
  ],
}

function mountTabs(
  props: Partial<{
    translations: ContentTranslation[]
    errors: Record<string, string>
    sources: Record<string, string | null>
    options: { value: string; label: string }[] | null
  }> = {},
) {
  const translations = props.translations ?? [ORGAN]
  const values = reactive(seedTranslations(translations))
  const errors = reactive<Record<string, string>>(props.errors ?? {})

  const wrapper = mount(TranslationTabs, {
    props: {
      translations,
      values,
      errors,
      sources: props.sources ?? {},
      options: props.options ?? null,
      idPrefix: 'organ',
    },
    slots: { default: '<input id="english-name" value="Heart" />' },
  })

  return { wrapper, values, errors }
}

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
})

describe('seedTranslations', () => {
  it('keys every field by locale, and question options by their stable key', () => {
    const form = seedTranslations([
      {
        locale: 'bn',
        fields: [{ field: 'question', source: 'Q', value: 'প্রশ্ন', max: 2000, multiline: true }],
        options: [{ value: 'a', source: 'Left', label: 'বাম' }],
      },
    ])

    expect(form).toEqual({ bn: { question: 'প্রশ্ন', options: { a: 'বাম' } } })
  })

  it('counts only non-blank translations', () => {
    expect(translatedCount({ name: 'নাম', tagline: '  ' }, ['name', 'tagline'])).toBe(1)
  })
})

describe('TranslationTabs', () => {
  it('shows the English form first and a বাংলা tab with its progress', () => {
    const { wrapper } = mountTabs()

    const tabs = wrapper.findAll('[role="tab"]')
    expect(tabs.map((tab) => tab.attributes('aria-selected'))).toEqual(['true', 'false'])
    expect(tabs[1]!.attributes('lang')).toBe('bn')
    expect(tabs[1]!.text()).toContain('বাংলা')
    expect(tabs[1]!.text()).toContain('1/3')
    expect(wrapper.find('#english-name').isVisible()).toBe(true)
  })

  it('edits the translation beside the English it translates', async () => {
    const { wrapper, values } = mountTabs({ sources: { name: 'Heart (edited)' } })

    await wrapper.find('[data-testid="translation-tab-bn"]').trigger('click')
    const panel = wrapper.find('[data-testid="translation-panel-bn"]')

    expect(panel.isVisible()).toBe(true)
    expect(panel.text()).toContain('Heart (edited)')
    expect(panel.text()).toContain('The pump')

    const name = wrapper.find('#organ-bn-name')
    expect(name.attributes('lang')).toBe('bn')
    expect((name.element as HTMLInputElement).value).toBe('হৃৎপিণ্ড')

    await wrapper.find('#organ-bn-tagline').setValue('দেহের পাম্প')
    expect(values.bn!.tagline).toBe('দেহের পাম্প')
  })

  it('lists question options by key, following the English tab', async () => {
    const { wrapper, values } = mountTabs({
      translations: [{ ...ORGAN, options: [] }],
      options: [
        { value: 'a', label: 'Left ventricle' },
        { value: 'b', label: 'Right atrium' },
      ],
    })

    await wrapper.find('[data-testid="translation-tab-bn"]').trigger('click')
    expect(wrapper.text()).toContain('Left ventricle')

    await wrapper.find('#organ-bn-option-b').setValue('ডান অলিন্দ')
    expect(values.bn!.options).toEqual({ b: 'ডান অলিন্দ' })
  })

  it('opens the tab that holds a validation error', async () => {
    const { wrapper, errors } = mountTabs()

    errors['translations.bn.name'] = 'বাংলা নাম সর্বোচ্চ ২৫৫ অক্ষরের হতে পারে।'
    await nextTick()

    expect(wrapper.findAll('[role="tab"]')[1]!.attributes('aria-selected')).toBe('true')
    expect(wrapper.find('[data-testid="translation-panel-bn"]').text()).toContain('২৫৫')
  })

  it('speaks Bangla in a Bangla interface', async () => {
    page.props = { ...i18nPageProps('bn') }
    const { wrapper } = mountTabs()

    await wrapper.find('[data-testid="translation-tab-bn"]').trigger('click')

    expect(wrapper.find('[role="tablist"]').attributes('aria-label')).toBe('ঘরগুলোর ভাষা')
    expect(wrapper.find('[data-testid="translation-tab-bn"]').text()).toContain('১/৩')
    expect(wrapper.text()).toContain('মূল উৎস ইংরেজিই থাকবে')
    expect(wrapper.text()).toContain('ট্যাগলাইন')
  })
})

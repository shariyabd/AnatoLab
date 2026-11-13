import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import AdminIndex from './Index.vue'
import Analytics from './Analytics.vue'
import OrganIndex from './Organs/Index.vue'
import OrganEdit from './Organs/Edit.vue'
import AdminDeleteButton from '@/Components/Admin/AdminDeleteButton.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { AdminOrgan, AnalyticsOverview, ContentTranslation, Paginated } from '@/types/admin'

/**
 * The admin area in both languages (handover 19, lane C4): every visible
 * string comes from `admin.*`, numbers follow the locale's digits, and the
 * organ editor carries its Bangla tab into the save.
 */
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))
const forms = vi.hoisted(() => [] as Record<string, unknown>[])

vi.mock('@inertiajs/vue3', async () => {
  const { reactive } = await import('vue')

  return {
    router: { post: vi.fn(), patch: vi.fn(), delete: vi.fn(), visit: vi.fn() },
    usePage: () => page,
    useForm: (data: Record<string, unknown>) => {
      const form = reactive({
        ...structuredClone(data),
        errors: {},
        processing: false,
        isDirty: false,
        post: vi.fn(),
        put: vi.fn(),
        transform: vi.fn(),
        clearErrors: vi.fn(),
      })
      forms.push(form)

      return form
    },
    Head: defineComponent({
      props: { title: { type: String, default: '' } },
      render(this: { title: string }) {
        return h('title', this.title)
      },
    }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
  }
})

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))

const global = { stubs: { teleport: true } }

function useLocale(locale: 'en' | 'bn'): void {
  page.props = { errors: {}, ...i18nPageProps(locale) }
}

beforeEach(() => useLocale('en'))

const HEART: AdminOrgan = {
  id: '3',
  bodySystemId: '1',
  slug: 'heart',
  name: 'Heart',
  localizedName: 'হৃৎপিণ্ড',
  scientificName: 'Cor',
  description: 'A muscular pump.',
  modelPath: 'models/heart.glb',
  modelFormat: 'glb',
  thumbnailPath: null,
  accentColor: '#e11d48',
  status: 'published',
  statusLabel: 'প্রকাশিত',
  bodySystem: { slug: 'cardiovascular', name: 'রক্তসংবহনতন্ত্র' },
  structureCount: 12,
  updatedAt: null,
}

function paginated<T>(data: T[], total = data.length): Paginated<T> {
  return {
    data,
    links: { first: null, last: null, prev: null, next: '/admin/organs?page=2' },
    meta: { current_page: 1, from: 1, to: data.length, last_page: 2, per_page: 25, total },
  }
}

const SECTIONS = [
  {
    key: 'questions',
    label: 'Questions',
    description: 'The question bank and the AI review queue.',
    href: '/admin/questions',
    can: true,
    badge: 3,
  },
  {
    key: 'future',
    label: 'Future section',
    description: 'Not in the catalog yet.',
    href: '/admin/future',
    can: true,
    badge: null,
  },
]

describe('admin landing page', () => {
  it('names the sections from the catalog, in Bangla with Bangla digits', () => {
    useLocale('bn')
    const wrapper = mount(AdminIndex, { props: { sections: SECTIONS }, global })

    expect(wrapper.text()).toContain('বিষয়বস্তু ব্যবস্থাপনা')
    expect(wrapper.text()).toContain('প্রশ্নভান্ডার এবং AI পর্যালোচনার তালিকা।')
    expect(wrapper.text()).toContain('৩টি পর্যালোচনার অপেক্ষায়')
    expect(wrapper.find('title').text()).toBe('বিষয়বস্তু ব্যবস্থাপনা · অ্যাডমিন')
  })

  it('falls back to the server label for a section the catalog does not know', () => {
    const wrapper = mount(AdminIndex, { props: { sections: SECTIONS }, global })

    expect(wrapper.text()).toContain('Future section')
    expect(wrapper.text()).toContain('3 awaiting review')
  })
})

describe('organ listing', () => {
  it('uses the localized name, Bangla digits and Bangla pagination', () => {
    useLocale('bn')
    const wrapper = mount(OrganIndex, { props: { organs: paginated([HEART], 44) }, global })

    const text = wrapper.text()
    expect(text).toContain('হৃৎপিণ্ড')
    expect(text).toContain('১২')
    expect(text).toContain('প্রকাশ বন্ধ করুন')
    expect(text).toContain('৪৪টির মধ্যে ১–১ দেখানো হচ্ছে')
    expect(text).not.toMatch(/Unpublish|Showing|Hotspots/)
  })
})

describe('organ editor', () => {
  const BN: ContentTranslation = {
    locale: 'bn',
    fields: [
      { field: 'name', source: 'Heart', value: 'হৃৎপিণ্ড', max: 255, multiline: false },
      { field: 'description', source: 'A muscular pump.', value: '', max: 5000, multiline: true },
    ],
  }

  it('seeds the Bangla tab into the form it saves', () => {
    mount(OrganEdit, {
      props: {
        organ: HEART,
        options: { bodySystems: [], modelFormats: ['glb'], statuses: ['draft'] },
        translations: [BN],
      },
      global,
    })

    expect(forms[forms.length - 1]!.translations).toEqual({
      bn: { name: 'হৃৎপিণ্ড', description: '' },
    })
    expect(forms[forms.length - 1]!.name).toBe('Heart')
  })

  it('labels the English form and the tabs in Bangla', () => {
    useLocale('bn')
    const wrapper = mount(OrganEdit, {
      props: {
        organ: HEART,
        options: { bodySystems: [], modelFormats: ['glb'], statuses: ['draft'] },
        translations: [BN],
      },
      global,
    })

    const text = wrapper.text()
    expect(text).toContain('হৃৎপিণ্ড সম্পাদনা')
    expect(text).toContain('মডেলের পাথ')
    expect(text).toContain('বাংলা')
    expect(text).toContain('সংরক্ষণ করুন')
  })
})

describe('delete confirmation', () => {
  it('asks in whole Bangla sentences per kind', async () => {
    useLocale('bn')
    const wrapper = mount(AdminDeleteButton, {
      props: { href: '/admin/lessons/heart-tour', kind: 'lesson' },
      global,
    })

    await wrapper.find('button').trigger('click')

    expect(wrapper.text()).toContain('এই পাঠটি মুছে ফেলবেন?')
    expect(wrapper.text()).toContain('পাঠ মুছুন')
    expect(wrapper.text()).toContain('রেখে দিন')
  })
})

describe('analytics', () => {
  const OVERVIEW: AnalyticsOverview = {
    since: '2026-09-01',
    until: '2026-09-26',
    activeLearners: 1250,
    totalEvents: 4,
    eventCounts: { organ_viewed: 3, lesson_completed: 1 },
    dailyActivity: [
      { date: '2026-09-25', events: 1 },
      { date: '2026-09-26', events: 3 },
    ],
    masteryByOrgan: [{ organ: 'Heart', mastery: 87.4, learners: 1 }],
    questionsAwaitingReview: 2,
  }

  it('formats numbers, dates, percentages and event names for Bangla', () => {
    useLocale('bn')
    const wrapper = mount(Analytics, { props: { days: 30, overview: OVERVIEW }, global })

    const text = wrapper.text()
    expect(text).toContain('১,২৫০')
    expect(text).toContain('অঙ্গ দেখা হয়েছে')
    expect(text).toContain('৮৭%')
    expect(text).toContain('১ জন শিক্ষার্থী')
    expect(text).toContain('৩০ দিন')
    expect(text).not.toMatch(/[0-9]/)
  })

  it('keeps English plurals right', () => {
    const wrapper = mount(Analytics, { props: { days: 7, overview: OVERVIEW }, global })

    expect(wrapper.text()).toContain('3 events')
    expect(wrapper.text()).toContain('1 learner')
    expect(wrapper.text()).toContain('Organ viewed')
  })
})

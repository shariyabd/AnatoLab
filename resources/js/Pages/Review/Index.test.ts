import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import { lastFakeViewer, resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import type { DueFlashcardDto } from '@/types/flashcards'
import ReviewPage from './Index.vue'

vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

const pageLocale = vi.hoisted(() => ({ value: 'en' as 'en' | 'bn' }))

vi.mock('@inertiajs/vue3', async () => {
  const { i18nPageProps } = await import('@/i18n/testing')
  return {
    Head: defineComponent({ render: () => null }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
    usePage: () => ({ props: i18nPageProps(pageLocale.value) }),
    router: { visit: vi.fn() },
  }
})

const play = vi.hoisted(() => vi.fn())
vi.mock('@/composables/useSound', () => ({
  useSound: () => ({ play, muted: { value: false }, toggleMute: vi.fn(), setMuted: vi.fn() }),
}))

const api = vi.hoisted(() => ({
  fetchDueCards: vi.fn(),
  fetchStats: vi.fn(),
  reviewCard: vi.fn(),
  addWeakAreas: vi.fn(),
  addCard: vi.fn(),
}))

vi.mock('@/Components/Flashcards/api', async (importOriginal) => {
  const actual = await importOriginal<typeof import('@/Components/Flashcards/api')>()
  return { ...actual, ...api }
})

const STRUCTURE = createStructure({ id: 'str_lv', name: 'Left Ventricle' })
const HEART = createOrgan({
  id: 'org_heart',
  slug: 'heart',
  name: 'Heart',
  structures: [STRUCTURE],
})

const CARD: DueFlashcardDto = {
  id: '7',
  dueAt: '2026-09-25T09:00:00Z',
  isNew: true,
  repetitions: 0,
  lapses: 0,
  structure: {
    id: 'str_lv',
    name: 'Left Ventricle',
    taTerm: 'Ventriculus sinister',
    description: 'The thickest chamber.',
    function: 'Pumps blood into the aorta.',
  },
  organ: HEART,
  intervals: { again: 600, hard: 86_400, good: 86_400, easy: 345_600 },
}

const STATS = { due: 1, total: 1, reviewedToday: 0, nextDueAt: null }

function mountPage() {
  return mount(ReviewPage, { props: { stats: STATS }, attachTo: document.body })
}

function press(key: string): void {
  window.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }))
}

beforeEach(() => {
  resetFakeViewers()
  vi.clearAllMocks()
  api.fetchDueCards.mockResolvedValue([CARD])
  api.fetchStats.mockResolvedValue({ ...STATS, due: 0, reviewedToday: 1 })
  api.reviewCard.mockResolvedValue({
    card: { id: '7', structureId: 'str_lv', dueAt: '', intervalDays: 1, repetitions: 1, lapses: 0 },
    xpAwarded: 2,
    xp: 2,
    level: 1,
    streakDays: 1,
    newlyEarned: [],
  })
  api.addWeakAreas.mockResolvedValue({ added: 0, stats: STATS })
})

afterEach(() => {
  document.body.innerHTML = ''
  pageLocale.value = 'en'
})

describe('Review page', () => {
  it('flies the viewer to the card structure with labels off and hides the name on the front', async () => {
    const wrapper = mountPage()
    await flushPromises()

    const viewer = lastFakeViewer()
    expect(viewer.options.initialMode).toBe('quiz')
    expect(viewer.calls).toContain('setLabelsVisible:false')
    expect(viewer.calls).toContain('focusStructure:str_lv')

    expect(wrapper.text()).toContain('What is this structure?')
    const front = wrapper.get('[aria-label="Question"]')
    const back = wrapper.get('[aria-label="Answer"]')
    expect(front.attributes('aria-hidden')).toBe('false')
    expect(back.attributes('aria-hidden')).toBe('true')
    expect(wrapper.find('.flashcard-viewer--conceal').exists()).toBe(true)

    wrapper.unmount()
  })

  it('flips with Space, grades with a number key, and ends with a summary', async () => {
    const wrapper = mountPage()
    await flushPromises()

    press(' ')
    await flushPromises()

    expect(wrapper.get('[aria-label="Answer"]').attributes('aria-hidden')).toBe('false')
    expect(wrapper.text()).toContain('Ventriculus sinister')
    expect(play).toHaveBeenCalledWith('whoosh')

    press('3')
    await flushPromises()

    expect(api.reviewCard).toHaveBeenCalledWith('7', 'good')
    expect(play).toHaveBeenCalledWith('correct')
    expect(wrapper.text()).toContain('Session complete')
    expect(wrapper.text()).toContain('+2')
    expect(play).toHaveBeenCalledWith('complete')

    wrapper.unmount()
  })

  it('ignores grade keys until the card is flipped', async () => {
    const wrapper = mountPage()
    await flushPromises()

    press('1')
    await flushPromises()

    expect(api.reviewCard).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('shows the grade previews from the server under each button', async () => {
    const wrapper = mountPage()
    await flushPromises()

    const labels = wrapper.findAll('[aria-keyshortcuts]').map((b) => b.attributes('aria-label'))
    expect(labels[0]).toContain('Again, next review in 10 minutes')
    expect(labels[3]).toContain('Easy, next review in 4 days')

    wrapper.unmount()
  })

  it('says the deck is empty rather than caught up when there are no cards', async () => {
    api.fetchDueCards.mockResolvedValue([])
    api.fetchStats.mockResolvedValue({ due: 0, total: 0, reviewedToday: 0, nextDueAt: null })

    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('Start your deck')
    expect(wrapper.text()).not.toContain('All caught up')

    wrapper.unmount()
  })

  it('offers weak areas when everything is caught up', async () => {
    api.fetchDueCards.mockResolvedValue([])
    api.fetchStats.mockResolvedValue({ due: 0, total: 12, reviewedToday: 5, nextDueAt: null })

    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('All caught up')
    const add = wrapper.findAll('button').find((b) => b.text().includes('Add my weak areas'))
    expect(add).toBeDefined()

    await add?.trigger('click')
    await flushPromises()

    expect(api.addWeakAreas).toHaveBeenCalled()
    expect(wrapper.text()).toContain('already in your deck')

    wrapper.unmount()
  })

  it('shows an error with a retry when the queue fails to load', async () => {
    const { FlashcardApiError } = await import('@/Components/Flashcards/api')
    api.fetchDueCards.mockRejectedValueOnce(new FlashcardApiError('Offline', 0))

    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('Your cards did not load')

    await wrapper
      .findAll('button')
      .find((b) => b.text().includes('Try again'))
      ?.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('What is this structure?')
    wrapper.unmount()
  })

  it('disposes the viewer when the page goes away', async () => {
    const wrapper = mountPage()
    await flushPromises()
    const viewer = lastFakeViewer()

    wrapper.unmount()

    expect(viewer.disposeCount).toBeGreaterThan(0)
  })

  it('runs the whole session in Bangla', async () => {
    pageLocale.value = 'bn'
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('এটি কোন গঠন?')
    expect(wrapper.text()).toContain('উত্তর দেখুন')
    expect(wrapper.text()).toContain('১ / ১')

    const labels = wrapper.findAll('[aria-keyshortcuts]').map((b) => b.attributes('aria-label'))
    expect(labels[0]).toBe('আবার, পরের পুনরালোচনা ১০ মিনিট পরে (কী 1)')
    expect(wrapper.text()).toContain('৪ দিন')

    press(' ')
    await flushPromises()
    press('3')
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('সেশন শেষ')
    expect(text).toContain('১টি কার্ড পুনরালোচনা হয়েছে')
    expect(text).toContain('+২')
    expect(text).not.toMatch(/Session complete|reviewed|Back to dashboard/)

    wrapper.unmount()
  })

  it('words the empty deck in Bangla', async () => {
    pageLocale.value = 'bn'
    api.fetchDueCards.mockResolvedValue([])
    api.fetchStats.mockResolvedValue({ due: 0, total: 0, reviewedToday: 0, nextDueAt: null })

    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('আপনার ডেক শুরু করুন')
    expect(wrapper.text()).toContain('আমার দুর্বল জায়গাগুলো যোগ করুন')

    wrapper.unmount()
  })
})

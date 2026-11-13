import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, ref } from 'vue'
import { mount } from '@vue/test-utils'
import { DEFAULT_PRIMARY, fitCount, splitNav, useFlashcardsDue } from './nav'
import { notifyFlashcardsChanged } from '@/lib/flashcardsChanged'

vi.mock('@inertiajs/vue3', async () => ({
  router: { on: vi.fn(() => () => undefined) },
  usePage: await import('@/i18n/testing').then(({ i18nPageProps }) => {
    const page = { props: i18nPageProps() }

    return () => page
  }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    emits: ['click'],
    setup:
      (props, { slots, emit }) =>
      () =>
        h('a', { href: props.href, onClick: () => emit('click') }, slots.default?.()),
  }),
}))

const TEN = [
  'dashboard',
  'explore',
  'atlas',
  'lessons',
  'quizzes',
  'exams',
  'review',
  'missions',
  'simulations',
  'tutor',
].map((key) => ({ key, label: key, href: `/${key}`, icon: null }))

afterEach(() => {
  document.body.innerHTML = ''
})

describe('splitNav', () => {
  it('keeps the first `visible` entries in the bar and the rest behind More', () => {
    const { primary, more } = splitNav(TEN, 6, { review: 4 })

    expect(primary.map((item) => item.key)).toEqual(TEN.slice(0, 6).map((i) => i.key))
    expect(more.map((item) => item.key)).toEqual(TEN.slice(6).map((i) => i.key))
    expect(more.find((item) => item.key === 'review')).toMatchObject({ badge: 4 })
  })

  it('defaults to the pre-measurement count and clamps out-of-range counts', () => {
    expect(splitNav(TEN).primary).toHaveLength(DEFAULT_PRIMARY)
    expect(splitNav(TEN, 99).more).toEqual([])
    expect(splitNav(TEN, -3).primary).toEqual([])
  })
})

describe('fitCount', () => {
  // Five 100px pills 2px apart: right edges at 100, 202, 304, 406, 508.
  const ends = [100, 202, 304, 406, 508]

  it('shows everything, with no More, when it all fits', () => {
    expect(fitCount(ends, 80, 508, 4)).toBe(5)
  })

  it('makes room for More when something has to overflow', () => {
    // 3 pills (304) + gap (4) + More (80) = 388 fits in 400; 4 would need 490.
    expect(fitCount(ends, 80, 400, 4)).toBe(3)
  })

  it('keeps More even when every pill fits, if More must exist (the admin section)', () => {
    expect(fitCount(ends, 80, 508, 4, true)).toBe(4)
  })

  it('falls back to More alone when nothing fits', () => {
    expect(fitCount(ends, 80, 90, 4)).toBe(0)
    expect(fitCount(ends, 80, 10, 4)).toBe(0)
  })
})

describe('NavMoreMenu', () => {
  it('discloses the overflow links and closes on Escape', async () => {
    const { default: NavMoreMenu } = await import('./NavMoreMenu.vue')
    const { more } = splitNav(TEN, 5)
    const wrapper = mount(NavMoreMenu, {
      attachTo: document.body,
      props: {
        items: more,
        admin: [{ key: 'admin', label: 'Admin', href: '/admin', icon: null }],
        isActive: (href: string) => href === '/tutor',
      },
    })

    const button = wrapper.get('button')
    expect(button.attributes('aria-expanded')).toBe('false')
    // The current page is behind More, so the button carries the active tint.
    expect(button.classes().join(' ')).toContain('accent-soft')

    await button.trigger('click')
    expect(button.attributes('aria-expanded')).toBe('true')
    expect(wrapper.findAll('a').map((a) => a.attributes('href'))).toContain('/tutor')
    expect(wrapper.find('a[aria-current="page"]').attributes('href')).toBe('/tutor')
    expect(wrapper.text()).toContain('Admin')

    await wrapper.trigger('keydown', { key: 'Escape' })
    await nextTick()
    expect(button.attributes('aria-expanded')).toBe('false')

    wrapper.unmount()
  })
})

describe('useFlashcardsDue', () => {
  it('re-reads the due count when a card is graded on the current page', async () => {
    let due = 3
    const fetchMock = vi.fn(() =>
      Promise.resolve(new Response(JSON.stringify({ data: { due } }), { status: 200 })),
    )
    vi.stubGlobal('fetch', fetchMock)

    let count = ref(0)
    const wrapper = mount(
      defineComponent({
        setup() {
          count = useFlashcardsDue(ref(true), ref('/review'))
          return () => h('span', String(count.value))
        },
      }),
    )
    await vi.waitFor(() => expect(count.value).toBe(3))

    due = 2
    notifyFlashcardsChanged()
    await vi.waitFor(() => expect(count.value).toBe(2))
    expect(fetchMock).toHaveBeenCalledTimes(2)

    wrapper.unmount()
    vi.unstubAllGlobals()
  })
})

import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Home from './Home.vue'
import { i18nPageProps } from '@/i18n/testing'

/**
 * The landing page's two audiences (handover 18, W2-PAGES-A): a guest is
 * offered an account, a signed-in student is sent back to their work.
 */
const pageState = vi.hoisted(() => ({
  value: { props: { auth: { user: null as unknown } } as Record<string, unknown> },
}))

vi.mock('@inertiajs/vue3', () => ({
  Head: defineComponent({ render: () => null }),
  usePage: () => pageState.value,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
}))

const ORGANS = [
  {
    id: '1',
    slug: 'heart',
    name: 'Heart',
    accentColor: '#d1584f',
    thumbnailUrl: 'http://localhost/images/organs/heart.webp',
    bodySystem: { slug: 'cardiovascular', name: 'Cardiovascular' },
  },
  {
    id: '2',
    slug: 'brain',
    name: 'Brain',
    accentColor: '#8b6fd1',
    thumbnailUrl: null,
    bodySystem: { slug: 'nervous', name: 'Nervous' },
  },
]

const STATS = {
  organs: 44,
  structures: 1234,
  questions: 180,
  lessons: 27,
  systems: 11,
  stories: 44,
  conditions: 96,
  banglaOrgans: 44,
}

function links(wrapper: ReturnType<typeof mount>): Record<string, string> {
  return Object.fromEntries(
    wrapper.findAll('a').map((a) => [a.text().trim(), a.attributes('href') ?? '']),
  )
}

beforeEach(() => {
  pageState.value = { props: { ...i18nPageProps(), auth: { user: null } } }
})

describe('Home', () => {
  it('offers a guest a free account and a way to log in', () => {
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })
    const hrefs = links(wrapper)

    expect(hrefs['Start learning free']).toBe('/register')
    expect(hrefs['Log in']).toBe('/login')
    expect(wrapper.text()).not.toContain('Continue to dashboard')
  })

  it('sends a signed-in student to the dashboard and the Body Atlas', () => {
    pageState.value = {
      props: {
        ...i18nPageProps(),
        auth: { user: { id: 1, name: 'Ada Lovelace', role: 'student' } },
      },
    }

    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })
    const hrefs = links(wrapper)

    expect(hrefs['Continue to dashboard']).toBe('/dashboard')
    expect(hrefs['Open the Body Atlas']).toBe('/atlas')
    expect(wrapper.text()).not.toContain('Start learning free')
    expect(wrapper.text()).toContain('Welcome back, Ada')
    // Organ tiles link straight into Explore once signed in.
    expect(wrapper.find('a[href="/explore/heart"]').exists()).toBe(true)
  })

  it('shows the real counts from the server', () => {
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })

    expect(wrapper.text()).toContain('1,234')
    expect(wrapper.text()).toContain('Named structures')
    expect(wrapper.text()).toContain('180')
  })

  it('draws the collage from organ thumbnails, falling back to the shipped files', () => {
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })
    const sources = wrapper
      .find('[data-testid="home-collage"]')
      .findAll('img')
      .map((img) => img.attributes('src'))

    expect(sources).toContain('http://localhost/images/organs/heart.webp')
    expect(sources).toContain('/images/organs/brain.webp')
  })

  it('names every feature and the learning journey, and drops the stale no-models copy', () => {
    const wrapper = mount(Home, { props: { organs: [], stats: null } })
    const text = wrapper.text()

    for (const title of [
      'Interactive 3D explorer',
      'Body Atlas',
      'AI tutor & agents',
      'Exams, proctored',
      'Spaced-repetition flashcards',
      'Progress & achievements',
    ]) {
      expect(text).toContain(title)
    }

    for (const step of ['Explore', 'Learn', 'Practice', 'Exam', 'Master']) {
      expect(text).toContain(step)
    }

    expect(text).not.toContain('none ship with it')
    // A fresh database still gets a collage from the shipped thumbnails.
    expect(wrapper.find('[data-testid="home-collage"] img').exists()).toBe(true)
  })

  it('shows a real structure count beside the collage, never an invented score', () => {
    const organs = [{ ...ORGANS[0]!, structureCount: 9 }, ORGANS[1]!]
    const chip = mount(Home, { props: { organs, stats: STATS } }).find(
      '[data-testid="home-lead-chip"]',
    )

    expect(chip.exists()).toBe(true)
    expect(chip.text()).toContain('Heart')
    expect(chip.text()).toContain('9')
    expect(chip.text()).not.toContain('%')
  })

  it('hides that chip when the count is unknown', () => {
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })

    expect(wrapper.find('[data-testid="home-lead-chip"]').exists()).toBe(false)
  })

  it('presents the whole-body capabilities with the real counts', () => {
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })
    const figure = (key: string) =>
      wrapper.find(`[data-testid="home-capability-${key}-figure"]`).text()

    expect(figure('organs')).toContain('44 organs in 3D')
    expect(figure('organs')).toContain('across 11 body systems')
    expect(figure('speak')).toContain('44 organs tell their stories')
    expect(figure('health')).toContain('96 conditions illustrated')
    expect(figure('health')).toContain('Illustrative visualisation')
    expect(figure('bangla')).toContain('44 organs named in Bangla')
    expect(wrapper.find('[data-testid="home-capability-living"]').text()).toContain(
      'The living body',
    )
    // Guests are asked to register before opening a feature.
    expect(wrapper.find('[data-testid="home-capability-living"]').attributes('href')).toBe(
      '/register',
    )
  })

  it('links a signed-in student straight to the Living Body', () => {
    pageState.value = {
      props: { ...i18nPageProps(), auth: { user: { id: 1, name: 'Ada', role: 'student' } } },
    }
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })

    expect(wrapper.find('[data-testid="home-capability-living"]').attributes('href')).toBe(
      '/living-body',
    )
    expect(wrapper.find('[data-testid="home-capability-organs"]').attributes('href')).toBe('/atlas')
  })

  it('leaves a figure out rather than advertising a zero', () => {
    const wrapper = mount(Home, {
      props: { organs: ORGANS, stats: { ...STATS, conditions: 0, stories: 0 } },
    })

    expect(wrapper.find('[data-testid="home-capability-health-figure"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="home-capability-speak-figure"]').exists()).toBe(false)
  })

  it('renders in Bangla with Bangla digits', () => {
    pageState.value = { props: { ...i18nPageProps('bn'), auth: { user: null } } }
    const wrapper = mount(Home, { props: { organs: ORGANS, stats: STATS } })
    const text = wrapper.text()

    expect(text).toContain('বিনামূল্যে শেখা শুরু করুন')
    expect(text).toContain('১,২৩৪')
    expect(text).toContain('৪৪টি ত্রিমাত্রিক অঙ্গ')
    expect(text).toContain('৯৬টি রোগাবস্থার চিত্র')
    expect(text).not.toContain('Start learning free')
    expect(text).not.toMatch(/home\.[a-z_.]+/)
  })
})

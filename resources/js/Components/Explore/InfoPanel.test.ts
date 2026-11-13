import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import InfoPanel from './InfoPanel.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import type { OrganEditorial, OrganPathways } from '@/types/explore'

/**
 * The organ overview's contracts: it offers no action the platform cannot
 * honour, and every block of editorial copy renders the moment it exists and
 * not before (handover 15 Phase 5, handover 18).
 */
vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
}))

const HEART = createOrgan({ structures: [createStructure()] })

const PATHWAYS: OrganPathways = {
  firstLesson: { slug: 'blood-flow', title: 'Blood flow', estimatedMinutes: 12 },
  lessonCount: 3,
  missions: [
    {
      slug: 'four-chambers',
      title: 'Four chambers',
      type: 'identify',
      typeLabel: 'Find them all',
      stepCount: 4,
    },
  ],
}

function mountPanel(props: Record<string, unknown> = {}) {
  return mount(InfoPanel, { props: { organ: HEART, ...props } })
}

function buttonLabelled(wrapper: ReturnType<typeof mountPanel>, label: string) {
  return wrapper.findAll('button').find((candidate) => candidate.text().includes(label))
}

function hrefs(wrapper: ReturnType<typeof mountPanel>): string[] {
  return wrapper.findAll('a').map((link) => link.attributes('href') ?? '')
}

describe('the header', () => {
  it('names the organ with its system dot label, display name and portrait', () => {
    const wrapper = mountPanel({ thumbnailUrl: '/images/organs/heart.webp' })

    expect(wrapper.text()).toContain('The Heart')
    expect(wrapper.get('h2').text()).toBe('Heart')
    expect(wrapper.get('img').attributes('src')).toBe('/images/organs/heart.webp')
  })

  it('drops a portrait that fails to load rather than show a broken image', async () => {
    const wrapper = mountPanel({ thumbnailUrl: '/images/organs/heart.webp' })

    await wrapper.get('img').trigger('error')

    expect(wrapper.find('img').exists()).toBe(false)
  })
})

describe('the calls to action', () => {
  it('starts the organ’s first lesson', () => {
    expect(hrefs(mountPanel({ pathways: PATHWAYS }))).toContain('/lessons/blood-flow')
  })

  it('offers no Start lesson when the organ has no lesson', () => {
    const wrapper = mountPanel({ pathways: { firstLesson: null, lessonCount: 0, missions: [] } })

    expect(wrapper.text()).not.toContain('Start lesson')
  })

  it('links the organ’s missions and only when it has some', () => {
    expect(hrefs(mountPanel({ pathways: PATHWAYS }))).toContain('/missions/four-chambers')
    expect(mountPanel().text()).not.toContain('Missions')
  })

  it('opens the Body Atlas only for organs the atlas can place', () => {
    expect(hrefs(mountPanel({ inAtlas: true }))).toContain(`/atlas?organ=${HEART.slug}`)
    expect(mountPanel({ inAtlas: false }).text()).not.toContain('Body Atlas')
  })

  it('emits Quiz me and Flashcards for the page to run', async () => {
    const wrapper = mountPanel()

    await buttonLabelled(wrapper, 'Quiz me')?.trigger('click')
    await buttonLabelled(wrapper, 'Flashcards')?.trigger('click')

    expect(wrapper.emitted('quiz')).toHaveLength(1)
    expect(wrapper.emitted('flashcards')).toHaveLength(1)
  })

  it('hides Quiz me and Flashcards once the page learns they are unavailable', () => {
    const text = mountPanel({ quizAvailable: false, flashcardsAvailable: false }).text()

    expect(text).not.toContain('Quiz me')
    expect(text).not.toContain('Flashcards')
  })

  it('offers the guided tour when there are structures to choreograph', async () => {
    const wrapper = mountPanel()

    await buttonLabelled(wrapper, 'Guided tour')?.trigger('click')

    expect(wrapper.emitted('play-tour')).toHaveLength(1)
  })

  it('takes the tour, quiz and flashcards away when the organ has no structures', () => {
    const text = mountPanel({ organ: createOrgan({ structures: [] }) }).text()

    expect(text).not.toContain('Guided tour')
    expect(text).not.toContain('Quiz me')
    expect(text).not.toContain('Flashcards')
  })
})

describe('the editorial blocks', () => {
  const EDITORIAL: OrganEditorial = {
    tagline: 'The tireless pump',
    keyFacts: [
      { icon: 'weight', label: 'Weight', value: '250–350 g' },
      { icon: 'pulse', label: 'Resting rate', value: '60–100 bpm' },
    ],
    medicalImportance: 'Ischaemic heart disease is the leading cause of death worldwide.',
    didYouKnow: 'It beats around 100,000 times a day.',
  }

  it('renders nothing for them when the organ has no copy', () => {
    const text = mountPanel().text()

    expect(text).not.toContain('Key facts')
    expect(text).not.toContain('Medical importance')
    expect(text).not.toContain('Did you know')
  })

  it('renders all of them when the copy exists', () => {
    const text = mountPanel({ editorial: EDITORIAL }).text()

    expect(text).toContain('The tireless pump')
    expect(text).toContain('Key facts')
    expect(text).toContain('Resting rate')
    expect(text).toContain('60–100 bpm')
    expect(text).toContain('Medical importance')
    expect(text).toContain('leading cause of death')
    expect(text).toContain('Did you know')
    expect(text).toContain('100,000 times a day')
  })

  it('renders one key-fact row per fact, label beside value', () => {
    const rows = mountPanel({ editorial: EDITORIAL }).findAll('dl > div')

    expect(rows).toHaveLength(2)
    expect(rows[0]?.get('dt').text()).toBe('Weight')
    expect(rows[0]?.get('dd').text()).toBe('250–350 g')
  })

  it('falls back to the scientific name while there is no tagline', () => {
    expect(mountPanel().text()).toContain(HEART.scientificName ?? '')
  })
})

describe('states', () => {
  it('shows a skeleton while the organ is being switched', () => {
    const wrapper = mountPanel({ loading: true })

    expect(wrapper.find('[aria-busy="true"]').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('Quiz me')
  })

  it('says what to do when there is no organ on stage', () => {
    expect(mountPanel({ organ: null }).text()).toContain('No organ on the stage')
  })
})

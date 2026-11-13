import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import OrganLibrary from './OrganLibrary.vue'
import type { ExploreOrganCard, UpcomingOrganCard } from '@/types/explore'

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const { testPage } = await import('@/Components/Explore/testing/i18nPage')
  return { ...(await importOriginal<object>()), usePage: () => testPage }
})

/**
 * The panel at full-body scale — handover 16, "library panel renders 60+
 * organs without layout or scroll regression".
 *
 * F15 Phase 7 left the panel two promises to keep once the taxonomy grows:
 * group by body system above a threshold, and bound its own height so a long
 * list scrolls inside the panel rather than pushing the viewer off the page.
 * Both are cheap to break in a restyle and neither is visible in a nine-organ
 * fixture, which is why they are asserted at sixty rather than at nine.
 */
const SYSTEMS = [
  'cardiovascular',
  'respiratory',
  'nervous',
  'digestive',
  'urinary',
  'sensory',
  'integumentary',
  'musculoskeletal',
  'endocrine',
  'lymphatic',
  'reproductive',
] as const

function createCard(index: number): ExploreOrganCard {
  const system = SYSTEMS[index % SYSTEMS.length] as string

  return {
    id: String(index),
    slug: `organ-${index}`,
    name: `Organ ${index}`,
    scientificName: null,
    description: null,
    accentColor: '#B86858',
    thumbnailUrl: null,
    modelUrl: `/storage/models/organ-${index}.glb`,
    bodySystem: { slug: system, name: system },
    structureCount: 8,
    editorial: null,
  }
}

function createUpcoming(index: number, system?: string): UpcomingOrganCard {
  const slug = system ?? (SYSTEMS[index % SYSTEMS.length] as string)

  return {
    id: `u${index}`,
    slug: `upcoming-${index}`,
    name: `Upcoming ${index}`,
    scientificName: null,
    description: null,
    accentColor: '#9A8E7A',
    bodySystem: { slug, name: slug },
  }
}

function mountLibrary(count: number, upcomingCount = 0) {
  return mount(OrganLibrary, {
    props: {
      organs: Array.from({ length: count }, (_, index) => createCard(index)),
      upcoming: Array.from({ length: upcomingCount }, (_, index) => createUpcoming(index)),
      currentSlug: null,
    },
  })
}

describe('at full-body scale', () => {
  it('renders a row per organ at sixty-six', () => {
    const wrapper = mountLibrary(66)

    expect(wrapper.findAll('li')).toHaveLength(66)
    expect(wrapper.text()).toContain('66 organs · 11 body systems')
  })

  it('groups by body system once the flat list stops being scannable', () => {
    const headings = mountLibrary(66).findAll('h3')

    expect(headings).toHaveLength(SYSTEMS.length)
    expect(headings.map((heading) => heading.text())).toContain('cardiovascular')
  })

  it('keeps the group headings sticky, which is what makes the scroll navigable', () => {
    expect(mountLibrary(66).get('h3').classes()).toContain('sticky')
  })

  it('scrolls inside its own bounded panel rather than growing the page', () => {
    // The regression this guards is a restyle dropping the max-height: the
    // panel then pushes the viewer off screen at sixty organs, which is the
    // "scroll pit" F15 Phase 7 was told to confirm does not happen.
    const scroller = mountLibrary(66).get('[data-organ-scroller]')

    // At lg and up; below lg the same list is the horizontal thumbnail strip.
    expect(scroller.classes()).toContain('lg:overflow-y-auto')
    expect(scroller.classes().join(' ')).toContain('max-h-')
  })

  it('becomes a horizontal strip below lg, with the same buttons rather than a copy', () => {
    const wrapper = mountLibrary(9)
    const scroller = wrapper.get('[aria-labelledby="organ-library-heading"] > div')

    expect(scroller.classes()).toContain('max-lg:overflow-x-auto')
    // One button per organ in both layouts: two lists would be two tab stops.
    expect(wrapper.findAll('button')).toHaveLength(9)
  })

  it('still renders a flat list at the nine organs published today', () => {
    const wrapper = mountLibrary(9)

    expect(wrapper.findAll('h3')).toHaveLength(0)
    expect(wrapper.findAll('li')).toHaveLength(9)
  })
})

describe('prefetch', () => {
  it('warms a model on hover and on keyboard focus, at any list size', async () => {
    const wrapper = mountLibrary(66)
    const row = wrapper.get('button')

    await row.trigger('pointerenter')
    await row.trigger('focusin')

    expect(wrapper.emitted('prefetch')).toHaveLength(2)
  })
})

/**
 * The coverage roadmap — handover 16, handover 15 Phase 7: "visibly inert, not
 * clickable, not a 404".
 *
 * The failure this guards against is a well-meaning restyle turning the row
 * into a button because every other row is one. A taxonomy row has no model to
 * open, and a control that does nothing is worse than no control.
 */
describe('the coming-soon rows', () => {
  it('renders a row per taxonomy entry alongside the published ones', () => {
    const wrapper = mountLibrary(9, 35)

    expect(wrapper.findAll('li')).toHaveLength(44)
    expect(wrapper.text()).toContain('35 coming soon')
  })

  it('gives them no button, so there is nothing to click', () => {
    // Nine published organs, nine organ buttons. Not forty-four. The one
    // extra button is the "Coming soon" disclosure, which opens a list and
    // loads nothing.
    const buttons = mountLibrary(9, 35)
      .findAll('button')
      .filter((button) => button.attributes('aria-controls') !== 'organ-library-upcoming')
    expect(buttons).toHaveLength(9)
  })

  it('says what they are, in words, not only in opacity', () => {
    expect(mountLibrary(9, 35).text()).toContain('Coming soon')
  })

  it('keeps a system with nothing published from disappearing', () => {
    // The case the roadmap exists for: a heading with only taxonomy under it.
    const wrapper = mount(OrganLibrary, {
      props: {
        organs: Array.from({ length: 13 }, (_, index) => createCard(index)),
        upcoming: [createUpcoming(0, 'reproductive')],
        currentSlug: null,
      },
    })

    expect(wrapper.findAll('h3').map((heading) => heading.text())).toContain('reproductive')
  })

  it('groups on the combined count, so nine published organs still get headings', () => {
    // Nine is under the threshold on its own and well over it once the taxonomy
    // is seeded. Counting only the published list would leave forty-four rows
    // in one flat run.
    expect(mountLibrary(9).findAll('h3')).toHaveLength(0)
    expect(mountLibrary(9, 35).findAll('h3').length).toBeGreaterThan(0)
  })

  it('cannot warm a model it has no URL for', async () => {
    const wrapper = mountLibrary(0, 5)
    const toggle = wrapper.find('button[aria-controls="organ-library-upcoming"]')

    await toggle.trigger('click')

    const buttons = wrapper.findAll('button')
    expect(buttons).toHaveLength(1)
    expect(buttons[0]?.element).toBe(toggle.element)
    expect(wrapper.emitted('prefetch')).toBeUndefined()
  })
})

describe('the rows', () => {
  it('marks the organ on stage as current', () => {
    const wrapper = mount(OrganLibrary, {
      props: { organs: [createCard(0), createCard(1)], currentSlug: 'organ-1' },
    })

    const buttons = wrapper.findAll('button')
    expect(buttons[0]?.attributes('aria-current')).toBeUndefined()
    expect(buttons[1]?.attributes('aria-current')).toBe('true')
  })

  it('shows the rendered thumbnail, and falls back to the accent swatch when it fails', async () => {
    const card = { ...createCard(0), thumbnailUrl: '/images/organs/heart.webp' }
    const wrapper = mount(OrganLibrary, { props: { organs: [card], currentSlug: null } })

    const image = wrapper.get('img')
    expect(image.attributes('src')).toBe('/images/organs/heart.webp')

    await image.trigger('error')

    expect(wrapper.find('img').exists()).toBe(false)
  })

  it('says so when nothing has been published', () => {
    expect(mountLibrary(0).text()).toContain('No organs have been published yet.')
  })
})

describe('search and filter (handover 19: all forty-four organs)', () => {
  function organBn(slug: string, name: string, system: string, systemName: string) {
    return {
      ...createCard(0),
      id: slug,
      slug,
      name,
      bodySystem: { slug: system, name: systemName },
    }
  }

  function mountBangla() {
    const organs: ExploreOrganCard[] = [
      organBn('heart', 'হৃৎপিণ্ড', 'cardiovascular', 'রক্তসংবহনতন্ত্র'),
      organBn('stomach', 'পাকস্থলী', 'digestive', 'পরিপাকতন্ত্র'),
      organBn('liver', 'যকৃৎ', 'digestive', 'পরিপাকতন্ত্র'),
      ...Array.from({ length: 12 }, (_, index) => createCard(index + 1)),
    ]
    return mount(OrganLibrary, { props: { organs, upcoming: [], currentSlug: null } })
  }

  function rowNames(wrapper: ReturnType<typeof mountBangla>): string[] {
    return wrapper
      .findAll('[data-organ-scroller] li button')
      .map((button) => button.find('.font-display').text())
  }

  it('finds an organ by its name in the page’s language', async () => {
    const wrapper = mountBangla()

    await wrapper.get('[data-organ-search]').setValue('পাকস্থলী')

    expect(rowNames(wrapper)).toEqual(['পাকস্থলী'])
  })

  it('still finds it by an English word, through the slug', async () => {
    const wrapper = mountBangla()

    await wrapper.get('[data-organ-search]').setValue('liver')

    expect(rowNames(wrapper)).toEqual(['যকৃৎ'])
  })

  it('filters by body system', async () => {
    const wrapper = mountBangla()

    await wrapper.get('[data-system-filter]').setValue('digestive')

    expect(rowNames(wrapper).slice(0, 2)).toEqual(['পাকস্থলী', 'যকৃৎ'])
    expect(rowNames(wrapper)).not.toContain('হৃৎপিণ্ড')
  })

  it('says when nothing matches, and clears back to everything', async () => {
    const wrapper = mountBangla()

    await wrapper.get('[data-organ-search]').setValue('zzz')
    expect(wrapper.get('[data-no-match]').text()).toContain('No organ matches “zzz”.')

    await wrapper.get('[data-no-match] button').trigger('click')
    expect(rowNames(wrapper)).toHaveLength(15)
  })

  it('never truncates an organ name', () => {
    const wrapper = mountBangla()

    for (const name of wrapper.findAll('[data-organ-scroller] li .font-display')) {
      expect(name.classes()).not.toContain('truncate')
    }
  })
})

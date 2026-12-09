import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Explore from './Explore.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import { lastFakeViewer, resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import { setTestLocale } from '@/Components/Explore/testing/i18nPage'
import type { ExploreOrganCard } from '@/types/explore'
import type { OrganConditionDto, OrganStoryDto } from '@/types/body'

/**
 * Handover 19 on the Explore page: the Body story tab (with "Let the organ
 * speak"), the Health tab driving the viewer's conditions and compare mode,
 * and the whole page in Bangla. The viewer is the shared fake — what is
 * asserted is the wiring: which viewer command each control sends.
 */
vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

const visit = vi.hoisted(() => vi.fn())

vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit },
}))

const STOMACH = createOrgan({
  id: 'org_stomach',
  slug: 'stomach',
  name: 'Stomach',
  modelUrl: '/models/bp3d/organs/stomach.glb',
  structures: [
    createStructure({ id: 'str_fundus', slug: 'fundus', name: 'Fundus' }),
    createStructure({ id: 'str_body', slug: 'body', name: 'Body' }),
  ],
})

const CARDS: ExploreOrganCard[] = [
  {
    id: 'org_stomach',
    slug: 'stomach',
    name: 'Stomach',
    scientificName: 'Gaster',
    description: null,
    accentColor: '#c46f64',
    thumbnailUrl: null,
    modelUrl: '/models/bp3d/organs/stomach.glb',
    bodySystem: { slug: 'digestive', name: 'Digestive' },
    structureCount: 2,
    editorial: null,
  },
  {
    id: 'org_brain',
    slug: 'brain',
    name: 'Brain',
    scientificName: 'Encephalon',
    description: null,
    accentColor: '#9b7bb8',
    thumbnailUrl: null,
    modelUrl: '/models/brain.glb',
    bodySystem: { slug: 'nervous', name: 'Nervous' },
    structureCount: 10,
    editorial: null,
  },
]

const STORY: OrganStoryDto = {
  howItWorks: 'Food arrives through the cardia and three layers of muscle churn it.',
  needs: [{ icon: 'droplet', title: 'Regular meals', detail: 'Eating at steady times.' }],
  harms: [{ icon: 'alert', title: 'Painkillers', detail: 'NSAIDs thin the mucus coat.' }],
  communication: [
    {
      partner: 'Brain',
      organ: 'brain',
      channel: 'nerve',
      message: 'Through the vagus nerve the brain starts my acid.',
    },
    {
      partner: 'Pancreas',
      organ: 'pancreas',
      channel: 'hormone',
      message: 'Secretin tells the pancreas to send bicarbonate.',
    },
  ],
  narration: 'I am your stomach. I churn your food. Please look after me.',
  dailyNumbers: [{ label: 'Gastric juice', value: 'About 2 litres' }],
}

const CONDITIONS: OrganConditionDto[] = [
  {
    slug: 'gastritis',
    name: 'Gastritis',
    category: 'disease',
    visualPreset: 'inflammation',
    intensity: 0.6,
    targetStructure: null,
    summary: 'Inflammation of the stomach lining.',
    causes: ['Helicobacter pylori infection'],
    signs: ['Burning pain in the upper abdomen'],
    prevention: ['Avoid regular painkiller use'],
    illustrative: true,
  },
  {
    slug: 'peptic-ulcer',
    name: 'Peptic ulcer',
    category: 'disease',
    visualPreset: 'ulceration',
    intensity: 0.7,
    targetStructure: 'stomach__pyloric-antrum',
    summary: 'An open sore in the lining.',
    causes: ['H. pylori'],
    signs: ['Gnawing pain'],
    prevention: ['Treat H. pylori'],
    illustrative: true,
  },
]

type Page = ReturnType<typeof mountPage>

function mountPage(props: Record<string, unknown> = {}) {
  return mount(Explore, {
    props: { organs: CARDS, organ: STOMACH, story: STORY, conditions: CONDITIONS, ...props },
    attachTo: document.body,
  })
}

async function openTab(wrapper: Page, label: string): Promise<void> {
  const tab = wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === label)
  if (tab === undefined) throw new Error(`No tab "${label}".`)
  await tab.trigger('click')
}

beforeEach(() => {
  resetFakeViewers()
  visit.mockClear()
  setTestLocale('en')
  window.history.replaceState({}, '', '/explore/stomach')
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')))
})

afterEach(() => {
  vi.unstubAllGlobals()
  vi.useRealTimers()
  document.body.innerHTML = ''
})

describe('the panel tabs', () => {
  it('offers Overview, Structure, Connections, Body story, Health and Tutor', () => {
    const wrapper = mountPage()

    expect(wrapper.findAll('[role="tab"]').map((tab) => tab.text())).toEqual([
      'Overview',
      'Structure',
      'Connections',
      'Body story',
      'Health',
      'Tutor',
    ])
  })
})

describe('the Health tab', () => {
  it('labels every picture as an illustrative visualisation', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Health')

    expect(wrapper.get('[data-illustrative-note]').text()).toContain('Illustrative visualisation')
    expect(wrapper.findAll('[data-condition]')).toHaveLength(2)
  })

  it('applies the chosen condition with its preset, strength and target', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Health')

    await wrapper.get('[data-condition="peptic-ulcer"]').trigger('click')

    expect(lastFakeViewer().calls).toContain(
      'applyCondition:ulceration:0.7:stomach__pyloric-antrum',
    )
    expect(wrapper.get('[data-condition="peptic-ulcer"]').text()).toContain(
      'An open sore in the lining.',
    )
    expect(wrapper.get('[data-condition-detail]').text()).toContain('Gnawing pain')
    // Said on the stage too, not only in the tab (D4).
    expect(wrapper.get('[data-condition-chip]').text()).toContain('Peptic ulcer')
  })

  it('retunes the strength from the slider', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Health')
    await wrapper.get('[data-condition="gastritis"]').trigger('click')

    const slider = wrapper.get('[data-intensity]')
    ;(slider.element as HTMLInputElement).value = '25'
    await slider.trigger('input')

    expect(lastFakeViewer().calls).toContain('applyCondition:inflammation:0.25:null')
  })

  it('compares with healthy, and the divider handle drives the split', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Health')
    await wrapper.get('[data-condition="gastritis"]').trigger('click')

    await wrapper.get('[data-compare-toggle]').trigger('click')
    await nextTick()

    const viewer = lastFakeViewer()
    expect(viewer.calls).toContain('setCompareMode:true:0.5')

    const divider = wrapper.get('[data-compare-divider]')
    expect(divider.text()).toContain('Healthy')
    expect(divider.text()).toContain('Gastritis')

    const handle = divider.get('[role="slider"]')
    await handle.trigger('pointerdown', { clientX: 240, pointerId: 1 })
    expect(viewer.calls).toContain('setCompareMode:true:0.3')

    await handle.trigger('keydown', { key: 'ArrowRight' })
    expect(viewer.conditionState.compare.split).toBeCloseTo(0.32)
  })

  it('goes back to the healthy organ', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Health')
    await wrapper.get('[data-condition="gastritis"]').trigger('click')
    await wrapper.get('[data-compare-toggle]').trigger('click')

    await wrapper.get('[data-clear]').trigger('click')

    const viewer = lastFakeViewer()
    expect(viewer.calls).toContain('clearCondition')
    expect(viewer.calls).toContain('setCompareMode:false:0.5')
    expect(wrapper.find('[data-condition-chip]').exists()).toBe(false)
  })

  it('still lists and explains conditions with no 3D, without model controls', async () => {
    const wrapper = mountPage()
    lastFakeViewer().emit('webgl:unavailable', { detail: 'none' })
    await nextTick()
    await openTab(wrapper, 'Health')

    await wrapper.get('[data-condition="gastritis"]').trigger('click')

    expect(wrapper.find('[data-viewer-unavailable]').exists()).toBe(true)
    expect(wrapper.find('[data-intensity]').exists()).toBe(false)
    expect(wrapper.get('[data-condition-detail]').text()).toContain('Helicobacter pylori infection')
  })
})

describe('the Body story tab', () => {
  it('tells how it works, what it needs and harms, who it talks to and a day in numbers', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Body story')

    const panel = wrapper.get('[data-story-panel]')
    expect(panel.text()).toContain('three layers of muscle')
    expect(panel.text()).toContain('Regular meals')
    expect(panel.text()).toContain('Painkillers')
    expect(panel.text()).toContain('About 2 litres')
    expect(panel.get('[data-channel="nerve"]').text()).toContain('Nerve')
    expect(panel.get('[data-channel="hormone"]').text()).toContain('Hormone')
  })

  it('links a partner organ the library can open, and only that one', async () => {
    const wrapper = mountPage()
    await openTab(wrapper, 'Body story')

    const brain = wrapper.get('[data-partner="brain"]')
    expect(brain.attributes('href')).toBe('/explore/brain')
    expect(wrapper.find('[data-partner="pancreas"]').exists()).toBe(false)

    await brain.trigger('click')
    expect(visit).toHaveBeenCalledWith(
      '/explore/brain',
      expect.objectContaining({ preserveState: true }),
    )
  })

  it('lets the organ speak, captions only when the device has no voice', async () => {
    vi.useFakeTimers()
    const wrapper = mountPage()
    await openTab(wrapper, 'Body story')

    await wrapper.get('[data-speak]').trigger('click')

    const caption = wrapper.get('[data-caption]')
    expect(caption.find('[aria-current="true"]').text()).toBe('I am your stomach.')
    expect(wrapper.get('[data-captions-note]').text()).toContain('captions only')

    vi.advanceTimersByTime(2000)
    await nextTick()
    expect(wrapper.get('[data-caption] [aria-current="true"]').text()).toBe('I churn your food.')

    await wrapper.get('[data-stop]').trigger('click')
    expect(wrapper.find('[data-caption]').exists()).toBe(false)
  })

  it('starts the story from the overview', async () => {
    vi.useFakeTimers()
    const wrapper = mountPage()

    await wrapper.get('[data-hear-story]').trigger('click')
    await flushPromises()

    expect(wrapper.find('[data-caption]').exists()).toBe(true)
  })

  it('says so when no story has been written', async () => {
    const wrapper = mountPage({ story: null })
    await openTab(wrapper, 'Body story')

    expect(wrapper.get('[data-story-panel]').text()).toContain('No body story yet')
    expect(wrapper.find('[data-hear-story]').exists()).toBe(false)
  })
})

describe('in Bangla', () => {
  it('renders the page chrome from the Bangla catalog', async () => {
    setTestLocale('bn')
    const wrapper = mountPage()
    await nextTick()

    expect(wrapper.findAll('[role="tab"]').map((tab) => tab.text())).toEqual([
      'পরিচিতি',
      'গঠন',
      'সংযোগ',
      'দেহের গল্প',
      'স্বাস্থ্য',
      'টিউটর',
    ])
    expect(wrapper.get('[role="toolbar"]').attributes('aria-label')).toBe('ভিউয়ারের নিয়ন্ত্রণ')

    await openTab(wrapper, 'স্বাস্থ্য')
    expect(wrapper.get('[data-illustrative-note]').text()).toContain('প্রতীকী চিত্রায়ণ')

    await wrapper.get('[data-condition="gastritis"]').trigger('click')
    // Numbers in Bangla text use Bangla digits.
    expect(wrapper.get('[data-condition-detail]').text()).toContain('৬০%')

    await openTab(wrapper, 'দেহের গল্প')
    expect(wrapper.get('[data-channel="nerve"]').text()).toContain('স্নায়ু')
    expect(wrapper.get('[data-speak]').text()).toContain('নিজের কথা বলুক')
  })

  it('tells a Bangla reader when the device has no Bangla voice', async () => {
    vi.useFakeTimers()
    // A device that can speak, but only English.
    vi.stubGlobal('speechSynthesis', {
      speaking: false,
      pending: false,
      getVoices: () => [{ lang: 'en-GB', name: 'English', default: true, localService: true }],
      speak: vi.fn(),
      cancel: vi.fn(),
      pause: vi.fn(),
      resume: vi.fn(),
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    })
    vi.stubGlobal('SpeechSynthesisUtterance', class {})
    setTestLocale('bn')
    const wrapper = mountPage()
    await openTab(wrapper, 'দেহের গল্প')

    await wrapper.get('[data-speak]').trigger('click')

    expect(wrapper.get('[data-captions-note]').text()).toContain('বাংলা কণ্ঠস্বর নেই')
    // The caption still plays, in Bangla.
    expect(wrapper.find('[data-caption]').exists()).toBe(true)
  })

  it('carries no English UI strings on the Bangla page', () => {
    setTestLocale('bn')
    const wrapper = mountPage()
    const text = wrapper.text()

    for (const english of [
      'Overview',
      'Organ library',
      'Structures',
      'Key facts',
      'Viewer controls',
    ]) {
      expect(text).not.toContain(english)
    }
  })
})

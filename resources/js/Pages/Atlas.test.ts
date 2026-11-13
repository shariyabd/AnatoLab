import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Atlas from './Atlas.vue'
import {
  fakeAtlasConfig,
  fakeAtlases,
  lastFakeAtlas,
  resetFakeAtlases,
} from '@/Components/Atlas/testing/fakeBodyAtlas'
import { ATLAS_LAYERS, ATLAS_ORGANS, ATLAS_SYSTEMS } from '@/Components/Atlas/testing/atlasFixtures'
import { catalog } from '@/i18n/testing'

/**
 * The Body Atlas page: panels drive the atlas through the composable, the
 * stage shows loading and failure honestly, the page is still useful with no
 * WebGL at all, and every string comes from the `atlas` catalog.
 */
vi.mock('@/anatomy/atlas', async () => {
  const { createFakeAtlasModule } = await import('@/Components/Atlas/testing/fakeBodyAtlas')
  return createFakeAtlasModule()
})

const visit = vi.hoisted(() => vi.fn())
const play = vi.hoisted(() => vi.fn())
const pageProps = vi.hoisted(() => ({ value: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit },
  usePage: () => ({ props: pageProps.value }),
}))

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({ play, muted: { value: false }, toggleMute: vi.fn(), setMuted: vi.fn() }),
}))

async function useLocale(locale: 'en' | 'bn'): Promise<void> {
  const { i18nPageProps } = await import('@/i18n/testing')
  pageProps.value = { ...i18nPageProps(locale) }
}

function setViewport(desktop: boolean, reducedMotion = false): void {
  window.matchMedia = vi.fn((query: string) => ({
    matches: query.includes('min-width') ? desktop : query.includes('reduce') && reducedMotion,
    media: query,
    onchange: null,
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    addListener: vi.fn(),
    removeListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })) as unknown as typeof window.matchMedia
}

function mountPage(organs = ATLAS_ORGANS, systems = ATLAS_SYSTEMS, layers = ATLAS_LAYERS) {
  return mount(Atlas, { props: { organs, systems, layers }, attachTo: document.body })
}

type Page = ReturnType<typeof mountPage>

async function openTab(
  page: Page,
  name: RegExp,
  within: Pick<Page, 'findAll'> | Pick<ReturnType<Page['get']>, 'findAll'> = page,
): Promise<void> {
  const tab = within.findAll('[role="tab"]').find((candidate) => name.test(candidate.text()))
  expect(tab).toBeDefined()
  await tab!.trigger('click')
}

function organRow(page: Page, slug: string) {
  return page.get(`[data-testid="atlas-organ-${slug}"]`)
}

function systemRow(page: Page, slug: string) {
  return page.get(`[data-testid="atlas-system-${slug}"]`)
}

beforeEach(async () => {
  resetFakeAtlases()
  visit.mockReset()
  play.mockReset()
  setViewport(true)
  await useLocale('en')
  window.history.replaceState(null, '', '/atlas')
})

afterEach(() => {
  document.body.innerHTML = ''
  vi.unstubAllGlobals()
})

describe('Atlas page', () => {
  it('lists every system with its organ count for the body shown', () => {
    const page = mountPage()

    expect(systemRow(page, 'digestive').text()).toContain('Digestive')
    expect(systemRow(page, 'digestive').text()).toContain('2')
    // Only the male set is drawn by default: testes counts, uterus does not.
    expect(systemRow(page, 'reproductive').text()).toContain('1')
    page.unmount()
  })

  it('counts every organ of the atlas in the stage header, whichever body is shown', () => {
    const page = mountPage()

    // Both reproductive sets count: the header is the atlas, the list is the body.
    expect(page.text()).toContain(`${String(ATLAS_ORGANS.length)} organs`)
    page.unmount()
  })

  it('lists the organs of the body shown, with drafts marked coming soon', async () => {
    const page = mountPage()
    await openTab(page, /^Organs$/)

    expect(organRow(page, 'heart').text()).toContain('Heart')
    expect(organRow(page, 'skull').text()).toContain('Coming soon')
    expect(page.find('[data-testid="atlas-organ-testes"]').exists()).toBe(true)
    expect(page.find('[data-testid="atlas-organ-uterus"]').exists()).toBe(false)
    page.unmount()
  })

  it('mounts one atlas on the stage host, loads the body, and disposes on unmount', () => {
    const page = mountPage()

    expect(fakeAtlases).toHaveLength(1)
    expect(lastFakeAtlas().container).toBe(page.get('[data-testid="atlas-host"]').element)
    expect(lastFakeAtlas().calls[0]).toBe(
      `loadBody:${ATLAS_ORGANS.map((organ) => organ.slug).join(',')}`,
    )
    expect(lastFakeAtlas().options.canvasLabel).toBe(catalog('en')['atlas.stage.canvas_label'])

    page.unmount()
    expect(lastFakeAtlas().disposeCount).toBe(1)
  })

  it('shows loading progress until the atlas is ready', async () => {
    const page = mountPage()
    await nextTick()
    expect(page.find('[data-testid="atlas-loading"]').exists()).toBe(true)
    expect(page.get('[data-testid="atlas-stage"]').attributes('aria-busy')).toBe('true')

    lastFakeAtlas().emit('load:progress', { loaded: 1, total: 3, fraction: 0.4 })
    await nextTick()
    expect(page.get('[role="progressbar"]').attributes('aria-valuenow')).toBe('40')
    expect(page.get('[data-testid="atlas-loading"]').text()).toContain('Loading part 2 of 3')

    lastFakeAtlas().finishLoading()
    await nextTick()
    expect(page.find('[data-testid="atlas-loading"]').exists()).toBe(false)
    page.unmount()
  })

  it('selects and flies to an organ from the list, with a cue and a deep link', async () => {
    const page = mountPage()
    lastFakeAtlas().finishLoading()
    await openTab(page, /^Organs$/)

    await organRow(page, 'lungs').get('[data-testid="atlas-organ-select"]').trigger('click')

    expect(lastFakeAtlas().calls).toContain('selectOrgan:lungs')
    expect(lastFakeAtlas().calls).toContain('focusOrgan:lungs')
    expect(play).toHaveBeenCalledWith('select')
    expect(window.location.search).toBe('?organ=lungs')

    const card = page.get('[data-testid="atlas-organ-card"]')
    expect(card.text()).toContain('Lungs')
    expect(card.text()).toContain('Where air meets blood.')
    expect(card.text()).toContain('Illustrative model')
    expect(card.findAll('dt')).toHaveLength(3)
    expect(card.get('[data-testid="atlas-explore-link"]').attributes('href')).toBe('/explore/lungs')
    expect(card.get('[data-testid="atlas-living-link"]').attributes('href')).toBe(
      '/living-body?organ=lungs',
    )
    expect(card.find('[data-testid="atlas-practice"]').exists()).toBe(true)
    page.unmount()
  })

  it('shows a draft organ with a coming-soon note and no library links', async () => {
    const page = mountPage()
    lastFakeAtlas().selectOrgan('skull')
    await nextTick()

    const card = page.get('[data-testid="atlas-organ-card"]')
    expect(card.text()).toContain('Skull')
    expect(card.find('[data-testid="atlas-coming-soon"]').exists()).toBe(true)
    expect(card.find('[data-testid="atlas-explore-link"]').exists()).toBe(false)
    expect(card.find('[data-testid="atlas-practice"]').exists()).toBe(false)
    expect(card.get('[data-testid="atlas-living-link"]').attributes('href')).toBe(
      '/living-body?organ=skull',
    )
    page.unmount()
  })

  it('updates the card when an organ is clicked in the canvas, and clears it', async () => {
    const page = mountPage()

    lastFakeAtlas().selectOrgan('heart')
    await nextTick()
    expect(page.get('[data-testid="atlas-organ-card"]').text()).toContain('Heart')

    await page.get('[data-testid="atlas-card-close"]').trigger('click')
    expect(lastFakeAtlas().calls.at(-1)).toBe('selectOrgan:null')
    expect(page.get('[data-testid="atlas-organ-card"]').text()).toContain(
      'Choose a part of the body',
    )
    expect(window.location.search).toBe('')
    page.unmount()
  })

  it('searches organs by shown name or slug and switches to the results', async () => {
    const page = mountPage()

    await page.get('input[data-testid="atlas-search"]').setValue('panc')
    await nextTick()
    const list = page.get('[data-testid="atlas-organs"]')
    expect(list.findAll('[data-testid="atlas-organ-select"]')).toHaveLength(1)
    expect(list.text()).toContain('Pancreas')

    await page.get('input[data-testid="atlas-search"]').setValue('zzz')
    expect(page.get('[data-testid="atlas-search-empty"]').text()).toContain('zzz')
    page.unmount()
  })

  it('hovering a row lights the organ in the canvas', async () => {
    const page = mountPage()
    await openTab(page, /^Organs$/)
    const button = organRow(page, 'liver').get('[data-testid="atlas-organ-select"]')

    await button.trigger('mouseenter')
    await button.trigger('mouseleave')

    expect(lastFakeAtlas().calls).toEqual(
      expect.arrayContaining(['hoverOrgan:liver', 'hoverOrgan:null']),
    )
    page.unmount()
  })

  it('hides and shows single organs and whole systems', async () => {
    const page = mountPage()
    await openTab(page, /^Organs$/)

    await organRow(page, 'heart').get('[data-testid="atlas-organ-visibility"]').trigger('click')
    expect(lastFakeAtlas().calls).toContain('setOrganVisible:heart:false')
    expect(
      organRow(page, 'heart')
        .get('[data-testid="atlas-organ-visibility"]')
        .attributes('aria-label'),
    ).toBe('Show Heart')

    await openTab(page, /^Systems$/)
    const toggle = () => systemRow(page, 'digestive').get('[data-testid="atlas-system-visibility"]')
    await toggle().trigger('click')
    expect(lastFakeAtlas().calls).toContain('setSystemVisible:digestive:false')
    expect(toggle().attributes('aria-label')).toBe('Show Digestive')

    await toggle().trigger('click')
    expect(lastFakeAtlas().calls).toContain('setSystemVisible:digestive:true')
    page.unmount()
  })

  it('isolates a system and releases it', async () => {
    const page = mountPage()
    const isolate = () => systemRow(page, 'respiratory').get('[data-testid="atlas-system-isolate"]')

    await isolate().trigger('click')
    expect(lastFakeAtlas().calls).toContain('isolateSystem:respiratory')
    expect(isolate().attributes('aria-pressed')).toBe('true')

    await isolate().trigger('click')
    expect(lastFakeAtlas().calls.at(-1)).toBe('isolateSystem:null')
    page.unmount()
  })

  it('switches layers, showing the download size of one never loaded', async () => {
    const page = mountPage()
    await openTab(page, /^Layers$/)

    const nerves = page.get('[data-testid="atlas-layer-nerves"]')
    expect(nerves.text()).toContain('Nerves')
    expect(nerves.text()).toContain('0.3 MB')
    const toggle = nerves.get('[data-testid="atlas-layer-toggle"]')
    expect(toggle.attributes('aria-checked')).toBe('false')

    await toggle.trigger('click')
    await nextTick()
    expect(lastFakeAtlas().calls).toContain('setLayerVisible:nerves:true')
    expect(page.get('[data-testid="atlas-layer-nerves"]').text()).toContain('Loading…')
    expect(
      page
        .get('[data-testid="atlas-layer-nerves"] [data-testid="atlas-layer-toggle"]')
        .attributes('aria-checked'),
    ).toBe('true')
    page.unmount()
  })

  it('switches to the female body, which drops a male selection', async () => {
    const page = mountPage()
    lastFakeAtlas().selectOrgan('testes')
    await nextTick()
    await openTab(page, /^Layers$/)

    const female = page
      .get('[data-testid="atlas-sex"]')
      .findAll('[role="radio"]')
      .find((radio) => radio.text() === 'Female')!
    await female.trigger('click')
    await nextTick()

    expect(lastFakeAtlas().calls).toContain('setSex:female')
    expect(page.get('[data-testid="atlas-organ-card"]').text()).toContain(
      'Choose a part of the body',
    )
    await openTab(page, /^Organs$/)
    expect(page.find('[data-testid="atlas-organ-uterus"]').exists()).toBe(true)
    expect(page.find('[data-testid="atlas-organ-testes"]').exists()).toBe(false)
    page.unmount()
  })

  it('drives X-ray, skin opacity, auto-rotate and reset from the control bar', async () => {
    const page = mountPage()

    await page.get('[data-testid="atlas-xray"]').trigger('click')
    const slider = page.get('[data-testid="atlas-opacity"]')
    ;(slider.element as HTMLInputElement).value = '40'
    await slider.trigger('input')
    await page.get('[data-testid="atlas-autorotate"]').trigger('click')
    await page.get('[data-testid="atlas-reset"]').trigger('click')

    expect(lastFakeAtlas().calls).toEqual(
      expect.arrayContaining([
        'setXray:true',
        'setBodyOpacity:0.4',
        'setAutoRotate:true',
        'resetView',
      ]),
    )
    expect(page.get('[data-testid="atlas-xray"]').attributes('aria-pressed')).toBe('true')
    page.unmount()
  })

  it('hides auto-rotate under reduced motion', () => {
    setViewport(true, true)
    const page = mountPage()

    expect(page.find('[data-testid="atlas-autorotate"]').exists()).toBe(false)
    page.unmount()
  })

  it('selects and focuses the ?organ= deep link once the atlas is ready, silently', async () => {
    window.history.replaceState(null, '', '/atlas?organ=liver')
    const page = mountPage()

    expect(lastFakeAtlas().calls).not.toContain('selectOrgan:liver')
    lastFakeAtlas().finishLoading()
    await nextTick()

    expect(lastFakeAtlas().calls).toEqual(
      expect.arrayContaining(['selectOrgan:liver', 'focusOrgan:liver']),
    )
    expect(play).not.toHaveBeenCalled()
    expect(page.get('[data-testid="atlas-organ-card"]').text()).toContain('Liver')
    page.unmount()
  })

  it('switches to the female body for a deep link to a female organ', async () => {
    window.history.replaceState(null, '', '/atlas?organ=uterus')
    const page = mountPage()
    lastFakeAtlas().finishLoading()
    await nextTick()

    const calls = lastFakeAtlas().calls
    expect(calls.indexOf('setSex:female')).toBeGreaterThanOrEqual(0)
    expect(calls.indexOf('setSex:female')).toBeLessThan(calls.indexOf('selectOrgan:uterus'))
    expect(page.get('[data-testid="atlas-organ-card"]').text()).toContain('Uterus')
    page.unmount()
  })

  it('ignores a deep link to an organ that is not in the atlas', async () => {
    window.history.replaceState(null, '', '/atlas?organ=spleen')
    const page = mountPage()
    lastFakeAtlas().finishLoading()
    await nextTick()

    expect(lastFakeAtlas().calls.some((call) => call.startsWith('selectOrgan'))).toBe(false)
    page.unmount()
  })

  it('flags a failed layer and disables the organs that lived only in it', async () => {
    const page = mountPage()
    lastFakeAtlas().finishLoading(['skeleton'])
    await nextTick()

    expect(page.get('[data-testid="atlas-failed-count"]').text()).toContain('1 layer')
    await openTab(page, /^Organs$/)
    const row = organRow(page, 'skull')
    expect(row.text()).toContain('Unavailable')
    expect(row.get('[data-testid="atlas-organ-select"]').attributes('disabled')).toBeDefined()
    expect(
      organRow(page, 'heart').get('[data-testid="atlas-organ-select"]').attributes('disabled'),
    ).toBeUndefined()
    page.unmount()
  })

  it('falls back to an organ list when WebGL is unavailable, linking published organs', async () => {
    fakeAtlasConfig.webglAvailable = false
    const page = mountPage()
    await flushPromises()

    const fallback = page.get('[data-testid="atlas-fallback"]')
    expect(page.find('[data-testid="atlas-stage"]').exists()).toBe(false)
    const hrefs = fallback.findAll('a').map((link) => link.attributes('href'))
    expect(hrefs).toEqual(
      expect.arrayContaining(['/explore/heart', '/explore/lungs', '/explore/liver']),
    )
    expect(hrefs).not.toContain('/explore/skull')
    expect(fallback.text()).toContain('Skull')
    expect(fallback.text()).toContain('Digestive')
    page.unmount()
  })

  it('shows an empty state and builds no atlas when there is no body', () => {
    const page = mountPage([], [], [])

    expect(page.find('[data-testid="atlas-empty"]').exists()).toBe(true)
    expect(fakeAtlases).toHaveLength(0)
    page.unmount()
  })

  it('starts a practice quiz and goes to the session', async () => {
    const fetcher = vi.fn(
      async () => new Response(JSON.stringify({ data: { id: 's-1' } }), { status: 201 }),
    )
    vi.stubGlobal('fetch', fetcher)
    const page = mountPage()
    lastFakeAtlas().selectOrgan('heart')
    await nextTick()

    await page.get('[data-testid="atlas-practice"]').trigger('click')
    await flushPromises()

    expect(fetcher).toHaveBeenCalledOnce()
    expect(visit).toHaveBeenCalledWith('/exams/s-1')
    page.unmount()
  })

  it('translates the practice error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => new Response('{}', { status: 422 })),
    )
    const page = mountPage()
    lastFakeAtlas().selectOrgan('heart')
    await nextTick()

    await page.get('[data-testid="atlas-practice"]').trigger('click')
    await flushPromises()

    expect(page.get('[role="alert"]').text()).toBe(
      'There are not enough questions for this organ yet.',
    )
    page.unmount()
  })

  it('hides the practice quiz when the assessment endpoint 404s', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => new Response('{}', { status: 404 })),
    )
    const page = mountPage()
    lastFakeAtlas().selectOrgan('heart')
    await nextTick()

    await page.get('[data-testid="atlas-practice"]').trigger('click')
    await flushPromises()

    expect(page.find('[data-testid="atlas-practice"]').exists()).toBe(false)
    expect(visit).not.toHaveBeenCalled()
    page.unmount()
  })

  it('renders in Bangla from the atlas catalog', async () => {
    await useLocale('bn')
    const page = mountPage()
    const bn = catalog('bn')

    expect(page.text()).toContain(bn['atlas.title'])
    expect(page.text()).toContain(bn['atlas.systems.heading'])
    expect(page.text()).toContain(bn['atlas.card.empty_title'])
    // Numbers in Bangla digits: all seven organs of the atlas → ৭টি অঙ্গ.
    expect(page.get('[data-testid="atlas-stage"]').text()).toContain('৭টি অঙ্গ')
    await openTab(page, /স্তর/)
    expect(page.get('[data-testid="atlas-layer-nerves"]').text()).toContain('স্নায়ু')
    expect(page.get('[data-testid="atlas-layer-nerves"]').text()).toContain('০.৩ মেগাবাইট')
    page.unmount()
  })

  describe('below the desktop breakpoint', () => {
    beforeEach(() => setViewport(false))

    it('puts the canvas first and the panels in tabs', async () => {
      const page = mountPage()

      const panels = page.get('[data-testid="atlas-mobile-panels"]')
      const stage = page.get('[data-testid="atlas-stage"]')
      expect(
        stage.element.compareDocumentPosition(panels.element) & Node.DOCUMENT_POSITION_FOLLOWING,
      ).toBeTruthy()
      expect(panels.find('[data-testid="atlas-systems"]').exists()).toBe(true)
      expect(panels.findAll('[role="tab"]')).toHaveLength(3)

      await openTab(page, /^Organs$/, panels)
      expect(panels.find('[data-testid="atlas-organs"]').exists()).toBe(true)
      expect(panels.find('input[data-testid="atlas-search"]').exists()).toBe(true)
      page.unmount()
    })

    it('shows the selected organ card between the body and the panels', async () => {
      const page = mountPage()
      expect(page.find('[data-testid="atlas-organ-card"]').exists()).toBe(false)

      lastFakeAtlas().selectOrgan('lungs')
      await nextTick()

      const card = page.get('[data-testid="atlas-organ-card"]')
      expect(card.text()).toContain('Lungs')
      const panels = page.get('[data-testid="atlas-mobile-panels"]')
      expect(
        card.element.compareDocumentPosition(panels.element) & Node.DOCUMENT_POSITION_FOLLOWING,
      ).toBeTruthy()
      page.unmount()
    })

    it('brings the body back into view when an organ is tapped in the list below it', async () => {
      const scrollIntoView = vi.fn()
      const original = HTMLElement.prototype.scrollIntoView
      HTMLElement.prototype.scrollIntoView = scrollIntoView
      try {
        const page = mountPage()
        const panels = page.get('[data-testid="atlas-mobile-panels"]')
        await openTab(page, /^Organs$/, panels)
        await organRow(page, 'lungs').get('[data-testid="atlas-organ-select"]').trigger('click')

        expect(lastFakeAtlas().calls).toContain('selectOrgan:lungs')
        expect(scrollIntoView).toHaveBeenCalledTimes(1)
        expect(scrollIntoView.mock.contexts[0]).toBe(
          page.get('[data-testid="atlas-stage"]').element,
        )
        page.unmount()
      } finally {
        HTMLElement.prototype.scrollIntoView = original
      }
    })
  })
})

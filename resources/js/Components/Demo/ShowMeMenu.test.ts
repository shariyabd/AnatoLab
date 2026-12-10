import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ShowMeMenu from './ShowMeMenu.vue'
import { i18nPageProps } from '@/i18n/testing'

/**
 * Handover 30 phase 5: the Show me menu on Explore.
 */

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

let options: unknown[] = []
let fetchMock: ReturnType<typeof vi.fn>

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  options = [
    { pathwaySlug: 'pulmonary-circulation', title: 'Pulmonary circulation', onStageSteps: 3 },
    { pathwaySlug: 'systemic-circulation', title: 'Systemic circulation', onStageSteps: 5 },
  ]
  fetchMock = vi.fn(async () => new Response(JSON.stringify({ data: options }), { status: 200 }))
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('ShowMeMenu', () => {
  it("lists the organ's pathways and emits the one chosen", async () => {
    const menu = mount(ShowMeMenu, {
      props: { organSlug: 'heart', structureId: null, disabled: false },
    })
    await flushPromises()

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/show-me/options?organ=heart')
    const button = menu.get('[data-show-me-button]')
    expect(button.text()).toBe('Show me')
    expect(button.attributes('aria-expanded')).toBe('false')

    await button.trigger('click')
    expect(button.attributes('aria-expanded')).toBe('true')
    await menu.get('[data-show-me-option="systemic-circulation"]').trigger('click')

    expect(menu.emitted('choose')).toEqual([['systemic-circulation']])
    expect(menu.find('[data-show-me-option]').exists()).toBe(false)
  })

  it('reloads for a selected structure, and hides when there is nothing to show', async () => {
    const menu = mount(ShowMeMenu, {
      props: { organSlug: 'heart', structureId: null, disabled: false },
    })
    await flushPromises()

    options = []
    await menu.setProps({ structureId: '12' })
    await flushPromises()

    expect(fetchMock.mock.calls[1]?.[0]).toBe('/api/v1/show-me/options?organ=heart&structure=12')
    expect(menu.find('[data-show-me-menu]').exists()).toBe(false)
  })

  it('is hidden when the request fails, and disabled on request', async () => {
    fetchMock.mockRejectedValueOnce(new Error('offline'))
    const failed = mount(ShowMeMenu, {
      props: { organSlug: 'heart', structureId: null, disabled: false },
    })
    await flushPromises()
    expect(failed.find('[data-show-me-menu]').exists()).toBe(false)

    const disabled = mount(ShowMeMenu, {
      props: { organSlug: 'heart', structureId: null, disabled: true },
    })
    await flushPromises()
    expect(disabled.get('[data-show-me-button]').attributes('disabled')).toBeDefined()
  })

  it('renders in Bangla', async () => {
    page.props = { ...i18nPageProps('bn') }
    const menu = mount(ShowMeMenu, {
      props: { organSlug: 'heart', structureId: null, disabled: false },
    })
    await flushPromises()
    expect(menu.get('[data-show-me-button]').text()).toBe('দেখান')
  })
})

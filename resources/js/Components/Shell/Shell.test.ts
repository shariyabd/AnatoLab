import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, reactive } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'

const router = vi.hoisted(() => {
  const listeners = new Map<string, Set<() => void>>()

  return {
    visit: vi.fn(),
    post: vi.fn(),
    on: vi.fn((event: string, callback: () => void) => {
      const set = listeners.get(event) ?? new Set()
      set.add(callback)
      listeners.set(event, set)

      return () => set.delete(callback)
    }),
    emit(event: string) {
      for (const callback of listeners.get(event) ?? []) callback()
    },
  }
})

const pageState = vi.hoisted(() => ({ value: null as unknown }))

vi.mock('@inertiajs/vue3', () => ({
  router,
  usePage: () => pageState.value,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    emits: ['click'],
    render(this: {
      href: string
      $slots: { default?: () => unknown }
      $emit: (e: 'click') => void
    }) {
      return h(
        'a',
        {
          href: this.href,
          onClick: (event: Event) => (event.preventDefault(), this.$emit('click')),
        },
        this.$slots.default?.() as never,
      )
    },
  }),
}))

vi.mock('@/lib/sound', () => ({
  playCue: vi.fn(),
  soundEngine: () => ({
    isMuted: () => true,
    setMuted: vi.fn(),
    playCue: vi.fn(),
    onMutedChange: () => () => undefined,
  }),
}))

const NAV = [
  { key: 'dashboard', label: 'Dashboard', href: '/dashboard', icon: 'home' },
  { key: 'explore', label: 'Explore', href: '/explore', icon: 'cube' },
]

function jsonResponse(body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status: 200,
    headers: { 'Content-Type': 'application/json' },
  })
}

beforeEach(() => {
  vi.useFakeTimers()
  pageState.value = reactive({
    url: '/explore',
    component: 'Explore',
    props: {
      auth: {
        user: {
          id: 1,
          name: 'Maya Sen',
          email: 'maya@example.test',
          role: 'student',
          educationLevel: 'undergraduate',
          difficultyPreference: 'beginner',
          xp: 120,
          level: 2,
        },
      },
      navigation: { main: NAV, admin: [] },
      flash: { success: null, error: null },
      csrfToken: 't',
      ...i18nPageProps(),
    },
  })
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
  router.visit.mockClear()
})

describe('CommandPalette', () => {
  async function openPalette() {
    const { default: CommandPalette } = await import('./CommandPalette.vue')
    const wrapper = mount(CommandPalette, {
      attachTo: document.body,
      props: {
        navItems: NAV,
        open: false,
        'onUpdate:open': (value: boolean) => wrapper.setProps({ open: value }),
      },
    })

    await wrapper.setProps({ open: true })
    await nextTick()
    await nextTick()

    return wrapper
  }

  it('opens as a modal combobox with focus in the field and lists destinations', async () => {
    const wrapper = await openPalette()
    const input = document.body.querySelector<HTMLInputElement>('input[role="combobox"]')

    expect(document.activeElement).toBe(input)
    expect(document.body.querySelector('[role="dialog"]')?.getAttribute('aria-modal')).toBe('true')
    expect(document.body.querySelectorAll('[role="option"]')).toHaveLength(NAV.length)

    wrapper.unmount()
  })

  it('searches after a debounce, then opens the active result with Enter', async () => {
    const fetchMock = vi.fn(async () =>
      jsonResponse({
        data: [
          {
            type: 'structure',
            title: 'Left ventricle',
            subtitle: 'Heart',
            href: '/explore/heart?structure=4',
          },
          {
            type: 'lesson',
            title: 'Heart basics',
            subtitle: 'Heart · 8 min',
            href: '/lessons/heart-basics',
          },
        ],
      }),
    )
    vi.stubGlobal('fetch', fetchMock)

    const wrapper = await openPalette()
    const input = document.body.querySelector<HTMLInputElement>(
      'input[role="combobox"]',
    ) as HTMLInputElement

    input.value = 'ventr'
    input.dispatchEvent(new Event('input'))
    await nextTick()
    expect(fetchMock).not.toHaveBeenCalled()

    await vi.advanceTimersByTimeAsync(200)
    await flushPromises()

    expect(fetchMock).toHaveBeenCalledWith('/api/v1/search?q=ventr', expect.any(Object))
    const options = document.body.querySelectorAll('[role="option"]')
    expect(options[0]?.textContent).toContain('Left ventricle')
    expect(input.getAttribute('aria-activedescendant')).toBe(options[0]?.id)

    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown' }))
    await nextTick()
    expect(input.getAttribute('aria-activedescendant')).toBe(options[1]?.id)

    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }))
    await nextTick()

    expect(router.visit).toHaveBeenCalledWith('/lessons/heart-basics')
    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false])

    wrapper.unmount()
  })

  it('closes on Escape', async () => {
    const wrapper = await openPalette()

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await nextTick()

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false])
    wrapper.unmount()
  })
})

describe('MobileNav', () => {
  it('traps focus while open and closes on any Inertia navigation', async () => {
    const { default: MobileNav } = await import('./MobileNav.vue')
    const wrapper = mount(MobileNav, {
      attachTo: document.body,
      props: {
        main: NAV,
        admin: [],
        isActive: (href: string) => href === '/explore',
        open: false,
        'onUpdate:open': (value: boolean) => wrapper.setProps({ open: value }),
      },
    })

    await wrapper.setProps({ open: true })
    await nextTick()
    await nextTick()

    const dialog = document.body.querySelector('#mobile-navigation')
    expect(dialog?.getAttribute('aria-modal')).toBe('true')
    expect(dialog?.contains(document.activeElement)).toBe(true)
    expect(dialog?.querySelector('[aria-current="page"]')?.textContent).toContain('Explore')

    router.emit('start')
    await nextTick()

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false])
    wrapper.unmount()
  })
})

describe('AppLayout', () => {
  it('renders the shell from the shared navigation and opens search with Ctrl+K', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => jsonResponse({ data: [] })),
    )
    const { default: AppLayout } = await import('@/Layouts/AppLayout.vue')
    const wrapper = mount(AppLayout, {
      attachTo: document.body,
      slots: { default: '<h1>Page</h1>' },
      global: { stubs: { FlashMessage: true } },
    })

    expect(wrapper.get('nav[aria-label="Main"]').text()).toContain('Explore')
    expect(wrapper.find('[aria-current="page"]').text()).toContain('Explore')
    expect(wrapper.text()).toContain('MS')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true }))
    await nextTick()
    await nextTick()

    expect(document.body.querySelector('input[role="combobox"]')).not.toBeNull()
    wrapper.unmount()
  })

  it('offers log in and register to a guest, with no search', async () => {
    ;(pageState.value as { props: { auth: { user: unknown } } }).props.auth.user = null
    const { default: AppLayout } = await import('@/Layouts/AppLayout.vue')
    const wrapper = mount(AppLayout, { global: { stubs: { FlashMessage: true } } })

    expect(wrapper.text()).toContain('Log in')
    expect(wrapper.text()).toContain('Register')
    expect(wrapper.find('[aria-label="Search"]').exists()).toBe(false)
    wrapper.unmount()
  })
})

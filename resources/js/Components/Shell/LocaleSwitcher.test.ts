import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, reactive } from 'vue'
import { mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'

interface VisitOptions {
  preserveScroll?: boolean
  preserveState?: boolean
  onSuccess?: (page: { props: { locale: string } }) => void
  onFinish?: () => void
}

const router = vi.hoisted(() => ({
  post: vi.fn((_url: string, _data: unknown, _options?: unknown) => undefined),
  visit: vi.fn(),
  on: vi.fn(() => () => undefined),
}))

const pageState = vi.hoisted(() => ({ value: null as unknown }))

vi.mock('@inertiajs/vue3', () => ({
  router,
  usePage: () => pageState.value,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    setup:
      (props, { slots }) =>
      () =>
        h('a', { href: props.href }, slots.default?.()),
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

const USER = {
  id: 1,
  name: 'Maya Sen',
  email: 'maya@example.test',
  role: 'student' as const,
  educationLevel: 'undergraduate',
  difficultyPreference: 'beginner',
  xp: 1250,
  level: 3,
}

function setLocale(locale: 'en' | 'bn'): void {
  Object.assign((pageState.value as { props: object }).props, i18nPageProps(locale))
}

beforeEach(() => {
  pageState.value = reactive({
    url: '/explore',
    component: 'Explore',
    props: {
      auth: { user: null },
      navigation: { main: [], admin: [] },
      flash: { success: null, error: null },
      csrfToken: 't',
      ...i18nPageProps('en'),
    },
  })
})

afterEach(() => {
  router.post.mockClear()
  document.body.innerHTML = ''
})

describe('LocaleSwitcher', () => {
  it('offers both languages, each in its own script, with the current one pressed', async () => {
    const { default: LocaleSwitcher } = await import('./LocaleSwitcher.vue')
    const wrapper = mount(LocaleSwitcher)

    const group = wrapper.get('[role="group"]')
    expect(group.attributes('aria-label')).toBe('Language')

    const [en, bn] = wrapper.findAll('button')
    expect(en?.text()).toBe('EN')
    expect(en?.attributes('aria-pressed')).toBe('true')
    expect(bn?.text()).toBe('বাংলা')
    expect(bn?.attributes('lang')).toBe('bn')
    expect(bn?.attributes('aria-pressed')).toBe('false')
    expect(bn?.attributes('title')).toBe('Switch to বাংলা')
  })

  it('has a compact form: one button naming the other language, which switches to it', async () => {
    const { default: LocaleSwitcher } = await import('./LocaleSwitcher.vue')
    const wrapper = mount(LocaleSwitcher, { props: { compact: true } })

    expect(wrapper.find('[role="group"]').exists()).toBe(false)
    const button = wrapper.get('button')
    expect(button.text()).toBe('বাংলা')
    expect(button.attributes('lang')).toBe('bn')
    expect(button.attributes('aria-label')).toBe('Switch to বাংলা')

    await button.trigger('click')
    expect(router.post).toHaveBeenCalledWith('/locale', { locale: 'bn' }, expect.any(Object))

    setLocale('bn')
    await nextTick()
    expect(wrapper.get('button').text()).toBe('EN')
    expect(wrapper.get('button').attributes('lang')).toBe('en')
  })

  it('posts the new locale as an Inertia visit that keeps page state, once at a time', async () => {
    const { default: LocaleSwitcher } = await import('./LocaleSwitcher.vue')
    const wrapper = mount(LocaleSwitcher)
    const bn = wrapper.findAll('button')[1]

    await bn?.trigger('click')

    expect(router.post).toHaveBeenCalledTimes(1)
    const [url, data, options] = router.post.mock.calls[0] as [string, unknown, VisitOptions]
    expect(url).toBe('/locale')
    expect(data).toEqual({ locale: 'bn' })
    expect(options).toMatchObject({ preserveScroll: true, preserveState: true })

    // In flight: both buttons are disabled and a second press is ignored.
    await nextTick()
    expect(bn?.attributes('disabled')).toBeDefined()
    expect(wrapper.get('[role="group"]').attributes('aria-busy')).toBe('true')

    // The server's redirect lands: new props, then Inertia's onSuccess and
    // onFinish. The redirect is a same-URL replace, which fires no `navigate`
    // event, so onSuccess is what writes `<html lang>`.
    setLocale('bn')
    document.documentElement.lang = 'en'
    options.onSuccess?.({ props: { locale: 'bn' } })
    expect(document.documentElement.lang).toBe('bn')
    options.onFinish?.()
    await nextTick()

    expect(bn?.attributes('disabled')).toBeUndefined()
    expect(bn?.attributes('aria-pressed')).toBe('true')
    expect(wrapper.get('[role="group"]').attributes('aria-label')).toBe('ভাষা')
  })

  it('does nothing when the current language is pressed', async () => {
    const { default: LocaleSwitcher } = await import('./LocaleSwitcher.vue')
    const wrapper = mount(LocaleSwitcher)

    await wrapper.findAll('button')[0]?.trigger('click')

    expect(router.post).not.toHaveBeenCalled()
  })
})

describe('the shell in Bangla', () => {
  it('renders the guest header, footer and switcher from the bn catalog', async () => {
    setLocale('bn')
    const { default: AppLayout } = await import('@/Layouts/AppLayout.vue')
    const wrapper = mount(AppLayout, { global: { stubs: { FlashMessage: true } } })

    expect(wrapper.text()).toContain('লগ ইন')
    expect(wrapper.text()).toContain('নিবন্ধন')
    expect(wrapper.text()).toContain('স্বীকৃতি ও লাইসেন্স')
    expect(wrapper.get('.skip-link').text()).toBe('মূল বিষয়বস্তুতে যান')
    expect(wrapper.find('[role="group"][aria-label="ভাষা"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('offers the language in the account menu as radio items, with Bangla digits', async () => {
    setLocale('bn')
    const { default: UserMenu } = await import('./UserMenu.vue')
    const wrapper = mount(UserMenu, { attachTo: document.body, props: { user: USER } })

    await wrapper.get('button[aria-haspopup="menu"]').trigger('click')
    await nextTick()

    expect(wrapper.text()).toContain('স্তর ৩ · ১,২৫০ XP')
    const radios = wrapper.findAll('[role="menuitemradio"]')
    expect(radios.map((radio) => radio.attributes('aria-checked'))).toEqual(['false', 'true'])

    await radios[0]?.trigger('click')

    expect(router.post).toHaveBeenCalledWith(
      '/locale',
      { locale: 'en' },
      expect.objectContaining({ preserveState: true }),
    )
    expect(wrapper.find('[role="menu"]').exists()).toBe(false)
    wrapper.unmount()
  })
})

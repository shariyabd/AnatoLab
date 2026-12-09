import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick, reactive } from 'vue'
import { mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'

/**
 * Handover 24, Phase 3: the layout root carries `data-learning-mode` from the
 * shared prop, and mounts the narrator avatar only when one is chosen. A
 * props reload (what the settings PUT triggers) switches it in place.
 */
const pageState = vi.hoisted(() => ({ value: null as unknown }))

vi.mock('@inertiajs/vue3', async () => {
  const { defineComponent, h } = await import('vue')

  return {
    router: { visit: vi.fn(), post: vi.fn(), on: vi.fn(() => () => undefined) },
    usePage: () => pageState.value,
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      setup(props, { slots }) {
        return () => h('a', { href: props.href }, slots.default?.())
      },
    }),
  }
})

vi.mock('@/lib/sound', () => ({
  playCue: vi.fn(),
  soundEngine: () => ({
    isMuted: () => true,
    setMuted: vi.fn(),
    playCue: vi.fn(),
    onMutedChange: () => () => undefined,
  }),
}))

type Page = { props: Record<string, unknown> }

beforeEach(() => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async () => new Response('{"data":{"due":0}}', { status: 200 })),
  )
  pageState.value = reactive({
    url: '/dashboard',
    component: 'Dashboard',
    props: {
      auth: {
        user: {
          id: 1,
          name: 'Maya Sen',
          email: 'maya@example.test',
          role: 'student',
          educationLevel: 'middle_school',
          difficultyPreference: 'beginner',
          xp: 0,
          level: 1,
        },
      },
      navigation: { main: [], admin: [] },
      flash: { success: null, error: null },
      csrfToken: 't',
      learningMode: { mode: 'student', narrator: 'none' },
      ...i18nPageProps(),
    },
  })
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

async function mountLayout() {
  const { default: AppLayout } = await import('@/Layouts/AppLayout.vue')

  return mount(AppLayout, { global: { stubs: { FlashMessage: true } } })
}

describe('AppLayout learning mode', () => {
  it('sets data-learning-mode on the root and shows no narrator by default', async () => {
    const wrapper = await mountLayout()

    expect(wrapper.attributes('data-learning-mode')).toBe('student')
    expect(wrapper.find('[data-testid="narrator-avatar"]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('switches mode and mounts the avatar on a props reload, without remounting', async () => {
    const wrapper = await mountLayout()
    const root = wrapper.element

    ;(pageState.value as Page).props.learningMode = { mode: 'explorer', narrator: 'heart_buddy' }
    await nextTick()

    expect(wrapper.element).toBe(root)
    expect(wrapper.attributes('data-learning-mode')).toBe('explorer')
    const avatar = wrapper.get('[data-testid="narrator-avatar"]')
    expect(avatar.attributes('data-persona')).toBe('heart_buddy')
    expect(avatar.attributes('aria-label')).toBe('Your narrator: Heart Buddy')
    wrapper.unmount()
  })

  it('marks the advanced root', async () => {
    ;(pageState.value as Page).props.learningMode = { mode: 'advanced', narrator: 'none' }
    const wrapper = await mountLayout()

    expect(wrapper.attributes('data-learning-mode')).toMatchInlineSnapshot(`"advanced"`)
    wrapper.unmount()
  })
})

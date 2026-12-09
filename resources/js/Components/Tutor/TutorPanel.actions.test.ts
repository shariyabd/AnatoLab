import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import TutorPanel from './TutorPanel.vue'
import { i18nPageProps } from '@/i18n/testing'

/** Handover 21, phase 5: the panel emits each reply's 3D actions. */

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit: vi.fn() },
}))

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({
    play: vi.fn(),
    muted: { value: false },
    toggleMute: vi.fn(),
    setMuted: vi.fn(),
  }),
}))

let replyActions: unknown[] | undefined
let wrapper: VueWrapper | null = null

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  replyActions = undefined
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  vi.stubGlobal(
    'fetch',
    vi.fn(
      async () =>
        new Response(
          JSON.stringify({
            data: {
              answer: 'An answer.',
              followUpQuestions: [],
              sources: [],
              sourceNote: null,
              conversationId: 1,
              source: 'offline',
              ...(replyActions === undefined ? {} : { actions: replyActions }),
            },
          }),
          { status: 200, headers: { 'Content-Type': 'application/json' } },
        ),
    ),
  )
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
})

async function ask(panel: VueWrapper): Promise<void> {
  await panel.get('input[type="text"]').setValue('Where is it?')
  await panel.get('form').trigger('submit')
  await flushPromises()
}

describe('TutorPanel actions', () => {
  it('emits the actions a reply carries, and again on replay', async () => {
    replyActions = [{ type: 'focus', structureId: '1' }]
    wrapper = mount(TutorPanel, {
      props: { organSlug: 'heart', organName: 'Heart', viewerActions: true },
      attachTo: document.body,
    })

    await ask(wrapper)
    expect(wrapper.emitted('actions')).toEqual([[[{ type: 'focus', structureId: '1' }]]])

    await wrapper.get('[data-tutor-replay]').trigger('click')
    expect(wrapper.emitted('actions')).toHaveLength(2)
  })

  it('emits nothing and shows no chip for a reply without actions', async () => {
    wrapper = mount(TutorPanel, {
      props: { organSlug: 'heart', organName: 'Heart', viewerActions: true },
      attachTo: document.body,
    })

    await ask(wrapper)
    expect(wrapper.emitted('actions')).toBeUndefined()
    expect(wrapper.find('[data-tutor-actions]').exists()).toBe(false)
  })

  it('shows no replay chip where no viewer is listening', async () => {
    replyActions = [{ type: 'focus', structureId: '1' }]
    wrapper = mount(TutorPanel, { props: { organSlug: 'heart' }, attachTo: document.body })

    await ask(wrapper)
    expect(wrapper.find('[data-tutor-replay]').exists()).toBe(false)
  })
})

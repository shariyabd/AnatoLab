import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Join from './Join.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { StudentClassroom } from '@/types/classroom'

/**
 * Join a class (handover 44): posts the typed code, shows the server's
 * generic error, lists the student's classes with the teacher's name only.
 */
const form = vi.hoisted(() => ({
  current: null as null | Record<string, unknown>,
}))
const router = vi.hoisted(() => ({ delete: vi.fn() }))
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', async () => {
  const vue = await import('vue')

  return {
    router,
    usePage: () => page,
    useForm: (initial: Record<string, unknown>) => {
      const state = vue.reactive({
        ...initial,
        errors: {} as Record<string, string>,
        processing: false,
        post: vi.fn(),
        reset: vi.fn(),
      })
      form.current = state

      return state
    },
    Head: defineComponent({ render: () => null }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
  }
})

const CLASS: StudentClassroom = {
  id: '6f1c1f3e-0000-4000-8000-000000000001',
  name: 'Biology 9A',
  teacherName: 'Ms Rahman',
  lessons: [{ slug: 'heart-basics-class', title: 'Heart basics', estimatedMinutes: 10 }],
}

describe('Classes/Join', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
    router.delete.mockReset()
  })

  it('posts the typed code to the join endpoint', async () => {
    const wrapper = mount(Join, { props: { classes: [] } })

    await wrapper.find('input#class-code').setValue('abcd-2345')
    await wrapper.find('form').trigger('submit')

    expect(form.current?.code).toBe('abcd-2345')
    expect(form.current?.post).toHaveBeenCalledWith('/classes/join', expect.any(Object))
  })

  it('shows the server error for a wrong code', async () => {
    const wrapper = mount(Join, { props: { classes: [] } })
    ;(form.current?.errors as Record<string, string>).code =
      'That code did not match a class you can join.'
    await wrapper.vm.$nextTick()

    expect(wrapper.text()).toContain('That code did not match a class you can join.')
  })

  it('lists joined classes with the teacher name and class lessons', () => {
    const wrapper = mount(Join, { props: { classes: [CLASS] } })
    const card = wrapper.find('[data-testid="student-class"]')

    expect(card.text()).toContain('Biology 9A')
    expect(card.text()).toContain('Ms Rahman')
    expect(card.find('a[href="/lessons/heart-basics-class"]').exists()).toBe(true)
  })

  it('shows the empty state when the student has no classes', () => {
    const wrapper = mount(Join, { props: { classes: [] } })

    expect(wrapper.text()).toContain('You have not joined a class yet.')
  })

  it('renders in Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mount(Join, { props: { classes: [] } })

    expect(wrapper.text()).toContain('ক্লাসে যোগ দিন')
  })

  it('confirms before leaving a class', async () => {
    const wrapper = mount(Join, { props: { classes: [CLASS] }, attachTo: document.body })

    await wrapper.find('[data-testid="leave"]').trigger('click')
    const confirm = document.body.querySelector<HTMLButtonElement>('[data-testid="confirm-leave"]')
    expect(confirm).not.toBeNull()
    confirm?.click()

    expect(router.delete).toHaveBeenCalledWith(
      `/classes/${CLASS.id}/membership`,
      expect.any(Object),
    )
    wrapper.unmount()
  })
})

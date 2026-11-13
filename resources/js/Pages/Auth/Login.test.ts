import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, reactive } from 'vue'
import { mount } from '@vue/test-utils'

/**
 * Log in (handover 18, W2-PAGES-A): the showcase demo account is offered, the
 * helper only fills the fields, and validation errors are shown against them.
 */
const formState = vi.hoisted(() => ({ post: vi.fn(), current: null as unknown }))
const pageState = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', async () => {
  const { reactive: makeReactive } = await import('vue')

  return {
    usePage: () => pageState,
    Head: defineComponent({ render: () => null }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
    useForm: (initial: Record<string, unknown>) => {
      const form = makeReactive({
        ...initial,
        errors: {} as Record<string, string>,
        processing: false,
        post: formState.post,
        reset: vi.fn(),
        clearErrors() {
          form.errors = {}
        },
      })
      formState.current = form

      return form
    },
  }
})

import Login from './Login.vue'
import Register from './Register.vue'
import { i18nPageProps } from '@/i18n/testing'

type FakeForm = {
  email: string
  password: string
  errors: Record<string, string>
}

beforeEach(() => {
  formState.post.mockReset()
  pageState.props = { ...i18nPageProps() }
})

describe('Login', () => {
  it('shows the demo credentials for this showcase build', () => {
    const wrapper = mount(Login)
    const hint = wrapper.find('[data-testid="demo-credentials"]')

    expect(hint.text()).toContain('student@anatolab.test')
    expect(hint.text()).toContain('password')
  })

  it('fills the demo account without submitting it', async () => {
    const wrapper = mount(Login)

    const demo = wrapper.findAll('button').find((b) => b.text().includes('Use the demo account'))
    await demo!.trigger('click')

    const form = formState.current as FakeForm
    expect(form.email).toBe('student@anatolab.test')
    expect(form.password).toBe('password')
    expect(formState.post).not.toHaveBeenCalled()
  })

  it('posts to /login from a primary submit button', async () => {
    const wrapper = mount(Login)

    const submit = wrapper.find('button[type="submit"]')
    expect(submit.text()).toContain('Log in')
    // Primary = accent-strong under the on-accent ink (AA), never white on accent.
    expect(submit.classes().join(' ')).toContain('bg-[var(--color-accent-strong)]')

    await wrapper.find('form').trigger('submit')
    expect(formState.post).toHaveBeenCalledWith('/login', expect.any(Object))
  })

  it('styles validation errors on the field and announces them', async () => {
    const wrapper = mount(Login)
    const form = formState.current as FakeForm
    form.errors = reactive({ email: 'These credentials do not match our records.' })
    await wrapper.vm.$nextTick()

    const email = wrapper.find('input#email')
    expect(email.attributes('aria-invalid')).toBe('true')
    expect(wrapper.find('#email-error').text()).toContain('do not match')
    expect(wrapper.find('[role="alert"]').exists()).toBe(true)
  })

  it('speaks Bangla when the page locale is bn', () => {
    pageState.props = { ...i18nPageProps('bn') }
    const wrapper = mount(Login)
    const text = wrapper.text()

    expect(text).toContain('আবার স্বাগতম')
    expect(text).toContain('ডেমো অ্যাকাউন্ট ব্যবহার করুন')
    expect(wrapper.find('button[type="submit"]').text()).toBe('লগ ইন')
    expect(wrapper.find('label[for="email"]').text()).toContain('ইমেইল')
    expect(text).not.toMatch(/auth\.[a-z_.]+/)
  })
})

describe('Register', () => {
  const props = {
    educationLevels: [{ value: 'high_school', label: 'মাধ্যমিক' }],
    difficultyPreferences: [{ value: 'beginner', label: 'প্রাথমিক' }],
  }

  it('labels every field and states the password minimum in the locale', () => {
    pageState.props = { ...i18nPageProps('bn') }
    const wrapper = mount(Register, { props })
    const text = wrapper.text()

    expect(text).toContain('আপনার অ্যাকাউন্ট খুলুন')
    expect(text).toContain('কমপক্ষে ১০টি অক্ষর।')
    expect(text).toContain('শিক্ষার স্তর')
    expect(text).not.toMatch(/auth\.[a-z_.]+/)
  })

  it('posts to /register in English too', async () => {
    const wrapper = mount(Register, { props })

    expect(wrapper.text()).toContain('At least 10 characters.')
    await wrapper.find('form').trigger('submit')
    expect(formState.post).toHaveBeenCalledWith('/register', expect.any(Object))
  })
})

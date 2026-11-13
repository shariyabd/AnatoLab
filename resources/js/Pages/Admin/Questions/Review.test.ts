import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Review from './Review.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { AdminQuestion, Paginated } from '@/types/admin'

/**
 * The AI review queue (handover 18, W2-PAGES-A): generated questions are
 * badged, the student they were written for is named, and approving posts to
 * the one route that publishes.
 */
const router = vi.hoisted(() => ({ post: vi.fn(), patch: vi.fn() }))
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  router,
  usePage: () => page,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
}))

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))

type ReviewQuestion = AdminQuestion & { generatedFor?: { id: string; name: string } | null }

function page_(data: ReviewQuestion[]): Paginated<ReviewQuestion> {
  return {
    data,
    links: { first: null, last: null, prev: null, next: null },
    meta: {
      current_page: 1,
      from: data.length > 0 ? 1 : null,
      to: data.length > 0 ? data.length : null,
      last_page: 1,
      per_page: 25,
      total: data.length,
    },
  }
}

const QUESTION: ReviewQuestion = {
  id: '42',
  type: 'mcq',
  typeLabel: 'Multiple choice',
  question: 'Which chamber pumps blood to the body?',
  difficulty: 2,
  status: 'review',
  statusLabel: 'In review',
  generatedByAi: true,
  generatedFor: { id: '7', name: 'Ada Student' },
  explanation: 'The left ventricle pumps into the aorta.',
  organ: { id: '3', slug: 'heart', name: 'Heart' },
  updatedAt: null,
  options: [
    { id: 'o1', label: 'Left ventricle', value: 'a', isCorrect: true },
    { id: 'o2', label: 'Right atrium', value: 'b', isCorrect: false },
  ],
}

describe('Admin review queue', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
  })

  it('badges AI-generated questions and names who they were generated for', () => {
    const wrapper = mount(Review, { props: { questions: page_([QUESTION]) } })

    expect(wrapper.text()).toContain('AI-generated')
    expect(wrapper.find('[data-testid="generated-for"]').text()).toContain('Ada Student')
  })

  it('omits the generated-for badge when nobody is recorded', () => {
    const wrapper = mount(Review, {
      props: { questions: page_([{ ...QUESTION, generatedFor: null }]) },
    })

    expect(wrapper.find('[data-testid="generated-for"]').exists()).toBe(false)
  })

  it('approves through the publish route with a primary button', async () => {
    const wrapper = mount(Review, { props: { questions: page_([QUESTION]) } })

    const approve = wrapper.findAll('button').find((b) => b.text().includes('Approve'))!
    expect(approve.classes().join(' ')).toContain('bg-[var(--color-accent-strong)]')

    await approve.trigger('click')
    expect(router.post).toHaveBeenCalledWith('/admin/questions/42/publish', {}, expect.any(Object))
  })

  it('shows a friendly empty state when nothing is waiting', () => {
    const wrapper = mount(Review, { props: { questions: page_([]) } })

    expect(wrapper.text()).toContain('Nothing is waiting for review')
  })

  it('speaks Bangla, with Bangla digits, when the locale is bn', () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mount(Review, {
      props: { questions: page_([QUESTION, { ...QUESTION, id: '43' }]) },
    })

    expect(wrapper.text()).toContain('অনুমোদন করে প্রকাশ করুন')
    expect(wrapper.text()).toContain('২টি অপেক্ষায়')
    expect(wrapper.text()).toContain('কাঠিন্য ২')
    expect(wrapper.text()).not.toContain('Approve and publish')
  })
})

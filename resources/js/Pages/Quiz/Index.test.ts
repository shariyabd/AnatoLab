import { afterEach, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Index from './Index.vue'
import { setTestLocale } from '@/Components/Lessons/testing/i18nPage'
import type { QuizCard } from '@/types/quiz'

/** The quiz picker (handover 18): thumbnails, counts, your best, and the exam hand-off. */

vi.mock('@inertiajs/vue3', async () => ({
  usePage: (await import('@/Components/Lessons/testing/i18nPage')).useTestPage,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, default: '' } },
    setup:
      (props, { slots }) =>
      () =>
        h('a', { href: props.href }, slots.default?.()),
  }),
}))

const HEART: QuizCard = {
  id: '1',
  slug: 'heart',
  name: 'Heart',
  scientificName: 'Cor',
  description: null,
  accentColor: '#e3705a',
  thumbnailUrl: '/images/organs/heart.webp',
  questionCount: 15,
}

const LUNGS: QuizCard = { ...HEART, id: '2', slug: 'lungs', name: 'Lungs', thumbnailUrl: null }

it('shows each organ with its question count and links to practise or take it as an exam', () => {
  const page = mount(Index, { props: { quizzes: [HEART, LUNGS], stats: {} } })

  expect(page.text()).toContain('15 questions')
  expect(page.find('img[src="/images/organs/heart.webp"]').exists()).toBe(true)
  expect(page.find('a[href="/quizzes/heart"]').exists()).toBe(true)
  expect(page.find('a[href="/exams?scope=organ&slug=heart&mode=exam"]').text()).toContain(
    'Take as exam',
  )
})

it('shows the student\'s best where there is one, and "not tried" where there is not', () => {
  const page = mount(Index, {
    props: {
      quizzes: [HEART, LUNGS],
      stats: {
        heart: { answered: 8, correct: 6, accuracy: 75, bestExamPercent: 80, bestAccuracy: 80 },
      },
    },
  })

  expect(page.find('[aria-label="Your best on Heart"]').attributes('aria-valuenow')).toBe('80')
  expect(page.text()).toContain('6 of 8 answers correct')
  expect(page.text()).toContain('best exam 80%')
  expect(page.text()).toContain('not tried')
})

it('accepts the empty stats list PHP serialises for a new student', () => {
  const page = mount(Index, { props: { quizzes: [HEART], stats: [] } })

  expect(page.text()).toContain('not tried')
})

it('has an empty state', () => {
  const page = mount(Index, { props: { quizzes: [] } })

  expect(page.text()).toContain('No quizzes yet')
})

afterEach(() => setTestLocale('en'))

it('reads in Bangla, with Bangla digits in every count and percentage', () => {
  setTestLocale('bn')
  const page = mount(Index, {
    props: {
      quizzes: [HEART, LUNGS],
      stats: {
        heart: { answered: 8, correct: 6, accuracy: 75, bestExamPercent: 80, bestAccuracy: 80 },
      },
    },
  })

  expect(page.text()).toContain('১৫টি প্রশ্ন')
  expect(page.text()).toContain('২টি অঙ্গ')
  expect(page.text()).toContain('৮টি উত্তরের মধ্যে ৬টি সঠিক')
  expect(page.text()).toContain('পরীক্ষায় সেরা ৮০%')
  expect(page.text()).toContain('চেষ্টা করা হয়নি')
  expect(page.text()).toContain('অনুশীলন করুন')
  expect(page.text()).not.toMatch(/[0-9]/)
})

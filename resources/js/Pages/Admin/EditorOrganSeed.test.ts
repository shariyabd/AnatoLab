import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import LessonEdit from './Lessons/Edit.vue'
import MissionEdit from './Missions/Edit.vue'
import QuestionEdit from './Questions/Edit.vue'
import type { AdminLesson, AdminMission, AdminQuestion, OrganOption } from '@/types/admin'

/**
 * The three content editors seed their organ picker from the record being
 * edited. They used to seed `organ_id: ''` unconditionally, so every edit
 * failed validation until the admin re-picked an organ the record already had.
 */
const forms = vi.hoisted(() => [] as Record<string, unknown>[])

vi.mock('@inertiajs/vue3', async () => {
  const { reactive: r } = await import('vue')
  const { i18nPageProps } = await import('@/i18n/testing')
  const page = { props: { errors: {}, ...i18nPageProps() } }

  return {
    router: { post: vi.fn(), patch: vi.fn(), delete: vi.fn() },
    usePage: () => page,
    useForm: (data: Record<string, unknown>) => {
      const form = r({
        ...structuredClone(data),
        errors: {},
        processing: false,
        isDirty: false,
        post: vi.fn(),
        put: vi.fn(),
        transform: vi.fn(),
      })
      forms.push(form)

      return form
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

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))

const ORGANS: OrganOption[] = [
  { id: '1', name: 'Brain' },
  { id: '3', name: 'Heart' },
]

const HEART = { id: '3', slug: 'heart', name: 'Heart' }

const MCQ = [{ value: 'mcq', label: 'Multiple choice' }]
const DRAFT = [{ value: 'draft', label: 'Draft' }]

const QUESTION: AdminQuestion = {
  id: '42',
  type: 'mcq',
  typeLabel: 'Multiple choice',
  question: 'Which chamber pumps blood to the body?',
  difficulty: 2,
  status: 'draft',
  statusLabel: 'Draft',
  generatedByAi: false,
  explanation: null,
  organ: HEART,
  updatedAt: null,
  options: [],
}

const LESSON: AdminLesson = {
  id: '9',
  slug: 'heart-tour',
  title: 'Heart tour',
  description: null,
  objective: 'Know the chambers',
  difficulty: 'beginner',
  estimatedMinutes: 10,
  status: 'draft',
  statusLabel: 'Draft',
  content: { steps: [] },
  stepCount: 0,
  organ: { ...HEART, status: 'published' },
  updatedAt: null,
}

const MISSION: AdminMission = {
  id: '5',
  slug: 'blood-flow',
  title: 'Blood flow',
  description: null,
  type: 'trace_pathway',
  difficulty: 2,
  status: 'draft',
  statusLabel: 'Draft',
  stepCount: 0,
  organ: HEART,
  updatedAt: null,
  configuration: { steps: [] },
}

function lastForm(): Record<string, unknown> {
  return forms[forms.length - 1]!
}

const global = { stubs: { teleport: true } }

describe('admin editors seed the organ being edited', () => {
  it('question editor selects the question’s organ', () => {
    mount(QuestionEdit, {
      props: {
        question: QUESTION,
        options: { organs: ORGANS, types: MCQ, statuses: DRAFT },
      },
      global,
    })

    expect(lastForm().organ_id).toBe('3')
  })

  it('lesson editor selects the lesson’s organ', () => {
    mount(LessonEdit, {
      props: {
        lesson: LESSON,
        options: {
          organs: ORGANS,
          difficulties: [{ value: 'beginner', label: 'Beginner' }],
          stepTypes: [{ value: 'explanation', label: 'Explanation' }],
          statuses: ['draft'],
        },
      },
      global,
    })

    expect(lastForm().organ_id).toBe('3')
  })

  it('mission editor selects the mission’s organ', () => {
    mount(MissionEdit, {
      props: {
        mission: MISSION,
        options: {
          organs: ORGANS,
          types: [{ value: 'trace_pathway', label: 'Trace the pathway' }],
          statuses: ['draft'],
        },
      },
      global,
    })

    expect(lastForm().organ_id).toBe('3')
  })

  it('a new record still starts with no organ chosen', () => {
    mount(QuestionEdit, {
      props: { question: null, options: { organs: ORGANS, types: MCQ, statuses: DRAFT } },
      global,
    })

    expect(lastForm().organ_id).toBeNull()
  })
})

describe('question editor publication controls', () => {
  it('offers Publish and Delete on an existing draft', () => {
    const wrapper = mount(QuestionEdit, {
      props: {
        question: QUESTION,
        options: { organs: ORGANS, types: MCQ, statuses: DRAFT },
      },
      global,
    })

    const labels = wrapper.findAll('button').map((b) => b.text())
    expect(labels.some((t) => t.includes('Publish'))).toBe(true)
    expect(labels.some((t) => t.includes('Delete'))).toBe(true)
    expect(wrapper.find('[data-testid="question-publication"]').text()).toContain('Draft')
  })

  it('shows neither on a new question', () => {
    const wrapper = mount(QuestionEdit, {
      props: { question: null, options: { organs: ORGANS, types: MCQ, statuses: DRAFT } },
      global,
    })

    expect(wrapper.find('[data-testid="question-publication"]').exists()).toBe(false)
    expect(wrapper.findAll('button').some((b) => b.text().includes('Delete'))).toBe(false)
  })
})

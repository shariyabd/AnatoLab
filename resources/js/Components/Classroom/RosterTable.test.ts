import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import RosterTable from './RosterTable.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { RosterEntry } from '@/types/classroom'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

const ROSTER: RosterEntry[] = [
  {
    userId: 7,
    displayName: 'Ada Student',
    role: 'student',
    joinedAt: '2026-12-01T10:00:00+00:00',
    lastActiveAt: null,
  },
  {
    userId: 8,
    displayName: 'Bo Helper',
    role: 'co_teacher',
    joinedAt: '2026-12-02T10:00:00+00:00',
    lastActiveAt: '2026-12-08T10:00:00+00:00',
  },
]

describe('RosterTable', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
  })

  it('shows one row per member with name, role and activity', () => {
    const wrapper = mount(RosterTable, { props: { roster: ROSTER } })
    const rows = wrapper.findAll('[data-testid="roster-row"]')

    expect(rows).toHaveLength(2)
    expect(rows[0]?.text()).toContain('Ada Student')
    expect(rows[0]?.text()).toContain('Not yet')
    expect(rows[1]?.text()).toContain('Co-teacher')
  })

  it('has no email column', () => {
    const wrapper = mount(RosterTable, { props: { roster: ROSTER } })

    expect(wrapper.text().toLowerCase()).not.toContain('email')
    expect(wrapper.html()).not.toContain('@')
  })

  it('offers removal only when allowed, and emits the entry', async () => {
    expect(
      mount(RosterTable, { props: { roster: ROSTER } })
        .find('button')
        .exists(),
    ).toBe(false)

    const wrapper = mount(RosterTable, { props: { roster: ROSTER, canRemove: true } })
    await wrapper.find('button').trigger('click')

    expect(wrapper.emitted('remove')?.[0]).toEqual([ROSTER[0]])
  })

  it('shows the empty state for a class nobody has joined', () => {
    const wrapper = mount(RosterTable, { props: { roster: [] } })

    expect(wrapper.text()).toContain('No one has joined yet')
  })
})

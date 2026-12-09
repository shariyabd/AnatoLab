import { describe, expect, it, vi } from 'vitest'
import { reactive } from 'vue'
import { useLearningMode } from './useLearningMode'

const page = vi.hoisted(() => ({ value: null as unknown }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page.value,
}))

function setProps(props: Record<string, unknown>): { props: Record<string, unknown> } {
  const state = reactive({ props })
  page.value = state

  return state
}

describe('useLearningMode', () => {
  it('reads the mode and narrator from the shared prop', () => {
    setProps({ learningMode: { mode: 'explorer', narrator: 'heart_buddy' } })
    const { mode, isExplorer, isAdvanced, narrator } = useLearningMode()

    expect(mode.value).toBe('explorer')
    expect(isExplorer.value).toBe(true)
    expect(isAdvanced.value).toBe(false)
    expect(narrator.value).toBe('heart_buddy')
  })

  it('flags advanced', () => {
    setProps({ learningMode: { mode: 'advanced', narrator: 'none' } })
    const { isAdvanced, isExplorer } = useLearningMode()

    expect(isAdvanced.value).toBe(true)
    expect(isExplorer.value).toBe(false)
  })

  it('falls back to student and no narrator when the prop is missing or unknown', () => {
    setProps({})
    expect(useLearningMode().mode.value).toBe('student')
    expect(useLearningMode().narrator.value).toBe('none')

    setProps({ learningMode: { mode: 'wizard', narrator: 'pirate' } })
    expect(useLearningMode().mode.value).toBe('student')
    expect(useLearningMode().narrator.value).toBe('none')
  })

  it('follows a props reload without remounting', () => {
    const state = setProps({ learningMode: { mode: 'student', narrator: 'none' } })
    const { mode } = useLearningMode()
    expect(mode.value).toBe('student')

    state.props.learningMode = { mode: 'advanced', narrator: 'professor' }
    expect(mode.value).toBe('advanced')
  })
})

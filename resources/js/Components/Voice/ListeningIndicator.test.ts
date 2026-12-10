import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ListeningIndicator from './ListeningIndicator.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))
vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
})

function heights(wrapper: ReturnType<typeof mount>): string[] {
  return wrapper
    .findAll('[data-bars] > span')
    .map((bar) => (bar.element as HTMLElement).style.height)
}

describe('ListeningIndicator', () => {
  it('renders nothing while idle outside a conversation', () => {
    expect(mount(ListeningIndicator).find('[data-listening-indicator]').exists()).toBe(false)
  })

  it('announces each state', async () => {
    const indicator = mount(ListeningIndicator, { props: { state: 'listening' } })
    const status = () => indicator.get('[role="status"]').text()

    expect(status()).toBe('Listening…')
    await indicator.setProps({ state: 'thinking' })
    expect(status()).toBe('Thinking…')
    await indicator.setProps({ state: 'speaking' })
    expect(status()).toBe('Speaking…')
  })

  it('stays visible between turns of a conversation', () => {
    const indicator = mount(ListeningIndicator, { props: { state: 'idle', conversation: true } })

    expect(indicator.get('[role="status"]').text()).toBe('Voice conversation on')
  })

  it('moves its bars with the microphone level', async () => {
    const indicator = mount(ListeningIndicator, { props: { state: 'listening', level: 0 } })
    const quiet = heights(indicator)

    await indicator.setProps({ level: 0.25 })

    expect(heights(indicator)).not.toEqual(quiet)
  })

  it('is static under reduced motion', async () => {
    const indicator = mount(ListeningIndicator, {
      props: { state: 'listening', level: 0, reducedMotion: true },
    })
    const still = heights(indicator)

    await indicator.setProps({ level: 0.5 })
    expect(heights(indicator)).toEqual(still)

    await indicator.setProps({ state: 'speaking' })
    expect(indicator.find('.animate-pulse').exists()).toBe(false)
    expect(indicator.get('[data-listening-indicator]').attributes('data-reduced-motion')).toBe(
      'true',
    )
  })

  it('pulses while speaking when motion is allowed', () => {
    const indicator = mount(ListeningIndicator, { props: { state: 'speaking' } })

    expect(indicator.find('.animate-pulse').exists()).toBe(true)
  })

  it('speaks Bangla', () => {
    page.props = { ...i18nPageProps('bn') }

    expect(mount(ListeningIndicator, { props: { state: 'listening' } }).text()).toContain('শুনছি…')
  })
})

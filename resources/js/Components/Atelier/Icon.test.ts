import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import Icon from './Icon.vue'
import { ICON_NAMES, ICON_PATHS } from './iconPaths'

/**
 * Handover 18 (C7): the icon set is widened up front so wave-2 lanes never
 * edit it. These tests are the list those lanes code against — a name dropped
 * from here breaks a page that is not in this lane.
 */
const HANDOVER_15_NAMES = [
  'home',
  'cube',
  'book',
  'target',
  'route',
  'activity',
  'settings',
  'zoom-in',
  'zoom-out',
  'slice',
  'grid',
  'focus',
  'reset',
  'rotate',
  'move',
  'ruler',
  'weight',
  'pulse',
  'tissue',
  'stethoscope',
  'spark',
  'close',
  'arrow',
  'search',
]

const REQUIRED_NAMES = [
  'rotate', 'zoom-in', 'zoom-out', 'move', 'crosshair', 'target', 'layers', 'tag', 'eye',
  'eye-off', 'scissors', 'slice', 'grid', 'reset', 'maximize', 'minimize', 'play', 'pause',
  'volume', 'volume-off', 'mic', 'mic-off', 'send', 'sparkles', 'bot', 'brain', 'heart',
  'lungs', 'clock', 'timer', 'ruler', 'weight', 'map-pin', 'droplet', 'activity', 'zap', 'info',
  'lightbulb', 'alert', 'shield', 'shield-check', 'camera', 'camera-off', 'flag', 'check',
  'check-circle', 'x', 'x-circle', 'chevron-left', 'chevron-right', 'chevron-up',
  'chevron-down', 'arrow-right', 'arrow-left', 'search', 'command', 'menu', 'user', 'users',
  'trophy', 'award', 'medal', 'star', 'flame', 'calendar', 'chart', 'bar-chart', 'trending-up',
  'book', 'book-open', 'graduation-cap', 'layers-3', 'cards', 'repeat', 'shuffle', 'filter',
  'download', 'share', 'printer', 'external-link', 'lock', 'unlock', 'settings', 'logout',
  'home', 'cube', 'route', 'body', 'bookmark', 'plus', 'minus', 'sun', 'list',
] // prettier-ignore

/** Path commands and numbers only — anything else is a typo in the data. */
const PATH_DATA = /^M[\d\s.,MmLlHhVvCcSsQqTtAaZz-]+$/

describe('Atelier icon set', () => {
  it.each([...new Set([...REQUIRED_NAMES, ...HANDOVER_15_NAMES])])('defines "%s"', (name) => {
    expect(ICON_PATHS[name]?.length ?? 0).toBeGreaterThan(0)
  })

  it('draws every icon with well-formed path data', () => {
    for (const name of ICON_NAMES) {
      for (const d of ICON_PATHS[name] ?? []) {
        expect(d, `${name}: ${d}`).toMatch(PATH_DATA)
        expect(d, `${name} produced NaN`).not.toContain('NaN')
      }
    }
  })

  it('lists names sorted and unique', () => {
    expect([...ICON_NAMES]).toEqual([...new Set(ICON_NAMES)].sort())
  })

  it('renders one path per stroke and hides a decorative icon from assistive tech', () => {
    const wrapper = mount(Icon, { props: { name: 'shield-check' } })

    expect(wrapper.findAll('path')).toHaveLength(ICON_PATHS['shield-check']?.length ?? 0)
    expect(wrapper.attributes('aria-hidden')).toBe('true')
    expect(wrapper.attributes('role')).toBeUndefined()
  })

  it('names an icon that is the only label of its control', () => {
    const wrapper = mount(Icon, { props: { name: 'menu', title: 'Open menu' } })

    expect(wrapper.attributes('role')).toBe('img')
    expect(wrapper.attributes('aria-label')).toBe('Open menu')
    expect(wrapper.attributes('aria-hidden')).toBeUndefined()
  })

  it('renders an unknown name as an empty glyph rather than throwing', () => {
    const wrapper = mount(Icon, { props: { name: 'no-such-icon' } })

    expect(wrapper.findAll('path')).toHaveLength(0)
  })
})

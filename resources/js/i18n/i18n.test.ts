import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, reactive } from 'vue'
import { mount } from '@vue/test-utils'
import {
  formatDate,
  formatNumber,
  interpolate,
  selectPlural,
  syncDocumentLocale,
  translate,
  useI18n,
} from '@/i18n'
import { catalog, i18nPageProps, ownStrings } from '@/i18n/testing'

const pageState = vi.hoisted(() => ({ value: null as unknown }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => pageState.value,
}))

const MESSAGES = {
  'demo.hello': 'Hello, {name}',
  'demo.results': '{count} result|{count} results',
  'demo.plain': 'Plain',
}

describe('translate', () => {
  it('interpolates params and leaves unknown placeholders visible', () => {
    expect(translate(MESSAGES, 'en', 'demo.hello', { name: 'Maya' })).toBe('Hello, Maya')
    expect(translate(MESSAGES, 'en', 'demo.hello')).toBe('Hello, {name}')
    expect(interpolate('{a} and {b}', { a: 'x' }, 'en')).toBe('x and {b}')
  })

  it('returns the key itself when no catalog has it', () => {
    expect(translate(MESSAGES, 'en', 'demo.missing')).toBe('demo.missing')
  })

  it('picks one|other by count, per locale plural rules', () => {
    expect(translate(MESSAGES, 'en', 'demo.results', { count: 1 })).toBe('1 result')
    expect(translate(MESSAGES, 'en', 'demo.results', { count: 0 })).toBe('0 results')
    expect(translate(MESSAGES, 'en', 'demo.results', { count: 12 })).toBe('12 results')
    expect(selectPlural('one|other', 1, 'bn')).toBe('one')
    expect(selectPlural('single form', 5, 'en')).toBe('single form')
  })

  it('formats numeric params with Bangla digits under bn', () => {
    expect(translate({ k: '{count}টি ফলাফল|{count}টি ফলাফল' }, 'bn', 'k', { count: 12 })).toBe(
      '১২টি ফলাফল',
    )
    expect(formatNumber('bn', 1234)).toBe('১,২৩৪')
    expect(formatNumber('en', 1234.5)).toBe('1,234.5')
  })

  it('formats dates for the locale and passes an invalid one through', () => {
    const date = new Date(Date.UTC(2026, 8, 26, 12))

    expect(formatDate('en', date, { dateStyle: 'long', timeZone: 'UTC' })).toBe('26 September 2026')
    expect(formatDate('bn', date, { dateStyle: 'long', timeZone: 'UTC' })).toContain('২০২৬')
    expect(formatDate('en', 'not a date')).toBe('not a date')
  })
})

describe('useI18n', () => {
  afterEach(() => {
    pageState.value = null
  })

  function mountProbe() {
    let api: ReturnType<typeof useI18n> | null = null
    const wrapper = mount(
      defineComponent({
        setup() {
          api = useI18n()
          const i18n = api

          return () => h('p', `${i18n.t('shell.nav.explore')} ${i18n.n(42)}`)
        },
      }),
    )

    return { wrapper, api: api as unknown as ReturnType<typeof useI18n> }
  }

  it('reads the shared props and re-renders when the locale switches', async () => {
    pageState.value = reactive({ props: i18nPageProps('en') })
    const { wrapper, api } = mountProbe()

    expect(wrapper.text()).toBe('Explore 42')
    expect(api.locale.value).toBe('en')
    expect(api.intlLocale.value).toBe('en-GB')
    expect(api.dir.value).toBe('ltr')

    Object.assign((pageState.value as { props: object }).props, i18nPageProps('bn'))
    await nextTick()

    expect(wrapper.text()).toBe('অন্বেষণ ৪২')
    expect(api.locale.value).toBe('bn')
    expect(api.intlLocale.value).toBe('bn-BD')
    expect(api.d(new Date(Date.UTC(2026, 0, 5)), { year: 'numeric', timeZone: 'UTC' })).toBe('২০২৬')
  })

  it('falls back to English and to keys when the shared props are absent', () => {
    pageState.value = { props: {} }
    const { wrapper, api } = mountProbe()

    expect(wrapper.text()).toBe('shell.nav.explore 42')
    expect(api.locale.value).toBe('en')
    expect(api.locales.value.map((option) => option.code)).toEqual(['en', 'bn'])
  })
})

describe('catalog', () => {
  it('lays Bangla over English so an untranslated key still reads', () => {
    const bn = catalog('bn')
    const en = catalog('en')

    expect(bn['shell.log_in']).toBe('লগ ইন')
    // A key lookup, not arrayContaining: that matcher is quadratic and timed
    // out once the catalog grew past a few thousand keys.
    expect(Object.keys(en).filter((key) => !(key in bn))).toEqual([])
  })

  it('has a Bangla string for every shell key', () => {
    const shellKeys = (locale: 'en' | 'bn') =>
      Object.keys(ownStrings(locale))
        .filter((key) => key.startsWith('shell.'))
        .sort()

    // A string the translators kept verbatim is fine (Esc, AnatoLab); a key
    // missing from Bangla would silently fall back to English in the shell.
    expect(shellKeys('bn')).toEqual(shellKeys('en'))
  })
})

describe('syncDocumentLocale', () => {
  it('writes <html lang> and ignores junk', () => {
    syncDocumentLocale('bn')
    expect(document.documentElement.lang).toBe('bn')

    syncDocumentLocale(undefined)
    expect(document.documentElement.lang).toBe('bn')

    syncDocumentLocale('en')
    expect(document.documentElement.lang).toBe('en')
  })
})

import { describe, expect, it } from 'vitest'
import {
  LIVING_EVENT_KEYS,
  PhysiologyModel,
  SCENARIO_KEYS,
  SCENARIOS,
  type LivingEvent,
} from '@/anatomy/living'
import { translate } from '@/i18n'
import { catalog, ownStrings } from '@/i18n/testing'
import { ICON_PATHS } from '@/Components/Atelier/iconPaths'
import {
  CHANNEL_STYLE,
  SCENARIO_ORDER,
  TOURS,
  bladderState,
  eventText,
  glucoseBand,
  linkForEvent,
  localName,
  localiseOrgans,
  nowText,
  organName,
  tourStepKey,
  type Translate,
} from './livingText'
import { restingVitals } from './testing/fakeLivingViewer'
import type { LivingEventChannel, LivingOrgan } from '@/types/living'

/**
 * Every i18n key the Living Body library emits must read as a finished
 * sentence in English and Bangla — through the same `eventText` the feed
 * uses, with the params the model really sends.
 */

const LOCALES = ['en', 'bn'] as const

function translator(locale: 'en' | 'bn'): Translate {
  const messages = catalog(locale)
  return (key, params) => translate(messages, locale, key, params)
}

/** Runs the model through every scenario long enough for every kind of event. */
function emittedEvents(): LivingEvent[] {
  const events: LivingEvent[] = []
  for (const scenario of SCENARIO_KEYS) {
    const model = new PhysiologyModel({ scenario: 'rest', bladderVolume: 100 })
    model.setScenario(scenario)
    // ~8 simulated minutes of heart and lungs = 4 h of metabolic time: a whole meal.
    for (let i = 0; i < 480; i++) {
      model.step(1)
      events.push(...model.drainEvents())
    }
    model.emptyBladder()
    events.push(...model.drainEvents())
  }
  return events
}

const EVENTS = emittedEvents()
const NO_ORGANS = new Map<string, Pick<LivingOrgan, 'name'>>()

describe('Living Body event catalog', () => {
  it('has every documented event key in both English and Bangla, with the documented placeholders', () => {
    for (const locale of LOCALES) {
      const own = ownStrings(locale)
      for (const [key, params] of Object.entries(LIVING_EVENT_KEYS)) {
        const text = own[key]
        expect(text, `${locale}: ${key}`).toBeTypeOf('string')
        const placeholders = [...(text ?? '').matchAll(/\{(\w+)\}/g)].map((m) => m[1]).sort()
        expect([...new Set(placeholders)], `${locale}: ${key}`).toEqual([...params].sort())
      }
    }
  })

  it('the model really emits every documented key (so the check above is not vacuous)', () => {
    const seen = new Set(EVENTS.map((event) => event.key))
    for (const key of Object.keys(LIVING_EVENT_KEYS)) expect(seen, key).toContain(key)
  })

  it.each(LOCALES)('turns every emitted event into a finished %s sentence', (locale) => {
    const t = translator(locale)
    for (const event of EVENTS) {
      const text = eventText(event, NO_ORGANS, t, locale)
      expect(text, event.key).not.toBe(event.key)
      expect(text, `${event.key}: ${text}`).not.toMatch(/\{\w+\}/)
      // Organ slugs are names now, never "urinary-bladder".
      expect(text, text).not.toMatch(/\b[a-z]+-[a-z]+\b(?![^(]*\))/)
      if (locale === 'bn') expect(text, text).not.toMatch(/[0-9]/)
    }
  })

  it('names every organ an event mentions, in both languages', () => {
    const slugs = new Set<string>()
    for (const event of EVENTS) {
      if (event.organ !== undefined) slugs.add(event.organ)
      if (event.target !== undefined) slugs.add(event.target)
    }
    for (const locale of LOCALES) {
      const own = ownStrings(locale)
      for (const slug of slugs)
        expect(own[`living.organ_names.${slug}`], `${locale}: ${slug}`).toBeDefined()
    }
  })

  it('prefers the server’s translated organ name, lower-cased mid-sentence in English only', () => {
    const organs = new Map([
      ['pancreas', { name: 'Pancreas' }],
      ['liver', { name: 'Liver' }],
    ])
    const event = {
      key: 'living.event.insulinReleased',
      params: { organ: 'pancreas', target: 'liver', glucose: 142 },
    }
    expect(eventText(event, organs, translator('en'), 'en')).toBe(
      'Your pancreas released insulin, telling your liver to store glucose (blood glucose 142 mg/dL).',
    )
    const bnOrgans = new Map([
      ['pancreas', { name: 'অগ্ন্যাশয়' }],
      ['liver', { name: 'যকৃৎ' }],
    ])
    expect(eventText(event, bnOrgans, translator('bn'), 'bn')).toBe(
      'অগ্ন্যাশয় ইনসুলিন নিঃসরণ করল; এই সংকেত পেয়ে যকৃৎ গ্লুকোজ জমিয়ে রাখবে (রক্তে গ্লুকোজ ১৪২ mg/dL)।',
    )
  })

  it('lower-cases title-cased organ names mid-sentence in English', () => {
    const organs = new Map([['adrenal-glands', { name: 'Adrenal Glands' }]])
    const event = {
      key: 'living.event.nerve.sympathetic',
      params: { organ: 'spinal-cord', target: 'adrenal-glands' },
    }
    expect(eventText(event, organs, translator('en'), 'en')).toBe(
      'A nerve signal races down your spinal cord to your adrenal glands: fight or flight.',
    )
  })

  it('translates the scenario param', () => {
    const event = { key: 'living.event.scenarioChanged', params: { scenario: 'run' } }
    expect(eventText(event, NO_ORGANS, translator('en'), 'en')).toBe('The body switches to: Run.')
    expect(eventText(event, NO_ORGANS, translator('bn'), 'bn')).toBe('দেহটি এখন করছে: দৌড়ানো।')
  })
})

describe('Living Body page strings', () => {
  it.each(LOCALES)('labels and describes every scenario in %s', (locale) => {
    const own = ownStrings(locale)
    expect([...SCENARIO_ORDER].sort()).toEqual([...SCENARIO_KEYS].sort())
    for (const key of SCENARIO_KEYS) {
      expect(own[SCENARIOS[key].labelKey], key).toBeDefined()
      expect(own[`living.scenario_hint.${key}`], key).toBeDefined()
    }
  })

  it.each(LOCALES)('has every tour step title and body in %s', (locale) => {
    const own = ownStrings(locale)
    for (const tour of TOURS) {
      expect(own[`living.tours.${tour.key}`]).toBeDefined()
      tour.steps.forEach((_, index) => {
        expect(own[tourStepKey(tour.key, index, 'title')], `${tour.key} ${index}`).toBeDefined()
        expect(own[tourStepKey(tour.key, index, 'body')], `${tour.key} ${index}`).toBeDefined()
      })
    }
  })

  it('translates the whole living namespace into Bangla', () => {
    const living = (strings: Record<string, string>): string[] =>
      Object.keys(strings)
        .filter((key) => key.startsWith('living.'))
        .sort()
    expect(living(ownStrings('bn'))).toEqual(living(ownStrings('en')))
  })

  it('writes Bangla numbers in Bangla digits (codes like SpO₂, C and ADH excepted)', () => {
    for (const [key, text] of Object.entries(ownStrings('bn'))) {
      if (!key.startsWith('living.')) continue
      const withoutCodes = text.replace(/SpO₂|CC BY-SA 2\.1 JP|BodyParts3D|\{\w+\}/g, '')
      expect(withoutCodes, key).not.toMatch(/[0-9]/)
    }
  })

  it('gives every channel an icon that exists', () => {
    for (const channel of Object.keys(CHANNEL_STYLE) as LivingEventChannel[]) {
      expect(ICON_PATHS[CHANNEL_STYLE[channel].icon], channel).toBeDefined()
    }
    for (const tour of TOURS) expect(ICON_PATHS[tour.icon]).toBeDefined()
  })
})

describe('communication arcs', () => {
  it('draws labelled arcs for hormone and nerve messages only', () => {
    expect(
      linkForEvent({ key: 'living.event.insulinReleased', organ: 'pancreas', target: 'liver' }),
    ).toMatchObject({
      from: 'pancreas',
      to: 'liver',
      labelKey: 'living.links.insulin',
      channel: 'hormone',
    })
    expect(
      linkForEvent({
        key: 'living.event.nerve.sympathetic',
        organ: 'spinal-cord',
        target: 'adrenal-glands',
      }),
    ).toMatchObject({ channel: 'nerve', labelKey: 'living.links.sympathetic' })
    expect(
      linkForEvent({ key: 'living.event.heartbeat.diastole', organ: 'heart', target: null }),
    ).toBeNull()
    expect(
      linkForEvent({ key: 'living.event.insulinReleased', organ: 'pancreas', target: null }),
    ).toBeNull()
  })

  it('every emitted event with an arc has a translated label', () => {
    for (const locale of LOCALES) {
      const own = ownStrings(locale)
      for (const event of EVENTS) {
        const link = linkForEvent({
          key: event.key,
          organ: event.organ ?? null,
          target: event.target ?? null,
        })
        if (link !== null) expect(own[link.labelKey], `${locale} ${link.labelKey}`).toBeDefined()
      }
    }
  })
})

describe('right now', () => {
  it('uses the scenario line, then the organ default, then the generic line, with live numbers', () => {
    const t = translator('en')
    const running = restingVitals({ heartRate: 158.6, cardiacOutput: 17.23, scenario: 'run' })
    expect(nowText('heart', 'run', running, 'Heart', t)).toContain('159 beats a minute')
    expect(nowText('heart', 'run', running, 'Heart', t)).toContain('17.2 litres')
    expect(
      nowText('urinary-bladder', 'run', restingVitals({ bladderVolume: 212 }), 'Bladder', t),
    ).toContain('212 mL')
    // The name sits mid-sentence: lower-cased in English, as in the feed.
    expect(nowText('spleen', 'rest', restingVitals(), 'Spleen', t)).toMatch(
      /^Your spleen keeps working/,
    )
  })

  it('gives every main organ its own line for every scenario, in both languages', () => {
    const main = [
      'heart',
      'lungs',
      'diaphragm',
      'brain',
      'stomach',
      'intestine',
      'liver',
      'pancreas',
      'kidneys',
      'urinary-bladder',
      'adrenal-glands',
      'skin',
      'vascular-system',
    ]
    for (const locale of ['en', 'bn'] as const) {
      const t = translator(locale)
      const generic = t('living.now.default', { organ: 'X', output: 1 })
      for (const slug of main) {
        const lines = new Set<string>()
        for (const scenario of SCENARIO_KEYS) {
          const text = nowText(slug, scenario, restingVitals(), 'X', t, locale)
          expect(text, `${locale} ${slug}/${scenario}`).not.toBe(generic)
          expect(text, `${locale} ${slug}/${scenario}`).not.toMatch(/\{\w+\}|^living\./)
          lines.add(text)
        }
        // Scenarios that change the organ read differently, not one line repeated.
        expect(lines.size, `${locale} ${slug}`).toBeGreaterThanOrEqual(5)
      }
    }
  })

  it('has a finished Bangla line for every organ and scenario, in Bangla digits', () => {
    const t = translator('bn')
    const slugs = [
      'heart',
      'lungs',
      'diaphragm',
      'brain',
      'stomach',
      'intestine',
      'liver',
      'pancreas',
      'kidneys',
      'urinary-bladder',
      'adrenal-glands',
      'pituitary-gland',
      'esophagus',
      'tongue',
      'larynx',
      'spleen',
      'skin',
      'vascular-system',
      'skull',
    ]
    for (const slug of slugs) {
      for (const scenario of SCENARIO_KEYS) {
        const text = nowText(slug, scenario, restingVitals(), 'অঙ্গ', t)
        expect(text, `${slug}/${scenario}`).not.toMatch(/\{\w+\}|[0-9]|^living\./)
      }
    }
  })

  it('falls back to the catalog name, then to the slug, for an organ with no row', () => {
    expect(organName('pineal-gland', NO_ORGANS, translator('en'))).toBe('Pineal gland')
    expect(organName('heart', NO_ORGANS, translator('bn'))).toBe('হৃৎপিণ্ড')
    expect(organName('appendix-x', NO_ORGANS, translator('en'))).toBe('appendix x')
  })

  it('swaps an untranslated (English) server name for the glossary term on a Bangla page only', () => {
    const heart = {
      slug: 'heart',
      name: 'Heart',
      system: { slug: 'cardiovascular', name: 'Cardiovascular System', color: '#000' },
    } as LivingOrgan
    const [bn] = localiseOrgans([heart], translator('bn'), 'bn')
    expect(bn).toMatchObject({ name: 'হৃৎপিণ্ড', system: { name: 'রক্তসংবহনতন্ত্র' } })
    const [en] = localiseOrgans([heart], translator('en'), 'en')
    expect(en).toMatchObject({ name: 'Heart', system: { name: 'Cardiovascular System' } })
    const [translated] = localiseOrgans([{ ...heart, name: 'হৃদয়' }], translator('bn'), 'bn')
    expect(translated!.name).toBe('হৃদয়')
    expect(localName('Mystery', 'living.organ_names.mystery', translator('bn'), 'bn')).toBe(
      'Mystery',
    )
  })
})

describe('vital bands', () => {
  it('marks the bladder urges at 150 and 350 mL and glucose outside 70–140 mg/dL', () => {
    expect([bladderState(149), bladderState(150), bladderState(351)]).toEqual([
      'ok',
      'first',
      'strong',
    ])
    expect([glucoseBand(65), glucoseBand(100), glucoseBand(155)]).toEqual(['low', 'normal', 'high'])
  })
})

import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import StructurePanel from './StructurePanel.vue'
import { createStructure } from '@/anatomy/testing/fixtures'
import type { StructureDetail, StructureDto } from '@/types/explore'

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const { testPage } = await import('@/Components/Explore/testing/i18nPage')
  return { ...(await importOriginal<object>()), usePage: () => testPage }
})

/**
 * The Structure tab: it explains a structure from the organ payload alone,
 * the detail request only adds, and Compare holds one structure beside the
 * next (handover 18).
 */
const VENTRICLE = createStructure({
  name: 'Left ventricle',
  description: 'The thickest chamber.',
  function: 'Pumps blood into the aorta.',
  difficulty: 2,
})

const AORTA = createStructure({
  id: 'str_aorta',
  slug: 'aorta',
  name: 'Aorta',
  function: 'Carries blood to the body.',
  difficulty: 1,
})

function detailFor(structure: StructureDto, extra: Partial<StructureDetail> = {}): StructureDetail {
  return {
    ...structure,
    location: null,
    metadata: {},
    organ: { id: 'org_heart', slug: 'heart', name: 'Heart', accentColor: '#d1584f' },
    relatedStructures: [],
    ...extra,
  }
}

function mountPanel(props: Record<string, unknown> = {}) {
  return mount(StructurePanel, {
    props: {
      structure: null,
      detail: null,
      detailFailed: false,
      selectableIds: [VENTRICLE.id, AORTA.id],
      organSlug: 'heart',
      ...props,
    },
  })
}

function buttonLabelled(wrapper: ReturnType<typeof mountPanel>, label: string) {
  return wrapper.findAll('button').find((candidate) => candidate.text().includes(label))
}

describe('the selected structure', () => {
  it('says how to choose one when nothing is selected', () => {
    expect(mountPanel().text()).toContain('Choose a structure from the list')
  })

  it('explains a structure without waiting for the detail request', () => {
    const text = mountPanel({ structure: VENTRICLE }).text()

    expect(text).toContain('Left ventricle')
    expect(text).toContain('The thickest chamber.')
    expect(text).toContain('Pumps blood into the aorta.')
    expect(text).toContain('Intermediate')
  })

  it('adds the location and related chips once the detail lands', async () => {
    const wrapper = mountPanel({
      structure: VENTRICLE,
      detail: detailFor(VENTRICLE, {
        location: 'Lower left of the heart.',
        relatedStructures: [
          {
            id: AORTA.id,
            slug: 'aorta',
            name: 'Aorta',
            taTerm: null,
            relationType: null,
            relationLabel: 'drains into',
          },
          {
            id: 'str_other',
            slug: 'vena-cava',
            name: 'Vena cava',
            taTerm: null,
            relationType: null,
            relationLabel: null,
          },
        ],
      }),
    })

    expect(wrapper.text()).toContain('Lower left of the heart.')

    await buttonLabelled(wrapper, 'Aorta')?.trigger('click')
    expect(wrapper.emitted('select-related')?.[0]).toEqual([AORTA.id])

    // A related structure on another organ is named, not offered.
    expect(buttonLabelled(wrapper, 'Vena cava')).toBeUndefined()
    expect(wrapper.text()).toContain('Vena cava')
  })

  it('ignores a detail response for a structure the student has left', () => {
    const text = mountPanel({
      structure: VENTRICLE,
      detail: detailFor(AORTA, { location: 'Arch above the heart.' }),
    }).text()

    expect(text).not.toContain('Arch above the heart.')
  })

  it('says a failed detail request cost the links and nothing else', () => {
    const wrapper = mountPanel({ structure: VENTRICLE, detailFailed: true })

    expect(wrapper.text()).toContain('Related structures could not be loaded.')
    expect(wrapper.text()).toContain('Pumps blood into the aorta.')
  })
})

describe('compare', () => {
  it('pins the structure and sets the next one beside it', async () => {
    const wrapper = mountPanel({
      structure: VENTRICLE,
      detail: detailFor(VENTRICLE, { location: 'Lower left.' }),
    })

    await buttonLabelled(wrapper, 'Compare')?.trigger('click')
    expect(wrapper.text()).toContain('Now pick another structure')

    await wrapper.setProps({ structure: AORTA, detail: detailFor(AORTA, { location: 'Above.' }) })

    const comparison = wrapper.get('[aria-label="Structure comparison"]')
    expect(comparison.text()).toContain('Left ventricle')
    expect(comparison.text()).toContain('Aorta')
    expect(comparison.text()).toContain('Pumps blood into the aorta.')
    expect(comparison.text()).toContain('Carries blood to the body.')
    expect(comparison.text()).toContain('Lower left.')
    expect(comparison.text()).toContain('Above.')
    expect(comparison.text()).toContain('Foundational')
  })

  it('clears the comparison on request', async () => {
    const wrapper = mountPanel({ structure: VENTRICLE })
    await buttonLabelled(wrapper, 'Compare')?.trigger('click')
    await wrapper.setProps({ structure: AORTA })

    await buttonLabelled(wrapper, 'Clear')?.trigger('click')

    expect(wrapper.find('[aria-label="Structure comparison"]').exists()).toBe(false)
    expect(buttonLabelled(wrapper, 'Compare')).toBeDefined()
  })

  it('drops the pin when the organ changes', async () => {
    const wrapper = mountPanel({ structure: VENTRICLE })
    await buttonLabelled(wrapper, 'Compare')?.trigger('click')

    await wrapper.setProps({ organSlug: 'lungs', structure: AORTA })

    expect(wrapper.find('[aria-label="Structure comparison"]').exists()).toBe(false)
  })
})

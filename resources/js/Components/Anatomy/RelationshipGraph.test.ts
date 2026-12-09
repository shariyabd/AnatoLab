import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import RelationshipGraph from './RelationshipGraph.vue'
import { setTestLocale, testPage } from '@/Components/Explore/testing/i18nPage'
import { clearRelationGraphCache } from '@/composables/useRelationshipGraph'
import type { RelationGraphDto } from '@/types/graph'

/** Handover 22, phase 5: the Connections tree. */

vi.mock('@inertiajs/vue3', () => ({ usePage: () => testPage }))

const GRAPH: RelationGraphDto = {
  root: { id: '4', name: 'Left Ventricle', organSlug: 'heart' },
  nodes: [
    { id: '4', name: 'Left Ventricle', organSlug: 'heart', kind: 'structure' },
    { id: '3', name: 'Left Atrium', organSlug: 'heart', kind: 'structure' },
    { id: '5', name: 'Aorta', organSlug: 'heart', kind: 'structure' },
    { id: '40', name: 'Coronary vessels', organSlug: 'vascular-system', kind: 'structure' },
  ],
  edges: [
    { from: '3', to: '4', type: 'flows_into', label: 'Flows into' },
    { from: '4', to: '5', type: 'flows_into', label: 'Flows into' },
    { from: '40', to: '4', type: 'supplies', label: 'Supplies blood to' },
  ],
}

let fetchMock: ReturnType<typeof vi.fn>
let wrapper: VueWrapper | null = null

beforeEach(() => {
  setTestLocale('en')
  clearRelationGraphCache()
  fetchMock = vi.fn(
    async () =>
      new Response(JSON.stringify({ data: GRAPH }), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
      }),
  )
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
})

async function mountGraph(): Promise<VueWrapper> {
  wrapper = mount(RelationshipGraph, {
    props: { structureId: '4', structureName: 'Left Ventricle', selectableIds: ['3', '4', '5'] },
    attachTo: document.body,
  })
  await flushPromises()
  return wrapper
}

const item = (w: VueWrapper, id: string) => w.get(`[role="treeitem"][data-node-id="${id}"]`)

describe('RelationshipGraph', () => {
  it('fetches the structure graph and renders an accessible tree', async () => {
    const w = await mountGraph()

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/structures/4/graph?depth=2')
    expect(w.get('[role="tree"]').attributes('aria-label')).toBe('Connections of Left Ventricle')
    expect(w.findAll('[role="treeitem"]')).toHaveLength(4)
    expect(item(w, '4').attributes('aria-level')).toBe('1')
    expect(item(w, '5').attributes('aria-level')).toBe('2')
    expect(w.emitted('loaded')?.[0]).toEqual([GRAPH])
  })

  it('names each edge type for a screen reader', async () => {
    const w = await mountGraph()

    expect(item(w, '5').attributes('aria-label')).toBe('Flows into Aorta')
    expect(item(w, '3').attributes('aria-label')).toBe('Left Atrium — Flows into Left Ventricle')
    expect(item(w, '40').attributes('aria-label')).toBe(
      'Coronary vessels — Supplies blood to Left Ventricle (in another organ)',
    )
    expect(item(w, '40').attributes('aria-disabled')).toBe('true')
  })

  it('selects a connected part by click, and only one on this organ', async () => {
    const w = await mountGraph()

    await item(w, '5').trigger('click')
    await item(w, '40').trigger('click')

    expect(w.emitted('select')).toEqual([['5']])
  })

  it('is keyboard navigable with one tab stop', async () => {
    const w = await mountGraph()
    const stops = () =>
      w.findAll('[role="treeitem"]').filter((el) => el.attributes('tabindex') === '0')

    expect(stops()).toHaveLength(1)
    const root = item(w, '4')
    ;(root.element as HTMLElement).focus()

    await root.trigger('keydown', { key: 'ArrowRight' })
    await flushPromises()
    const first = document.activeElement as HTMLElement
    expect(first.getAttribute('aria-level')).toBe('2')

    await first.dispatchEvent(new KeyboardEvent('keydown', { key: 'End', bubbles: true }))
    await flushPromises()
    expect(stops()).toHaveLength(1)

    await item(w, '5').trigger('keydown', { key: 'Enter' })
    expect(w.emitted('select')).toEqual([['5']])

    await item(w, '5').trigger('keydown', { key: 'ArrowLeft' })
    await flushPromises()
    expect(document.activeElement).toBe(root.element)
  })

  it('reports hover for the model to tint, and clears it', async () => {
    const w = await mountGraph()

    await item(w, '5').trigger('mouseenter')
    await item(w, '5').trigger('mouseleave')
    await item(w, '40').trigger('mouseenter')

    expect(w.emitted('hover')).toEqual([['5'], [null], [null]])
  })

  it('says when nothing is selected and when the request fails', async () => {
    wrapper = mount(RelationshipGraph, { props: { structureId: null } })
    expect(wrapper.text()).toContain('Select a structure to see what it is connected to.')
    wrapper.unmount()

    fetchMock.mockImplementation(async () => new Response('{}', { status: 500 }))
    wrapper = mount(RelationshipGraph, { props: { structureId: '9' } })
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('The connections could not be loaded.')
  })
})

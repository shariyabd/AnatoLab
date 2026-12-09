import { describe, expect, it } from 'vitest'
import { layoutRelationships } from './relationshipLayout'
import type { RelationGraphDto } from '@/types/graph'

/** Handover 22, phase 5: the pure tree layout. */

const node = (id: string, name: string, organSlug = 'heart') =>
  ({ id, name, organSlug, kind: 'structure' }) as const

const GRAPH: RelationGraphDto = {
  root: { id: 'lv', name: 'Left Ventricle', organSlug: 'heart' },
  nodes: [
    node('lv', 'Left Ventricle'),
    node('la', 'Left Atrium'),
    node('ao', 'Aorta'),
    node('rv', 'Right Ventricle'),
    node('ra', 'Right Atrium'),
    node('pt', 'Pulmonary Trunk'),
  ],
  edges: [
    { from: 'la', to: 'lv', type: 'flows_into', label: 'Flows into' },
    { from: 'lv', to: 'ao', type: 'flows_into', label: 'Flows into' },
    { from: 'lv', to: 'rv', type: 'counterpart', label: 'Counterpart of' },
    { from: 'la', to: 'ra', type: 'counterpart', label: 'Counterpart of' },
    { from: 'rv', to: 'pt', type: 'flows_into', label: 'Flows into' },
    // A second route to an already placed node is not drawn twice.
    { from: 'ra', to: 'rv', type: 'flows_into', label: 'Flows into' },
  ],
}

describe('layoutRelationships', () => {
  it('lays the graph out as a depth-first tree from the root', () => {
    const layout = layoutRelationships(GRAPH)

    expect(layout.nodes.map((n) => [n.id, n.depth, n.parentId])).toEqual([
      ['lv', 0, null],
      ['rv', 1, 'lv'],
      ['pt', 2, 'rv'],
      ['ra', 2, 'rv'],
      ['ao', 1, 'lv'],
      ['la', 1, 'lv'],
    ])
    expect(layout.links).toHaveLength(5)
  })

  it('keeps each edge type, label and direction relative to the parent', () => {
    const byId = new Map(layoutRelationships(GRAPH).nodes.map((n) => [n.id, n]))

    expect(byId.get('ao')).toMatchObject({ edgeType: 'flows_into', direction: 'out' })
    expect(byId.get('la')).toMatchObject({
      edgeType: 'flows_into',
      direction: 'in',
      edgeLabel: 'Flows into',
    })
    expect(byId.get('lv')?.childIds).toEqual(['rv', 'ao', 'la'])
  })

  it('positions rows and indents by depth, and stops at maxDepth', () => {
    const layout = layoutRelationships(GRAPH, { rowHeight: 40, indent: 20, padding: 10 })
    const [root, first, second] = layout.nodes

    expect([root?.x, root?.y]).toEqual([10, 30])
    expect([first?.x, first?.y]).toEqual([30, 70])
    expect([second?.x, second?.y]).toEqual([50, 110])
    expect(layout.height).toBe(10 * 2 + 6 * 40)

    expect(layoutRelationships(GRAPH, { maxDepth: 1 }).nodes.map((n) => n.id)).toEqual([
      'lv',
      'rv',
      'ao',
      'la',
    ])
  })

  it('is empty with no graph and a single row with no edges', () => {
    expect(layoutRelationships(null).nodes).toEqual([])
    expect(layoutRelationships({ ...GRAPH, edges: [] }).nodes.map((n) => n.id)).toEqual(['lv'])
  })
})

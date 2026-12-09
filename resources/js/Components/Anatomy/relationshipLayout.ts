/**
 * A pure tree layout for a structure's relationship graph (handover 22).
 *
 * The API returns a graph (nodes and directed, typed edges around a root);
 * the panel shows it as a tree: the root, then everything one edge away,
 * then what is one edge beyond those. Each node appears once, at the depth it
 * was first reached; ties are broken by relation type and then name, so the
 * same graph always lays out the same way.
 *
 * Rows are in depth-first order, so a node's children sit directly under it —
 * the order a screen reader walks a `role="tree"`. No DOM, no Vue.
 */

import type { GraphEdgeDto, GraphNodeDto, RelationGraphDto } from '@/types/graph'

export interface LayoutNode {
  readonly id: string
  readonly name: string
  readonly organSlug: string
  readonly kind: GraphNodeDto['kind']
  readonly depth: number
  readonly parentId: string | null
  /** The edge that reached this node from its parent; null for the root. */
  readonly edgeType: GraphEdgeDto['type'] | null
  readonly edgeLabel: string | null
  /** `out`: parent → node. `in`: node → parent. */
  readonly direction: 'out' | 'in' | null
  readonly childIds: readonly string[]
  /** Depth-first row, 0 for the root. */
  readonly row: number
  readonly x: number
  readonly y: number
}

export interface LayoutLink {
  readonly from: string
  readonly to: string
  readonly x1: number
  readonly y1: number
  readonly x2: number
  readonly y2: number
}

export interface RelationshipLayout {
  readonly nodes: readonly LayoutNode[]
  readonly links: readonly LayoutLink[]
  readonly width: number
  readonly height: number
}

export interface LayoutOptions {
  readonly maxDepth?: number
  readonly rowHeight?: number
  readonly indent?: number
  readonly padding?: number
}

interface Draft {
  id: string
  depth: number
  parentId: string | null
  edge: GraphEdgeDto | null
  direction: 'out' | 'in' | null
  children: Draft[]
}

const EMPTY: RelationshipLayout = { nodes: [], links: [], width: 0, height: 0 }

export function layoutRelationships(
  graph: RelationGraphDto | null,
  options: LayoutOptions = {},
): RelationshipLayout {
  if (graph === null) return EMPTY

  const maxDepth = Math.max(1, options.maxDepth ?? 2)
  const rowHeight = options.rowHeight ?? 40
  const indent = options.indent ?? 28
  const padding = options.padding ?? 12

  const byId = new Map<string, GraphNodeDto>(graph.nodes.map((node) => [node.id, node]))
  const rootNode: GraphNodeDto = byId.get(graph.root.id) ?? { ...graph.root, kind: 'structure' }
  byId.set(rootNode.id, rootNode)

  const root: Draft = {
    id: rootNode.id,
    depth: 0,
    parentId: null,
    edge: null,
    direction: null,
    children: [],
  }
  const placed = new Set<string>([root.id])
  let frontier: Draft[] = [root]

  // Breadth-first, so a node sits at the shallowest depth it can be reached.
  for (let depth = 1; depth <= maxDepth && frontier.length > 0; depth++) {
    const next: Draft[] = []

    for (const parent of frontier) {
      const candidates: Draft[] = []

      for (const edge of graph.edges) {
        const otherId = edge.from === parent.id ? edge.to : edge.to === parent.id ? edge.from : null

        if (otherId === null || placed.has(otherId) || !byId.has(otherId)) continue

        candidates.push({
          id: otherId,
          depth,
          parentId: parent.id,
          edge,
          direction: edge.from === parent.id ? 'out' : 'in',
          children: [],
        })
      }

      candidates.sort(
        (a, b) =>
          (a.edge?.type ?? '').localeCompare(b.edge?.type ?? '') ||
          (byId.get(a.id)?.name ?? '').localeCompare(byId.get(b.id)?.name ?? ''),
      )

      for (const child of candidates) {
        if (placed.has(child.id)) continue
        placed.add(child.id)
        parent.children.push(child)
        next.push(child)
      }
    }

    frontier = next
  }

  const nodes: LayoutNode[] = []
  const links: LayoutLink[] = []
  const position = new Map<string, { x: number; y: number }>()
  let row = 0
  let deepest = 0

  const visit = (draft: Draft): void => {
    const node = byId.get(draft.id) as GraphNodeDto
    const x = padding + draft.depth * indent
    const y = padding + row * rowHeight + rowHeight / 2
    position.set(draft.id, { x, y })
    deepest = Math.max(deepest, draft.depth)

    nodes.push({
      id: node.id,
      name: node.name,
      organSlug: node.organSlug,
      kind: node.kind,
      depth: draft.depth,
      parentId: draft.parentId,
      edgeType: draft.edge?.type ?? null,
      edgeLabel: draft.edge?.label ?? null,
      direction: draft.direction,
      childIds: draft.children.map((child) => child.id),
      row,
      x,
      y,
    })
    row += 1

    if (draft.parentId !== null) {
      const from = position.get(draft.parentId) as { x: number; y: number }
      links.push({ from: draft.parentId, to: draft.id, x1: from.x, y1: from.y, x2: x, y2: y })
    }

    for (const child of draft.children) visit(child)
  }

  visit(root)

  return {
    nodes,
    links,
    width: padding * 2 + deepest * indent,
    height: padding * 2 + row * rowHeight,
  }
}

import { ref, shallowRef, watch, type Ref } from 'vue'
import type { RelationGraphDto } from '@/types/graph'

/**
 * Loads a structure's relationship graph (handover 22) from handover 20's
 * `GET /api/v1/structures/{id}/graph` (`api.v1.graph.structure`).
 *
 * The only place the Connections panel and Explore's `relate` hook touch the
 * network (invariant 8: components display, they do not fetch). Results are
 * shared per locale, id and depth for the life of the page, so the hook and
 * the panel asking for the same graph make one request.
 */

const cache = new Map<string, Promise<RelationGraphDto>>()

export function relationGraphUrl(id: string, depth: 1 | 2): string {
  return `/api/v1/structures/${encodeURIComponent(id)}/graph?depth=${String(depth)}`
}

/** One graph, memoised; a failed request is forgotten so it can be retried. */
export function fetchRelationGraph(
  id: string,
  depth: 1 | 2 = 2,
  locale = '',
): Promise<RelationGraphDto> {
  const key = `${locale}:${id}:${String(depth)}`
  const cached = cache.get(key)
  if (cached !== undefined) return cached

  const request = (async () => {
    const response = await fetch(relationGraphUrl(id, depth), {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })

    if (!response.ok) throw new Error(`HTTP ${String(response.status)}`)

    return ((await response.json()) as { data: RelationGraphDto }).data
  })()

  cache.set(key, request)
  request.catch(() => cache.delete(key))

  return request
}

/** Ids one edge away from the root, in edge order, root excluded. */
export function neighbourIds(graph: RelationGraphDto): string[] {
  const root = graph.root.id
  const ids: string[] = []

  for (const edge of graph.edges) {
    const other = edge.from === root ? edge.to : edge.to === root ? edge.from : null
    if (other !== null && other !== root && !ids.includes(other)) ids.push(other)
  }

  return ids
}

/** For tests: start from an empty memo. */
export function clearRelationGraphCache(): void {
  cache.clear()
}

export function useRelationshipGraph(
  structureId: Ref<string | null>,
  options: { depth?: 1 | 2; locale?: Ref<string> } = {},
) {
  const graph = shallowRef<RelationGraphDto | null>(null)
  const isLoading = ref(false)
  const failed = ref(false)
  let token = 0

  async function load(): Promise<void> {
    const id = structureId.value
    const mine = ++token

    if (id === null) {
      graph.value = null
      isLoading.value = false
      failed.value = false
      return
    }

    isLoading.value = true
    failed.value = false

    try {
      const result = await fetchRelationGraph(id, options.depth ?? 2, options.locale?.value ?? '')
      if (mine === token) graph.value = result
    } catch {
      if (mine === token) {
        graph.value = null
        failed.value = true
      }
    } finally {
      if (mine === token) isLoading.value = false
    }
  }

  watch([structureId, () => options.locale?.value], () => void load(), { immediate: true })

  return { graph, isLoading, failed, reload: load }
}

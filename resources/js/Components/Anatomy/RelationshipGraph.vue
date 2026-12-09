<script setup lang="ts">
import { computed, nextTick, ref, toRef, watch } from 'vue'
import { layoutRelationships, type LayoutNode } from '@/Components/Anatomy/relationshipLayout'
import { useRelationshipGraph } from '@/composables/useRelationshipGraph'
import { useI18n } from '@/i18n'
import type { RelationGraphDto } from '@/types/graph'

/**
 * "What is it connected to?" — a structure's relationship graph as a tree
 * (handover 22, PRD 5.16).
 *
 * Data comes from handover 20's graph API through `useRelationshipGraph`;
 * this component lays it out and displays it, and never touches the viewer.
 * It emits `select` for a connected part (the page focuses it in 3D) and
 * `hover` while one is pointed at or focused (the page tints it).
 *
 * Accessible as a WAI-ARIA tree: one tab stop, arrow keys to move, Right to
 * the first child, Left to the parent, Enter or Space to choose. Each item's
 * name includes the relation ("Flows into Aorta"), so a screen reader
 * announces the edge type, not just the part.
 */
const props = withDefaults(
  defineProps<{
    structureId: string | null
    structureName?: string | null
    /** Structures the page can show; other nodes are listed but not chosen. */
    selectableIds?: readonly string[]
    depth?: 1 | 2
  }>(),
  { structureName: null, selectableIds: () => [], depth: 2 },
)

const emit = defineEmits<{
  (event: 'select', id: string): void
  (event: 'hover', id: string | null): void
  (event: 'loaded', graph: RelationGraphDto): void
}>()

const { t, locale } = useI18n()

const { graph, isLoading, failed, reload } = useRelationshipGraph(toRef(props, 'structureId'), {
  depth: props.depth,
  locale,
})

watch(graph, (value) => {
  if (value !== null) emit('loaded', value)
})

const ROW_HEIGHT = 44
const INDENT = 28
const PADDING = 12

const layout = computed(() =>
  layoutRelationships(graph.value, { rowHeight: ROW_HEIGHT, indent: INDENT, padding: PADDING }),
)

const nodesById = computed(() => new Map(layout.value.nodes.map((node) => [node.id, node])))

const rootName = computed(() => props.structureName ?? graph.value?.root.name ?? '')

/** The roving tab stop. */
const activeId = ref<string | null>(null)
const items = ref<Record<string, HTMLElement | null>>({})

watch(layout, (value) => {
  activeId.value = value.nodes[0]?.id ?? null
})

function selectable(node: LayoutNode): boolean {
  return node.depth > 0 && node.kind === 'structure' && props.selectableIds.includes(node.id)
}

function itemLabel(node: LayoutNode): string {
  if (node.parentId === null) return node.name

  const parent = nodesById.value.get(node.parentId)
  const relation = node.edgeLabel ?? node.edgeType ?? ''
  const base =
    node.direction === 'in'
      ? t('point-ask.graph.edge_in', { name: node.name, relation, parent: parent?.name ?? '' })
      : t('point-ask.graph.edge_out', { name: node.name, relation })

  return selectable(node) ? base : `${base} (${t('point-ask.graph.other_organ')})`
}

function setItem(id: string, element: unknown): void {
  items.value[id] = element instanceof HTMLElement ? element : null
}

function moveTo(id: string | null | undefined): void {
  if (id === null || id === undefined) return
  activeId.value = id
  void nextTick(() => items.value[id]?.focus())
}

function choose(node: LayoutNode): void {
  if (selectable(node)) emit('select', node.id)
}

function onKeydown(event: KeyboardEvent, node: LayoutNode): void {
  const nodes = layout.value.nodes
  const index = nodes.findIndex((candidate) => candidate.id === node.id)

  switch (event.key) {
    case 'ArrowDown':
      moveTo(nodes[index + 1]?.id)
      break
    case 'ArrowUp':
      moveTo(nodes[index - 1]?.id)
      break
    case 'Home':
      moveTo(nodes[0]?.id)
      break
    case 'End':
      moveTo(nodes[nodes.length - 1]?.id)
      break
    case 'ArrowRight':
      moveTo(node.childIds[0])
      break
    case 'ArrowLeft':
      moveTo(node.parentId)
      break
    case 'Enter':
    case ' ':
      choose(node)
      break
    default:
      return
  }

  event.preventDefault()
}

function onFocus(node: LayoutNode): void {
  activeId.value = node.id
  hover(node)
}

function hover(node: LayoutNode | null): void {
  emit('hover', node !== null && selectable(node) ? node.id : null)
}

function setSize(node: LayoutNode): number {
  if (node.parentId === null) return 1
  return nodesById.value.get(node.parentId)?.childIds.length ?? 1
}

function posInSet(node: LayoutNode): number {
  if (node.parentId === null) return 1
  return (nodesById.value.get(node.parentId)?.childIds.indexOf(node.id) ?? 0) + 1
}
</script>

<template>
  <section class="flex flex-col gap-3" data-relationship-graph>
    <p v-if="structureId === null" class="text-sm text-[var(--color-ink-muted)]">
      {{ t('point-ask.graph.none_selected') }}
    </p>

    <template v-else>
      <h3 class="text-sm font-semibold text-[var(--color-ink)]">
        {{ t('point-ask.graph.heading', { name: rootName }) }}
      </h3>

      <p
        v-if="isLoading && graph === null"
        class="text-sm text-[var(--color-ink-muted)]"
        role="status"
      >
        {{ t('point-ask.graph.loading') }}
      </p>

      <div v-else-if="failed" class="flex items-center gap-2 text-sm" role="alert">
        <span class="text-[var(--color-ink-soft)]">{{ t('point-ask.graph.failed') }}</span>
        <button
          type="button"
          class="min-h-11 cursor-pointer rounded-full px-3 font-semibold text-[var(--color-ink)] underline"
          @click="reload()"
        >
          {{ t('point-ask.graph.retry') }}
        </button>
      </div>

      <p v-else-if="layout.nodes.length <= 1" class="text-sm text-[var(--color-ink-muted)]">
        {{ t('point-ask.graph.empty', { name: rootName }) }}
      </p>

      <template v-else>
        <p class="text-xs text-[var(--color-ink-muted)]">{{ t('point-ask.graph.hint') }}</p>

        <div class="relative min-w-0 overflow-x-auto" :style="{ height: `${layout.height}px` }">
          <svg
            class="pointer-events-none absolute inset-0 text-[var(--color-hairline-strong,var(--color-hairline))]"
            :width="layout.width + 8"
            :height="layout.height"
            aria-hidden="true"
          >
            <path
              v-for="link in layout.links"
              :key="`${link.from}-${link.to}`"
              :d="`M ${link.x1} ${link.y1} V ${link.y2} H ${link.x2}`"
              fill="none"
              stroke="currentColor"
              stroke-width="1.5"
            />
          </svg>

          <ul
            role="tree"
            class="relative"
            :aria-label="t('point-ask.graph.aria', { name: rootName })"
          >
            <li
              v-for="node in layout.nodes"
              :key="node.id"
              :ref="(element) => setItem(node.id, element)"
              role="treeitem"
              class="absolute right-0 flex min-h-11 cursor-pointer items-center gap-2 rounded-md pr-2 pl-1.5 text-sm outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
              :class="[
                node.depth === 0
                  ? 'font-semibold text-[var(--color-ink)]'
                  : 'text-[var(--color-ink-soft)]',
                selectable(node)
                  ? 'hover:bg-[var(--color-surface-sunk)]'
                  : 'cursor-default opacity-80',
              ]"
              :style="{
                top: `${node.y - ROW_HEIGHT / 2}px`,
                left: `${node.x - 6}px`,
                height: `${ROW_HEIGHT}px`,
              }"
              :tabindex="activeId === node.id ? 0 : -1"
              :aria-level="node.depth + 1"
              :aria-setsize="setSize(node)"
              :aria-posinset="posInSet(node)"
              :aria-expanded="node.childIds.length > 0 ? 'true' : undefined"
              :aria-selected="node.depth === 0 ? 'true' : 'false'"
              :aria-disabled="node.depth > 0 && !selectable(node) ? 'true' : undefined"
              :aria-label="itemLabel(node)"
              :data-node-id="node.id"
              @click="choose(node)"
              @keydown="onKeydown($event, node)"
              @focus="onFocus(node)"
              @blur="hover(null)"
              @mouseenter="hover(node)"
              @mouseleave="hover(null)"
            >
              <span
                class="size-2.5 shrink-0 rounded-full"
                :class="
                  node.depth === 0 ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-ink-muted)]'
                "
                aria-hidden="true"
              />
              <span class="min-w-0 truncate">{{ node.name }}</span>
              <span
                v-if="node.edgeLabel"
                class="shrink-0 truncate text-xs text-[var(--color-ink-muted)]"
                aria-hidden="true"
              >
                · {{ node.direction === 'in' ? '←' : '→' }} {{ node.edgeLabel }}
              </span>
            </li>
          </ul>
        </div>
      </template>
    </template>
  </section>
</template>

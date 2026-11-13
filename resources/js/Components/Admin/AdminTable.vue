<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from '@/i18n'

/**
 * The card every admin listing's table sits in.
 *
 * The table scrolls inside its own box so the page never scrolls sideways at
 * 360px. The scroll box is `relative` so absolutely-positioned descendants
 * (the `sr-only` "Actions" header, button spinners) are clipped by it instead
 * of escaping to the page and widening the document. It is a labelled, focusable
 * region so keyboard users can scroll it, and a soft edge fade says "there is
 * more this way" while columns are hidden past either edge.
 *
 * Head and cell styling is applied here once, from tokens, so the six listings
 * stay about their columns. `empty` renders in place of the table body's rows
 * when there are none.
 */
defineProps<{
  /** Accessible name for the table. */
  label: string
  isEmpty?: boolean
}>()

const { t } = useI18n()

const scroller = ref<HTMLElement | null>(null)
const scrollable = ref(false)
const moreStart = ref(false)
const moreEnd = ref(false)

function measure(): void {
  const el = scroller.value
  if (!el) return
  const max = el.scrollWidth - el.clientWidth
  scrollable.value = max > 1
  moreStart.value = el.scrollLeft > 1
  moreEnd.value = el.scrollLeft < max - 1
}

let observer: ResizeObserver | null = null

onMounted(() => {
  measure()
  if (typeof ResizeObserver !== 'undefined' && scroller.value) {
    observer = new ResizeObserver(measure)
    observer.observe(scroller.value)
    const table = scroller.value.querySelector('table')
    if (table) observer.observe(table)
  }
})

onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <div
    class="admin-table relative overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] shadow-card"
  >
    <div class="relative">
      <div
        ref="scroller"
        class="admin-table__scroller relative overflow-x-auto"
        :role="scrollable ? 'region' : undefined"
        :aria-label="scrollable ? t('admin.table.scrolls_sideways', { label }) : undefined"
        :tabindex="scrollable ? 0 : undefined"
        @scroll.passive="measure"
      >
        <table class="w-full min-w-[40rem] text-ui" :aria-label="label">
          <slot />
        </table>
      </div>
      <div
        aria-hidden="true"
        class="admin-table__fade admin-table__fade--start"
        :class="{ 'is-visible': moreStart }"
      />
      <div
        aria-hidden="true"
        class="admin-table__fade admin-table__fade--end"
        :class="{ 'is-visible': moreEnd }"
      />
    </div>
    <div v-if="isEmpty" class="border-t border-[var(--color-hairline)]">
      <slot name="empty" />
    </div>
  </div>
</template>

<style scoped>
.admin-table__scroller:focus-visible {
  outline: 2px solid var(--color-accent-strong);
  outline-offset: -2px;
  border-radius: inherit;
}

.admin-table__fade {
  pointer-events: none;
  position: absolute;
  top: 0;
  bottom: 0;
  width: 2rem;
  opacity: 0;
  transition: opacity var(--duration-quick) var(--ease-atelier);
}

.admin-table__fade.is-visible {
  opacity: 1;
}

.admin-table__fade--start {
  left: 0;
  background: linear-gradient(to right, var(--color-surface), transparent);
}

.admin-table__fade--end {
  right: 0;
  background: linear-gradient(to left, var(--color-surface), transparent);
}

@media (prefers-reduced-motion: reduce) {
  .admin-table__fade {
    transition: none;
  }
}

.admin-table :deep(thead) {
  background-color: var(--color-surface-sunk);
  text-align: left;
}

.admin-table :deep(th) {
  padding: 0.75rem 1rem;
  font-size: 0.6875rem;
  font-weight: 600;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--color-ink-soft);
  white-space: nowrap;
}

.admin-table :deep(td) {
  padding: 0.875rem 1rem;
  vertical-align: middle;
  color: var(--color-ink-soft);
}

.admin-table :deep(tbody tr) {
  border-top: 1px solid var(--color-hairline);
  transition: background-color var(--duration-quick) var(--ease-atelier);
}

.admin-table :deep(tbody tr:hover) {
  background-color: color-mix(in srgb, var(--color-surface-sunk) 55%, transparent);
}
</style>

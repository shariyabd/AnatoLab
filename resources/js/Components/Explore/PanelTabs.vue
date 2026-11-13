<script setup lang="ts" generic="K extends string">
import { reactive, ref, useId, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'

/**
 * The Explore panel's tab strip — Overview, Structure, Body story, Health and
 * Tutor (handovers 18 and 19).
 *
 * Why not `UiTabs`: that primitive re-creates its panel on every switch (it is
 * keyed by the active tab), which is right for static content and wrong here.
 * The Tutor tab holds a live conversation, and switching to Overview to check
 * a fact must not throw it away. So every panel here stays mounted once it
 * has been visited and is shown or hidden with `v-show`; a panel listed in
 * `lazy` is not rendered at all until its first visit, so the tutor does not
 * pay its setup cost for a student who never opens it.
 *
 * The look and the keyboard contract match `UiTabs`' pill variant exactly:
 * roving tabindex, arrow keys, Home and End (WAI-ARIA tabs pattern).
 */
const props = withDefaults(
  defineProps<{
    tabs: ReadonlyArray<{ key: K; label: string; icon?: string }>
    label: string
    lazy?: readonly K[]
  }>(),
  { lazy: () => [] },
)

const model = defineModel<K>({ required: true })

const base = `explore-tabs-${useId()}`
const buttons = ref<HTMLButtonElement[]>([])

const visited = reactive(new Set<string>([model.value]))

watch(model, (key) => visited.add(key))

function rendered(key: K): boolean {
  return !props.lazy.includes(key) || visited.has(key)
}

function select(index: number): void {
  const tab = props.tabs[index]
  if (tab === undefined) return
  model.value = tab.key
  buttons.value[index]?.focus()
}

function onKeydown(event: KeyboardEvent, index: number): void {
  const count = props.tabs.length
  let next: number | undefined

  if (event.key === 'ArrowRight') next = (index + 1) % count
  else if (event.key === 'ArrowLeft') next = (index - 1 + count) % count
  else if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = count - 1

  if (next !== undefined) {
    event.preventDefault()
    select(next)
  }
}
</script>

<template>
  <div>
    <div
      role="tablist"
      :aria-label="label"
      class="grid w-full gap-1 rounded-[1.125rem] bg-[var(--color-surface-sunk)] p-1"
      :style="{ gridTemplateColumns: `repeat(${tabs.length}, minmax(0, 1fr))` }"
    >
      <button
        v-for="(tab, index) in tabs"
        :id="`${base}-tab-${tab.key}`"
        :key="tab.key"
        ref="buttons"
        type="button"
        role="tab"
        :aria-selected="model === tab.key ? 'true' : 'false'"
        :aria-controls="`${base}-panel-${tab.key}`"
        :tabindex="model === tab.key ? 0 : -1"
        class="flex min-w-0 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-[0.875rem] px-1 py-1.5 text-center text-[0.75rem] leading-tight font-medium [&:lang(bn)]:text-[0.8125rem] [&:lang(bn)]:leading-snug transition-colors duration-[var(--duration-base)] ease-[var(--ease-atelier)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
        :class="
          model === tab.key
            ? 'bg-[var(--color-surface)] text-[var(--color-ink)] shadow-[0_1px_2px_rgb(42_35_32/0.08)]'
            : 'text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]'
        "
        @click="select(index)"
        @keydown="onKeydown($event, index)"
      >
        <Icon v-if="tab.icon" :name="tab.icon" class="size-4 shrink-0" />
        <span class="max-w-full break-words">{{ tab.label }}</span>
      </button>
    </div>

    <template v-for="tab in tabs" :key="tab.key">
      <div
        v-if="rendered(tab.key)"
        v-show="model === tab.key"
        :id="`${base}-panel-${tab.key}`"
        role="tabpanel"
        :aria-labelledby="`${base}-tab-${tab.key}`"
        class="pt-4"
      >
        <slot :name="tab.key" />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, useId, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useShowMe, type ShowMeOption } from '@/composables/useShowMe'
import { useI18n } from '@/i18n'

/**
 * "Show me" on Explore (handover 30): a button that lists the pathways the
 * organ on stage can demonstrate (through the selected structure, when there
 * is one). Hidden when there is nothing to show. Choosing one only emits
 * `choose`; the host loads and plays the script.
 */
const props = defineProps<{
  organSlug: string | null
  structureId: string | null
  disabled: boolean
}>()

const emit = defineEmits<{
  choose: [pathwaySlug: string]
}>()

const { t } = useI18n()
const showMe = useShowMe()
const reducedMotion = usePrefersReducedMotion()

const options = ref<ShowMeOption[]>([])
const open = ref(false)
const listId = `show-me-menu-${useId()}`
const toggle = ref<HTMLButtonElement | null>(null)

let request = 0

watch(
  () => [props.organSlug, props.structureId] as const,
  async ([organ, structure]) => {
    const mine = ++request
    open.value = false

    if (organ === null) {
      options.value = []
      return
    }

    const found = await showMe.options(organ, structure)
    if (mine === request) options.value = found
  },
  { immediate: true },
)

function choose(option: ShowMeOption): void {
  open.value = false
  emit('choose', option.pathwaySlug)
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && open.value) {
    event.preventDefault()
    open.value = false
    toggle.value?.focus()
  }
}
</script>

<template>
  <div
    v-if="options.length > 0"
    class="absolute top-3 left-3 z-20 max-sm:top-14"
    data-show-me-menu
    @keydown="onKeydown"
  >
    <button
      ref="toggle"
      type="button"
      class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-full bg-[var(--color-surface)]/95 px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink)] shadow-card hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] disabled:cursor-not-allowed disabled:opacity-50"
      :class="reducedMotion ? '' : 'transition-colors duration-[var(--duration-quick)]'"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="listId"
      :disabled="disabled"
      data-show-me-button
      @click="open = !open"
    >
      <Icon name="route" class="size-4" />
      {{ t('show-me.menu.button') }}
    </button>

    <ul
      v-if="open"
      :id="listId"
      class="mt-2 w-64 max-w-[calc(100vw-2rem)] space-y-1 rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-1.5 shadow-card"
    >
      <li v-for="option in options" :key="option.pathwaySlug">
        <button
          type="button"
          class="flex min-h-11 w-full cursor-pointer items-center rounded-tile px-3 text-left text-[0.8125rem] text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-[var(--color-accent)]"
          :data-show-me-option="option.pathwaySlug"
          @click="choose(option)"
        >
          {{ option.title }}
        </button>
      </li>
    </ul>
  </div>
</template>

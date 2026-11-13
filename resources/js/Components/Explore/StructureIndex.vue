<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { StructureDto, StructureId } from '@/types/explore'

/**
 * The hotspot dots, mirrored as a real list of buttons.
 *
 * This is how every structure is reachable and selectable without a pointer,
 * and it is the same list that carries the page when there is no 3D at all
 * (docs/architecture.md §5.4 rule 5). It is not a fallback that appears on
 * failure — it is always on screen, because a keyboard user should not have to
 * trigger an error to get an equivalent.
 *
 * Handover 18 adds hide/show: an eye per row drives the viewer's
 * `setStructureVisible`, and "Show all" puts everything back. The eye is its
 * own button *after* the row's select button, so the row's accessible name
 * still starts with the structure's name and a screen reader hears
 * "Hide Aorta" as a separate, explicit action. It is offered only while there
 * is a viewer to hide things in (`canHide`) — with no 3D there is nothing to
 * hide, and an eye that does nothing is a dead button.
 *
 * The viewer builds its own mirror of the markers inside its container for
 * hosts that do not provide one. This page does provide one, so that mirror is
 * hidden by ViewerStage: two lists of the same structures would be two tab
 * stops per structure and two things for a screen reader to read out.
 */
const props = withDefaults(
  defineProps<{
    structures: readonly StructureDto[]
    selectedId: StructureId | null
    accentColor: string
    hiddenIds?: readonly StructureId[]
    canHide?: boolean
  }>(),
  { hiddenIds: () => [], canHide: false },
)

const emit = defineEmits<{
  (event: 'select', id: StructureId): void
  (event: 'hover', id: StructureId | null): void
  (event: 'toggle-visibility', id: StructureId, visible: boolean): void
  (event: 'show-all'): void
}>()

const { t, n } = useI18n()

const hidden = computed(() => new Set(props.hiddenIds))

function toggle(structure: StructureDto): void {
  emit('toggle-visibility', structure.id, hidden.value.has(structure.id))
}
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] shadow-card"
    aria-labelledby="structure-index-heading"
  >
    <header class="flex min-h-12 items-center justify-between gap-2 px-4 pb-2 pt-4">
      <SectionLabel tag="h2" id="structure-index-heading">
        {{ t('explore.index.heading') }}
        <span class="tabular-nums text-[var(--color-ink-muted)]">{{ n(structures.length) }}</span>
      </SectionLabel>

      <UiButton
        v-if="canHide && hidden.size > 0"
        variant="ghost"
        size="sm"
        icon="eye"
        @click="emit('show-all')"
      >
        {{ t('explore.index.show_all') }}
      </UiButton>
    </header>

    <UiEmptyState
      v-if="structures.length === 0"
      compact
      icon="crosshair"
      :title="t('explore.index.empty_title')"
      :description="t('explore.index.empty_description')"
    />

    <div v-else class="max-h-[min(22rem,calc(100vh-24rem))] overflow-y-auto px-2 pb-3">
      <ul :aria-label="t('explore.index.list_label')" class="space-y-0.5" data-structure-list>
        <li
          v-for="structure in structures"
          :key="structure.id"
          class="group flex items-stretch gap-1 rounded-tile transition-colors"
          :class="
            selectedId === structure.id
              ? 'bg-[var(--color-accent-soft)]'
              : 'hover:bg-[var(--color-paper)]'
          "
          @mouseenter="emit('hover', structure.id)"
          @mouseleave="emit('hover', null)"
        >
          <button
            type="button"
            class="flex min-w-0 flex-1 cursor-pointer items-start gap-2.5 rounded-tile px-2 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
            :class="
              selectedId === structure.id
                ? 'text-[var(--color-ink)]'
                : hidden.has(structure.id)
                  ? 'text-[var(--color-ink-muted)]'
                  : 'text-[var(--color-ink-soft)]'
            "
            :aria-pressed="selectedId === structure.id"
            @click="emit('select', structure.id)"
            @focus="emit('hover', structure.id)"
            @blur="emit('hover', null)"
          >
            <span
              class="mt-[0.3rem] size-2 shrink-0 rounded-full"
              :class="hidden.has(structure.id) ? 'opacity-30' : ''"
              :style="{ backgroundColor: structure.markerColor ?? accentColor }"
              aria-hidden="true"
            />
            <!--
              Stacked rather than side by side: a TA term is often longer than
              the English name, and sharing one line clips both.
            -->
            <span class="min-w-0 flex-1">
              <span
                class="block text-ui break-words"
                :class="hidden.has(structure.id) ? 'line-through' : ''"
              >
                {{ structure.name }}
              </span>
              <span
                v-if="structure.taTerm"
                class="block font-body text-xs break-words italic text-[var(--color-ink-muted)]"
              >
                {{ structure.taTerm }}
              </span>
            </span>
          </button>

          <button
            v-if="canHide"
            type="button"
            class="my-1 mr-1 flex w-8 shrink-0 cursor-pointer items-center justify-center rounded-full transition-[opacity,background-color,color] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)] focus-visible:opacity-100 focus-visible:outline-2 focus-visible:outline-[var(--color-accent-strong)] group-hover:opacity-100"
            :class="
              hidden.has(structure.id)
                ? 'text-[var(--color-accent-ink)] opacity-100'
                : 'text-[var(--color-ink-muted)] opacity-100 lg:opacity-0'
            "
            :aria-label="
              hidden.has(structure.id)
                ? t('explore.index.show_one', { name: structure.name })
                : t('explore.index.hide_one', { name: structure.name })
            "
            data-visibility-toggle
            @click="toggle(structure)"
          >
            <Icon :name="hidden.has(structure.id) ? 'eye-off' : 'eye'" class="size-4" />
          </button>
        </li>
      </ul>
    </div>
  </section>
</template>

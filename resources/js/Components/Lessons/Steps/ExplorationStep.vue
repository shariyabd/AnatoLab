<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { ExplorationPayload, LessonStep, StructureDto, StructureId } from '@/types/lessons'

/**
 * The 3D exploration step — PRD §8 step 2.
 *
 * It does not mount a viewer. The page mounts one `ViewerStage` for the whole
 * lesson and never tears it down; this step asks it to look at things by
 * emitting a structure id (docs/architecture.md §5.4 rules 6 and 7,
 * resources/js/Components/Anatomy/ViewerStage.vue rule 5). A step that owned
 * its own viewer would drop the WebGL context on every "next".
 *
 * The list is a real list of buttons whether or not there is a canvas, so the
 * keyboard path and the no-WebGL path are the same path (rule 5).
 */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const emit = defineEmits<{
  (event: 'focus', id: StructureId): void
  (event: 'highlight', id: StructureId | null): void
}>()

const payload = props.step.payload as ExplorationPayload

const { t } = useI18n()

/**
 * Slugs are what the lesson author wrote; ids are what the viewer takes. The
 * resolution happens here rather than in the template, and an author's typo
 * drops the entry instead of rendering a button that does nothing.
 */
const targets = computed(() =>
  payload.structures
    .map((slug) => props.structures.find((structure) => structure.slug === slug))
    .filter((structure): structure is StructureDto => structure !== undefined),
)
</script>

<template>
  <div class="space-y-4">
    <p class="font-body text-[1.0625rem] leading-relaxed text-[var(--color-ink)]">
      {{ payload.instruction }}
    </p>

    <ul v-if="targets.length > 0" class="grid gap-2">
      <li v-for="target in targets" :key="target.id">
        <button
          type="button"
          class="group w-full cursor-pointer rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-4 py-3 text-left transition-[border-color,background-color,transform] duration-[var(--duration-quick)] ease-[var(--ease-atelier)] hover:-translate-y-px hover:border-[var(--color-hairline-strong)] hover:bg-[var(--color-paper)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] motion-reduce:hover:translate-y-0"
          @click="emit('focus', target.id)"
          @mouseenter="emit('highlight', target.id)"
          @mouseleave="emit('highlight', null)"
          @focus="emit('highlight', target.id)"
          @blur="emit('highlight', null)"
        >
          <span class="flex items-center gap-3">
            <span
              aria-hidden="true"
              class="size-2.5 shrink-0 rounded-full ring-4 ring-[var(--color-surface-sunk)]"
              :style="{ backgroundColor: target.markerColor ?? 'var(--color-hotspot)' }"
            />
            <span class="text-ui font-medium text-[var(--color-ink)]">{{ target.name }}</span>
            <span v-if="target.taTerm" class="text-[0.8125rem] italic text-[var(--color-ink-soft)]">
              {{ target.taTerm }}
            </span>
            <Icon
              name="crosshair"
              class="ml-auto size-4 shrink-0 text-[var(--color-ink-muted)] transition-colors group-hover:text-[var(--color-accent-strong)]"
            />
          </span>

          <span
            v-if="target.description"
            class="mt-1.5 block pl-5.5 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
          >
            {{ target.description }}
          </span>
        </button>
      </li>
    </ul>

    <p v-else class="text-ui text-[var(--color-ink-soft)]">
      {{ t('lessons.steps.no_structures_exploration') }}
    </p>
  </div>
</template>

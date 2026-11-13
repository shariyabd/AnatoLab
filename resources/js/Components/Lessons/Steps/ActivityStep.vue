<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { ActivityPayload, LessonStep, StructureDto, StructureId } from '@/types/lessons'

/**
 * The interactive activity — PRD §8 step 4.
 *
 * An ordered walk: the student works down a path, selecting each structure as
 * they reach it. Ticking one off is a reading aid, not an assessment — this
 * lane grades nothing (docs/handovers/06-lessons.md), so the ticks are local,
 * unsaved, and the whole list is visible from the start. Hiding the next entry
 * until the current one is picked would make this a quiz, which is F07's.
 */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const emit = defineEmits<{
  (event: 'focus', id: StructureId): void
  (event: 'highlight', id: StructureId | null): void
}>()

const payload = props.step.payload as ActivityPayload

const { t, n } = useI18n()

/** Positions, not ids: a path may legitimately revisit the same structure. */
const visited = ref<Set<number>>(new Set())

const steps = computed(() =>
  payload.structures
    .map((slug) => props.structures.find((structure) => structure.slug === slug))
    .filter((structure): structure is StructureDto => structure !== undefined),
)

function visit(position: number, id: StructureId): void {
  visited.value = new Set(visited.value).add(position)
  emit('focus', id)
}
</script>

<template>
  <div class="space-y-4">
    <p class="font-body text-[1.0625rem] leading-relaxed text-[var(--color-ink)]">
      {{ payload.instruction }}
    </p>

    <ol v-if="steps.length > 0" class="relative space-y-2">
      <li v-for="(target, position) in steps" :key="`${target.id}-${position}`" class="relative">
        <span
          v-if="position < steps.length - 1"
          aria-hidden="true"
          class="absolute top-10 left-[1.4375rem] h-[calc(100%-1.25rem)] w-px bg-[var(--color-hairline)]"
        />
        <button
          type="button"
          class="relative flex w-full cursor-pointer items-center gap-3 rounded-tile border px-3 py-2.5 text-left transition-[border-color,background-color] duration-[var(--duration-quick)] ease-[var(--ease-atelier)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
          :class="
            visited.has(position)
              ? 'border-[var(--color-success-ink)]/40 bg-[var(--color-success-soft)]'
              : 'border-[var(--color-hairline)] bg-[var(--color-surface)] hover:border-[var(--color-hairline-strong)] hover:bg-[var(--color-paper)]'
          "
          :aria-pressed="visited.has(position)"
          @click="visit(position, target.id)"
          @mouseenter="emit('highlight', target.id)"
          @mouseleave="emit('highlight', null)"
          @focus="emit('highlight', target.id)"
          @blur="emit('highlight', null)"
        >
          <span
            aria-hidden="true"
            class="flex size-7 shrink-0 items-center justify-center rounded-full text-label tabular-nums"
            :class="
              visited.has(position)
                ? 'bg-[var(--color-success-ink)] text-[var(--color-on-accent)]'
                : 'border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-[var(--color-ink-soft)]'
            "
          >
            <Icon v-if="visited.has(position)" name="check" class="size-3.5" />
            <template v-else>{{ n(position + 1) }}</template>
          </span>

          <span class="text-ui font-medium text-[var(--color-ink)]">{{ target.name }}</span>

          <span
            v-if="visited.has(position)"
            class="ml-auto text-[0.8125rem] text-[var(--color-success-ink)]"
          >
            {{ t('lessons.steps.seen') }}
          </span>
        </button>
      </li>
    </ol>

    <p v-else class="text-ui text-[var(--color-ink-soft)]">
      {{ t('lessons.steps.no_structures_activity') }}
    </p>
  </div>
</template>

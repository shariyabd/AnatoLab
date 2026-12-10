<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TourStopDto } from '@/types/tours'

/**
 * The tour's stops in order (handover 31): each with its estimate, whether it
 * is done, and which one is current. Display only — the page decides what
 * a choice does. Unavailable stops never reach it.
 *
 * When `awaitingContinue` is set the rail offers the next stop as
 * "Next: {title} · ~{s} s" with Continue; nothing moves on by itself.
 */
const props = withDefaults(
  defineProps<{
    stops: readonly TourStopDto[]
    currentKey: string | null
    completedKeys: readonly string[]
    awaitingContinue?: boolean
    reducedMotion?: boolean
  }>(),
  { awaitingContinue: false, reducedMotion: false },
)

const emit = defineEmits<{ select: [key: string]; continue: [] }>()

const { t } = useI18n()

const currentIndex = computed(() => props.stops.findIndex((stop) => stop.key === props.currentKey))
const next = computed<TourStopDto | null>(() =>
  currentIndex.value < 0 ? null : (props.stops[currentIndex.value + 1] ?? null),
)
const done = (key: string): boolean => props.completedKeys.includes(key)
const motion = computed(() =>
  props.reducedMotion ? '' : 'transition-colors duration-[var(--duration-quick)]',
)
</script>

<template>
  <nav :aria-label="t('tours.show.rail_label')" data-tour-rail>
    <ol class="space-y-1.5">
      <li v-for="(stop, index) in stops" :key="stop.key">
        <button
          type="button"
          class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-tile px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
          :class="[
            motion,
            stop.key === currentKey
              ? 'bg-[var(--color-accent-soft)] text-[var(--color-ink)]'
              : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)]',
          ]"
          :aria-current="stop.key === currentKey ? 'step' : undefined"
          :data-tour-stop="stop.key"
          :data-done="done(stop.key) ? 'true' : undefined"
          @click="emit('select', stop.key)"
        >
          <span
            class="flex size-7 shrink-0 items-center justify-center rounded-full text-[0.75rem] font-semibold"
            :class="
              done(stop.key)
                ? 'bg-[var(--color-success-ink)] text-[var(--color-on-accent)]'
                : 'bg-[var(--color-surface-sunk)] text-[var(--color-ink)]'
            "
            aria-hidden="true"
          >
            <Icon v-if="done(stop.key)" name="check" class="size-3.5" />
            <template v-else>{{ index + 1 }}</template>
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-[0.875rem] font-medium text-[var(--color-ink)]">{{
              stop.title
            }}</span>
            <span class="block text-[0.75rem]">
              {{ t('tours.show.stop_estimate', { seconds: stop.estimatedSeconds }) }}
              <template v-if="done(stop.key)"> · {{ t('tours.show.done') }}</template>
              <template v-if="stop.key === currentKey">
                · <span class="sr-only">{{ t('tours.show.current') }}</span></template
              >
            </span>
          </span>
        </button>
      </li>
    </ol>

    <div
      v-if="awaitingContinue && next"
      class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-tile border border-[var(--color-hairline)] p-3"
      data-tour-next
    >
      <p class="text-[0.875rem] text-[var(--color-ink)]">
        {{ t('tours.show.next_stop', { title: next.title, seconds: next.estimatedSeconds }) }}
      </p>
      <UiButton icon-right="arrow-right" data-tour-continue @click="emit('continue')">
        {{ t('tours.show.continue') }}
      </UiButton>
    </div>
  </nav>
</template>

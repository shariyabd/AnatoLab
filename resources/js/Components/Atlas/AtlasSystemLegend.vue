<script setup lang="ts">
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AtlasSystem } from '@/types/atlas'

/**
 * Body systems legend: colour dot, name and organ count, with show/hide and
 * "isolate" per system. Hiding removes every part of the system from the body
 * (the femur with the skull); isolating fades every other system to a ghost
 * and switches on the layers the system lives in. Pressing isolate again
 * releases it.
 */
defineProps<{
  systems: readonly AtlasSystem[]
  hiddenSystems: readonly string[]
  isolatedSystem: string | null
  /** Organs per system for the body shown (one reproductive set at a time). */
  counts?: Readonly<Record<string, number>>
}>()

const emit = defineEmits<{
  'set-visible': [systemSlug: string, visible: boolean]
  isolate: [systemSlug: string | null]
}>()

const { t, n } = useI18n()

/**
 * "Cardiovascular System" truncates in a 16rem column, and the heading already
 * says these are body systems, so the English suffix is dropped on screen and
 * kept for assistive tech and the tooltip. Bangla names end in তন্ত্র as one
 * word and are shown whole.
 */
function shortName(name: string): string {
  const short = name.replace(/\s+system$/i, '')
  return short === '' ? name : short
}
</script>

<template>
  <section aria-labelledby="atlas-systems-heading" data-testid="atlas-systems">
    <SectionLabel id="atlas-systems-heading" tag="h2">{{
      t('atlas.systems.heading')
    }}</SectionLabel>

    <ul class="mt-3 space-y-1">
      <li
        v-for="system in systems"
        :key="system.slug"
        class="group flex items-center gap-2 rounded-tile px-2 py-1.5 transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)]"
        :class="{
          'bg-[var(--color-accent-soft)] hover:bg-[var(--color-accent-soft)]':
            isolatedSystem === system.slug,
          'opacity-60': hiddenSystems.includes(system.slug),
        }"
        :data-testid="`atlas-system-${system.slug}`"
      >
        <span
          class="size-2.5 shrink-0 rounded-full ring-2 ring-[var(--color-surface)]"
          :style="{ backgroundColor: system.color }"
          aria-hidden="true"
        />
        <span
          class="line-clamp-2 min-w-0 flex-1 text-ui leading-snug font-medium break-words text-[var(--color-ink)]"
          :title="system.name"
        >
          <span aria-hidden="true">{{ shortName(system.name) }}</span>
          <span class="sr-only">{{ system.name }}</span>
        </span>
        <span
          class="text-[0.75rem] tabular-nums text-[var(--color-ink-muted)]"
          :aria-label="
            t('atlas.systems.count', { count: counts?.[system.slug] ?? system.organCount })
          "
        >
          {{ n(counts?.[system.slug] ?? system.organCount) }}
        </span>
        <UiButton
          size="sm"
          variant="ghost"
          :icon="hiddenSystems.includes(system.slug) ? 'eye-off' : 'eye'"
          :aria-label="
            hiddenSystems.includes(system.slug)
              ? t('atlas.systems.show', { system: system.name })
              : t('atlas.systems.hide', { system: system.name })
          "
          :aria-pressed="hiddenSystems.includes(system.slug) ? 'false' : 'true'"
          data-testid="atlas-system-visibility"
          @click="emit('set-visible', system.slug, hiddenSystems.includes(system.slug))"
        />
        <UiButton
          size="sm"
          :variant="isolatedSystem === system.slug ? 'soft' : 'ghost'"
          icon="focus"
          :aria-label="
            isolatedSystem === system.slug
              ? t('atlas.systems.stop_isolating', { system: system.name })
              : t('atlas.systems.isolate', { system: system.name })
          "
          :aria-pressed="isolatedSystem === system.slug ? 'true' : 'false'"
          data-testid="atlas-system-isolate"
          @click="emit('isolate', isolatedSystem === system.slug ? null : system.slug)"
        />
      </li>
    </ul>
  </section>
</template>

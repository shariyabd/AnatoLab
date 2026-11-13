<script setup lang="ts">
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton, UiCard, UiEmptyState, UiPageHeader } from '@/Components/Ui'
import type { SimulationCard } from '@/types/simulations'
import { useI18n } from '@/i18n'

/**
 * The simulation picker (PRD §14), restyled in handover 18.
 *
 * Every card is a published simulation. Nothing here parses a configuration —
 * `SimulationSummaryResource` does not send one — so one malformed simulation
 * breaks its own run and not this list. The organ thumbnail is the file that
 * ships under public/images/organs; a missing one falls back to the organ's
 * accent colour.
 */
defineProps<{
  simulations: SimulationCard[]
}>()

const { t } = useI18n()

const failed = ref<ReadonlySet<string>>(new Set())

function onImageError(slug: string): void {
  failed.value = new Set([...failed.value, slug])
}
</script>

<template>
  <Head :title="t('simulations.head_title')" />

  <UiPageHeader
    :eyebrow="t('simulations.index.eyebrow')"
    :title="t('simulations.index.title')"
    :lead="t('simulations.index.lead')"
  />

  <ul v-if="simulations.length > 0" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    <li v-for="simulation in simulations" :key="simulation.slug">
      <UiCard :href="`/simulations/${simulation.slug}`" padding="none" class="group h-full">
        <div
          class="relative flex h-40 items-center justify-center overflow-hidden rounded-t-card bg-[var(--color-surface-sunk)]"
        >
          <div
            class="absolute inset-0 opacity-60"
            :style="{
              background: `radial-gradient(circle at 50% 60%, color-mix(in srgb, ${simulation.organ.accentColor} 22%, transparent), transparent 70%)`,
            }"
            aria-hidden="true"
          />
          <img
            v-if="!failed.has(simulation.organ.slug)"
            :src="`/images/organs/${simulation.organ.slug}.webp`"
            alt=""
            class="relative h-32 w-32 object-contain transition-transform duration-[var(--duration-slow)] ease-[var(--ease-atelier)] group-hover:scale-105 motion-reduce:transform-none"
            loading="lazy"
            decoding="async"
            @error="onImageError(simulation.organ.slug)"
          />
          <span
            v-else
            class="relative size-16 rounded-full"
            :style="{ backgroundColor: simulation.organ.accentColor }"
            aria-hidden="true"
          />
        </div>

        <div class="p-5 sm:p-6">
          <SectionLabel :dot-color="simulation.organ.accentColor">
            {{ simulation.organ.name }}
          </SectionLabel>
          <h2 class="mt-2 font-display text-[1.3125rem] leading-snug font-semibold">
            {{ simulation.title }}
          </h2>
          <p
            v-if="simulation.description"
            class="mt-2 text-ui leading-relaxed text-[var(--color-ink-soft)]"
          >
            {{ simulation.description }}
          </p>
          <p
            class="mt-4 inline-flex items-center gap-1.5 text-ui font-medium text-[var(--color-accent-ink)]"
          >
            {{ t('simulations.index.run') }}
            <Icon
              name="arrow-right"
              class="size-4 transition-transform duration-[var(--duration-quick)] group-hover:translate-x-0.5 motion-reduce:transform-none"
            />
          </p>
        </div>
      </UiCard>
    </li>
  </ul>

  <UiCard v-else>
    <UiEmptyState
      icon="activity"
      :title="t('simulations.index.empty_title')"
      :description="t('simulations.index.empty_body')"
    >
      <template #actions>
        <UiButton href="/explore" icon="cube">{{ t('simulations.index.explore') }}</UiButton>
      </template>
    </UiEmptyState>
  </UiCard>
</template>

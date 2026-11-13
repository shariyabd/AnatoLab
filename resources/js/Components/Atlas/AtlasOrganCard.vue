<script setup lang="ts">
import { ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiButton, UiEmptyState, UiSkeleton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AtlasOrgan } from '@/types/atlas'

/**
 * The selected organ: portrait, name, tagline, three key facts, structure
 * count, and the ways onward — the organ viewer, the Living Body, and a
 * practice quiz.
 *
 * Everything comes translated from the server except this card's own labels.
 * A taxonomy draft (drawn in the body, not yet in the library) shows its name
 * and a "coming soon" note instead of the library links; the Living Body link
 * stays, because the body it shows is the same one drawn here. The quiz
 * button is hidden when the assessment endpoint is not there, never shown
 * dead. An illustrative organ (procedural geometry, handover 19 D7) says so.
 */
const props = withDefaults(
  defineProps<{
    organ: AtlasOrgan | null
    practiceAvailable?: boolean
    practiceStarting?: boolean
    /** An `atlas.practice.*` key from useBodyAtlasPractice, or null. */
    practiceError?: string | null
    /** The organ's model failed to load; the copy still stands. */
    modelFailed?: boolean
  }>(),
  { practiceAvailable: true, practiceStarting: false, practiceError: null, modelFailed: false },
)

const emit = defineEmits<{
  practice: [slug: string]
  close: []
}>()

const { t } = useI18n()

const imageState = ref<'loading' | 'loaded' | 'failed'>('loading')

watch(
  () => props.organ?.thumbnailUrl,
  () => {
    imageState.value = 'loading'
  },
)
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] shadow-card"
    aria-live="polite"
    data-testid="atlas-organ-card"
  >
    <div v-if="organ" :key="organ.slug" class="atelier-rise-in p-5">
      <div class="flex items-start gap-4">
        <div class="relative size-20 shrink-0 sm:size-24">
          <template v-if="organ.thumbnailUrl && imageState !== 'failed'">
            <UiSkeleton
              v-if="imageState === 'loading'"
              class="absolute inset-0"
              width="100%"
              height="100%"
              rounded="full"
            />
            <img
              :src="organ.thumbnailUrl"
              alt=""
              class="size-full rounded-full bg-[var(--color-surface-sunk)] object-contain p-1"
              :class="imageState === 'loading' ? 'opacity-0' : 'atelier-fade-in'"
              decoding="async"
              data-testid="atlas-organ-thumbnail"
              @load="imageState = 'loaded'"
              @error="imageState = 'failed'"
            />
          </template>
          <span
            v-else
            class="flex size-full items-center justify-center rounded-full"
            :style="{
              backgroundColor: `color-mix(in srgb, ${organ.accentColor} 18%, var(--color-surface))`,
            }"
            aria-hidden="true"
          >
            <span class="size-5 rounded-full" :style="{ backgroundColor: organ.accentColor }" />
          </span>
        </div>

        <div class="min-w-0 flex-1">
          <SectionLabel :dot-color="organ.system.color">{{ organ.system.name }}</SectionLabel>
          <h2
            class="mt-1.5 font-display text-[1.75rem] leading-tight font-semibold text-[var(--color-ink)]"
          >
            {{ organ.name }}
          </h2>
          <p
            v-if="organ.tagline"
            class="mt-1 font-body text-[1rem] italic leading-snug text-[var(--color-ink-soft)]"
          >
            {{ organ.tagline }}
          </p>
        </div>

        <UiButton
          size="sm"
          variant="ghost"
          icon="close"
          :aria-label="t('atlas.card.close')"
          class="-mt-1 -mr-2"
          data-testid="atlas-card-close"
          @click="emit('close')"
        />
      </div>

      <div v-if="organ.illustrative || !organ.published" class="mt-4 flex flex-wrap gap-2">
        <UiBadge
          v-if="organ.illustrative"
          tone="info"
          size="sm"
          icon="info"
          :title="t('atlas.card.illustrative_note')"
          data-testid="atlas-illustrative"
        >
          {{ t('atlas.card.illustrative') }}
        </UiBadge>
        <UiBadge v-if="!organ.published" tone="neutral" size="sm" icon="clock">
          {{ t('atlas.card.coming_soon_title') }}
        </UiBadge>
      </div>

      <template v-if="organ.keyFacts.length > 0">
        <h3 class="sr-only">{{ t('atlas.card.key_facts') }}</h3>
        <dl
          class="mt-5 divide-y divide-[var(--color-hairline)] border-y border-[var(--color-hairline)]"
        >
          <div
            v-for="fact in organ.keyFacts"
            :key="fact.label"
            class="grid grid-cols-[minmax(6.5rem,auto)_1fr] items-baseline gap-x-4 py-2.5"
          >
            <dt class="flex items-center gap-2 text-ui text-[var(--color-ink-soft)]">
              <Icon :name="fact.icon" class="size-4 shrink-0 self-center" />
              <span>{{ fact.label }}</span>
            </dt>
            <dd class="text-right text-ui font-medium text-[var(--color-ink)]">{{ fact.value }}</dd>
          </div>
        </dl>
      </template>

      <p
        v-if="organ.published && organ.structureCount > 0"
        class="mt-4 flex items-center gap-2 text-ui text-[var(--color-ink-soft)]"
      >
        <Icon name="map-pin" class="size-4 shrink-0" />
        <span>{{ t('atlas.card.structures', { count: organ.structureCount }) }}</span>
      </p>

      <p
        v-if="organ.illustrative"
        class="mt-3 text-[0.8125rem] leading-snug text-[var(--color-ink-muted)]"
      >
        {{ t('atlas.card.illustrative_note') }}
      </p>

      <p
        v-if="!organ.published"
        class="mt-3 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2 text-ui text-[var(--color-ink-soft)]"
        data-testid="atlas-coming-soon"
      >
        {{ t('atlas.card.coming_soon') }}
      </p>

      <p
        v-if="modelFailed"
        class="mt-3 rounded-tile bg-[var(--color-warning-soft)] px-3 py-2 text-ui text-[var(--color-warning-ink)]"
      >
        {{ t('atlas.card.model_failed') }}
      </p>

      <div class="mt-5 flex flex-col gap-2">
        <UiButton
          v-if="organ.published"
          :href="`/explore/${organ.slug}`"
          icon-right="arrow-right"
          block
          data-testid="atlas-explore-link"
        >
          {{ t('atlas.card.explore') }}
        </UiButton>
        <UiButton
          :href="`/living-body?organ=${encodeURIComponent(organ.slug)}`"
          :variant="organ.published ? 'secondary' : 'primary'"
          icon="activity"
          block
          data-testid="atlas-living-link"
        >
          {{ t('atlas.card.living') }}
        </UiButton>
        <UiButton
          v-if="organ.published && practiceAvailable"
          variant="secondary"
          icon="graduation-cap"
          block
          :loading="practiceStarting"
          data-testid="atlas-practice"
          @click="emit('practice', organ.slug)"
        >
          {{ t('atlas.card.practice') }}
        </UiButton>
        <p v-if="practiceError" class="text-ui text-[var(--color-danger-ink)]" role="alert">
          {{ t(practiceError) }}
        </p>
      </div>
    </div>

    <UiEmptyState
      v-else
      compact
      icon="body"
      :title="t('atlas.card.empty_title')"
      :description="t('atlas.card.empty_description')"
    />
  </section>
</template>

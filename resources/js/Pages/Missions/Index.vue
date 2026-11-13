<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import {
  UiBadge,
  UiCard,
  UiEmptyState,
  UiPageHeader,
  UiSegmented,
  UiButton,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { MissionCard, MissionType } from '@/types/missions'

/**
 * The mission picker.
 *
 * Every card here is a mission a student can actually run —
 * `MissionService::listPublished()` filters on the same conditions that serve
 * the run, including that every step resolves to a published structure, so a
 * card can never open onto a 404. The type filter is local: it only narrows a
 * list already on the page.
 */
const props = defineProps<{
  missions: MissionCard[]
}>()

const { t } = useI18n()

type TypeFilter = 'all' | MissionType

const type = ref<TypeFilter>('all')

const typeOptions = computed<UiOption<TypeFilter>[]>(() => [
  { value: 'all', label: t('missions.index.type_all') },
  { value: 'trace_pathway', label: t('missions.index.type_trace_pathway'), icon: 'route' },
  { value: 'identify', label: t('missions.index.type_identify'), icon: 'target' },
])

const visible = computed(() =>
  type.value === 'all'
    ? props.missions
    : props.missions.filter((mission) => mission.type === type.value),
)
</script>

<template>
  <Head :title="t('missions.head_title')" />

  <div>
    <UiPageHeader
      :eyebrow="t('missions.index.eyebrow')"
      :title="t('missions.index.title')"
      :lead="t('missions.index.lead')"
    />

    <div v-if="missions.length > 0" class="-mx-4 mb-6 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
      <UiSegmented
        class="w-max"
        v-model="type"
        :options="typeOptions"
        :label="t('missions.index.type_filter')"
        size="sm"
      />
    </div>

    <ul v-if="visible.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <li v-for="mission in visible" :key="mission.slug">
        <UiCard
          :href="`/missions/${mission.slug}`"
          padding="none"
          class="group h-full overflow-hidden"
        >
          <div class="flex h-full flex-col p-5">
            <div class="flex items-start gap-4">
              <div
                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-tile bg-[var(--color-surface-sunk)]"
                aria-hidden="true"
              >
                <img
                  v-if="mission.organ.thumbnailUrl"
                  :src="mission.organ.thumbnailUrl"
                  alt=""
                  loading="lazy"
                  decoding="async"
                  class="size-full object-contain p-1 transition-transform duration-[var(--duration-slow)] ease-[var(--ease-atelier)] group-hover:scale-105 motion-reduce:transform-none"
                />
                <span
                  v-else
                  class="size-5 rounded-full"
                  :style="{ backgroundColor: mission.organ.accentColor }"
                />
              </div>
              <div class="min-w-0">
                <p class="text-[0.75rem] font-medium text-[var(--color-ink-soft)]">
                  {{ mission.organ.name }}
                </p>
                <h2 class="mt-0.5 font-display text-[1.1875rem] leading-snug font-semibold">
                  {{ mission.title }}
                </h2>
              </div>
            </div>

            <p
              v-if="mission.description"
              class="mt-3 line-clamp-2 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
            >
              {{ mission.description }}
            </p>

            <div class="mt-auto flex flex-wrap gap-1.5 pt-4">
              <UiBadge
                tone="accent"
                size="sm"
                :icon="mission.type === 'trace_pathway' ? 'route' : 'target'"
              >
                {{ mission.typeLabel }}
              </UiBadge>
              <UiBadge size="sm">{{
                t('missions.meta.steps', { count: mission.stepCount })
              }}</UiBadge>
              <UiBadge size="sm" icon="star">{{
                t('missions.meta.points_short', { count: mission.maxScore })
              }}</UiBadge>
              <UiBadge size="sm">{{
                t('missions.meta.level', { level: mission.difficulty })
              }}</UiBadge>
            </div>
          </div>
        </UiCard>
      </li>
    </ul>

    <UiEmptyState
      v-else-if="missions.length > 0"
      icon="filter"
      :title="t('missions.index.empty_type_title')"
      :description="t('missions.index.empty_type_body')"
    >
      <template #actions>
        <UiButton variant="secondary" @click="type = 'all'">{{
          t('missions.index.show_all')
        }}</UiButton>
      </template>
    </UiEmptyState>

    <UiEmptyState
      v-else
      icon="route"
      :title="t('missions.index.empty_title')"
      :description="t('missions.index.empty_body')"
    >
      <template #actions>
        <UiButton href="/explore" icon="compass">{{ t('missions.index.explore') }}</UiButton>
      </template>
    </UiEmptyState>
  </div>
</template>

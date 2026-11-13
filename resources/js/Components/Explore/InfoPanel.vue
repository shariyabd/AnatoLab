<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton, UiEmptyState, UiSkeleton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { OrganDto, OrganEditorial, OrganPathways } from '@/types/explore'

/**
 * The organ overview — the "THE HEART" card of the reference.
 * Handover 05; rebuilt to the atelier language by handover 15 Phase 5; given
 * its editorial copy and real calls to action by handover 18 (W2-EXPLORE).
 *
 * Display only: no fetching, no branching on business rules
 * (docs/engineering.md §4). The two actions that talk to the server — Quiz me
 * and Flashcards — are emitted, and the page runs them and reports back
 * through `quizBusy` / `flashcardsBusy` and the `*Available` flags.
 *
 * **Every link is one the server has already said it can serve.** "Start
 * lesson" opens the organ's easiest published lesson and the mission links
 * are the runnable missions on this organ (`pathways`, from
 * `OrganPathwayService`); both are hidden when there are none. "Open in Body
 * Atlas" appears only for organs the atlas can place. Quiz me and Flashcards
 * are hidden by the page once their endpoint answers 404. Hide, don't stub.
 *
 * **Editorial copy is optional per block.** Each of the tagline, key facts,
 * medical importance and did-you-know is `v-if`-guarded: an organ with partial
 * copy shows less, never invented text.
 */
const props = withDefaults(
  defineProps<{
    organ: OrganDto | null
    /** The body system this organ belongs to. */
    bodySystemName?: string | null
    /** The circular portrait; null until a render exists. */
    thumbnailUrl?: string | null
    editorial?: OrganEditorial | null
    pathways?: OrganPathways | null
    inAtlas?: boolean
    quizAvailable?: boolean
    flashcardsAvailable?: boolean
    quizBusy?: boolean
    flashcardsBusy?: boolean
    /** A structure is selected, so Flashcards adds that one rather than the organ's. */
    flashcardsTarget?: string | null
    /** The organ is being switched; the panel shows its skeleton. */
    loading?: boolean
    /** A body story exists, so "Hear its story" is offered (handover 19). */
    hasStory?: boolean
  }>(),
  {
    bodySystemName: null,
    thumbnailUrl: null,
    editorial: null,
    pathways: null,
    inAtlas: false,
    quizAvailable: true,
    flashcardsAvailable: true,
    quizBusy: false,
    flashcardsBusy: false,
    flashcardsTarget: null,
    loading: false,
    hasStory: false,
  },
)

defineEmits<{
  (event: 'play-tour'): void
  (event: 'quiz'): void
  (event: 'flashcards'): void
  (event: 'hear-story'): void
}>()

const { t } = useI18n()

const keyFacts = computed(() => props.editorial?.keyFacts ?? [])

/**
 * A 404 on the portrait drops it rather than showing a broken-image glyph
 * beside the organ's name.
 */
const thumbnailBroken = ref(false)

watch(
  () => props.thumbnailUrl,
  () => (thumbnailBroken.value = false),
)

/**
 * A tour is a choreography over the organ's structures, so an organ with none
 * has nothing to play and the control is not offered. This is the same test
 * the viewer applies before emitting `capability:degraded` for `animation`.
 */
const canPlayTour = computed(() => (props.organ?.structures.length ?? 0) > 0)

const hasStructures = computed(() => (props.organ?.structures.length ?? 0) > 0)

const lesson = computed(() => props.pathways?.firstLesson ?? null)
const missions = computed(() => props.pathways?.missions ?? [])

const flashcardsHint = computed(() =>
  props.flashcardsTarget === null
    ? t('explore.info.flashcards_hint_all')
    : t('explore.info.flashcards_hint_one', { name: props.flashcardsTarget }),
)
</script>

<template>
  <section
    v-if="loading"
    class="space-y-4 rounded-card bg-[var(--color-surface)] p-5 shadow-card"
    aria-busy="true"
    :aria-label="t('explore.info.loading_label')"
  >
    <UiSkeleton width="40%" height="0.75rem" />
    <div class="flex items-start gap-4">
      <div class="flex-1 space-y-2">
        <UiSkeleton width="70%" height="2.5rem" />
        <UiSkeleton width="50%" height="1rem" />
      </div>
      <UiSkeleton width="5rem" height="5rem" rounded="full" />
    </div>
    <UiSkeleton :lines="3" />
    <UiSkeleton height="8rem" rounded="card" />
  </section>

  <section
    v-else-if="organ"
    class="rounded-card bg-[var(--color-surface)] p-5 shadow-card sm:p-6"
    aria-labelledby="info-organ-heading"
  >
    <div class="flex items-start gap-4">
      <div class="min-w-0 flex-1">
        <SectionLabel :dot-color="organ.accentColor">
          {{ t('explore.info.eyebrow', { organ: organ.name }) }}
        </SectionLabel>

        <h2
          id="info-organ-heading"
          class="mt-2 font-display text-[2.125rem] leading-[1.05] font-semibold break-words sm:text-[2.5rem] [&:lang(bn)]:text-[1.875rem] [&:lang(bn)]:leading-[1.35] sm:[&:lang(bn)]:text-[2.125rem]"
        >
          {{ organ.name }}
        </h2>

        <p
          v-if="editorial?.tagline"
          class="mt-1.5 font-body text-subtitle italic text-[var(--color-ink-soft)]"
        >
          {{ editorial.tagline }}
        </p>
        <p
          v-else-if="organ.scientificName"
          class="mt-1.5 font-body text-subtitle italic text-[var(--color-ink-soft)]"
        >
          {{ organ.scientificName }}
        </p>

        <p v-if="bodySystemName" class="mt-1 text-xs text-[var(--color-ink-muted)]">
          {{ bodySystemName }}
        </p>
      </div>

      <span
        v-if="thumbnailUrl && !thumbnailBroken"
        class="flex size-16 shrink-0 items-center sm:size-20 justify-center overflow-hidden rounded-full bg-[var(--color-surface-sunk)] shadow-[inset_0_0_0_1px_var(--color-hairline)]"
      >
        <img
          :src="thumbnailUrl"
          alt=""
          class="size-full object-contain p-1"
          loading="lazy"
          decoding="async"
          @error="thumbnailBroken = true"
        />
      </span>
    </div>

    <p v-if="organ.description" class="mt-4 font-body text-body text-[var(--color-ink-soft)]">
      {{ organ.description }}
    </p>

    <template v-if="keyFacts.length > 0">
      <div class="mt-5 border-t border-[var(--color-hairline)] pt-4">
        <SectionLabel tag="h3">{{ t('explore.info.key_facts') }}</SectionLabel>

        <dl class="mt-2 divide-y divide-[var(--color-hairline)]">
          <div
            v-for="fact in keyFacts"
            :key="fact.label"
            class="grid grid-cols-[1.25rem_minmax(5.5rem,auto)_1fr] items-baseline gap-x-2.5 py-2"
          >
            <Icon
              :name="fact.icon"
              class="size-4 translate-y-0.5 self-start text-[var(--color-accent-strong)]"
            />
            <dt class="text-ui text-[var(--color-ink-soft)]">{{ fact.label }}</dt>
            <dd class="text-ui text-[var(--color-ink)]">{{ fact.value }}</dd>
          </div>
        </dl>
      </div>
    </template>

    <div
      v-if="editorial?.medicalImportance"
      class="mt-4 flex gap-3 rounded-tile bg-[var(--color-info-soft)] p-3.5"
    >
      <Icon name="stethoscope" class="mt-0.5 size-4 shrink-0 text-[var(--color-info-ink)]" />
      <div>
        <h3 class="text-ui font-semibold text-[var(--color-ink)]">
          {{ t('explore.info.medical_importance') }}
        </h3>
        <p class="mt-0.5 font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]">
          {{ editorial.medicalImportance }}
        </p>
      </div>
    </div>

    <div
      v-if="editorial?.didYouKnow"
      class="mt-3 flex gap-3 rounded-tile border border-[var(--color-note-edge)] bg-[var(--color-note)] p-3.5"
    >
      <Icon name="lightbulb" class="mt-0.5 size-4 shrink-0 text-[var(--color-warning-ink)]" />
      <div>
        <h3 class="text-ui font-semibold text-[var(--color-ink)]">
          {{ t('explore.info.did_you_know') }}
        </h3>
        <p class="mt-0.5 font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]">
          {{ editorial.didYouKnow }}
        </p>
      </div>
    </div>

    <div class="mt-5 space-y-2.5">
      <UiButton
        v-if="lesson"
        :href="`/lessons/${lesson.slug}`"
        size="lg"
        block
        icon-right="arrow-right"
        :title="
          t('explore.info.lesson_title', { title: lesson.title, minutes: lesson.estimatedMinutes })
        "
      >
        {{ t('explore.info.start_lesson') }}
      </UiButton>

      <div
        v-if="(quizAvailable || flashcardsAvailable) && hasStructures"
        class="grid grid-cols-2 gap-2.5"
      >
        <UiButton
          v-if="quizAvailable"
          variant="secondary"
          icon="target"
          :loading="quizBusy"
          :class="flashcardsAvailable ? '' : 'col-span-2'"
          :title="t('explore.info.quiz_hint')"
          @click="$emit('quiz')"
        >
          {{ t('explore.info.quiz_me') }}
        </UiButton>
        <UiButton
          v-if="flashcardsAvailable"
          variant="secondary"
          icon="cards"
          :loading="flashcardsBusy"
          :class="quizAvailable ? '' : 'col-span-2'"
          :title="flashcardsHint"
          @click="$emit('flashcards')"
        >
          {{ t('explore.info.flashcards') }}
        </UiButton>
      </div>

      <div class="flex flex-wrap gap-x-1 gap-y-1 pt-0.5">
        <UiButton
          v-if="inAtlas"
          variant="ghost"
          size="sm"
          icon="body"
          :href="`/atlas?organ=${organ.slug}`"
        >
          {{ t('explore.info.open_atlas') }}
        </UiButton>
        <UiButton
          v-if="canPlayTour"
          variant="ghost"
          size="sm"
          icon="play"
          @click="$emit('play-tour')"
        >
          {{ t('explore.info.guided_tour') }}
        </UiButton>
        <UiButton
          v-if="hasStory"
          variant="ghost"
          size="sm"
          icon="volume"
          data-hear-story
          @click="$emit('hear-story')"
        >
          {{ t('explore.info.hear_story') }}
        </UiButton>
      </div>

      <div v-if="missions.length > 0" class="border-t border-[var(--color-hairline)] pt-3">
        <SectionLabel tag="h3">{{ t('explore.info.missions') }}</SectionLabel>
        <ul class="mt-1.5 space-y-0.5">
          <li v-for="mission in missions" :key="mission.slug">
            <UiButton
              variant="ghost"
              size="sm"
              icon="flag"
              :href="`/missions/${mission.slug}`"
              class="w-full justify-start!"
              :title="`${mission.title} · ${mission.typeLabel}`"
            >
              <span class="min-w-0 truncate">{{ mission.title }}</span>
              <span class="ml-auto shrink-0 text-xs font-normal text-[var(--color-ink-muted)]">
                <span class="max-sm:hidden">{{ mission.typeLabel }} · </span
                >{{ t('explore.info.mission_steps', { count: mission.stepCount }) }}
              </span>
            </UiButton>
          </li>
        </ul>
      </div>
    </div>
  </section>

  <UiEmptyState
    v-else
    icon="cube"
    :title="t('explore.info.empty_title')"
    :description="t('explore.info.empty_description')"
  />
</template>

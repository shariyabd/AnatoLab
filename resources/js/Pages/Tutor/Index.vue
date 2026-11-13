<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import StudyPlanCard from '@/Components/Coach/StudyPlanCard.vue'
import TutorPanel from '@/Components/Tutor/TutorPanel.vue'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiPageHeader,
  UiSelect,
  UiSkeleton,
  type UiOption,
} from '@/Components/Ui'
import { useSound } from '@/composables/useSound'
import { useTutorI18n } from '@/composables/useTutorI18n'
import { useTutorPractice } from '@/composables/useTutorPractice'
import { useTutorSubject } from '@/composables/useTutorSubject'
import {
  agentKind,
  useTutorAgents,
  useTutorConversations,
  type AgentKind,
} from '@/composables/useTutorWorkspace'
import type { TutorAgent, TutorConversation } from '@/types/tutor'

/**
 * The tutor workspace — handover 18 (C3).
 *
 * Left: the four agents and what each does, the organ/structure the tutor is
 * anchored to, and past conversations. Centre: the chat. Right: the Study
 * Coach's plan. On a phone the same pieces stack with the chat second, right
 * under the context picker.
 *
 * It queries nothing itself: agents and history come from
 * useTutorWorkspace, structures from useTutorSubject (invariant 8).
 *
 * Handover 19: every string is a `tutor.*` key. A language switch is an
 * Inertia visit that keeps this page mounted, so the agents, the history and
 * the structure names — fetched, not props — are fetched again in the new
 * language.
 */
interface OrganSummary {
  id: string
  slug: string
  name: string
}

const props = defineProps<{ organs: OrganSummary[] }>()

function initialFromUrl(): { organ: string | null; structure: number | null } {
  try {
    const params = new URLSearchParams(window.location.search)
    const structure = Number(params.get('structure'))

    return {
      organ: params.get('organ'),
      structure: Number.isInteger(structure) && structure > 0 ? structure : null,
    }
  } catch {
    return { organ: null, structure: null }
  }
}

const { t, locale, speechLang } = useTutorI18n()

const fromUrl = initialFromUrl()
const initialOrgan =
  props.organs.find((organ) => organ.slug === fromUrl.organ)?.slug ?? props.organs[0]?.slug ?? null

const organSlug = ref<string | null>(initialOrgan)
const structureId = ref<number | null>(null)
let pendingStructure: number | null = initialOrgan === fromUrl.organ ? fromUrl.structure : null

const {
  structures,
  isLoading: structuresLoading,
  error: structuresError,
  loadStructures,
} = useTutorSubject()
const { agents, load: loadAgents } = useTutorAgents()
const history = useTutorConversations()
const { practiceAvailable, isStarting } = useTutorPractice()
const { play } = useSound()

const panel = ref<InstanceType<typeof TutorPanel> | null>(null)
const plan = ref<InstanceType<typeof StudyPlanCard> | null>(null)
const planSection = ref<HTMLElement | null>(null)

const organName = computed(
  () => props.organs.find((organ) => organ.slug === organSlug.value)?.name ?? null,
)

const structureName = computed(
  () =>
    structures.value.find((structure) => Number(structure.id) === structureId.value)?.name ?? null,
)

const organOptions = computed<UiOption<string>[]>(() =>
  props.organs.map((organ) => ({ value: organ.slug, label: organ.name })),
)

/** '' stands for "whole organ": UiSelect's model is string | number | null. */
const structureOptions = computed<UiOption<string | number>[]>(() => [
  { value: '', label: t('tutor.context.whole_organ') },
  ...structures.value.map((structure) => ({ value: Number(structure.id), label: structure.name })),
])

const organModel = computed<string | number | null>({
  get: () => organSlug.value,
  set: (value) => {
    organSlug.value = value === null || value === '' ? null : String(value)
  },
})

const structureModel = computed<string | number | null>({
  get: () => structureId.value ?? '',
  set: (value) => {
    structureId.value = value === null || value === '' ? null : Number(value)
  },
})

watch(
  organSlug,
  async (slug) => {
    structureId.value = null
    if (slug === null) return
    await loadStructures(slug)
    if (pendingStructure !== null) {
      if (structures.value.some((structure) => Number(structure.id) === pendingStructure)) {
        structureId.value = pendingStructure
      }
      pendingStructure = null
    }
  },
  { immediate: true },
)

onMounted(() => {
  void loadAgents()
  void history.load()
})

watch(locale, async () => {
  void loadAgents()
  void history.load()

  // Structure names come back in the new language; keep the selection.
  const slug = organSlug.value
  const selected = structureId.value
  if (slug === null) return
  await loadStructures(slug)
  if (
    selected !== null &&
    structures.value.some((structure) => Number(structure.id) === selected)
  ) {
    structureId.value = selected
  }
})

/* ---- Agents ----------------------------------------------------------- */

const AGENT_ICONS: Record<AgentKind, string> = {
  tutor: 'message',
  quizmaster: 'target',
  coach: 'compass',
  examiner: 'graduation-cap',
  other: 'bot',
}

interface AgentCard {
  agent: TutorAgent
  kind: AgentKind
  icon: string
}

const agentCards = computed<AgentCard[]>(() =>
  agents.value.map((agent) => {
    const kind = agentKind(agent)
    return { agent, kind, icon: AGENT_ICONS[kind] }
  }),
)

function scrollToPlan(): void {
  planSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function runAgent(kind: AgentKind): void {
  play('select')
  if (kind === 'tutor') panel.value?.focusInput()
  else if (kind === 'quizmaster') void panel.value?.quizMe()
  else if (kind === 'coach') {
    scrollToPlan()
    void plan.value?.refresh()
  }
}

/* ---- History ---------------------------------------------------------- */

const activeConversationId = ref<number | null>(null)

function onConversation(id: number): void {
  const isNew = activeConversationId.value !== id
  activeConversationId.value = id
  if (isNew && !history.conversations.value.some((conversation) => conversation.id === id)) {
    void history.load()
  }
}

async function openConversation(conversation: TutorConversation): Promise<void> {
  const full = await history.open(conversation.id)
  if (full === null) return

  if (full.contextType === 'organ' && full.contextId !== null) {
    const organ = props.organs.find((candidate) => candidate.id === String(full.contextId))
    if (organ !== undefined && organ.slug !== organSlug.value) {
      organSlug.value = organ.slug
      // Let the panel switch to that organ's thread before restoring into it.
      await nextTick()
    }
  } else if (full.contextType === 'structure' && full.contextId !== null) {
    if (structures.value.some((structure) => Number(structure.id) === full.contextId)) {
      structureId.value = full.contextId
    }
  }

  activeConversationId.value = full.id
  panel.value?.restoreConversation(full)
}

const CONTEXT_TYPES = ['organ', 'structure', 'lesson', 'general']

function contextLabel(type: string): string {
  return t(`tutor.history.context.${CONTEXT_TYPES.includes(type) ? type : 'general'}`)
}

function when(iso: string | null): string {
  if (iso === null) return ''
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return ''

  const minutes = Math.round((Date.now() - date.getTime()) / 60000)
  if (minutes < 1) return t('tutor.history.just_now')
  if (minutes < 60) return t('tutor.history.minutes_ago', { count: minutes })
  const hours = Math.round(minutes / 60)
  if (hours < 24) return t('tutor.history.hours_ago', { count: hours })
  const days = Math.round(hours / 24)
  if (days < 7) return t('tutor.history.days_ago', { count: days })

  // speechLang is the page's BCP 47 tag (bn-BD / en-GB): Bangla digits and month names.
  return date.toLocaleDateString(speechLang.value, {
    day: 'numeric',
    month: 'short',
  })
}
</script>

<template>
  <Head :title="t('tutor.head_title')" />

  <UiPageHeader
    :eyebrow="t('tutor.page.eyebrow')"
    :title="t('tutor.page.title')"
    :lead="t('tutor.page.lead')"
  />

  <div
    class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[17rem_minmax(0,1fr)] xl:grid-cols-[17rem_minmax(0,1fr)_20rem]"
  >
    <!-- Context -->
    <UiCard
      as="section"
      padding="sm"
      class="lg:col-start-1 lg:row-start-1 lg:self-start"
      aria-labelledby="tutor-context-heading"
    >
      <h2
        id="tutor-context-heading"
        class="atelier-eyebrow flex items-center gap-1.5 text-[var(--color-ink-muted)]"
      >
        <Icon name="crosshair" class="size-3.5" />
        {{ t('tutor.context.heading') }}
      </h2>

      <p v-if="organs.length === 0" class="mt-3 text-ui text-[var(--color-ink-soft)]">
        {{ t('tutor.context.no_organs') }}
      </p>

      <div v-else class="mt-3 space-y-3">
        <UiSelect
          id="tutor-organ"
          v-model="organModel"
          :label="t('tutor.context.organ')"
          :options="organOptions"
        />
        <UiSelect
          id="tutor-structure"
          v-model="structureModel"
          :label="t('tutor.context.structure')"
          :options="structureOptions"
          :disabled="structuresLoading || structures.length === 0"
          :error="structuresError"
          :hint="structuresLoading ? t('tutor.context.loading_structures') : null"
        />
      </div>
    </UiCard>

    <!-- Chat -->
    <div
      class="h-[36rem] min-h-0 lg:sticky lg:top-24 lg:col-start-2 lg:row-span-3 lg:row-start-1 lg:h-[calc(100dvh-8rem)] lg:min-h-[34rem]"
    >
      <TutorPanel
        ref="panel"
        :heading="t('tutor.message.tutor')"
        :organ-slug="organSlug"
        :organ-name="organName"
        :structure-id="structureId"
        :structure-name="structureName"
        @conversation="onConversation"
      />
    </div>

    <!-- Agents -->
    <section
      class="lg:col-start-1 lg:row-start-2 lg:self-start"
      aria-labelledby="tutor-agents-heading"
    >
      <h2
        id="tutor-agents-heading"
        class="atelier-eyebrow flex items-center gap-1.5 text-[var(--color-ink-muted)]"
      >
        <Icon name="users" class="size-3.5" />
        {{ t('tutor.agents.heading') }}
      </h2>
      <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
        <li v-for="card in agentCards" :key="card.agent.key">
          <UiCard padding="sm" class="h-full" :data-agent="card.kind">
            <div class="flex items-start gap-3">
              <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
                aria-hidden="true"
              >
                <Icon :name="card.icon" class="size-4.5" />
              </span>
              <div class="min-w-0">
                <h3 class="font-display text-[1rem] leading-tight font-semibold">
                  {{ card.agent.name }}
                </h3>
                <p class="text-[0.75rem] text-[var(--color-ink-muted)]">{{ card.agent.role }}</p>
              </div>
            </div>
            <p class="mt-2.5 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]">
              {{ card.agent.description }}
            </p>
            <div class="mt-3">
              <UiButton
                v-if="card.kind === 'tutor'"
                size="sm"
                variant="secondary"
                icon="message"
                @click="runAgent('tutor')"
              >
                {{ t('tutor.agents.ask') }}
              </UiButton>
              <UiButton
                v-else-if="card.kind === 'quizmaster' && practiceAvailable && organSlug"
                size="sm"
                variant="secondary"
                icon="target"
                :loading="isStarting"
                @click="runAgent('quizmaster')"
              >
                {{ t('tutor.agents.quiz_me_on', { name: structureName ?? organName ?? '' }) }}
              </UiButton>
              <UiButton
                v-else-if="card.kind === 'coach'"
                size="sm"
                variant="secondary"
                icon="compass"
                @click="runAgent('coach')"
              >
                {{ t('tutor.agents.see_plan') }}
              </UiButton>
              <UiButton
                v-else-if="card.kind === 'examiner'"
                size="sm"
                variant="secondary"
                icon="graduation-cap"
                href="/exams"
              >
                {{ t('tutor.agents.go_exams') }}
              </UiButton>
            </div>
          </UiCard>
        </li>
      </ul>
    </section>

    <!-- History -->
    <UiCard
      as="section"
      padding="sm"
      class="lg:col-start-1 lg:row-start-3 lg:self-start"
      aria-labelledby="tutor-history-heading"
    >
      <div class="flex items-center justify-between gap-2">
        <h2
          id="tutor-history-heading"
          class="atelier-eyebrow flex items-center gap-1.5 text-[var(--color-ink-muted)]"
        >
          <Icon name="history" class="size-3.5" />
          {{ t('tutor.history.heading') }}
        </h2>
        <UiButton
          variant="ghost"
          size="sm"
          icon="refresh"
          :aria-label="t('tutor.history.reload')"
          :disabled="history.isLoading.value"
          @click="history.load()"
        />
      </div>

      <div
        v-if="history.isLoading.value && history.conversations.value.length === 0"
        class="mt-3 space-y-2.5"
        data-history-loading
      >
        <UiSkeleton v-for="row in 3" :key="row" height="2.75rem" />
      </div>

      <UiEmptyState
        v-else-if="history.error.value"
        compact
        icon="alert"
        :title="t('tutor.history.error_title')"
        :description="history.error.value"
      >
        <template #actions>
          <UiButton size="sm" variant="secondary" @click="history.load()">{{
            t('tutor.history.try_again')
          }}</UiButton>
        </template>
      </UiEmptyState>

      <UiEmptyState
        v-else-if="history.conversations.value.length === 0"
        compact
        icon="message"
        :title="t('tutor.history.empty_title')"
        :description="t('tutor.history.empty_description')"
      />

      <ul v-else class="mt-3 space-y-1.5">
        <li v-for="conversation in history.conversations.value" :key="conversation.id">
          <button
            type="button"
            class="flex w-full items-start gap-2.5 rounded-tile px-2.5 py-2 text-left transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)] disabled:opacity-55"
            :class="conversation.id === activeConversationId ? 'bg-[var(--color-accent-soft)]' : ''"
            :aria-current="conversation.id === activeConversationId ? 'true' : undefined"
            :disabled="history.openingId.value !== null"
            @click="openConversation(conversation)"
          >
            <Icon
              :name="history.openingId.value === conversation.id ? 'loader' : 'message'"
              class="mt-0.5 size-4 shrink-0 text-[var(--color-ink-muted)]"
              :class="history.openingId.value === conversation.id ? 'animate-spin' : ''"
            />
            <span class="min-w-0 flex-1">
              <span class="line-clamp-2 text-[0.8125rem] font-medium text-[var(--color-ink)]">
                {{ conversation.title || t('tutor.history.untitled') }}
              </span>
              <span class="mt-1 flex items-center gap-2">
                <UiBadge size="sm">
                  {{ contextLabel(conversation.contextType) }}
                </UiBadge>
                <span class="text-[0.6875rem] text-[var(--color-ink-muted)]">
                  {{ when(conversation.updatedAt) }}
                </span>
              </span>
            </span>
          </button>
        </li>
      </ul>

      <p
        v-if="history.openError.value"
        class="mt-2 text-[0.75rem] text-[var(--color-danger-ink)]"
        role="alert"
      >
        {{ history.openError.value }}
      </p>
    </UiCard>

    <!-- Study coach -->
    <div
      ref="planSection"
      class="scroll-mt-24 lg:col-start-2 lg:row-start-4 xl:col-start-3 xl:row-span-3 xl:row-start-1 xl:self-start"
    >
      <StudyPlanCard ref="plan" />
    </div>
  </div>
</template>

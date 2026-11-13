<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge } from '@/Components/Ui'
import MarkdownText from '@/Components/Tutor/MarkdownText.vue'
import TutorSources from '@/Components/Tutor/TutorSources.vue'
import { countWords, parseMarkdown } from '@/Components/Tutor/markdown'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type { TutorTurn } from '@/types/tutor'

/**
 * One turn in the transcript.
 *
 * Display only — it queries nothing and decides nothing (invariant 8). The
 * follow-up chips emit rather than sending, so the panel stays the single place
 * that talks to the server.
 *
 * A reply that has just arrived can `animate`: it reveals word by word, capped
 * at about two and a half seconds however long it is. Screen readers get the
 * whole reply at once from a visually hidden copy; the animated copy is
 * aria-hidden, so nobody hears it stutter out a word at a time. Under reduced
 * motion there is no reveal at all.
 */
const props = withDefaults(
  defineProps<{
    turn: TutorTurn
    animate?: boolean
    reducedMotion?: boolean
  }>(),
  { animate: false, reducedMotion: false },
)

const emit = defineEmits<{
  (event: 'followUp', question: string): void
  (event: 'revealed'): void
}>()

const { t } = useTutorI18n()

const TICK_MS = 40
const MAX_TICKS = 60

const totalWords = computed(() => countWords(parseMarkdown(props.turn.content)))
const shown = ref<number | null>(null)
let timer: ReturnType<typeof setInterval> | null = null

const revealing = computed(() => shown.value !== null)

function finish(): void {
  if (timer !== null) clearInterval(timer)
  timer = null
  if (shown.value !== null) {
    shown.value = null
    emit('revealed')
  }
}

onMounted(() => {
  if (!props.animate || props.reducedMotion || props.turn.role !== 'assistant') return
  if (totalWords.value <= 3) return

  const step = Math.max(1, Math.ceil(totalWords.value / MAX_TICKS))
  shown.value = 0
  timer = setInterval(() => {
    const next = (shown.value ?? 0) + step
    if (next >= totalWords.value) finish()
    else shown.value = next
  }, TICK_MS)
})

onBeforeUnmount(() => {
  if (timer !== null) clearInterval(timer)
})

const badge = computed(() => {
  if (props.turn.task === 'hint') return t('tutor.message.badge_hint')
  if (props.turn.task === 'explain') return t('tutor.message.badge_explanation')
  return null
})

const offline = computed(() => props.turn.source === 'offline')
</script>

<template>
  <li v-if="turn.role === 'user'" class="flex justify-end" data-role="user">
    <div
      class="max-w-[85%] rounded-card rounded-br-md bg-[var(--color-accent-soft)] px-4 py-2.5 text-ui text-[var(--color-accent-ink)]"
    >
      <span class="sr-only">{{ t('tutor.message.you_said') }} </span>
      <p class="whitespace-pre-line">{{ turn.content }}</p>
    </div>
  </li>

  <li v-else class="flex gap-3" data-role="assistant" :aria-busy="revealing ? 'true' : undefined">
    <span
      class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)] shadow-card"
      aria-hidden="true"
    >
      <Icon name="bot" class="size-4" />
    </span>

    <div class="min-w-0 flex-1">
      <p class="flex flex-wrap items-center gap-2 text-[0.75rem] text-[var(--color-ink-muted)]">
        <span class="font-semibold text-[var(--color-ink)]">{{
          offline ? t('tutor.message.offline_tutor') : t('tutor.message.tutor')
        }}</span>
        <UiBadge v-if="badge" size="sm" tone="accent">{{ badge }}</UiBadge>
      </p>

      <div
        class="mt-1.5 rounded-card rounded-tl-md border border-[var(--color-hairline)] bg-[var(--color-surface)] px-4 py-3 font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink)] shadow-card"
      >
        <template v-if="revealing">
          <div class="sr-only"><MarkdownText :source="turn.content" /></div>
          <div aria-hidden="true" data-revealing>
            <MarkdownText :source="turn.content" :words="shown" />
          </div>
        </template>
        <MarkdownText v-else :source="turn.content" />

        <template v-if="!revealing">
          <p
            v-if="offline"
            class="mt-3 flex items-center gap-1.5 font-ui text-[0.75rem] text-[var(--color-ink-muted)]"
            data-offline-note
          >
            <Icon name="book" class="size-3.5" />
            {{ t('tutor.message.offline_note') }}
          </p>

          <TutorSources :sources="turn.sources ?? []" :source-note="turn.sourceNote ?? null" />
        </template>
      </div>

      <div
        v-if="!revealing && turn.followUps && turn.followUps.length > 0"
        class="mt-2.5 flex flex-wrap gap-2"
      >
        <button
          v-for="question in turn.followUps"
          :key="question"
          type="button"
          class="rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-3 py-1.5 text-left text-[0.8125rem] text-[var(--color-ink-soft)] transition-colors duration-[var(--duration-quick)] hover:border-[var(--color-accent)] hover:text-[var(--color-ink)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
          @click="emit('followUp', question)"
        >
          {{ question }}
        </button>
      </div>
    </div>
  </li>
</template>

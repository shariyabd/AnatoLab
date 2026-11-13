<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { optionLetter } from '@/Components/Quiz/optionLetter'
import { UiBadge, UiButton, UiCard, UiSwitch, UiTextarea } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type {
  AttemptVerdict,
  QuizOption,
  QuizQuestion,
  StructureDto,
  StructureId,
} from '@/types/quiz'

/**
 * The question, and every way of answering it.
 *
 * **It holds no answer.** `QuizQuestion` has no correctness field — the payload
 * never carries one (invariant 4). Options are coloured right or wrong only
 * from `verdict`, which the server returns after recording the attempt.
 *
 * **A spatial question is answerable without the canvas.** The structure list
 * is always in the tab order for keyboards and screen readers; "Answer from a
 * list" shows it on screen for anyone who would rather pick a name than a dot
 * (handover 18). It is off by default because a visible list of every name
 * narrows the question for everyone.
 *
 * **A hint's cost is stated before the hint is shown.** Asking for one opens
 * a short confirmation; only "Show the hint" reveals it and marks the attempt
 * hinted (mastery and XP weigh hinted answers less — docs/architecture.md §10).
 */
const props = defineProps<{
  question: QuizQuestion
  structures: readonly StructureDto[]
  disabled: boolean
  hintShown: boolean
  selectedOptionId: string | null
  verdict?: AttemptVerdict | null
}>()

const emit = defineEmits<{
  (event: 'pick-option', optionId: string): void
  (event: 'pick-structure', structureId: StructureId): void
  (event: 'answer-text', text: string): void
  (event: 'show-hint'): void
}>()

const { t, n, intlLocale } = useI18n()

const isSpatial = computed(() => props.question.type === 'spatial')
const isMcq = computed(() => props.question.type === 'mcq')
const isShortAnswer = computed(() => props.question.type === 'short_answer')

const TYPE_LABEL_KEY = {
  spatial: 'quiz.question.type.spatial',
  mcq: 'quiz.question.type.mcq',
  short_answer: 'quiz.question.type.short_answer',
} as const

/** Survives from question to question: a preference, not an answer. */
const listMode = ref(false)
const confirmingHint = ref(false)
const text = ref('')
/** The name picked from the list, so the list can show the verdict against it. */
const pickedStructureId = ref<StructureId | null>(null)

const sortedStructures = computed(() =>
  [...props.structures].sort((a, b) => a.name.localeCompare(b.name, intlLocale.value)),
)

watch(
  () => props.question.id,
  () => {
    confirmingHint.value = false
    text.value = ''
    pickedStructureId.value = null
  },
)

type OptionState = 'idle' | 'selected' | 'correct' | 'wrong' | 'muted'

function optionState(option: QuizOption): OptionState {
  const verdict = props.verdict ?? null

  if (verdict === null) return props.selectedOptionId === option.id ? 'selected' : 'idle'
  if (verdict.correctOptionId === option.id) return 'correct'
  if (props.selectedOptionId === option.id) return verdict.isCorrect ? 'correct' : 'wrong'
  return 'muted'
}

const OPTION_CLASSES: Record<OptionState, string> = {
  idle: 'border-[var(--color-hairline-strong)] bg-[var(--color-surface)] hover:border-[var(--color-accent-strong)] hover:bg-[var(--color-accent-soft)]',
  selected: 'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)]',
  correct: 'border-[var(--color-success-ink)] bg-[var(--color-success-soft)]',
  wrong: 'border-[var(--color-danger-ink)] bg-[var(--color-danger-soft)]',
  muted: 'border-[var(--color-hairline)] bg-[var(--color-surface)] opacity-70',
}

function pickStructure(structureId: StructureId): void {
  if (props.disabled) return

  pickedStructureId.value = structureId
  emit('pick-structure', structureId)
}

/**
 * The on-screen list mirrors the model after a verdict: the right structure in
 * green, a wrong pick in red. Read only from the server's verdict.
 */
function structureState(structureId: StructureId): OptionState {
  const verdict = props.verdict ?? null

  if (verdict === null) return pickedStructureId.value === structureId ? 'selected' : 'idle'
  if (verdict.correctStructureId === structureId) return 'correct'
  if (pickedStructureId.value === structureId) return verdict.isCorrect ? 'correct' : 'wrong'
  return 'muted'
}

/** `title` is an i18n key. */
const STRUCTURE_ICON: Partial<Record<OptionState, { name: string; title: string; tone: string }>> =
  {
    correct: {
      name: 'check-circle',
      title: 'quiz.question.icon_correct',
      tone: 'text-[var(--color-success-ink)]',
    },
    wrong: {
      name: 'x-circle',
      title: 'quiz.question.icon_yours',
      tone: 'text-[var(--color-danger-ink)]',
    },
  }

function submitText(): void {
  const answer = text.value.trim()
  if (answer === '' || props.disabled) return

  emit('answer-text', answer)
}

function revealHint(): void {
  confirmingHint.value = false
  emit('show-hint')
}
</script>

<template>
  <UiCard as="section" padding="md" aria-labelledby="quiz-question">
    <div class="flex flex-wrap items-center gap-2">
      <UiBadge tone="accent" size="sm" :icon="isSpatial ? 'crosshair' : isMcq ? 'list' : 'edit'">
        {{ t(TYPE_LABEL_KEY[question.type]) }}
      </UiBadge>
      <UiBadge size="sm">{{ t('quiz.question.level', { level: question.difficulty }) }}</UiBadge>
    </div>

    <h2
      id="quiz-question"
      class="mt-3 font-display text-[1.375rem] leading-snug font-semibold text-[var(--color-ink)]"
    >
      {{ question.question }}
    </h2>

    <!-- Spatial: click the model, or answer from a list. -->
    <div v-if="isSpatial" class="mt-4 space-y-3">
      <p class="flex items-center gap-2 text-[0.8125rem] text-[var(--color-ink-soft)]">
        <Icon name="crosshair" class="size-4" />
        {{ listMode ? t('quiz.question.click_model_or_list') : t('quiz.question.click_model') }}
      </p>

      <UiSwitch v-model="listMode" size="sm" :label="t('quiz.question.list_mode')" />

      <ul v-if="listMode" class="grid max-h-72 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-2">
        <li v-for="structure in sortedStructures" :key="structure.id">
          <button
            type="button"
            class="flex w-full cursor-pointer items-center gap-2 rounded-tile border px-3 py-2 text-left text-ui text-[var(--color-ink)] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-default"
            :class="OPTION_CLASSES[structureState(structure.id)]"
            :data-state="structureState(structure.id)"
            :disabled="disabled"
            @click="pickStructure(structure.id)"
          >
            <span class="min-w-0 flex-1">{{ structure.name }}</span>
            <Icon
              v-if="STRUCTURE_ICON[structureState(structure.id)]"
              :name="STRUCTURE_ICON[structureState(structure.id)]?.name ?? ''"
              :title="t(STRUCTURE_ICON[structureState(structure.id)]?.title ?? '')"
              class="size-4 shrink-0"
              :class="STRUCTURE_ICON[structureState(structure.id)]?.tone"
            />
          </button>
        </li>
      </ul>
      <!--
        The keyboard and screen-reader path when the list is not on screen.
        Visually hidden until focus enters it — a sighted keyboard user must see
        which structure they are about to answer with (WCAG 2.4.7).
      -->
      <ul
        v-else
        class="sr-only focus-within:not-sr-only focus-within:grid focus-within:max-h-72 focus-within:gap-1.5 focus-within:overflow-y-auto focus-within:pr-1 sm:focus-within:grid-cols-2"
        :aria-label="t('quiz.question.structures')"
      >
        <li v-for="structure in sortedStructures" :key="structure.id">
          <button
            type="button"
            class="w-full cursor-pointer rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-2 text-left text-ui text-[var(--color-ink)] transition-colors hover:border-[var(--color-accent-strong)] hover:bg-[var(--color-accent-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-default disabled:opacity-60"
            :disabled="disabled"
            @click="pickStructure(structure.id)"
          >
            {{ structure.name }}
          </button>
        </li>
      </ul>
    </div>

    <ul v-if="isMcq" class="mt-4 grid gap-2" :aria-label="t('quiz.question.choices')">
      <li v-for="(option, position) in question.options" :key="option.id">
        <button
          type="button"
          class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-tile border px-4 py-2.5 text-left text-ui text-[var(--color-ink)] transition-[border-color,background-color] duration-[var(--duration-quick)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-default"
          :class="OPTION_CLASSES[optionState(option)]"
          :data-state="optionState(option)"
          :disabled="disabled"
          :aria-pressed="selectedOptionId === option.id"
          @click="emit('pick-option', option.id)"
        >
          <span
            aria-hidden="true"
            class="flex size-7 shrink-0 items-center justify-center rounded-full border border-current text-label text-[var(--color-ink-soft)]"
          >
            {{ optionLetter(t, n, position) }}
          </span>
          <span class="min-w-0 flex-1">{{ option.label }}</span>
          <Icon
            v-if="optionState(option) === 'correct'"
            name="check-circle"
            :title="t('quiz.question.icon_correct')"
            class="size-5 shrink-0 text-[var(--color-success-ink)]"
          />
          <Icon
            v-else-if="optionState(option) === 'wrong'"
            name="x-circle"
            :title="t('quiz.question.icon_yours')"
            class="size-5 shrink-0 text-[var(--color-danger-ink)]"
          />
        </button>
      </li>
    </ul>

    <form v-if="isShortAnswer" class="mt-4 space-y-3" @submit.prevent="submitText">
      <UiTextarea
        id="answerText"
        v-model="text"
        :label="t('quiz.question.your_answer')"
        :rows="3"
        :maxlength="1000"
        :disabled="disabled"
      />
      <UiButton type="submit" icon="send" :disabled="disabled || text.trim() === ''">
        {{ t('quiz.question.submit') }}
      </UiButton>
    </form>

    <div v-if="question.hint !== null" class="mt-5 border-t border-[var(--color-hairline)] pt-4">
      <p
        v-if="hintShown"
        class="flex gap-2.5 rounded-tile bg-[var(--color-note)] px-4 py-3 text-ui text-[var(--color-ink)]"
      >
        <Icon name="lightbulb" class="mt-0.5 size-4 shrink-0 text-[var(--color-warning-ink)]" />
        <span>
          {{ question.hint }}
          <span class="mt-1 block text-[0.75rem] text-[var(--color-ink-soft)]">
            {{ t('quiz.question.hint_used') }}
          </span>
        </span>
      </p>

      <div
        v-else-if="confirmingHint"
        role="group"
        aria-labelledby="hint-cost"
        class="space-y-3 rounded-tile bg-[var(--color-warning-soft)] px-4 py-3"
      >
        <p id="hint-cost" class="text-[0.8125rem] text-[var(--color-warning-ink)]">
          {{ t('quiz.question.hint_cost') }}
        </p>
        <div class="flex flex-wrap gap-2">
          <UiButton size="sm" variant="secondary" icon="lightbulb" sound="open" @click="revealHint">
            {{ t('quiz.question.show_hint') }}
          </UiButton>
          <UiButton size="sm" variant="ghost" @click="confirmingHint = false">{{
            t('quiz.question.not_now')
          }}</UiButton>
        </div>
      </div>

      <UiButton
        v-else
        size="sm"
        variant="ghost"
        icon="lightbulb"
        :disabled="disabled"
        @click="confirmingHint = true"
      >
        {{ t('quiz.question.need_hint') }}
      </UiButton>
    </div>
  </UiCard>
</template>

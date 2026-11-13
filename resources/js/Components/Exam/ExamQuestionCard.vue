<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, UiButton, UiTextarea } from '@/Components/Ui'
import type { LocalAnswer } from '@/composables/useExamSession'
import { useI18n } from '@/i18n'
import type { ExamQuestion, PracticeFeedback, StructureDto } from '@/types/exams'

/**
 * One question and every way of answering it.
 *
 * It holds no answer key — `ExamQuestion` has none to hold (invariant 4). In
 * practice mode, once the server has graded the choice, `feedback` arrives
 * and the card marks the student's pick right or wrong and, on a miss, the
 * option whose label matches the `correctLabel` the server sent.
 *
 * Spatial questions show a **visible** structure list beside the 3D model: it
 * is the keyboard and screen-reader path to the same answer the canvas gives
 * (docs/architecture.md §5.4 rule 5), and the only path when WebGL is absent.
 */
const props = defineProps<{
  question: ExamQuestion
  number: number
  total: number
  structures: readonly StructureDto[]
  choice: LocalAnswer | undefined
  disabled: boolean
  saving: boolean
  feedback: PracticeFeedback | null
  practice: boolean
  organName?: string | null
}>()

const emit = defineEmits<{
  'choose-option': [optionId: string]
  'choose-structure': [structureId: string]
  'submit-text': [text: string]
}>()

const { t, n, intlLocale } = useI18n()

const levelLabel = computed(() => {
  const level = Math.min(3, Math.max(1, Math.round(props.question.difficulty)))

  return Number.isFinite(level) ? t(`exams.difficulty.${level}`) : t('exams.difficulty.fallback')
})

const sortedStructures = computed(() =>
  [...props.structures].sort((a, b) => a.name.localeCompare(b.name, intlLocale.value)),
)

const draft = ref(props.choice?.text ?? '')
watch(
  () => props.question.id,
  () => {
    draft.value = props.choice?.text ?? ''
  },
)

const savedText = computed(() => props.choice?.text ?? null)
const textDirty = computed(
  () => draft.value.trim() !== '' && draft.value.trim() !== savedText.value,
)

function optionState(
  optionId: string,
  label: string,
): 'idle' | 'chosen' | 'right' | 'wrong' | 'answer' {
  const chosen = props.choice?.optionId === optionId
  const verdict = props.feedback

  if (verdict === null) return chosen ? 'chosen' : 'idle'
  if (chosen) return verdict.wasCorrect ? 'right' : 'wrong'
  if (!verdict.wasCorrect && label === verdict.correctLabel) return 'answer'

  return 'idle'
}

function structureState(id: string): 'idle' | 'chosen' | 'right' | 'wrong' | 'answer' {
  const chosen = props.choice?.structureId === id
  const verdict = props.feedback

  if (verdict === null) return chosen ? 'chosen' : 'idle'
  if (chosen) return verdict.wasCorrect ? 'right' : 'wrong'
  if (!verdict.wasCorrect && verdict.correctStructureId === id) return 'answer'

  return 'idle'
}

const STATE_CLASSES = {
  idle: 'border-[var(--color-hairline)] bg-[var(--color-surface)] hover:border-[var(--color-hairline-strong)] hover:shadow-[var(--shadow-card)]',
  chosen:
    'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)] shadow-[var(--shadow-card)]',
  right: 'border-[var(--color-success-ink)] bg-[var(--color-success-soft)]',
  wrong: 'border-[var(--color-danger-ink)] bg-[var(--color-danger-soft)]',
  answer: 'border-[var(--color-success-ink)] border-dashed bg-[var(--color-surface)]',
} as const

const KEY_CLASSES = {
  idle: 'bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]',
  chosen: 'bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]',
  right: 'bg-[var(--color-success-ink)] text-[var(--color-on-accent)]',
  wrong: 'bg-[var(--color-danger-ink)] text-[var(--color-on-accent)]',
  answer: 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]',
} as const

const STRUCTURE_ICONS = {
  idle: { name: 'map-pin', tone: 'text-[var(--color-ink-muted)]' },
  chosen: { name: 'crosshair', tone: 'text-[var(--color-accent-ink)]' },
  right: { name: 'check', tone: 'text-[var(--color-success-ink)]' },
  wrong: { name: 'x', tone: 'text-[var(--color-danger-ink)]' },
  answer: { name: 'check', tone: 'text-[var(--color-success-ink)]' },
} as const

function submitText(): void {
  const text = draft.value.trim()
  if (text === '' || props.disabled) return
  emit('submit-text', text)
}
</script>

<template>
  <section class="space-y-6" :aria-labelledby="`exam-question-${question.id}`">
    <header class="space-y-3">
      <div class="flex flex-wrap items-center gap-2">
        <span class="atelier-eyebrow">{{ t('exams.question.number', { number, total }) }}</span>
        <UiBadge size="sm" tone="neutral" :icon="question.type === 'spatial' ? 'crosshair' : null">
          {{ t(`exams.question.type.${question.type}`) }}
        </UiBadge>
        <UiBadge size="sm" tone="info">{{ levelLabel }}</UiBadge>
        <UiBadge v-if="organName" size="sm" tone="accent">{{ organName }}</UiBadge>
      </div>

      <h2
        :id="`exam-question-${question.id}`"
        class="atelier-display text-[1.375rem] font-semibold leading-snug sm:text-[1.625rem]"
      >
        {{ question.question }}
      </h2>
    </header>

    <!-- Multiple choice -->
    <ul v-if="question.type === 'mcq'" class="grid gap-3" role="list">
      <li v-for="(option, position) in question.options" :key="option.id">
        <button
          type="button"
          class="group flex w-full cursor-pointer items-start gap-3.5 rounded-card border-2 px-4 py-3.5 text-left transition-[border-color,background-color,box-shadow,transform] duration-[var(--duration-quick)] ease-[var(--ease-atelier)] active:scale-[0.99] disabled:cursor-default motion-reduce:transform-none sm:px-5 sm:py-4"
          :class="STATE_CLASSES[optionState(option.id, option.label)]"
          :aria-pressed="choice?.optionId === option.id ? 'true' : 'false'"
          :disabled="disabled"
          :data-option-key="position + 1"
          @click="emit('choose-option', option.id)"
        >
          <span
            class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full text-[0.8125rem] font-semibold tabular-nums"
            :class="KEY_CLASSES[optionState(option.id, option.label)]"
            aria-hidden="true"
          >
            <Icon
              v-if="optionState(option.id, option.label) === 'right'"
              name="check"
              class="size-4"
            />
            <Icon
              v-else-if="optionState(option.id, option.label) === 'wrong'"
              name="x"
              class="size-4"
            />
            <template v-else>{{ n(position + 1) }}</template>
          </span>
          <span class="flex-1 text-[0.9375rem] leading-relaxed text-[var(--color-ink)]">
            {{ option.label }}
            <span
              v-if="optionState(option.id, option.label) === 'answer'"
              class="mt-1 block text-[0.75rem] font-semibold text-[var(--color-success-ink)]"
            >
              {{ t('exams.question.correct_answer') }}
            </span>
          </span>
        </button>
      </li>
    </ul>

    <!-- Short answer -->
    <form
      v-else-if="question.type === 'short_answer'"
      class="space-y-3"
      @submit.prevent="submitText"
    >
      <UiTextarea
        v-model="draft"
        :label="t('exams.question.your_answer')"
        :hint="practice ? t('exams.question.hint_practice') : t('exams.question.hint_exam')"
        :rows="4"
        :maxlength="1000"
        :disabled="disabled"
      />
      <div class="flex flex-wrap items-center gap-3">
        <UiButton type="submit" :loading="saving" :disabled="disabled || !textDirty" icon="check">
          {{
            practice
              ? t('exams.question.check')
              : savedText
                ? t('exams.question.update')
                : t('exams.question.save')
          }}
        </UiButton>
        <span
          v-if="savedText && !textDirty && !practice"
          class="text-[0.8125rem] text-[var(--color-success-ink)]"
        >
          {{ t('exams.question.saved') }}
        </span>
      </div>
    </form>

    <!-- Spatial: the visible, keyboard-reachable alternative to the canvas -->
    <div v-else class="space-y-3">
      <p class="text-ui text-[var(--color-ink-soft)]">
        {{ t('exams.question.spatial_prompt') }}
      </p>
      <fieldset>
        <legend class="atelier-eyebrow mb-2">
          {{
            organName
              ? t('exams.question.structures_of', { organ: organName })
              : t('exams.question.structures')
          }}
        </legend>
        <p v-if="sortedStructures.length === 0" class="text-ui text-[var(--color-ink-muted)]">
          {{ t('exams.question.no_structures') }}
        </p>
        <ul v-else class="grid gap-2 sm:grid-cols-2" role="list">
          <li v-for="structure in sortedStructures" :key="structure.id">
            <button
              type="button"
              class="flex w-full cursor-pointer items-center gap-2.5 rounded-tile border-2 px-3 py-2.5 text-left text-ui transition-[border-color,background-color] duration-[var(--duration-quick)] disabled:cursor-default"
              :class="STATE_CLASSES[structureState(structure.id)]"
              :aria-pressed="choice?.structureId === structure.id ? 'true' : 'false'"
              :disabled="disabled"
              @click="emit('choose-structure', structure.id)"
            >
              <Icon
                :name="STRUCTURE_ICONS[structureState(structure.id)].name"
                class="size-4 shrink-0"
                :class="STRUCTURE_ICONS[structureState(structure.id)].tone"
              />
              <span class="flex-1">{{ structure.name }}</span>
              <span
                v-if="structureState(structure.id) === 'answer'"
                class="text-[0.75rem] font-semibold text-[var(--color-success-ink)]"
              >
                {{ t('exams.question.answer') }}
              </span>
            </button>
          </li>
        </ul>
      </fieldset>
    </div>
  </section>
</template>

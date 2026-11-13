<script setup lang="ts">
import { computed, inject, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiCard } from '@/Components/Ui'
import { KNOWLEDGE_CHECK_KEY, KnowledgeCheckError } from '@/composables/useLessonProgress'
import { useSound } from '@/composables/useSound'
import { optionLetter } from '@/Components/Quiz/optionLetter'
import { useI18n } from '@/i18n'
import type {
  KnowledgeCheckOption,
  KnowledgeCheckPayload,
  KnowledgeCheckVerdict,
  LessonStep,
  StructureDto,
} from '@/types/lessons'

/**
 * The knowledge check — PRD §8 step 5, graded for real.
 *
 * **Nothing here knows the answer.** The payload carries option ids and labels
 * only (LessonResource rebuilds it; invariant 4). The student picks, presses
 * "Check answer", and the page's bridge posts the option id; the verdict that
 * comes back is the first time the browser learns which option was right, and
 * it only comes back once the server has recorded the attempt.
 *
 * The right option is marked by matching `correctLabel` against the labels
 * already on screen — the response carries no option id to match on.
 *
 * A check with no graded question behind it (an empty option list) renders as
 * a self-check: the prompt, and a note to answer it before moving on.
 *
 * Takes the same two props as every step so StepRenderer can dispatch through
 * its table; the bridge arrives by injection from Pages/Lessons/Show.vue.
 */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const payload = props.step.payload as KnowledgeCheckPayload

const { t, n } = useI18n()

const bridge = inject(KNOWLEDGE_CHECK_KEY, null)
const { play } = useSound()

const previous = bridge?.answers.value[props.step.index] ?? null

const selected = ref<string | null>(previous?.optionId ?? null)
const verdict = ref<KnowledgeCheckVerdict | null>(previous?.verdict ?? null)
const checking = ref(false)
const error = ref<string | null>(null)

const options = computed(() => payload.options ?? [])
const graded = computed(() => options.value.length > 0 && bridge !== null)
const answered = computed(() => verdict.value !== null)

const groupId = `knowledge-check-${String(props.step.index)}`

type OptionState = 'idle' | 'selected' | 'correct' | 'wrong' | 'muted'

function stateOf(option: KnowledgeCheckOption): OptionState {
  if (verdict.value === null) return selected.value === option.id ? 'selected' : 'idle'
  if (option.label === verdict.value.correctLabel) return 'correct'
  if (option.id === selected.value) return 'wrong'
  return 'muted'
}

const STATE_CLASSES: Record<OptionState, string> = {
  idle: 'border-[var(--color-hairline-strong)] bg-[var(--color-surface)] hover:border-[var(--color-accent-strong)] hover:bg-[var(--color-accent-soft)]',
  selected:
    'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)] ring-2 ring-[var(--color-accent-strong)]/25',
  correct: 'border-[var(--color-success-ink)] bg-[var(--color-success-soft)]',
  wrong: 'border-[var(--color-danger-ink)] bg-[var(--color-danger-soft)]',
  muted: 'border-[var(--color-hairline)] bg-[var(--color-surface)] opacity-70',
}

const STATE_ICON: Record<OptionState, string | null> = {
  idle: null,
  selected: null,
  correct: 'check-circle',
  wrong: 'x-circle',
  muted: null,
}

function choose(option: KnowledgeCheckOption): void {
  if (answered.value || checking.value) return
  selected.value = option.id
  error.value = null
  play('select')
}

async function submit(): Promise<void> {
  if (bridge === null || selected.value === null || answered.value || checking.value) return

  checking.value = true
  error.value = null

  try {
    verdict.value = await bridge.check(props.step.index, selected.value)
    play(verdict.value.wasCorrect ? 'correct' : 'wrong')
  } catch (caught) {
    error.value =
      caught instanceof KnowledgeCheckError ? t(caught.key) : t('lessons.check.error_generic')
  } finally {
    checking.value = false
  }
}

/** Arrow keys move the choice within the group, as a radio group should. */
function onKeydown(event: KeyboardEvent, position: number): void {
  if (answered.value) return

  const delta =
    event.key === 'ArrowDown' || event.key === 'ArrowRight'
      ? 1
      : event.key === 'ArrowUp' || event.key === 'ArrowLeft'
        ? -1
        : 0

  if (delta === 0) return

  event.preventDefault()
  event.stopPropagation()

  const next = options.value[(position + delta + options.value.length) % options.value.length]
  if (next === undefined) return

  choose(next)
  const target = (event.currentTarget as HTMLElement | null)?.parentElement?.parentElement
  target?.querySelectorAll<HTMLElement>('[role="radio"]')[options.value.indexOf(next)]?.focus()
}
</script>

<template>
  <div class="space-y-5">
    <p :id="`${groupId}-prompt`" class="font-display text-[1.25rem] leading-snug font-semibold">
      {{ payload.prompt }}
    </p>

    <template v-if="graded">
      <ul
        role="radiogroup"
        :aria-labelledby="`${groupId}-prompt`"
        class="grid gap-2.5"
        :data-question-reference="payload.reference"
      >
        <li v-for="(option, position) in options" :key="option.id">
          <button
            type="button"
            role="radio"
            :aria-checked="selected === option.id"
            :aria-disabled="answered || checking"
            :tabindex="selected === option.id || (selected === null && position === 0) ? 0 : -1"
            class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-tile border px-4 py-3 text-left text-ui transition-[border-color,background-color,box-shadow] duration-[var(--duration-quick)] ease-[var(--ease-atelier)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] aria-disabled:cursor-default"
            :class="STATE_CLASSES[stateOf(option)]"
            :data-state="stateOf(option)"
            @click="choose(option)"
            @keydown="onKeydown($event, position)"
          >
            <span
              aria-hidden="true"
              class="flex size-7 shrink-0 items-center justify-center rounded-full border border-current text-label text-[var(--color-ink-soft)] tabular-nums"
            >
              {{ optionLetter(t, n, position) }}
            </span>
            <span class="min-w-0 flex-1 text-[var(--color-ink)]">{{ option.label }}</span>
            <Icon
              v-if="STATE_ICON[stateOf(option)]"
              :name="STATE_ICON[stateOf(option)] ?? ''"
              class="size-5 shrink-0"
              :class="
                stateOf(option) === 'correct'
                  ? 'text-[var(--color-success-ink)]'
                  : 'text-[var(--color-danger-ink)]'
              "
              :title="
                stateOf(option) === 'correct'
                  ? t('lessons.check.icon_correct')
                  : t('lessons.check.icon_yours')
              "
            />
          </button>
        </li>
      </ul>

      <div v-if="!answered" class="flex flex-wrap items-center gap-3">
        <UiButton icon="check" :disabled="selected === null" :loading="checking" @click="submit">
          {{ t('lessons.check.submit') }}
        </UiButton>
        <p class="text-[0.8125rem] text-[var(--color-ink-soft)]">
          {{ t('lessons.check.server_note') }}
        </p>
      </div>

      <p
        v-if="error"
        role="alert"
        class="rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
      >
        {{ error }}
      </p>

      <UiCard
        v-if="verdict"
        role="status"
        padding="sm"
        :tone="verdict.wasCorrect ? 'surface' : 'note'"
        class="atelier-rise-in motion-reduce:animate-none"
      >
        <div class="flex items-start gap-3">
          <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full"
            :class="
              verdict.wasCorrect
                ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
                : 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]'
            "
          >
            <Icon :name="verdict.wasCorrect ? 'check' : 'x'" class="size-5" />
          </span>
          <div class="min-w-0 space-y-1">
            <p
              class="font-medium"
              :class="
                verdict.wasCorrect
                  ? 'text-[var(--color-success-ink)]'
                  : 'text-[var(--color-danger-ink)]'
              "
            >
              {{ verdict.wasCorrect ? t('lessons.check.correct') : t('lessons.check.not_quite') }}
            </p>
            <p v-if="!verdict.wasCorrect" class="text-ui text-[var(--color-ink)]">
              {{ t('lessons.check.the_answer_is') }} <strong>{{ verdict.correctLabel }}</strong>
            </p>
            <p
              v-if="verdict.explanation"
              class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]"
            >
              {{ verdict.explanation }}
            </p>
          </div>
        </div>
      </UiCard>
    </template>

    <UiCard v-else tone="note" padding="sm" :data-question-reference="payload.reference">
      <div class="flex items-start gap-3">
        <Icon name="lightbulb" class="mt-0.5 size-5 shrink-0 text-[var(--color-warning-ink)]" />
        <p class="text-ui leading-relaxed text-[var(--color-ink)]">
          {{ t('lessons.check.self_check') }}
        </p>
      </div>
    </UiCard>
  </div>
</template>

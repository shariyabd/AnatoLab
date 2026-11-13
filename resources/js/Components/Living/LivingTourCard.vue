<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { TOURS, tourStepKey, type LivingTourKey } from './livingText'

/**
 * The active tour step: where we are, what happens here, and the way on.
 * The page flies the camera to the step's organ; this card only explains.
 * `aria-live` so each new step is read out after Next.
 */
const props = defineProps<{ tour: LivingTourKey; step: number }>()
const emit = defineEmits<{ next: []; back: []; exit: [] }>()

const { t } = useI18n()

const total = computed(() => TOURS.find((tour) => tour.key === props.tour)?.steps.length ?? 0)
const isLast = computed(() => props.step >= total.value - 1)
</script>

<template>
  <section
    class="living-glass w-full rounded-2xl p-4"
    role="region"
    :aria-label="t(`living.tours.${tour}`)"
    data-testid="living-tour-card"
  >
    <div class="flex items-center justify-between gap-3">
      <p class="living-eyebrow !text-[var(--lab-accent)]">
        {{ t(`living.tours.${tour}`) }} ·
        {{ t('living.tours.step_of', { current: step + 1, total }) }}
      </p>
      <button
        type="button"
        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-[var(--lab-muted)] hover:bg-[rgb(255_236_222/0.08)] hover:text-[var(--lab-ink)]"
        :aria-label="t('living.tours.exit')"
        data-testid="living-tour-exit"
        @click="emit('exit')"
      >
        <Icon name="x" class="size-4" />
      </button>
    </div>
    <div aria-live="polite">
      <h3
        class="mt-1 font-serif text-[1.2rem] leading-snug font-semibold"
        data-testid="living-tour-title"
      >
        {{ t(tourStepKey(tour, step, 'title')) }}
      </h3>
      <p class="mt-1.5 text-[0.875rem] leading-relaxed text-[var(--lab-ink-soft)]">
        {{ t(tourStepKey(tour, step, 'body')) }}
      </p>
    </div>
    <div class="mt-3 flex items-center gap-2">
      <div class="flex flex-1 gap-1" aria-hidden="true">
        <span
          v-for="index in total"
          :key="index"
          class="h-1 flex-1 rounded-full"
          :class="index - 1 <= step ? 'bg-[var(--lab-accent)]' : 'bg-[rgb(255_236_222/0.14)]'"
        />
      </div>
      <button
        type="button"
        class="living-tour-nav"
        :disabled="step === 0"
        data-testid="living-tour-back"
        @click="emit('back')"
      >
        <Icon name="arrow-left" class="size-4" />
        {{ t('living.tours.back') }}
      </button>
      <button
        type="button"
        class="living-tour-nav is-primary"
        data-testid="living-tour-next"
        @click="isLast ? emit('exit') : emit('next')"
      >
        {{ isLast ? t('living.tours.finish') : t('living.tours.next') }}
        <Icon v-if="!isLast" name="arrow-right" class="size-4" />
      </button>
    </div>
  </section>
</template>

<style scoped>
.living-tour-nav {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border-radius: 999px;
  padding: 0.45rem 0.85rem;
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--lab-ink-soft);
  border: 1px solid var(--lab-line-strong);
  cursor: pointer;
}
.living-tour-nav:disabled {
  opacity: 0.35;
  cursor: default;
}
.living-tour-nav.is-primary {
  background: var(--lab-accent-strong);
  border-color: transparent;
  color: #fff;
}
</style>

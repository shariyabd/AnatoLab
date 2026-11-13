<script setup lang="ts">
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiCard } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * The split layout shared by Log in and Register — handover 18, W2-PAGES-A.
 *
 * Form card on the left, a quiet visual panel on the right: one organ
 * thumbnail floating on a warm ground, a pull quote and three reasons to be
 * here. The panel is decoration, so it is hidden from assistive tech and
 * dropped below `lg`, where the form needs the whole width.
 *
 * Lives beside the pages rather than in Components/ because nothing else uses
 * it; it is a partial, never rendered as a page on its own.
 */
withDefaults(
  defineProps<{
    title: string
    lead: string
    /** A slug under public/images/organs. */
    organ?: string
    quote: string
    quoteBy: string
  }>(),
  { organ: 'heart' },
)

const { t } = useI18n()
const imageFailed = ref(false)

const REASONS = [
  { key: 'organs', icon: 'body' },
  { key: 'tutor', icon: 'bot' },
  { key: 'exams', icon: 'award' },
  { key: 'bangla', icon: 'globe' },
] as const
</script>

<template>
  <div
    class="mx-auto grid w-full max-w-6xl items-stretch gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-8"
  >
    <UiCard padding="lg" class="atelier-rise-in self-center">
      <div class="mx-auto w-full max-w-md py-2 sm:py-4">
        <Link
          href="/"
          class="-ml-1 inline-flex min-h-8 items-center gap-1.5 rounded-full px-1 text-ui text-[var(--color-ink-muted)] hover:text-[var(--color-ink)]"
        >
          <Icon name="arrow-left" class="size-4" />
          {{ t('auth.back_home') }}
        </Link>

        <h1
          class="mt-5 font-display text-[2rem] leading-tight font-semibold tracking-[-0.015em] sm:text-[2.375rem]"
        >
          {{ title }}
        </h1>
        <p class="mt-2 text-[var(--color-ink-soft)]">{{ lead }}</p>

        <div class="mt-8">
          <slot />
        </div>

        <p
          v-if="$slots.footer"
          class="mt-8 border-t border-[var(--color-hairline)] pt-6 text-ui text-[var(--color-ink-muted)]"
        >
          <slot name="footer" />
        </p>
      </div>
    </UiCard>

    <aside
      class="auth-panel relative hidden overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] p-10 lg:flex lg:flex-col lg:justify-between"
      aria-hidden="true"
    >
      <div
        class="absolute -top-24 -right-24 size-[28rem] rounded-full bg-[radial-gradient(circle,var(--color-accent-soft),transparent_70%)]"
      />
      <div
        class="absolute top-16 right-10 size-72 rounded-full border border-dashed border-[var(--color-hairline-strong)] opacity-40"
      />

      <div class="relative flex justify-end">
        <div
          class="auth-float flex size-64 items-center justify-center rounded-[30%] border border-[var(--color-hairline)] bg-[var(--color-surface)] p-6 shadow-[var(--shadow-lift)]"
        >
          <img
            v-if="!imageFailed"
            :src="`/images/organs/${organ}.webp`"
            alt=""
            class="size-full object-contain"
            decoding="async"
            @error="imageFailed = true"
          />
          <span v-else class="size-1/2 rounded-full bg-[var(--color-accent-soft)]" />
        </div>
      </div>

      <div class="relative mt-10">
        <p
          class="font-display text-[1.75rem] leading-snug font-medium text-[var(--color-ink)] italic"
        >
          “{{ quote }}”
        </p>
        <p class="mt-3 text-label uppercase text-[var(--color-ink-soft)]">{{ quoteBy }}</p>

        <ul class="mt-8 space-y-3">
          <li
            v-for="reason in REASONS"
            :key="reason.key"
            class="flex items-center gap-3 text-ui text-[var(--color-ink-soft)]"
          >
            <span
              class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-accent-strong)] shadow-card"
            >
              <Icon :name="reason.icon" class="size-4" />
            </span>
            <span class="min-w-0">{{ t(`auth.reasons.${reason.key}`) }}</span>
          </li>
        </ul>
      </div>
    </aside>
  </div>
</template>

<style scoped>
.auth-float {
  animation: auth-float 8s var(--ease-atelier) infinite alternate;
}

@keyframes auth-float {
  from {
    transform: translateY(-6px) rotate(-2deg);
  }
  to {
    transform: translateY(8px) rotate(2deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .auth-float {
    animation: none;
  }
}
</style>

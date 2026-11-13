<script setup lang="ts">
import { UiBadge, UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { RecommendationDto } from '@/types/progress'

/**
 * "What should I do next?", answered (PRD §18).
 *
 * `reason` is rendered exactly as it arrives. It is templated server-side from
 * the mastery breakdown and is never written by the LLM
 * (docs/architecture.md §10); composing or paraphrasing it here would put the
 * wording in a second place and quietly make that guarantee harder to check.
 */
defineProps<{ recommendation: RecommendationDto }>()

const { t, locale } = useI18n()
</script>

<template>
  <article class="flex h-full flex-col">
    <div class="flex items-center gap-2">
      <UiBadge tone="accent" size="sm" icon="sparkles">{{
        t('progress.recommendation.badge')
      }}</UiBadge>
      <span class="text-[0.75rem] text-[var(--color-ink-muted)]">
        {{ recommendation.activityLabel }} · {{ recommendation.organName }}
      </span>
    </div>

    <h3 class="mt-3 font-display text-[1.375rem] leading-tight font-semibold">
      {{ recommendation.title }}
    </h3>

    <p class="mt-2 flex-1 font-body text-[var(--color-ink-soft)]">{{ recommendation.reason }}</p>

    <div class="mt-4">
      <UiButton :href="recommendation.href" icon-right="arrow-right">
        {{
          t('progress.recommendation.start', {
            activity:
              locale === 'en'
                ? recommendation.activityLabel.toLowerCase()
                : recommendation.activityLabel,
          })
        }}
      </UiButton>
    </div>
  </article>
</template>

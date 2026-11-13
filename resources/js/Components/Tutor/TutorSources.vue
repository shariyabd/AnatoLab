<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type { TutorSource } from '@/types/tutor'

/**
 * Where an answer came from.
 *
 * Citations sit in a collapsed disclosure (handover 18) so a long excerpt does
 * not push the conversation off screen; the tutor's own note shows when there
 * are none. An uncited answer presented as if it were cited is the failure
 * mode PRD §24 is guarding against, so the note is honest, not decorative.
 */
defineProps<{
  sources: readonly TutorSource[]
  sourceNote: string | null
}>()

const { t } = useTutorI18n()
</script>

<template>
  <details
    v-if="sources.length > 0"
    class="group mt-3 rounded-tile border border-[var(--color-hairline)] bg-[var(--color-paper)] text-[0.8125rem]"
  >
    <summary
      class="flex cursor-pointer list-none items-center gap-2 px-3 py-2 font-medium text-[var(--color-ink-soft)] select-none hover:text-[var(--color-ink)] [&::-webkit-details-marker]:hidden"
    >
      <Icon name="book-open" class="size-3.5" />
      {{ t('tutor.message.sources', { count: sources.length }) }}
      <Icon
        name="chevron-down"
        class="ml-auto size-3.5 transition-transform duration-[var(--duration-quick)] group-open:rotate-180 motion-reduce:transition-none"
      />
    </summary>
    <ul class="space-y-2 border-t border-[var(--color-hairline)] px-3 py-2.5">
      <li v-for="source in sources" :key="source.id">
        <p class="font-medium text-[var(--color-ink)]">{{ source.title }}</p>
        <p class="mt-0.5 line-clamp-4 text-[var(--color-ink-soft)]">{{ source.excerpt }}</p>
      </li>
    </ul>
  </details>

  <p v-else-if="sourceNote" class="mt-3 text-[0.75rem] text-[var(--color-ink-muted)]">
    {{ sourceNote }}
  </p>
</template>

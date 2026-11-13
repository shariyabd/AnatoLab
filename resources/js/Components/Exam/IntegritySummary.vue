<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { IntegrityEventType, IntegritySummary } from '@/types/exams'

/** What proctoring logged, by type, and whether the server flagged the sitting. */
const props = defineProps<{ integrity: IntegritySummary }>()

const { t, n } = useI18n()

/** An unknown type (a newer server) shows its raw name rather than a missing key. */
function nameOf(type: IntegrityEventType): string {
  const key = `exams.integrity.type.${type}`
  const name = t(key)

  return name === key ? type : name
}

const rows = computed(() =>
  (Object.entries(props.integrity.byType) as [IntegrityEventType, number | undefined][])
    .filter(([, count]) => (count ?? 0) > 0)
    .map(([type, count]) => ({ type, name: nameOf(type), count: count ?? 0 })),
)
</script>

<template>
  <div class="@container space-y-4">
    <div class="flex items-center gap-3">
      <span
        class="flex size-10 items-center justify-center rounded-full"
        :class="
          integrity.flagged
            ? 'bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)]'
            : 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
        "
        aria-hidden="true"
      >
        <Icon :name="integrity.flagged ? 'alert' : 'shield-check'" class="size-5" />
      </span>
      <div>
        <p class="font-medium">
          {{
            integrity.eventCount === 0
              ? t('exams.integrity.none')
              : t('exams.integrity.count', { count: integrity.eventCount })
          }}
        </p>
        <UiBadge v-if="integrity.flagged" tone="warning" size="sm">{{
          t('exams.integrity.flagged')
        }}</UiBadge>
        <p v-else class="text-[0.8125rem] text-[var(--color-ink-soft)]">
          {{ t('exams.integrity.clean') }}
        </p>
      </div>
    </div>
    <ul v-if="rows.length > 0" class="grid gap-2 @md:grid-cols-2" role="list">
      <li
        v-for="row in rows"
        :key="row.type"
        class="flex items-center justify-between gap-3 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2 text-[0.8125rem]"
      >
        <span>{{ row.name }}</span>
        <strong class="tabular-nums">{{ n(row.count) }}</strong>
      </li>
    </ul>
  </div>
</template>

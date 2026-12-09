<script setup lang="ts">
import { computed } from 'vue'
import { UiBadge, type UiTone } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { ReviewStatus } from './types'

/**
 * A health review status pill — handover 36. The label is always in words;
 * colour is never the only signal.
 */
const props = defineProps<{ status: ReviewStatus }>()

const { t } = useI18n()

const tone = computed<UiTone>(() => {
  switch (props.status) {
    case 'approved':
      return 'success'
    case 'in_review':
      return 'warning'
    case 'retired':
      return 'danger'
    default:
      return 'neutral'
  }
})
</script>

<template>
  <UiBadge :tone="tone" size="sm" dot data-testid="review-status">
    {{ t(`health-admin.status.${status}`) }}
  </UiBadge>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { UiBadge, type UiTone } from '@/Components/Ui'

/**
 * A publication-state pill, on the shared status tokens (UiBadge tones).
 *
 * `tone` is derived from the status value rather than passed in, so every
 * listing colours "draft" the same way without each page deciding. The label
 * always carries the state in words; the colour is never the only signal.
 */
const props = defineProps<{ status: string; label?: string }>()

const tone = computed<UiTone>(() => {
  switch (props.status) {
    case 'published':
    case 'indexed':
      return 'success'
    case 'review':
    case 'processing':
    case 'pending':
      return 'warning'
    case 'failed':
      return 'danger'
    default:
      return 'neutral'
  }
})
</script>

<template>
  <UiBadge :tone="tone" size="sm" dot>{{ label ?? status }}</UiBadge>
</template>

<script setup lang="ts">
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { Paginated } from '@/types/admin'

/**
 * Previous / next for a paginated admin listing.
 *
 * The links are the ones Laravel's paginator built (filters included), so
 * this computes no URL. Hidden when everything fits on one page.
 */
defineProps<{ page: Paginated<unknown> }>()

const { t } = useI18n()
</script>

<template>
  <nav
    v-if="page.meta.last_page > 1"
    class="mt-5 flex flex-wrap items-center justify-between gap-3 text-ui text-[var(--color-ink-muted)]"
    :aria-label="t('admin.pagination.label')"
  >
    <p>
      {{
        t('admin.pagination.showing', {
          from: page.meta.from ?? 0,
          to: page.meta.to ?? 0,
          total: page.meta.total,
        })
      }}
    </p>
    <div class="flex gap-2">
      <UiButton
        variant="secondary"
        size="sm"
        icon="chevron-left"
        :href="page.links.prev"
        :disabled="page.links.prev === null"
      >
        {{ t('admin.pagination.previous') }}
      </UiButton>
      <UiButton
        variant="secondary"
        size="sm"
        icon-right="chevron-right"
        :href="page.links.next"
        :disabled="page.links.next === null"
      >
        {{ t('admin.pagination.next') }}
      </UiButton>
    </div>
  </nav>
</template>

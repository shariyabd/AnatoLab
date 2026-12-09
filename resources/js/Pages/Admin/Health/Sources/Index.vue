<script setup lang="ts">
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import { UiBadge, UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { Paginated } from '@/types/admin'
import type { AdminHealthSource } from '@/Components/Admin/Health/types'

/**
 * The health source register — handover 36. Every statement and red flag
 * cites one of these.
 */
defineProps<{ sources: Paginated<AdminHealthSource> }>()

const { t, n } = useI18n()
</script>

<template>
  <AdminPage
    :title="t('health-admin.sources.title')"
    :description="t('health-admin.sources.description')"
  >
    <template #actions>
      <UiButton href="/admin/health/sources/create" icon="plus">
        {{ t('health-admin.sources.new') }}
      </UiButton>
    </template>

    <AdminTable :label="t('health-admin.sources.title')" :is-empty="sources.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('health-admin.sources.source_title') }}</th>
          <th scope="col">{{ t('health-admin.sources.type') }}</th>
          <th scope="col">{{ t('health-admin.sources.trust_tier') }}</th>
          <th scope="col">{{ t('health-admin.sources.accessed_at') }}</th>
          <th scope="col">{{ t('health-admin.sources.cited') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('health-admin.common.edit') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="source in sources.data" :key="source.id">
          <td class="max-w-md">
            <a
              :href="source.url"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[var(--color-ink)] underline underline-offset-2"
              >{{ source.title }}</a
            >
            <p class="text-[var(--color-ink-muted)]">{{ source.publisher }}</p>
          </td>
          <td>{{ t(`health-admin.source_type.${source.sourceType}`) }}</td>
          <td>
            <UiBadge size="sm">{{
              t('health-admin.statements.tier', { tier: n(source.trustTier) })
            }}</UiBadge>
          </td>
          <td>{{ source.accessedAt }}</td>
          <td>
            {{
              t('health-admin.sources.cited_value', {
                statements: n(source.statementCount ?? 0),
                flags: n(source.redFlagCount ?? 0),
              })
            }}
          </td>
          <td>
            <div class="flex justify-end">
              <UiButton
                :href="`/admin/health/sources/${source.id}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('health-admin.common.edit') }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="book" :title="t('health-admin.sources.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="sources" />
  </AdminPage>
</template>

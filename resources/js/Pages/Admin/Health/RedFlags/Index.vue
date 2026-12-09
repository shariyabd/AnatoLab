<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import ReviewStatusBadge from '@/Components/Admin/Health/ReviewStatusBadge.vue'
import { UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { Paginated } from '@/types/admin'
import type { AdminRedFlag } from '@/Components/Admin/Health/types'

/**
 * Red flags — handover 36. Approving is an administrator's action; learners
 * see only approved flags.
 */
defineProps<{ redFlags: Paginated<AdminRedFlag> }>()

const { t } = useI18n()

const pending = ref<string | null>(null)

function approve(flag: AdminRedFlag): void {
  pending.value = flag.id
  router.post(
    `/admin/health/red-flags/${flag.id}/approve`,
    {},
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}
</script>

<template>
  <AdminPage
    :title="t('health-admin.red_flags.title')"
    :description="t('health-admin.red_flags.description')"
  >
    <AdminTable :label="t('health-admin.red_flags.title')" :is-empty="redFlags.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('health-admin.red_flags.label') }}</th>
          <th scope="col">{{ t('health-admin.red_flags.body_system') }}</th>
          <th scope="col">{{ t('health-admin.red_flags.source') }}</th>
          <th scope="col">{{ t('health-admin.red_flags.status') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('health-admin.common.edit') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="flag in redFlags.data" :key="flag.id">
          <td class="max-w-md">
            <p class="text-[var(--color-ink)]">{{ flag.label }}</p>
            <p class="line-clamp-2 text-[var(--color-ink-muted)]">{{ flag.actionText }}</p>
          </td>
          <td>{{ flag.bodySystem ?? t('health-admin.red_flags.general') }}</td>
          <td class="max-w-xs">
            <a
              v-if="flag.source"
              :href="flag.source.url"
              target="_blank"
              rel="noopener noreferrer"
              class="underline underline-offset-2"
              >{{ flag.source.publisher }}</a
            >
          </td>
          <td><ReviewStatusBadge :status="flag.reviewStatus" /></td>
          <td>
            <div class="flex justify-end gap-2">
              <UiButton
                v-if="flag.reviewStatus === 'draft' || flag.reviewStatus === 'in_review'"
                size="sm"
                icon="check"
                :loading="pending === flag.id"
                @click="approve(flag)"
              >
                {{ t('health-admin.red_flags.approve') }}
              </UiButton>
              <UiButton
                :href="`/admin/health/red-flags/${flag.id}/edit`"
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
        <UiEmptyState compact icon="flag" :title="t('health-admin.red_flags.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="redFlags" />
  </AdminPage>
</template>

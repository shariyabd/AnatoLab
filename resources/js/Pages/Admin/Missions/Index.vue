<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import { UiBadge, UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminMission, Paginated } from '@/types/admin'

/**
 * The mission list, drafts included.
 *
 * Publishing can fail: the server refuses a configuration whose steps do not
 * resolve against the organ's published structures, because such a mission
 * dead-ends on its first step. The error surfaces as a flash message.
 */
defineProps<{ missions: Paginated<AdminMission> }>()

const { t, n } = useI18n()

const pending = ref<string | null>(null)

function toggleStatus(mission: AdminMission): void {
  pending.value = mission.id
  router.patch(
    `/admin/missions/${mission.slug}/status`,
    { status: mission.status === 'published' ? 'draft' : 'published' },
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}
</script>

<template>
  <AdminPage :title="t('admin.missions.title')" :description="t('admin.missions.description')">
    <template #actions>
      <UiButton href="/admin/missions/create" icon="plus">{{ t('admin.missions.new') }}</UiButton>
    </template>

    <AdminTable :label="t('admin.missions.title')" :is-empty="missions.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('admin.common.title') }}</th>
          <th scope="col">{{ t('admin.common.organ') }}</th>
          <th scope="col">{{ t('admin.common.type') }}</th>
          <th scope="col">{{ t('admin.common.steps') }}</th>
          <th scope="col">{{ t('admin.common.status') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('admin.common.actions') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="mission in missions.data" :key="mission.id">
          <td>
            <p class="font-medium text-[var(--color-ink)]">
              {{ mission.localizedTitle ?? mission.title }}
            </p>
            <p class="font-mono text-[0.75rem] text-[var(--color-ink-muted)]">
              {{ mission.slug }}
            </p>
          </td>
          <td>{{ mission.organ?.name ?? t('admin.dash') }}</td>
          <td>
            <UiBadge size="sm">{{ mission.typeLabel ?? mission.type }}</UiBadge>
          </td>
          <td class="tabular-nums">{{ n(mission.stepCount) }}</td>
          <td><StatusBadge :status="mission.status" :label="mission.statusLabel" /></td>
          <td>
            <div class="flex justify-end gap-1">
              <UiButton
                :href="`/admin/missions/${mission.slug}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('admin.common.edit') }}
              </UiButton>
              <UiButton
                variant="soft"
                size="sm"
                :loading="pending === mission.id"
                @click="toggleStatus(mission)"
              >
                {{
                  mission.status === 'published'
                    ? t('admin.common.unpublish')
                    : t('admin.common.publish')
                }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="route" :title="t('admin.missions.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="missions" />
  </AdminPage>
</template>

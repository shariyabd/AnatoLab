<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import { UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminOrgan, Paginated } from '@/types/admin'

/**
 * The organ list, drafts included.
 *
 * Publishing is a PATCH to its own route rather than part of the edit form, so
 * saving a typo fix can never publish content as a side effect.
 */
defineProps<{ organs: Paginated<AdminOrgan> }>()

const { t, n } = useI18n()

const pending = ref<string | null>(null)

function toggleStatus(organ: AdminOrgan): void {
  pending.value = organ.id
  router.patch(
    `/admin/organs/${organ.slug}/status`,
    { status: organ.status === 'published' ? 'draft' : 'published' },
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}
</script>

<template>
  <AdminPage :title="t('admin.organs.title')" :description="t('admin.organs.description')">
    <template #actions>
      <UiButton href="/admin/organs/create" icon="plus">{{ t('admin.organs.new') }}</UiButton>
    </template>

    <AdminTable :label="t('admin.organs.title')" :is-empty="organs.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('admin.common.name') }}</th>
          <th scope="col">{{ t('admin.organs.system') }}</th>
          <th scope="col">{{ t('admin.organs.structures') }}</th>
          <th scope="col">{{ t('admin.common.status') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('admin.common.actions') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="organ in organs.data" :key="organ.id">
          <td>
            <div class="flex items-center gap-3">
              <span
                class="size-2.5 shrink-0 rounded-full"
                :style="{ backgroundColor: organ.accentColor }"
                aria-hidden="true"
              />
              <div>
                <p class="font-medium text-[var(--color-ink)]">
                  {{ organ.localizedName ?? organ.name }}
                </p>
                <p class="font-mono text-[0.75rem] text-[var(--color-ink-muted)]">
                  {{ organ.slug }}
                </p>
              </div>
            </div>
          </td>
          <td>{{ organ.bodySystem?.name ?? t('admin.dash') }}</td>
          <td class="tabular-nums">{{ n(organ.structureCount ?? 0) }}</td>
          <td><StatusBadge :status="organ.status" :label="organ.statusLabel" /></td>
          <td>
            <div class="flex justify-end gap-1">
              <UiButton
                :href="`/admin/organs/${organ.slug}/author`"
                variant="ghost"
                size="sm"
                icon="crosshair"
              >
                {{ t('admin.organs.hotspots') }}
              </UiButton>
              <UiButton
                :href="`/admin/organs/${organ.slug}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('admin.common.edit') }}
              </UiButton>
              <UiButton
                variant="soft"
                size="sm"
                :loading="pending === organ.id"
                @click="toggleStatus(organ)"
              >
                {{
                  organ.status === 'published'
                    ? t('admin.common.unpublish')
                    : t('admin.common.publish')
                }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState
          compact
          icon="cube"
          :title="t('admin.organs.empty_title')"
          :description="t('admin.organs.empty_description')"
        />
      </template>
    </AdminTable>

    <AdminPagination :page="organs" />
  </AdminPage>
</template>

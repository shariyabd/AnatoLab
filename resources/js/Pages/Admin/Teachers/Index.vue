<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import {
  UiBadge,
  UiButton,
  UiEmptyState,
  UiInput,
  UiModal,
  UiSelect,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { Paginated } from '@/types/admin'
import type { TeacherAccount } from '@/types/classroom'

/**
 * Promote an account to teacher or demote it (handover 44). Admin-only: the
 * route sits behind `auth` + `admin` and the `manage-teacher-role` gate.
 *
 * Demoting asks first, and offers to hand the teacher's classes to another
 * teacher in the same step; otherwise the classes stay locked until an admin
 * reassigns them.
 */
const props = defineProps<{
  accounts: Paginated<TeacherAccount>
  teachers: { id: number; name: string }[]
  filters: { search: string | null }
}>()

const { t, n } = useI18n()

const search = ref(props.filters.search ?? '')
const pending = ref<number | null>(null)
const demoting = ref<TeacherAccount | null>(null)
const reassignTo = ref<string | null>(null)

const demoteOpen = computed({
  get: () => demoting.value !== null,
  set: (open: boolean) => {
    if (!open) demoting.value = null
  },
})

const reassignOptions = computed<UiOption[]>(() =>
  props.teachers
    .filter((teacher) => teacher.id !== demoting.value?.id)
    .map((teacher) => ({ value: String(teacher.id), label: teacher.name })),
)

function submitSearch(): void {
  router.get('/admin/teachers', search.value === '' ? {} : { search: search.value }, {
    preserveState: true,
    replace: true,
  })
}

function changeRole(
  account: TeacherAccount,
  role: 'student' | 'teacher',
  reassign: string | null = null,
): void {
  pending.value = account.id
  router.put(
    `/admin/users/${account.id}/role`,
    { role, reassign_to: reassign === null ? null : Number(reassign) },
    {
      preserveScroll: true,
      onFinish: () => {
        pending.value = null
        demoting.value = null
        reassignTo.value = null
      },
    },
  )
}

function askDemote(account: TeacherAccount): void {
  reassignTo.value = null
  demoting.value = account
}
</script>

<template>
  <AdminPage :title="t('classroom.admin.title')" :description="t('classroom.admin.description')">
    <form class="mb-6 flex max-w-xl items-end gap-3" role="search" @submit.prevent="submitSearch">
      <UiInput
        id="teacher-search"
        v-model="search"
        class="flex-1"
        :label="t('classroom.admin.search_label')"
        :placeholder="t('classroom.admin.search_placeholder')"
        icon="search"
      />
      <UiButton type="submit" variant="secondary">{{ t('classroom.admin.search') }}</UiButton>
    </form>

    <AdminTable :label="t('classroom.admin.title')" :is-empty="accounts.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('classroom.admin.name') }}</th>
          <th scope="col">{{ t('classroom.admin.email') }}</th>
          <th scope="col">{{ t('classroom.admin.role') }}</th>
          <th scope="col">{{ t('classroom.admin.classes') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('classroom.admin.actions') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="account in accounts.data"
          :key="account.id"
          :data-testid="`account-${account.id}`"
        >
          <td class="font-medium text-[var(--color-ink)]">{{ account.name }}</td>
          <td class="text-[var(--color-ink-muted)]">{{ account.email }}</td>
          <td>
            <UiBadge :tone="account.role === 'teacher' ? 'accent' : 'neutral'" size="sm">
              {{ account.roleLabel }}
            </UiBadge>
          </td>
          <td class="tabular-nums">{{ n(account.classCount) }}</td>
          <td>
            <div class="flex justify-end">
              <UiButton
                v-if="account.role === 'student'"
                variant="soft"
                size="sm"
                icon="plus"
                :loading="pending === account.id"
                data-testid="promote"
                @click="changeRole(account, 'teacher')"
              >
                {{ t('classroom.admin.promote') }}
              </UiButton>
              <UiButton
                v-else
                variant="ghost"
                size="sm"
                :loading="pending === account.id"
                data-testid="demote"
                @click="askDemote(account)"
              >
                {{ t('classroom.admin.demote') }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="search" :title="t('classroom.admin.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="accounts" />

    <UiModal
      v-model:open="demoteOpen"
      :title="t('classroom.admin.demote_title')"
      :description="t('classroom.admin.demote_description', { name: demoting?.name ?? '' })"
      size="sm"
    >
      <UiSelect
        v-if="demoting !== null && demoting.classCount > 0"
        id="reassign-to"
        v-model="reassignTo"
        :label="t('classroom.admin.reassign_label')"
        :placeholder="t('classroom.admin.reassign_none')"
        :options="reassignOptions"
      />
      <template #footer="{ close }">
        <UiButton variant="ghost" @click="close">{{ t('classroom.admin.cancel') }}</UiButton>
        <UiButton
          variant="danger"
          :loading="pending !== null"
          data-testid="confirm-demote"
          @click="demoting && changeRole(demoting, 'student', reassignTo)"
        >
          {{ t('classroom.admin.confirm_demote') }}
        </UiButton>
      </template>
    </UiModal>
  </AdminPage>
</template>

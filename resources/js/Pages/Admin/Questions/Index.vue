<script setup lang="ts">
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import { UiBadge, UiButton, UiEmptyState, UiSelect, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type {
  AdminQuestion,
  EnumOption,
  OrganOption,
  Paginated,
  QuestionStatus,
} from '@/types/admin'

/**
 * The question bank, in every state.
 *
 * Filtering is a server round trip with the filter in the URL, for the same
 * reason the lesson library does it: the server decides which rows exist, and a
 * client-side filter would mean shipping the whole bank to hide most of it.
 */
const props = defineProps<{
  questions: Paginated<AdminQuestion>
  filters: { status: QuestionStatus | null }
  options: { organs: OrganOption[]; types: EnumOption[]; statuses: EnumOption[] }
}>()

const { t } = useI18n()

const statusOptions = computed<UiOption[]>(() => [
  { value: '', label: t('admin.questions.all_statuses') },
  ...props.options.statuses.map(({ value, label }) => ({ value, label })),
])

const statusFilter = computed<string | number | null>({
  get: () => props.filters.status ?? '',
  set: (status) => {
    router.visit('/admin/questions', {
      data: status === '' || status === null ? {} : { status },
      preserveState: true,
      preserveScroll: true,
    })
  },
})
</script>

<template>
  <AdminPage :title="t('admin.questions.title')" :description="t('admin.questions.description')">
    <template #actions>
      <UiButton href="/admin/questions/review" variant="secondary" icon="sparkles">
        {{ t('admin.questions.review_queue') }}
      </UiButton>
      <UiButton href="/admin/questions/create" icon="plus">
        {{ t('admin.questions.new') }}
      </UiButton>
    </template>

    <div class="mb-5 max-w-60">
      <UiSelect
        id="question-status-filter"
        v-model="statusFilter"
        :label="t('admin.common.status')"
        :options="statusOptions"
      />
    </div>

    <AdminTable :label="t('admin.questions.title')" :is-empty="questions.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('admin.questions.question') }}</th>
          <th scope="col">{{ t('admin.common.type') }}</th>
          <th scope="col">{{ t('admin.common.organ') }}</th>
          <th scope="col">{{ t('admin.common.status') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('admin.common.actions') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="question in questions.data" :key="question.id">
          <td class="max-w-md">
            <p class="truncate text-[var(--color-ink)]">
              {{ question.localizedQuestion ?? question.question }}
            </p>
            <UiBadge
              v-if="question.generatedByAi"
              tone="info"
              size="sm"
              icon="sparkles"
              class="mt-1"
            >
              {{ t('admin.common.ai_generated') }}
            </UiBadge>
          </td>
          <td>{{ question.typeLabel }}</td>
          <td>{{ question.organ?.name ?? t('admin.dash') }}</td>
          <td><StatusBadge :status="question.status" :label="question.statusLabel" /></td>
          <td>
            <div class="flex justify-end">
              <UiButton
                :href="`/admin/questions/${question.id}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('admin.common.edit') }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="filter" :title="t('admin.questions.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="questions" />
  </AdminPage>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import ReviewStatusBadge from '@/Components/Admin/Health/ReviewStatusBadge.vue'
import { UiBadge, UiButton, UiEmptyState, UiSelect, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { EnumOption, OrganOption, Paginated } from '@/types/admin'
import type { AdminHealthStatement } from '@/Components/Admin/Health/types'

/**
 * The health statement review queue — handover 36.
 *
 * Filters are a server round trip with the filter in the URL: the server
 * decides which rows exist. Each row shows its source inline, because a
 * reviewer judges a statement against what it cites.
 */
type Filters = { status: string | null; organ: string | null; topic: string | null }

const props = defineProps<{
  statements: Paginated<AdminHealthStatement>
  subjects: Record<string, string>
  filters: Filters
  options: { organs: OrganOption[]; statuses: EnumOption[]; topics: EnumOption[] }
}>()

const { t, n } = useI18n()

function visit(next: Partial<Filters>): void {
  const merged = { ...props.filters, ...next }
  const data: Record<string, string> = {}

  for (const [key, value] of Object.entries(merged)) {
    if (value !== null && value !== '') data[key] = value
  }

  router.visit('/admin/health/statements', { data, preserveState: true, preserveScroll: true })
}

function filterModel(key: keyof Filters) {
  return computed<string | number | null>({
    get: () => props.filters[key] ?? '',
    set: (value) => visit({ [key]: value === '' || value === null ? null : String(value) }),
  })
}

const statusFilter = filterModel('status')
const organFilter = filterModel('organ')
const topicFilter = filterModel('topic')

const statusOptions = computed<UiOption[]>(() => [
  { value: '', label: t('health-admin.statements.all_statuses') },
  ...props.options.statuses.map(({ value }) => ({
    value,
    label: t(`health-admin.status.${value}`),
  })),
])

const organOptions = computed<UiOption[]>(() => [
  { value: '', label: t('health-admin.statements.all_organs') },
  ...props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
])

const topicOptions = computed<UiOption[]>(() => [
  { value: '', label: t('health-admin.statements.all_topics') },
  ...props.options.topics.map(({ value }) => ({ value, label: t(`health-admin.topic.${value}`) })),
])

function subjectName(statement: AdminHealthStatement): string | null {
  return statement.topic ? (props.subjects[statement.topic.subjectKey] ?? null) : null
}
</script>

<template>
  <AdminPage
    :title="t('health-admin.statements.title')"
    :description="t('health-admin.statements.description')"
  >
    <template #actions>
      <UiButton href="/admin/health/sources" variant="secondary" icon="book">
        {{ t('health-admin.nav.sources') }}
      </UiButton>
      <UiButton href="/admin/health/red-flags" variant="secondary" icon="alert">
        {{ t('health-admin.nav.red_flags') }}
      </UiButton>
    </template>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
      <UiSelect
        id="health-status-filter"
        v-model="statusFilter"
        :label="t('health-admin.statements.filter_status')"
        :options="statusOptions"
      />
      <UiSelect
        id="health-organ-filter"
        v-model="organFilter"
        :label="t('health-admin.statements.filter_organ')"
        :options="organOptions"
      />
      <UiSelect
        id="health-topic-filter"
        v-model="topicFilter"
        :label="t('health-admin.statements.filter_topic')"
        :options="topicOptions"
      />
    </div>

    <AdminTable
      :label="t('health-admin.statements.title')"
      :is-empty="statements.data.length === 0"
    >
      <thead>
        <tr>
          <th scope="col">{{ t('health-admin.statements.statement') }}</th>
          <th scope="col">{{ t('health-admin.statements.topic') }}</th>
          <th scope="col">{{ t('health-admin.statements.source') }}</th>
          <th scope="col">{{ t('health-admin.statements.status') }}</th>
          <th scope="col">{{ t('health-admin.statements.version') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('health-admin.statements.review') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="statement in statements.data" :key="statement.id" data-testid="statement-row">
          <td class="max-w-md">
            <p class="line-clamp-2 text-[var(--color-ink)]">{{ statement.body }}</p>
          </td>
          <td>
            <p v-if="statement.topic">{{ t(`health-admin.topic.${statement.topic.topic}`) }}</p>
            <p v-if="subjectName(statement)" class="text-[var(--color-ink-muted)]">
              {{ subjectName(statement) }}
            </p>
          </td>
          <td class="max-w-xs" data-testid="statement-source">
            <template v-if="statement.source">
              <a
                :href="statement.source.url"
                target="_blank"
                rel="noopener noreferrer"
                class="underline decoration-[var(--color-hairline-strong)] underline-offset-2"
              >
                {{ statement.source.publisher }}
              </a>
              <p class="truncate text-[var(--color-ink-muted)]">{{ statement.source.title }}</p>
              <UiBadge size="sm">
                {{ t('health-admin.statements.tier', { tier: n(statement.source.trustTier) }) }}
              </UiBadge>
            </template>
          </td>
          <td><ReviewStatusBadge :status="statement.reviewStatus" /></td>
          <td>
            {{
              t('health-admin.statements.version_value', { version: n(statement.contentVersion) })
            }}
          </td>
          <td>
            <div class="flex justify-end">
              <UiButton
                :href="`/admin/health/statements/${statement.id}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('health-admin.statements.review') }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="filter" :title="t('health-admin.statements.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="statements" />
  </AdminPage>
</template>

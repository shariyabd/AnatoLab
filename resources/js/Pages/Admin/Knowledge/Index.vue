<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import {
  UiButton,
  UiCard,
  UiEmptyState,
  UiInput,
  UiModal,
  UiSelect,
  UiTextarea,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminKnowledgeDocument, EnumOption, OrganOption, Paginated } from '@/types/admin'

/**
 * RAG source documents: upload, and watch the ingest.
 *
 * The status column is acceptance criterion 4 — pending → processing → indexed
 * | failed. Processing happens on the `ingest` queue, so a document arrives as
 * `pending` and the page is reloaded to see it move.
 *
 * Plain text and Markdown only. Every binary format needs a parser dependency,
 * which is a human decision with a licence check (docs/engineering.md §5) — so
 * the alternative offered here is pasting the text.
 */
const props = defineProps<{
  documents: Paginated<AdminKnowledgeDocument>
  options: { sourceTypes: EnumOption[]; organs: OrganOption[] }
}>()

const { t, n } = useI18n()

const form = useForm<{
  title: string
  source: string
  source_type: string
  organ_id: string
  education_level: string
  content_type: string
  document: File | null
  text: string
}>({
  title: '',
  source: '',
  source_type: props.options.sourceTypes[0]?.value ?? 'textbook',
  organ_id: '',
  education_level: 'high_school',
  content_type: '',
  document: null,
  text: '',
})

function submit(): void {
  form.post('/admin/knowledge', {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      form.reset()
      fileName.value = null
    },
  })
}

const fileName = ref<string | null>(null)

function pickFile(event: Event): void {
  const input = event.target as HTMLInputElement
  form.document = input.files?.[0] ?? null
  fileName.value = form.document?.name ?? null
}

function reingest(document: AdminKnowledgeDocument): void {
  router.post(`/admin/knowledge/${document.id}/reingest`, {}, { preserveScroll: true })
}

/** Deleting drops every chunk too, so it asks first. */
const confirming = ref<AdminKnowledgeDocument | null>(null)
const confirmOpen = computed({
  get: () => confirming.value !== null,
  set: (open: boolean) => {
    if (!open) confirming.value = null
  },
})

function destroy(document: AdminKnowledgeDocument): void {
  router.delete(`/admin/knowledge/${document.id}`, {
    preserveScroll: true,
    onFinish: () => (confirming.value = null),
  })
}

const refreshing = ref(false)

function refresh(): void {
  refreshing.value = true
  router.reload({ only: ['documents'], onFinish: () => (refreshing.value = false) })
}

const sourceTypeOptions = computed<UiOption[]>(() =>
  props.options.sourceTypes.map(({ value, label }) => ({ value, label })),
)

const organOptions = computed<UiOption[]>(() => [
  { value: '', label: t('admin.knowledge.any_organ') },
  ...props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
])

function formatSize(bytes: number | null): string {
  if (bytes === null) return t('admin.dash')
  if (bytes < 1024) return t('admin.knowledge.bytes', { size: n(bytes) })
  if (bytes < 1024 * 1024) {
    return t('admin.knowledge.kilobytes', { size: n(Math.round(bytes / 1024)) })
  }

  return t('admin.knowledge.megabytes', {
    size: n(bytes / (1024 * 1024), { minimumFractionDigits: 1, maximumFractionDigits: 1 }),
  })
}
</script>

<template>
  <AdminPage :title="t('admin.knowledge.title')" :description="t('admin.knowledge.description')">
    <template #actions>
      <UiButton variant="secondary" icon="refresh" :loading="refreshing" @click="refresh">
        {{ t('admin.knowledge.refresh') }}
      </UiButton>
    </template>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
      <div class="min-w-0">
        <AdminTable :label="t('admin.knowledge.title')" :is-empty="documents.data.length === 0">
          <thead>
            <tr>
              <th scope="col">{{ t('admin.common.title') }}</th>
              <th scope="col">{{ t('admin.knowledge.size') }}</th>
              <th scope="col">{{ t('admin.knowledge.chunks') }}</th>
              <th scope="col">{{ t('admin.common.status') }}</th>
              <th scope="col">
                <span class="sr-only">{{ t('admin.common.actions') }}</span>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="document in documents.data" :key="document.id">
              <td>
                <p class="font-medium text-[var(--color-ink)]">{{ document.title }}</p>
                <p class="text-[0.75rem] text-[var(--color-ink-muted)]">
                  {{ document.source }} ·
                  {{ t('admin.knowledge.version', { version: document.version }) }}
                </p>
                <p
                  v-if="document.failureReason"
                  class="mt-1 flex items-start gap-1 text-[0.75rem] text-[var(--color-danger-ink)]"
                >
                  <Icon name="alert" class="mt-px size-3.5 shrink-0" />
                  {{ document.failureReason }}
                </p>
              </td>
              <td class="whitespace-nowrap tabular-nums">{{ formatSize(document.sizeBytes) }}</td>
              <td class="tabular-nums">{{ n(document.chunkCount ?? 0) }}</td>
              <td><StatusBadge :status="document.status" :label="document.statusLabel" /></td>
              <td>
                <div class="flex justify-end gap-1">
                  <UiButton variant="ghost" size="sm" icon="refresh" @click="reingest(document)">
                    {{ t('admin.knowledge.reindex') }}
                  </UiButton>
                  <UiButton
                    variant="ghost"
                    size="sm"
                    icon="trash"
                    :aria-label="t('admin.knowledge.delete_named', { title: document.title })"
                    @click="confirming = document"
                  />
                </div>
              </td>
            </tr>
          </tbody>
          <template #empty>
            <UiEmptyState
              compact
              icon="layers"
              :title="t('admin.knowledge.empty_title')"
              :description="t('admin.knowledge.empty_description')"
            />
          </template>
        </AdminTable>

        <AdminPagination :page="documents" />
      </div>

      <UiCard padding="lg" class="self-start">
        <form class="space-y-4" novalidate @submit.prevent="submit">
          <h2 class="font-display text-[1.25rem] font-semibold">
            {{ t('admin.knowledge.add') }}
          </h2>

          <UiInput
            id="knowledge-title"
            v-model="form.title"
            :label="t('admin.common.title')"
            required
            :error="form.errors.title ?? null"
          />
          <UiInput
            id="knowledge-source"
            v-model="form.source"
            :label="t('admin.knowledge.citation')"
            required
            :error="form.errors.source ?? null"
          />
          <UiSelect
            id="knowledge-source-type"
            v-model="form.source_type"
            :label="t('admin.knowledge.source_type')"
            :options="sourceTypeOptions"
            :error="form.errors.source_type ?? null"
          />
          <UiSelect
            id="knowledge-organ"
            v-model="form.organ_id"
            :label="t('admin.knowledge.organ')"
            :options="organOptions"
            :error="form.errors.organ_id ?? null"
          />

          <div class="flex flex-col gap-1.5">
            <span class="text-ui font-medium text-[var(--color-ink)]">
              {{ t('admin.knowledge.file') }}
            </span>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-tile border border-dashed border-[var(--color-hairline-strong)] bg-[var(--color-surface-sunk)] px-3 py-3 text-ui text-[var(--color-ink-soft)] transition-colors hover:border-[var(--color-ink-muted)] focus-within:border-[var(--color-accent-strong)] focus-within:ring-2 focus-within:ring-[var(--color-accent-soft)]"
            >
              <Icon name="upload" class="size-4 shrink-0" />
              <span class="min-w-0 truncate">{{
                fileName ?? t('admin.knowledge.choose_file')
              }}</span>
              <input
                type="file"
                accept=".txt,.md,.markdown,text/plain,text/markdown"
                class="sr-only"
                @change="pickFile"
              />
            </label>
            <p v-if="form.errors.document" class="text-[0.8125rem] text-[var(--color-danger-ink)]">
              {{ form.errors.document }}
            </p>
          </div>

          <UiTextarea
            id="knowledge-text"
            v-model="form.text"
            :label="t('admin.knowledge.paste')"
            :rows="4"
            :error="form.errors.text ?? null"
          />

          <UiButton type="submit" icon="upload" block :loading="form.processing">
            {{ t('admin.knowledge.upload') }}
          </UiButton>

          <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
            {{ t('admin.knowledge.queue_note') }}
          </p>
        </form>
      </UiCard>
    </div>

    <UiModal
      v-model:open="confirmOpen"
      :title="t('admin.knowledge.delete_title')"
      :description="
        confirming
          ? t('admin.knowledge.delete_description', { title: confirming.title })
          : undefined
      "
      size="sm"
    >
      <template #footer="{ close }">
        <UiButton variant="ghost" @click="close">{{ t('admin.delete.keep') }}</UiButton>
        <UiButton variant="danger" icon="trash" @click="confirming && destroy(confirming)">
          {{ t('admin.delete.button') }}
        </UiButton>
      </template>
    </UiModal>
  </AdminPage>
</template>

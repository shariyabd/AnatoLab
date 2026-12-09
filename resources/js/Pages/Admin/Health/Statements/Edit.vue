<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import ReviewStatusBadge from '@/Components/Admin/Health/ReviewStatusBadge.vue'
import { diffWords } from '@/Components/Admin/Health/textDiff'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { EnumOption, OrganOption } from '@/types/admin'
import type { AdminHealthStatement, PickerOption } from '@/Components/Admin/Health/types'

/**
 * Review one health statement — handover 36.
 *
 * The form edits content; the review panel moves it through
 * draft → in review → approved (or back to draft, or retired). Approval is a
 * human action with required notes. The diff shows what changed since the
 * last approval, so a re-approval is a review of the change.
 */
const props = defineProps<{
  statement: AdminHealthStatement
  bodyBn: string
  subjects: Record<string, string>
  options: {
    organs: OrganOption[]
    statuses: EnumOption[]
    topics: EnumOption[]
    ageBands: EnumOption[]
    nutritionRoles: EnumOption[]
    sources: PickerOption[]
  }
}>()

const { t } = useI18n()

const form = useForm({
  body: props.statement.body,
  body_bn: props.bodyBn,
  age_band: props.statement.ageBand,
  nutrition_role: (props.statement.nutritionRole ?? '') as string,
  health_source_id: props.statement.source?.id ?? '',
  evidence_reference: props.statement.evidenceReference,
  regions: (props.statement.regions ?? []).join(', '),
})

const notes = ref('')
const notesError = ref<string | null>(null)
const pending = ref<string | null>(null)

const retired = computed(() => props.statement.reviewStatus === 'retired')

const ageBandOptions = computed<UiOption[]>(() =>
  props.options.ageBands.map(({ value }) => ({
    value,
    label: t(`health-admin.age_band.${value}`),
  })),
)

const nutritionOptions = computed<UiOption[]>(() => [
  { value: '', label: t('health-admin.edit.none') },
  ...props.options.nutritionRoles.map(({ value }) => ({
    value,
    label: t(`health-admin.nutrition_role.${value}`),
  })),
])

const sourceOptions = computed<UiOption[]>(() =>
  props.options.sources.map((source) => ({ value: source.id, label: source.label })),
)

const diff = computed(() =>
  props.statement.approvedBody === null
    ? null
    : diffWords(props.statement.approvedBody, props.statement.body),
)

const unchanged = computed(() => diff.value?.every((part) => part.kind === 'same') ?? false)

const subjectName = computed(() =>
  props.statement.topic ? (props.subjects[props.statement.topic.subjectKey] ?? null) : null,
)

const base = computed(() => `/admin/health/statements/${props.statement.id}`)

function save(): void {
  form
    .transform((data) => ({
      ...data,
      nutrition_role: data.nutrition_role === '' ? null : data.nutrition_role,
      regions: data.regions
        .split(',')
        .map((code) => code.trim())
        .filter((code) => code !== ''),
    }))
    .put(base.value, { preserveScroll: true })
}

function move(action: 'submit' | 'approve' | 'reject' | 'retire'): void {
  const needsNotes = action === 'approve' || action === 'reject'

  if (needsNotes && notes.value.trim() === '') {
    notesError.value = t('health-admin.edit.notes_hint')
    return
  }

  notesError.value = null
  pending.value = action
  router.post(`${base.value}/${action}`, needsNotes ? { notes: notes.value } : {}, {
    preserveScroll: true,
    onSuccess: () => (notes.value = ''),
    onError: (errors) => (notesError.value = errors.notes ?? errors.status ?? null),
    onFinish: () => (pending.value = null),
  })
}
</script>

<template>
  <AdminPage :title="t('health-admin.edit.title')" :description="subjectName ?? undefined">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
      <UiCard padding="lg">
        <form class="space-y-5" novalidate @submit.prevent="save">
          <UiTextarea
            id="statement-body"
            v-model="form.body"
            :label="t('health-admin.edit.body')"
            :rows="4"
            required
            :disabled="retired"
            :error="form.errors.body ?? null"
          />
          <UiTextarea
            id="statement-body-bn"
            v-model="form.body_bn"
            :label="t('health-admin.edit.body_bn')"
            :hint="t('health-admin.edit.body_bn_hint')"
            :rows="4"
            lang="bn"
            :disabled="retired"
            :error="form.errors.body_bn ?? null"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <UiSelect
              id="statement-age-band"
              v-model="form.age_band"
              :label="t('health-admin.edit.age_band')"
              :options="ageBandOptions"
              :disabled="retired"
              :error="form.errors.age_band ?? null"
            />
            <UiSelect
              id="statement-nutrition-role"
              v-model="form.nutrition_role"
              :label="t('health-admin.edit.nutrition_role')"
              :options="nutritionOptions"
              :disabled="retired"
              :error="form.errors.nutrition_role ?? null"
            />
          </div>

          <UiInput
            id="statement-regions"
            v-model="form.regions"
            :label="t('health-admin.edit.regions')"
            :hint="t('health-admin.edit.regions_hint')"
            :disabled="retired"
            :error="form.errors.regions ?? null"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <UiSelect
              id="statement-source"
              v-model="form.health_source_id"
              :label="t('health-admin.edit.source')"
              :placeholder="t('health-admin.common.choose')"
              :options="sourceOptions"
              required
              :disabled="retired"
              :error="form.errors.health_source_id ?? null"
            />
            <UiInput
              id="statement-evidence"
              v-model="form.evidence_reference"
              :label="t('health-admin.edit.evidence_reference')"
              required
              :disabled="retired"
              :error="form.errors.evidence_reference ?? null"
            />
          </div>

          <p class="text-ui text-[var(--color-ink-muted)]">
            {{ t('health-admin.edit.save_hint') }}
          </p>

          <UiButton type="submit" icon="check" :loading="form.processing" :disabled="retired">
            {{ t('health-admin.edit.save') }}
          </UiButton>
        </form>
      </UiCard>

      <div class="space-y-6">
        <UiCard padding="lg">
          <h2 class="text-ui font-semibold">{{ t('health-admin.edit.review_heading') }}</h2>
          <div class="mt-3 flex flex-wrap items-center gap-2">
            <ReviewStatusBadge :status="statement.reviewStatus" />
            <span class="text-ui text-[var(--color-ink-muted)]">
              {{
                t('health-admin.statements.version_value', { version: statement.contentVersion })
              }}
            </span>
          </div>
          <p v-if="statement.reviewer" class="mt-2 text-ui text-[var(--color-ink-soft)]">
            {{ t('health-admin.edit.reviewed_by', { name: statement.reviewer }) }}
          </p>
          <div v-if="statement.reviewNotes" class="mt-3">
            <p class="text-label uppercase text-[var(--color-ink-soft)]">
              {{ t('health-admin.edit.previous_notes') }}
            </p>
            <p class="mt-1 text-ui">{{ statement.reviewNotes }}</p>
          </div>

          <div v-if="statement.source" class="mt-4 text-ui" data-testid="statement-source">
            <a
              :href="statement.source.url"
              target="_blank"
              rel="noopener noreferrer"
              class="underline underline-offset-2"
            >
              {{ statement.source.publisher }} — {{ statement.source.title }}
            </a>
            <p class="text-[var(--color-ink-muted)]">{{ statement.evidenceReference }}</p>
          </div>

          <div v-if="!retired" class="mt-5 space-y-3">
            <UiTextarea
              v-if="statement.reviewStatus === 'in_review'"
              id="statement-review-notes"
              v-model="notes"
              :label="t('health-admin.edit.notes')"
              :hint="t('health-admin.edit.notes_hint')"
              :rows="3"
              required
              :error="notesError"
            />
            <div class="flex flex-wrap gap-2">
              <UiButton
                v-if="statement.reviewStatus === 'draft'"
                icon="send"
                :loading="pending === 'submit'"
                @click="move('submit')"
              >
                {{ t('health-admin.edit.submit') }}
              </UiButton>
              <template v-if="statement.reviewStatus === 'in_review'">
                <UiButton icon="check" :loading="pending === 'approve'" @click="move('approve')">
                  {{ t('health-admin.edit.approve') }}
                </UiButton>
                <UiButton
                  variant="secondary"
                  icon="undo"
                  :loading="pending === 'reject'"
                  @click="move('reject')"
                >
                  {{ t('health-admin.edit.reject') }}
                </UiButton>
              </template>
              <UiButton
                variant="ghost"
                icon="x-circle"
                :loading="pending === 'retire'"
                @click="move('retire')"
              >
                {{ t('health-admin.edit.retire') }}
              </UiButton>
            </div>
          </div>
        </UiCard>

        <UiCard padding="lg" data-testid="statement-diff">
          <h2 class="text-ui font-semibold">{{ t('health-admin.edit.diff_heading') }}</h2>
          <p v-if="diff === null" class="mt-2 text-ui text-[var(--color-ink-muted)]">
            {{ t('health-admin.edit.diff_never') }}
          </p>
          <p v-else-if="unchanged" class="mt-2 text-ui text-[var(--color-ink-muted)]">
            {{ t('health-admin.edit.diff_none') }}
          </p>
          <p v-else class="mt-2 text-ui leading-relaxed">
            <template v-for="(part, index) in diff" :key="index">
              <ins
                v-if="part.kind === 'added'"
                class="bg-[var(--color-success-soft)] text-[var(--color-success-ink)] no-underline"
                :title="t('health-admin.edit.diff_added')"
                >{{ part.text }}</ins
              >
              <del
                v-else-if="part.kind === 'removed'"
                class="bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]"
                :title="t('health-admin.edit.diff_removed')"
                >{{ part.text }}</del
              >
              <span v-else>{{ part.text }}</span>
            </template>
          </p>
        </UiCard>
      </div>
    </div>
  </AdminPage>
</template>

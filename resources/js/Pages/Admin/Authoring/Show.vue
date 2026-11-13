<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import Icon from '@/Components/Atelier/Icon.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import TranslationTabs from '@/Components/Admin/TranslationTabs.vue'
import { seedTranslations } from '@/Components/Admin/translations'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiInput,
  UiModal,
  UiSkeleton,
  UiTextarea,
} from '@/Components/Ui'
import { useAnatomyViewer } from '@/composables/useAnatomyViewer'
import { useI18n } from '@/i18n'
import type { AdminStructure, AuthoringContext, ContentTranslation, OrganDto } from '@/types/admin'

/**
 * The hotspot authoring tool — handover 13's highest-value screen.
 *
 * Click the model → the viewer raycasts and emits `author:point` with a
 * coordinate in FIT_SIZE pivot space → name the structure → it is saved to
 * `anatomical_structures.anchor_position`.
 *
 * This replaces hand-editing coordinates. The upstream tool did the same
 * raycast behind `?authoring=1` and printed a literal to copy
 * (docs/project-context.md §2.4); this one is admin-gated and writes to the
 * database.
 *
 * **The coordinate is only meaningful against one model file.** `fitSize` and
 * the model fingerprint come from the server, and any structure whose recorded
 * provenance disagrees with the model now on disk is flagged — an anchor
 * authored against a re-encoded model can point at the wrong anatomy, and
 * nothing else in the data would say so (invariant 5).
 *
 * The viewer is reached only through `useAnatomyViewer`, the single bridge
 * between Vue and `resources/js/anatomy/` (invariant 3).
 *
 * Each structure's text is edited in a dialog with an English | বাংলা tab
 * (handover 19, C4): English writes the base columns, Bangla the translation.
 */
const props = defineProps<{
  organ: OrganDto
  structures: AdminStructure[]
  authoring: AuthoringContext
  /** locale → structure id → that structure's translation payload. */
  translations?: Record<string, Record<string, ContentTranslation>>
}>()

const { t, n, locale } = useI18n()

/** A structure as a reader of the admin's language knows it; English otherwise. */
function displayName(structure: AdminStructure): string {
  const payload = props.translations?.[locale.value]?.[structure.id]
  const name = payload?.fields.find((field) => field.field === 'name')?.value ?? ''

  return name.trim() !== '' ? name : structure.name
}

const container = ref<HTMLElement | null>(null)

/** The last point clicked on the model, in FIT_SIZE pivot space. */
const pendingPoint = ref<readonly [number, number, number] | null>(null)

/** When set, the next click moves this existing marker instead of creating one. */
const movingStructureId = ref<string | null>(null)

const organRef = computed(() => props.organ)

const viewer = useAnatomyViewer({
  container,
  organ: organRef,
  structureIndexLabel: computed(() => t('explore.stage.structure_index')),
  // Author mode from the first frame: markers stop responding to picks and the
  // cursor becomes a crosshair, so a click means "author here" and never
  // "select this".
  initialMode: 'author',
  on: {
    'author:point': ({ position }) => {
      const point: [number, number, number] = [position[0], position[1], position[2]]

      if (movingStructureId.value !== null) {
        void moveAnchor(movingStructureId.value, point)
        return
      }

      pendingPoint.value = point
      form.anchor_position = point
    },
  },
})

const form = useForm<{
  slug: string
  name: string
  ta_term: string
  difficulty: number
  anchor_position: [number, number, number]
}>({
  slug: '',
  name: '',
  ta_term: '',
  difficulty: 1,
  anchor_position: [0, 0, 0],
})

/** Anchors the server could not confirm against the model file on disk. */
const staleAnchors = computed(() =>
  props.structures.filter((structure) => !structure.anchorMatchesCurrentModel),
)

function formatPoint(point: readonly [number, number, number]): string {
  return point
    .map((axis) => n(axis, { minimumFractionDigits: 3, maximumFractionDigits: 3 }))
    .join(', ')
}

/** Derive a slug from the name so the admin types one field, not two. */
function syncSlug(): void {
  if (form.isDirty && form.slug !== '') return

  form.slug = form.name
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

function createStructure(): void {
  form.post(`/admin/organs/${props.organ.slug}/structures`, {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      pendingPoint.value = null
    },
  })
}

/**
 * Move an existing marker.
 *
 * A plain `fetch`, not `router.patch`: the anchor endpoint answers with JSON
 * so the model stays loaded while the dot moves, and an Inertia visit given a
 * JSON body throws its "must receive a valid Inertia response" overlay. Once
 * the write lands, only the `structures` prop is reloaded.
 */
const moving = ref(false)
const moveError = ref<string | null>(null)

async function moveAnchor(structureId: string, point: [number, number, number]): Promise<void> {
  moving.value = true
  moveError.value = null

  try {
    const response = await fetch(`/admin/structures/${structureId}/anchor`, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ anchor_position: point }),
    })

    if (!response.ok) {
      const body = (await response.json().catch(() => null)) as { message?: string } | null
      moveError.value = body?.message ?? t('admin.authoring.move_failed')

      return
    }

    movingStructureId.value = null
    router.reload({ only: ['structures'] })
  } catch {
    moveError.value = t('admin.authoring.move_offline')
  } finally {
    moving.value = false
  }
}

function toggleMove(structureId: string): void {
  moveError.value = null
  movingStructureId.value = movingStructureId.value === structureId ? null : structureId
}

function csrfToken(): string {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

function togglePublished(structure: AdminStructure): void {
  router.patch(
    `/admin/structures/${structure.id}/status`,
    { is_published: !structure.isPublished },
    { preserveScroll: true },
  )
}

/*
 * Editing a structure's text: name, TA term, description, function,
 * location, difficulty — and their Bangla translation. The anchor is not
 * touched here; "Move" is how a marker moves.
 */
const editing = ref<AdminStructure | null>(null)

const editForm = useForm<{
  slug: string
  name: string
  ta_term: string
  description: string
  function: string
  location: string
  difficulty: number
  translations: ReturnType<typeof seedTranslations>
}>({
  slug: '',
  name: '',
  ta_term: '',
  description: '',
  function: '',
  location: '',
  difficulty: 1,
  translations: {},
})

const editOpen = computed({
  get: () => editing.value !== null,
  set: (open: boolean) => {
    if (!open) editing.value = null
  },
})

const editTranslations = computed<ContentTranslation[]>(() => {
  const structure = editing.value
  if (structure === null) return []

  return Object.values(props.translations ?? {}).flatMap((byId) => {
    const payload = byId[structure.id]

    return payload === undefined ? [] : [payload]
  })
})

const editSources = computed(() => ({
  name: editForm.name,
  description: editForm.description,
  function: editForm.function,
  location: editForm.location,
}))

function startEdit(structure: AdminStructure): void {
  editing.value = structure
  editForm.clearErrors()
  editForm.slug = structure.slug
  editForm.name = structure.name
  editForm.ta_term = structure.taTerm ?? ''
  editForm.description = structure.description ?? ''
  editForm.function = structure.function ?? ''
  editForm.location = structure.location ?? ''
  editForm.difficulty = structure.difficulty
  editForm.translations = seedTranslations(editTranslations.value)
}

function saveEdit(): void {
  const structure = editing.value
  if (structure === null) return

  editForm.put(`/admin/structures/${structure.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      editing.value = null
    },
  })
}
</script>

<template>
  <AdminPage
    :title="t('admin.authoring.title', { name: organ.name })"
    :description="t('admin.authoring.description')"
  >
    <template #actions>
      <UiButton :href="`/admin/organs/${organ.slug}/edit`" variant="secondary" icon="edit">
        {{ t('admin.authoring.edit_organ') }}
      </UiButton>
    </template>

    <!--
      The provenance banner. FIT_SIZE is frozen at 3.8 and every anchor in the
      table is authored in that space; showing it is how an admin knows what the
      numbers below mean (invariant 5).
    -->
    <div class="mb-5 flex flex-wrap items-center gap-2">
      <UiBadge icon="ruler">
        {{ t('admin.authoring.pivot_space', { size: authoring.fitSize }) }}
      </UiBadge>
      <UiBadge icon="cube" class="max-w-full truncate">
        {{ t('admin.authoring.model', { path: authoring.currentModel.model_path }) }}
      </UiBadge>
      <UiBadge
        :tone="authoring.currentModel.model_fingerprint ? 'neutral' : 'danger'"
        icon="tag"
        class="max-w-full truncate"
      >
        {{
          t('admin.authoring.version', {
            fingerprint:
              authoring.currentModel.model_fingerprint ?? t('admin.authoring.file_missing'),
          })
        }}
      </UiBadge>
    </div>

    <div
      v-if="staleAnchors.length > 0"
      class="mb-5 flex items-start gap-3 rounded-tile bg-[var(--color-warning-soft)] px-4 py-3 text-ui text-[var(--color-warning-ink)]"
      role="alert"
    >
      <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
      <div>
        <p class="font-medium">
          {{ t('admin.authoring.stale_title', { count: staleAnchors.length }) }}
        </p>
        <p class="mt-1">{{ t('admin.authoring.stale_body') }}</p>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_23rem]">
      <div class="min-w-0">
        <div
          class="relative aspect-square w-full overflow-hidden rounded-card border bg-[var(--color-surface-sunk)] shadow-card"
          :class="
            movingStructureId !== null
              ? 'border-[var(--color-accent-strong)]'
              : 'border-[var(--color-hairline)]'
          "
        >
          <div ref="container" class="absolute inset-0" />
          <UiSkeleton
            v-if="viewer.isLoading.value"
            class="pointer-events-none absolute inset-0"
            width="100%"
            height="100%"
            rounded="card"
          />
        </div>

        <p
          v-if="viewer.isLoading.value"
          class="mt-3 text-ui text-[var(--color-ink-muted)]"
          aria-live="polite"
        >
          {{ t('admin.authoring.loading') }}
        </p>

        <p
          v-else-if="viewer.failure.value !== null"
          class="mt-3 flex items-start gap-2 text-ui text-[var(--color-danger-ink)]"
          role="alert"
        >
          <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
          {{ t('admin.authoring.load_failed', { detail: viewer.failure.value.detail }) }}
        </p>

        <p
          v-else-if="!viewer.isAvailable.value"
          class="mt-3 flex items-start gap-2 text-ui text-[var(--color-danger-ink)]"
          role="alert"
        >
          <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
          {{ t('admin.authoring.no_webgl') }}
        </p>

        <p
          v-else-if="moveError !== null"
          class="mt-3 flex items-start gap-2 text-ui text-[var(--color-danger-ink)]"
          role="alert"
        >
          <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
          {{ moveError }}
        </p>

        <p
          v-else
          class="mt-3 flex items-center gap-2 text-ui text-[var(--color-ink-soft)]"
          aria-live="polite"
        >
          <Icon name="crosshair" class="size-4 text-[var(--color-accent-strong)]" />
          <template v-if="moving">{{ t('admin.authoring.moving') }}</template>
          <template v-else-if="movingStructureId !== null">
            {{ t('admin.authoring.click_to_move') }}
          </template>
          <template v-else>{{ t('admin.authoring.click_to_place') }}</template>
        </p>
      </div>

      <div class="space-y-5">
        <UiCard>
          <h2 class="font-display text-[1.25rem] font-semibold">
            {{ t('admin.authoring.new_structure') }}
          </h2>

          <p v-if="pendingPoint === null" class="mt-2 text-ui text-[var(--color-ink-muted)]">
            {{ t('admin.authoring.capture_hint') }}
          </p>

          <form v-else class="mt-4 space-y-4" novalidate @submit.prevent="createStructure">
            <p
              class="rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2 font-mono text-[0.75rem] text-[var(--color-ink-soft)]"
            >
              [{{ formatPoint(pendingPoint) }}]
            </p>

            <UiInput
              id="author-name"
              v-model="form.name"
              :label="t('admin.common.name')"
              required
              :error="form.errors.name ?? null"
              @blur="syncSlug"
            />
            <UiInput
              id="author-slug"
              v-model="form.slug"
              :label="t('admin.common.slug')"
              required
              class="font-mono"
              :error="form.errors.slug ?? null"
            />
            <UiInput
              id="author-ta-term"
              v-model="form.ta_term"
              :label="t('admin.authoring.ta_term')"
              :error="form.errors.ta_term ?? null"
            />
            <UiInput
              id="author-difficulty"
              v-model.number="form.difficulty"
              :label="t('admin.common.difficulty_1_5')"
              type="number"
              min="1"
              max="5"
              :error="form.errors.difficulty ?? null"
            />

            <p
              v-if="form.errors.anchor_position"
              class="text-[0.8125rem] text-[var(--color-danger-ink)]"
            >
              {{ form.errors.anchor_position }}
            </p>

            <div class="flex flex-wrap gap-2">
              <UiButton type="submit" icon="map-pin" :loading="form.processing">
                {{ t('admin.authoring.save_hotspot') }}
              </UiButton>
              <UiButton variant="ghost" @click="pendingPoint = null">
                {{ t('admin.authoring.discard') }}
              </UiButton>
            </div>

            <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
              {{ t('admin.authoring.saved_unpublished') }}
            </p>
          </form>
        </UiCard>

        <UiCard padding="none">
          <template #header>
            <h2 class="font-display text-[1.25rem] font-semibold">
              {{ t('admin.authoring.structures') }}
              <span class="font-ui text-ui font-normal text-[var(--color-ink-muted)]">
                ({{ n(structures.length) }})
              </span>
            </h2>
          </template>

          <ul
            v-if="structures.length > 0"
            class="max-h-[32rem] divide-y divide-[var(--color-hairline)] overflow-y-auto"
          >
            <li
              v-for="structure in structures"
              :key="structure.id"
              class="px-5 py-3.5 text-ui"
              :class="movingStructureId === structure.id ? 'bg-[var(--color-accent-soft)]' : ''"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="font-medium">{{ displayName(structure) }}</p>
                  <p class="font-mono text-[0.75rem] text-[var(--color-ink-muted)]">
                    [{{ formatPoint(structure.anchorPosition) }}]
                  </p>
                </div>
                <StatusBadge
                  :status="structure.isPublished ? 'published' : 'draft'"
                  :label="
                    structure.isPublished ? t('admin.common.published') : t('admin.common.draft')
                  "
                />
              </div>

              <p
                v-if="!structure.anchorMatchesCurrentModel"
                class="mt-1.5 flex items-start gap-1 text-[0.75rem] text-[var(--color-warning-ink)]"
              >
                <Icon name="alert" class="mt-px size-3.5 shrink-0" />
                <span>
                  <template v-if="structure.authoredAgainst === null">
                    {{ t('admin.authoring.no_record') }}
                  </template>
                  <template v-else>
                    {{
                      t('admin.authoring.authored_against', {
                        path: structure.authoredAgainst.modelPath ?? t('admin.dash'),
                        size: structure.authoredAgainst.fitSize ?? t('admin.dash'),
                      })
                    }}
                  </template>
                </span>
              </p>

              <div class="mt-2 flex flex-wrap gap-1">
                <UiButton
                  variant="ghost"
                  size="sm"
                  icon="edit"
                  :aria-label="t('admin.authoring.edit_named', { name: displayName(structure) })"
                  @click="startEdit(structure)"
                >
                  {{ t('admin.common.edit') }}
                </UiButton>
                <UiButton
                  :variant="movingStructureId === structure.id ? 'soft' : 'ghost'"
                  size="sm"
                  icon="move"
                  :disabled="moving"
                  :aria-pressed="movingStructureId === structure.id"
                  @click="toggleMove(structure.id)"
                >
                  {{
                    movingStructureId === structure.id
                      ? t('admin.authoring.cancel_move')
                      : t('admin.authoring.move')
                  }}
                </UiButton>
                <UiButton variant="ghost" size="sm" @click="togglePublished(structure)">
                  {{
                    structure.isPublished ? t('admin.common.unpublish') : t('admin.common.publish')
                  }}
                </UiButton>
              </div>
            </li>
          </ul>

          <UiEmptyState
            v-else
            compact
            icon="map-pin"
            :title="t('admin.authoring.empty_title')"
            :description="t('admin.authoring.empty_description')"
          />
        </UiCard>
      </div>
    </div>

    <UiModal
      v-model:open="editOpen"
      :title="editing ? t('admin.authoring.edit_named', { name: editing.name }) : ''"
      size="lg"
      :dismissible="false"
    >
      <form
        id="structure-edit-form"
        class="space-y-5"
        novalidate
        data-testid="structure-edit-form"
        @submit.prevent="saveEdit"
      >
        <TranslationTabs
          :translations="editTranslations"
          :values="editForm.translations"
          :errors="editForm.errors"
          :sources="editSources"
          id-prefix="structure"
        >
          <div class="grid gap-5 sm:grid-cols-2">
            <UiInput
              id="structure-name"
              v-model="editForm.name"
              :label="t('admin.common.name')"
              required
              :error="editForm.errors.name ?? null"
            />
            <UiInput
              id="structure-slug"
              v-model="editForm.slug"
              :label="t('admin.common.slug')"
              required
              class="font-mono"
              :error="editForm.errors.slug ?? null"
            />
          </div>
          <UiInput
            id="structure-ta-term"
            v-model="editForm.ta_term"
            :label="t('admin.authoring.ta_term')"
            :error="editForm.errors.ta_term ?? null"
          />
          <UiTextarea
            id="structure-description"
            v-model="editForm.description"
            :label="t('admin.common.description')"
            :rows="3"
            :error="editForm.errors.description ?? null"
          />
          <UiTextarea
            id="structure-function"
            v-model="editForm.function"
            :label="t('admin.authoring.function')"
            :rows="2"
            :error="editForm.errors.function ?? null"
          />
          <div class="grid gap-5 sm:grid-cols-2">
            <UiInput
              id="structure-location"
              v-model="editForm.location"
              :label="t('admin.authoring.location')"
              :error="editForm.errors.location ?? null"
            />
            <UiInput
              id="structure-difficulty"
              v-model.number="editForm.difficulty"
              :label="t('admin.common.difficulty_1_5')"
              type="number"
              min="1"
              max="5"
              :error="editForm.errors.difficulty ?? null"
            />
          </div>
        </TranslationTabs>
      </form>

      <template #footer="{ close }">
        <UiButton variant="ghost" :disabled="editForm.processing" @click="close">
          {{ t('admin.common.cancel') }}
        </UiButton>
        <UiButton icon="check" :loading="editForm.processing" @click="saveEdit">
          {{ t('admin.common.save') }}
        </UiButton>
      </template>
    </UiModal>
  </AdminPage>
</template>

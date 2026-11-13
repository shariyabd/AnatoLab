<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiInput, UiTextarea } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { ContentTranslation } from '@/types/admin'
import { translatedCount, type TranslationForm } from './translations'

/**
 * English | বাংলা tabs around an editor's fields (handover 19, lane C4).
 *
 * The English tab is the page's own form (default slot) — English stays the
 * source, in the base columns. The Bangla tab edits the translation of the
 * record's main text fields, next to the English each one translates, and
 * posts them with the same save as `translations.<locale>.<field>`.
 *
 * Both panels stay mounted (`v-show`), so switching tabs never drops input,
 * and a failed save opens whichever tab holds the error.
 */
const props = withDefaults(
  defineProps<{
    /** One payload per editable locale, from ContentTranslationService. */
    translations: readonly ContentTranslation[]
    /** The form's `translations` object; edited in place. */
    values: TranslationForm
    /** The form's errors, keyed like `translations.bn.name`. */
    errors: Partial<Record<string, string>>
    /** Live English text, overriding the payload's saved `source` per field. */
    sources?: Partial<Record<string, string | null>>
    /** A question's options as currently typed in the English tab. */
    options?: readonly { value: string; label: string }[] | null
    idPrefix: string
  }>(),
  { sources: () => ({}), options: null },
)

const { t } = useI18n()

const base = `admin-tr-${useId()}`
const active = ref<string>('en')
const buttons = ref<HTMLButtonElement[]>([])

interface Tab {
  key: string
  label: string
  lang: string
}

const tabs = computed<Tab[]>(() => [
  { key: 'en', label: t('admin.translation.english'), lang: 'en' },
  ...props.translations.map((payload) => ({
    key: payload.locale,
    label: payload.locale === 'bn' ? t('admin.translation.bangla') : payload.locale,
    lang: payload.locale,
  })),
])

function errorKeys(): string[] {
  return Object.entries(props.errors)
    .filter(([, message]) => typeof message === 'string' && message !== '')
    .map(([key]) => key)
}

function hasErrors(locale: string): boolean {
  const keys = errorKeys()

  return locale === 'en'
    ? keys.some((key) => !key.startsWith('translations.'))
    : keys.some((key) => key.startsWith(`translations.${locale}.`))
}

/** A failed save opens the tab with the problem, English first. */
watch(
  () => errorKeys().join('|'),
  () => {
    if (hasErrors(active.value)) return
    const withErrors = tabs.value.find((tab) => hasErrors(tab.key))
    if (withErrors) active.value = withErrors.key
  },
)

function progress(payload: ContentTranslation): string {
  const fields = payload.fields.map((field) => field.field)

  return t('admin.translation.progress', {
    done: translatedCount(props.values[payload.locale], fields),
    total: fields.length,
  })
}

function select(index: number): void {
  const tab = tabs.value[index]
  if (tab === undefined) return
  active.value = tab.key
  buttons.value[index]?.focus()
}

function onKeydown(event: KeyboardEvent, index: number): void {
  const count = tabs.value.length
  let next: number | null = null

  if (event.key === 'ArrowRight') next = (index + 1) % count
  else if (event.key === 'ArrowLeft') next = (index - 1 + count) % count
  else if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = count - 1

  if (next !== null) {
    event.preventDefault()
    select(next)
  }
}

function sourceFor(field: string, saved: string | null): string | null {
  const live = props.sources[field]

  if (live !== undefined) return live !== null && live.trim() !== '' ? live : null

  return saved
}

/** Tall enough that a paragraph of Bangla is read without scrolling the box. */
function rowsFor(field: string, saved: string | null): number {
  const longest = Math.max(
    (sourceFor(field, saved) ?? '').length,
    fieldValue(props.translations[0]?.locale ?? 'bn', field).length,
  )

  return Math.min(10, Math.max(3, Math.ceil(longest / 55) + 1))
}

/** The string at `translations.<locale>.<field>`. */
function fieldValue(locale: string, field: string): string {
  const value = props.values[locale]?.[field]

  return typeof value === 'string' ? value : ''
}

function setField(locale: string, field: string, value: string | number | null): void {
  const values = (props.values[locale] ??= {})
  values[field] = value === null ? '' : String(value)
}

function optionValue(locale: string, key: string): string {
  const options = props.values[locale]?.options

  return typeof options === 'object' && options !== null ? (options[key] ?? '') : ''
}

function setOption(locale: string, key: string, value: string | number | null): void {
  const values = (props.values[locale] ??= {})
  const current = values.options
  const options = typeof current === 'object' && current !== null ? current : {}
  options[key] = value === null ? '' : String(value)
  values.options = options
}
</script>

<template>
  <div>
    <div
      role="tablist"
      :aria-label="t('admin.translation.tabs_label')"
      class="flex gap-1 overflow-x-auto border-b border-[var(--color-hairline)]"
    >
      <button
        v-for="(tab, index) in tabs"
        :id="`${base}-tab-${tab.key}`"
        :key="tab.key"
        ref="buttons"
        type="button"
        role="tab"
        :lang="tab.lang"
        :aria-selected="active === tab.key ? 'true' : 'false'"
        :aria-controls="`${base}-panel-${tab.key}`"
        :tabindex="active === tab.key ? 0 : -1"
        :data-testid="`translation-tab-${tab.key}`"
        class="relative -mb-px inline-flex shrink-0 cursor-pointer items-center gap-2 border-b-2 px-3 py-2.5 text-ui font-medium whitespace-nowrap transition-colors duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
        :class="
          active === tab.key
            ? 'border-[var(--color-accent-strong)] text-[var(--color-ink)]'
            : 'border-transparent text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]'
        "
        @click="select(index)"
        @keydown="onKeydown($event, index)"
      >
        {{ tab.label }}
        <template v-for="payload in translations" :key="payload.locale">
          <span
            v-if="payload.locale === tab.key"
            class="rounded-full bg-[var(--color-surface-sunk)] px-1.5 text-[0.6875rem] text-[var(--color-ink-soft)] tabular-nums"
          >
            {{ progress(payload) }}
          </span>
        </template>
        <span v-if="hasErrors(tab.key)" class="inline-flex text-[var(--color-danger-ink)]">
          <Icon name="alert" class="size-3.5" />
          <span class="sr-only">{{ t('admin.translation.has_errors') }}</span>
        </span>
      </button>
    </div>

    <div
      v-show="active === 'en'"
      :id="`${base}-panel-en`"
      role="tabpanel"
      :aria-labelledby="`${base}-tab-en`"
      class="space-y-5 pt-5"
    >
      <slot />
    </div>

    <div
      v-for="payload in translations"
      v-show="active === payload.locale"
      :id="`${base}-panel-${payload.locale}`"
      :key="payload.locale"
      role="tabpanel"
      :aria-labelledby="`${base}-tab-${payload.locale}`"
      :data-testid="`translation-panel-${payload.locale}`"
      class="space-y-5 pt-5"
    >
      <p
        class="flex items-start gap-2 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2.5 text-[0.8125rem] text-[var(--color-ink-soft)]"
      >
        <Icon name="info" class="mt-0.5 size-3.5 shrink-0" />
        {{ t('admin.translation.intro') }}
      </p>

      <div v-for="field in payload.fields" :key="field.field" class="space-y-1.5">
        <UiTextarea
          v-if="field.multiline"
          :id="`${idPrefix}-${payload.locale}-${field.field}`"
          :model-value="fieldValue(payload.locale, field.field)"
          @update:model-value="setField(payload.locale, field.field, $event)"
          :label="t(`admin.translation.fields.${field.field}`)"
          :rows="rowsFor(field.field, field.source)"
          :lang="payload.locale"
          :error="errors[`translations.${payload.locale}.${field.field}`] ?? null"
        />
        <UiInput
          v-else
          :id="`${idPrefix}-${payload.locale}-${field.field}`"
          :model-value="fieldValue(payload.locale, field.field)"
          @update:model-value="setField(payload.locale, field.field, $event)"
          :label="t(`admin.translation.fields.${field.field}`)"
          :lang="payload.locale"
          :maxlength="field.max"
          :error="errors[`translations.${payload.locale}.${field.field}`] ?? null"
        />
        <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
          <span class="font-medium text-[var(--color-ink-soft)]">
            {{ t('admin.translation.english_source') }}:
          </span>
          <template v-if="sourceFor(field.field, field.source) !== null">
            <span lang="en" class="whitespace-pre-line">
              {{ sourceFor(field.field, field.source) }}
            </span>
          </template>
          <span v-else class="italic">{{ t('admin.translation.no_source') }}</span>
        </p>
      </div>

      <section
        v-if="options !== null"
        class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] p-4"
        :aria-labelledby="`${base}-${payload.locale}-options`"
      >
        <h3 :id="`${base}-${payload.locale}-options`" class="text-ui font-semibold">
          {{ t('admin.translation.options_heading') }}
        </h3>

        <ul v-if="options.length > 0" class="mt-3 space-y-3">
          <li v-for="option in options" :key="option.value" class="space-y-1">
            <UiInput
              :id="`${idPrefix}-${payload.locale}-option-${option.value}`"
              :model-value="optionValue(payload.locale, option.value)"
              @update:model-value="setOption(payload.locale, option.value, $event)"
              :label="t('admin.translation.option', { key: option.value })"
              :lang="payload.locale"
              maxlength="500"
              :error="errors[`translations.${payload.locale}.options.${option.value}`] ?? null"
            />
            <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
              <span class="font-medium text-[var(--color-ink-soft)]">
                {{ t('admin.translation.english_source') }}:
              </span>
              <span v-if="option.label.trim() !== ''" lang="en">{{ option.label }}</span>
              <span v-else class="italic">{{ t('admin.translation.no_source') }}</span>
            </p>
          </li>
        </ul>
        <p v-else class="mt-2 text-[0.8125rem] text-[var(--color-ink-muted)]">
          {{ t('admin.translation.no_options') }}
        </p>
      </section>
    </div>
  </div>
</template>

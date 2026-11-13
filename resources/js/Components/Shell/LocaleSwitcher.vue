<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { LocaleOption } from '@/i18n'
import { useLocaleSwitch } from './localeSwitch'

/**
 * The EN / বাংলা toggle — handover 19 (C3).
 *
 * Two toggle buttons in a labelled group rather than a select: there are two
 * languages, both names fit, and one press switches. Each button carries its
 * own `lang`, so "বাংলা" is set in the Bangla face and pronounced as Bangla
 * even on an English page. The pressed one is the current locale.
 *
 * Used in the header (from `sm`) and in the mobile drawer; the account menu
 * offers the same choice as menu radio items (UserMenu.vue).
 *
 * `compact` (a guest's header below `sm`, where the wordmark, Log in and
 * Register leave no room for two buttons) renders one button that names the
 * other language and switches to it.
 */
withDefaults(defineProps<{ size?: 'sm' | 'md'; compact?: boolean }>(), {
  size: 'sm',
  compact: false,
})

const { t, locale, locales } = useI18n()
const { switching, switchTo } = useLocaleSwitch()

function shortLabel(option: LocaleOption): string {
  return option.code === 'en' ? 'EN' : option.nativeLabel
}

const other = computed(
  () => locales.value.find((option) => option.code !== locale.value) ?? locales.value[0],
)
</script>

<template>
  <button
    v-if="compact && other"
    type="button"
    :lang="other.code"
    :aria-label="t('shell.language.switch_to', { language: other.nativeLabel })"
    :title="t('shell.language.switch_to', { language: other.nativeLabel })"
    :disabled="switching"
    :aria-busy="switching ? 'true' : 'false'"
    class="inline-flex h-8 min-w-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-2.5 font-ui text-[0.8125rem] font-medium text-[var(--color-ink-soft)] transition-colors hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)] disabled:cursor-wait"
    @click="switchTo(other.code)"
  >
    {{ shortLabel(other) }}
  </button>
  <div
    v-else
    role="group"
    :aria-label="t('shell.language.label')"
    :aria-busy="switching ? 'true' : 'false'"
    class="inline-flex shrink-0 items-center rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] p-0.5"
  >
    <button
      v-for="option in locales"
      :key="option.code"
      type="button"
      :lang="option.code"
      :aria-label="option.nativeLabel"
      :aria-pressed="option.code === locale ? 'true' : 'false'"
      :title="
        option.code === locale
          ? undefined
          : t('shell.language.switch_to', { language: option.nativeLabel })
      "
      :disabled="switching"
      class="inline-flex cursor-pointer items-center justify-center rounded-full font-ui font-medium transition-[background-color,color] duration-[var(--duration-quick)] disabled:cursor-wait"
      :class="[
        size === 'md' ? 'h-9 min-w-12 px-3.5 text-ui' : 'h-8 min-w-9 px-2.5 text-[0.8125rem]',
        option.code === locale
          ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]'
          : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]',
      ]"
      @click="switchTo(option.code)"
    >
      {{ shortLabel(option) }}
    </button>
    <span class="sr-only" aria-live="polite">{{
      switching ? t('shell.language.switching') : ''
    }}</span>
  </div>
</template>

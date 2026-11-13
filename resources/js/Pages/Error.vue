<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiCard } from '@/Components/Ui'
import { translate, useI18n, type TranslateParams } from '@/i18n'
import errorsEn from '../../../lang/en/ui/errors.json'

const props = defineProps<{
  status: number
}>()

type CatalogTree = { readonly [key: string]: string | CatalogTree }

function flattenCatalog(prefix: string, tree: CatalogTree, into: Record<string, string> = {}) {
  for (const [key, value] of Object.entries(tree)) {
    if (typeof value === 'string') into[`${prefix}.${key}`] = value
    else flattenCatalog(`${prefix}.${key}`, value, into)
  }

  return into
}

/**
 * Friendly error pages — handover 18, W2-PAGES-A.
 *
 * Plain, non-alarming copy for a 14-year-old. No stack trace, no upstream
 * status, no provider name ever reaches this page — the handler in
 * bootstrap/app.php strips all of it (docs/architecture.md §14). The status
 * number is shown large because it is what a student reads out to a teacher.
 *
 * Handover 19: the copy is the `errors.*` catalog in both languages; the
 * status numeral stays in Latin digits because it is a code, not a quantity.
 */
const page = usePage()
const { t } = useI18n()

/**
 * An error rendered before the session started carries no shared props, so no
 * catalog: fall back to the English file itself rather than showing keys.
 */
const english = translate.bind(null, flattenCatalog('errors', errorsEn as CatalogTree), 'en')

function tr(key: string, params?: TranslateParams): string {
  const text = t(key, params)

  return text === key ? english(key, params) : text
}

const ICONS: Record<number, string> = {
  403: 'lock',
  404: 'compass',
  419: 'clock',
  429: 'hourglass',
  500: 'stethoscope',
  503: 'refresh',
}

const content = computed(() => {
  const known = props.status in ICONS
  const slot = known ? String(props.status) : 'other'

  return {
    title: tr(`errors.status.${slot}.title`),
    body: tr(`errors.status.${slot}.body`),
    icon: ICONS[props.status] ?? 'alert',
  }
})

const isSignedIn = computed(() => page.props.auth?.user != null)

const primary = computed(() => {
  if (props.status === 419) {
    return { href: '/login', label: tr('errors.log_in_again'), icon: 'arrow-right' }
  }
  if (isSignedIn.value) return { href: '/dashboard', label: tr('errors.dashboard'), icon: 'home' }

  return { href: '/', label: tr('errors.home'), icon: 'home' }
})

/** "Go back" only when there is somewhere to go back to. */
const canGoBack = ref(false)

onMounted(() => {
  canGoBack.value = window.history.length > 1
})

function goBack(): void {
  window.history.back()
}
</script>

<template>
  <Head :title="content.title" />

  <section class="mx-auto flex max-w-2xl flex-col items-center py-10 text-center sm:py-16">
    <!--
      The status numeral is a watermark the student can still read out; the
      icon badge sits on its baseline rather than over a digit.
    -->
    <div class="relative pb-8 sm:pb-10">
      <p
        class="font-display text-[6rem] leading-none font-semibold tracking-[-0.04em] text-[color-mix(in_srgb,var(--color-accent)_28%,var(--color-paper))] tabular-nums select-none sm:text-[9rem]"
        aria-hidden="true"
      >
        {{ status }}
      </p>
      <span
        class="absolute bottom-0 left-1/2 flex size-16 -translate-x-1/2 items-center justify-center rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] text-[var(--color-accent-strong)] shadow-[var(--shadow-lift)] sm:size-20"
        aria-hidden="true"
      >
        <Icon :name="content.icon" class="size-7 sm:size-8" />
      </span>
    </div>

    <UiCard padding="lg" class="atelier-rise-in mt-6 w-full">
      <p class="text-label uppercase text-[var(--color-ink-soft)]">
        {{ tr('errors.eyebrow', { status: String(status) }) }}
      </p>
      <h1 class="mt-2 font-display text-[1.875rem] leading-tight font-semibold sm:text-[2.25rem]">
        {{ content.title }}
      </h1>
      <p class="mx-auto mt-3 max-w-md text-[var(--color-ink-soft)]">{{ content.body }}</p>

      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <UiButton :href="primary.href" :icon="primary.icon">{{ primary.label }}</UiButton>
        <UiButton v-if="canGoBack" variant="secondary" icon="arrow-left" @click="goBack">
          {{ tr('errors.go_back') }}
        </UiButton>
      </div>
    </UiCard>
  </section>
</template>

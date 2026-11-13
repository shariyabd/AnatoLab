<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, UiCard, UiPageHeader } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * Credit and licence status — PRD §42, handover 02's Definition of Done §6.
 *
 * The body of this page is `docs/asset-register.md`, converted server-side by
 * `AssetRegisterDocument`. It is rendered rather than retyped on purpose: an
 * attribution list maintained separately from the register is a list that goes
 * stale, and going stale here means crediting the wrong person or claiming a
 * right nobody granted.
 *
 * The banner above it is not decoration either. Until the register's §6 is
 * signed, no asset in it may be deployed publicly, and the page says so in the
 * first thing a reader sees rather than leaving them to infer it from a table
 * of `BLOCKED` rows. `assetsCleared` comes from `public/models/manifest.json` —
 * the same file `scripts/verify-models.mjs --release` checks — so the page
 * cannot claim clearance the release script would refuse.
 *
 * `v-html` is safe here because the HTML was produced from a repository file
 * with raw HTML stripped and unsafe link schemes disabled, and no part of it
 * comes from a request (see AssetRegisterDocument). It queries nothing and
 * derives nothing (invariant 8).
 *
 * Handover 19: the page chrome is the `attribution.*` catalog. The register
 * itself and the two BodyParts3D credit lines stay in English on purpose —
 * they are legal text, quoted exactly (D1), and carry `lang="en"`.
 */
const { t, d, locale } = useI18n()

/** Handover 19 D1: both readings of the BodyParts3D licence, verbatim. */
const BP3D_CREDITS = [
  'BodyParts3D, © The Database Center for Life Science licensed under CC Attribution-Share Alike 2.1 Japan',
  'BodyParts3D, © The Database Center for Life Science licensed under CC Attribution 4.0 International',
] as const

defineProps<{
  register: {
    html: string
    updatedAt: string | null
    assetsCleared: boolean
    modelCount: number
  }
}>()
</script>

<template>
  <Head :title="t('attribution.meta_title')" />

  <div class="mx-auto max-w-4xl">
    <UiPageHeader
      :eyebrow="t('attribution.eyebrow')"
      :title="t('attribution.title')"
      :lead="t('attribution.lead')"
    >
      <div class="mt-4 flex flex-wrap items-center gap-2">
        <UiBadge icon="file-text">{{ t('attribution.rendered_from') }}</UiBadge>
        <UiBadge v-if="register.updatedAt" icon="calendar">
          {{ t('attribution.updated', { date: d(register.updatedAt) }) }}
        </UiBadge>
        <UiBadge icon="cube">
          {{ t('attribution.models', { count: register.modelCount }) }}
        </UiBadge>
        <UiBadge v-if="register.assetsCleared" tone="success" icon="shield-check">
          {{ t('attribution.cleared') }}
        </UiBadge>
      </div>
    </UiPageHeader>

    <div class="space-y-6">
      <div
        v-if="!register.assetsCleared"
        role="note"
        aria-labelledby="licence-gate-heading"
        class="flex gap-4 rounded-card border border-[var(--color-warning-soft)] bg-[var(--color-warning-soft)] p-5 sm:p-6"
      >
        <span
          class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-warning-ink)]"
          aria-hidden="true"
        >
          <Icon name="alert" class="size-5" />
        </span>
        <div>
          <h2
            id="licence-gate-heading"
            class="font-display text-[1.25rem] font-semibold text-[var(--color-warning-ink)]"
          >
            {{ t('attribution.gate.title') }}
          </h2>

          <p class="mt-2 text-ui leading-relaxed text-[var(--color-ink)]">
            {{
              register.modelCount === 0
                ? t('attribution.gate.no_models')
                : t('attribution.gate.evaluation')
            }}
          </p>

          <p class="mt-2 text-ui leading-relaxed text-[var(--color-ink)]">
            {{ t('attribution.gate.original') }}
          </p>
        </div>
      </div>

      <UiCard padding="lg" data-testid="bp3d-credit">
        <div class="flex gap-4">
          <span
            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
            aria-hidden="true"
          >
            <Icon name="body" class="size-5" />
          </span>
          <div class="min-w-0">
            <h2 class="font-display text-[1.25rem] font-semibold">
              {{ t('attribution.bp3d.title') }}
            </h2>
            <p class="mt-2 text-ui leading-relaxed text-[var(--color-ink-soft)]">
              {{ t('attribution.bp3d.body') }}
            </p>
            <ul class="mt-4 space-y-2">
              <li
                v-for="credit in BP3D_CREDITS"
                :key="credit"
                lang="en"
                class="rounded-tile border-l-2 border-[var(--color-accent)] bg-[var(--color-surface-sunk)] px-4 py-2.5 font-mono text-[0.8125rem] break-words text-[var(--color-ink)]"
              >
                {{ credit }}
              </li>
            </ul>
            <p class="mt-3 text-[0.8125rem] text-[var(--color-ink-muted)]">
              {{ t('attribution.bp3d.illustrative') }}
            </p>
          </div>
        </div>
      </UiCard>

      <UiCard padding="lg">
        <p
          v-if="locale !== 'en'"
          class="mb-4 flex items-start gap-2 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2 text-[0.8125rem] text-[var(--color-ink-soft)]"
        >
          <Icon name="info" class="mt-0.5 size-4 shrink-0" />
          {{ t('attribution.register_language') }}
        </p>
        <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side; see the docblock. -->
        <article class="prose-doc" lang="en" v-html="register.html" />
      </UiCard>
    </div>
  </div>
</template>

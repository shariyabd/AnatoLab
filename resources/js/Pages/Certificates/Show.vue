<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import ExamFocusLayout from '@/Components/Exam/ExamFocusLayout.vue'
import { UiBadge, UiButton, UiCard, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { CertificateDto } from '@/types/exams'

/**
 * A public, printable certificate — handover 18, contract C2.
 *
 * Standalone layout (no app chrome), so it prints as a document. The toolbar
 * and verification banner are `print:hidden`; the certificate itself sets
 * its own page size and keeps its ornament when printed.
 *
 * Handover 19: the page chrome follows the viewer's locale (`certificates.*`),
 * but the title and scope are what was stored at issue time, in the issuing
 * language — a certificate is never renamed by a language switch. They carry
 * their own `lang` (detected from the script) so a Bangla title gets the
 * Bangla face on an English page and vice versa.
 */
defineOptions({ layout: ExamFocusLayout })

/** `certificate` is null when the code matches nothing (the page is then a 404). */
const props = withDefaults(defineProps<{ certificate: CertificateDto | null; code?: string }>(), {
  code: '',
})

const { t, n, d } = useI18n()

const issued = computed(() => {
  if (props.certificate === null) return ''
  const date = new Date(props.certificate.issuedAt)

  return Number.isNaN(date.getTime()) ? props.certificate.issuedAt : d(date, { dateStyle: 'long' })
})

/** Stored text is in the issuing language; tag it so the right face renders it. */
function langOf(text: string): 'bn' | 'en' {
  return /[\u0980-\u09FF]/.test(text) ? 'bn' : 'en'
}

type SentencePart =
  | { readonly kind: 'text'; readonly text: string }
  | { readonly kind: 'title' | 'scope' | 'percent' }

/**
 * The "has passed …" sentence with its three emphasised values. The word
 * order differs by language, so the catalog string carries {title}, {scope}
 * and {percent} and this splits it around them for styled inserts.
 */
const sentence = computed<readonly SentencePart[]>(() => {
  const template = namesScope.value ? t('certificates.passed_scope') : t('certificates.passed')

  return template
    .split(/(\{title\}|\{scope\}|\{percent\})/)
    .filter((piece) => piece !== '')
    .map((piece): SentencePart => {
      if (piece === '{title}') return { kind: 'title' }
      if (piece === '{scope}') return { kind: 'scope' }
      if (piece === '{percent}') return { kind: 'percent' }

      return { kind: 'text', text: piece }
    })
})

const percentText = computed(() =>
  props.certificate === null
    ? ''
    : n(Math.round(props.certificate.percent) / 100, { style: 'percent' }),
)

const verifyUrl = computed(() => {
  const code = props.certificate?.code ?? props.code

  return typeof window === 'undefined'
    ? `/certificates/${code}`
    : `${window.location.origin}/certificates/${code}`
})

/** "Heart exam … covering Heart" says the scope twice; only name it when the title does not. */
const namesScope = computed(
  () =>
    props.certificate !== null &&
    props.certificate.scopeLabel.trim() !== '' &&
    !props.certificate.title.toLowerCase().includes(props.certificate.scopeLabel.toLowerCase()),
)

function print(): void {
  window.print()
}
</script>

<template>
  <Head
    :title="
      certificate
        ? t('certificates.meta_title', { name: certificate.holderName })
        : t('certificates.meta_not_found')
    "
  />

  <!-- Unknown code -->
  <div
    v-if="certificate === null"
    class="mx-auto flex w-full max-w-xl flex-1 flex-col gap-6 px-4 py-6 sm:px-6 sm:py-10"
  >
    <Link href="/" class="atelier-display text-[1.25rem] font-semibold">AnatoLab</Link>
    <UiCard padding="lg" class="atelier-rise-in">
      <UiEmptyState
        icon="x-circle"
        :title="t('certificates.not_found_title')"
        :description="
          t('certificates.not_found_body', {
            code: code || t('certificates.not_found_that_code'),
          })
        "
      >
        <template #actions>
          <UiButton href="/" variant="secondary" icon="home">{{
            t('certificates.go_home')
          }}</UiButton>
        </template>
      </UiEmptyState>
    </UiCard>
  </div>

  <div
    v-else
    class="certificate-page mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 px-4 py-6 sm:px-6 sm:py-10"
  >
    <!-- Toolbar (screen only) -->
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
      <Link href="/" class="atelier-display text-[1.25rem] font-semibold">AnatoLab</Link>
      <div class="flex items-center gap-2">
        <UiBadge tone="success" icon="shield-check">{{ t('certificates.verified') }}</UiBadge>
        <UiButton icon="printer" @click="print">{{ t('certificates.print') }}</UiButton>
      </div>
    </div>

    <!-- The certificate -->
    <article
      class="certificate relative mx-auto w-full bg-[var(--color-surface)] text-center"
      aria-labelledby="certificate-title"
    >
      <div class="certificate__frame">
        <div
          class="certificate__inner flex flex-col items-center gap-4 px-5 py-10 sm:gap-5 sm:px-12 sm:py-14"
        >
          <span class="certificate__seal" aria-hidden="true">
            <Icon name="award" class="size-7" :weight="1.4" />
          </span>

          <p class="atelier-eyebrow tracking-[0.3em] [&:lang(bn)]:tracking-normal">
            {{ t('certificates.eyebrow') }}
          </p>

          <p class="text-ui italic text-[var(--color-ink-soft)]">
            {{ t('certificates.certifies') }}
          </p>

          <h1
            id="certificate-title"
            class="atelier-display text-[2rem] leading-tight font-semibold sm:text-[3rem]"
          >
            {{ certificate.holderName }}
          </h1>

          <div class="certificate__rule" aria-hidden="true" />

          <p
            class="max-w-xl font-serif text-[1.0625rem] leading-relaxed text-[var(--color-ink)]"
            data-testid="certificate-sentence"
          >
            <template v-for="(part, index) in sentence" :key="index">
              <template v-if="part.kind === 'text'">{{ part.text }}</template>
              <strong
                v-else-if="part.kind === 'title'"
                class="font-semibold"
                :lang="langOf(certificate.title)"
                data-testid="certificate-title"
                >{{ certificate.title }}</strong
              >
              <em v-else-if="part.kind === 'scope'" :lang="langOf(certificate.scopeLabel)">{{
                certificate.scopeLabel
              }}</em>
              <strong v-else class="font-semibold tabular-nums">{{ percentText }}</strong>
            </template>
          </p>

          <div class="mt-4 grid w-full max-w-xl grid-cols-1 gap-6 text-[0.8125rem] sm:grid-cols-2">
            <div class="border-t border-[var(--color-hairline-strong)] pt-2">
              <p class="font-semibold">{{ issued }}</p>
              <p class="text-[var(--color-ink-soft)]">{{ t('certificates.date_issued') }}</p>
            </div>
            <div class="border-t border-[var(--color-hairline-strong)] pt-2">
              <p class="font-mono font-semibold tracking-wider">{{ certificate.code }}</p>
              <p class="text-[var(--color-ink-soft)]">{{ t('certificates.code') }}</p>
            </div>
          </div>

          <p class="mt-2 text-[0.75rem] text-[var(--color-ink-muted)]">
            <span class="break-all">{{ t('certificates.verify_at', { url: verifyUrl }) }}</span>
          </p>

          <p class="atelier-display text-[1rem] font-semibold text-[var(--color-accent-ink)]">
            AnatoLab
          </p>
        </div>
      </div>
    </article>

    <p
      class="mx-auto flex max-w-xl items-center gap-2 text-center text-[0.8125rem] text-[var(--color-ink-soft)] print:hidden"
    >
      <Icon name="shield-check" class="size-4 shrink-0 text-[var(--color-success-ink)]" />
      {{ t('certificates.matches') }}
    </p>
  </div>
</template>

<style scoped>
/* A quiet double rule in the accent — engraved, not striped. */
.certificate {
  max-width: 60rem;
  border-radius: var(--radius-card);
  padding: 0.75rem;
  border: 1px solid color-mix(in srgb, var(--color-accent) 55%, transparent);
  background:
    linear-gradient(var(--color-surface), var(--color-surface)) padding-box,
    linear-gradient(
        135deg,
        color-mix(in srgb, var(--color-accent) 22%, var(--color-surface)),
        var(--color-surface) 45%,
        color-mix(in srgb, var(--color-accent) 22%, var(--color-surface))
      )
      border-box;
  box-shadow:
    inset 0 0 0 6px color-mix(in srgb, var(--color-accent-soft) 70%, var(--color-surface)),
    var(--shadow-lift);
}

.certificate__frame {
  border: 1px solid var(--color-hairline-strong);
  border-radius: calc(var(--radius-card) - 0.5rem);
  padding: 0.5rem;
}

.certificate__inner {
  position: relative;
  border: 2px double var(--color-accent-ink);
  border-radius: calc(var(--radius-card) - 0.75rem);
  background:
    radial-gradient(circle at 50% 0%, var(--color-accent-soft), transparent 60%),
    var(--color-surface);
}

/* Corner flourishes. */
.certificate__inner::before,
.certificate__inner::after {
  content: '';
  position: absolute;
  width: 2.5rem;
  height: 2.5rem;
  border-color: var(--color-accent);
  border-style: solid;
}

.certificate__inner::before {
  top: 0.75rem;
  left: 0.75rem;
  border-width: 2px 0 0 2px;
  border-top-left-radius: 0.5rem;
}

.certificate__inner::after {
  right: 0.75rem;
  bottom: 0.75rem;
  border-width: 0 2px 2px 0;
  border-bottom-right-radius: 0.5rem;
}

.certificate__seal {
  display: inline-flex;
  width: 4rem;
  height: 4rem;
  align-items: center;
  justify-content: center;
  border-radius: 9999px;
  background: var(--color-accent-strong);
  color: var(--color-on-accent);
  box-shadow:
    0 0 0 4px var(--color-surface),
    0 0 0 6px var(--color-accent);
}

.certificate__rule {
  width: 6rem;
  height: 2px;
  background: linear-gradient(90deg, transparent, var(--color-accent), transparent);
}

@media print {
  @page {
    size: A4 landscape;
    margin: 12mm;
  }

  :global(html),
  :global(body) {
    background: #fff !important;
  }

  .certificate-page {
    padding: 0;
    max-width: none;
  }

  /* One landscape A4 page (210mm less the 12mm margins), certificate centred. */
  .certificate {
    display: flex;
    min-height: 185mm;
    max-width: none;
    box-shadow: inset 0 0 0 6px color-mix(in srgb, var(--color-accent-soft) 70%, #fff);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
    break-inside: avoid;
  }

  .certificate__frame {
    display: flex;
    flex: 1;
  }

  .certificate__inner {
    flex: 1;
    justify-content: center;
  }
}
</style>

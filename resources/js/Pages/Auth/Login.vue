<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiInput } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import AuthShell from './Partials/AuthShell.vue'

/**
 * Log in — handover 18, W2-PAGES-A.
 *
 * This is a showcase build, so the seeded demo student is offered up front
 * (PlatformSeeder: student@anatolab.test / password). "Use the demo account"
 * only fills the fields; the student still presses Log in, so nothing is
 * submitted behind their back.
 */
const { t } = useI18n()

const DEMO_EMAIL = 'student@anatolab.test'
const DEMO_PASSWORD = 'password'

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const hasErrors = computed(() => Object.keys(form.errors).length > 0)

function useDemoAccount(): void {
  form.email = DEMO_EMAIL
  form.password = DEMO_PASSWORD
  form.clearErrors()
}

function submit(): void {
  form.post('/login', {
    onFinish: () => form.reset('password'),
  })
}
</script>

<template>
  <Head :title="t('auth.login.meta_title')" />

  <AuthShell
    :title="t('auth.login.title')"
    :lead="t('auth.login.lead')"
    organ="heart"
    :quote="t('auth.login.quote')"
    :quote-by="t('auth.login.quote_by')"
  >
    <div
      v-if="hasErrors"
      role="alert"
      class="mb-6 flex items-start gap-3 rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
    >
      <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
      <p>{{ t('auth.login.failed') }}</p>
    </div>

    <form class="space-y-5" novalidate @submit.prevent="submit">
      <UiInput
        id="email"
        v-model="form.email"
        :label="t('auth.login.email')"
        type="email"
        icon="user"
        autocomplete="email"
        required
        size="lg"
        :error="form.errors.email ?? null"
      />

      <UiInput
        id="password"
        v-model="form.password"
        :label="t('auth.login.password')"
        type="password"
        icon="lock"
        autocomplete="current-password"
        required
        size="lg"
        :error="form.errors.password ?? null"
      />

      <!--
        The label is the target, not just the box: clicking anywhere in it
        toggles the checkbox, which is what carries this past SC 2.5.8's 24px
        minimum.
      -->
      <label class="flex w-fit cursor-pointer items-center gap-2.5 py-1 text-ui">
        <input
          v-model="form.remember"
          type="checkbox"
          class="size-[1.125rem] accent-[var(--color-accent-strong)]"
        />
        {{ t('auth.login.remember') }}
      </label>

      <UiButton type="submit" size="lg" block :loading="form.processing">
        {{ form.processing ? t('auth.login.submitting') : t('auth.login.submit') }}
      </UiButton>
    </form>

    <div
      class="mt-6 rounded-tile border border-[var(--color-note-edge)] bg-[var(--color-note)] px-4 py-3.5"
      data-testid="demo-credentials"
    >
      <p class="flex items-center gap-2 text-ui font-medium">
        <Icon name="sparkles" class="size-4 text-[var(--color-accent-strong)]" />
        {{ t('auth.login.demo_title') }}
      </p>
      <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-soft)]">
        {{ t('auth.login.demo_body') }}
        <span class="font-mono text-[var(--color-ink)]">{{ DEMO_EMAIL }}</span>
        /
        <span class="font-mono text-[var(--color-ink)]">{{ DEMO_PASSWORD }}</span>
      </p>
      <UiButton variant="secondary" size="sm" class="mt-3" icon="user" @click="useDemoAccount">
        {{ t('auth.login.demo_use') }}
      </UiButton>
    </div>

    <template #footer>
      {{ t('auth.login.no_account') }}
      <Link
        href="/register"
        class="font-medium text-[var(--color-accent-ink)] underline underline-offset-2"
      >
        {{ t('auth.login.create_one') }}
      </Link>
    </template>
  </AuthShell>
</template>

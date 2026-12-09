<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiInput, UiSelect, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import AuthShell from './Partials/AuthShell.vue'
import { LEARNING_MODES } from '@/composables/useLearningMode'

/**
 * Create an account — handover 18, W2-PAGES-A.
 *
 * The two preference selects arrive as server-built option lists
 * (RegisteredUserController); nothing here decides what the levels are.
 */
interface Option {
  value: string
  label: string
}

const props = defineProps<{
  educationLevels: Option[]
  difficultyPreferences: Option[]
}>()

const { t } = useI18n()

/** Mirrors the minimum in RegisterRequest. */
const PASSWORD_MIN = 10

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  education_level: props.educationLevels[0]?.value ?? '',
  difficulty_preference: props.difficultyPreferences[0]?.value ?? '',
  // Handover 24: optional; '' follows the education level.
  learning_mode: '',
})

const educationOptions = computed<UiOption[]>(() =>
  props.educationLevels.map((option) => ({ value: option.value, label: option.label })),
)
const difficultyOptions = computed<UiOption[]>(() =>
  props.difficultyPreferences.map((option) => ({ value: option.value, label: option.label })),
)

const modeOptions = computed<UiOption[]>(() => [
  { value: '', label: t('learning-mode.register_auto') },
  ...LEARNING_MODES.map((mode) => ({ value: mode, label: t(`learning-mode.modes.${mode}.title`) })),
])

const hasErrors = computed(() => Object.keys(form.errors).length > 0)

function submit(): void {
  form.post('/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  })
}
</script>

<template>
  <Head :title="t('auth.register.meta_title')" />

  <AuthShell
    :title="t('auth.register.title')"
    :lead="t('auth.register.lead')"
    organ="brain"
    :quote="t('auth.register.quote')"
    :quote-by="t('auth.register.quote_by')"
  >
    <div
      v-if="hasErrors"
      role="alert"
      class="mb-6 flex items-start gap-3 rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
    >
      <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
      <p>{{ t('auth.register.failed') }}</p>
    </div>

    <form class="space-y-5" novalidate @submit.prevent="submit">
      <UiInput
        id="name"
        v-model="form.name"
        :label="t('auth.register.name')"
        autocomplete="name"
        required
        :error="form.errors.name ?? null"
      />

      <UiInput
        id="email"
        v-model="form.email"
        :label="t('auth.register.email')"
        type="email"
        autocomplete="email"
        required
        :error="form.errors.email ?? null"
      />

      <div class="grid gap-5 sm:grid-cols-2">
        <UiSelect
          id="education_level"
          v-model="form.education_level"
          :label="t('auth.register.education_level')"
          :options="educationOptions"
          :error="form.errors.education_level ?? null"
        />
        <UiSelect
          id="difficulty_preference"
          v-model="form.difficulty_preference"
          :label="t('auth.register.difficulty')"
          :options="difficultyOptions"
          :error="form.errors.difficulty_preference ?? null"
        />
      </div>

      <UiSelect
        id="learning_mode"
        v-model="form.learning_mode"
        :label="t('learning-mode.register_label')"
        :hint="t('learning-mode.register_hint')"
        :options="modeOptions"
        :error="form.errors.learning_mode ?? null"
      />

      <div class="grid gap-5 sm:grid-cols-2">
        <UiInput
          id="password"
          v-model="form.password"
          :label="t('auth.register.password')"
          type="password"
          autocomplete="new-password"
          required
          :hint="t('auth.register.password_hint', { count: PASSWORD_MIN })"
          :error="form.errors.password ?? null"
        />
        <UiInput
          id="password_confirmation"
          v-model="form.password_confirmation"
          :label="t('auth.register.password_confirm')"
          type="password"
          autocomplete="new-password"
          required
          :error="form.errors.password_confirmation ?? null"
        />
      </div>

      <UiButton type="submit" size="lg" block :loading="form.processing">
        {{ form.processing ? t('auth.register.submitting') : t('auth.register.submit') }}
      </UiButton>
    </form>

    <template #footer>
      {{ t('auth.register.have_account') }}
      <Link
        href="/login"
        class="font-medium text-[var(--color-accent-ink)] underline underline-offset-2"
      >
        {{ t('auth.register.log_in') }}
      </Link>
    </template>
  </AuthShell>
</template>

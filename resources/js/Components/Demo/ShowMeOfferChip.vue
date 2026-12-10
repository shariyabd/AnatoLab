<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import type { ShowMeOffer } from '@/composables/useShowMe'
import { useI18n } from '@/i18n'

/**
 * The tutor's offer to show something (handover 30): "Watch: {title}" for a
 * demonstration, "Open: {title}" for a link (handover 31's tours).
 *
 * Only ever an offer. Nothing starts until the student presses the button,
 * and a link goes nowhere until it is followed; the chip never moves focus.
 */
defineProps<{
  offer: ShowMeOffer
}>()

const emit = defineEmits<{
  start: [offer: ShowMeOffer]
}>()

const { t } = useI18n()

const chipClass =
  'inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-full bg-[var(--color-accent-soft)] px-3.5 text-[0.8125rem] font-semibold text-[var(--color-accent-ink)] hover:bg-[var(--color-accent)] hover:text-[var(--color-on-accent)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]'
</script>

<template>
  <Link
    v-if="offer.kind === 'link' && offer.href"
    :href="offer.href"
    :class="chipClass"
    data-show-me-offer="link"
  >
    <Icon name="external-link" class="size-4" />
    {{ t('show-me.offer.open', { title: offer.title }) }}
  </Link>
  <button
    v-else-if="offer.kind === 'demonstration'"
    type="button"
    :class="chipClass"
    data-show-me-offer="demonstration"
    @click="emit('start', offer)"
  >
    <Icon name="play" class="size-4" />
    {{ t('show-me.offer.watch', { title: offer.title }) }}
  </button>
</template>

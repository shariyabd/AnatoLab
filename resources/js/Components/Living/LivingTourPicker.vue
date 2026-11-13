<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { TOURS, type LivingTourKey } from './livingText'

/**
 * "Follow a meal / a breath / a heartbeat": starts a guided tour. `inline`
 * is the row of chips floating at the foot of the desktop stage; the default
 * is the list in the phone's Tours tab.
 */
withDefaults(defineProps<{ active: LivingTourKey | null; inline?: boolean }>(), { inline: false })
const emit = defineEmits<{ start: [tour: LivingTourKey] }>()

const { t } = useI18n()
</script>

<template>
  <nav
    v-if="inline"
    class="flex flex-wrap justify-center gap-1.5"
    :aria-label="t('living.tours.title')"
    data-testid="living-tour-picker"
  >
    <button
      v-for="tour in TOURS"
      :key="tour.key"
      type="button"
      class="living-glass living-tour-chip flex cursor-pointer items-center gap-2 rounded-full py-1.5 pr-3.5 pl-1.5 text-[0.8125rem] font-semibold"
      :data-testid="`living-tour-${tour.key}`"
      @click="emit('start', tour.key)"
    >
      <span
        class="flex size-7 items-center justify-center rounded-full bg-[rgb(240_138_111/0.2)] text-[var(--lab-accent)]"
      >
        <Icon :name="tour.icon" class="size-4" />
      </span>
      {{ t(`living.tours.${tour.key}`) }}
    </button>
  </nav>
  <section v-else data-testid="living-tour-picker">
    <h2 class="living-eyebrow">{{ t('living.tours.title') }}</h2>
    <p class="mt-1 mb-2 text-[0.75rem] leading-snug text-[var(--lab-muted)]">
      {{ t('living.tours.hint') }}
    </p>
    <ul class="flex flex-col gap-1">
      <li v-for="tour in TOURS" :key="tour.key">
        <button
          type="button"
          class="living-tour-button flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-left text-[0.875rem] font-medium"
          :class="{ 'is-active': active === tour.key }"
          :aria-pressed="active === tour.key ? 'true' : 'false'"
          :data-testid="`living-tour-${tour.key}`"
          @click="emit('start', tour.key)"
        >
          <span
            class="flex size-7 items-center justify-center rounded-full bg-[rgb(240_138_111/0.16)] text-[var(--lab-accent)]"
          >
            <Icon :name="tour.icon" class="size-4" />
          </span>
          <span class="flex-1">{{ t(`living.tours.${tour.key}`) }}</span>
          <Icon name="chevron-right" class="size-4 text-[var(--lab-muted)]" />
        </button>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.living-tour-chip {
  color: var(--lab-ink);
  transition: transform 140ms ease;
}
.living-tour-chip:hover {
  transform: translateY(-1px);
  border-color: rgb(240 138 111 / 0.5);
}
.living-tour-button {
  color: var(--lab-ink);
  border: 1px solid transparent;
}
.living-tour-button:hover {
  background: rgb(255 236 222 / 0.06);
}
.living-tour-button.is-active {
  border-color: rgb(240 138 111 / 0.45);
  background: rgb(240 138 111 / 0.1);
}
</style>

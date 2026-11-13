<script setup lang="ts">
import type { ExplanationPayload, LessonStep, StructureDto } from '@/types/lessons'

/** The guided explanation — PRD §8 step 3. Prose in short titled blocks. */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const payload = props.step.payload as ExplanationPayload
</script>

<template>
  <div class="space-y-6">
    <section
      v-for="(block, index) in payload.blocks"
      :key="index"
      class="space-y-2 border-l-2 border-[var(--color-accent-soft)] pl-4"
    >
      <h3
        v-if="block.heading"
        class="font-display text-subtitle font-semibold text-[var(--color-ink)]"
      >
        {{ block.heading }}
      </h3>
      <p class="font-body text-[1.0625rem] leading-relaxed text-[var(--color-ink)]">
        {{ block.body }}
      </p>
    </section>
  </div>
</template>

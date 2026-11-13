<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Deferred, Head, router, usePage } from '@inertiajs/vue3'
import { UiButton, UiCard, UiEmptyState, UiSkeleton, UiStat } from '@/Components/Ui'
import FirstRun from '@/Components/Onboarding/FirstRun.vue'
import StudyPlanCard from '@/Components/Coach/StudyPlanCard.vue'
import AccuracyTrend from '@/Components/Progress/AccuracyTrend.vue'
import AchievementGrid from '@/Components/Progress/AchievementGrid.vue'
import ActivityFeed from '@/Components/Progress/ActivityFeed.vue'
import ActivityHeatmap from '@/Components/Progress/ActivityHeatmap.vue'
import DashboardHero from '@/Components/Progress/DashboardHero.vue'
import FlashcardsDueCard from '@/Components/Progress/FlashcardsDueCard.vue'
import MasteryBar from '@/Components/Progress/MasteryBar.vue'
import RecentExamsCard from '@/Components/Progress/RecentExamsCard.vue'
import RecommendationCard from '@/Components/Progress/RecommendationCard.vue'
import WeakStructuresList from '@/Components/Progress/WeakStructuresList.vue'
import { useI18n } from '@/i18n'
import type { HistoryItem } from '@/types/exams'
import type { DashboardInsightsDto, ProgressDto } from '@/types/progress'

/**
 * The progress dashboard — PRD §18, redesigned in handover 18.
 *
 * Two tiers. `progress` (the summary) paints the hero, the KPI row, the
 * recommendation, system mastery and recent activity immediately. `insights`
 * is an Inertia deferred prop — charts, weak structures, the full badge
 * catalogue and the flashcard deck — fetched right after first paint, with
 * skeletons until it lands and a retry if it does not.
 *
 * Everything on this page is a number the server already computed. Mastery
 * is written by the `RecalculateMastery` queued job, never during a request
 * (docs/architecture.md §10). This component reads props and draws them and
 * asks no question (invariant 8). The one self-loading child is the Study
 * Coach card, which calls the study-plan API with its own loading and error
 * states; `recentExams` (the last three assessment sessions) is a plain prop.
 */
const props = withDefaults(
  defineProps<{
    progress: ProgressDto
    insights?: DashboardInsightsDto
    recentExams?: readonly HistoryItem[]
  }>(),
  { insights: undefined, recentExams: () => [] },
)

const page = usePage()
const user = computed(() => page.props.auth.user)
const { t, n } = useI18n()

/** The accuracy chart's window, as AnalyticsService sends it. */
const ACCURACY_DAYS = 14

function pct(value: number): string {
  return n(value / 100, { style: 'percent', maximumFractionDigits: 0 })
}

/**
 * Nothing done yet, so there is nothing for this page to report. Chosen from
 * counters the payload already carries: which version of the page to draw is
 * the page's decision, not a fact about the student's learning.
 */
const isFirstRun = computed(
  () =>
    props.progress.quiz.attempts === 0 &&
    props.progress.lessonsCompleted === 0 &&
    props.progress.recentActivity.length === 0,
)

const attemptedSystems = computed(() => props.progress.systems.filter((s) => s.attempts > 0).length)

/*
| A deferred prop that never arrives would leave skeletons on screen forever.
| After a generous wait the fallback turns into an error with a retry.
*/
const INSIGHTS_TIMEOUT_MS = 15_000
const insightsFailed = ref(false)
const retrying = ref(false)
let insightsTimer: ReturnType<typeof setTimeout> | null = null

function armInsightsTimer(): void {
  if (insightsTimer !== null) clearTimeout(insightsTimer)
  insightsTimer = setTimeout(() => {
    if (props.insights === undefined) insightsFailed.value = true
  }, INSIGHTS_TIMEOUT_MS)
}

function retryInsights(): void {
  insightsFailed.value = false
  retrying.value = true
  armInsightsTimer()
  router.reload({
    only: ['insights'],
    onError: () => {
      insightsFailed.value = true
    },
    onFinish: () => {
      retrying.value = false
    },
  })
}

watch(
  () => props.insights,
  (value) => {
    if (value !== undefined) insightsFailed.value = false
  },
)

onMounted(armInsightsTimer)
onBeforeUnmount(() => {
  if (insightsTimer !== null) clearTimeout(insightsTimer)
})
</script>

<template>
  <Head :title="t('dashboard.head_title')" />

  <div class="space-y-6 sm:space-y-8">
    <DashboardHero
      :name="user?.name ?? null"
      :first-run="isFirstRun"
      :gamification="progress.gamification"
    />

    <FirstRun v-if="isFirstRun" :name="user?.name ?? null" />

    <!-- KPI row -->
    <section aria-labelledby="kpi-heading">
      <h2 id="kpi-heading" class="sr-only">{{ t('dashboard.kpi.heading') }}</h2>
      <UiCard>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4">
          <UiStat
            :label="t('dashboard.kpi.mastery')"
            :value="pct(Math.round(progress.overallScore))"
            :hint="
              attemptedSystems === 0
                ? t('dashboard.kpi.no_systems')
                : t('dashboard.kpi.across_systems', { count: attemptedSystems })
            "
            icon="target"
          />
          <UiStat
            :label="t('dashboard.kpi.lessons')"
            :value="n(progress.lessonsCompleted)"
            :hint="t('dashboard.kpi.lessons_hint')"
            icon="book-open"
            tone="info"
          />
          <UiStat
            :label="t('dashboard.kpi.accuracy')"
            :value="
              progress.quiz.attempts === 0 ? '—' : pct(Math.round(progress.quiz.accuracyPercent))
            "
            :hint="
              t('dashboard.kpi.accuracy_hint', {
                correct: progress.quiz.correctAttempts,
                count: progress.quiz.attempts,
              })
            "
            icon="check-circle"
            tone="success"
          />
          <Deferred data="insights">
            <template #fallback>
              <div class="flex items-start gap-3.5" aria-busy="true">
                <UiSkeleton width="2.5rem" height="2.5rem" rounded="md" />
                <div class="flex-1 space-y-2">
                  <UiSkeleton width="60%" height="0.75rem" />
                  <UiSkeleton width="40%" height="1.5rem" />
                </div>
              </div>
            </template>
            <UiStat
              :label="t('dashboard.kpi.cards_due')"
              :value="n(insights?.flashcards.due ?? 0)"
              :hint="t('dashboard.kpi.deck_hint', { count: insights?.flashcards.total ?? 0 })"
              icon="cards"
              tone="warning"
            />
          </Deferred>
        </dl>
      </UiCard>
    </section>

    <!-- Continue learning -->
    <section aria-labelledby="continue-heading">
      <h2 id="continue-heading" class="mb-3 font-display text-[1.375rem] font-semibold">
        {{ t('dashboard.continue.heading') }}
      </h2>
      <div class="grid gap-4 md:grid-cols-5 md:gap-6">
        <UiCard class="md:col-span-3">
          <RecommendationCard
            v-if="progress.recommendation"
            :recommendation="progress.recommendation"
          />
          <UiEmptyState
            v-else
            compact
            icon="compass"
            :title="t('dashboard.continue.up_to_date_title')"
            :description="t('dashboard.continue.up_to_date_body')"
          >
            <template #actions>
              <UiButton variant="secondary" href="/explore" icon="cube">{{
                t('dashboard.continue.explore')
              }}</UiButton>
            </template>
          </UiEmptyState>
        </UiCard>

        <div class="md:col-span-2">
          <Deferred data="insights">
            <template #fallback>
              <UiSkeleton height="12rem" rounded="card" />
            </template>
            <FlashcardsDueCard v-if="insights" :stats="insights.flashcards" />
          </Deferred>
        </div>
      </div>
    </section>

    <!-- Study coach + recent exams (handover 18 integration slot). -->
    <div data-slot="dashboard-integration" class="grid items-start gap-4 md:grid-cols-2 md:gap-6">
      <StudyPlanCard heading-tag="h2" :max-steps="4" />
      <RecentExamsCard :exams="recentExams" />
    </div>

    <!-- Insights failed to load -->
    <UiCard v-if="insightsFailed && insights === undefined">
      <UiEmptyState
        compact
        icon="alert"
        :title="t('dashboard.insights.error_title')"
        :description="t('dashboard.insights.error_body')"
      >
        <template #actions>
          <UiButton icon="refresh" :loading="retrying" @click="retryInsights">{{
            t('dashboard.insights.retry')
          }}</UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-8">
      <div class="min-w-0 space-y-6 lg:space-y-8">
        <Deferred data="insights">
          <template #fallback>
            <div v-if="!insightsFailed" class="space-y-6" aria-busy="true">
              <span class="sr-only" role="status">{{ t('dashboard.insights.loading') }}</span>
              <UiSkeleton height="14rem" rounded="card" />
              <UiSkeleton height="16rem" rounded="card" />
              <UiSkeleton height="12rem" rounded="card" />
            </div>
          </template>

          <template v-if="insights">
            <div class="grid gap-6 xl:grid-cols-2">
              <UiCard as="section" aria-labelledby="activity-heading">
                <template #header>
                  <h2 id="activity-heading" class="font-display text-[1.125rem] font-semibold">
                    {{ t('dashboard.sections.activity') }}
                  </h2>
                </template>
                <ActivityHeatmap :days="insights.activity" />
              </UiCard>

              <UiCard as="section" aria-labelledby="accuracy-heading">
                <template #header>
                  <h2 id="accuracy-heading" class="font-display text-[1.125rem] font-semibold">
                    {{ t('dashboard.sections.accuracy', { days: ACCURACY_DAYS }) }}
                  </h2>
                </template>
                <AccuracyTrend :days="insights.accuracy" />
              </UiCard>
            </div>

            <UiCard as="section" aria-labelledby="weak-heading">
              <template #header>
                <div class="flex items-baseline justify-between gap-3">
                  <h2 id="weak-heading" class="font-display text-[1.125rem] font-semibold">
                    {{ t('dashboard.sections.weak') }}
                  </h2>
                  <span class="text-[0.8125rem] text-[var(--color-ink-muted)]">{{
                    t('dashboard.sections.weak_hint')
                  }}</span>
                </div>
              </template>
              <WeakStructuresList
                v-if="insights.weakStructures.length > 0"
                :structures="insights.weakStructures"
              />
              <UiEmptyState
                v-else
                compact
                icon="target"
                :title="t('dashboard.sections.no_weak_title')"
                :description="t('dashboard.sections.no_weak_body')"
              >
                <template #actions>
                  <UiButton variant="secondary" href="/quizzes" icon="target">{{
                    t('dashboard.sections.take_quiz')
                  }}</UiButton>
                </template>
              </UiEmptyState>
            </UiCard>

            <UiCard as="section" aria-labelledby="badges-heading">
              <template #header>
                <h2 id="badges-heading" class="font-display text-[1.125rem] font-semibold">
                  {{ t('dashboard.sections.achievements') }}
                </h2>
              </template>
              <AchievementGrid
                v-if="insights.achievements.length > 0"
                :achievements="insights.achievements"
              />
              <UiEmptyState
                v-else
                compact
                icon="award"
                :title="t('dashboard.sections.no_badges_title')"
                :description="t('dashboard.sections.no_badges_body')"
              />
            </UiCard>
          </template>
        </Deferred>
      </div>

      <aside class="min-w-0 space-y-6 lg:space-y-8">
        <UiCard as="section" aria-labelledby="system-mastery-heading">
          <template #header>
            <h2 id="system-mastery-heading" class="font-display text-[1.125rem] font-semibold">
              {{ t('dashboard.sections.system_mastery') }}
            </h2>
          </template>
          <div v-if="progress.systems.length > 0" class="space-y-5">
            <MasteryBar v-for="system in progress.systems" :key="system.slug" :system="system" />
          </div>
          <UiEmptyState
            v-else
            compact
            icon="layers"
            :title="t('dashboard.sections.nothing_published_title')"
            :description="t('dashboard.sections.nothing_published_body')"
          />
        </UiCard>

        <UiCard as="section" aria-labelledby="activity-feed-heading">
          <template #header>
            <h2 id="activity-feed-heading" class="font-display text-[1.125rem] font-semibold">
              {{ t('dashboard.sections.recent_activity') }}
            </h2>
          </template>
          <ActivityFeed :entries="progress.recentActivity" />
        </UiCard>
      </aside>
    </div>
  </div>
</template>

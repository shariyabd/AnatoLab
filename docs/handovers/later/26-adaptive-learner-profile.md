# Handover 26 — Adaptive Learning & Learner Profile

**PRD:** Final PRD 5.10 (Adaptive Learning), §14 (Personal Learning Profile), §12 (measurement dimensions)
· **Stage:** S3 · **Mode:** Parallel with 23, 37, 45 · **Branch:** `feat/f26-adaptive-learner-profile`

**Depends on:** 24 (`LearningModeResolver`), 25 (`MisconceptionService`, `MisconceptionRecommendationSource`)
**Consumed by:** 29/31/32 (register recommendation sources), 41 (journey thresholds), 42 (skill
dimension per new question type), 46 (class analytics), 43 (progress map)

> Read first: `docs/handovers/final-prd-program.md` (§4.7, §6) · `CLAUDE.md` invariants 1, 6, 7 ·
> handover 10 delivery (mastery, recommendations) · handover 18 C2 (assessment sessions) · handover 25

## Objective

Measure learning along **skill dimensions** (recognition, spatial, functional, relational,
vocabulary, application), capture **response confidence**, and use them — together with
accuracy, recency, misconceptions, attempt history and difficulty — to **adapt** practice
selection and recommendations. Publish a **learner profile** (§14) and turn recommendations
into a **registry** so later activity types plug in without editing `RecommendationService`.

## Already exists — do not rebuild

- `learning_mastery` + `MasteryCalculator` (accuracy, recency `HALF_LIFE_DAYS=14`, hint reliance, coverage) — unchanged.
- `RecommendationService::recommend` → `Recommendation{organ, activity, slug, title, reason, weakestFactor, score}`;
  `RecommendedActivity` lesson|quiz; route `api.v1.progress.recommendations`.
- `AssessmentSessionService::start` (weighted toward weak structures when `scopeType=mixed`).
- `attempts`, `questions` (`type`, `difficulty`, `metadata`), `learning_events`, `StudyCoachAgent` (reads mastery).
- `AttemptObserver` — do not edit; add your own.

## Out of scope

- New question types and their dimension mapping → **42** (uses `SkillDimension`).
- Misconception detection → **25**. Learning modes → **24**. Class-level analytics → **46**.

## Ownership (exclusive)

- `app/Enums/SkillDimension.php`, `app/Enums/LearningStyle.php`
- Migrations: `*_add_skill_dimension_to_questions_table.php`, `*_add_confidence_to_attempts_table.php`,
  `*_add_preferred_style_to_users_table.php`, `*_create_learner_skill_scores_table.php`
- `app/Models/LearnerSkillScore.php`
- `app/Services/Learning/SkillScoreService.php`, `SkillDimensionInferrer.php`, `LearnerProfileService.php`, `LearnerProfile.php` (+ nested DTOs), `LearningStyleEstimator.php`, `AdaptiveSelectionPolicy.php`
- `app/Services/Progress/Recommendations/**` — `RecommendationSource` (interface), `MasteryRecommendationSource` (today's logic moved verbatim), `RecommendationRanker`
- `app/Observers/SkillScoreAttemptObserver.php`, `app/Providers/AdaptiveLearningServiceProvider.php`
- `app/Http/Controllers/Api/V1/LearnerProfileController.php`, `app/Http/Controllers/Web/LearnerProfilePageController.php`, `app/Http/Resources/Learning/LearnerProfileResource.php`
- `routes/features/learner-profile.php`
- `resources/js/Pages/Profile/Learning.vue`, `resources/js/Components/Profile/**` (`SkillRadar.vue`, `SkillBars.vue`, `MisconceptionList.vue`), `resources/js/Components/Quiz/ConfidencePicker.vue`, `resources/js/types/profile.ts`
- `database/seeders/SkillDimensionBackfillSeeder.php`
- `lang/{en,bn}/ui/profile.json`
- Tests: `tests/Feature/Learning/{SkillScore,LearnerProfile,AdaptiveSelection,RecommendationRegistry}Test.php`, `resources/js/Components/Profile/*.test.ts`, `ConfidencePicker.test.ts`, `tests/e2e/learner-profile.spec.ts`

## Additive edits to foreign files

- `app/Services/Progress/RecommendationService.php` (§6: 26 only) — becomes a merger over tagged sources; public signature unchanged.
- `app/Services/Progress/Recommendation.php` — `activity` becomes `string` (values of `RecommendedActivity` or a source key) — **contract change from here on** (program doc §4.7); update `RecommendationResource` and `StudyCoachAgent` call sites accordingly.
- `app/Services/Assessment/AssessmentSessionService.php` (§6: 26 in S3) — selection delegates weighting to `AdaptiveSelectionPolicy`; default difficulty from `LearningModeResolver::defaultDifficulty` when the request omits it.
- `app/Http/Requests/Assessment/RecordAttemptRequest.php`, `app/Http/Requests/Exams/AnswerSessionRequest.php` — optional `confidence` (1–3).
- `app/Services/Assessment/AttemptData.php` — optional `?int $confidence`; persisted on the attempt.
- `resources/js/Pages/Quiz/Show.vue`, `resources/js/Pages/Exams/Take.vue` — insert `<ConfidencePicker>` under the answer (one insertion each); exam mode: optional, never required.
- `app/Services/Learning/Recommendations/MisconceptionRecommendationSource.php` (owned by 25) — add `implements RecommendationSource` and `recommend()` mapping 25's `candidates()` to `Recommendation` (activity `misconception`).
- `app/Models/Question.php`, `Attempt.php`, `User.php` — casts/fillable for the new columns.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\AdaptiveLearningServiceProvider::class` (after `ProgressServiceProvider` and `MisconceptionServiceProvider`). It creates tag `progress.recommendation-sources` and tags `MasteryRecommendationSource` and `MisconceptionRecommendationSource`.
- `DatabaseSeeder`: `SkillDimensionBackfillSeeder::class` after `QuestionBankSeeder`.
- `config/navigation.php`: user-menu entry `profile.learning` → route `profile.learning` (students).
- No new `LearningEventType` cases.

## Contract published

### Enums / columns

`SkillDimension`: recognition | spatial | functional | relational | vocabulary | application.
`LearningStyle`: visual | reading | practice | mixed.
`questions.skill_dimension` string(20) null — inferred when null by `SkillDimensionInferrer`
(spatial type ⇒ spatial; mcq asking function/`metadata.focus=function` ⇒ functional; short_answer ⇒ vocabulary; else recognition).
`attempts.confidence` unsigned tinyint null (1 = guess, 2 = unsure, 3 = sure).
`users.preferred_style` string(10) null (explicit override).

`learner_skill_scores`: `id`, `user_id` fk cascade, `topic_type` string(10) (`TopicType`), `topic_id` unsigned bigint,
`dimension` string(20), `score` decimal(5,4), `attempts` unsigned int, `updated_at`. Unique (`user_id`,`topic_type`,`topic_id`,`dimension`); index (`user_id`,`dimension`).
Score = recency-weighted accuracy (same half-life as mastery); confident-wrong answers weigh 1.5×; guessed-correct 0.5×.

### Services

```php
interface RecommendationSource { public function key(): string; public function recommend(User $u, string $locale): array; } // list<Recommendation>
final class LearnerProfileService { public function profile(User $u, string $locale): LearnerProfile; }
final class AdaptiveSelectionPolicy { public function weights(User $u, Collection $candidateQuestions): array; } // questionId => weight
final class SkillScoreService { public function apply(Attempt $a): void; public function forUser(User $u, ?TopicType $t = null): Collection; }
```

`LearnerProfile {mode, masteryPercent, skills:[{dimension, percent, attempts}], vocabularyPercent,
misconceptions:[…25 shape], completedLessons, assessmentHistory:{taken, passed, averagePercent},
preferredStyle:{value, source:'explicit'|'estimated'}, recommendations: Recommendation[]}`.

Adaptive rule (documented, unit-tested): weight = base × (1 + weakness(dimension)) × (1 + 0.5·linkedActiveMisconception)
× recencyBoost; difficulty shifts ±1 after 3 consecutive high/low confident results, clamped 1–3.

### HTTP

| Method | Path | Name | Response |
|---|---|---|---|
| GET | `/api/v1/profile/learning` | `api.v1.profile.learning` | `{data: LearnerProfile}` camelCase |
| GET | `/profile/learning` | `profile.learning` | Inertia `Profile/Learning` |
| PUT | `/profile/learning/style` | `profile.learning.style` | `{preferred_style}` → back |

---

## Phases

### Phase 1 — Contract: enums, columns, skill-score table

**Tasks:** enums, four migrations, model, casts, `resources/js/types/profile.ts`.
**Depends on:** 24, 25 merged.
**Acceptance criteria:** 1. All columns nullable; existing attempt/question tests green. 2. Unique index on skill scores.
**Tests:** Pest migration/model tests.
**Commit:** `feat(learning): skill dimensions, confidence and skill scores schema`

### Phase 2 — Skill scoring + backfill

**Tasks:** `SkillDimensionInferrer`, `SkillScoreService`, `SkillScoreAttemptObserver`, provider, backfill seeder (sets `skill_dimension` on bank questions where inferable); confidence plumbing through `AttemptData` + requests.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. One attempt updates exactly one (structure, dimension) row plus organ/system roll-ups. 2. Confident-wrong lowers more than unsure-wrong. 3. Missing confidence ⇒ neutral weight.
**Tests:** Pest unit (formula table), feature (quiz attempt with confidence).
**Commit:** `feat(learning): skill scores from attempts and confidence`

### Phase 3 — Recommendation registry (behaviour-preserving)

**Tasks:** `RecommendationSource`, move existing logic verbatim into `MasteryRecommendationSource`, `RecommendationRanker` (score desc, de-dup by target, cap), `RecommendationService` merges tagged sources; `Recommendation.activity` → string; update resource + `StudyCoachAgent`; add `implements` + `recommend()` to 25's source; tag both.
**Depends on:** Phase 2.
**Acceptance criteria:** 1. **Every existing recommendation/progress/study-coach test passes unchanged.** 2. With an active misconception, a `misconception` recommendation appears. 3. A test source registered via the tag appears without editing `RecommendationService`.
**Tests:** existing F10 suite + new `RecommendationRegistryTest`.
**Commit:** `refactor(progress): recommendation sources registry`

### Phase 4 — Adaptive selection

**Tasks:** `AdaptiveSelectionPolicy`; `AssessmentSessionService` delegates weighting for `mixed` and `organ` scopes; default difficulty from `LearningModeResolver`; difficulty step rule.
**Depends on:** Phase 3.
**Acceptance criteria:** 1. Seeded RNG: weak-dimension questions are over-represented (statistical test over 200 draws). 2. Explicit `difficulty` in request always wins. 3. Exam-mode question count/pass mark unchanged.
**Tests:** Pest with seeded randomness; existing assessment session tests green.
**Commit:** `feat(assessment): adaptive question selection`

### Phase 5 — Learner profile service + API

**Tasks:** `LearningStyleEstimator` (event mix over 30 days: explore/atlas ⇒ visual, lessons ⇒ reading, quiz/flashcards ⇒ practice), `LearnerProfileService`, resource, API route.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. Profile contains every §14 field. 2. Query count bounded (≤ 12). 3. Users see only their own profile.
**Tests:** Pest feature + query-count assertion, en/bn.
**Commit:** `feat(learning): learner profile API`

### Phase 6 — Profile page + confidence picker

**Tasks:** `Profile/Learning.vue` (skill radar/bars, misconceptions via 25's `MisconceptionCard`, style override, recommendations), `ConfidencePicker.vue` (3 segmented options, keyboard, optional), insertions in `Quiz/Show.vue` and `Exams/Take.vue`; `profile.json` EN/BN.
**Depends on:** Phase 5.
**Acceptance criteria:** 1. Profile shows e.g. "Spatial 81% · Functional 64%" and a recommendation. 2. Confidence is sent with answers and never blocks answering. 3. axe clean.
**Tests:** Vitest components; Playwright `learner-profile.spec.ts` (answer with confidence → profile updates).
**Commit:** `feat(profile): learner profile page and confidence capture`

## Handover acceptance criteria

1. Skill scores across six dimensions update from every attempt, weighted by confidence.
2. Practice selection adapts to weak dimensions and active misconceptions.
3. Recommendation registry live; prior behaviour preserved (F10 tests unchanged).
4. Learner profile page and API cover every §14 field.

## Constraints

- Never weaken mastery: `MasteryCalculator` and `learning_mastery` unchanged.
- Confidence must not affect correctness or XP.
- No answer keys in profile payloads (weak structures by name only).
- Eloquent only; bounded queries; services take `User` + `string $locale`.

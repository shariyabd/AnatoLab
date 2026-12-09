# Handover 41 — My Body, A–Z Learning Journey

**PRD:** `AnatoLab_Final_PRD.md` §6.8 (My Body A–Z), §17 module "My Body A–Z" ·
**Stage:** S8 · **Mode:** Parallel with 42, 43, 50 · **Branch:** `feat/f41-my-body-a-z`
**Depends on:** 26 (skill scores, recommendation registry), 29 (teach-back levels),
38, 39, 40 (health learning events)
**Consumed by:** 43 (may add achievements on journey levels via its own criteria)

> Read first: `docs/handovers/final-prd-program.md` §4.7, §4.8, §4.10, §5 ·
> handover 26 contract (RecommendationSource) · handover 10 delivery (mastery).

## Objective

A structured, five-level health-literacy journey through every organ and body system —
**Know It → Understand It → Protect It → Recognize It → Apply It** — computed from signals
the platform already records, persisted as progress, and presented as an A–Z body map with a
clear "next step".

## Already exists — do not rebuild

- `learning_mastery`, `MasteryCalculator`, `learning_events` (+ §5 cases: `health_topic_viewed`,
  `condition_viewed`, `red_flags_viewed`, `system_map_viewed`, `demonstration_completed`,
  `tour_completed`, `teach_back_submitted`, …).
- `learner_skill_scores` + `SkillDimension` (26), `LearnerProfileService` (26).
- `teach_back_attempts.understanding_level` (29), `mission_attempts.completed`,
  `simulation_sessions.result`, `assessment_sessions` (`mode`, `passed`, `scope_type`).
- `BodyTaxonomySeeder` systems/organs (published + coming-soon).

## Out of scope

| Item | Owner |
|---|---|
| Achievements/XP for journey levels | 43 |
| Content for health levels | 36/38/39/40 |
| New assessment types | 42 |

## Ownership (exclusive)

- migration `*_create_journey_progress_table.php`, `app/Models/JourneyProgress.php`
- `app/Enums/JourneyLevel.php`
- `app/Services/Journey/**` (`JourneyService`, `JourneyRules`, `Requirement` interface + one class per requirement, `JourneyStatus`, `JourneyRecommendationSource`)
- `app/Listeners/Journey/**` (re-evaluate on relevant events), `app/Providers/JourneyServiceProvider.php`
- `config/journey.php` (thresholds)
- `app/Http/Controllers/Web/MyBodyController.php`, `app/Http/Controllers/Api/V1/JourneyController.php`,
  `app/Http/Resources/Journey/**`, `routes/features/journey.php`
- `resources/js/Pages/MyBody/{Index,Show}.vue`, `resources/js/Components/Journey/**`, `resources/js/types/journey.ts`
- `lang/{en,bn}/ui/journey.json`
- tests: `tests/Feature/Journey/**`, `tests/Unit/Journey/**`, Vitest beside components, `tests/e2e/my-body.spec.ts`

## Additive edits to foreign files

None (recommendations go through 26's `progress.recommendation-sources` tag).

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\JourneyServiceProvider::class`
- `config/navigation.php` `main`: `{key: 'my-body', route: 'my-body.index', icon: 'body'}`

## Contract published

```
journey_progress: id, user_id FK, subject_type (organ|body_system), subject_id, level (JourneyLevel int 0..5),
  achieved_at json  ({"1":"2026-…","2":…}), evaluated_at, timestamps; unique (user_id, subject_type, subject_id)
```

`JourneyLevel`: 0 none · 1 know · 2 understand · 3 protect · 4 recognize · 5 apply.
Levels are **sequential**: level n requires n−1.

**Requirement rules** (per organ; thresholds in `config/journey.php`):

| Level | Requirement classes (all must pass) |
|---|---|
| 1 Know It | `SkillAtLeast(recognition, 0.7)`, `SkillAtLeast(spatial, 0.7)`, organ explored (`organ_viewed`) |
| 2 Understand It | `SkillAtLeast(functional, 0.7)`, `SkillAtLeast(relational, 0.6)`, `EventAny([demonstration_completed, tour_completed, system_map_viewed])` for the organ/system |
| 3 Protect It | `EventCount(health_topic_viewed, ≥ 3 distinct topics incl. healthy_habits + nutrition + prevention)` |
| 4 Recognize It | `EventAny(condition_viewed)` for the organ, `Event(red_flags_viewed)` (any), skill ≥ 0.6 on organ (any dimension avg) |
| 5 Apply It | `MissionCompleted(organ)` or `SimulationCompleted(organ)`, `TeachBackLevelAtLeast(organ, 3)`, `ExamPassed(scope organ or its system, ≥ 5 questions)` |

A requirement whose source has **no content** for that organ (e.g. no approved health
statements, no mission) is reported `unavailable` and does **not** block — the level shows
"some activities coming soon". System level = minimum level across its published organs.

```php
JourneyService::status(User $u, Organ|BodySystem $subject, string $locale): JourneyStatus
  // {subject, level, levels:[{level, title, achieved, achievedAt?, requirements:[{key, label, met, unavailable, href?}]}], next?:{level, requirementKey, href}}
JourneyService::overview(User $u, string $locale): JourneyOverview // A–Z organs + systems with levels
JourneyService::evaluate(User $u, Organ $o): JourneyProgress       // idempotent, persists
```

API (`auth`): `GET /api/v1/journey` → `api.v1.journey.index`; `GET /api/v1/journey/{type}/{slug}` → `api.v1.journey.show`.
Web: `GET /my-body` → `my-body.index` (`MyBody/Index`); `GET /my-body/{type}/{slug}` → `my-body.show`.

`JourneyRecommendationSource` (tag `progress.recommendation-sources`): returns the next unmet,
available requirement for the user's 3 most recently active organs, activity key `journey`.

## Phases

### Phase 1 — Schema, level enum, requirement interface (contract)
**Depends on:** 26, 29, 38, 39, 40 merged.
**Tasks:** 1. Migration, model, enum, `config/journey.php`. 2. `Requirement` interface
`evaluate(User, Organ): RequirementResult {met, unavailable, href?}`. 3. `JourneyStatus`/`JourneyOverview` DTOs, `types/journey.ts`.
**Acceptance:** migration green; DTO shape snapshot test.
**Commit:** `feat(journey): journey progress schema and requirement contract`

### Phase 2 — Requirement classes
**Depends on:** P1.
**Tasks:** 1. `SkillAtLeast` (reads `learner_skill_scores`), `EventAny`/`EventCount` (reads
`learning_events` by context organ/system), `TeachBackLevelAtLeast`, `MissionCompleted`,
`SimulationCompleted`, `ExamPassed`. 2. "Unavailable" detection per class (no published
missions/simulations/teach-back prompts/approved statements for the organ).
**Acceptance:** 1. Each class unit-tested for met / not met / unavailable. 2. Eloquent only, no N+1 (batched per organ).
**Tests:** `tests/Unit/Journey/Requirements/*Test.php`.
**Commit:** `feat(journey): requirement rules from existing learning signals`

### Phase 3 — JourneyService and event-driven evaluation
**Depends on:** P2.
**Tasks:** 1. `JourneyService::status/overview/evaluate` (sequential levels, system = min of
organs). 2. Listeners on `LearningEvent` created, `Attempt` saved (own observer), lesson
completion, assessment session submitted → queue `EvaluateJourney` job (debounced per user+organ).
3. `JourneyRecommendationSource` registered.
**Acceptance:** 1. Level never decreases once achieved (achieved_at kept). 2. Re-evaluation idempotent.
3. Recommendation points to the first unmet available requirement.
**Tests:** feature tests simulating a learner through levels 1→5 with factories.
**Commit:** `feat(journey): journey evaluation and next-step recommendations`

### Phase 4 — API and A–Z pages
**Depends on:** P3.
**Tasks:** 1. Controllers/resources/routes. 2. `MyBody/Index.vue`: A–Z organ index (alphabetic
in current locale, Bangla collation via `Intl.Collator`), system rows with level rings
(`UiProgressRing`), filter by level, coming-soon organs greyed. 3. `MyBody/Show.vue`: five
level cards, requirement checklist with links (`href`), "unavailable" items labelled.
**Acceptance:** 1. Pages display only (no queries in templates). 2. Keyboard + screen-reader
labels for rings. 3. Next-step CTA matches `next`.
**Tests:** Pest API tests; Vitest for index sorting (en/bn) and level cards.
**Commit:** `feat(journey): my body A–Z map and level pages`

### Phase 5 — e2e
**Tasks:** Playwright: seeded learner at level 2 on heart → view requirements → complete a
health topic view → level 3 shown after evaluation; Bangla index ordering.
**Acceptance:** green.
**Commit:** `test(journey): A–Z journey progression`

## Handover acceptance criteria

1. Five sequential levels per organ, computed only from recorded signals.
2. Missing content never blocks a learner (unavailable ≠ unmet).
3. Progress persisted and monotonic.
4. A–Z map in both locales with next-step recommendation via the registry.

## Constraints

- Do not edit `RecommendationService`, `GamificationService` or any other lane's tables.
- Goal is health literacy: copy must never imply medical qualification.
- Thresholds in config, not code.

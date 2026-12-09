# Handover 43 — Gamification v2

**PRD:** `AnatoLab_Final_PRD.md` §13 · **Stage:** S8 · **Mode:** Parallel with 41, 42, 50
**Branch:** `feat/f43-gamification-v2`
**Depends on:** 31 (tours), 32 (stories), 33 (missions v2), 34 (escape rooms), plus 25/26/29 learning events
**Consumed by:** —

> Read first: `docs/handovers/final-prd-program.md` (binding) · `CLAUDE.md` invariants ·
> handover 10 delivery (`delivered/10-progress-mastery.md`) · handover 18 §C4 (flashcards XP)

## Objective

Make gamification reward **learning behaviour**, not speed. Missions, simulations, stories,
escape rooms, teach-back and tours start earning XP. Badges get tiers. A body-silhouette
progress map shows mastery by system. Weekly challenges add a rotating goal. Bonus content
unlocks with mastery. Core learning content is never locked.

## Already exists — do not rebuild

- `app/Services/Progress/GamificationService` has these constants: `XP_PER_CORRECT` 10, `XP_PER_CORRECT_WITH_HINT` 5,
  `XP_PER_LESSON` 50, `XP_PER_ACHIEVEMENT` 25, `XP_PER_FLASHCARD_REVIEW` 2, `XP_PER_LEVEL_BASE` 100,
  and `STREAK_WINDOW_DAYS` 90. Level = `floor(sqrt(xp/100)) + 1`. Streaks are computed from `learning_events`.
- `users.xp` and `users.level`. The tables `achievements` (`slug, name, description, icon, criteria`)
  and `user_achievements`. The seeders `AchievementSeeder`, `ExtendedAchievementSeeder` and `ExamAchievementSeeder`.
- The `AchievementCriterion` enum, with 11 cases from mastery_at_least to certificates_earned.
- `learning_mastery` (per structure, organ and system), `api.v1.progress.index` and `api.v1.progress.systems`.
- The learning events pre-allocated in program §5. The ones used here are tour_completed, story_chapter_completed,
  story_completed, escape_room_completed, teach_back_submitted, demonstration_completed,
  prediction_made and misconception_detected. Mission and simulation completions already have events
  (`mission_completed`, `simulation_completed`).
- `user_misconceptions.status = resolved` (handover 25).

## Out of scope

| Item | Owner |
|---|---|
| Story and escape-room content, and their progress tables | 32, 34 |
| Mission grading | 33 (`MissionService`) |
| Skill scores and the learner profile | 26 |
| Recommendations ranking | 26 (`RecommendationSource` registry; 43 may register a source) |
| Assessment grading | 42 |

## Ownership (exclusive)

- `app/Services/Progress/GamificationService.php` (sole editor, program §6)
- `app/Services/Progress/Gamification/**` (new: `XpPolicy`, `XpAward`, `ChallengeService`, `UnlockService`, `ProgressMapService`)
- `app/Listeners/Gamification/**`, `app/Providers/GamificationServiceProvider.php`
- Migrations `*_add_tier_to_achievements`, `*_create_challenges_tables`, `*_create_xp_awards_table`
- `app/Models/{Challenge,ChallengeProgress,XpAward}.php`, `app/Enums/{BadgeTier,ChallengeMetric}.php`
- Additions to `app/Enums/AchievementCriterion.php` (append-only, sole editor in S8)
- `database/seeders/{GamificationV2Seeder,ChallengeSeeder}.php`, `database/seeders/data/challenges/*.php`
- `routes/features/gamification.php`
- `app/Http/Controllers/Web/ProgressMapController.php`, `app/Http/Controllers/Api/V1/{ChallengeController,UnlockController}.php`, the matching Requests and Resources under `Gamification/`
- `resources/js/Pages/Progress/Map.vue`, `resources/js/Components/Gamification/**`, `resources/js/composables/useChallenges.ts`, `resources/js/types/gamification.ts`
- `lang/{en,bn}/ui/gamification.json`

## Additive edits to foreign files

- `resources/js/Pages/Dashboard.vue`: insert one `<ChallengeCard/>` and one `<ProgressMapTeaser/>` slot. Nothing else.
- `resources/js/Pages/Stories/Index.vue` (32) and `resources/js/Pages/EscapeRooms/Index.vue` (34): insert one `<BonusBadge :unlock="…"/>` per bonus item, using the `unlock` prop that 43's resource provides.
  These are read-only consumers. The only edit is that single component insertion.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\GamificationServiceProvider::class`
- `DatabaseSeeder`: `GamificationV2Seeder::class`, `ChallengeSeeder::class` (after `ExamAchievementSeeder`)
- `config/navigation.php`: `main` entry `progress-map` → `progress.map` (student, admin)

## Contract published

**Design decision: unlocks are bonus content only.** Locking core anatomy behind XP would
punish slower learners and hide curriculum content from students who need it most. That
contradicts PRD §13 ("reward learning behaviour") and the health-literacy goal. So every
organ, lesson, quiz, mission, simulation and health page stays open to everyone. Only these
are `unlockable`:

- advanced stories (`stories.audience = advanced` or flagged `bonus`)
- escape rooms flagged `bonus`
- challenge rooms

**Tables**

- `achievements` gains `tier` (`BadgeTier`: bronze|silver|gold, nullable) and `series` (string, nullable,
  which groups tiers, for example `organs-explored`).
- `xp_awards`: `id, user_id, source_type (string), source_id (string), reason (string), amount (int), awarded_at`.
  It is unique on `(user_id, source_type, source_id, reason)`, which makes awards idempotent. It is also the audit trail.
- `challenges`: `id, slug, title, description, metric (ChallengeMetric), target (int), starts_at, ends_at, bonus_xp, is_published`.
  Title and description are translatable.
- `challenge_progress`: `id, challenge_id, user_id, value, completed_at`, unique on `(challenge_id, user_id)`.

**`ChallengeMetric` enum:** structures_mastered | lessons_completed | missions_completed |
teach_backs_level3 | misconceptions_resolved | stories_completed | flashcards_reviewed.
None of these is time-based.

**`AchievementCriterion` additions:** missions_completed, simulations_completed, stories_completed,
escape_rooms_completed, teach_backs_at_level, misconceptions_resolved, tours_completed,
challenges_completed, systems_mastered.

**`XpPolicy`** (pure, unit-tested). `award(LearningSignal $s): ?XpAward`, where
`LearningSignal {type, sourceType, sourceId, accuracy?:float, completed:bool, improvement?:float, hintsUsed?:int}`.

| Signal | XP |
|---|---|
| mission completed | `round(30 * accuracy)` |
| simulation completed | 20 |
| story chapter / story | 10 / 40 |
| escape room completed | `round(60 * accuracy)` (time is **not** a factor) |
| teach-back | `10 * level` (only the first attempt at each new level per prompt) |
| tour completed | 25 |
| misconception resolved | 30 |
| improvement bonus | +10 when a structure's mastery rises ≥ 20 points since the last award |

A repeat of the same source earns XP only for **improvement** over the best previous accuracy.

**Service additions** (on `GamificationService`, signatures stable):

- `awardForSignal(User $u, LearningSignal $s): ?XpAward`
- `progressMap(User $u, string $locale): ProgressMap`. `ProgressMap {systems:[{slug,name,color,masteryPercent,organsExplored,organsTotal,tier}]}`.
- `ChallengeService::current(User, locale): ?ChallengeView` and `record(User, ChallengeMetric, int $delta): void`
- `UnlockService::status(User, string $contentType, string $slug): UnlockStatus {unlocked, requirement:{system,masteryPercent}, progressPercent}`

**HTTP** (all `auth`, `{data:…}` envelope, camelCase):

| Method | Path | Name | Response |
|---|---|---|---|
| GET | `/progress/map` | `progress.map` | Inertia `Progress/Map` with `map: ProgressMap` |
| GET | `/api/v1/challenges/current` | `api.v1.challenges.current` | `{id,slug,title,description,metric,target,value,completed,endsAt,bonusXp}` or `null` |
| GET | `/api/v1/unlocks/{type}/{slug}` | `api.v1.unlocks.show` | `UnlockStatus` |
| GET | `/api/v1/xp/history?limit=` | `api.v1.xp.history` | `[{reason, amount, awardedAt, sourceType}]` |

**TS** (`types/gamification.ts`): `ProgressMap`, `ChallengeView`, `UnlockStatus`, `XpAwardView`.

## Phases

### Phase 1 — Schema, enums and XP policy (contract)
**Goal:** publish the tables, enums and the pure `XpPolicy`.
**Tasks:**
1. Write the migrations for the `achievements.tier/series`, `xp_awards`, `challenges` and `challenge_progress` columns and tables.
2. Add the models with `$fillable`, `$casts`, typed relations and `HasTranslations` on `Challenge`.
3. Add the `BadgeTier` and `ChallengeMetric` enums, and append the `AchievementCriterion` cases.
4. Write `Gamification/XpPolicy.php`, `LearningSignal.php` and `XpAward.php` (readonly DTOs).
5. Write `types/gamification.ts`.
**Depends on:** —
**Acceptance criteria:**
1. The migrations run on SQLite.
2. `XpPolicy` gives 0 XP for a time-only improvement.
3. A repeat completion at the same accuracy gives 0 XP.
4. An improved accuracy gives only the delta.
**Tests:** Pest unit tests for `XpPolicy` (table-driven, every signal type). Migration smoke test.
**Commit:** `feat(gamification): xp policy, badge tiers and challenge schema`

### Phase 2 — Event listeners and idempotent awards
**Goal:** award XP from learning events without editing other lanes' services.
**Tasks:**
1. Write `Listeners/Gamification/AwardXpForLearningEvent`, which observes `LearningEvent` creation in its own provider. It maps mission_completed, simulation_completed, story_*, escape_room_completed, teach_back_submitted and tour_completed to a `LearningSignal`, reading accuracy and level from the event `payload`.
2. Write `AwardXpForResolvedMisconception`, which observes `UserMisconception` status changes to `resolved`.
3. `GamificationService::awardForSignal` writes `xp_awards` (keyed on the unique constraint) and increments `users.xp/level` in one transaction.
4. Evaluate the new `AchievementCriterion` cases inside the existing achievement evaluation path in `GamificationService`.
**Depends on:** Phase 1
**Acceptance criteria:**
1. Replaying the same event twice awards XP once.
2. A missing payload field gives a conservative award (completion only), not an exception.
3. `MissionService`, `PredictionService` and the story and escape services are unchanged (diff check).
**Tests:** Pest feature tests, one per event type. Duplicate-event test. Resolved-misconception test.
**Commit:** `feat(gamification): award xp for learning behaviour across activities`

### Phase 3 — Badge tiers and achievement seed
**Goal:** tiered badges for the new criteria.
**Tasks:**
1. `GamificationV2Seeder`: bronze, silver and gold series for missions, stories, escape rooms, teach-back, misconceptions resolved, systems mastered and tours. It is idempotent on slug.
2. Give existing achievements a `series` without changing their slugs or criteria.
3. Extend the achievement resource with `tier` and `series` (additive keys).
4. `Components/Gamification/BadgeTierIcon.vue`.
5. Add en and bn strings.
**Depends on:** Phase 2
**Acceptance criteria:**
1. Re-running the seeder creates no duplicates.
2. Locked badges show their requirement text.
3. Existing achievement tests still pass.
**Tests:** seeder idempotency; criterion evaluation for each new criterion; Vitest for `BadgeTierIcon`.
**Commit:** `feat(gamification): tiered badges for new learning activities`

### Phase 4 — Progress map
**Goal:** `/progress/map`, a body silhouette coloured by system mastery.
**Tasks:**
1. `ProgressMapService::forUser` aggregates `learning_mastery` where `topic_type = system`. It uses Eloquent with eager loading and no N+1.
2. `ProgressMapController` and `ProgressMapResource`.
3. `Pages/Progress/Map.vue` with a procedural SVG silhouette (no external asset). Each system region is filled at an opacity that follows its mastery. The page also shows a legend and a keyboard-navigable list equivalent.
4. `ProgressMapTeaser.vue` for the dashboard.
5. Show story progression: the per-story chapter progress from `story_progress`, read through 32's model.
**Depends on:** Phase 1
**Acceptance criteria:**
1. A user with no mastery sees an all-neutral map and a "start exploring" call to action.
2. Every region is reachable by keyboard and has a text percentage.
3. Colours meet AA contrast.
4. There is no query inside the template.
**Tests:** Pest for the service aggregation; Vitest for the map (regions render and are accessible); a Playwright smoke test.
**Commit:** `feat(gamification): body progress map`

### Phase 5 — Weekly challenges
**Goal:** rotating weekly challenges built on learning metrics.
**Tasks:**
1. `ChallengeService::current` picks the published challenge whose window contains now. `record` increments progress and, on completion, awards `bonus_xp` through `xp_awards` (source `challenge`).
2. A listener maps learning events to metrics.
3. `ChallengeSeeder` plus `data/challenges/*.php`, with 8 challenges rotating weekly (en and bn).
4. `ChallengeController`, `ChallengeCard.vue` and `useChallenges.ts`.
**Depends on:** Phase 2
**Acceptance criteria:**
1. Outside every window, the API returns `null` and the card is hidden.
2. Completing a challenge awards its bonus once.
3. No metric depends on elapsed time.
**Tests:** a Pest window-boundary test using `Carbon::setTestNow`; a completion-idempotency test; a Vitest test for the card states.
**Commit:** `feat(gamification): weekly learning challenges`

### Phase 6 — Bonus unlocks
**Goal:** mastery-gated **bonus** content only.
**Tasks:**
1. `UnlockService` takes its rules from `config/gamification.php` (owned here): `bonus` → `{system, masteryPercent}`. Only content flagged `bonus` (from 32 or 34) is checked. Everything else returns `unlocked: true`.
2. Add `UnlockController` and the `BonusBadge.vue` insertion.
3. Server-side enforcement: give 32 and 34 their gate as a middleware alias `bonus.unlocked:{type}`, registered in `GamificationServiceProvider`. The orchestrator applies the route middleware line in a follow-up only if 32 or 34 asks; otherwise the gate is UI-only plus the API.
**Depends on:** Phase 4
**Acceptance criteria:**
1. A core lesson, quiz or organ is never reported as locked (asserted over every non-bonus type).
2. A locked bonus item shows the requirement and the progress percentage.
**Tests:** Pest unlock-rule tests; an "invariant: core never locked" test; Vitest for `BonusBadge`.
**Commit:** `feat(gamification): mastery-unlocked bonus content`

### Phase 7 — Integration and journey test
**Tasks:**
1. Playwright: complete a mission, see XP increase, see the progress map update, see challenge progress.
2. Check bn strings render.
3. Report the registry lines.
**Acceptance criteria:** the full Pest and Vitest suites for the touched paths pass, with the output shown.
**Commit:** `test(gamification): learning-behaviour journey`

## Handover acceptance criteria

1. No XP is ever derived from speed or duration (`XpPolicy` tests prove it).
2. Every award is idempotent and auditable in `xp_awards`.
3. Core learning content is never locked.
4. The progress map is accessible and AA-compliant.
5. No other lane's service was edited.
6. Invariants 1, 6, 7 and 8 hold (`/boundary-audit` is clean).

## Constraints

- Do not change existing XP constants or the level formula. Existing users' levels must not move.
- No leaderboards. They are out of PRD scope, and their social pressure is wrong for ages 13–18.
- No `DB::raw` in aggregation; use Eloquent aggregates (`withAvg`, `withCount`).

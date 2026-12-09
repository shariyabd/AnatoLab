# Handover 38 — Organ Health Hub

**PRD:** `AnatoLab_Final_PRD.md` §6.1 (organ health hub), §6.2 (Keep it healthy),
§6.3 (food and nutrition), §6.4 (What should I avoid?) · **Stage:** S4 ·
**Mode:** Parallel with 27, 28, 48 · **Branch:** `feat/f38-organ-health-hub`
**Depends on:** 36 (content + service), 24 (`LearningModeResolver`), 37 (safe tutor answers)
**Consumed by:** 39 (links back), 41 (Protect level reads `health_topic_viewed`)

> Read first: `docs/handovers/final-prd-program.md` §2 rule 8, §4.10, §6 (this handover is the
> S4 owner of `Explore.vue` and the sole owner of `HealthPanel.vue`) · handover 36 contract.

## Objective

Turn the Explore Health tab into a structured, structure-linked **health hub**:
Function → Healthy habits → Nutrition → Risk factors / What to avoid → Conditions →
Prevention → Warning signs → When to seek help. Every item shows its source; only approved
content appears; framing is age-appropriate and never prescriptive.

## Already exists — do not rebuild

- `Components/Explore/HealthPanel.vue` (condition list, severity slider, compare-with-healthy,
  causes/signs/prevention, "Illustrative visualisation" note), `StoryPanel.vue`, `PanelTabs.vue`
  (tabs Overview, Structure, Body story, Health, Tutor), `useNarration`.
- `applyCondition` / `setCompareMode` viewer methods; `api.v1.organs.story`.
- `HealthContentService::hubFor`, `HealthAudience`, `HealthHub` (36); `LearningModeResolver` (24).

## Out of scope

| Item | Owner |
|---|---|
| Condition detail and get-help pages | 39 (linked by route name only) |
| Health content authoring/approval | humans via 36 |
| Tutor answer safety | 37 |
| System-level maps | 40 |

## Ownership (exclusive)

- `app/Http/Controllers/Api/V1/HealthHubController.php`, `app/Http/Requests/Health/HealthHubRequest.php`,
  `app/Http/Resources/Health/{HealthHubResource,HealthStatementResource,HealthSourceResource}.php`
- `app/Services/Health/Hub/HubAudienceFactory.php` (maps `LearningMode` → `HealthAudience`)
- `routes/features/health-hub.php`
- `resources/js/Components/Health/Hub/**` (`HealthHub.vue`, `HubSection.vue`, `KeepItHealthy.vue`,
  `NutritionSection.vue`, `AvoidSection.vue`, `SourceChip.vue`, `HealthDisclaimer.vue`, `UnreviewedBadge.vue`)
- `resources/js/composables/useHealthHub.ts`, `resources/js/types/health.ts`
- `lang/{en,bn}/ui/health-hub.json`
- tests: `tests/Feature/Health/HealthHubApiTest.php`, `resources/js/Components/Health/Hub/*.test.ts`,
  `tests/e2e/health-hub.spec.ts`

## Additive edits to foreign files

- `resources/js/Components/Explore/HealthPanel.vue` — sole owner: embed `HealthHub` above the
  existing condition tools; keep every existing feature.
- `resources/js/Pages/Explore.vue` (S4 slot): pass `selectedStructure` and `learningMode` to
  the Health tab; add the "How do I keep this healthy?" entry on the Overview tab that opens
  the Health tab at the Keep-it-healthy section.

## Registry lines to request

- `LearningEventType::health_topic_viewed` is pre-allocated (program §5) — use it, do not add it.

## Contract published

**API** `GET /api/v1/organs/{organ}/health?structure={id?}&section={topic?}`
— route `api.v1.health.hub`, `auth`. Response:

```json
{ "data": {
  "organ": {"slug":"heart","name":"Heart"},
  "structure": {"id":12,"name":"Left ventricle"} ,
  "audience": {"band":"13_18","region":"BD"},
  "sections": [
    {"topic":"healthy_habits","title":"Healthy habits","scope":"structure|organ|system",
     "statements":[{"id":5,"body":"…","nutritionRole":null,
        "source":{"title":"…","publisher":"…","url":"…","trustTier":1},
        "evidenceReference":"…","reviewedAt":"2026-…","reviewStatus":"approved"}]}
  ],
  "legacy": {"needs":[…],"harms":[…],"conditions":[{"slug","name","reviewStatus":"unreviewed"}]},
  "links": {"conditions":"/health/organs/heart/conditions","getHelp":"/health/get-help"},
  "disclaimer": "health-hub.disclaimer.13_18"
}}
```

Section order is fixed: function, healthy_habits, nutrition, risk_factors, conditions,
prevention, warning_signs, professional_care. Empty sections are returned with
`statements: []` and rendered as "Reviewed content coming soon" — never filled by AI.
Links are built with `route('health.conditions.index')` / `route('health.get-help')` (39);
until 39 merges they resolve to `null` and the UI hides them (`Route::has`).

**TS** `resources/js/types/health.ts`: `HealthHubDto`, `HealthSectionDto`, `HealthStatementDto`,
`HealthSourceDto`, `HealthTopic` union matching `HealthTopicType`.

**Audience mapping** (`HubAudienceFactory::for(User, locale)`): explorer → `under_13`,
student → `13_18` (or `18_plus` if `education_level=advanced`), advanced → `18_plus`; region
from `users.region`, else locale default (`bn` → `BD`), else null.

## Phases

### Phase 1 — Hub API and types (contract)
**Depends on:** 36, 24 merged.
**Tasks:** 1. `HubAudienceFactory`. 2. `HealthHubRequest` (structure must belong to organ,
section ∈ enum). 3. Controller → `HealthContentService::hubFor` → `HealthHubResource`.
4. `types/health.ts`. 5. Route file.
**Acceptance:** 1. Draft statements absent (unless dev flag; then `reviewStatus` present).
2. Explorer user never receives `18_plus` statements. 3. Structure from another organ → 422.
4. Response has no field outside the contract.
**Tests:** `HealthHubApiTest` (audience bands, structure fallback, 422, shape snapshot).
**Commit:** `feat(health-hub): health hub API and audience mapping`

### Phase 2 — Hub components
**Depends on:** P1.
**Tasks:** 1. `HealthHub.vue` (ordered sections, anchor nav, structure scope chip "About the
left ventricle · showing heart where needed"). 2. `HubSection.vue` with `SourceChip` (publisher,
trust tier, link, reviewed date). 3. `HealthDisclaimer.vue` — every render: "Education, not
diagnosis"; under-13 variant adds "If something feels wrong, tell a trusted adult".
4. `UnreviewedBadge` for legacy/dev content. 5. `useHealthHub.ts` (fetch, cache per
organ+structure, logs `health_topic_viewed` once per section per session).
**Acceptance:** 1. Disclaimer always present. 2. Statements without source never render.
3. Keyboard-navigable sections; AA contrast. 4. Zero re-renders on viewer hover.
**Tests:** Vitest per component (ordering, disclaimer variants, source chip, empty state).
**Commit:** `feat(health-hub): hub sections with sources and disclaimers`

### Phase 3 — Keep it healthy, nutrition, what to avoid
**Depends on:** P2.
**Tasks:** 1. `KeepItHealthy.vue`: healthy_habits + prevention, grouped by habit icon
(activity, nutrition, sleep, hydration, tobacco-free, exposures, routines, check-ups),
general wording only. 2. `NutritionSection.vue`: two columns "Generally useful" (`encourage`)
and "Limit" (`limit`) — categories only, no portions, calories or diets; region note when
statements are region-specific. 3. `AvoidSection.vue`: risk_factors with neutral tone;
alcohol-tagged statements only render for `18_plus` (enforced server-side; UI asserts).
**Acceptance:** 1. No numeric quantity/portion text appears from UI code. 2. Under-13 view
has no alcohol content. 3. Fear-free copy (lint list of banned words in `health-hub.json`).
**Tests:** Vitest; Pest assertion that alcohol statements are filtered for younger bands.
**Commit:** `feat(health-hub): keep-it-healthy, nutrition and what-to-avoid`

### Phase 4 — Explore integration
**Depends on:** P2, P3.
**Tasks:** 1. `HealthPanel.vue`: hub first, existing condition visualiser below under
"See what can change (illustrative)", legacy items with `UnreviewedBadge`. 2. `Explore.vue`:
pass structure + mode; Overview "How do I keep this healthy?" button → Health tab, section
`healthy_habits`. 3. Selecting a structure refetches hub with `structure=`.
**Acceptance:** 1. Every existing `HealthPanel`/`Explore` test green. 2. Structure selection
changes the scope chip. 3. Conditions/get-help links visible only when 39's routes exist.
**Tests:** updated `Explore.health.test.ts` additions; Vitest for the entry button.
**Commit:** `feat(explore): organ health hub in the health tab`

### Phase 5 — End-to-end and bilingual
**Tasks:** 1. Playwright: open heart → Health tab → sections in order, source chips, disclaimer;
switch to Bangla → translated statements/fallbacks; explorer-mode user sees trusted-adult text.
2. `lang/bn/ui/health-hub.json` complete.
**Acceptance:** e2e green; no missing-key warnings in either locale.
**Commit:** `test(health-hub): bilingual journey`

## Handover acceptance criteria

1. Hub renders the eight PRD sections in order, structure-linked with organ fallback.
2. Only approved, sourced, age- and region-appropriate statements are shown.
3. Every view carries the education-not-diagnosis disclaimer; under-13 gets trusted-adult framing.
4. Nutrition shows categories only; alcohol content never reaches under-18 audiences.
5. Existing condition visualisation and story features still work.

## Constraints

- No health text in Vue/JSON beyond UI chrome; all claims come from the API.
- No AI-generated fill-ins for empty sections.
- Templates do not query (invariant 8); no answer-key concerns apply, but no `v-html`.

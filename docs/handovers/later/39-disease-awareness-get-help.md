# Handover 39 — Disease Awareness & When Should I Get Help?

**PRD:** `AnatoLab_Final_PRD.md` §6.5 (disease awareness), §6.6 (When should I get help?),
§9 (rules 1–7 on the page level) · **Stage:** S5 · **Mode:** Parallel with 29, 30, 46 ·
**Branch:** `feat/f39-disease-awareness`
**Depends on:** 36 (condition review columns, red flags, emergency contacts)
**Consumed by:** 38 (links by route name), 41 (Recognize level reads `condition_viewed`, `red_flags_viewed`)

> Read first: `docs/handovers/final-prd-program.md` §2 rule 8, §4.10 · handover 36 contract ·
> handover 19 C4/C5 (conditions, pathology presets).

## Objective

Give each organ an educational **"What can go wrong?"** catalogue and each condition a detail
page covering the nine PRD fields, plus one **"When should I get help?"** page teaching general
red flags and appropriate professional care. It teaches anatomy and warning signs; it never
diagnoses, never takes symptom input, never prescribes.

## Already exists — do not rebuild

- `organ_conditions` (summary, causes, signs, prevention, category, visual_preset, intensity,
  target_structure, is_published, position) + 36's additions (`mechanism`,
  `diagnosis_overview`, `treatment_categories`, `seek_help`, `review_status`).
- `PathologyPreset` (18 keys), viewer `applyCondition`/`clearCondition`/`setCompareMode`,
  `HealthPanel.vue` illustrative visualiser.
- `red_flags`, `HealthContentService::redFlags`, `emergencyContact` (36).

## Out of scope

| Item | Owner |
|---|---|
| Organ health hub sections | 38 |
| Tutor emergency escalation | 37 |
| Writing/approving condition or red-flag content | humans via 36 |
| Symptom checking of any kind | **never built** |

## Ownership (exclusive)

- `app/Http/Controllers/Web/Health/{ConditionController,GetHelpController}.php`
- `app/Services/Health/Conditions/ConditionCatalogService.php`, `ConditionDetail.php`, `ConditionSummary.php`
- `app/Http/Resources/Health/{ConditionDetailResource,ConditionSummaryResource,RedFlagResource}.php`
- `routes/features/health-conditions.php`
- `resources/js/Pages/Health/Conditions/{Index,Show}.vue`, `resources/js/Pages/Health/GetHelp.vue`
- `resources/js/Components/Health/Conditions/**`, `resources/js/Components/Health/GetHelp/**`
- `lang/{en,bn}/ui/health-conditions.json`
- tests: `tests/Feature/Health/Conditions/**`, Vitest beside components, `tests/e2e/health-conditions.spec.ts`

## Additive edits to foreign files

None. (`HealthDisclaimer.vue` from 38 is **reused**, not edited; if 38 is not yet merged in a
branch, import path is fixed and the S5 merge resolves it — 38 lands in S4.)

## Registry lines to request

- `config/navigation.php` `main`: `{key: 'get-help', route: 'health.get-help', icon: 'lifebuoy'}` (footer/secondary group)
- `LearningEventType::condition_viewed`, `red_flags_viewed` are pre-allocated — use them.

## Contract published

**Web routes** (`auth`):

| Route | Name | Page |
|---|---|---|
| `GET /health/organs/{organ:slug}/conditions` | `health.conditions.index` | `Health/Conditions/Index` |
| `GET /health/conditions/{organ:slug}/{condition:slug}` | `health.conditions.show` | `Health/Conditions/Show` |
| `GET /health/get-help` | `health.get-help` | `Health/GetHelp` (also reachable by guests: no `auth`) |

**Condition detail props** (`ConditionDetailResource`, camelCase):

```json
{ "condition": {
   "slug":"atherosclerosis","name":"…","organ":{"slug":"heart","name":"Heart"},
   "involves": {"system":"Cardiovascular","structure":{"id":3,"name":"Coronary arteries"}|null},
   "whatItIs":"…", "mechanism":"…", "riskFactors":["…"], "commonSigns":["…"],
   "prevention":["…"], "howDiagnosed":"…", "treatmentCategories":["…"],
   "whenToSeekHelp":["…"], "reviewStatus":"approved|unreviewed",
   "sources":[{"title","publisher","url","trustTier"}],
   "visual": {"preset":"plaque-narrowing","intensity":0.6,"target":"heart__lad"|null}
  },
  "disclaimer":"health-conditions.disclaimer.13_18",
  "related":[{"slug","name"}] }
```

Field mapping to PRD §6.5: what it is ← `summary`; structure/system ← organ/system +
`target_structure`; mechanism ← `mechanism`; risk factors ← `causes`; symptoms ← `signs`;
prevention ← `prevention`; diagnosis ← `diagnosis_overview`; treatment categories ←
`treatment_categories` (categories only, e.g. "lifestyle changes", "medicines prescribed by
a doctor", "procedures" — never named drugs/doses); when to seek evaluation ← `seek_help`.
Missing fields render "Not yet reviewed" — never AI-filled. `unreviewed` conditions show a
visible "Educational summary — not yet medically reviewed" banner and hide empty new fields.

**Get-help props**: `{ redFlags: [{slug, label, description, actionText, system?, source}],
emergency: {number|null, label, verified}, audience: {band}, systems:[{slug,name}] }`.
Only approved red flags. Unverified/unknown region → no number, generic "Contact your local
emergency services" text.

`ConditionCatalogService::forOrgan(Organ, HealthAudience, locale): Collection<ConditionSummary>`,
`::detail(Organ, string $slug, HealthAudience, locale): ConditionDetail` (404 if unpublished or
organ mismatch). Audience via `HubAudienceFactory` (38).

## Phases

### Phase 1 — Catalogue service and resources (contract)
**Depends on:** 36 merged.
**Tasks:** 1. `ConditionCatalogService` (Eloquent, eager translations, published only).
2. DTOs + resources with the mapping above. 3. Routes + thin controllers rendering Inertia.
**Acceptance:** 1. Unpublished condition → 404. 2. Condition of organ B under organ A → 404.
3. No drug names/dosage fields exist in the resource. 4. Response matches contract keys.
**Tests:** Pest feature tests for both routes, mapping test per PRD field.
**Commit:** `feat(health-conditions): condition catalogue and detail contract`

### Phase 2 — Conditions index and detail pages
**Depends on:** P1.
**Tasks:** 1. `Conditions/Index.vue`: grouped by `category` (lifestyle, disease, injury,
ageing), cards with review badge. 2. `Conditions/Show.vue`: nine sections in PRD order,
sticky "This is not a diagnostic tool" banner at top, `HealthDisclaimer` at bottom, sources
list, "When to seek help" links to `health.get-help`. 3. "Show in 3D" panel: mounts the organ
viewer via `useAnatomyViewer`, calls existing `applyCondition({preset,intensity,target})` and
`setCompareMode` toggle, labelled "Illustrative visualisation". 4. Log `condition_viewed`.
**Acceptance:** 1. No input fields on either page. 2. Banner present on every condition.
3. Viewer shows healthy vs illustrative split. 4. Unreviewed banner on legacy content.
**Tests:** Vitest (section order, banner, no `<input>`/`<textarea>` in page), Pest Inertia props.
**Commit:** `feat(health-conditions): what-can-go-wrong pages with illustrative 3D`

### Phase 3 — When should I get help?
**Depends on:** P1.
**Tasks:** 1. `GetHelpController` (guest-accessible; audience from user or locale default).
2. `GetHelp.vue`: emergency card first (verified number or generic text), red flags grouped
by system, "Seek urgent help if…" wording from `action_text`, under-13 "Tell a parent,
teacher or trusted adult right away", reassurance copy (no fear language), sources.
3. Log `red_flags_viewed`.
**Acceptance:** 1. Page renders without login. 2. Unverified number never displayed.
3. Only approved red flags. 4. Under-13 framing present for explorer/middle-school users.
**Tests:** Pest (guest access, verified-only number, approved-only), Vitest (framing variants).
**Commit:** `feat(health-conditions): when should I get help page`

### Phase 4 — Integration and e2e
**Tasks:** 1. Playwright: Explore heart → Health → conditions link → detail → Show in 3D →
get-help; Bangla pass. 2. Accessibility: headings, landmarks, focus order on both pages.
**Acceptance:** e2e green in both locales; axe check passes.
**Commit:** `test(health-conditions): disease awareness journey`

## Handover acceptance criteria

1. Every published condition has a page with the nine PRD fields (or "Not yet reviewed").
2. No page accepts symptom input or outputs a diagnosis, drug, or dose.
3. Get-help shows only approved red flags and only verified emergency numbers.
4. Age-appropriate framing for under-13 audiences on both pages.
5. 3D visualisations are labelled illustrative and use existing presets only.

## Constraints

- No new pathology presets or viewer methods.
- No content invented by the agent; missing → "Not yet reviewed".
- Eloquent only; controllers thin; templates display only.

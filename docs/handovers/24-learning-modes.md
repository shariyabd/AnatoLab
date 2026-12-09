# Handover 24 — Learning Modes (Explorer / Student / Advanced)

**PRD:** Final PRD 5.11 (Age / Learning Modes), §14 (Age / Learning Mode in learner profile)
· **Stage:** S2 · **Mode:** Parallel with 22, 25, 47 · **Branch:** `feat/f24-learning-modes`

**Depends on:** 21 (prompt-fragment registry)
**Consumed by:** 26 (profile shows mode), 27 (Socratic policy per mode), 32 (story audience),
36/38 (health audience mapping), 41 (journey), 43 (gamification presentation)

> Read first: `docs/handovers/final-prd-program.md` (§4.5) · `CLAUDE.md` invariants 1, 8 ·
> handover 15 (Atelier tokens) · handover 18 C7 (UI kit) · handover 19 C3 (i18n)

## Objective

Three learning modes that change **presentation and language, not the curriculum**:
- **Explorer** (younger learners): simple language, larger controls, more animation and
  visual feedback, short activities, narrator persona.
- **Student** (13–18, default): today's product.
- **Advanced** (university/pre-med): TA/Latin terminology, deeper notes, harder default difficulty.

Content is not forked into three copies: Student uses existing fields; Explorer and Advanced
each get exactly one new optional column on structures, with Student text as fallback.

## Already exists — do not rebuild

- `users.education_level` (`EducationLevel`: middle_school, high_school, advanced) and
  `users.difficulty_preference` (`DifficultyPreference`) — required at registration.
- `PromptBuilder::readingGuidance(EducationLevel)` — remains; mode fragment refines it.
- `anatomical_structures.ta_term`, `scientific_name`, `description`, `function`.
- Atelier tokens in `resources/css/theme.css`; UI kit `Components/Ui/*`; `HandleInertiaRequests` shared props; `AppLayout.vue`.
- `useNarration.ts`, `lib/sound.ts` cues.

## Out of scope

- Story-based lessons → **32** (reads mode). Adaptive difficulty → **26**.
- Health age-banding → **36/38** (consume `LearningModeResolver`). Kids-specific missions → **33**.

## Ownership (exclusive)

- `app/Enums/LearningMode.php`, `app/Enums/NarratorPersona.php`
- Migrations: `*_add_learning_mode_to_users_table.php` (`learning_mode`, `narrator`),
  `*_add_mode_texts_to_anatomical_structures_table.php` (`explorer_description`, `advanced_notes`)
- `app/Services/Learning/LearningModeResolver.php`, `app/Services/Learning/ModeSettingsService.php`
- `app/Services/AI/Prompt/Fragments/LearningModeFragment.php`, `NarratorFragment.php`
- `app/Providers/LearningServiceProvider.php`
- `app/Http/Controllers/Web/LearningModeController.php`, `app/Http/Requests/Learning/UpdateLearningModeRequest.php`
- `routes/features/learning-mode.php`
- `resources/css/modes.css`
- `resources/js/composables/useLearningMode.ts`
- `resources/js/Pages/Settings/Learning.vue`, `resources/js/Components/Learning/ModePicker.vue`, `NarratorAvatar.vue`, `ModeTerm.vue`
- `database/seeders/StructureModeTextSeeder.php`, `database/seeders/data/mode-texts/<organ>.php`
- `lang/{en,bn}/ui/learning-mode.json`
- Tests: `tests/Feature/Learning/LearningModeTest.php`, `tests/Unit/Learning/LearningModeResolverTest.php`, `resources/js/composables/useLearningMode.test.ts`, `resources/js/Components/Learning/*.test.ts`, `tests/e2e/learning-modes.spec.ts`

## Additive edits to foreign files

- `app/Http/Middleware/HandleInertiaRequests.php` — share `learningMode: {mode, narrator}`.
- `resources/js/Layouts/AppLayout.vue` — set `data-learning-mode` on the root; mount `NarratorAvatar` when a narrator is set.
- `resources/css/app.css` (or `theme.css` import list) — `@import './modes.css'`.
- `app/Http/Resources/**/StructureResource.php` and Explore structure payload — add `explorerDescription`, `advancedNotes` (nullable, translated).
- `resources/js/Components/Explore/StructurePanel.vue` — show text by mode via `ModeTerm` (one insertion).
- Registration/onboarding page (`resources/js/Pages/Auth/Register.vue` onboarding step from F14) — optional mode choice (one field).
- `app/Models/User.php` — `$casts` for `learning_mode`, `narrator`; add to `$fillable`.
- `app/Models/AnatomicalStructure.php` — add both fields to `translatable()`.

## Registry lines to request

- `DatabaseSeeder`: `StructureModeTextSeeder::class` (after `BodyContentSeeder`).
- `bootstrap/providers.php`: `App\Providers\LearningServiceProvider::class` (after `AiServiceProvider`).
  This provider is created **and owned** here (add it to Ownership); it tags this handover's fragments
  `ai.prompt-fragments`. No other handover edits it.
- `config/navigation.php`: none (settings reached from user menu; request a `user` menu entry `settings.learning` if the menu is nav-driven).
- No `LearningEventType` additions.

## Contract published

### Enum & columns

`App\Enums\LearningMode`: explorer | student | advanced.
`App\Enums\NarratorPersona`: none | heart_buddy | lab_guide | professor (presentation + prompt tone only).

`users.learning_mode` string(12) null; `users.narrator` string(20) null.
`anatomical_structures.explorer_description` text null; `anatomical_structures.advanced_notes` text null (both translatable).

### Service

```php
final class LearningModeResolver {
    public function for(User $u): LearningMode; // explicit column wins; else middle_school→explorer, high_school→student, advanced→advanced
    public function defaultDifficulty(User $u): int; // explorer 1, student 2, advanced 3 — used by 26 when no explicit preference
}
final class ModeSettingsService { public function update(User $u, LearningMode $mode, NarratorPersona $narrator): void; }
```

### HTTP

| Method | Path | Name | Notes |
|---|---|---|---|
| GET | `/settings/learning` | `settings.learning` | Inertia `Settings/Learning` |
| PUT | `/settings/learning` | `settings.learning.update` | `{learning_mode, narrator}` → redirect back |

Inertia shared prop: `learningMode: {mode: 'explorer'|'student'|'advanced', narrator: string}`.

### Frontend

`useLearningMode()` → `{ mode, isExplorer, isAdvanced, narrator }` (computed from shared prop).
CSS tokens under `[data-learning-mode="explorer"]`: `--control-scale: 1.25`, min touch target 52px,
`--font-size-base` +2px, rounder radii, brighter feedback tones; `[data-learning-mode="advanced"]`: denser spacing.
`ModeTerm` renders: explorer ⇒ `explorerDescription ?? description`; advanced ⇒ name + `taTerm` (italic Latin) + `advancedNotes`.

### Prompt fragments

`LearningModeFragment` (explorer: ≤ 12-word sentences, analogies, no Latin, reassuring; advanced: TA terms, deeper physiology,
clinical correlation **as educational context only**). `NarratorFragment` (persona voice; never changes facts).

---

## Phases

### Phase 1 — Contract: enums, columns, resolver, shared prop

**Tasks:** enums, two migrations, `User`/`AnatomicalStructure` casts + translatable, `LearningModeResolver`, Inertia share, `useLearningMode.ts`.
**Depends on:** 21 merged.
**Acceptance criteria:** 1. Users without `learning_mode` resolve from `education_level` per mapping. 2. Shared prop present on every page. 3. Existing registration tests green.
**Tests:** Pest resolver table test; Vitest composable.
**Commit:** `feat(learning): learning modes and resolver`

### Phase 2 — Settings page + onboarding choice

**Tasks:** controller, FormRequest, `ModeSettingsService`, `Settings/Learning.vue` with `ModePicker` (three illustrated cards) and narrator choice; optional field on onboarding step; `learning-mode.json` EN/BN.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. Changing mode updates `data-learning-mode` without full reload. 2. Invalid values ⇒ 422. 3. Page passes axe (no serious violations).
**Tests:** Pest feature (update, validation, auth); Vitest ModePicker.
**Commit:** `feat(learning): learning mode settings and onboarding choice`

### Phase 3 — Presentation tokens

**Tasks:** `modes.css`; AppLayout root attribute; explorer: larger `UiButton`/ToolRail targets via tokens only (no component forks), extra success animation via existing `playCue` + CSS keyframes respecting reduced motion; advanced: compact density.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. No Vue component file duplicated per mode. 2. Explorer touch targets ≥ 52px on Explore rail (measured). 3. Contrast AA in all modes.
**Tests:** Vitest snapshot of root attribute; Playwright visual check of ToolRail size in explorer.
**Commit:** `feat(ui): explorer and advanced presentation tokens`

### Phase 4 — Mode content + structure panel

**Tasks:** `StructureModeTextSeeder` with explorer descriptions + advanced notes for heart, lungs, brain (EN + BN); resource fields; `ModeTerm.vue`; StructurePanel insertion.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. Explorer shows simple text when present, else standard description. 2. Advanced shows TA term + notes. 3. Seeder idempotent.
**Tests:** Pest seeder + resource tests; Vitest ModeTerm.
**Commit:** `feat(anatomy): explorer and advanced structure texts`

### Phase 5 — Tutor language by mode + narrator

**Tasks:** `LearningModeFragment`, `NarratorFragment`; `LearningServiceProvider` tags them `ai.prompt-fragments`; `NarratorAvatar.vue` with a procedural SVG persona (no external assets). Offline (`AI_PROVIDER=null`) tutor wording is **not** changed here — `OfflineTutorComposer` is outside this handover's ownership; the structure panel already gives explorer text offline (Phase 4).
**Depends on:** Phases 1, 4.
**Acceptance criteria:** 1. Prompt for explorer contains the simple-language rule; advanced contains TA rule. 2. Narrator never alters facts (fragment text reviewed). 3. Playwright: switch to explorer → avatar visible, larger controls.
**Tests:** Pest prompt snapshot per mode; Playwright `learning-modes.spec.ts`.
**Commit:** `feat(tutor): mode-aware tutor language and narrator personas`

## Handover acceptance criteria

1. A user can pick explorer/student/advanced and a narrator; defaults follow education level.
2. Explorer: simpler language, larger controls, more feedback; Advanced: TA/Latin and deeper notes.
3. Only two new content columns; no duplicated pages/components per mode.
4. `PromptBuilder.php`, `LearningContext`, `types.ts` untouched.

## Constraints

- Modes change presentation and tone, never correctness or grading.
- Explorer content must stay anatomically correct while simpler.
- Bilingual for every new string and content field.
- Reduced-motion users get no extra animation in explorer.
- Known limitation: offline (AI_PROVIDER=null) tutor wording is not mode-specific in this handover; the structure panel is.

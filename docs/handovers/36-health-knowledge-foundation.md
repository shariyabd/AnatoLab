# Handover 36 — Health Knowledge Foundation

**PRD:** `AnatoLab_Final_PRD.md` §7 (data architecture), §8 (trusted sources, data side) ·
**Stage:** S1 · **Mode:** Parallel with 20, 21, 44 · **Branch:** `feat/f36-health-knowledge-foundation`
**Depends on:** — · **Consumed by:** 37, 38, 39, 40, 41

> Read first: `docs/handovers/final-prd-program.md` §2 (rule 8 especially), §4.10 ·
> handover 19 C3 (translations) and C4 (stories/conditions) · `CLAUDE.md` invariants 1, 6, 7, 8.

## Objective

Give health content a home that is **separate from AI output, sourced, versioned, age-banded
and human-reviewed**. This handover builds schema, the service that serves only approved
content, an admin review queue and source register, and the seeding pipeline. It does **not**
write health claims: statements arrive only from data files that cite a real source.

## Already exists — do not rebuild

- `organ_stories` (`how_it_works`, `needs`, `harms`, `communication`, `narration`,
  `daily_numbers`) and `organ_conditions` (`summary`, `causes`, `signs`, `prevention`,
  `category`, `visual_preset`, `intensity`, `target_structure`, `is_published`, `position`),
  `BodyStoryService`, `BodyContentSeeder`, `database/seeders/data/body/<organ>/{en,bn}.php`.
- `HasTranslations` + `content_translations` (handover 19 C3).
- `HealthPanel.vue` (owned by 38 from S4 — not touched here).
- Admin area: `admin.*` routes, `EnsureUserIsAdmin`, `AdminServiceProvider` policies,
  `AdminRequest`, `TranslationRules`.

## Out of scope

| Item | Owner |
|---|---|
| Health hub UI, Keep-it-healthy, nutrition, What to avoid | 38 |
| Condition detail pages, Get-help page | 39 |
| Tutor health retrieval, safety rules, emergency responder | 37 |
| Lifestyle factors / system maps | 40 |
| Writing or approving actual health statements | **humans** (rule 8) |

## Ownership (exclusive)

- `database/migrations/*_create_health_sources_table.php`, `*_create_health_topics_table.php`,
  `*_create_health_statements_table.php`, `*_create_red_flags_table.php`,
  `*_add_health_review_columns_to_organ_conditions_table.php`, `*_add_region_to_users_table.php`
- `app/Models/{HealthSource,HealthTopic,HealthStatement,RedFlag}.php`
- `app/Enums/{HealthTopicType,HealthSourceType,ReviewStatus,HealthAgeBand,NutritionRole}.php`
- `app/Services/Health/**` (`HealthContentService`, `HealthAudience`, `HealthHub`, `HealthReviewService`, DTOs)
- `app/Http/Controllers/Admin/Health/**`, `app/Http/Requests/Admin/Health/**`,
  `app/Http/Resources/Admin/Health/**`, `app/Policies/Health/**`
- `app/Providers/HealthServiceProvider.php`
- `resources/js/Pages/Admin/Health/**`, `resources/js/Components/Admin/Health/**`
- `routes/features/health-admin.php`
- `config/health.php`
- `database/seeders/HealthContentSeeder.php`, `database/seeders/data/health/**`
- `lang/{en,bn}/ui/health-admin.json`
- `tests/Feature/Health/**`, `tests/Unit/Health/**`

## Additive edits to foreign files

- `app/Models/OrganCondition.php`: add new columns to `$fillable`/`$casts`, `translatable()`
  gains `mechanism`, `diagnosis_overview`, `treatment_categories`, `seek_help`. No other change.
- `app/Models/User.php`: `region` in `$fillable`.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\HealthServiceProvider::class`
- `DatabaseSeeder`: `HealthContentSeeder::class` **after** `BodyContentSeeder`
- `config/navigation.php` `admin`: `{key: 'health-review', route: 'admin.health.statements.index'}`

## Contract published

### Tables

```
health_sources: id, slug unique, title, publisher, url, source_type (HealthSourceType),
  trust_tier tinyint 1..3 (1 = government/guideline, 2 = major institution/peer-reviewed,
  3 = general reference), accessed_at date, licence_note text null, timestamps
health_topics: id, subject_type (body_system|organ|structure), subject_id, topic (HealthTopicType),
  position int, timestamps; index (subject_type, subject_id, topic)
health_statements: id, health_topic_id FK cascade, body text (translatable),
  nutrition_role null (encourage|limit), age_band (HealthAgeBand) default 'all',
  regions json null (null = all regions), health_source_id FK restrict, evidence_reference
  string, content_version int default 1, review_status (ReviewStatus) default 'draft',
  reviewed_at null, reviewed_by FK users null, review_notes text null, position int, timestamps
red_flags: id, slug unique, body_system_id null FK, label, description, action_text
  (all translatable), health_source_id FK, review_status default 'draft', regions json null,
  position, timestamps
organ_conditions (+): mechanism text null, diagnosis_overview text null,
  treatment_categories json null, seek_help json null, review_status default 'unreviewed'
users (+): region string(8) null  (ISO 3166-1 alpha-2, e.g. 'BD')
```

### Enums

- `HealthTopicType`: function | healthy_habits | nutrition | risk_factors | conditions | prevention | warning_signs | professional_care
- `HealthSourceType`: government | public_health_org | medical_institution | peer_reviewed | clinical_guideline
- `ReviewStatus`: unreviewed | draft | in_review | approved | retired (`unreviewed` only on legacy `organ_conditions`)
- `HealthAgeBand`: all | under_13 | 13_18 | 18_plus · `NutritionRole`: encourage | limit

### Service

```php
final class HealthAudience { // readonly
    public function __construct(public HealthAgeBand $band, public ?string $region, public string $locale) {}
    public static function fromUser(User $u, string $locale): self; // education_level → band:
    // middle_school → under_13, high_school → 13_18, advanced → 18_plus. Handover 38 later
    // refines via LearningModeResolver (explorer → under_13); this factory stays the default.
}
HealthContentService::hubFor(Organ $o, ?AnatomicalStructure $s, HealthAudience $a, string $locale): HealthHub
HealthContentService::approvedStatements(Model $subject, HealthTopicType $t, HealthAudience $a, string $locale): Collection
HealthContentService::redFlags(?BodySystem $system, ?string $region, string $locale): Collection
HealthContentService::emergencyContact(?string $region): EmergencyContact // {number|null, label, verified}
HealthReviewService::submit(HealthStatement, User $by): void       // draft → in_review
HealthReviewService::approve(HealthStatement, User $admin, string $notes): void // admin only
HealthReviewService::reject(HealthStatement, User $admin, string $notes): void  // → draft
HealthReviewService::retire(HealthStatement, User $admin): void
```

`HealthHub` = `{organ, structure?, sections: [{topic, statements:[{id, body, nutritionRole?,
source:{title, publisher, url, trustTier}, evidenceReference, reviewedAt, reviewStatus}]}],
legacy: {story?, conditions[] (labelled reviewStatus 'unreviewed')}, disclaimerKey}`.
Visibility rule: only `approved`, age band ⊆ audience (`all` always; `18_plus` never for
younger bands), region null or containing audience region. Structure topics first, organ
fallback, then body system. `config('health.show_unreviewed')` (env `HEALTH_SHOW_UNREVIEWED`,
default false, **forced false in production**) includes drafts flagged `reviewStatus`.

### config/health.php

```php
'show_unreviewed' => env('HEALTH_SHOW_UNREVIEWED', false),
'emergency_numbers' => [
    // 'BD' => ['number' => '999', 'label' => 'National Emergency Service', 'verified_at' => null, 'verified_by' => null],
],
```
An entry without `verified_at` is **never shown**; unknown/unverified region → the generic
translated "contact your local emergency services" text. Agents must not fill `verified_at`.

### Admin routes (`auth` + `admin`)

`admin.health.statements.{index,show,edit,update,submit,approve,reject,retire}`,
`admin.health.sources.{index,create,store,edit,update}`, `admin.health.red-flags.{index,edit,update,approve}`.

### Data file shape `database/seeders/data/health/<organ-slug>/{en,bn}.php`

```php
return [
  'sources' => [['slug'=>'who-cvd-factsheet','title'=>'…','publisher'=>'World Health Organization',
     'url'=>'https://…','source_type'=>'public_health_org','trust_tier'=>1,'accessed_at'=>'2026-…']],
  'topics' => [['subject'=>'organ:heart','topic'=>'healthy_habits','statements'=>[
     ['key'=>'heart-activity','body'=>'…','age_band'=>'all','source'=>'who-cvd-factsheet',
      'evidence_reference'=>'section …','review'=>null /* or ['by'=>'Dr …','at'=>'2026-…','notes'=>'…'] */]]]],
  'red_flags' => [...],
];
```
`bn.php` carries translations keyed by `key`/`slug` only. A row whose `review` is null seeds
as `draft`; a `review` block (written by a human) seeds `approved` with `reviewed_by` = the
seeded reviewer system user and `review_notes` = the named reviewer. The seeder refuses rows
without a resolvable source.

## Phases

### Phase 1 — Schema, enums, models (contract)
**Goal:** publish the data contract. **Depends on:** —
**Tasks:** 1. Six migrations above (FKs, indexes, defaults). 2. Five enums with
`TranslatesLabel`. 3. Models with `HasTranslations`, typed relations (`HealthTopic::subject()`
morph-like resolver via `subject_type`), casts, PHPDoc. 4. `OrganCondition`/`User` additive edits.
5. Factories for each model.
**Acceptance:** 1. `migrate:fresh` passes on SQLite in tests. 2. Existing conditions read
`review_status = unreviewed`. 3. No change to `organ_stories`.
**Tests:** Pest model/relationship tests; translation fallback test.
**Commit:** `feat(health): health sources, topics, statements and red flags schema`

### Phase 2 — HealthContentService and audience rules
**Goal:** the only read path for health content. **Depends on:** P1
**Tasks:** 1. `HealthAudience::fromUser`. 2. `HealthContentService` (eager-loaded, Eloquent
only, cached per organ+audience+locale, cache busted by a `HealthStatement` observer).
3. `emergencyContact` from config with verified-only rule. 4. `HealthHub` DTO incl. legacy
story/conditions labelled unreviewed.
**Acceptance:** 1. Draft/in_review/retired never returned unless `show_unreviewed`, and then
flagged. 2. `18_plus` statement absent for `13_18` audience. 3. Region-restricted statement
absent for other regions. 4. Structure → organ → system fallback order. 5. Unverified number
→ null number + generic label.
**Tests:** `HealthContentServiceTest` (each rule), `EmergencyContactTest`.
**Commit:** `feat(health): approved-only health content service`

### Phase 3 — Review workflow and source register (admin)
**Goal:** humans can review, approve, reject, retire. **Depends on:** P1
**Tasks:** 1. `HealthReviewService` with transition guard (illegal transitions throw).
2. Policies: only `admin` approves; nobody approves their own submission when submitted by a
non-admin. 3. Controllers + FormRequests + Resources under `Admin/Health`. 4. Pages
`Admin/Health/Statements/{Index,Edit}.vue` (filter by status/organ/topic, source shown
inline, diff of edits since last approval), `Admin/Health/Sources/{Index,Edit}.vue`,
`Admin/Health/RedFlags/Index.vue`. 5. Editing an approved statement's body bumps
`content_version` and returns it to `draft`.
**Acceptance:** 1. Student/teacher get 403 on every `admin.health.*` route. 2. Approve sets
`reviewed_at`, `reviewed_by`, notes required. 3. Edit after approval → draft, version+1.
**Tests:** Pest feature tests per route and transition; Vitest for the review table.
**Commit:** `feat(health): admin review queue and source register`

### Phase 4 — Seeding pipeline and pilot data scaffold
**Goal:** content enters only through sourced files. **Depends on:** P1
**Tasks:** 1. `HealthContentSeeder` (idempotent upsert by key/slug, validates source,
age band, topic, refuses unknown keys). 2. `database/seeders/data/health/{heart,lungs}/{en,bn}.php`
containing **sources and topic skeletons with statements left `draft`**; statement bodies
are copied verbatim/paraphrased from the cited source with the source section recorded;
`review` stays null. 3. `config/health.php` with empty, unverified emergency entries plus a
README comment on how a human verifies.
**Acceptance:** 1. Seeder run twice = same row counts. 2. A statement without a source fails
the seeder with a clear message. 3. No seeded row is `approved` unless its data file has a
human `review` block. 4. `grep -r "verified_at' => '" config/health.php` returns nothing.
**Tests:** `HealthContentSeederTest` (idempotency, refusal, draft default).
**Commit:** `chore(health): sourced pilot data scaffold for heart and lungs`

### Phase 5 — Integration
**Goal:** the contract is consumable by S3/S4 lanes. **Depends on:** P2–P4
**Tasks:** 1. `GET` contract test that serialises `HealthHub` to the shape 38 consumes.
2. Doc block in `HealthContentService` listing visibility rules. 3. Report registry lines.
**Acceptance:** 1. Full `tests/Feature/Health` green. 2. Pint + PHPStan clean on touched files.
**Commit:** `test(health): hub contract coverage`

## Handover acceptance criteria

1. No health statement is visible to a learner unless a human approved it.
2. Every statement and red flag has a source with publisher, URL, type and trust tier.
3. Age band, region, version and review status are enforced by the service, not the UI.
4. Legacy stories/conditions still load and are marked `unreviewed`.
5. Emergency numbers appear only when human-verified.

## Constraints

- Agents never author health claims or set `approved` (rule 8).
- No `DB::table`; Eloquent only; services receive `HealthAudience`, never `auth()`.
- No change to `organ_stories`, `BodyStoryService` or `HealthPanel.vue`.

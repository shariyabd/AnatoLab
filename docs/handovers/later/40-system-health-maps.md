# Handover 40 — Body System Health Maps

**PRD:** `AnatoLab_Final_PRD.md` §6.7 (body system health maps) · **Stage:** S6 ·
**Mode:** Parallel with 31, 32, 33 · **Branch:** `feat/f40-system-health-maps`
**Depends on:** 20 (pathways, organ graph), 36 (approved statements, sources)
**Consumed by:** 41 (Understand/Protect levels read `system_map_viewed`)

> Read first: `docs/handovers/final-prd-program.md` §2 rule 8, §4.1, §4.10 ·
> handover 20 contract · handover 36 contract.

## Objective

Show each body system as a **chain** (e.g. Cardiovascular → Heart → Blood vessels → Blood →
Lungs → Oxygen exchange) and show how **lifestyle factors** (activity, sleep, tobacco,
nutrition, hydration…) support or harm several systems at once — every effect backed by an
approved, sourced health statement.

## Already exists — do not rebuild

- `body_systems` (slug, name, description), `organs.body_system_id`, `BodyTaxonomySeeder`
  (11 systems).
- `AnatomyGraphService::organTree`, `pathwaysFor`, `pathway` and `anatomy_pathways` (20).
- `health_statements`, `HealthContentService`, `HealthAudience`, `HubAudienceFactory` (36/38).
- Body Atlas (`BodyAtlasViewer.isolateSystem`, `useBodyAtlas`) — reused read-only for the map visual.

## Out of scope

| Item | Owner |
|---|---|
| Per-organ health hub | 38 |
| Pathway data/authoring | 20 |
| Statement authoring/approval | humans via 36 |

## Ownership (exclusive)

- migrations `*_create_lifestyle_factors_table.php`, `*_create_health_system_links_table.php`
- `app/Models/{LifestyleFactor,HealthSystemLink}.php`, `app/Enums/LinkDirection.php`
- `app/Services/Health/SystemMaps/**` (`SystemMapService`, `SystemChain`, `LifestyleImpact` DTOs)
- `app/Http/Controllers/Web/Health/{SystemMapController,LifestyleFactorController}.php`,
  `app/Http/Resources/Health/SystemMaps/**`
- `routes/features/health-systems.php`
- `resources/js/Pages/Health/Systems/Show.vue`, `resources/js/Pages/Health/Lifestyle/Show.vue`,
  `resources/js/Components/Health/SystemMap/**`
- `database/seeders/SystemHealthMapSeeder.php`, `database/seeders/data/health-systems/**`
- `lang/{en,bn}/ui/health-systems.json`
- tests under `tests/Feature/Health/SystemMaps/**`, Vitest beside components, `tests/e2e/system-maps.spec.ts`

## Additive edits to foreign files

None.

## Registry lines to request

- `DatabaseSeeder`: `SystemHealthMapSeeder::class` after `HealthContentSeeder`
- `config/navigation.php` `main` (Health group): `{key: 'system-maps', route: 'health.systems.show', params: {system: 'cardiovascular'}}`
- `LearningEventType::system_map_viewed` pre-allocated.

## Contract published

```
lifestyle_factors: id, slug unique, name (translatable), icon, description (translatable), position
health_system_links: id, lifestyle_factor_id FK, body_system_id FK, direction (supports|harms),
  effect text (translatable, short label), health_statement_id FK (36, required), position;
  unique (lifestyle_factor_id, body_system_id, direction)
```

A link is **visible only if its `health_statement_id` is approved** and audience-eligible —
the statement is the evidence; `effect` is a short label for it.

```php
SystemMapService::chainFor(BodySystem $s, string $locale): SystemChain
  // nodes: system → organs (ordered by the system's primary pathway from 20, else organ position)
  //        → key pathway steps (organ-level) ; edges labelled from pathway edge_label
SystemMapService::lifestyleFor(BodySystem $s, HealthAudience $a, string $locale): Collection<LifestyleImpact>
SystemMapService::factor(LifestyleFactor $f, HealthAudience $a, string $locale): LifestyleImpact
  // LifestyleImpact {factor:{slug,name,icon}, effects:[{system, direction, effect, statement:{id, body, source}}]}
```

Routes (`auth`): `GET /health/systems/{system:slug}` → `health.systems.show`;
`GET /health/lifestyle/{factor:slug}` → `health.lifestyle.show`.

Props `Health/Systems/Show`: `{system:{slug,name,description,color}, chain:{nodes:[{id,kind:'system'|'organ'|'step',label,organSlug?}], edges:[{from,to,label?}]}, lifestyle:[LifestyleImpact], pathways:[{slug,name}], disclaimer}`.
Props `Health/Lifestyle/Show`: `{factor, effects grouped by system, otherFactors:[…]}`.

## Phases

### Phase 1 — Schema and service (contract)
**Depends on:** 20, 36 merged.
**Tasks:** 1. Migrations, models, `LinkDirection` enum, factories. 2. `SystemMapService`
(chain from `AnatomyGraphService`/pathways; lifestyle via approved statements only).
3. DTOs.
**Acceptance:** 1. Link with a draft statement not returned. 2. Chain order follows the
system's primary pathway when present. 3. Eloquent only, eager loaded (no N+1 — query count test).
**Tests:** `SystemMapServiceTest`.
**Commit:** `feat(system-maps): lifestyle factors and system chains`

### Phase 2 — Seed scaffold
**Depends on:** P1.
**Tasks:** 1. `SystemHealthMapSeeder` loading `data/health-systems/{factors,links}.php`;
factors: physical-activity, sleep, hydration, tobacco, balanced-nutrition, sedentary-time,
alcohol (18_plus statements only). 2. Links reference statement keys from 36's data files;
links whose statement key is missing are skipped with a warning (never created ad hoc).
**Acceptance:** 1. Idempotent. 2. No statement created by this seeder. 3. Missing key → skipped, logged.
**Tests:** seeder test.
**Commit:** `chore(system-maps): lifestyle factor and link scaffold`

### Phase 3 — System map page
**Depends on:** P1.
**Tasks:** 1. `SystemMapController@show` + resource. 2. `Components/Health/SystemMap/SystemChain.vue`
(SVG flow, keyboard-navigable list fallback, node click → Explore organ link),
`LifestylePanel.vue` (supports/harms columns with source chips), reuse `HealthDisclaimer`.
3. Optional atlas strip: `useBodyAtlas` with `isolateSystem(slug)` (read-only use). 4. Log `system_map_viewed`.
**Acceptance:** 1. Chain renders for every system with ≥ 1 organ. 2. Every effect shows a source.
3. Screen-reader list equivalent of the chain.
**Tests:** Vitest (chain rendering, a11y list, empty state), Pest props.
**Commit:** `feat(system-maps): body system health map page`

### Phase 4 — Lifestyle cross-system page
**Depends on:** P1.
**Tasks:** 1. `LifestyleFactorController@show`. 2. `Lifestyle/Show.vue`: one factor, effects
across systems, links to each system map, positive framing first.
**Acceptance:** 1. Alcohol factor 404s (or empty) for under-18 audiences. 2. Effects grouped by system.
**Tests:** Pest audience test, Vitest.
**Commit:** `feat(system-maps): lifestyle factor across systems`

### Phase 5 — e2e
**Tasks:** Playwright: cardiovascular map → organ node → Explore; lifestyle "sleep" page →
system link; Bangla pass.
**Acceptance:** green in both locales.
**Commit:** `test(system-maps): system map journey`

## Handover acceptance criteria

1. Each system shows a chain derived from graph/pathway data, not hardcoded in Vue.
2. Every lifestyle effect is backed by an approved, sourced statement.
3. Cross-system lifestyle view exists and is age-gated.
4. No health text authored by the agent.

## Constraints

- Do not edit 20's or 36's services or tables.
- No new viewer methods; atlas used through its existing API only.

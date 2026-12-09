# Handover 20 — Anatomy Knowledge Graph & Pathways

**PRD:** Final PRD 5.16 (data), §16 (graph base for AI actions), 5.4/5.12/5.14 (pathway data)
· **Stage:** S1 · **Mode:** Parallel with 21, 36, 44 · **Branch:** `feat/f20-anatomy-knowledge-graph`

**Depends on:** — (builds on F03 anatomy domain, F17 mesh identity)
**Consumed by:** 22 (graph panel, `relate`), 27 (Socratic offline questions), 30 (Show Me),
32 (stories), 33 (missions v2), 34 (escape-room trace puzzles), 35 (compare), 40 (system maps),
42 (`trace_path` / `sequence` questions)

> Read first: `docs/handovers/final-prd-program.md` (binding, §4.1) · `CLAUDE.md` invariants ·
> handover 03 (anatomy domain) · handover 17 (mesh identity) · handover 19 C3 (translations)

## Objective

Turn the anatomy data into a queryable **knowledge graph**: richer typed relations between
structures, and **ordered pathways** (blood flow, airway, oxygen, digestive …) that span
structures *and* organs. Publish graph and pathway APIs that every guided, playful and
assessment feature reads. Backend + data only — no UI (the graph panel is handover 22).

## Already exists — do not rebuild

- `structure_relations` (`structure_id`, `related_structure_id`, `relation_type`, unique on
  all three) and `App\Enums\StructureRelationType` (adjacent, part_of, flows_into, counterpart).
- ~99 relation rows seeded in `database/seeders/AnatomySeeder.php`, incl. `flows_into` for heart
  blood flow (SVC→RA→RV→pulmonary trunk; LA→LV→aorta) and airway (trachea→carina→bronchus).
- `StructureRelationObserver` (cache invalidation) — keep working; do not edit it.
- `body_systems`, `organs`, `anatomical_structures` (with `model_object_name`, `anchor_position`).
- `HasTranslations` / `content_translations` (handover 19 C3).
- Mission `trace_pathway` step lists in `missions.configuration`; Living Body `PROCEDURAL_PATHS`
  (`resources/js/anatomy/living/path.ts`) — these are **not** migrated; pathways are a new,
  independent source of truth.
- `app/Services/Explore/OrganPathwayService` is about lessons/missions, **not** anatomy — leave it.

## Out of scope

- Relationship graph UI, `relate` hook implementation → **22**.
- Viewer `tracePath` primitive and action validation → **21**.
- Show Me demonstrations built from pathways → **30**.
- Health system maps → **40**.

## Ownership (exclusive)

- `database/migrations/*_create_anatomy_pathways_table.php`, `*_create_anatomy_pathway_steps_table.php`
- `app/Models/AnatomyPathway.php`, `app/Models/AnatomyPathwayStep.php`
- `app/Enums/PathwayKind.php`
- `app/Services/Anatomy/AnatomyGraphService.php`, `app/Services/Anatomy/Graph/**`
  (`RelationGraph`, `GraphNode`, `GraphEdge`, `PathwayData`, `PathwayStepData`)
- `app/Http/Controllers/Api/V1/AnatomyGraphController.php`, `PathwayController.php`
- `app/Http/Requests/Anatomy/GraphRequest.php`, `PathwayIndexRequest.php`
- `app/Http/Resources/Anatomy/RelationGraphResource.php`, `PathwayResource.php`, `PathwaySummaryResource.php`
- `routes/features/anatomy-graph.php`
- `database/seeders/AnatomyPathwaySeeder.php`, `database/seeders/StructureRelationExtensionSeeder.php`,
  `database/seeders/data/pathways/*.php`, `database/seeders/data/relations/*.php`
- `resources/js/types/graph.ts` (TS DTOs for 22/30/32)
- `lang/{en,bn}/ui/graph.json` (labels for relation types, pathway kinds)
- `tests/Feature/Anatomy/Graph/**`, `tests/Unit/Anatomy/Graph/**`

## Additive edits to foreign files

- `app/Enums/StructureRelationType.php` — **append** cases `connects_to`, `supplies`, `drains`,
  `innervates`, `regulates` (with `label()` via `TranslatesLabel`). No existing case changes.

## Registry lines to request

- `DatabaseSeeder`: `AnatomyPathwaySeeder::class`, `StructureRelationExtensionSeeder::class`
  — **after** `MeshIdentitySeeder` and `BodyContentSeeder` (needs all organs/structures).
- No provider, nav or LearningEventType lines.

## Contract published

### Tables

`anatomy_pathways`

| column | type | notes |
|---|---|---|
| id | bigint pk | |
| slug | string(120) unique | `pulmonary-circulation` |
| name | string | translatable |
| kind | string(20) | `PathwayKind` |
| organ_id | fk organs null, nullOnDelete | primary organ, null for multi-organ |
| body_system_id | fk body_systems null | |
| description | text null | translatable |
| aliases | json null | `{en:[...], bn:[...]}` match phrases for Show Me |
| is_published | bool default false, index | |

`anatomy_pathway_steps`

| column | type | notes |
|---|---|---|
| id | bigint pk | |
| pathway_id | fk cascadeOnDelete | |
| position | unsigned smallint | unique (`pathway_id`,`position`) |
| structure_id | fk anatomical_structures null | null ⇒ whole organ step |
| organ_id | fk organs | always set |
| caption | string null | translatable |
| edge_label | string null | translatable, label of edge to next step ("via pulmonary valve") |

### Enum

`App\Enums\PathwayKind`: blood_flow | airway | oxygen | digestive | neural | urinary | lymph | hormonal.

### Service

```php
final class AnatomyGraphService {
    public function neighbourhood(AnatomicalStructure $s, int $depth, string $locale): RelationGraph; // depth 1..2, max 60 nodes
    public function organTree(Organ $o, string $locale): RelationGraph;   // organ root + structures + part_of/flows_into edges
    public function pathway(string $slug, string $locale): ?PathwayData;  // published only
    public function pathwaysFor(Organ $o, string $locale): Collection;     // Collection<PathwaySummary>
    public function pathwaysThrough(AnatomicalStructure $s, string $locale): Collection;
}
```

`RelationGraph {root: GraphNode, nodes: list<GraphNode>, edges: list<GraphEdge>}`;
`GraphNode {id: string, name: string, organSlug: string, kind: 'structure'|'organ'}`;
`GraphEdge {from: string, to: string, type: StructureRelationType|'pathway', label: ?string}`.
Node ids: structure → its public id as used in `StructureResource`; organ → `organ:<slug>`.
Only `is_published` structures and published organs appear.

### API (`routes/features/anatomy-graph.php`, `auth`, `api/v1` prefix, `api.v1.` names)

| Method | Path | Name | Response |
|---|---|---|---|
| GET | `/api/v1/structures/{structure}/graph?depth=1\|2` | `api.v1.graph.structure` | `{data:{root:{id,name,organSlug}, nodes:[{id,name,organSlug,kind}], edges:[{from,to,type,label}]}}` |
| GET | `/api/v1/organs/{organ:slug}/graph` | `api.v1.graph.organ` | same shape |
| GET | `/api/v1/pathways?organ=<slug>` | `api.v1.pathways.index` | `{data:[{slug,name,kind,stepCount,organSlugs:[]}]}` |
| GET | `/api/v1/pathways/{slug}` | `api.v1.pathways.show` | `{data:{slug,name,kind,steps:[{position,structureId\|null,organSlug,name,caption,edgeLabel}]}}` |

Cached per locale (tag `anatomy`), invalidated by a new `AnatomyPathwayObserver` (owned here).

### TS (`resources/js/types/graph.ts`)

`RelationGraphDto`, `GraphNodeDto`, `GraphEdgeDto`, `PathwayDto`, `PathwayStepDto`, `PathwaySummaryDto` — mirror the JSON above exactly.

---

## Phases

### Phase 1 — Schema, enums, models (contract)

**Goal:** publish tables, enum cases and TS types so 21/22/30 can code against them.
**Tasks:**
1. Two migrations above; `PathwayKind` enum; append 5 cases to `StructureRelationType`.
2. `AnatomyPathway` (`HasTranslations`: name, description), `AnatomyPathwayStep` (caption, edge_label);
   relationships `steps()` ordered by position, `organ()`, `bodySystem()`, `structure()`; `$casts`, PHPDoc.
3. Factories for both models.
4. `resources/js/types/graph.ts`.
**Depends on:** —
**Acceptance criteria:** 1. `migrate:fresh` (in-memory test DB) passes. 2. Existing `StructureRelationType` tests green.
3. `(pathway_id, position)` uniqueness enforced.
**Tests:** Pest model tests: ordering, translation fallback, unique position violation.
**Commit:** `feat(graph): pathway schema and extended relation types`

### Phase 2 — Seed data: pathways and extended relations

**Goal:** real, anatomically correct pilot content in EN + BN.
**Tasks:**
1. `database/seeders/data/pathways/<slug>.php` (one file per pathway, `en`/`bn` captions):
   `pulmonary-circulation` (RA→tricuspid→RV→pulmonary valve→pulmonary trunk→lungs→pulmonary veins→LA),
   `systemic-circulation` (LA→mitral→LV→aortic valve→aorta→body→venae cavae→RA),
   `oxygen-pathway` (nose/trachea→bronchi→lungs (alveoli)→pulmonary veins→LA→LV→aorta),
   `airway`, `digestive-route` (mouth→oesophagus→stomach→small intestine→large intestine),
   `urinary-route` (kidneys→ureters→bladder) — only steps whose structures/organs exist; skip and log otherwise.
2. `data/relations/*.php`: `supplies`/`drains`/`innervates`/`regulates`/`connects_to` rows for heart, lungs, brain, kidneys pilot.
3. `AnatomyPathwaySeeder`, `StructureRelationExtensionSeeder` — idempotent (`updateOrCreate` by slug / unique triple), resolve by slug, never by id.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. Seeding twice yields identical row counts. 2. Every step's `structure_id` belongs to its `organ_id`.
3. Every pathway has BN captions for every step.
**Tests:** Pest seeder test: idempotency, integrity (structure∈organ), BN completeness.
**Commit:** `feat(graph): seed pilot pathways and extended relations`

### Phase 3 — AnatomyGraphService

**Goal:** graph and pathway queries, Eloquent only, no N+1.
**Tasks:**
1. DTOs in `app/Services/Anatomy/Graph/`.
2. `AnatomyGraphService` methods per contract; eager load with `withTranslations($locale)`; BFS for depth ≤ 2, node cap 60.
3. Cache layer + `AnatomyPathwayObserver` flushing `anatomy` tag.
**Depends on:** Phase 2.
**Acceptance criteria:** 1. `neighbourhood(LV, 1)` returns LA, aorta, mitral/aortic valves edges with correct types.
2. Unpublished structures never appear. 3. Query count for `organTree(heart)` ≤ 5 (asserted).
**Tests:** Pest unit + `DB::enableQueryLog` count assertion; translation (bn) assertion.
**Commit:** `feat(graph): anatomy graph service`

### Phase 4 — API

**Goal:** expose contract endpoints.
**Tasks:** FormRequests (`depth` in 1,2), controllers (thin), Resources (camelCase), `routes/features/anatomy-graph.php`, `lang/{en,bn}/ui/graph.json`.
**Depends on:** Phase 3.
**Acceptance criteria:** 1. Shapes match contract exactly (snapshot). 2. 401 for guests; 404 for unpublished pathway.
3. `route:list` shows four `api.v1.graph.*`/`api.v1.pathways.*` routes.
**Tests:** Pest feature tests per endpoint, en + bn.
**Commit:** `feat(graph): graph and pathway API`

## Handover acceptance criteria

1. Four endpoints live with the exact §4.1 shapes.
2. ≥ 6 published pathways and ≥ 40 new relation rows, all bilingual.
3. No existing relation, mission or Living Body behaviour changed; full Pest suite green.
4. `types.ts`, `app/Contracts/**`, orchestrator files untouched.

## Constraints

- Eloquent only (invariant 6); `declare(strict_types=1);` everywhere.
- Anatomy must be correct — when unsure of an edge, omit it; never invent structures.
- Pathway step order is the truth consumers rely on; never reorder by id.
- Services take `string $locale`; never call `app()->getLocale()` inside the service.

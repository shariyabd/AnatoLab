# Handover 21 — AI → 3D Command Bridge

**PRD:** Final PRD 5.2 (AI + real-time 3D synchronisation), §16 (AI + 3D command architecture)
· **Stage:** S1 · **Mode:** Parallel with 20, 36, 44 · **Branch:** `feat/f21-ai-3d-command-bridge`

**Depends on:** — (builds on F04 viewer, F08 tutor, handover 18 C5 viewer additions)
**Consumed by:** 22 (`onRelate`/`onSimulate` hooks), 24/27/37 (prompt fragments), 30/31/32
(`ViewerCommandRunner`, `tracePath`), 35 (`onCompare`, multi-tone highlight, camera state),
48 (camera state get/set)

> Read first: `docs/handovers/final-prd-program.md` (binding, §2 rules 5/9, §4.2, §6) ·
> `CLAUDE.md` invariants 3 & 5 · `docs/handovers/04-viewer-interface.md` · handover 08 delivery ·
> handover 12 (`VisualDirectives`) · handover 18 C5

## Objective

Let the tutor **request** deterministic 3D actions, never perform them. A tutor reply carries
`speech` (the answer) plus a validated list of `actions` from a **closed vocabulary**; the
viewer executes them through a framework-free runner that re-validates every action. Also
lands the **prompt-fragment registry** so no later handover edits `PromptBuilder.php`.

## Already exists — do not rebuild

- `AITutorService::respond` → `TutorReply{answer, followUpQuestions, sources, sourceNote,
  conversationId, source}`; `TutorReplyResource`; `PromptBuilder` (`FOLLOW_UP_MARKER`,
  `splitFollowUps`); `AIResponseValidator`; `OfflineTutorComposer`.
- Viewer: `focusStructure` (Promise), `highlightStructure`, `isolateStructure`, `setLayer`,
  `setCrossSection`, `setLabelsVisible`, `setStructureVisible`, `resetView`, `triggerAnimation`
  (`GUIDED_TOUR_ID`, `buildGuidedTour` in `animation.ts`), events incl. `view:changed`.
- `applySimulationState` + closed `VisualDirectives` (`resources/js/anatomy/simulation.ts`) — the
  model for "closed set, unknown keys ignored". Do not route tutor actions through it.
- `useAnatomyViewer.ts` pass-throughs; `TutorPanel.vue` (mic, read-aloud, markdown).

## Out of scope

- Graph data for `relate` / `trace{pathwaySlug}` → **20** (merging in parallel; see Phase 3 seam).
- Graph panel and `relate`/`simulate` hook implementations → **22**.
- Compare UI (`onCompare`) → **35**. Show Me scripts/player → **30**.
- Health/safety validation → **37**. Context/intent changes → **22**.

## Ownership (exclusive)

- `app/Enums/TutorActionType.php`
- `app/Services/AI/Actions/**` — `TutorAction`, `TutorActionParser`, `TutorActionValidator`,
  `PathwayResolver` (interface), `NullPathwayResolver`, `OfflineActionPlanner`
- `app/Services/AI/Prompt/**` — `PromptFragment`, `PromptContext`, `PromptFragmentRegistry`,
  `Fragments/ActionsFragment.php`
- `resources/js/anatomy/commands/**` — `ViewerCommandRunner.ts`, `actionGuards.ts`, `index.ts`
- `resources/js/anatomy/trace.ts` (trace line/particle renderer), `resources/js/anatomy/cameraPresets.ts`
- `resources/js/composables/useViewerCommands.ts`
- `resources/js/Components/Tutor/TutorActionChip.vue` (replay chip)
- `lang/{en,bn}/ui/tutor-actions.json`
- Tests: `tests/Unit/AI/Actions/**`, `tests/Feature/AI/TutorActionsTest.php`,
  `resources/js/anatomy/commands/*.test.ts`, `resources/js/anatomy/trace.test.ts`,
  `tests/e2e/tutor-actions.spec.ts`

## Additive edits to foreign files (§6 permits 21 in S1)

- `resources/js/anatomy/types.ts` — add `ViewerAction` union, `CameraState`, `CameraPreset`,
  `RunReport`, the new optional methods, event `'trace:step'`. No existing member changes.
- `resources/js/anatomy/AnatomyViewer.ts` — implement the primitives below.
- `resources/js/composables/useAnatomyViewer.ts` — pass-throughs for the new methods.
- `app/Services/AI/PromptBuilder.php` — append `PromptFragmentRegistry` output; add the
  actions instruction via `ActionsFragment`. **Last edit any handover makes to this file.**
- `app/Services/AI/AITutorService.php` — call parser + validator after the provider; pass actions into `TutorReply`.
- `app/Services/AI/TutorReply.php` — add `public array $actions = []` (list<TutorAction>), default empty.
- `app/Http/Resources/AI/TutorReplyResource.php` — emit `actions`.
- `app/Services/AI/OfflineTutorComposer.php` — return planned actions from `OfflineActionPlanner`.
- `app/Providers/AiServiceProvider.php` — bind `PathwayResolver` → `NullPathwayResolver`, register registry + tag.
- `resources/js/Components/Tutor/TutorPanel.vue` — emit `actions`, render `TutorActionChip`.
- `resources/js/Pages/Explore.vue` — create `useViewerCommands`, run actions from the panel, provide hook stubs.

## Registry lines to request

- `LearningEventType`: `tutor_action_run` (pre-allocated, §5).
- No seeder, provider (uses existing `AiServiceProvider`), nav, or dependency lines.

## Contract published

### Action vocabulary (closed)

| type | params | viewer effect |
|---|---|---|
| `focus` | `{structureId}` | `focusStructure` |
| `highlight` | `{structureIds: string[1..6], tone?: 'primary'\|'secondary'}` | `highlightStructures` |
| `isolate` | `{structureId}` | `isolateStructure` |
| `clear` | `{}` | clear highlights, isolate, trace |
| `camera` | `{preset: 'anterior'\|'posterior'\|'left'\|'right'\|'superior'\|'inferior'\|'reset'}` | `orbitTo({preset})` |
| `rotate` | `{yaw: -180..180, pitch: -80..80}` | `orbitTo({yaw,pitch})` |
| `layer` | `{layer: 'solid'\|'wireframe'\|'section'}` | `setLayer` |
| `visibility` | `{structureId, visible}` | `setStructureVisible` |
| `animate` | `{animationId}` | `triggerAnimation`, id ∈ `listAnimations()` |
| `trace` | `{structureIds: string[2..12]}` or `{pathwaySlug}` (server resolves to ids) | `tracePath` |
| `compare` | `{structureIds: [a, b]}` | hook `onCompare` |
| `relate` | `{structureId}` | hook `onRelate` |
| `simulate` | `{simulationSlug}` | hook `onSimulate` — **offer button only** |

### PHP

```php
enum TutorActionType: string { case Focus='focus'; case Highlight='highlight'; /* … all 13 */ }
final readonly class TutorAction { public function __construct(public TutorActionType $type, public array $params) {} public function toArray(): array; }
final class TutorActionParser { public function extract(string $content): array /* {content: string, raw: array} */; }
final class TutorActionValidator { public const MAX_ACTIONS = 8; public function validate(array $raw, ?Organ $organ): array /* list<TutorAction> */; }
interface PathwayResolver { public function structureIdsFor(string $pathwaySlug, ?Organ $organ): ?array; }
```

Model output format: answer text, then optionally one fenced block

````
```actions
[{"type":"focus","structureId":"left-ventricle"}]
```
````

Parser strips the block (and any malformed JSON block) from the answer; never throws.
Validator: unknown `type` dropped; structure ids must be published structures of `$organ`
(or, for `trace{pathwaySlug}`, the resolver's ids); numbers clamped; `simulationSlug` must
be a published simulation; max 8 actions; duplicates collapsed.

Prompt fragments:

```php
interface PromptFragment { public function key(): string; public function appliesTo(PromptContext $c): bool; public function render(PromptContext $c): string; }
final readonly class PromptContext { public function __construct(public User $user, public TutorTask $task, public string $locale, public ?Organ $organ = null, public ?AnatomicalStructure $structure = null, public ?string $intent = null) {} }
final class PromptFragmentRegistry { /** @param iterable<PromptFragment> $fragments tagged 'ai.prompt-fragments' */ public function render(PromptContext $c): string; } // sorted by key()
```

### HTTP (shape change, additive)

Every tutor endpoint (`api.v1.ai.tutor.ask|explain|hint`) response gains
`actions: [{type: string, ...params}]` (camelCase params, `[]` when none). Hints never carry actions.

### TypeScript (`types.ts`, additive)

```ts
export type CameraPreset = 'anterior'|'posterior'|'left'|'right'|'superior'|'inferior'|'reset';
export interface CameraState { position: [number,number,number]; target: [number,number,number]; zoom: number }
export type ViewerAction = | {type:'focus';structureId:string} | {type:'highlight';structureIds:string[];tone?:'primary'|'secondary'} /* … all 13 */;
export interface RunReport { executed: number; skipped: {index:number; reason:string}[]; cancelled: boolean }
// AnatomyViewer (optional members):
highlightStructures(ids: string[], tone: 'primary'|'secondary'): void; clearHighlights(): void;
frameStructures(ids: string[]): Promise<void>; orbitTo(t: {preset: CameraPreset}|{yaw:number;pitch:number}): Promise<void>;
getCameraState(): CameraState; setCameraState(s: CameraState, o?: {animate?: boolean}): Promise<void>;
tracePath(ids: string[], o?: {durationMs?: number; loop?: boolean}): Promise<void>; clearTrace(): void; listAnimations(): string[];
// event: 'trace:step' → { index: number; structureId: string }
```

`ViewerCommandRunner(viewer, hooks?: { onCompare?(ids), onRelate?(id), onSimulate?(slug) })`
→ `run(actions, {signal?}): Promise<RunReport>` — sequential, awaits Promise-returning
methods, re-checks every id against the loaded organ, skips (with reason) missing hooks.

---

## Phases

### Phase 1 — Contract: enum, DTO, TS types, fragment registry

**Goal:** publish every name consumers need.
**Tasks:** `TutorActionType`, `TutorAction`; `types.ts` additions (signatures only, viewer methods stubbed to `throw new Error('not implemented')` is **not** allowed — implement as no-ops returning resolved Promises until Phase 2); `PromptFragment`, `PromptContext`, `PromptFragmentRegistry`; wire registry into `PromptBuilder` (empty registry ⇒ byte-identical prompt).
**Depends on:** —
**Acceptance criteria:** 1. Existing tutor prompt snapshot unchanged with no fragments. 2. A test fragment tagged `ai.prompt-fragments` appears in the system prompt, ordered by key. 3. `vue-tsc` clean.
**Tests:** Pest `PromptFragmentRegistryTest`; Vitest type-level test file compiling `ViewerAction` exhaustiveness.
**Commit:** `feat(ai): tutor action contract and prompt fragment registry`

### Phase 2 — Viewer primitives

**Goal:** implement the eight new viewer methods, render-on-demand intact.
**Tasks:** multi-tone highlight (two emissive tones from organ accent); `frameStructures` (bounding-sphere fit of meshes, anchors for dot-only structures); `cameraPresets.ts` + `orbitTo`; `getCameraState`/`setCameraState`; `trace.ts` — tube/line through structure centroids (mesh centroid or `anchor_position`) with a travelling pulse, `trace:step` per node, continuous render **only while animating**; `listAnimations` returns registered ids (`GUIDED_TOUR_ID`, …).
**Depends on:** Phase 1.
**Acceptance criteria:** 1. Idle frame cost ~0 after a trace completes. 2. Works on single-mesh (dots) and per-structure organs. 3. `reducedMotion` ⇒ trace draws statically, no pulse.
**Tests:** Vitest (mocked renderer): trace emits `trace:step` in order; render loop stops; camera state round-trips; presets deterministic.
**Commit:** `feat(viewer): multi-tone highlight, camera presets and path tracing`

### Phase 3 — Server: parser, validator, offline planner

**Goal:** structured tutor responses.
**Tasks:** `TutorActionParser`; `TutorActionValidator` with `PathwayResolver` (bind `NullPathwayResolver` → returns `null`, so `trace{pathwaySlug}` is dropped until 22 binds the graph-backed resolver); `ActionsFragment` (describes vocabulary + current organ's structure ids, ≤ 60); `OfflineActionPlanner` — offline replies emit `focus` + `highlight` for the selected structure, `trace` over consecutive `flows_into` relations when the question is about flow; hook into `AITutorService` and `OfflineTutorComposer`; `TutorReply.actions`, resource.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. A provider reply containing an `actions` block yields a clean answer and validated actions. 2. Hostile inputs (unknown type, foreign organ id, 50 actions, `NaN` yaw, script strings) are dropped/clamped. 3. `AI_PROVIDER=null` replies include focus+highlight of the selected structure. 4. Hint replies have `actions: []`.
**Tests:** Pest unit (parser fuzz table, validator), feature (`TutorActionsTest` with fake provider), offline feature test.
**Commit:** `feat(ai): parse and validate tutor 3D actions`

### Phase 4 — ViewerCommandRunner + composable

**Goal:** the only code path from actions to the viewer.
**Tasks:** `actionGuards.ts` (runtime shape guards for each action), `ViewerCommandRunner` per contract, AbortSignal cancellation (new run cancels the previous), `useViewerCommands(viewer, hooks)` exposing `run`, `isRunning`, `lastReport`, `replay()`. Emit learning event `tutor_action_run` once per run (via existing events endpoint client).
**Depends on:** Phases 2, 3.
**Acceptance criteria:** 1. Unknown/malformed actions skipped with reasons, never thrown. 2. Cancellation mid-trace clears the trace. 3. Missing hook ⇒ skip reason `hook-unavailable`.
**Tests:** Vitest runner tests with a fake viewer (call order, cancellation, skip reasons).
**Commit:** `feat(viewer): command runner for validated tutor actions`

### Phase 5 — Tutor panel and Explore integration

**Goal:** the user sees the AI drive the model.
**Tasks:** `TutorPanel.vue` emits `actions` per reply and shows `TutorActionChip` ("Show me again") on replies with actions; `simulate` renders an offer button linking to `simulations.show`; `Explore.vue` wires `useViewerCommands` with hooks `onCompare` (no-op until 35), `onRelate` (no-op until 22), `onSimulate` (navigate on click only); i18n `tutor-actions.json`.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. Asking "where is the left ventricle?" (offline) focuses and highlights it. 2. Replay chip re-runs the same actions. 3. Keyboard users can trigger replay; actions never steal focus. 4. Zero additional Vue renders during a trace (spy).
**Tests:** Vitest `TutorPanel` emits; Playwright `tutor-actions.spec.ts` (offline provider): ask → camera moves and highlight visible (screenshot/state assertion via `view:changed`).
**Commit:** `feat(explore): run tutor actions in the viewer`

## Handover acceptance criteria

1. Tutor replies carry validated `actions`; the LLM cannot reach Three.js except via the 13 actions.
2. Offline tutor drives focus/highlight deterministically.
3. Prompt fragments are pluggable via the `ai.prompt-fragments` tag; `PromptBuilder.php` closed for edits.
4. Existing tutor, simulation and viewer tests green; `FIT_SIZE` unchanged; `app/Contracts/**` untouched.

## Constraints

- Invariant 3: `resources/js/anatomy/**` imports no Vue, never fetches. The runner gets data via arguments.
- Never `eval` or dynamically dispatch on action strings — switch over the closed union.
- Render-on-demand: continuous loop only while a trace/camera tween runs.
- Validator is authoritative; the client re-validates but never widens.
- Bilingual: chip/offer labels in `tutor-actions.json` EN + BN.

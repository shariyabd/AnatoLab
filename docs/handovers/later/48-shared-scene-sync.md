# Handover 48 — Shared Scene Sync

**PRD:** `AnatoLab_Final_PRD.md` §11 (shared model, shared camera state, structure highlighting) — core
**Stage:** S4 · **Mode:** Parallel with 27, 28, 38 · **Branch:** `feat/f48-shared-scene-sync`
**Depends on:** 21 (camera and highlight primitives), 47 (real time) · **Consumed by:** 49, 50

> Read first: `docs/handovers/final-prd-program.md` (binding) · handover 21 (viewer additions:
> `getCameraState`, `setCameraState`, `highlightStructures`, `clearHighlights`) · handover 47 (channels,
> `joinPresence`, `FakeEcho`) · `docs/handovers/04-viewer-interface.md`

## Objective

Make several people see **the same 3D scene**: the same organ, camera, selection, highlights,
hidden structures, layer, cross-section and condition preset. This handover provides:

- a framework-free sync library;
- a `shared_sessions` model with join codes;
- an authoritative state snapshot for late joiners;
- leader/follower authority.

It provides no classroom controls (that is 49) and no peer features (that is 50).

## Already exists — do not rebuild

- The `AnatomyViewer` public API: `loadOrgan`, `selectStructure`, `highlightStructure`, `setStructureVisible`,
  `getHiddenStructures`, `setLayer`, `setCrossSection`, `applyCondition`, `clearCondition`, `getConditionState`, and the events
  `structure:selected`, `view:changed` and `condition:changed`.
- From 21: `getCameraState()`, `setCameraState(s,{animate})`, `highlightStructures(ids, tone)`, `clearHighlights()`.
- From 47: `getEcho()`, `joinPresence()`, `RealtimeStatus`, `ChannelAuthorizer`, `FakeEcho` and the channel `shared-session.{uuid}`.
- From 44: `classrooms` and `classroom_members`.

## Out of scope

| Item | Owner |
|---|---|
| Follow-me lock, spotlight, annotations and live questions | 49 |
| Peer session creation UX, co-op challenges and voice | 50 |
| New viewer methods | 21. 48 adds **no** viewer method. |

## Ownership (exclusive)

- Migrations `*_create_shared_sessions_tables`
- `app/Models/{SharedSession,SharedSessionParticipant}.php`,
  `app/Enums/{SharedSessionKind,SharedSessionStatus,ParticipantRole}.php`
- `app/Services/Shared/**` (`SharedSessionService`, `SceneStateValidator`, `SceneState` DTO)
- `app/Broadcasting/SharedSessionChannel.php`, `app/Events/Shared/{SceneStateCommitted,LeaderChanged,SessionEnded}.php`
- `app/Policies/SharedSessionPolicy.php`, `app/Providers/SharedSessionServiceProvider.php`
- `app/Http/Controllers/Api/V1/SharedSessionController.php`, `app/Http/Requests/Shared/**`,
  `app/Http/Resources/Shared/**`, `routes/features/shared-sessions.php`
- `resources/js/anatomy/shared/**` (`SharedSceneSync.ts`, `sceneState.ts`, `throttle.ts`, tests). Framework-free:
  it imports no Vue, no Inertia and no Echo (invariant 3). The transport is injected.
- `resources/js/composables/useSharedScene.ts` (the bridge that wires Echo, the viewer and the sync), `resources/js/types/shared.ts`
- `lang/{en,bn}/ui/shared.json`

## Additive edits to foreign files

- `routes/channels.php` (47): one line registering `shared-session.{uuid}` → `SharedSessionChannel`.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\SharedSessionServiceProvider::class`

## Contract published

**Tables**

- `shared_sessions`: `id, uuid (unique), owner_id, classroom_id (null), kind (SharedSessionKind: classroom|peer),
  status (SharedSessionStatus: open|ended), join_code (unique, 6 chars), leader_id, state (json SceneState),
  state_version (unsigned int), max_participants (default 40 for classroom, 6 for peer), ended_at, timestamps`
- `shared_session_participants`: `id, shared_session_id, user_id, role (ParticipantRole: leader|participant|teacher),
  joined_at, left_at`; unique on `(shared_session_id, user_id)`

**`SceneState`** (PHP DTO and the TS type `SceneState`, version 1):

```ts
type SceneState = {
  v: 1;
  organSlug: string | null;
  camera: CameraState | null;              // from 21
  selectedStructureId: string | null;
  highlights: { ids: string[]; tone: 'primary' | 'secondary' }[];   // max 2 groups, 6 ids each
  hidden: string[];                         // max 200
  layer: 'solid' | 'wireframe' | 'section';
  crossSection: { enabled: boolean; axis: 'x' | 'y' | 'z'; offset: number } | null;
  condition: { preset: string; intensity: number; target?: string } | null;  // preset ∈ PathologyPreset
};
```

`SceneStateValidator` clamps and filters the state: unknown structure ids are removed against
the organ's published structures; the preset must be in `PathologyPreset`; `offset` is limited to [-1,1].

**Authority model**

- Only the **leader** commits authoritative state.
- Followers apply it. A follower's local camera can diverge only when the session's `followCamera`
  is false; 49 adds the lock.
- Leadership moves through `SharedSessionService::transferLeader`.
  - The owner and teachers can always take it.
  - If the leader leaves, it passes to the owner if present, otherwise to the longest-present participant.

**Transport (binding)**

| Data | Path | Rate |
|---|---|---|
| Camera | whisper `camera` `{v, camera, seq}` | ≤ 10 Hz (throttled, trailing edge) |
| Discrete state (organ, selection, highlights, hidden, layer, section, condition) | `POST /api/v1/shared-sessions/{uuid}/state` → validated, `state_version++`, broadcast `SharedSession.StateCommitted {state, version, by}` | on change, debounced 150 ms |
| Late join or reconnect | `GET /api/v1/shared-sessions/{uuid}` → `{session, state, version, participants}` | on `here` or reconnect |

A client ignores a commit with `version ≤ lastVersion`.

**Service**

```php
SharedSessionService::create(User $owner, SharedSessionKind $k, ?Classroom $c): SharedSession
SharedSessionService::join(User $u, string $joinCode): SharedSession      // policy: classroom kind → member of classroom
SharedSessionService::commitState(User $leader, SharedSession $s, array $raw): SceneState  // 403 if not leader
SharedSessionService::transferLeader(User $actor, SharedSession $s, User $to): void
SharedSessionService::leave(User $u, SharedSession $s): void
SharedSessionService::end(User $actor, SharedSession $s): void
```

**HTTP** (auth). Every route returns 404 when real time is disabled, so feature pages render "unavailable".

| Method | Path | Name |
|---|---|---|
| POST | `/api/v1/shared-sessions` | `api.v1.shared-sessions.store` `{kind, classroom_id?}` → `{uuid, joinCode}` |
| POST | `/api/v1/shared-sessions/join` | `api.v1.shared-sessions.join` `{join_code}` → `{uuid}` |
| GET | `/api/v1/shared-sessions/{uuid}` | `api.v1.shared-sessions.show` |
| POST | `/api/v1/shared-sessions/{uuid}/state` | `api.v1.shared-sessions.state` |
| POST | `/api/v1/shared-sessions/{uuid}/leader` | `api.v1.shared-sessions.leader` `{user_id}` |
| POST | `/api/v1/shared-sessions/{uuid}/leave` · `/end` | `…leave`, `…end` |

**Client library**

```ts
new SharedSceneSync(viewer: SyncableViewer, transport: SceneTransport, opts: { role: 'leader' | 'follower'; followCamera?: boolean })
start(initial: { state: SceneState; version: number }): Promise<void>
setRole(role): void; setFollowCamera(b: boolean): void
on('state:applied' | 'role:changed' | 'desync', fn): Unsubscribe
dispose(): void
// SyncableViewer = Pick<AnatomyViewer, 'loadOrgan'|'getCameraState'|'setCameraState'|'selectStructure'|'highlightStructures'|'clearHighlights'|'setStructureVisible'|'getHiddenStructures'|'setLayer'|'setCrossSection'|'applyCondition'|'clearCondition'|'on'>
// SceneTransport = { whisperCamera(p), onCamera(fn), commit(state): Promise<{version}>, onCommitted(fn), fetchSnapshot(): Promise<{state, version}> }
```

## Phases

### Phase 1 — Contract: schema, DTO and types
**Tasks:**
1. Write the migrations, models, enums, the `SceneState` DTO and `SceneStateValidator`.
2. Write `types/shared.ts` and `anatomy/shared/sceneState.ts` (serialise, diff, equals).
**Acceptance criteria:**
1. The validator drops unknown ids and clamps values.
2. A TS diff of two identical states is empty.
3. Round-trip serialisation is lossless.
**Tests:** a Pest validator table; Vitest for `sceneState`.
**Commit:** `feat(shared): shared session schema and scene state contract`

### Phase 2 — Sessions service, policy and channel
**Tasks:**
1. Write `SharedSessionService`, `SharedSessionPolicy` and `SharedSessionChannel` (extending 47's `ChannelAuthorizer`).
2. Write the events, the controller and the routes.
3. Write the leader-transfer rules.
**Acceptance criteria:**
1. A classroom session rejects non-members.
2. A session is capped at `max_participants`.
3. Only the leader commits.
4. `state_version` is strictly increasing under concurrent commits (row lock).
5. Leader-leave fallback works.
**Tests:** a Pest feature matrix; a concurrency test with two commits.
**Commit:** `feat(shared): shared sessions, authority and presence channel`

### Phase 3 — SharedSceneSync library
**Tasks:**
1. Write `SharedSceneSync.ts` and `throttle.ts`.
2. The leader listens to viewer events and `view:changed`, whispers the camera at ≤ 10 Hz and commits discrete changes after a 150 ms debounce.
3. Followers apply commits in version order and apply the camera when `followCamera` is set.
4. Applying remote state must not echo back as a local change (a suppression flag).
**Acceptance criteria:**
1. With `FakeEcho` and a mock viewer, a leader's 100 camera moves in 1 s produce ≤ 11 whispers.
2. There are no feedback loops.
3. A stale version is ignored.
4. The library has no Vue, Inertia or Echo imports (the boundary audit passes).
**Tests:** Vitest with fake timers.
**Commit:** `feat(shared): framework-free scene sync library`

### Phase 4 — Late join, reconnection and desync recovery
**Tasks:**
1. On `here` or reconnect, call `fetchSnapshot()`.
2. When a gap is detected (`version > lastVersion + 1`), refetch the snapshot and emit `desync`.
3. Write `useSharedScene.ts`, which wires the viewer, `joinPresence` and the API, and degrades to `{available:false}` when real time is disabled.
**Acceptance criteria:**
1. A joiner arriving after 20 commits renders the current state.
2. A dropped message triggers one snapshot refetch.
3. With real time disabled, the composable returns `available:false` and makes no network call.
**Tests:** Vitest, simulating disconnect and reconnect.
**Commit:** `feat(shared): late join and reconnection`

### Phase 5 — Integration test page and e2e
**Tasks:**
1. Write a minimal internal demo route `GET /shared/{uuid}` (`shared.show`, auth). It shows an Explore viewer plus a participant list, and exists so 48 can be verified alone. 49 and 50 build the real pages.
2. Write an opt-in Playwright `@realtime` test: the leader changes organ and highlight, and the follower matches within 1 s.
**Acceptance criteria:**
1. CI is green with the test skipped.
2. Run locally with Reverb, it passes, with the output in the PR.
**Commit:** `test(shared): two-client scene sync journey`

## Handover acceptance criteria

1. Every participant converges to the leader's scene. Late joiners and reconnects recover through the snapshot.
2. Camera traffic is ≤ 10 Hz, and no state echoes back.
3. All state is validated server-side, and nothing in it can carry answer keys.
4. With real time disabled, everything stays functional and the shared features report unavailable.
5. No new viewer methods; `types.ts` is unchanged by 48.

## Constraints

- No CRDTs or operational transforms. Single-leader authority is sufficient and auditable.
- Do not persist camera whispers.
- Do not render any member data beyond the `PresenceMember` fields.

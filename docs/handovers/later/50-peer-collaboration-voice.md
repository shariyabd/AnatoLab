# Handover 50 — Peer Collaboration & Voice

**PRD:** `AnatoLab_Final_PRD.md` §11 (multiple learners in one session, shared challenges, pointer and
annotation, voice communication) · **Stage:** S8 · **Mode:** Parallel with 41, 42, 43
**Branch:** `feat/f50-peer-collaboration-voice`
**Depends on:** 33 (missions v2), 48 (shared scene sync), and 49's annotation components (merged in S7) · **Consumed by:** —

> Read first: `docs/handovers/final-prd-program.md` (binding) · handover 48 (sessions, authority, `SceneState`)
> · handover 49 (reusable `Components/Live/Annotations/*`) · handover 47 (whispers, `FakeEcho`) · handover 44 privacy rules

## Objective

Let up to **6 students** explore together in a **peer session**:

- a shared scene, using 48's leader-passing;
- shared pointer and pins, reusing 49's components;
- **co-op challenges**, where a group solves one mission together;
- optional **voice chat** over WebRTC.

Peer sessions for minors are classroom-scoped. Voice is off by default, needs explicit consent,
and is never recorded.

## Already exists — do not rebuild

- From 48: `shared_sessions` (with `kind = peer`, `max_participants` 6), `SharedSessionService`, `SharedSceneSync`,
  `useSharedScene` and `SharedSessionChannel`.
- From 49: `AnnotationLayer.vue`, `PointerCursor.vue` and `PinEditor.vue` (import as-is), and `AnnotationService` (reused
  through its API endpoints `api.v1.live.annotations.*`, which already authorize any session participant who has
  `canAnnotate`). **If** those endpoints authorize only classroom sessions, request the policy change from the
  orchestrator as a follow-up instead of editing 49's files.
- From F09 and 33: missions, `MissionService` (grading, `MissionType` trace_pathway, identify, function_match, connect) and `mission_attempts`.
- From 44: classrooms and members. From 47: `joinPresence`, whispers and `RealtimeStatus`.

## Out of scope

| Item | Owner |
|---|---|
| Teacher controls, live questions | 49 |
| Mission grading rules | 33 / `MissionService`. **Do not modify `MissionService` grading.** |
| Video, screen share, text chat | not in the PRD; excluded |

## Ownership (exclusive)

- Migrations `*_create_peer_collaboration_tables`
- `app/Models/{CoopRun,CoopRunStep,VoiceConsent,SessionReport}.php`, `app/Enums/{CoopRunStatus,ReportReason}.php`
- `app/Services/Peer/**` (`PeerSessionService`, `CoopMissionService`, `VoiceConsentService`, `SessionReportService`)
- `app/Events/Peer/**` (`CoopStepSolved`, `CoopRunCompleted`, `ParticipantRemoved`)
- `app/Http/Controllers/Web/PeerSessionController.php`, `app/Http/Controllers/Api/V1/Peer/**`,
  `app/Http/Requests/Peer/**`, `app/Http/Resources/Peer/**`
- `app/Providers/PeerCollaborationServiceProvider.php`, `routes/features/peer.php`
- `resources/js/Pages/Peer/**`, `resources/js/Components/Peer/**`
- `resources/js/voice/peer/**` (`PeerVoiceMesh.ts`, framework-free; `signalling.ts`; tests)
- `resources/js/composables/{usePeerSession,useCoopMission,usePeerVoice}.ts`, `resources/js/types/peer.ts`
- `lang/{en,bn}/ui/peer.json`

## Additive edits to foreign files

- `config/realtime.php` (47): add an `ice_servers` key read from `REALTIME_ICE_SERVERS` (JSON), defaulting to `[]`, plus `voice_enabled` (default false).
- `resources/js/Pages/Missions/Show.vue` (F09/33): one "Play with classmates" button, shown when real time is enabled.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\PeerCollaborationServiceProvider::class`
- `config/navigation.php`: `main` entry `peer` → `peer.index` (role student), shown only when real time is enabled. The nav
  supports a `visible` callable; if it does not, request a `feature` flag key.
- `.env.example`: `REALTIME_ICE_SERVERS=[]`, `REALTIME_VOICE_ENABLED=false`

## Contract published

**Peer session rules**

- Created through `PeerSessionService::create(User $u, Classroom $c)`, which wraps 48's `create(kind: peer, classroom: $c)`.
  - **Every** peer session belongs to a classroom the creator is a member of. A student under 18
    (`education_level` ≠ advanced) can only join peer sessions of their own classes.
  - Advanced learners can still only peer with classmates. No open public rooms exist.
  - Maximum 6 participants. Join is by 48's join code plus a classroom membership check.
- Leadership: the creator leads; leadership is passed with 48's `transferLeader`.
- A class teacher can see open peer sessions of their class and end them (moderation).

**Co-op challenges** (new class; `MissionService` is not modified)

- `coop_runs`: `id, shared_session_id, mission_id, status (CoopRunStatus: active|completed|abandoned), current_step,
  started_at, completed_at`.
- `coop_run_steps`: `id, coop_run_id, step_index, solved_by (user), outcome (MissionStepOutcome), solved_at`.
- `CoopMissionService`:
  - `start(User, SharedSession, Mission): CoopRun`
  - `submitStep(User, CoopRun, string $structureId, bool $hintUsed): CoopStepResult`, which validates by
    calling `MissionService`'s existing per-step validation **read-only**. If that method is not public, 50 adds
    a read-only adapter `CoopStepGrader` that applies the **same** `missions.configuration` rules, and a parity
    test asserts both give identical outcomes for every step of every seeded mission.
  - `complete(CoopRun): void`, which writes one `mission_attempts` row per participant with the shared score, so mastery and XP work.
- Broadcast `Peer.CoopStepSolved {runId, stepIndex, solvedBy:{id,name}, outcome, nextPrompt}`. There is no target or answer
  data before a step is solved (invariant 4). `Peer.CoopRunCompleted {runId, score}`.

**Voice (WebRTC audio mesh)**

- The mesh holds at most 6 peers, which means ≤ 15 connections and is acceptable for audio only.
- Signalling runs over presence whispers: `rtc-offer`, `rtc-answer` and `rtc-ice`, each `{to, from, payload}`. Clients ignore whispers not addressed to them.
- `getUserMedia({audio:{echoCancellation:true, noiseSuppression:true}})`, audio only.
- **No recording, no server relay of media, no storage.**
- ICE servers come from `config('realtime.ice_servers')`. **TURN is required for real school networks**
  (symmetric NAT and firewalls block peer-to-peer). Document running coturn (or an equivalent) with time-limited credentials.
  Without TURN, voice falls back to a "voice unavailable on this network" state.
- Consent:
  - `voice_consents`: `id, user_id, shared_session_id, granted_at, revoked_at`. Consent is given per session, never remembered globally.
  - Voice is **off by default**, and globally gated by `REALTIME_VOICE_ENABLED`. A class teacher can disable voice for the class
    (`classrooms.settings.peer_voice`, an additive json key read here; if no `settings` column exists, use a `classroom_peer_settings` table owned by 50).
- Controls: self-mute, mute a peer locally, leave, and **report**.
  - `session_reports`: `id, shared_session_id, reporter_id, reported_user_id, reason (ReportReason: inappropriate_language|harassment|other), note, created_at`.
  - A report notifies the class teacher (an in-app notification row) and immediately mutes the reported peer for the reporter.
- `PeerVoiceMesh` (framework-free):
  - `join(localStream, signalling)`, `leave()`, `mute(bool)`, `mutePeer(id, bool)`
  - `on('peer:joined'|'peer:left'|'peer:speaking'|'error', fn)`
  - The speaking indicator comes from an AnalyserNode level per stream.

**HTTP** (auth; every route 404 when real time is disabled; voice routes 404 when voice is disabled)

| Method | Path | Name |
|---|---|---|
| GET | `/peer` | `peer.index` (open peer sessions in my classes, create button) |
| GET | `/peer/{session:uuid}` | `peer.show` |
| POST | `/api/v1/peer/sessions` | `api.v1.peer.sessions.store` `{classroom_uuid}` |
| POST | `/api/v1/peer/{session:uuid}/coop` | `api.v1.peer.coop.start` `{mission_slug}` |
| POST | `/api/v1/peer/coop/{run}/steps` | `api.v1.peer.coop.step` `{structure_id, hint_used}` → `{outcome, solved:bool}` |
| POST/DELETE | `/api/v1/peer/{session:uuid}/voice-consent` | `api.v1.peer.voice-consent.*` |
| POST | `/api/v1/peer/{session:uuid}/reports` | `api.v1.peer.reports.store` |
| POST | `/api/v1/peer/{session:uuid}/participants/{user}/remove` | `api.v1.peer.remove` (teacher of the class) |

## Phases

### Phase 1 — Contract: schema, events and types
**Tasks:**
1. Write the migrations, models, enums, event classes and `types/peer.ts`.
2. Add the `config/realtime.php` keys.
**Acceptance criteria:**
1. The migrations pass.
2. The event payload key tests pass, with no `target`/`correct*` keys in `CoopStepSolved`.
**Commit:** `feat(peer): peer collaboration contract`

### Phase 2 — Peer sessions and moderation
**Tasks:**
1. Write `PeerSessionService` (classroom scoping and the minors rule), the teacher end and remove actions, `SessionReportService` and the notification to the teacher.
2. Write `Pages/Peer/Index.vue` and `Show.vue`: the shared viewer through `useSharedScene`, the roster, leader handover, and 49's `AnnotationLayer` and `PointerCursor` imported unchanged.
**Acceptance criteria:**
1. A non-classmate gets 403.
2. The 7th participant gets 409.
3. The teacher can end a session or remove a participant.
4. A report creates a row and a teacher notification.
**Tests:** a Pest policy matrix; Vitest for the page with `FakeEcho`.
**Commit:** `feat(peer): classroom-scoped peer sessions with moderation`

### Phase 3 — Co-op challenges
**Tasks:**
1. Write `CoopMissionService`, plus `CoopStepGrader` if it is needed, with the parity test.
2. Write `useCoopMission.ts` and `Components/Peer/CoopMissionPanel.vue` (shared step trail, who solved each step).
3. Write the per-participant `mission_attempts` on completion.
4. Add the "Play with classmates" button.
**Acceptance criteria:**
1. The parity test is green for every seeded mission.
2. No step target reaches the client before it is solved.
3. Completion writes one attempt per participant.
4. `MissionService` is unchanged (diff check).
**Commit:** `feat(peer): co-op mission challenges`

### Phase 4 — Voice mesh (behind consent and flags)
**Tasks:**
1. Write `PeerVoiceMesh.ts` and `signalling.ts` (addressed whispers, glare handling with polite/impolite roles by user id).
2. Write `usePeerVoice.ts`.
3. Write `VoicePanel.vue` (consent dialog, mic level, speaking indicators, mute, leave, report).
4. Write `VoiceConsentService`.
**Acceptance criteria:**
1. Without consent, `getUserMedia` is never called.
2. With voice disabled (globally or by the class), no voice UI is rendered.
3. Leave stops every track.
4. Nothing is recorded: no `MediaRecorder` usage (a grep test).
**Tests:** Vitest with mocked `RTCPeerConnection` and `getUserMedia` (offer and answer exchange, glare, peer leave cleanup).
**Commit:** `feat(peer): consent-gated webrtc voice mesh`

### Phase 5 — Ops, safety notes and e2e
**Tasks:**
1. Add a "Peer voice" section to `docs/realtime-ops.md` (47) as an additive section. It covers TURN deployment, credential rotation, and the bandwidth estimate (~50 kbps per peer stream).
2. Write an opt-in Playwright `@realtime` test with two students in one peer session: the leader passes, a pin is shared, a co-op step is solved. Voice is tested with Chromium fake media flags (`--use-fake-device-for-media-stream`).
**Acceptance criteria:**
1. The e2e test passes locally with Reverb, with output in the PR.
2. CI is green with it skipped.
**Commit:** `test(peer): peer collaboration journey and voice ops notes`

## Handover acceptance criteria

1. Peer sessions are classroom-scoped and capped at 6, and the class teacher can moderate them.
2. Co-op missions grade exactly like solo missions (parity test) without modifying `MissionService`.
3. 49's annotation components are reused unmodified.
4. Voice is off by default, consent-gated per session, never recorded, and degrades cleanly without TURN.
5. Real time disabled means peer features are absent and nothing errors.

## Constraints

- Audio only. No video, screen share or free-text chat. Text chat would need a moderation pipeline the PRD does not scope.
- No media through the app server. No third-party voice SaaS.
- Do not edit `docs/realtime-ops.md` beyond appending the peer voice section. The file belongs to 47; the append is listed here as an additive edit.

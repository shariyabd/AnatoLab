# Handover 47 — Real-Time Foundation

**PRD:** `AnatoLab_Final_PRD.md` §10 (live classroom), §11 (collaborative anatomy), as infrastructure
**Stage:** S2 · **Mode:** Parallel with 22, 24, 25 · **Branch:** `feat/f47-realtime-foundation`
**Depends on:** — · **Consumed by:** 48, 49, 50

> Read first: `docs/handovers/final-prd-program.md` (binding) · `docs/architecture.md` §2 (stack) ·
> README "Known issues" (local Redis note)

## Objective

Add broadcasting to the platform:

- Laravel Reverb as the WebSocket server
- Laravel Echo on the client
- one presence-channel authorization pattern that later handovers copy

The app must work **fully with real time turned off** (`REALTIME_ENABLED=false`, the
default locally and in CI). Every real-time feature degrades to "not available" with no
errors.

## Already exists — do not rebuild

Nothing for real time. There is no `config/broadcasting.php`, no `routes/channels.php` and
no Reverb, Pusher or Echo dependency. The queue and Redis are configured, and Horizon is used
in production.

## Out of scope

| Item | Owner |
|---|---|
| Shared scene state and sessions | 48 |
| Classroom live features | 49 |
| Peer sessions and WebRTC voice | 50 |

## Ownership (exclusive)

- `config/broadcasting.php`, `config/reverb.php`, `config/realtime.php` (with `enabled`; 50 later adds
  `ice_servers` under its own key **by an additive edit listed in 50**)
- `routes/channels.php`
- `app/Providers/RealtimeServiceProvider.php`, `app/Services/Realtime/**`
  (`RealtimeStatus`, `PresenceMember` DTO, `ChannelAuthorizer` base)
- `app/Broadcasting/**` (the channel classes base, and the `PingChannel` used for diagnostics)
- `app/Events/Realtime/RealtimePing.php`
- `app/Http/Controllers/Api/V1/RealtimeStatusController.php`, `routes/features/realtime.php`
- `resources/js/realtime/**` (`echo.ts`, `presence.ts`, `types.ts`, `useRealtime.ts`, tests)
- `tests/Support/Realtime/**` (fakes and helpers)
- `docs/realtime-ops.md` (the ops notes this handover produces)

## Additive edits to foreign files

- `app/Http/Middleware/HandleInertiaRequests.php`: share `realtime: {enabled, host, port, scheme, key}`
  only when enabled; otherwise `realtime: {enabled:false}`. This is an additive key.

## Registry lines to request (orchestrator only)

- `composer.json`: `composer require laravel/reverb:^1.0`. Run `php artisan reverb:install --no-interaction`
  **only to generate config**; 47 then owns and reviews the generated files.
- `package.json`: `npm install laravel-echo@^2 pusher-js@^8`
- `bootstrap/providers.php`: `App\Providers\RealtimeServiceProvider::class`
- `bootstrap/app.php`: `->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web','auth']])`
- `.env.example`: `REALTIME_ENABLED=false`, `BROADCAST_CONNECTION=log`, `REVERB_APP_ID=`, `REVERB_APP_KEY=`,
  `REVERB_APP_SECRET=`, `REVERB_HOST=localhost`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`,
  `VITE_REVERB_*` mirrors
- `composer.json` scripts `dev`: add `"php artisan reverb:start"` to the concurrently list, named `reverb`
  and guarded by the env, as `[ \"$REALTIME_ENABLED\" = true ] && php artisan reverb:start || true`.

## Contract published

**Config:** `config('realtime.enabled')` is a bool from `REALTIME_ENABLED`. When it is false, `BROADCAST_CONNECTION=log`.

**`RealtimeStatus::enabled(): bool`.** This is the single check every later handover uses.

**Channel naming (binding):**

| Kind | Pattern | Use |
|---|---|---|
| private | `user.{id}` | Per-user notifications (reserved) |
| presence | `shared-session.{uuid}` | 48 / 49 / 50 |
| private | `classroom.{uuid}` | 49 class broadcasts |

**Presence authorization pattern** (every presence channel extends it):

```php
abstract class ChannelAuthorizer {
    abstract protected function allows(User $user, string $id): bool;
    public function join(User $user, string $id): array|false   // returns PresenceMember::toArray() or false
}
// PresenceMember {id:int, name:string (display name only), role:'leader'|'participant'|'teacher'}
```

The member payload never includes an email (handover 44 privacy rules).

**Event conventions:**

- Server events implement `ShouldBroadcast`, are queued and are named `<Domain>.<Verb>` through `broadcastAs()`.
- The payload is camelCase.
- High-frequency state (pointer, camera) uses **client whispers**, never server events.
- An event must not exceed 8 KB.

**Client (`resources/js/realtime`):**

```ts
export function getEcho(): Echo | null            // lazy: null when realtime disabled or unreachable; never throws
export function joinPresence<TMember>(channel: string, h: PresenceHandlers<TMember>): PresenceHandle | null
// PresenceHandlers {here(members), joining(m), leaving(m), error(e)}; PresenceHandle {whisper(event, payload), listenForWhisper(event, fn), listen(event, fn), leave()}
export function useRealtime(): { enabled: Ref<boolean>; connected: Ref<boolean>; state: Ref<'disabled'|'connecting'|'connected'|'unavailable'> }
```

Echo and pusher-js are **dynamically imported** inside `getEcho()`, so they stay out of the main bundle.

**HTTP:** `GET /api/v1/realtime/status` (`api.v1.realtime.status`, auth) returns `{enabled, connected:null}`. It is used by the
pages of 48, 49 and 50 to show a "live features unavailable" state.

## Phases

### Phase 1 — Config, provider and feature flag
**Tasks:**
1. The orchestrator installs the dependencies.
2. Review the generated `config/reverb.php` and `config/broadcasting.php`.
3. Write `config/realtime.php` and `RealtimeServiceProvider` (binds `RealtimeStatus`, registers channels only when enabled).
4. Write the `.env.example` lines request.
**Acceptance criteria:**
1. With `REALTIME_ENABLED=false`, the app boots, `/verify` is green, and no outbound socket connection is attempted.
2. `php artisan route:list` is unchanged except the status route.
**Tests:** Pest — `RealtimeStatus` false by default; broadcasting a test event with the log driver does not throw.
**Commit:** `feat(realtime): reverb configuration behind a feature flag`

### Phase 2 — Channels and the presence authorization pattern
**Tasks:**
1. Write `routes/channels.php` with `user.{id}` and the diagnostic presence channel `realtime-ping`.
2. Write the `ChannelAuthorizer` base, the `PresenceMember` DTO and `RealtimePing`.
**Acceptance criteria:**
1. An unauthenticated channel auth gets 403.
2. The presence member payload has exactly `{id,name,role}`.
3. A user cannot auth another user's private channel.
**Tests:** Pest — channel auth through `Broadcast::auth` test helpers; a payload key assertion.
**Commit:** `feat(realtime): channel authorization pattern`

### Phase 3 — Client library
**Tasks:**
1. Write `echo.ts` (lazy dynamic import, reads the shared `realtime` prop, exponential reconnect capped at 30 s) and `presence.ts` (handles wrap whisper, listen and leave).
2. Write `useRealtime.ts`.
3. Write `types.ts`.
**Acceptance criteria:**
1. When disabled, `getEcho()` returns `null` and imports nothing (a Vitest test asserts the dynamic import was not called).
2. The connection state transitions are correct under a mocked pusher connector.
**Tests:** Vitest with a mocked `laravel-echo`.
**Commit:** `feat(realtime): echo client and presence helpers`

### Phase 4 — Test fakes and status endpoint
**Tasks:**
1. Write `tests/Support/Realtime/FakeEcho.ts` (an in-memory presence and whisper bus, so the Vitest suites of 48, 49 and 50 run without a server) and the PHP helper `AssertsBroadcasts` (a wrapper over `Event::fake` and `Broadcast` assertions).
2. Write `RealtimeStatusController`.
**Acceptance criteria:**
1. `FakeEcho` delivers whispers to other members but not to the sender.
2. `here`, `joining` and `leaving` fire in order.
**Commit:** `test(realtime): fake echo bus and broadcast assertions`

### Phase 5 — Ops notes and smoke e2e
**Tasks:**
1. Write `docs/realtime-ops.md`. It covers:
   - running `reverb:start` locally;
   - production behind a TLS reverse proxy (wss), supervisor or Horizon for the queue, and horizontal scaling through Reverb's Redis scaling;
   - origin restrictions (`allowed_origins`) and rate limits;
   - the env matrix.
2. Write an opt-in Playwright smoke test (`@realtime` tag, skipped unless `REALTIME_ENABLED=true`): two browser contexts join `realtime-ping` and see each other.
**Acceptance criteria:**
1. CI stays green with the test skipped.
2. Run locally with Reverb, the test passes, and the output is recorded in the PR.
**Commit:** `docs(realtime): operations notes and opt-in smoke test`

## Handover acceptance criteria

1. Turned off is the default, and everything works when it is off.
2. One authorization pattern and one channel naming scheme, documented and tested.
3. The Echo bundle loads only when the flag is enabled.
4. Presence payloads carry no contact data.
5. The orchestrator-only files are changed only through requested lines.

## Constraints

- No third-party hosted socket service (Pusher Channels SaaS); Reverb only. This avoids sending
  minors' presence data to an external processor.
- No business events in this handover. It ships only the pattern and diagnostics.

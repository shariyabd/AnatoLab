# Final PRD handovers: execution order and prompts

The plan, contracts and file ownership for these handovers are in
[`final-prd-program.md`](final-prd-program.md).

**Status (2026-12-10):** stages 1, 3, 4 and 5 are complete. In stage 2, handovers 22 and 24 are
complete; 25 and 47 are assigned to a teammate and still open. PRD 5.1–5.5 are done:
23 (5.1 voice), 30 (5.4 show-me) and 31 (5.5 guided tours) were stages 3–5. The
other handovers are parked in [`later/`](later/) as stages 6–11. The order is program doc §7.1.
Handovers marked **\*** have no file yet; the program doc already covers their scope.

## Progress

| Stage | Handover | Status | Commit |
|---|---|---|---|
| prep | 19 pre-allocated `LearningEventType` cases (program doc §5) | ✅ Done | `4a236fa` |
| 1 | 20 — Anatomy knowledge graph | ✅ Done | `a890c0a` |
| 1 | 21 — AI → 3D command bridge | ✅ Done | `a122329` |
| 1 | 36 — Health knowledge foundation | ✅ Done (content needs a human, see below) | `570cf71` |
| 1 | 44 — Teacher classrooms | ✅ Done | `688d22d` |
| 2 | 22 — Point-and-ask | ✅ Done | `1010781` |
| 2 | 24 — Learning modes | ✅ Done | `73d68fe` |
| 2 | 25 — Misconception engine | ⏳ Open (teammate) | — |
| 2 | 47 — Realtime foundation | ⏳ Open (teammate) | — |
| 3 | 23 — Voice tutor (PRD 5.1) | ✅ Done | `384a47c` |
| 4 | 30 — Show-me mode (PRD 5.4) | ✅ Done | `574b0d3` |
| 5 | 31 — Guided tours (PRD 5.5) | ✅ Done | `9c137db` |

PRD 5.2 (AI ↔ 3D sync) is handover 21, and PRD 5.3 (Point-and-Ask) is handover 22. Both are done.

**Verification at `9c137db`** (stages 1–5):

| Check | Result |
|---|---|
| Pest, full suite | 2,116 passed, 1 todo. The one failure (`DesignTokensPageTest`, missing `voiceProvider`) was fixed and re-run green. |
| PHPStan | 0 errors |
| Pint | passed |
| vue-tsc | passed |
| Vitest | 1,683 passed. 2 failures in `Pages/Exams` (`Result.test.ts`, `Take.test.ts`) were already failing before stage 1. |

The Playwright specs were written but have not been run. They need a seeded database and a running server.

### Open follow-ups from completed handovers

- **36:**
  - Write the heart and lungs health statements and red flags. The data files carry WHO sources and topic skeletons, but no statement text.
  - Approve them in `/admin/health/statements`.
  - Confirm WHO's reuse terms.
  - Verify and fill the emergency numbers in `config/health.php`.
- **20:** editing an organ, structure or relation does not flush the graph cache, so it can be stale for up to 1 hour. Of the heart valves, only the mitral valve is a structure; the tricuspid, pulmonary and aortic valves appear only as edge labels.
- **22:** `keep_healthy` uses the organ story's general guidance, labelled as not yet reviewed, until health statements are approved. `Lessons/Show.vue` has no tutor panel.
- **24:** `/settings/learning` is not linked from the user menu yet.
- **44:** the `teach` nav entry is in the `main` group, because `AppLayout` renders only the `main` and `admin` groups.
- **23:** the five voice Contracts in `app/Contracts/` need approval. In hands-free mode on loudspeakers, the tutor's own voice can trigger barge-in.
- **31:** the blood-flow stop's intro sentence (EN and BN) was written by the agent and needs review. The health-concepts stop is skipped until health statements are approved.

---

## Execution order

**Active**

1. ✅ `20-anatomy-knowledge-graph.md`, `21-ai-3d-command-bridge.md`, `36-health-knowledge-foundation.md`, `44-teacher-classrooms.md` — Parallel (all done)
2. `22-point-and-ask.md` ✅, `24-learning-modes.md` ✅, `25-misconception-engine.md` ⏳, `47-realtime-foundation.md` ⏳ — Parallel
3. ✅ `23-voice-tutor.md` — Solo (may run alongside 25 and 47, since they share no file)
4. ✅ `30-show-me-mode.md` — Solo (after 23; both edit `TutorPanel.vue`)
5. ✅ `31-guided-tours.md` — Solo (after 30; reuses its player and overlay)

**Parked**

6. `26-adaptive-learner-profile.md`, `37-health-ai-safety-trusted-rag.md`, `45-assignments-class-quizzes.md` — Parallel
7. `27-socratic-tutoring.md`, `28-predict-reveal-explain.md`\*, `38-organ-health-hub.md`, `48-shared-scene-sync.md` — Parallel
8. `29-teach-back.md`\*, `39-disease-awareness-get-help.md`, `46-teacher-dashboard.md` — Parallel
9. `32-story-mode.md`\*, `33-missions-v2.md`\*, `40-system-health-maps.md` — Parallel
10. `34-escape-room.md`\*, `35-compare-structures.md`\*, `49-live-classroom.md` — Parallel
11. `41-my-body-a-z.md`, `42-advanced-assessment.md`, `43-gamification-v2.md`, `50-peer-collaboration-voice.md` — Parallel

### Between stages (you, as the orchestrator)

1. Merge every branch in the stage.
2. Apply the registry lines each handover reported, in the orchestrator-only files:
   - `DatabaseSeeder`
   - `bootstrap/providers.php`
   - `config/navigation.php`
   - `package.json` and `composer.json`
3. Run `/verify`. The stage is done only when it is green.
4. ✅ **Before stage 1 only:** add the 19 `LearningEventType` cases listed in program doc §5 (done in `4a236fa`).
5. **Before un-parking a stage:**
   1. Move its files out of `later/`.
   2. Re-check each file's "Already exists" section against the code as it stands then.
   3. Write any \* handover file first; its scope is already in the program doc (§4.8–§4.9).

---

## Prompts — active handovers

Each prompt is complete on its own. Run **one handover per new session**: paste its prompt
and nothing else. Handovers in the same stage can run at the same time in separate sessions.
Start stage 2 only after stage 1 is merged and `/verify` is green.

The prompts for completed handovers are kept for reference. Still to run: **25** and **47** (teammate).

### Stage 1

**20 — Anatomy knowledge graph** — ✅ done (`a890c0a`)
```
Execute the handover docs/handovers/20-anatomy-knowledge-graph.md in this session, on a new branch feat/f20-anatomy-knowledge-graph created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.1, §6, §8), then the handover in full.
2. No dependencies. This runs in parallel with handovers 21, 36 and 44.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint and PHPStan on the files it touched, show me the real output, and stop for my review before the next phase.
5. Add relation types append-only and keep every existing relation working. Use the HasTranslations trait for all new text.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**21 — AI → 3D command bridge** — ✅ done (`a122329`)
```
Execute the handover docs/handovers/21-ai-3d-command-bridge.md in this session, on a new branch feat/f21-ai-3d-command-bridge created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.2, §6, §8.1), then the handover in full.
2. No dependencies. This runs in parallel with handovers 20, 36 and 44, so handover 20's graph does not exist yet: bind PathwayResolver to NullPathwayResolver.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Change types.ts additively only. The LLM never drives Three.js directly: every action goes through the closed vocabulary, TutorActionValidator and ViewerCommandRunner. With AI_PROVIDER=null the offline path must still emit actions.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**36 — Health knowledge foundation** — ✅ done (`570cf71`)
```
Execute the handover docs/handovers/36-health-knowledge-foundation.md in this session, on a new branch feat/f36-health-knowledge-foundation created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2 (especially rule 8), §4.10, §8), then the handover in full.
2. No dependencies. This runs in parallel with handovers 20, 21 and 44.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint and PHPStan on the files it touched, show me the real output, and stop for my review before the next phase.
5. Never write health claims yourself and never set review_status=approved. Approval is a human action. The heart and lungs pilot data is a sourced scaffold left as draft. Emergency numbers stay unverified until I verify them.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**44 — Teacher classrooms** — ✅ done (`688d22d`)
```
Execute the handover docs/handovers/44-teacher-classrooms.md in this session, on a new branch feat/f44-teacher-classrooms created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.11, §8), then the handover in full.
2. No dependencies. This runs in parallel with handovers 20, 21 and 36.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Only an admin can promote a user to teacher. Teachers see only their enrolled students' data. Register the teacher middleware alias in your own service provider, not bootstrap/app.php.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

### Stage 2

**22 — Point-and-ask** — ✅ done (`1010781`)
```
Execute the handover docs/handovers/22-point-and-ask.md in this session, on a new branch feat/f22-point-and-ask created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.3, §6, §8.1), then the handover in full.
2. Confirm handovers 20 and 21 are merged into main. If either is not, stop and tell me.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Leave the frozen LearningContext unchanged; pass extra context through PointContext. Bind GraphPathwayResolver, implement the onRelate hook, and fix the lesson-context SEAM. Answer keep_healthy only from approved health statements.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**24 — Learning modes** — ✅ done (`73d68fe`)
```
Execute the handover docs/handovers/24-learning-modes.md in this session, on a new branch feat/f24-learning-modes created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.5, §6, §8), then the handover in full.
2. Confirm handover 21 (the prompt-fragment registry) is merged into main. If it is not, stop and tell me.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Add prompt text only through a PromptFragment; never edit PromptBuilder.php. Handover 47 also edits HandleInertiaRequests.php, so keep your change there to one separate shared-prop line.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**25 — Misconception engine** — ⏳ open
```
Execute the handover docs/handovers/25-misconception-engine.md in this session, on a new branch feat/f25-misconception-engine created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.6, §8.1), then the handover in full.
2. No unmerged dependencies. Stage 1, 22 and 24 are already on main (up to commit 73d68fe), so pull main first. This runs in parallel with handover 47.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint and PHPStan on the files it touched, show me the real output, and stop for my review before the next phase.
5. Detect misconceptions through your own Attempt observer; never edit AttemptObserver. MisconceptionRecommendationSource stays a plain class, because handover 26 wires it up later. No answer key or misconception mapping ever reaches the client.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

**47 — Realtime foundation** — ⏳ open
```
Execute the handover docs/handovers/47-realtime-foundation.md in this session, on a new branch feat/f47-realtime-foundation created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.11, §8.3), then the handover in full.
2. No unmerged dependencies. Stage 1, 22 and 24 are already on main (up to commit 73d68fe), so pull main first. This runs in parallel with handover 25.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Do not run composer require or npm install. List the packages, the bootstrap/app.php withBroadcasting change and the composer dev line for me to apply. The app must work fully with REALTIME_ENABLED=false. HandleInertiaRequests.php already has handover 24's learningMode line: add your shared prop as one separate line below it, and add the same prop name to the $shared list in tests/Feature/Design/DesignTokensPageTest.php.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

### Stage 3

**23 — Voice tutor (PRD 5.1)** — ✅ done (`384a47c`)
```
Execute the handover docs/handovers/23-voice-tutor.md in this session, on a new branch feat/f23-voice-tutor created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.4, §6, §7.1, §8), then the handover in full.
2. Confirm handovers 21 and 22 are merged into main. If either is not, stop and tell me. Handovers 25 and 47 may be running at the same time; they share no file with this one.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. The new app/Contracts voice interfaces are approval-gated: show them to me and wait for my approval before building on them. Browser Web Speech stays the default, with no paid provider and no new npm or composer package. Keep every existing useVoice export and TutorPanel behaviour (21's action chip, 22's point-ask props) working. Voice turns send the same context as typed questions.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

### Stage 4

**30 — Show-me mode (PRD 5.4)** — ✅ done (`574b0d3`)
```
Execute the handover docs/handovers/30-show-me-mode.md in this session, on a new branch feat/f30-show-me-mode created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.2, §4.9, §6, §7.1, §8), then the handover in full.
2. Confirm handovers 20, 21, 22 and 23 are merged into main. If any is not, stop and tell me.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Demonstrations are deterministic and built from published pathways in the knowledge graph. The LLM may only choose which pathway matches the request, and offline matching must work with AI_PROVIDER=null. Every action goes through TutorActionValidator and ViewerCommandRunner. Handover 28 is not built, so a predict step plays as a reflective pause. resources/js/anatomy stays framework-free.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

### Stage 5

**31 — Guided tours (PRD 5.5)** — ✅ done (`9c137db`)
```
Execute the handover docs/handovers/31-guided-tours.md in this session, on a new branch feat/f31-guided-tours created from main.

1. Read CLAUDE.md, then docs/handovers/final-prd-program.md (§2, §4.9, §6, §7.1, §8), then the handover in full.
2. Confirm handovers 20, 21, 22 and 30 are merged into main. If any is not, stop and tell me. Handover 26 is not needed.
3. Check the handover's "Already exists" section against the current code. If anything has drifted, report it and stop before writing code.
4. Work through the phases in order, one sub-agent per phase. After each phase, run that phase's listed tests plus Pint, PHPStan and vue-tsc on the files it touched, show me the real output, and stop for my review before the next phase.
5. Reuse 30's DemonstrationPlayer, overlay and composable without editing them. No answer key reaches the client in the closing assessment. The health-concepts stop shows only approved health statements and is skipped when none exist; never write health claims.
6. Touch only the files this handover owns, plus its listed additive edits. Never edit orchestrator-only files (DatabaseSeeder, bootstrap/providers.php, config/navigation.php, routes/web.php, routes/api.php, package.json, composer.json, .env, LearningEventType); list the exact lines you need instead.
7. Do not commit or push.

When the last phase is done, report: each phase's result, the tests run with their output, the registry lines I need to add, and any known gaps.
```

Prompts for parked handovers are written when their stage is activated.

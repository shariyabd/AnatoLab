# Feature status by document

Which `.md` files record **completed** features and which hold **planned or proposed** features.
Status comes from merge commits in `git log`, the `delivered/` records, and checks that the
code exists. Checked on 2026-12-09 at commit `1b93485`.

=====================================================================
## PART 1 — COMPLETED FEATURES (built and merged)
=====================================================================

### 1.1 Delivery records: what each lane actually built

| File | Feature | Evidence |
|---|---|---|
| `docs/handovers/delivered/README.md` | Index of delivered lanes 01–14 and their merge order | — |
| `docs/handovers/delivered/02-asset-pipeline-licence.md` | F02 Asset pipeline and licence register | `merge(f02)` |
| `docs/handovers/delivered/03-anatomy-domain-api.md` | F03 Anatomy domain and API | `merge(f03)` |
| `docs/handovers/delivered/04-viewer-core-library.md` | F04 Viewer core library | `merge(f04)` |
| `docs/handovers/delivered/05-explore-experience.md` | F05 Explore experience | `merge(f05)` |
| `docs/handovers/delivered/06-lessons.md` | F06 Lessons | `merge(f06)` |
| `docs/handovers/delivered/07-assessment-engine.md` | F07 Assessment engine | `merge(f07)` |
| `docs/handovers/delivered/08-ai-tutor-core.md` | F08 AI tutor core | `merge(f08)` |
| `docs/handovers/delivered/09-missions.md` | F09 Missions | `merge(f09)` |
| `docs/handovers/delivered/10-progress-mastery.md` | F10 Progress and mastery | `merge(f10)` |
| `docs/handovers/delivered/11-rag-knowledge-base.md` | F11 RAG and knowledge base | `merge(f11)` |
| `docs/handovers/delivered/12-simulations.md` | F12 Simulations | `merge(f12)` |
| `docs/handovers/delivered/13-admin-content.md` | F13 Admin and content | `merge(f13)` |
| `docs/handovers/delivered/14-demo-polish.md` | F14 Demo journey and polish | `merge(f14)` |
| `docs/handovers/18-wave1-contracts.md` | H18 Wave 1: UI kit, viewer additions, atlas library, organ editorial, thumbnails, question/lesson banks | Delivered contracts and known gaps per lane |
| `docs/handovers/19-waveA-contracts.md` | H19 Wave A: i18n foundation, living-body library, pathology library, BodyParts3D pipeline and mapping, content schema | Delivered contracts per lane |
| `docs/handovers/19-waveB-contracts.md` | H19 Wave B: system content lanes (EN+BN), translations, Bangla tutor, Atlas v2, Explore health view, Living Body page | Delivered contracts per lane |

### 1.2 Contracts published by finished lanes (still read by later lanes)

| File | What it records |
|---|---|
| `docs/handovers/04-viewer-interface.md` | The viewer API that F05, F07, F09, F12 and F13 use |
| `docs/handovers/08-retrieval-seam.md` | Where F11 plugged retrieval into the tutor |
| `docs/handovers/parallel-execution-plan.md` | The merge order that was carried out (`02→03→04→05→08→06→07→11→09→10→12→13→14`) |

### 1.3 Contracts with no delivery doc but merged in git

| File | Feature | Evidence |
|---|---|---|
| `docs/handovers/01-platform-foundation.md` | F01 Platform foundation | `merge(f01)` (no delivery doc was written) |
| `docs/handovers/15-Atelier-Visual-Language.md` | F15 Atelier visual language | `merge(f15a)`, `merge(f15b)` |
| `docs/handovers/16-full-body-coverage.md` | F16 Full body coverage (taxonomy seed, coming-soon rows) | `merge(f16)` |
| `docs/handovers/17-per-stucture-anotony.md` | F17 Per-structure anatomy: mesh identity, picking, hover, real isolate/layers | `merge(f17a)`, `merge(f17c)`, `merge(f11+f17)` |

### 1.4 Documents with an explicit "already implemented" section

| File | Section |
|---|---|
| `AnatoLab_Final_PRD.md` | **§4 "Existing / Already Implemented Features"** (4.1–4.10: platform, viewer, anatomy domain, explore, learning, assessment, AI, simulation, progress, asset pipeline) |
| `abstract.md` | §"Current Implementation Status → Completed Components". ⚠ **Out of date:** it lists Assessment, AI Tutor, Progress and Admin as in progress, and RAG, Simulations and Demo Polish as planned. Git shows all of them merged (F07–F14). |
| `README.md` | Setup, registries and known issues for the working app |

=====================================================================
## PART 2 — PARTLY COMPLETE (some waves delivered, the rest unrecorded)
=====================================================================

| File | Done | Not confirmed |
|---|---|---|
| `docs/handovers/18-showcase-program.md` | Wave 1 (see `18-wave1-contracts.md`). Wave 2 code exists: `Pages/Exams`, `Pages/Certificates`, `Pages/Review` (flashcards), `Pages/Atlas.vue`, `Components/Coach`, `useVoice`, `useProctoring`, routes `exams.php` / `flashcards.php` / `atlas.php` / `search.php` (commit `1b93485`) | Wave 3 (route-by-route Playwright verification, review, final gates). No delivery record exists. |
| `docs/handovers/19-complete-body-program.md` | Waves A and B (see the two delivered-contract files) | Wave C (converting UI strings to i18n, integration, QA route groups, journey, final gates). `lang/bn` and QA scripts landed in `1b93485`, but no Wave C delivery record exists. |
| `docs/licence-log.md` | Licence investigation and source re-audit are recorded | **Status: OPEN, blocking public deployment.** The nine upstream Tripo GLBs remain `BLOCKED` / `pending-licence`. |

=====================================================================
## PART 3 — PLANNED / PROPOSED FEATURES (not built yet)
=====================================================================

### 3.1 `AnatoLab_Final_PRD.md`: the main source of proposed features

§5–§16 and the phased roadmap in §18. A name search of `app/` and `resources/js/` found **no
matching code** for most of these:

- **§5 New features:** 5.2 AI ↔ real-time 3D sync · 5.3 Point-and-Ask · 5.4 "Show Me" mode ·
  5.5 AI guided tours · 5.6 Socratic questioning · 5.7 Predict → Reveal → Explain ·
  5.8 Teach-back · 5.9 Misconception detection · 5.10 Adaptive learning ·
  5.11 Age modes (Kids / Student / Advanced) · 5.12 Story mode ("Journey of a Red Blood Cell") ·
  5.14 Anatomy escape room · 5.15 Compare structures · 5.16 Body relationship graph
- **§6 Health knowledge layer:** organ health hubs, "Keep it healthy", nutrition, "What should I
  avoid?", disease awareness, "When should I get help?", system health maps, "My Body A–Z"
- **§7–§9:** health knowledge data architecture, trusted health RAG, AI safety rules
- **§10 Teacher / classroom** · **§11 Collaborative anatomy** · **§12 Advanced assessment** ·
  **§14 Personal learning profile** · **§16 AI + 3D command architecture**
- **§18 Roadmap:** Phase 2 Signature experience → Phase 3 Intelligent learning → Phase 4 Fun learning →
  Phase 5 Body literacy → Phase 6 Classroom

Already partly built, so these overlap with completed work:
- 5.1 Voice tutor: `useVoice.ts` (push-to-talk and read-aloud, H18/H19)
- 5.13 Missions: F09
- §13 Gamification: F10
- Parts of §6: the health/conditions view (H19 `B-EXPLORE-HEALTH`), body stories (H19 C4) and pathology presets

### 3.2 `PRD.md`: the original competition PRD

- §1–§33 and §36–§45 specify the **MVP**, which F01–F14 have built.
- **§34 Phase 2 (planned):** voice tutor\*, more simulations, AI-generated questions\*,
  teacher dashboard, class management, advanced personalisation, more organs\*, better analytics.
- **§35 Phase 3 (proposed):** AR, VR, multiplayer classroom, mobile app, teacher live sessions,
  curriculum integrations, institution deployment.

\* Partly done since: voice (H18), AI practice (`AiPracticeController`), more organs (H16/H19).

### 3.3 `docs/feature-plan.md`

- §2–§8 plan F01–F14. **All are now delivered** (see Part 1).
- **§9 Deferred (Phase 2+):** teacher and class management, leaderboards, AR/VR, mobile app,
  WebGPU, AI question generation beyond the review queue, extra vector stores.
  Voice and multi-language were also on this list but were later built in H18/H19.

### 3.4 `abstract.md`

The "In Progress" and "Planned" lists are **stale**. Every item in them is already merged
(see the note in 1.4).

### 3.5 Handover contracts 02–14 (`docs/handovers/NN-*.md`)

These are the **plans** for features that have now shipped. They are not open work. Read
each one alongside its `delivered/` doc.

=====================================================================
## PART 4 — REFERENCE / RULES (no feature status)
=====================================================================

| File(s) | Purpose |
|---|---|
| `CLAUDE.md`, `docs/architecture.md`, `docs/engineering.md` | Architecture and engineering rules |
| `docs/project-context.md` | Audit of the upstream repo |
| `docs/asset-sources.md`, `docs/asset-register.md`, `docs/mesh-strategy.md`, `docs/organ-taxonomy.md`, `docs/adding-an-organ.md` | Asset sourcing, provenance and how to add content |
| `docs/handovers/README.md`, `routes/features/README.md` | Indexes and conventions |
| `scripts/README.md`, `scripts/bp3d/README.md`, `database/seeders/data/body/README.md` | Tooling and data-pipeline docs |
| `.claude/skills/verify/SKILL.md`, `.claude/skills/boundary-audit/SKILL.md` | Project skills |
| `database/seeders/data/knowledge/**/*.md` (EN + `bn/`) | Organ knowledge content (seed data) |
| `test-results/**/error-context.md` | Playwright failure snapshots (test artefacts) |

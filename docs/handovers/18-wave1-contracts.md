# Wave 1 delivered contracts (read the section for any lane whose output you use)

## W1-THUMBS

### Summary
I wrote /Users/6amtech/Downloads/anatony/scripts/render-thumbnails.mjs. It is an ES module you can run with `node scripts/render-thumbnails.mjs`, and it works from any working directory. It starts a read-only node:http static server on the repo root, bound to 127.0.0.1 on a random port and protected against path traversal. It then opens headless Chromium with SwiftShader GL, using the flags --use-angle=swiftshader, --enable-unsafe-swiftshader and --ignore-gpu-blocklist. The page it loads is served inline and uses an import map to /node_modules/three/build/three.module.js and /node_modules/three/examples/jsm/, which provide GLTFLoader, RoomEnvironment and MeshoptDecoder. Each organ is drawn at 512x512 on a transparent background with ACES tone mapping at exposure 1.0, sRGB output and preserveDrawingBuffer. Lighting is a RoomEnvironment PMREM at intensity 0.8, plus a warm key light (0xffe4c4, 2.8), a cool rim light and a soft hemisphere fill. The view is three-quarter: the model is turned -30 degrees on Y and tipped 8 degrees on X, and the camera sits slightly above. Framing works from the projected vertices, so the silhouette is centred and its longer side fills 80% of the frame; this is iterated 6 times because of perspective. The canvas is read back with toDataURL, so the PNG keeps its alpha. The script fails if the alpha channel is empty, then uses sharp to resize with Lanczos to 384x384 and write WebP at quality 82 with alphaQuality 100 to public/images/organs/<slug>.webp. Flags are --only=slug,slug, --png-dir=<dir> to keep the raw PNGs, and --help. An unknown slug, or any organ that fails to render, makes the script exit 1. I installed Playwright's Chromium revision 1234 with `npx playwright install chromium`, because @playwright/test 1.62.1 needs it and it was missing. To check the look, I built contact sheets of all 9 images on a light (#f4efe6) and a dark (#15171c) background and looked at them. None are black, clipped or small, and every silhouette sits cleanly on both backgrounds. The first pass (exposure 1.15) came out slightly washed on brain, lungs and intestine, so I lowered exposure and environment intensity and warmed and strengthened the key light, which gave richer tissue colour. I also added an 'Organ thumbnails' section at the end of /Users/6amtech/Downloads/anatony/scripts/README.md.

### Contract notes
Thumbnail paths are public/images/organs/<slug>.webp, where slug matches organs.slug and the GLB file name. Each image is 384x384 WebP with alpha on a transparent background, so it can sit on any card colour. W1-CONTENT should seed organs.thumbnail_path as 'images/organs/<slug>.webp', which is relative to public/ in the same style as model_path 'models/<slug>.glb'. The frontend then gets thumbnailUrl as asset(thumbnail_path). The CLI is `node scripts/render-thumbnails.mjs [--only=a,b] [--png-dir=<dir>] [--help]`.

### Known gaps
- The script needs Playwright's Chromium revision 1234. I installed it on this machine, but CI or another developer has to run `npx playwright install chromium` first; the README says so.
- I did not add the package.json script line myself because package.json is a shared registry. The orchestrator needs to add "models:thumbnails".
- Seeding organs.thumbnail_path is outside this lane and belongs to W1-CONTENT.

## W1-CONTENT

### Summary
I built contract C1. Its tests pass and so does the full Pest suite: 800 passed, 1 todo.

1. A reversible migration adds five nullable columns to `organs`: `tagline` (string), `key_facts` (json), `did_you_know` (text), `medical_importance` (text) and `atlas_placement` (json).
2. The `Organ` model has the new fields in `$fillable`, casts both JSON columns as `array`, and documents them in the phpdoc.
3. `OrganEditorialSeeder` updates the 9 published organs by slug and saves through Eloquent so `OrganObserver` clears the cache. It skips a slug that is missing and is idempotent. Each organ gets:
   - a tagline, 6 textbook key facts using only the allowed icon names, a did-you-know and a medical-importance line;
   - `thumbnail_path` set to `images/organs/<slug>.webp`;
   - `atlas_placement` for 8 organs; skin is null because it is the body shell.
4. Placements come from the vertex distribution of each GLB, which I checked with `@gltf-transform` in a throwaway script that I then deleted.
   - Only the brain was modelled side-on (frontal pole at -x, brainstem and cerebellum at +x), so it alone gets rotation `[0, 1.5708, 0]`.
   - The heart (apex toward +x/+z), liver (right lobe at -x), pancreas (head at -x), lungs, kidneys and intestine are already in front view, so their rotation is 0.
   - The kidneys model contains both kidneys side by side, so one placement covers both.
   - The eyeball sits at the right eye, `[-0.18, 4.33, 0.43]`, with size 0.14 and `mirror: true`.
5. Thumbnails: `OrganSummaryResource::resolveThumbnailUrl` is now public static. A path under `images/` resolves through `asset()` only when the file exists under `public/`, and returns null otherwise. Absolute URLs pass through and other paths still use the model disk as before. It is the only Resource that emits `thumbnailUrl`; `ExploreOrganResource` reuses it.
6. Which resource carries editorial: the selected-organ prop on Explore (`organ`) is `OrganResource`, the frozen OrganDto, so I left it alone. `ExploreOrganResource` (the library cards in the `organs` prop) gains `editorial`, matching `OrganEditorial` in `explore.ts`, or null when all four fields are empty. The page already finds the selected organ's card by slug for its thumbnail.
7. I did not change `AnatomyService`. It caches the model graph, not the JSON, and the seeder's saves clear the affected keys through the observer.

### Contract notes
1. Explore `organs` prop: each card (ExploreOrganResource) now has `editorial: {tagline: string|null, keyFacts: [{icon,label,value}], medicalImportance: string|null, didYouKnow: string|null} | null`.
   - The `organ` prop (the OrganDto) is unchanged and has no `editorial` key.
   - W2-EXPLORE should read the copy as `currentCard?.editorial ?? null`.
   - `ExploreOrganCard` in `resources/js/types/explore.ts` needs `readonly editorial: OrganEditorial | null` added by its owner.
2. `thumbnailUrl` is null until `public/images/organs/<slug>.webp` exists. After that it is the absolute `asset()` URL, e.g. `http://host/images/organs/heart.webp`.
3. `App\Http\Resources\Anatomy\OrganSummaryResource::resolveThumbnailUrl(?string): ?string` is public static and meant to be reused, for example by the Atlas resource.
4. `organs.atlas_placement` (array cast) looks like `{position:[x,y,z], size:float, rotation:[x,y,z]}`. The eyeball also has `mirror: true`: the stored position is the right eye (x = -0.18), and the atlas should add a copy reflected across x = 0 for the left eye.
   - Brain rotation is `[0, 1.5708, 0]`; every other organ is `[0, 0, 0]`. Skin is null.
   - Atlas space: 1 unit is about 17.5 cm. Positions: heart `[0.12,2.3,0.12]` size 0.75, lungs `[0,2.6,-0.05]` 1.7, brain `[0,4.5,-0.1]` 1.0, liver `[-0.2,1.6,0.05]` 1.15, kidneys (pair) `[0,1.3,-0.3]` 1.1, pancreas `[0.1,1.35,-0.05]` 0.9, intestine `[0,0.55,0.1]` 1.5.
5. `Organ` phpdoc types `key_facts` as `array<int,mixed>|null` and `atlas_placement` as `array<string,mixed>|null`, because both are stored JSON.

### Known gaps
- `ExploreOrganCard` in resources/js/types/explore.ts does not declare `editorial` yet. That file is outside my lane; whoever owns it (W2-EXPLORE) needs to add `readonly editorial: OrganEditorial | null`.
- `mirror: true` on the eyeball is an extra key beyond the C1 placement shape `{position,size,rotation}`. The atlas lane (W1-ATLAS-LIB / W2-ATLAS-PAGE) must honour it, or only the right eye will render.
- The eyeball needs no rotation, but its optic-nerve stub angles slightly sideways in the model. A mirrored left eye inherits that, so one of the two nerves will point laterally instead of medially. At 0.14 units (about 2.4 cm) this is hard to see.
- I haven't run the migration on the shared dev database (not allowed). The orchestrator needs to run `php artisan migrate` and then seed OrganEditorialSeeder.
- No thumbnail files exist yet (W1-THUMBS). Until they land, every `thumbnailUrl` is null and the cards show the accent swatch.

## W1-BANK-A

### Summary
I built the question bank and the missions for all 9 published organs. The two new seeders and their tests pass, along with the rest of the Assessment and Missions suites (119 tests). Pint and PHPStan are clean on my files.

1. **Question bank.** `QuestionBankSeeder` reads one data file per organ from `database/seeders/data/assessment/`. It adds 119 published questions.
   - With AssessmentSeeder's existing rows, every organ reaches exactly 15 published questions: 7 multiple choice, 5 spatial and 3 short answer, with difficulties 1, 2 and 3 in each organ. Heart, lungs and brain get 9–10 new questions each on top of the existing ones; the other six organs get 15 each.
   - Every multiple-choice question has 4 options with exactly one correct, and the correct answer appears in all four positions within each organ. Each organ has at least 2 clinical scenario questions.
   - Spatial answers are structure slugs looked up within that organ; a slug that doesn't match is skipped, as AssessmentSeeder does.
   - Seeding twice creates no duplicates. Options are fully replaced on each run, so an option removed from a data file is deleted.
   - Each short-answer definition has example answers that must pass and must fail its marking rubric. These are only for the tests and are never written to the database.

2. **Missions.** `OrganMissionSeeder` adds 13 published missions, giving 15 in total with MissionSeeder's two.
   - An identify mission for each organ that didn't have one, including the heart.
   - Five trace-pathway missions: airflow in the lungs, portal blood through the liver, urine formation in the kidneys, digestion order in the intestine, and light through the eye.
   - It uses MissionSeeder's format, scoring and "every step resolves or the mission is skipped" rule.

3. **Tests.** Both test files cover the requested checks: per-organ counts, one correct option, spatial targets belong to the organ, rubric pass/fail, no duplicates on reseed. Missions are checked through `MissionService` itself. Every mission is servable, a perfect run scores full marks, identify missions ignore order while trace missions reject it, and no prompt or hint names its own target.

I also checked that everything seeds cleanly on top of the full `DatabaseSeeder` using a throwaway test, which I deleted afterwards.

One limitation: the short-answer marker matches substrings, so a rubric answer of "dermis" would also accept "epidermis" and "hypodermis". I avoided that question; a note in `skin.php` explains why.

### Contract notes
QuestionBankSeeder::ORGANS (the 9 organ slugs) and QuestionBankSeeder::definitions(): array<string, list<array>> are public static, for tests. Data file format: ['type' => 'mcq'|'spatial'|'short_answer', 'question', 'difficulty' 1-3, 'explanation', 'answer' => structure slug (spatial only), 'options' => [['value' (max 32 chars), 'label', 'correct' => true]] (MCQ only), 'metadata' => ['hint'?, 'rubric' => ['accepted' => [...], 'required' => [...]]], 'examples' => ['pass' => [...], 'fail' => [...]] (tests only, never stored)]. All questions are published with generated_by_ai=false and lesson_id=null. OrganMissionSeeder::missions() is public static. New mission slugs: identify — four-chambers (heart), lobes-of-the-brain, around-the-liver, parts-of-the-kidney, parts-of-the-pancreas, gut-landmarks (intestine), inside-the-eye (eyeball), layers-of-the-skin; trace_pathway — follow-the-breath (lungs), through-the-liver, make-urine (kidneys), the-digestive-journey (intestine), follow-the-light (eyeball). Scoring for all is {correct:10, after_hint:6, wrong:0}. For W2-EXAM-BE: every organ's pool is exactly 15 published questions (5 spatial), so organ-scope sessions above 15 questions cannot be filled from one organ.

### Known gaps
- The short-answer marker matches substrings, so a rubric cannot accept "dermis" while rejecting "epidermis" or "hypodermis". I avoided that question rather than change the marker, which belongs to another lane.
- The brain, pancreas and skin have no trace-pathway mission because their seeded structures don't form a real route.
- The DatabaseSeeder lines have not been added; the orchestrator needs to add the two lines above.

## W1-BANK-B

### Summary
I built OrganLessonSeeder with 15 new published guided lessons. The liver, kidneys, pancreas, intestine, eyeball and skin get 2 each, and the heart, lungs and brain get 1 more each: the-cardiac-cycle, breathing-and-gas-exchange and two-hemispheres. Every organ now has at least 2 lessons. Each lesson has 6 or 7 steps: objective, one or two exploration steps, explanation, activity, knowledge check, then reflection. They are written at secondary-school level, run 10 to 16 minutes, and are spread across beginner, intermediate and advanced. Lesson content lives in database/seeders/data/lessons/<organ>.php and uses LessonSeeder's exact shape: camelCase payloads and structure slugs, all checked against AnatomySeeder. The knowledge-check payload is exactly {prompt, reference}, as in LessonSeeder, and carries no answer (invariant 4). LessonSeeder actually records no options or correct answer at all. To meet the brief anyway, each knowledge-check step in the data files carries an authoring-only `question` key with an explanation and options, exactly one of them marked correct. The seeder strips that key before saving the lesson and writes it as a published MCQ Question. That question has lesson_id set to the lesson, its question text equal to the step prompt, metadata {reference, lesson_slug}, and question_options with is_correct. It is idempotent: lessons by slug, questions by organ and question text, options by question and value. The seeder throws if a check does not have exactly one correct option. KnowledgeCorpusSeeder ingests 9 original Markdown reference documents from database/seeders/data/knowledge/<organ>.md, each 887 to 1025 words. Each has Overview, Structures (a ### heading per seeded structure, named exactly as AnatomySeeder names it), Function, Physiology, Common conditions, Key numbers and Study tips. Ingest goes through KnowledgeService::storeText, which runs ProcessKnowledgeDocument, GenerateEmbeddings and SyncVectorStore, with queue.default forced to sync and then restored. Documents come out indexed and embedded whatever QUEUE_CONNECTION is set to. Idempotency is by title ('<Organ name>: organ reference guide'). An indexed document with the same text is skipped. A stale one (text edited, ingest unfinished, or file missing) is deleted through KnowledgeService::delete and ingested again, so the corpus is never doubled. DemoSeeder only ingests 5 heart passages, each tagged to one structure, with different titles, so nothing collides; a test seeds both in DatabaseSeeder order to prove it. I wrote 17 Pest tests and they all pass, along with the existing Lesson, Demo, Rag, AnswerKey and AssessmentSeeder suites (212 tests). Pint and PHPStan are clean on my files.

### Contract notes
Lesson slugs added: liver-lobes-and-blood-supply, bile-from-liver-to-gut, inside-a-kidney, how-kidneys-clean-blood, parts-of-the-pancreas, pancreas-two-jobs, small-intestine-absorption, large-intestine-and-appendix, how-the-eye-focuses, retina-and-optic-nerve, layers-of-the-skin, skin-glands-and-temperature, the-cardiac-cycle (heart), breathing-and-gas-exchange (lungs), two-hemispheres (brain).
Knowledge-check binding, for W2-PAGES-B and W2-EXAM-BE: a step payload is {prompt, reference}, with reference = '<lesson-slug>.<key>'. The graded question is Question where lesson_id = lesson.id AND question = payload.prompt (unique per organ). It is type 'mcq', status 'published', with metadata.reference = payload.reference and metadata.lesson_slug. There are 4 QuestionOptions with exactly one is_correct, graded by AssessmentService's existing MCQ branch. To look it up, filter by lesson_id and compare metadata['reference'] in PHP (or match on question text) rather than JSON-querying.
LessonSeeder's 7 original knowledge checks still have no backing question; only the 15 new ones do.
OrganLessonSeeder::definitions() and ::ORGANS are public static.
KnowledgeCorpusSeeder public API: ORGANS (list of 9 slugs), SOURCE, titleFor(Organ): string ('<Organ name>: organ reference guide'), text(string $slug): string.
Corpus documents: source_type 'reference', organ_id set, structure_id null, education_level 'high_school', content_type 'reference'.

### Known gaps
- Retrieval gap (W2-AI-BE): AITutorService::retrieveGrounding filters organ_id, structure_id and education_level by exact match. The organ documents are tagged structure_id=null and education_level=high_school, so they are only retrieved when no structure is selected and the student is high-school level. I recommend W2-AI-BE's grounded composer and retrieval fall back to organ-level chunks (structure_id IS NULL) and relax the education-level match when a strict search returns nothing.
- The 15 checkpoint MCQs are published organ questions with lesson_id set, so on a full seed they join the organ-wide question pools that assessment sessions draw from. If W1-BANK-A or W2-EXAM-BE tests assert exact per-organ question counts after DatabaseSeeder, those counts rise by 2 per new organ and by 1 each for heart, lungs and brain. They should exclude lesson_id IS NOT NULL if checkpoints are to stay out of exams.
- LessonSeeder's 7 original knowledge checks (for example blood-circulation.aorta-source) have no backing Question. They belong to LessonSeeder, which is not my lane.
- The seeded documents were not visually checked in the running app: migrate/seed on the dev DB was not allowed. Everything was verified through in-memory Pest runs, including a DatabaseSeeder-order run with DemoSeeder.

## W1-ATLAS-LIB

### Summary
I built the Body Atlas viewer library (contract C6) in resources/js/anatomy/atlas/. It has no framework imports and never fetches; the grep for vue, inertia, fetch( and axios came back empty. It reuses AnatomyAssetManager, disposeObject3D, probeWebGL, palette, FIT_SIZE and the testing helpers without modifying them.

- **BodyAtlasViewer.ts:** loads every organ in parallel, one AnatomyAssetManager per organ. That avoids the shared manager's evict-after-3 cache, which would free organs that are still in the scene. Each organ is placed at scale = size/3.8. `mirror: true` adds a clone reflected across x=0 that shares the original's geometry and materials; both copies pick as the same slug. A failed organ emits load:failed with its slug and the rest keep loading; `ready` fires when all have settled, and loadAtlas never rejects.
- **Organ look:** worked out fresh from a load-time baseline on every change. Isolate fades other systems to 0.1 and faded organs stop responding to the pointer. X-ray sets organs to 0.5 opacity with depthWrite off. The selected organ gets a warm --color-hotspot glow and the others are colour-dimmed. Hover adds a glow in the organ's accent colour and scales it up 4%.
- **Interaction:** OrbitControls with damping, distance and polar limits, and pan clamped to the body box. A click is only a click within 6px of movement and 700ms. Hover raycasts only visible, non-faded organ meshes, throttled to 60ms with a trailing call and a 100ms clear delay. A small DOM chip with a system-colour swatch follows the cursor. There is no hover on touch or pen, or where matchMedia('(hover: hover)') is false.
- **Rendering:** same setup as AnatomyViewer (ACES, sRGB, exposure 1.05, PMREM room environment, warm lights) plus a shader-drawn soft floor disc. Render-on-demand: it draws only when something changed, while an interaction settles, during tweens or during auto-rotate, and pauses when the tab is hidden or the canvas is off-screen. focusOrgan and resetView use a gsap tween of about 800ms, instant under reducedMotion; the promise also resolves if the flight is interrupted. Auto-rotate is refused under reducedMotion, as in the organ viewer.
- **No WebGL:** if the probe fails, or the renderer constructor throws, it emits load:failed with reason 'webgl-unavailable' and does not throw.
- **bodyShell.ts:** a procedural figure 10 units tall (soles at -5, crown at +5). It is built from spline-smoothed lathes for the torso, pelvis, neck, head, arms and legs, plus spheres for deltoids, hands and feet, merged into one geometry. The limbs are rotated into place rather than reflected, so front-face culling works on both sides. The material is a warm fresnel rim shader that never writes depth. A faint spine and ribcage hint (24 vertebrae, 10 ribs open at the front) uses the same material family.
- **Supporting files:** placement.ts holds the pure placement and mirror maths, emitter.ts is a typed emitter for the atlas events, types.ts holds the DTO and event types, and index.ts is the barrel.
- **Tests:** 40 Vitest tests pass across 3 files, stable over three extra runs. They cover placement and mirror maths, shell proportions, winding, opacity and X-ray, loading, progress, a failed organ, isolate, visibility, X-ray, click and hover selection, throttling, coarse pointers, the camera, render-on-demand idle, and disposal. The disposal test checks that geometry, texture and renderer counts return to 0, and that a model arriving after dispose is freed.

### Contract notes
Import from '@/anatomy/atlas' (the index.ts barrel). Only resources/js/composables/useBodyAtlas.ts should import it.

EXPORTS: BodyAtlasViewer, FADED_OPACITY (0.1), HOVER_SCALE (1.04), XRAY_ORGAN_OPACITY (0.5), type BodyAtlasDependencies, atlasScaleFor(size), applyPlacement(object, placement, mirrored?), createBodyShell(opts?), createFloorDisc(radius?), type BodyShell, type BodyShellOptions, and all types: AtlasOrganDto, AtlasSystemDto, AtlasPlacement, BodyAtlasOptions, AtlasEventMap, AtlasEventName, AtlasFailureReason, Unsubscribe, Vec3.

TYPES:
AtlasOrganDto = { id: string; slug: string; name: string; system: { slug: string; name: string; color: string /*hex, used for hover-chip swatch*/ }; modelUrl: string; accentColor: string; placement: { position: [x,y,z]; size: number /*longest axis in atlas units*/; rotation: [x,y,z] /*RADIANS, Euler XYZ*/; mirror?: boolean } }
Atlas space: y up; soles y=-5, crown y=+5 (origin is roughly the pubis); +x = patient's LEFT (appears on the viewer's right); +z anterior (towards the default camera). The GLB centre goes to `position`, scale = size/3.8. mirror:true adds an instance at (-x, y, z) with rotation (rx, -ry, -rz) and scale.x negated, i.e. a true reflection. Seeders should author ONE side, the patient's left (+x).
Rough landmarks for placement authors: chin ~3.7, shoulders ~3.05, chest ~2.3, navel ~1.2, crotch 0, knees -2.55. The torso half-depth at the chest is ~0.5, so organs sit at z between -0.35 and +0.35. The spine is at z ≈ -0.3.
BodyAtlasOptions = { reducedMotion?: boolean; lowPower?: boolean }

CLASS:
new BodyAtlasViewer(container: HTMLElement, options?: BodyAtlasOptions, deps?: BodyAtlasDependencies /*test seams only: createRenderer, createLoader, probeWebGL*/)
loadAtlas(organs: readonly AtlasOrganDto[]): Promise<void> — never rejects. A second call replaces the whole set and resets selection, hover and isolation; X-ray and body opacity persist. With duplicate slugs the first wins.
selectOrgan(slug: string | null): void — an unknown or hidden slug becomes null. Emits 'organ:selected' only when the selection changes.
hoverOrgan(slug: string | null): void — programmatic hover (glow and scale, no chip). Emits 'organ:hovered' only on change.
setOrganVisible(slug: string, visible: boolean): void — covers both mirror instances. Hiding the selected or hovered organ clears it and emits.
isolateSystem(systemSlug: string | null): void — other systems fade to 0.1 and become unpickable.
setBodyOpacity(opacity: number /*0..1, clamped; 0 hides the shell*/): void
setXray(enabled: boolean): void
focusOrgan(slug: string): Promise<void> — ~800ms power2.out tween keeping the current view direction; instant under reducedMotion. Resolves immediately for an unknown, hidden or unloaded organ, and also resolves when interrupted. It does NOT select; call selectOrgan as well.
resetView(): void
setAutoRotate(enabled: boolean): void — refused under reducedMotion.
on(event, handler): Unsubscribe
dispose(): void — idempotent.

EVENTS (AtlasEventMap):
'organ:selected': { slug: string | null }
'organ:hovered': { slug: string | null; name?: string }
'load:progress': { loaded: number /*organs settled*/; total: number; fraction: number /*0..1 incl. byte progress*/ }
'load:failed': { reason: 'webgl-unavailable'|'model-not-found'|'decode-failed'|'network'; detail: string; slug: string | null /*null = whole atlas cannot render*/ }
'ready': { loaded: number; failed: number }
When WebGL is unavailable, the viewer emits load:failed{reason:'webgl-unavailable', slug:null} in a microtask after construction, and again on every loadAtlas call. No canvas is created and every method is a no-op.

DOM: the viewer appends canvas.body-atlas__canvas (role=img, aria-label) and, on hover, div.body-atlas__hover-chip (aria-hidden, inline-styled, positioned with a translate3d transform). The HOST CONTAINER MUST BE position: relative (or absolute) and have a size. Object names in the scene are 'atlas-organ:<slug>' and 'atlas-organ:<slug>:mirror'.

### Known gaps
- npx vue-tsc --noEmit currently exits 2 because of resources/js/lib/focusTrap.test.ts line 58 (TS2322). That file belongs to the W1-UI lane and I did not touch it. The atlas files typecheck clean.
- I have not checked the body shell visually in a real browser, because vite build and dev runs are out of scope for this lane. Proportions, winding and uniforms are unit-tested, but W2-ATLAS-PAGE should look at the figure and the rim colours on the real page and may want to tune the SKIN_RIM/SKIN_BASE constants in bodyShell.ts.
- Organ placements (position, size, rotation) are not authored here. That data comes from the W2-ATLAS-PAGE service or seeder; the landmarks in contractNotes are there to guide it.
- The repo has no prettier config. Plain `npm run format` would format with prettier's defaults (semicolons, double quotes), unlike the existing code; I formatted the atlas files with --no-semi --single-quote --print-width 100 to match.

## W1-VIEWER

### Summary
I fixed all the viewer bugs on the list, added the C5 features, and wrote regression tests for each. The full Vitest run passes: 39 files, 597 tests. vue-tsc is clean. No Vue components were edited.

Bug fixes in AnatomyViewer.ts:
- **Baselines are taken once.** Each material's original state (organ tint included) is recorded the first time the viewer sees it. Every load restores to that state, so a cached organ can no longer come back faded or cut, and its faded state can no longer become the new baseline.
- **Crossfade.** The outgoing organ fades from whatever opacity it had (e.g. 35% under isolation), then goes back to its original values, including its own transparent/depthWrite settings. The same reset happens under reduced motion. If an organ is revisited mid-fade, the fade is cancelled instead of removing the organ now on screen. A load token drops a stale load that finishes after a newer one.
- **Organ switch.** It now resets selection, isolation (including the contact-shadow opacity) and hidden structures. Layer, section and labels carry over. The section plane is recalculated from the new organ's bounds and applied to its materials. Any "degraded" notice that still applies is emitted again before organ:loaded.
- **Camera.** focusStructure returns Promise<void>. It resolves when the camera arrives, or when a later move interrupts it, so an awaiting caller never hangs. All tweens now go through one helper that settles on completion or interruption, and a counter replaces the old boolean flag. Without that, a killed tween could leave the viewer rendering forever.
- **Zoom** eases over 220 ms (instant under reduced motion), and quick presses add up.
- **Anisotropy.** The asset manager is now built after the renderer and gets `renderer.capabilities.getMaxAnisotropy()`.

New features:
- **Hotspots.** Dots on the cut side of an active section hide and cannot be clicked. Individual structures can be hidden. A one-shot ring pulses on the newly selected dot, with no ring under reduced motion. HotspotLayer.update no longer allocates per frame.
- **Labels.** New LabelLayer.ts puts one chip and a thin leader line per structure in a DOM overlay. They are positioned without a framework and only inside drawn frames, fade with the same test as the dots, and are pushed apart so neighbours don't overlap. Nothing is allocated per frame except the style strings, which are written only when a value changes. The default look is wrapped in `:where()`, so any host CSS rule overrides it.
- **Hide/show.** `setStructureVisible` also hides the mesh node on per-structure organs (via StructureMeshes).
- **Cross-section.** `setCrossSection` takes `{axis, offset}` with the offset normalised to the organ's bounds (-1..1). The old `(enabled, axis, offset)` form still works, with offset in FIT_SIZE space.
- **`view:changed`** is emitted only when a value actually changes.

useAnatomyViewer:
- It now watches `organ` itself. Loads are de-duplicated by object identity, so ViewerStage's own watcher joins the same load instead of loading twice. A new object with the same id still reloads (the authoring page after a save), and a failed load can be retried.
- `degraded` clears when a new organ loads, when the layer or section it describes is turned off, and when isolation is released.
- It exposes the new methods plus reactive `viewState` and `hiddenStructures`.
- docs/handovers/04-viewer-interface.md has a new §8 "Wave 10 additions"; the licence section is now §9.

### Contract notes
AnatomyViewer (additive; existing members unchanged except that focusStructure now returns a Promise):
- focusStructure(id: StructureId): Promise<void>
- setLabelsVisible(visible: boolean): void
- setStructureVisible(id: StructureId, visible: boolean): void
- getHiddenStructures(): readonly StructureId[]
- setCrossSection(enabled: boolean, axisOrOptions?: SectionAxis | CrossSectionOptions, offset?: number): void
  - With an options object `{axis?, offset?}`, offset is normalised -1..1 to the organ bounds, and an omitted field keeps its current value.
  - With the string form `(enabled, 'x'|'y'|'z', offset)`, offset is a plane constant in FIT_SIZE space (simulation directives use this).

New in types.ts:
- SectionAxis = 'x'|'y'|'z'
- CrossSectionOptions {axis?, offset?}
- CrossSectionState {enabled, axis, offset}
- ViewState {layer, labels, section: CrossSectionState, autoRotate}
- ViewerEventMap['view:changed']: ViewState. Emitted only when a value changes; autoRotate is the value the viewer actually applied (false under reduced motion).

DOM classes for host styling:
- .anatomy-viewer__labels (overlay, aria-hidden)
- .anatomy-viewer__label, plus .is-selected on the selected chip
- svg.anatomy-viewer__label-leaders line
Defaults are wrapped in :where(), so any host rule wins.

useAnatomyViewer now also returns:
- viewState: ShallowRef<ViewState>
- hiddenStructures: ShallowRef<readonly StructureId[]>
- setLabelsVisible(visible)
- setStructureVisible(id, visible)
- getHiddenStructures()
- setCrossSection(enabled, axisOrOptions?, offset?)
- focusStructure(id): Promise<void>
- loadOrgan(organ): Promise<void>. Calling it again with the same object joins the in-flight load unless that load failed.

The composable watches options.organ itself. degraded clears on a new load, when view:changed shows the relevant mode is off, and on isolateStructure(null). After a load, the viewer re-emits the layers/crossSection notices that still apply. The selection pulse lasts 440 ms.

### Known gaps
- The repo has no Prettier config file. My first `npx prettier --write` on my own files used Prettier's defaults (double quotes, semicolons, width 80). I reformatted those files back to the house style, which matches untouched files exactly: --no-semi --single-quote --print-width 100 --trailing-comma all. Running `npm run format` as-is would rewrite the whole tree into the default style. The orchestrator should add a .prettierrc with those options.
- resources/js/testing/fakeAnatomyViewer.ts is outside my lane and has no setLabelsVisible, setStructureVisible, getHiddenStructures or setCrossSection. Its focusStructure also returns void. Existing tests don't call any of these, but the later ViewerStage/ToolRail lane will need to add them to the fake.
- ViewerStage.vue (not mine) keeps its own accumulated `degraded` record, so its stale notices never clear. It should switch to the composable's `degraded` and `viewState`. Its own organ watcher is now redundant but harmless, because it joins the composable's load.
- The selection pulse is 440 ms rather than ~500 ms. That keeps it inside the existing tests' 450 ms settle windows for the activation ease.
- Calling setCrossSection(false) directly while the layer is 'section' still leaves the layer as 'section'. That split between setLayer and setCrossSection predates this work.
- A simulation tint is cleaned off the outgoing organ but is not carried over to the next organ. That is the same as before.

## W1-UI

### Summary
I built the whole frontend foundation for contract C7 and the search backend. I also looked at it in a browser: I ran temporary dev servers on ports 5199 and 8199, took Playwright screenshots of /design-tokens, then stopped the servers and put public/hot back the way it was. The page had no console errors and no sideways scroll at 360px. Tests pass: all 228 Vitest tests in my paths, the full Vitest suite (647 tests), 13 Pest tests for search, and PHPStan and Pint on the search files. vue-tsc is clean for my files.

Tokens: theme.css gains --color-accent-strong #c0513c (4.68:1 with white), --color-accent-deep #a8432f (5.98:1), --color-on-accent #ffffff, four status pairs (success, warning, danger, info; each ink measures at least 4.5:1 on its soft tint, on surface and on paper), and --shadow-lift / --shadow-overlay. The legacy names in app.css (border-subtle, border-strong, surface-raised, danger, success, and surface-sunken, which pages used but nothing defined) now point at the atelier values, so every existing page turns warm without a template edit. I also added motion tokens, utility classes (.atelier-card, .atelier-card-interactive, .atelier-eyebrow, .atelier-display, .atelier-fade-in, .atelier-rise-in, .atelier-shimmer) and keyframes. The skip link now uses accent-strong with a white label. I compiled the CSS with Tailwind in a scratch folder to confirm every new utility and token is generated.

Components: 16 Ui primitives plus index.ts and types.ts. The shell is in Components/Shell: CommandPalette, UserMenu, MobileNav and SoundToggle. AppLayout keeps the navigation prop data flow and adds a sticky translucent header with the wordmark and italic tagline, pill nav at lg and above, a search pill (Ctrl/⌘K, or "/"), sound toggle, avatar menu, a focus-trapped drawer below lg, and a fade-in keyed on the page component. Keying on the component means Explore's partial reloads do not remount the viewer.

Library: lib/sound.ts synthesises the cues and only creates the AudioContext on the first user gesture. It is muted by default under prefers-reduced-motion, and the mute choice is saved to localStorage inside try/catch. useSound is the Vue wrapper. lib/focusTrap.ts supplies a stackable focus trap and scroll lock, and lib/search.ts is the palette's client. app.ts reads the progress-bar colour from --color-accent-strong and sets up the audio unlock.

Icons: the path data moved into Atelier/iconPaths.ts (129 icons, all old names kept) and Icon.vue reads from it. DesignTokens.vue has a new Primitives section showing every component and state, the sound cues and the full icon grid.

Search: GET /api/v1/search (auth, throttle:api) returns published organs, structures, lessons and quizzes, at most 5 of each. A quiz means a published organ that has published questions. It uses Eloquent only, and the tests check that no answer-key fields appear in the response.

### Contract notes
Import from '@/Components/Ui'. Wherever a prop says "icon", the value is an Atelier icon name (full list at the end).

UiButton: props variant 'primary'|'secondary'|'ghost'|'danger'|'soft' (default primary; primary is accent-strong with a white label), size 'sm'|'md'|'lg', href?: string (renders an Inertia Link), type 'button'|'submit'|'reset', loading, disabled, icon, iconRight, block, sound?: SoundCue. Slot default. Emits click. With an icon and no slot content it renders square, so pass aria-label.

UiCard: props as (default 'div'), href (renders a Link and lifts on hover), padding 'none'|'sm'|'md'|'lg', tone 'surface'|'sunk'|'accent'|'note', interactive. Slots header, default, footer.

UiBadge: props tone 'neutral'|'accent'|'success'|'warning'|'danger'|'info', size 'sm'|'md', icon, dot. Slot default.

UiInput: v-model (string|number|null), label, hint, error, type, placeholder, icon (leading), id, required, disabled, size 'md'|'lg'. Other attributes pass through to the input. Slot trailing.

UiSelect: v-model, options: UiOption[] {value,label,disabled?}, label, hint, error, placeholder, id, required, disabled. Other attributes pass through to the select.

UiTextarea: v-model string, label, hint, error, placeholder, rows (4), maxlength (shows a live counter), id, required, disabled.

UiSwitch: v-model boolean, label, description, disabled, size 'sm'|'md'. Renders role=switch. Slot default.

UiSegmented<T>: v-model T (required), options UiOption<T>[] (icon? allowed), label (required aria name), size 'sm'|'md', block. Radiogroup with arrow keys.

UiTabs: v-model string (tab key), tabs UiTab[] {key,label,icon?,badge?,disabled?}, label (required), variant 'underline'|'pill'. Content goes in a slot named after each key, or the default slot, which receives {active}.

UiModal: v-model:open, title (required), description, size 'sm'|'md'|'lg'|'xl', dismissible (default true), hideClose. Emits close and update:open. Slots default {close}, footer {close}, header {titleId, close}. Teleported to body, aria-modal, focus trap, Esc to close, scroll lock, focus restored on close.

UiSkeleton: width, height, rounded 'sm'|'md'|'card'|'full', lines.

UiEmptyState: title (required), description, icon (default 'sparkles'), compact. Slots default, actions.

UiProgressRing: value (required), max (100), size px (64), stroke (6), label (required aria-label), tone, showValue. Slot default is the centre content.

UiStat: label, value (required), hint, icon, tone, trend?: number (signed percent).

UiPageHeader: title (required), eyebrow, lead, dotColor, headingTag 'h1'|'h2'|'h3' (default h1). Slots eyebrow, actions, default.

UiTooltip: text (required), placement 'top'|'bottom'|'left'|'right', delay (250). The default slot is the trigger; its first element gets aria-describedby.

Types exported from '@/Components/Ui': UiTone, UiSize, UiButtonVariant, UiOption, UiTab, TONE_CLASSES, TONE_INK.

Sound, from '@/lib/sound': playCue(name: SoundCue), setMuted(bool), isMuted(), soundEngine(), SOUND_CUES, type SoundCue = 'select'|'hover'|'correct'|'wrong'|'complete'|'achievement'|'open'|'tick'|'whoosh'. From '@/composables/useSound': useSound() returns {play(cue), muted: Readonly<Ref<boolean>>, toggleMute(), setMuted(bool)}.

Other lib helpers: '@/lib/focusTrap' exports trapFocus(root, {initialFocus?, onEscape?, restoreFocus?}) (returns a release function), lockScroll() (returns a release function) and focusableWithin(). '@/lib/search' exports searchCatalogue(q, signal?) and SearchResultDto.

Search API: GET /api/v1/search?q= (auth, throttle:api; q optional, max 80; fewer than 2 characters returns {data:[]}) → {data:[{type:'organ'|'structure'|'lesson'|'quiz', title, subtitle|null, href}]}, at most 5 per type.
Hrefs: organ /explore/{slug}; structure /explore/{organSlug}?structure={id}; lesson /lessons/{slug}; quiz /quizzes/{organSlug}.

Tokens and utilities:
- Colour tokens: --color-accent-strong, --color-accent-deep, --color-on-accent, --color-{success|warning|danger|info}-{ink|soft}.
- Shadows: --shadow-lift, --shadow-overlay.
- Motion: --ease-atelier, --duration-quick / --duration-base / --duration-slow.
- Classes: .atelier-card, .atelier-card-interactive, .atelier-eyebrow, .atelier-display, .atelier-fade-in, .atelier-rise-in, .atelier-shimmer.
- Keyframes: atelier-pop-in, atelier-drawer-in.
- The legacy names --color-border-subtle, --color-border-strong, --color-surface-raised, --color-surface-sunken, --color-danger, --color-success, --color-warning and --color-info now point at the atelier values.

Icons (Atelier/Icon.vue, name list exported as ICON_NAMES from Atelier/iconPaths.ts): activity, alert, arrow, arrow-down, arrow-left, arrow-right, arrow-up, award, bar-chart, bell, body, book, book-open, bookmark, bot, brain, calendar, camera, camera-off, cards, chart, check, check-circle, chevron-down, chevron-left, chevron-right, chevron-up, clock, close, command, compass, copy, crosshair, cube, dna, download, droplet, edit, external-link, eye, eye-off, file-text, filter, flag, flame, focus, globe, graduation-cap, grid, heart, heart-pulse, help, history, home, hourglass, image, info, keyboard, layers, layers-3, lightbulb, link, list, loader, lock, logout, lungs, map-pin, maximize, medal, menu, message, mic, mic-off, minimize, minus, moon, more, move, pause, play, plus, printer, pulse, refresh, repeat, reset, rotate, route, ruler, scissors, search, send, settings, share, shield, shield-check, shuffle, skip-forward, slice, sliders, spark, sparkles, star, stethoscope, stop, sun, tag, target, timer, tissue, trash, trending-up, trophy, undo, unlock, upload, user, users, video, volume, volume-off, wand, weight, x, x-circle, zap, zoom-in, zoom-out (129 total).

### Known gaps
- Explore.vue does not read the ?structure={id} query parameter yet. The W2-EXPLORE lane needs to consume it so structure search results open that structure.
- About 23 buttons on pages in other lanes still use bg-[var(--color-accent)]. The pairing ink-on-accent passes, but accent-ink-on-accent (1.52:1) fails. Wave-2 page lanes should switch to UiButton or to bg-[var(--color-accent-strong)] with text-[var(--color-on-accent)].
- I edited resources/js/design/palette.ts, which is not in my owned list. It was unavoidable: the task said to extend theme.contrast.test.ts, and that test's inventory check requires every new token to be listed in palette.ts. No other lane owns resources/js/design/.
- The repo has no Prettier config, so `npm run format:check` fails across the tree, including files nobody touched. I formatted only my own files, using the options the existing code follows: --no-semi --single-quote --print-width 100.
- vue-tsc reports one error outside my lane, in resources/js/anatomy/HotspotLayer.test.ts:414 (W1-VIEWER).
- The dev environment has no storage/framework/sessions directory, so the local app returns 500 under the file session driver. I left it alone and used SESSION_DRIVER=array only for my temporary server. The orchestrator may want to create that directory.
- I have not checked the header in a real logged-in session with the full nav in a browser: the dev DB login was not used. The Vitest shell tests and the guest-view screenshot cover it. The desktop pill nav holds 7 or more entries plus admin; if wave 2 adds several more nav entries it may need to overflow into a 'More' menu at the lg breakpoint.

# Handover 19 — The Complete Human Body (bilingual, living, healthy vs unhealthy)

**Wave:** 11 · **Execution:** coordinated multi-agent run, three waves · **Decided:** 2026-09-26
Builds on handover 18 (`18-showcase-program.md`). CLAUDE.md invariants remain binding.

## 1. Goal

Turn AnatoLab into a learning platform for the **whole** human body:

1. Every taxonomy organ (the 35 "coming soon" rows) becomes a real, published 3D organ.
2. The full body is visible in 3D — skin, skeleton, muscles, vessels, nerves, organs — in true
   anatomical positions.
3. Every body part tells its own story: **how it works, what it needs to stay healthy, what
   harms it, how it communicates with other parts** — and can **speak** it aloud in the first
   person ("I am your heart…").
4. A **Living Body**: a real person in real time — breathing, heartbeat, blood circulation,
   eating and digestion, nerve signals, hormones — driven by a physiology model, with
   scenarios (rest, walk, run, eat, sleep, smoking…).
5. **Healthy vs unhealthy**: each organ shows what common conditions look like, side by side
   with the healthy organ.
6. **Bangla + English everywhere** — UI, all content, lessons, questions, tutor, narration.

## 2. Decisions (user-approved 2026-09-26)

| # | Decision | Consequence |
|---|---|---|
| D1 | **Adopt BodyParts3D (DBCLS) as the source** for the full body and every new organ | Share-alike is treated as applying (CC BY-SA 2.1 JP reading, per `asset-sources.md` §3.3). Applies to the **model files only**, never app code. Both attribution strings ship on the attribution page. Adoption recorded in `docs/licence-log.md` + `docs/asset-register.md` rows written before encoding. Z-Anatomy is not used (no Blender available; its kidney/inner-ear are NC anyway). |
| D2 | **Bangla scope: everything** | UI, organ/structure content, stories, conditions, lessons, questions, MCQ options, short-answer rubrics, tutor (offline + LLM), narration. |
| D3 | The 9 existing Tripo organs keep their textured models in Explore | BodyParts3D versions of them are built too, for the full body / Living Body. One organ, one source *per view*. |
| D4 | Pathology visuals are **illustrative**, generated from the healthy mesh | Labelled "Illustrative visualisation" in both languages. No real patient imagery. |
| D5 | Narration uses the browser Web Speech API | No external TTS service or key. Bangla voice availability depends on the device; captions always shown, and the UI says so when no Bangla voice exists. |
| D6 | Stay on Vue 3 + Inertia; i18n is built in-house (Laravel lang files shared to Vue) | No new runtime dependency for i18n. |
| D7 | BodyParts3D is male-only segmentation | Female reproductive organs are checked in the element list first; any organ the source lacks is built as a **procedural, clearly-labelled illustrative model** and registered as our own work. |

## 3. Contracts

### C1 — BodyParts3D asset manifest (lane A1)

Raw download lives outside the repo (scratch). Pipeline in `scripts/bp3d/`. Output:

- `public/models/bp3d/organs/<slug>.glb` — one organ, normalised to **FIT_SIZE 3.8**, one
  node per structure named `<organ-slug>__<structure-slug>` (kebab, double underscore),
  grouped under the organ root. Budget < 2 MB, < 150k triangles.
- `public/models/bp3d/body/<layer>.glb` — full-body layers in **atlas space**: `skin`,
  `skeleton`, `muscles`, `arteries`, `veins`, `nerves`, `lymphatic`, `organs` (every organ
  as a node named `<organ-slug>`, and its structures `<organ-slug>__<structure-slug>`
  beneath it where practical). Each layer lazy-loaded; all layers together ≤ 16 MB.
- `public/models/bp3d/manifest.json`:

```json
{
  "version": 1, "source": "BodyParts3D 4.0", "licence": "CC BY-SA 2.1 JP (treated as share-alike)",
  "attribution": ["BodyParts3D, © The Database Center for Life Science licensed under CC Attribution-Share Alike 2.1 Japan"],
  "atlasSpace": { "height": 10, "soles": -5, "crown": 5, "leftIsPositiveX": true, "anteriorIsPositiveZ": true },
  "organs": [{ "slug": "stomach", "file": "models/bp3d/organs/stomach.glb", "system": "digestive",
               "bytes": 0, "triangles": 0, "placement": { "position": [0,0,0], "size": 0, "rotation": [0,0,0] },
               "structures": [{ "node": "stomach__fundus", "name": "Fundus", "fma": ["FMA14561"], "anchor": [0,0,0] }] }],
  "layers": [{ "key": "skeleton", "file": "models/bp3d/body/skeleton.glb", "bytes": 0, "triangles": 0 }],
  "paths": { "systemicArterial": [[0,0,0]], "systemicVenous": [], "pulmonary": [], "airway": [],
             "digestive": [], "spinal": [], "urinary": [] },
  "illustrative": ["uterus"]
}
```

`placement` is computed from the real body frame (replaces hand-authored placements).
`anchor` is the structure centroid in the organ's FIT space (so dots still work).
`paths` are ordered polylines in atlas space used by the Living Body for flow particles.

### C2 — Organs and structures in the database (lane A5 + content lanes)

New organs are **published** once model + content exist. `model_path` →
`models/bp3d/organs/<slug>.glb`, `thumbnail_path` rendered by `models:thumbnails`.
Structures get `model_object_name` = the node name and `anchor_position` = manifest anchor,
so the F17 per-structure path (real hover, isolate) activates. `atlas_placement` for every
organ comes from the manifest.

### C3 — Localisation (lane A2)

- Locales: `en` (default), `bn`. `users.locale` (nullable). `SetLocale` middleware order:
  user → session → cookie → `Accept-Language` → `en`. `POST /locale {locale}`.
- **UI strings:** `lang/<locale>/ui/<namespace>.json`, one namespace per page/feature area,
  owned by that area's lane. `App\Support\I18n\TranslationCatalog` merges them; Inertia
  shares `locale`, `locales`, `messages` (current locale; English fallback merged in).
- **Frontend:** `resources/js/i18n/useI18n.ts` → `{ t(key, params?), locale, n(number, opts?),
  d(date, opts?), dir }`; missing key → English → the key itself. `LocaleSwitcher` in the
  shell. Bangla digits via `Intl` (`bn-BD`). Fonts: Noto Serif Bengali + Noto Sans Bengali
  (OFL), self-hosted, applied under `:lang(bn)`.
- **Content:** table `content_translations (translatable_type, translatable_id, locale,
  field, value)` unique on the first four. Trait `App\Models\Concerns\HasTranslations` with
  `translatable(): array`, `translated(string $field, ?string $locale = null)` (falls back to
  the base column) and scope `withTranslations(string $locale)` (eager load, no N+1).
  JSON fields are stored as JSON strings. Resources read `app()->getLocale()`; services take
  `string $locale` explicitly (invariant 1).
- Validation/auth messages: `lang/bn/*.php`.

### C4 — Body stories and conditions (lane A5)

- `organ_stories` (organ_id unique): `how_it_works` text, `needs` json
  `[{icon,title,detail}]`, `harms` json `[{icon,title,detail}]`, `communication` json
  `[{partner, channel: nerve|hormone|blood|lymph|mechanical, message}]`, `narration` text
  (first person, 80–140 words), `daily_numbers` json `[{label,value}]`.
- `organ_conditions`: `organ_id`, `slug`, `name`, `category` (lifestyle|disease|injury|ageing),
  `visual_preset` (C5 key), `intensity` (0–1 default), `target_structure` (node, nullable),
  `summary`, `causes` json, `signs` json, `prevention` json, `is_published`.
- All text/json fields translatable (C3). Content lives in
  `database/seeders/data/body/<organ-slug>/{en,bn}.php` (one directory per organ, owned by
  exactly one content lane); `BodyContentSeeder` (A5) loads every directory idempotently.
- Explore props gain `story` and `conditions`; `GET /api/v1/organs/{slug}/story`.

### C5 — Pathology visual presets (lane A4)

Framework-free module `resources/js/anatomy/pathology/`. Preset keys (content lanes use
only these): `tar-deposits`, `fatty-infiltration`, `nodular-scarring`, `enlargement`,
`atrophy`, `plaque-narrowing`, `stones`, `inflammation`, `clouding`, `ulceration`,
`demineralisation`, `fracture`, `tumour-mass`, `swelling`, `haemorrhage`, `discolouration`,
`cysts`, `thinning`. Viewer additions (additive to `types.ts`):
`applyCondition({ preset, intensity, target?, seed? })`, `clearCondition()`,
`setCompareMode({ enabled, split })` — split-screen: healthy left, condition right, on the
same model, draggable divider. Render-on-demand intact.

### C6 — Living Body (lane A3)

`resources/js/anatomy/living/`: `PhysiologyModel` (pure, deterministic, unit-tested; state:
heart rate, respiratory rate, blood pressure, SpO₂, glucose, core temperature, digestion
phase, bladder fill, adrenaline, insulin) with `step(dtSeconds)` and scenarios `rest`, `walk`,
`run`, `eat`, `sleep`, `smoking`, `stress`, `dehydrated`. `LivingBodyViewer(container, opts)`:
`load({ layers, organs, paths })`, `setScenario`, `setSpeed`, `play`/`pause`,
`setLayerVisible`, `setXray`, `selectOrgan`, `focusOrgan`, `on('vitals' | 'event' |
'organ:selected' | 'organ:hovered' | 'ready' | 'load:failed')`. Events carry i18n **keys**
and params (the library never localises). Visuals: heartbeat pulse synced to HR, lung +
diaphragm breathing synced to RR, blood particles along `paths` (arterial red, venous blue,
speed ∝ cardiac output), food bolus along the digestive path, nerve impulses along
`spinal`, hormone pulses between glands and targets, bladder filling. Continuous loop **only
while playing**; paused = render-on-demand. Composable bridge `useLivingBody.ts`.

### C7 — Narration (lane B-EXPLORE-HEALTH owns the composable)

`resources/js/composables/useNarration.ts`: `speak(text, locale)`, `stop()`, `speaking`,
`supported`, `hasVoiceFor(locale)`; picks `bn-BD`/`bn-IN` or `en-*` voices; captions
highlight the current sentence.

## 4. Waves and lanes

```
WAVE A  A1 asset core → A1-map ×3 (by system)   A2 i18n foundation → A5 content schema
        A3 living-body library                   A4 pathology library
WAVE B  content lanes ×6 (by system, EN+BN)      translate existing content ×2
        B-EXPLORE-HEALTH · B-LIVING-PAGE · B-ATLAS-V2 · B-TUTOR-BN
WAVE C  UI string conversion ×3 · integration · QA route groups · journey · final gates
```

Registry rule from handover 18 §3 still applies: the orchestrator owns `DatabaseSeeder`,
`config/navigation.php`, `bootstrap/providers.php`, `package.json`, `composer.json`, `.env`.
Lanes run only their own targeted tests; full regression runs at integration.

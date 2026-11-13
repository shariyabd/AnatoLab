# Body content — `database/seeders/data/body/<organ-slug>/`

One directory per organ (handover 19, contracts C2, C3, C4). Each directory has one owner,
a single content lane. `BodyContentSeeder` loads every directory on each `db:seed`. It is
idempotent, and it checks every file before it writes anything. A file that fails the checks
stops the seed and lists every problem found.

`stomach/` is the reference directory. Copy its structure.

```
data/body/
├── README.md              ← this file
├── _shared/bn.php         ← Bangla for body systems and achievements (optional)
├── stomach/en.php         ← English source
├── stomach/bn.php         ← Bangla translations
└── heart/bn.php           ← an existing organ may ship bn.php alone
```

## Two kinds of organ

| | New organ (a taxonomy draft row) | One of the nine published organs\* |
|---|---|---|
| `en.php` | **Required.** Keys: `organ`, `structures`, `story`, `conditions`, `lessons`, `questions`, all required | Optional. May contain **only** `story` and `conditions` |
| `bn.php` | Translates anything in its `en.php` | Translates the organ, structures, lessons, questions, missions and simulations already in the database, plus its own story and conditions |
| Published when | `en.php` exists **and** `public/models/bp3d/organs/<slug>.glb` exists | Already published |

\* `heart`, `lungs`, `brain`, `liver`, `kidneys`, `pancreas`, `intestine`, `eyeball`, `skin`
(`BodyContentSeeder::EXISTING_ORGANS`). Their copy, structures, lessons and questions stay in
the seeders that already own them (decision D3).

A new organ whose GLB is not on disk yet stays exactly as `BodyTaxonomySeeder` left it: a
draft, with nothing written. When the GLB arrives, the next `db:seed` publishes it. The seeder
then sets:

- `status` → published
- `model_path` → `models/bp3d/organs/<slug>.glb`, with format `glb`
- `thumbnail_path` → `images/organs/<slug>.webp`, rendered by `npm run models:thumbnails`. Until
  it is rendered, the card shows the accent colour.
- `atlas_placement` → the organ's `placement` in `public/models/bp3d/manifest.json`, when present
- each structure's `model_object_name` → its `node`, and its `anchor_position` → the
  manifest's `anchor` for that node. When a manifest row exists and does not list a node, that
  structure stays **unpublished**, because a hotspot with no geometry behind it is broken. With
  no manifest row at all, the seeder trusts the C1 node names and uses `anchor` from `en.php`,
  or `[0, 0, 0]` if none is given.

## `en.php` — every field

```php
return [
    'organ' => [                                   // new organs only
        'name' => 'Stomach',                       // required
        'scientific_name' => 'Gaster',             // optional, Latin, never translated
        'system' => 'digestive',                   // required, an existing body_systems.slug
        'tagline' => '…',                          // required, a few words
        'description' => '…',                      // required, 1–3 sentences
        'key_facts' => [                           // required, 4–6 of {icon, label, value}
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => '…'],
        ],
        'did_you_know' => '…',                     // required
        'medical_importance' => '…',               // required
        'accent_color' => '#b5654a',               // optional; defaults to the row's colour
    ],

    'structures' => [                              // new organs only, at least 1
        [
            'slug' => 'fundus',                    // kebab-case, unique in the organ
            'name' => 'Fundus',
            'taTerm' => 'Fundus gastricus',        // Terminologia Anatomica, or null
            'node' => 'stomach__fundus',           // MUST be "<organ>__<slug>" (C1) and in the GLB
            'description' => '…',
            'function' => '…',
            'location' => '…',
            'difficulty' => 1,                     // 1–3
            // 'anchor' => [x, y, z],              // optional; used only when the manifest lacks one
        ],
    ],

    'story' => [                                   // required for new organs
        'how_it_works' => '…',                     // one paragraph
        'needs' => [ ['icon' => 'clock', 'title' => '…', 'detail' => '…'] ],   // 4–6
        'harms' => [ ['icon' => 'flame', 'title' => '…', 'detail' => '…'] ],   // 4–6
        'communication' => [                       // 3–6
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => '…'],
        ],
        'narration' => '…',                        // FIRST PERSON, 80–140 words ("I am your …")
        'daily_numbers' => [ ['label' => '…', 'value' => '…'] ],              // 0–6, optional
    ],

    'conditions' => [                              // 2–4, required for new organs
        [
            'slug' => 'gastritis',                 // kebab-case, unique in the organ
            'name' => 'Gastritis',
            'category' => 'lifestyle',             // lifestyle | disease | injury | ageing
            'visual_preset' => 'inflammation',     // ONLY a C5 preset key (list below)
            'intensity' => 0.6,                    // 0–1, optional, default 0.6
            'target_structure' => 'stomach__body', // a node of this organ, or null (whole organ)
            'summary' => '…',
            'causes' => ['…'],                     // 1–8 sentences each
            'signs' => ['…'],
            'prevention' => ['…'],
        ],
    ],

    'lessons' => [ /* 1–2, new organs only */ ],
    'questions' => [ /* at least 10, new organs only */ ],
];
```

### Field notes

- **`communication.channel`** must be one of `nerve`, `hormone`, `blood`, `lymph` or
  `mechanical`. `organ` is the partner's organ slug when it is one (for example `esophagus`,
  `brain` or `liver`), so the page can link to it. Otherwise leave it as null (for example
  "bone marrow").
- **Icons** are names from `resources/js/Components/Atelier/iconPaths.ts`. Good choices include
  `clock`, `hourglass`, `droplet`, `moon`, `heart`, `alert`, `flame`, `x-circle`, `weight`,
  `dna`, `shield`, `zap`, `map-pin`, `ruler`, `layers` and `activity`. Unknown names fall back
  to a generic icon.
- **`visual_preset`** must be one of the C5 keys, and nothing else: `tar-deposits`,
  `fatty-infiltration`, `nodular-scarring`, `enlargement`, `atrophy`, `plaque-narrowing`,
  `stones`, `inflammation`, `clouding`, `ulceration`, `demineralisation`, `fracture`,
  `tumour-mass`, `swelling`, `haemorrhage`, `discolouration`, `cysts`, `thinning`. The picture
  is illustrative, generated from the healthy mesh (D4). The page labels it as illustrative in
  both languages.
- **Lessons** use the shape that `LessonSeeder` and `OrganLessonSeeder` read, without the
  `organ` key, which is implied: `slug`, `title`, `description`, `objective`, `difficulty` (a
  `DifficultyPreference`), `estimated_minutes` and `steps` (3–12). A `knowledge_check` step
  needs `payload.prompt`, `payload.reference` and a `question` holding `explanation` and 2–6
  `options`, exactly one of them `'correct' => true`. The seeder turns that question into a
  lesson-bound MCQ, and the step the client receives keeps only `{prompt, reference}`
  (invariant 4).
- **Questions** use the `QuestionBankSeeder` shape plus a required, stable **`key`** (for
  example `stomach.mcq.pepsin`), which `bn.php` translates by:
  - `mcq` needs `options`: 2–6 of `{value, label}`, exactly one correct.
  - `spatial` needs `answer`: one of this organ's structure slugs.
  - `short_answer` needs `metadata.rubric` with `accepted` and/or `required` phrase lists.
  - `metadata.hint` is optional.

## `bn.php` — translations only

Keyed by the English identifiers. Anything left out falls back to English, and so does an
empty string. Icons, channels, slugs, presets, option values and every answer key come from
English. `bn.php` cannot change them: the loader takes only the **prose** from a translated
list, position by position (`App\Support\I18n\LocalizedJson`).

```php
return [
    'organ' => ['name', 'tagline', 'description', 'key_facts' => [['label', 'value'], …],
                'did_you_know', 'medical_importance'],
    'structures' => ['fundus' => ['name', 'description', 'function', 'location']],
    'story' => ['how_it_works', 'needs' => [['title', 'detail'], …], 'harms' => […],
                'communication' => [['partner', 'message'], …], 'narration',
                'daily_numbers' => [['label', 'value'], …]],
    'conditions' => ['gastritis' => ['name', 'summary', 'causes' => […], 'signs' => […],
                                    'prevention' => […]]],
    'lessons' => ['<lesson-slug>' => [
        'title', 'description', 'objective',
        'steps' => [                               // same positions as the English steps
            ['title' => '…', 'payload' => [/* the prose keys of that step */]],
            // a knowledge_check step may also carry:
            // 'question' => ['explanation' => '…', 'options' => ['<value>' => '<label>']],
        ],
    ]],
    'questions' => ['<key or English stem>' => [
        'question', 'explanation', 'hint',
        'options' => ['<value>' => '<label>'],
        'rubric' => ['accepted' => ['…'], 'required' => ['…']],   // short answers
    ]],
    'missions' => ['<mission-slug>' => ['title', 'description',
                   'steps' => [['prompt', 'hint', 'explanation'], …]]],       // existing organs
    'simulations' => ['<simulation-slug>' => ['title', 'description', 'premise',
                      'configuration' => [/* same shape; labels and explanations */]]],
];
```

- **Questions** for the nine existing organs have no `key`. Key them by their exact English
  stem, the `question` text in `data/assessment/<organ>.php`. Lesson knowledge checks are
  translated through their lesson's `steps`.
- **Short-answer rubric.** The Bangla rubric is stored as `metadata.rubric_bn`, beside the
  English one and never sent to the browser. Answers written in Bangla are graded against it,
  falling back to the English rubric when there is none. English answers are accepted in
  either language. Write the stem of a word, not one inflected form: `পাইলোর` matches both
  `পাইলোরাস` and `পাইলোরিক`.
- **Narration** is first person and uses **আপনি** forms. The reference directory uses them,
  and so does the UI. Digits may be Bangla (`২–৪ ঘণ্টা`).
- `_shared/bn.php` holds `'systems' => ['<slug>' => ['name', 'description']]` and
  `'achievements' => ['<slug>' => ['name', 'description']]`.

A translation that names something which does not exist stops the seed. This covers a
structure slug, a condition slug, a lesson slug, a question key or stem, and an option value.
A typo fails the seed rather than quietly leaving English on the page.

## Checklist

Before you hand over an organ directory:

- [ ] The directory name is the organ's taxonomy slug.
- [ ] Every `node` is `<organ>__<structure-slug>` and appears in `public/models/bp3d/manifest.json`
      for this organ, or will once A1-map builds it.
- [ ] `key_facts` has 4–6 entries, `needs` 4–6, `harms` 4–6 and `communication` 3–6, and every
      channel is valid.
- [ ] The narration is first person and 80–140 English words. Read it aloud once.
- [ ] There are 2–4 conditions, every `visual_preset` is a C5 key, and every
      `target_structure` is one of this organ's nodes or null.
- [ ] There are 1–2 lessons, each knowledge check has exactly one correct option, and each
      `reference` is `<lesson-slug>.<something>`.
- [ ] There are at least 10 questions with unique `key`s and a mix of spatial, MCQ and short
      answer. Each spatial `answer` is one of the organ's structure slugs, and each short answer
      has a rubric.
- [ ] Facts are accurate and sourced from a standard anatomy or physiology text. There is no
      patient imagery and no medical advice beyond general prevention.
- [ ] `bn.php` translates every text field, including lesson steps, option labels, hints and a
      Bangla `rubric` for every short answer, and uses the English identifiers as keys.
- [ ] `./vendor/bin/pest --filter=BodyContentSeederTest` passes. The test
      "ships only body content that validates" checks every directory here.

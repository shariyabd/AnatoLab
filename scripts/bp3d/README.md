# BodyParts3D pipeline (`scripts/bp3d/`)

Handover 19, contract C1. Turns the BodyParts3D 4.0 archive (adopted 2026-09-26 under
CC BY-SA 2.1 JP, treated as share-alike — `docs/licence-log.md` §6, `docs/asset-register.md`
§7, rows BPD-01…03) into organ GLBs, full-body layers and `public/models/bp3d/manifest.json`.

## Source

The raw download never enters the repository. It lives in `$BP3D_SOURCE` (default
`~/.cache/anatolab/bp3d`):

```bash
node scripts/bp3d/fetch.mjs --source=<dir>     # both archives + the FMA index files
export BP3D_SOURCE=<dir>
```

Both archives are used: `partof_BP3D_4.0_obj_99` (1,258 elements) and
`isa_BP3D_4.0_obj_99` (2,234 elements — muscles, nerves, spleen, testis and more that the
part-of set lacks). Concept ids from either tree resolve to the union of their elements.

## Commands

```bash
node scripts/bp3d/build.mjs --group=<name> [--only=<slug>,…]   # organs in map/<name>.json
node scripts/bp3d/build.mjs --layers [--only=skin,skeleton]    # body layers
node scripts/bp3d/build.mjs --organs-layer                     # body/organs.glb from the organ GLBs
node scripts/bp3d/build.mjs --paths                            # Living Body flow networks
node scripts/bp3d/build.mjs --search='<regex>'                 # find concepts / elements by name
node scripts/bp3d/build.mjs --inspect=FMA7148,FJ2564           # what a token resolves to
node scripts/bp3d/verify.mjs                                   # budgets, naming, FIT, manifest ↔ files
node scripts/render-thumbnails.mjs --manifest=public/models/bp3d/manifest.json [--only=<slug>]
node scripts/bp3d/overview.mjs --out=<file.png> [--mode=flows] [--paths=digestive,…]  # x-ray QA render
```

**Order after any organ build:** `--organs-layer` (it reads the shipped organ GLBs), then
`--paths` (it reads the stomach and liver GLBs), then `verify.mjs`.

Add `--dry-run` to a build to resolve and list structures without writing anything.
FMA names and ids can be checked against the ontology with
`https://www.ebi.ac.uk/ols4/api/search?q=<name>&ontology=fma&exact=true` — do not guess them.

## Map files — `map/<group>.json`

One file per lane/group. The format, the shared-element rule and regions are documented
at the top of `lib/resolve.mjs`; the short version:

```json
{
  "organs": [
    {
      "slug": "stomach",
      "system": "digestive",
      "rootConcepts": ["FMA7148"],
      "structures": [
        { "slug": "left-gastric-artery", "name": "Left gastric artery", "concepts": ["FMA14768"] },
        {
          "slug": "cardia",
          "name": "Cardia",
          "fma": ["FMA14561"],
          "region": { "of": "FMA7148", "near": "FMA7131", "weight": -0.06 }
        },
        {
          "slug": "fundus",
          "name": "Fundus",
          "fma": ["FMA14559"],
          "region": { "of": "FMA7148", "seed": [0.82, 1.0, 0.35] }
        }
      ]
    }
  ]
}
```

- **Shared elements:** each element goes to exactly one structure — the one whose claiming
  token expands to the fewest elements; ties go to the structure listed first.
- **Regions** split an organ BodyParts3D models as one element, along clean planar cuts
  between seeds (`seed` = `[u, v, w]` in the `of` geometry's box, u right→left, v
  inferior→superior, w posterior→anterior; or `near` = the point closest to another concept).
- Optional per organ: `remainder`, `exclude`, `triangleBudget` (default 100k, never above
  150k), `byteBudget` (never above 2 MB), `refine` (subdivide + smooth a coarse source;
  `smoothing` sets its Taubin passes, default 6; `"subdivision": "loop"` rounds a very
  coarse closed source instead of keeping its facets),
  `illustrative` (procedural model, listed in the manifest's `illustrative`).
- `slug` must match `organs.slug` in `BodyTaxonomySeeder` / `AnatomySeeder` exactly.

## Outputs

| Path                                   | Space                           | Nodes                                       |
| -------------------------------------- | ------------------------------- | ------------------------------------------- |
| `public/models/bp3d/organs/<slug>.glb` | FIT (longest axis 3.8, centred) | `<slug>` → `<slug>__<structure>`            |
| `public/models/bp3d/body/<layer>.glb`  | atlas                           | `<layer>` → `<layer>__<part>`               |
| `public/models/bp3d/body/organs.glb`   | atlas                           | `organs` → `<slug>` → `<slug>__<structure>` |
| `scripts/bp3d/fragments/<group>.json`  | —                               | this group's manifest rows                  |
| `public/models/bp3d/manifest.json`     | —                               | merge of every fragment                     |

Atlas space: height 10, soles −5, crown +5, +x patient's left, +z anterior. The
BodyParts3D frame (+X left, +Y posterior, +Z up, mm) is mapped by a proper rotation
(`lib/atlas.mjs`), scaled by the skin's height.

## Body layers — `map/layers.json`

Each layer lists `concepts` (its element pool), `parts` (first match wins: `concepts`,
`match` = regex over the element's English name, and/or `zone` = atlas-space box on the
element's centre), a `fallback`, and `triangleBudget` / `byteBudget`. What BodyParts3D 4.0
does not segment at all — the spinal cord, peripheral nerves, lymph nodes, thoracic duct —
is drawn by `procedural` items (`lib/procedural.mjs`), placed from BodyParts3D landmarks
and flagged `illustrative` in the GLB and the manifest (register row PRC-01).

## The organs layer — `lib/organs-layer.mjs`

`body/organs.glb` is assembled from the **shipped organ GLBs**, placed back into atlas
space by each row's `placement` (atlas = position + p · size / FIT_SIZE). Node tree:
`organs` → `<slug>` (extras: `system`, `illustrative?`, `sex?`) → `<slug>__<structure>`.

- Organs another layer already draws are left out and listed in the layer row's
  `coveredBy` (`skull` → `skeleton`, `vascular-system` → `arteries`, …).
- A BodyParts3D element claimed by two organs is drawn once (fewest elements wins, ties to
  the earlier slug); duplicate procedural thyroid lobes in `parathyroid-glands` are dropped.
- The eyeball and ear (left only in their own GLBs) get a mirrored right side,
  `<slug>__mirror-<structure>` with extras `{ mirrorOf, side: "right" }`.
- The body is male (BodyParts3D); the female organs are included, illustrative, with
  `sex: "female"` on their organ node and layer-row entry, so a viewer can show one sex.
- Budget: `organsLayer` in `map/layers.json` (400k triangles, 6 MB), shared by structure
  size, not by source triangle count.

## Flow networks — `lib/path-networks.mjs`, `lib/paths.mjs`

`manifest.paths[key]` is one ordered polyline per key (atlas space, ≈ 0.03 units between
points, flow direction) — the principal route. `manifest.pathNetworks[key]` is the whole
network: `[{ id, name, join?: { start?: id, end?: id }, points }]`, `"main"` first and equal
to `paths[key]`. A branch with `join.start` begins exactly on a point of that polyline; one
with `join.end` ends exactly on one.

Vessels, the oesophagus, the gut and the airway follow their real meshes: a centreline by
geodesic level sets (rings of equal surface distance from the inflow end, averaged; the
shortest surface path to the goal picks the trunk at each branch). The small intestine's
55 loose pieces are ordered by `orderPieces` (open tour, or-opt + 2-opt). Chambers, lung
lobes and the stomach's regions are waypoints (element or structure centroids); nerve
routes reuse the nerves layer's procedural waypoints. Every point is checked to lie inside
the skin, by the build and again by `verify.mjs` against `body/skin.glb`.

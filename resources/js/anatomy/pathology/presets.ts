/**
 * The eighteen pathology presets (handover 19, contract C5).
 *
 * A preset is data, not code: which colours move, which surface pattern is
 * raised or cut into the organ, how the shape changes, and whether anything is
 * placed inside it. `materialPatch.ts` turns one of these into uniform values
 * for a single shared shader patch, so adding or retuning a preset never adds a
 * shader program.
 *
 * Every visual is **illustrative** and generated from the healthy mesh
 * (decision D4). Nothing here is patient imagery, and the host labels it so.
 *
 * Units: every distance is in FIT_SIZE pivot space (the organ's longest axis is
 * 3.8), which is the space anchors are authored in. Colours are sRGB hex and
 * converted to the renderer's linear working space when they become uniforms.
 */

import type { PathologyPreset } from '../types'

/** Every preset key, in the order C5 lists them. Content lanes use only these. */
export const PATHOLOGY_PRESET_KEYS = [
  'tar-deposits',
  'fatty-infiltration',
  'nodular-scarring',
  'enlargement',
  'atrophy',
  'plaque-narrowing',
  'stones',
  'inflammation',
  'clouding',
  'ulceration',
  'demineralisation',
  'fracture',
  'tumour-mass',
  'swelling',
  'haemorrhage',
  'discolouration',
  'cysts',
  'thinning',
] as const satisfies readonly PathologyPreset[]

/**
 * Relief cut into or raised from the surface. One integer in the shader, so
 * every preset runs through the same program.
 */
export const PATTERN_KIND = {
  none: 0,
  /** Packed domes separated by pale septa — cirrhotic nodules. */
  nodules: 1,
  /** Many small pits — porous, demineralised bone. */
  pits: 2,
  /** Ridged, deepening furrows — atrophy, widened sulci. */
  grooves: 3,
  /** Sparse bowls with a raised rim — ulcers. */
  craters: 4,
  /** Soft, irregular lumpiness. */
  lumpy: 5,
  /** Sparse raised plateaus — atheromatous plaques. */
  plaques: 6,
} as const

export type PatternKind = keyof typeof PATTERN_KIND

/** Where a preset concentrates when no target is given. */
export type RegionBias = 'whole' | 'upper' | 'anterior'

export type InclusionKind = 'stones' | 'cysts'

/** A colour and how strongly it is mixed in, 0–1. */
export interface ColourMix {
  readonly colour: string
  readonly amount: number
}

export interface PresetSpec {
  readonly key: PathologyPreset
  /** One line, English, for docs and debugging. The library never localises. */
  readonly look: string
  /** Organ slugs this reads well on. Advisory — any preset runs on any organ. */
  readonly suits: readonly string[]

  /** Whole-surface colour shifts. */
  readonly tint?: ColourMix
  readonly pale?: number
  readonly desaturate?: number
  readonly darken?: number

  /** Large soft blotches from fractal noise. */
  readonly mottle?: ColourMix & {
    /** Noise frequency, per FIT unit. */
    readonly scale: number
    /** Noise level (-1..1) the blotch edge sits at. Higher = fewer blotches. */
    readonly threshold: number
    readonly softness: number
  }

  /** Small scattered dots. */
  readonly speckle?: ColourMix & {
    readonly scale: number
    /** Dot radius as a fraction of one cell. */
    readonly size: number
    /** Share of cells that carry a dot, 0–1. */
    readonly density: number
  }

  readonly pattern?: {
    readonly kind: PatternKind
    readonly scale: number
    /** Shading relief, FIT units. Cheap and fine-grained. */
    readonly bump: number
    /** Real vertex displacement, FIT units — changes the silhouette. */
    readonly displace: number
    /** Colour in the recesses (pits, septa-side of nodules, crater bases, plaques). */
    readonly recess?: ColourMix
    /** Colour on cell borders or rims (septa, crater rims). */
    readonly edge?: ColourMix
  }

  readonly shape?: {
    /** Push along the normal, FIT units. Negative shrinks. */
    readonly swell?: number
    /** Scale about the subject's centre: 0.16 = 16 % larger. */
    readonly radial?: number
    /** Low-frequency uneven bulge along the normal, FIT units. */
    readonly bulge?: number
  }

  readonly surface?: {
    /** Added to roughness. Negative is glossier. */
    readonly roughness?: number
    /** Added to clearcoat — a wet or greasy film. */
    readonly clearcoat?: number
    /** Alpha removed, 0–1 — thinning, or a window onto inclusions. */
    readonly translucency?: number
    /** Fine surface grain, FIT units of relief. */
    readonly grain?: number
    readonly emissive?: ColourMix
  }

  /** An irregular mass raised from the surface. */
  readonly lump?: { readonly radius: number; readonly height: number; readonly colour: string }

  /** A crack line through the subject, with the far side offset. */
  readonly crack?: {
    readonly width: number
    readonly gap: number
    readonly shear: number
    readonly colour: string
    readonly halo: ColourMix
  }

  readonly inclusions?: InclusionKind

  /** Where the effect concentrates without a target. */
  readonly bias?: {
    readonly toward: RegionBias
    readonly amount: number
    readonly from: number
    readonly to: number
  }

  /** Radius of the effect around a single-mesh anchor, FIT units. */
  readonly regionRadius: number
}

const DEFAULT_REGION = 0.9

/**
 * The table. Each entry was tuned against the Tripo heart, lungs, liver,
 * kidneys and eyeball and the untextured per-structure fixture, in the
 * Playwright sheet described in the lane report.
 */
export const PATHOLOGY_PRESETS: Readonly<Record<PathologyPreset, PresetSpec>> = {
  'tar-deposits': {
    key: 'tar-deposits',
    look: 'Grey-black anthracotic mottling and pinpoint soot spots, heaviest in the upper lobes; the wet sheen goes dull.',
    suits: ['lungs', 'trachea', 'bronchi'],
    desaturate: 0.78,
    darken: 0.3,
    tint: { colour: '#57504e', amount: 0.62 },
    mottle: { colour: '#121010', amount: 0.92, scale: 2.1, threshold: -0.08, softness: 0.12 },
    speckle: { colour: '#050404', amount: 1, scale: 11, size: 0.38, density: 0.8 },
    surface: { roughness: 0.42, clearcoat: -0.3, grain: 0.005 },
    bias: { toward: 'upper', amount: 0.35, from: -0.7, to: 0.45 },
    regionRadius: DEFAULT_REGION,
  },
  'fatty-infiltration': {
    key: 'fatty-infiltration',
    look: 'Pale, yellowed and slightly swollen, with a greasy sheen and fine fat droplets.',
    suits: ['liver', 'heart', 'pancreas', 'muscles', 'kidneys'],
    pale: 0.42,
    desaturate: 0.05,
    tint: { colour: '#eac46a', amount: 0.52 },
    mottle: { colour: '#f5dc92', amount: 0.5, scale: 1.5, threshold: 0.0, softness: 0.32 },
    speckle: { colour: '#f7e7b0', amount: 0.55, scale: 24, size: 0.34, density: 0.7 },
    shape: { swell: 0.025, radial: 0.04 },
    surface: { roughness: -0.16, clearcoat: 0.6 },
    regionRadius: DEFAULT_REGION,
  },
  'nodular-scarring': {
    key: 'nodular-scarring',
    look: 'Bumpy surface of tan regenerative nodules divided by pale fibrous septa (cirrhosis, fibrosis).',
    suits: ['liver', 'lungs', 'kidneys', 'heart'],
    desaturate: 0.2,
    tint: { colour: '#c28b4c', amount: 0.58 },
    mottle: { colour: '#8d6232', amount: 0.3, scale: 1.2, threshold: 0.1, softness: 0.3 },
    pattern: {
      kind: 'nodules',
      scale: 8.5,
      bump: 0.028,
      displace: 0.03,
      edge: { colour: '#cdbb9c', amount: 0.62 },
    },
    shape: { radial: -0.05 },
    surface: { roughness: 0.16 },
    regionRadius: DEFAULT_REGION,
  },
  enlargement: {
    key: 'enlargement',
    look: 'The organ or target grows and rounds out, with a slight uneven bulge.',
    suits: ['heart', 'liver', 'spleen', 'thyroid', 'prostate', 'kidneys', 'lymph-nodes'],
    darken: 0.06,
    tint: { colour: '#b04a42', amount: 0.08 },
    shape: { radial: 0.17, bulge: 0.07, swell: 0.02 },
    surface: { roughness: -0.04 },
    regionRadius: 1.1,
  },
  atrophy: {
    key: 'atrophy',
    look: 'Shrunken, browner and drier, with deepened surface furrows (widened sulci on the brain).',
    suits: ['brain', 'muscles', 'kidneys', 'testes', 'thymus'],
    desaturate: 0.25,
    darken: 0.12,
    tint: { colour: '#9a6b4f', amount: 0.28 },
    pattern: {
      kind: 'grooves',
      scale: 2.6,
      bump: 0.035,
      displace: 0.06,
      recess: { colour: '#4b2d22', amount: 0.6 },
    },
    shape: { radial: -0.13 },
    surface: { roughness: 0.14, clearcoat: -0.1 },
    regionRadius: DEFAULT_REGION,
  },
  'plaque-narrowing': {
    key: 'plaque-narrowing',
    look: 'Raised yellow-white plaques across the vessel wall and a visibly thickened wall.',
    suits: ['heart', 'aorta', 'arteries', 'carotid', 'coronary-arteries'],
    mottle: { colour: '#d8b35f', amount: 0.3, scale: 2.2, threshold: 0.15, softness: 0.25 },
    pattern: {
      kind: 'plaques',
      scale: 4.6,
      bump: 0.014,
      displace: 0.018,
      recess: { colour: '#e9d292', amount: 0.85 },
    },
    shape: { swell: 0.035 },
    surface: { roughness: 0.1 },
    regionRadius: DEFAULT_REGION,
  },
  stones: {
    key: 'stones',
    look: 'Irregular yellow-brown stones inside the target, seen through a translucent window in the wall.',
    suits: ['kidneys', 'gallbladder', 'bladder', 'ureters', 'salivary-glands'],
    tint: { colour: '#caa191', amount: 0.08 },
    surface: { translucency: 0.5, roughness: -0.05 },
    inclusions: 'stones',
    regionRadius: 1.0,
  },
  inflammation: {
    key: 'inflammation',
    look: 'Angry red, congested and slightly swollen, with a wet gloss and pinpoint haemorrhages.',
    suits: ['appendix', 'stomach', 'pancreas', 'lungs', 'joints', 'skin', 'intestine'],
    desaturate: 0.1,
    tint: { colour: '#d2161f', amount: 0.66 },
    mottle: { colour: '#6a0710', amount: 0.62, scale: 3.0, threshold: 0.02, softness: 0.16 },
    speckle: { colour: '#4a040a', amount: 0.7, scale: 15, size: 0.32, density: 0.55 },
    shape: { swell: 0.045 },
    surface: {
      roughness: -0.25,
      clearcoat: 0.55,
      emissive: { colour: '#a3100f', amount: 0.3 },
    },
    regionRadius: 1.2,
  },
  clouding: {
    key: 'clouding',
    look: 'A milky, blue-white opacity over the front of the eye or the target (cataract).',
    suits: ['eyeball', 'lens', 'cornea'],
    pale: 0.55,
    desaturate: 0.65,
    tint: { colour: '#e8eef2', amount: 0.72 },
    mottle: { colour: '#ffffff', amount: 0.6, scale: 3.0, threshold: -0.1, softness: 0.3 },
    surface: {
      roughness: 0.35,
      emissive: { colour: '#dfe7ec', amount: 0.14 },
    },
    bias: { toward: 'anterior', amount: 1, from: 0.35, to: 0.85 },
    regionRadius: 0.55,
  },
  ulceration: {
    key: 'ulceration',
    look: 'Sparse dark-red craters with raised, inflamed rims.',
    suits: ['stomach', 'intestine', 'duodenum', 'skin', 'cornea', 'oesophagus'],
    tint: { colour: '#b8403a', amount: 0.14 },
    pattern: {
      kind: 'craters',
      scale: 2.2,
      bump: 0.045,
      displace: 0.06,
      recess: { colour: '#4e0a0d', amount: 0.96 },
      edge: { colour: '#c9463a', amount: 0.65 },
    },
    surface: { roughness: -0.1, clearcoat: 0.2 },
    regionRadius: DEFAULT_REGION,
  },
  demineralisation: {
    key: 'demineralisation',
    look: 'Paler, chalky bone riddled with small pits (osteoporosis).',
    suits: ['femur', 'vertebrae', 'pelvis', 'skull', 'skeleton', 'bones'],
    pale: 0.4,
    desaturate: 0.35,
    tint: { colour: '#ece2cc', amount: 0.3 },
    pattern: {
      kind: 'pits',
      scale: 9,
      bump: 0.026,
      displace: 0.016,
      recess: { colour: '#3e2f25', amount: 0.86 },
    },
    surface: { roughness: 0.32, clearcoat: -0.2 },
    regionRadius: DEFAULT_REGION,
  },
  fracture: {
    key: 'fracture',
    look: 'A jagged dark crack across the bone with the far fragment slightly offset, and bruising around it.',
    suits: ['femur', 'radius', 'ribs', 'skull', 'vertebrae', 'bones'],
    crack: {
      width: 0.07,
      gap: 0.035,
      shear: 0.05,
      colour: '#1a0303',
      halo: { colour: '#6e1f2c', amount: 0.75 },
    },
    regionRadius: 1.2,
  },
  'tumour-mass': {
    key: 'tumour-mass',
    look: 'An irregular, lobulated pale-tan lump raised from the surface.',
    suits: ['liver', 'lungs', 'brain', 'kidneys', 'breast', 'colon', 'pancreas', 'skin'],
    lump: { radius: 0.62, height: 0.4, colour: '#e6d3b3' },
    regionRadius: DEFAULT_REGION,
  },
  swelling: {
    key: 'swelling',
    look: 'Puffed-up and taut: the surface rounds out, pales and turns shiny.',
    suits: ['joints', 'brain', 'lymph-nodes', 'thyroid', 'skin', 'ankles'],
    pale: 0.2,
    tint: { colour: '#eaa79e', amount: 0.16 },
    shape: { swell: 0.09, bulge: 0.05, radial: 0.05 },
    surface: { roughness: -0.25, clearcoat: 0.42 },
    regionRadius: 1.0,
  },
  haemorrhage: {
    key: 'haemorrhage',
    look: 'Irregular dark-red blood patches with scattered pinpoint bleeds and a wet sheen.',
    suits: ['brain', 'lungs', 'eyeball', 'skin', 'intestine', 'liver'],
    darken: 0.12,
    tint: { colour: '#8e1a1f', amount: 0.3 },
    mottle: { colour: '#3a0306', amount: 0.94, scale: 1.6, threshold: 0.04, softness: 0.08 },
    speckle: { colour: '#4f060b', amount: 0.9, scale: 9, size: 0.34, density: 0.6 },
    surface: { roughness: -0.18, clearcoat: 0.35 },
    regionRadius: 1.2,
  },
  discolouration: {
    key: 'discolouration',
    look: 'A sallow yellow-grey cast with dusky bluish blotches.',
    suits: ['skin', 'liver', 'teeth', 'tongue', 'nails'],
    desaturate: 0.4,
    tint: { colour: '#a39447', amount: 0.58 },
    mottle: { colour: '#4f4c7c', amount: 0.62, scale: 1.3, threshold: -0.05, softness: 0.3 },
    surface: { roughness: 0.08 },
    regionRadius: 1.1,
  },
  cysts: {
    key: 'cysts',
    look: 'Translucent, fluid-filled bubbles of varied size domed out of the surface.',
    suits: ['kidneys', 'ovaries', 'liver', 'pancreas', 'breast', 'thyroid'],
    pale: 0.1,
    tint: { colour: '#e2c3a4', amount: 0.1 },
    inclusions: 'cysts',
    regionRadius: 1.1,
  },
  thinning: {
    key: 'thinning',
    look: 'A pale, stretched, see-through wall with vessels showing through it.',
    suits: ['aorta', 'arteries', 'heart', 'bladder', 'skin', 'cornea', 'bones'],
    pale: 0.06,
    desaturate: 0.1,
    tint: { colour: '#e7b0a8', amount: 0.12 },
    mottle: { colour: '#f3d4cf', amount: 0.2, scale: 2.0, threshold: 0.0, softness: 0.3 },
    pattern: {
      kind: 'grooves',
      scale: 1.8,
      bump: 0.004,
      displace: 0,
      recess: { colour: '#9c2f36', amount: 0.55 },
    },
    shape: { swell: -0.02 },
    surface: { translucency: 0.38, roughness: -0.12 },
    regionRadius: DEFAULT_REGION,
  },
}

export function isPathologyPreset(value: unknown): value is PathologyPreset {
  return typeof value === 'string' && value in PATHOLOGY_PRESETS
}

/**
 * The seed a preset uses when the caller gives none: stable per preset, so the
 * same condition always looks the same on the same organ.
 */
export function defaultSeed(preset: PathologyPreset): number {
  let hash = 2166136261
  for (let index = 0; index < preset.length; index += 1) {
    hash ^= preset.charCodeAt(index)
    hash = Math.imul(hash, 16777619)
  }
  return (hash >>> 0) % 100000
}

/** mulberry32 — small, fast, deterministic. Everything seeded goes through this. */
export function createRandom(seed: number): () => number {
  let state = (Math.floor(seed) ^ 0x9e3779b9) >>> 0
  return () => {
    state = (state + 0x6d2b79f5) >>> 0
    let t = state
    t = Math.imul(t ^ (t >>> 15), t | 1)
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61)
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

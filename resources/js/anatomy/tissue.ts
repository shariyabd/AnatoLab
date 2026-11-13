/**
 * Tissue materials for untextured, per-structure organs (handover 19).
 *
 * BodyParts3D ships geometry only: no UVs, no textures, and the pipeline's GLBs
 * carry one flat colour per body system (`digestive-tissue`, `bone-tissue`, …;
 * scripts/bp3d/lib/palette.mjs). Seen in the organ viewer at full size, a flat
 * system colour reads as painted plastic — the heart's aorta is the same dark
 * red as its ventricles and the vena cava.
 *
 * This module gives every structure its own `MeshPhysicalMaterial`, chosen by
 * the tissue it is made of, and a small procedural surface — fibres on muscle,
 * pits on bone, lobules on a gland, folds on a lining — generated in the shader
 * from object-space noise, because there are no UVs to hang a texture on. The
 * classification follows the thumbnail renderer's rules
 * (scripts/render-thumbnails.mjs `tissueMaterial`: vessels by name first, then
 * the system colour) and extends them to the tissue kinds a student needs to
 * tell apart.
 *
 * Only materials the pipeline produced are touched: their names end in
 * `-tissue`. A textured Tripo organ, a hand-made fixture or an unnamed
 * material is left exactly as it arrived.
 *
 * Pure three, no DOM, no framework (invariant 3).
 */

import {
  Box3,
  Color,
  DoubleSide,
  Mesh,
  MeshPhysicalMaterial,
  Vector3,
  Vector4,
  type Material,
  type Object3D,
  type WebGLRenderer,
} from 'three'

/** Bumped whenever the GLSL below changes, so stale cached programs are not reused. */
export const TISSUE_PROGRAM_KEY = 'anatolab-tissue-v1'

export const TISSUE_KINDS = [
  'muscle',
  'bone',
  'enamel',
  'cartilage',
  'ligament',
  'artery',
  'vein',
  'nerve',
  'neural',
  'gland',
  'mucosa',
  'lung',
  'fat',
  'fluid',
  'skin',
  'lymph',
] as const

export type TissueKind = (typeof TISSUE_KINDS)[number]

/** Surface pattern ids, mirrored in the GLSL `tsField`. */
const PATTERN = {
  smooth: 0,
  fibres: 1,
  pores: 2,
  lobules: 3,
  folds: 4,
  sponge: 5,
  sheath: 6,
  neural: 7,
  skin: 8,
} as const

/** How one kind of tissue looks: colour, finish, and its surface detail. */
export interface TissueLook {
  readonly color: string
  /** The colour the surface pattern drifts toward in its dark/light phase. */
  readonly mottleColor: string
  readonly mottle: number
  readonly pattern: number
  /** Noise frequency in object (FIT) units. */
  readonly scale: number
  /** Bump height; 0 turns the relief off. */
  readonly bump: number
  readonly roughness: number
  /** How far the pattern moves roughness either side of `roughness`. */
  readonly roughnessVariation: number
  readonly clearcoat: number
  readonly clearcoatRoughness: number
  readonly sheen: number
  readonly sheenColor: string
  /** Below 1 makes the structure see-through (fluids, the cornea). */
  readonly opacity: number
}

const LOOKS: Record<TissueKind, TissueLook> = {
  // Skeletal and cardiac muscle: deep red-brown, fine fibres along the long axis.
  muscle: look(
    '#8f3129',
    '#5e1d19',
    0.3,
    PATTERN.fibres,
    5,
    0.004,
    0.5,
    0.16,
    0.35,
    0.45,
    0.35,
    '#e0928a',
  ),
  // Dry bone: ivory with a faint yellow cast and small pits.
  bone: look(
    '#e3d3b1',
    '#c4ab80',
    0.28,
    PATTERN.pores,
    5,
    0.002,
    0.72,
    0.1,
    0.05,
    0.7,
    0.1,
    '#fff4dc',
  ),
  enamel: look(
    '#f3eee0',
    '#d8cdb0',
    0.15,
    PATTERN.smooth,
    6,
    0,
    0.3,
    0.05,
    0.6,
    0.15,
    0,
    '#ffffff',
  ),
  // Hyaline cartilage: bluish-white and glassy.
  cartilage: look(
    '#cfdcd8',
    '#a9bfc0',
    0.22,
    PATTERN.sheath,
    4,
    0.002,
    0.38,
    0.08,
    0.55,
    0.2,
    0.25,
    '#f2fbff',
  ),
  // Ligament and tendon: glistening silvery white, fibre grain.
  ligament: look(
    '#ebe1cb',
    '#c7b793',
    0.25,
    PATTERN.sheath,
    5,
    0.0025,
    0.4,
    0.1,
    0.5,
    0.25,
    0.35,
    '#fffaf0',
  ),
  // Arteries red, veins blue — the atlas convention every textbook uses.
  artery: look(
    '#b3302b',
    '#7e1b18',
    0.18,
    PATTERN.sheath,
    4,
    0.0015,
    0.36,
    0.08,
    0.55,
    0.2,
    0.2,
    '#ff9d90',
  ),
  vein: look(
    '#3d5a9e',
    '#27396b',
    0.18,
    PATTERN.sheath,
    4,
    0.0015,
    0.36,
    0.08,
    0.55,
    0.2,
    0.2,
    '#9fb4ff',
  ),
  // Peripheral nerve: creamy yellow, fascicles along its length.
  nerve: look(
    '#e6cf7a',
    '#bfa04b',
    0.22,
    PATTERN.sheath,
    6,
    0.002,
    0.45,
    0.1,
    0.35,
    0.3,
    0.3,
    '#fff3c4',
  ),
  // Brain and cord: pinkish grey, soft.
  neural: look(
    '#d8b3a5',
    '#b38a80',
    0.28,
    PATTERN.neural,
    3,
    0.003,
    0.5,
    0.12,
    0.4,
    0.3,
    0.3,
    '#ffe1d6',
  ),
  // Solid organ parenchyma: lobules under a thin wet capsule.
  gland: look(
    '#b86d5c',
    '#8b4638',
    0.26,
    PATTERN.lobules,
    4.5,
    0.0025,
    0.42,
    0.12,
    0.55,
    0.22,
    0.25,
    '#ffc2b3',
  ),
  // Hollow-organ walls and linings: pink, soft folds, wet.
  mucosa: look(
    '#c9716a',
    '#99463f',
    0.22,
    PATTERN.folds,
    3.5,
    0.003,
    0.38,
    0.12,
    0.6,
    0.18,
    0.35,
    '#ffb8ae',
  ),
  // Lung: salmon pink, spongy and matte.
  lung: look(
    '#d9958e',
    '#b56a66',
    0.32,
    PATTERN.sponge,
    7,
    0.003,
    0.62,
    0.14,
    0.2,
    0.45,
    0.4,
    '#ffd2cc',
  ),
  fat: look(
    '#e8c66d',
    '#caa445',
    0.28,
    PATTERN.lobules,
    5,
    0.004,
    0.45,
    0.1,
    0.4,
    0.25,
    0.3,
    '#fff0b5',
  ),
  // Clear fluid and transparent media.
  fluid: look(
    '#e8eef2',
    '#c9d6de',
    0.1,
    PATTERN.smooth,
    3,
    0,
    0.12,
    0.02,
    0.9,
    0.05,
    0,
    '#ffffff',
    0.38,
  ),
  // Skin: a warm medium-brown tone, fine pores.
  skin: look(
    '#b98468',
    '#9a6a52',
    0.22,
    PATTERN.skin,
    6,
    0.0025,
    0.6,
    0.12,
    0.15,
    0.5,
    0.45,
    '#ffd9c2',
  ),
  // Lymphatic vessels, ducts and nodes: the atlas green.
  lymph: look(
    '#93b07c',
    '#6a8a57',
    0.22,
    PATTERN.lobules,
    5,
    0.002,
    0.45,
    0.1,
    0.45,
    0.25,
    0.25,
    '#e4f5d6',
  ),
}

function look(
  color: string,
  mottleColor: string,
  mottle: number,
  pattern: number,
  scale: number,
  bump: number,
  roughness: number,
  roughnessVariation: number,
  clearcoat: number,
  clearcoatRoughness: number,
  sheen: number,
  sheenColor: string,
  opacity = 1,
): TissueLook {
  return {
    color,
    mottleColor,
    mottle,
    pattern,
    scale,
    bump,
    roughness,
    roughnessVariation,
    clearcoat,
    clearcoatRoughness,
    sheen,
    sheenColor,
    opacity,
  }
}

// ------------------------------------------------------------ classification

/** Structure-name rules, first match wins. Tested against the slug after `__`. */
const NAME_RULES: ReadonlyArray<readonly [RegExp, TissueKind]> = [
  [/teeth|tooth/, 'enamel'],
  // Pulmonary trunk and vessels carry deoxygenated blood out of the heart;
  // anatomy atlases draw them blue, and so do we.
  [/vena|venae|vein|jugular|portal|sinus|pulmonary-trunk|pulmonary-vessels/, 'vein'],
  [/arter|aorta|carotid/, 'artery'],
  [/thoracic-duct|lymphatic|cisterna|lymph-node|lymph/, 'lymph'],
  // `duct` as its own word: a bare /duct/ also matches `adductor`, a muscle.
  [/ureter|urethra|(^|[-_])ducts?($|-)|canal$|tube$/, 'mucosa'],
  [/nerve|plexus|cauda-equina|filum|optic|chiasm/, 'nerve'],
  [/vitreous|cornea|^lens$|third-ventricle|follicle/, 'fluid'],
  [/cartilage|menisc|disc|epiglottis|trachea|bronch|carina/, 'cartilage'],
  [/ligament|tendon|retinaculum|membranes|taeniae|zonule|eardrum/, 'ligament'],
  [
    /bone|femur|tibia|fibula|patella|humerus|scapula|radius|ulna|rib|vertebra|sacrum|ilium|ischium|pubis|carpal|metacarp|phalang|mandible|maxilla|sternum|manubrium|xiphoid|^atlas$|^axis$|vomer|malleus|incus|stapes|hyoid|coccyx|clavicle|cochlea|semicircular/,
    'bone',
  ],
  [
    /muscle|brachialis|triceps|glossus|piriformis|obturator|thenar|lumbrical|pelvic-floor|adductor|-dome$|-crus$|sphincter|hiatus|caval-opening/,
    'muscle',
  ],
]

/** What the pipeline's material name says, when the name alone did not. */
const MATERIAL_KINDS: Readonly<Record<string, TissueKind>> = {
  muscle: 'muscle',
  bone: 'bone',
  teeth: 'enamel',
  cartilage: 'cartilage',
  disc: 'cartilage',
  ligament: 'ligament',
  peritoneum: 'ligament',
  artery: 'artery',
  vein: 'vein',
  skin: 'skin',
  erectile: 'muscle',
  glans: 'mucosa',
  gland: 'gland',
  vesicle: 'gland',
  mucosa: 'mucosa',
  uterus: 'muscle',
  vagina: 'mucosa',
  tube: 'mucosa',
  fimbria: 'mucosa',
  ovary: 'gland',
  testis: 'gland',
  epididymis: 'gland',
  follicle: 'fluid',
  'corpus-luteum': 'gland',
}

/** The organ's own tissue when neither name decided. */
const ORGAN_KINDS: Readonly<Record<string, TissueKind>> = {
  brain: 'neural',
  'pineal-gland': 'neural',
  'pituitary-gland': 'gland',
  'spinal-cord': 'nerve',
  'peripheral-nerves': 'nerve',
  heart: 'muscle',
  diaphragm: 'muscle',
  penis: 'muscle',
  lungs: 'lung',
  skin: 'skin',
  stomach: 'mucosa',
  intestine: 'mucosa',
  esophagus: 'mucosa',
  'urinary-bladder': 'mucosa',
  tongue: 'mucosa',
  tonsils: 'gland',
  eyeball: 'ligament',
  ear: 'skin',
  nose: 'cartilage',
  larynx: 'cartilage',
  'vascular-system': 'artery',
  'lymphatic-system': 'lymph',
}

/**
 * Specimen colours for organs whose tissue has its own recognisable colour:
 * liver is not kidney, and neither is the default gland colour.
 */
const ORGAN_COLOURS: Readonly<Record<string, string>> = {
  liver: '#7d3226',
  spleen: '#6c2a3a',
  kidneys: '#7e3a2e',
  pancreas: '#d7a487',
  'thyroid-gland': '#9a3c34',
  'parathyroid-glands': '#b9793f',
  'adrenal-glands': '#c68a3c',
  'salivary-glands': '#d4a38c',
  thymus: '#d4a79a',
  'pituitary-gland': '#c88b78',
  'prostate-gland': '#c48b76',
  testes: '#e2c7b8',
  ovaries: '#e3c9bd',
  tonsils: '#c5706f',
  stomach: '#c46f64',
  intestine: '#d48b7d',
  esophagus: '#b75e55',
  'urinary-bladder': '#d9a492',
  tongue: '#c25f5e',
  'uterine-tubes': '#d38c86',
  uterus: '#b8655f',
  vagina: '#c97b7c',
  heart: '#8a2c28',
}

/** Individual structures with a colour of their own. Keyed `<organ>__<structure>`. */
const STRUCTURE_COLOURS: ReadonlyArray<readonly [RegExp, string]> = [
  [/^liver__gallbladder$/, '#4f6b3a'],
  [/^liver__bile-ducts$/, '#8c9340'],
  [/^brain__corpus-callosum$/, '#efe5da'],
  [/^brain__(midbrain|pons|medulla-oblongata)$/, '#e2cbbd'],
  [/thalamus/, '#c9a397'],
  [/^eyeball__sclera$/, '#f1ece5'],
  [/^eyeball__iris$/, '#5f3f27'],
  [/^eyeball__retina$/, '#c85b49'],
  [/^eyeball__choroid$/, '#5a2826'],
  [/^eyeball__macula$/, '#b98a3d'],
  [/^ovaries__corpus-luteum$/, '#d9a93c'],
  [/^ovaries__ovarian-follicles$/, '#e9d9a8'],
  [/^penis__glans-penis$/, '#c67673'],
  [/^penis__(bulb-of-penis|corpus-spongiosum|.*corpus-cavernosum)$/, '#b27366'],
  [/^uterus__cervix$/, '#d79a91'],
  [/^pineal-gland__pineal-body$/, '#b98272'],
  [/^pituitary-gland__hypothalamus$/, '#d4b0a3'],
  [/^parathyroid-glands__thyroid-/, '#9a3c34'],
  [/ureter/, '#e0b9a9'],
  [/^(pancreas__pancreatic-duct|salivary-glands__.*ducts)$/, '#e4cdb0'],
  [/^prostate-gland__.*seminal-vesicle$/, '#d3a88f'],
  [/^intestine__(caecum|appendix|.*colon|rectum|anal-canal)$/, '#c7978a'],
  [
    /^spinal-cord__(cervical-part|thoracic-part|lumbar-part|conus-medullaris|filum-terminale)$/,
    '#ece0cf',
  ],
  [/^parathyroid-glands__.*parathyroid$/, '#c08447'],
  [/^thymus__left-brachiocephalic-vein$/, LOOKS.vein.color],
  [/^lymphatic-system__spleen$/, '#6c2a3a'],
  [/^lymphatic-system__thymus$/, '#d4a79a'],
  [/^tonsils__(tongue|uvula)$/, '#c25f5e'],
  [/^testes__.*epididymis/, '#b67c6d'],
  [/^heart__mitral-valve$/, '#e8d7c2'],
  [/^ear__eardrum$/, '#dcc9b6'],
]

/** Kind overrides for single structures the rules above get wrong. */
const STRUCTURE_KINDS: ReadonlyArray<readonly [RegExp, TissueKind]> = [
  [/^skin__/, 'skin'],
  [/^lymphatic-system__spleen$/, 'gland'],
  [/^lymphatic-system__thymus$/, 'gland'],
  [/^heart__mitral-valve$/, 'ligament'],
  [/^eyeball__(iris|retina|choroid|macula)$/, 'mucosa'],
  [/^eyeball__ciliary-zonule$/, 'ligament'],
  [/^ear__(auricle|ear-canal)$/, 'skin'],
  [/^ear__auditory-tube$/, 'mucosa'],
  [/^nose__inferior-nasal-conchae$/, 'mucosa'],
  [/^larynx__vocal-folds$/, 'ligament'],
  [/^thymus__(?!.*vein)/, 'gland'],
  [/^tonsils__(tongue|uvula)$/, 'mucosa'],
  [/^brain__/, 'neural'],
  [/^pineal-gland__(pineal-body|habenula)$/, 'gland'],
  [/^pituitary-gland__(anterior-lobe|pars-intermedia|posterior-lobe|infundibulum)$/, 'gland'],
  [/^pituitary-gland__(hypothalamus|mammillary-bodies)$/, 'neural'],
  [/^spinal-cord__(spinal-nerves|cauda-equina)$/, 'nerve'],
  [/^spinal-cord__/, 'neural'],
  [/^intestine__taeniae-coli$/, 'ligament'],
]

export interface TissueClassification {
  readonly kind: TissueKind
  readonly color: string
}

/**
 * Which tissue a structure is made of, and the colour it should be drawn in.
 *
 * `node` is the GLB node name, `<organ-slug>__<structure-slug>` by the C1
 * contract; `materialName` is the pipeline's `<something>-tissue` name. Order:
 * a hand override for the structure, its name (vessels and nerves first, as the
 * thumbnail renderer does), what the material says, then the organ's default.
 */
export function classifyTissue(node: string, materialName = ''): TissueClassification {
  const split = node.indexOf('__')
  const organ = split > 0 ? node.slice(0, split) : ''
  const structure = split > 0 ? node.slice(split + 2) : node
  const material = materialName.replace(/-tissue$/, '')

  const kind =
    STRUCTURE_KINDS.find(([pattern]) => pattern.test(node))?.[1] ??
    NAME_RULES.find(([pattern]) => pattern.test(structure))?.[1] ??
    MATERIAL_KINDS[material] ??
    ORGAN_KINDS[organ] ??
    'gland'

  const own = STRUCTURE_COLOURS.find(([pattern]) => pattern.test(node))?.[1]
  const organColour =
    kind === 'gland' ||
    kind === 'mucosa' ||
    (kind === 'muscle' && organ !== '' && organ in ORGAN_COLOURS)
      ? ORGAN_COLOURS[organ]
      : undefined

  return { kind, color: own ?? organColour ?? LOOKS[kind].color }
}

export function tissueLook(kind: TissueKind): TissueLook {
  return LOOKS[kind]
}

/** Small, stable hash of a string → 0…1, for per-structure variation. */
export function hash01(text: string): number {
  let h = 2166136261
  for (let i = 0; i < text.length; i++) h = Math.imul(h ^ text.charCodeAt(i), 16777619)
  return ((h >>> 0) % 10000) / 10000
}

// ------------------------------------------------------------------ uniforms

interface TissueUniforms {
  readonly tsParams: { value: Vector4 }
  readonly tsMottleColour: { value: Color }
  readonly tsAxis: { value: Vector3 }
  readonly tsSurface: { value: Vector4 }
}

const TISSUE_UNIFORM_NAMES = ['tsParams', 'tsMottleColour', 'tsAxis', 'tsSurface'] as const

/** The uniforms each tissue material draws from. Not in userData: that is JSON-cloned. */
const tissueUniforms = new WeakMap<Material, TissueUniforms>()

export function isTissueMaterial(material: Material): boolean {
  return tissueUniforms.has(material)
}

/** The tissue kind a material was built for, or null. */
export function tissueKindOf(material: Material): TissueKind | null {
  const kind = (material.userData as { tissueKind?: unknown }).tissueKind
  return typeof kind === 'string' && (TISSUE_KINDS as readonly string[]).includes(kind)
    ? (kind as TissueKind)
    : null
}

// --------------------------------------------------------------------- GLSL

const GLSL_COMMON = /* glsl */ `
uniform vec4 tsParams;
uniform vec3 tsMottleColour;
uniform vec3 tsAxis;
uniform vec4 tsSurface;
varying vec3 vTsPos;

uvec3 tsHashU(uvec3 v) {
  v = v * 1664525u + 1013904223u;
  v.x += v.y * v.z; v.y += v.z * v.x; v.z += v.x * v.y;
  v ^= v >> 16u;
  v.x += v.y * v.z; v.y += v.z * v.x; v.z += v.x * v.y;
  return v;
}

vec3 tsHash(vec3 cell) {
  uvec3 u = tsHashU(uvec3(ivec3(cell) + ivec3(32768)));
  return vec3(u) * (1.0 / 4294967295.0);
}

float tsCorner(vec3 i, vec3 f, vec3 o) {
  return dot(tsHash(i + o) * 2.0 - 1.0, f - o);
}

float tsNoise(vec3 p) {
  vec3 i = floor(p);
  vec3 f = p - i;
  vec3 u = f * f * f * (f * (f * 6.0 - 15.0) + 10.0);
  float x00 = mix(tsCorner(i, f, vec3(0.0, 0.0, 0.0)), tsCorner(i, f, vec3(1.0, 0.0, 0.0)), u.x);
  float x10 = mix(tsCorner(i, f, vec3(0.0, 1.0, 0.0)), tsCorner(i, f, vec3(1.0, 1.0, 0.0)), u.x);
  float x01 = mix(tsCorner(i, f, vec3(0.0, 0.0, 1.0)), tsCorner(i, f, vec3(1.0, 0.0, 1.0)), u.x);
  float x11 = mix(tsCorner(i, f, vec3(0.0, 1.0, 1.0)), tsCorner(i, f, vec3(1.0, 1.0, 1.0)), u.x);
  return mix(mix(x00, x10, u.y), mix(x01, x11, u.y), u.z) * 1.5;
}

float tsFbm(vec3 p) {
  float sum = 0.0;
  float amplitude = 0.55;
  for (int octave = 0; octave < 3; octave++) {
    sum += amplitude * tsNoise(p);
    p = p * 2.07 + vec3(13.1, 7.3, 3.7);
    amplitude *= 0.5;
  }
  return sum;
}

// x: F1, y: F2 of a jittered cell grid.
vec2 tsCells(vec3 p) {
  vec3 i = floor(p);
  vec3 f = p - i;
  float f1 = 8.0;
  float f2 = 8.0;
  for (int z = -1; z <= 1; z++) {
    for (int y = -1; y <= 1; y++) {
      for (int x = -1; x <= 1; x++) {
        vec3 g = vec3(float(x), float(y), float(z));
        vec3 h = tsHash(i + g);
        float d = length(g + 0.15 + 0.7 * h - f);
        if (d < f1) { f2 = f1; f1 = d; }
        else if (d < f2) { f2 = d; }
      }
    }
  }
  return vec2(f1, f2);
}

// How much of the detail the pixel grid can show: 1 up close, fading to 0
// once one noise cycle is smaller than a few pixels. Without it the relief
// aliases into pepper-like speckle on a zoomed-out organ.
float tsDetail(vec3 p) {
  float cyclesPerPixel = length(fwidth(p)) * tsParams.y * 3.0;
  return 1.0 - smoothstep(0.25, 0.8, cyclesPerPixel);
}

// x: relief height (about -1..1), y: tone 0..1 for the mottle colour.
vec2 tsField(vec3 p) {
  int kind = int(tsParams.x + 0.5);
  vec3 q = p * tsParams.y + tsSurface.y;
  vec3 axis = normalize(tsAxis + vec3(1e-4));
  float h = 0.0;
  float tone = 0.5 + 0.5 * tsNoise(q * 0.35);
  if (kind == 1) {
    vec3 along = axis * dot(q, axis);
    vec3 across = q - along;
    float f = tsNoise(across * 1.8 + along * 0.08);
    float g = tsNoise(across * 3.6 + along * 0.16);
    h = 0.65 * f + 0.35 * g;
    tone = smoothstep(-0.5, 0.7, f) * 0.7 + 0.3 * (0.5 + 0.5 * tsNoise(q * 0.3));
  } else if (kind == 2) {
    vec2 c = tsCells(q * 1.2);
    float pit = 1.0 - smoothstep(0.05, 0.2, c.x);
    h = -pit * 0.5 + 0.5 * tsNoise(q * 0.7);
    tone = 0.5 + 0.5 * tsFbm(q * 0.28);
  } else if (kind == 3) {
    vec2 c = tsCells(q);
    float edge = 1.0 - smoothstep(0.02, 0.16, c.y - c.x);
    h = -edge * 0.8 + 0.2 * tsNoise(q * 2.0);
    tone = clamp(edge * 0.7 + 0.3 * (0.5 + 0.5 * tsNoise(q * 0.45)), 0.0, 1.0);
  } else if (kind == 4) {
    float n = tsFbm(q);
    float fold = 1.0 - abs(tsNoise(q * 0.9 + vec3(n)));
    h = fold * fold * 0.85 + 0.15 * tsNoise(q * 2.5);
    tone = clamp(0.5 + 0.6 * n, 0.0, 1.0);
  } else if (kind == 5) {
    vec2 c = tsCells(q * 1.2);
    h = smoothstep(0.0, 0.4, c.x) * 0.7 + 0.3 * tsNoise(q * 2.3);
    tone = clamp(0.5 + 0.7 * tsFbm(q * 0.18), 0.0, 1.0);
  } else if (kind == 6) {
    vec3 along = axis * dot(q, axis);
    vec3 across = q - along;
    h = 0.6 * tsNoise(across * 2.2 + along * 0.15) + 0.4 * tsNoise(q * 3.0);
    tone = 0.5 + 0.5 * tsNoise(q * 0.25);
  } else if (kind == 7) {
    float n = tsFbm(q);
    h = n * 0.7;
    tone = clamp(0.5 + 0.6 * tsFbm(q * 0.35 + 7.0), 0.0, 1.0);
  } else if (kind == 8) {
    vec2 c = tsCells(q * 1.6);
    float pore = 1.0 - smoothstep(0.03, 0.13, c.x);
    h = -pore * 0.55 + 0.45 * tsNoise(q * 1.4);
    tone = clamp(0.5 + 0.6 * tsFbm(q * 0.12), 0.0, 1.0);
  }
  return vec2(h, tone);
}
`

const GLSL_VERTEX_COMMON = /* glsl */ `
varying vec3 vTsPos;
`

/** After `#include <project_vertex>`: object space, so the pattern rides the model. */
const GLSL_VERTEX = /* glsl */ `
vTsPos = transformed;
`

/** After `#include <color_fragment>`. */
const GLSL_COLOUR = /* glsl */ `
vec2 tsF = tsField(vTsPos);
float tsD = tsDetail(vTsPos);
// Up close the full pattern; far away only its broad tone survives.
diffuseColor.rgb = mix(diffuseColor.rgb, tsMottleColour, tsParams.w * mix(0.5, tsF.y, tsD));
diffuseColor.rgb *= 1.0 - 0.05 * clamp(-tsF.x, 0.0, 1.0) * tsD * step(0.001, tsParams.z);
`

/** After `#include <roughnessmap_fragment>`. */
const GLSL_ROUGHNESS = /* glsl */ `
roughnessFactor = clamp(roughnessFactor + tsSurface.x * (tsF.y - 0.5) * 2.0, 0.05, 1.0);
`

/** After `#include <normal_fragment_maps>`: derivative bump, no UVs or tangents needed. */
const GLSL_NORMAL = /* glsl */ `
if (tsParams.z > 0.0) {
  float tsHeight = tsParams.z * tsF.x * tsD;
  vec3 tsSigmaX = dFdx(-vViewPosition);
  vec3 tsSigmaY = dFdy(-vViewPosition);
  vec3 tsR1 = cross(tsSigmaY, normal);
  vec3 tsR2 = cross(normal, tsSigmaX);
  float tsDet = dot(tsSigmaX, tsR1) * faceDirection;
  vec2 tsDh = vec2(dFdx(tsHeight), dFdy(tsHeight));
  vec3 tsGrad = sign(tsDet) * (tsDh.x * tsR1 + tsDh.y * tsR2);
  vec3 tsBumped = abs(tsDet) * normal - tsGrad;
  if (dot(tsBumped, tsBumped) > 1e-12) normal = normalize(tsBumped);
}
`

/** A shader object as `onBeforeCompile` receives it; only these fields are touched. */
export interface TissuePatchableShader {
  vertexShader: string
  fragmentShader: string
  uniforms: Record<string, { value: unknown }>
}

function injectAfter(source: string, include: string, code: string): string {
  const token = `#include <${include}>`
  if (!source.includes(token)) return source
  return source.replace(token, `${token}\n${code}`)
}

/**
 * Splices the tissue GLSL into a shader. Pure string work. A shader missing an
 * injection point is left alone rather than half-patched: the declarations
 * would dangle.
 */
export function patchTissueShader(shader: TissuePatchableShader, material: Material): boolean {
  const uniforms = tissueUniforms.get(material)
  if (uniforms === undefined) return false

  const vertexOk =
    shader.vertexShader.includes('#include <common>') &&
    shader.vertexShader.includes('#include <project_vertex>')
  const fragmentOk =
    shader.fragmentShader.includes('#include <common>') &&
    shader.fragmentShader.includes('#include <color_fragment>') &&
    shader.fragmentShader.includes('#include <normal_fragment_maps>') &&
    shader.fragmentShader.includes('#include <roughnessmap_fragment>')

  if (!vertexOk || !fragmentOk) return false

  for (const name of TISSUE_UNIFORM_NAMES) shader.uniforms[name] = uniforms[name]

  shader.vertexShader = injectAfter(shader.vertexShader, 'common', GLSL_VERTEX_COMMON)
  shader.vertexShader = injectAfter(shader.vertexShader, 'project_vertex', GLSL_VERTEX)

  let fragment = injectAfter(shader.fragmentShader, 'common', GLSL_COMMON)
  fragment = injectAfter(fragment, 'color_fragment', GLSL_COLOUR)
  fragment = injectAfter(fragment, 'roughnessmap_fragment', GLSL_ROUGHNESS)
  fragment = injectAfter(fragment, 'normal_fragment_maps', GLSL_NORMAL)
  shader.fragmentShader = fragment

  return true
}

function onBeforeCompileTissue(
  this: Material,
  shader: TissuePatchableShader,
  _renderer: WebGLRenderer,
): void {
  patchTissueShader(shader, this)
}

function tissueProgramKey(): string {
  return TISSUE_PROGRAM_KEY
}

/**
 * Installs the tissue patch on a material in place. Its own `clone()` carries
 * the patch (sharing the uniforms), so the per-structure hover highlight —
 * which clones whatever a mesh is wearing — keeps the surface detail, and so
 * does the pathology library's copy.
 */
function installTissue<M extends Material>(material: M, uniforms: TissueUniforms): M {
  tissueUniforms.set(material, uniforms)
  material.onBeforeCompile = onBeforeCompileTissue as Material['onBeforeCompile']
  material.customProgramCacheKey = tissueProgramKey

  const prototypeClone = Object.getPrototypeOf(material).clone as (this: M) => M
  material.clone = function cloneTissue(this: M): M {
    return installTissue(prototypeClone.call(this), uniforms)
  }

  return material
}

/**
 * One structure's material.
 *
 * `axis` is the direction fibres run in (the mesh's longest extent), so muscle
 * striation and vessel grain follow the structure rather than the world.
 */
export function createTissueMaterial(
  node: string,
  materialName = '',
  axis: Vector3 = new Vector3(0, 1, 0),
): MeshPhysicalMaterial {
  const { kind, color } = classifyTissue(node, materialName)
  const spec = LOOKS[kind]
  const variation = hash01(node) - 0.5

  // A touch of per-structure variation, as the thumbnail renderer does, so two
  // neighbouring lobes do not merge into one flat region — kept small, because
  // many structures are planar splits of one surface and a visible step in
  // colour at the cut would draw a line the anatomy does not have.
  const colour = new Color(color)
  const hsl = { h: 0, s: 0, l: 0 }
  colour.getHSL(hsl)
  colour.setHSL(
    (hsl.h + variation * 0.006 + 1) % 1,
    Math.min(1, hsl.s * (1 + variation * 0.05)),
    Math.min(0.92, Math.max(0.05, hsl.l * (1 + variation * 0.04))),
  )

  const material = new MeshPhysicalMaterial({
    name: `${node}:${kind}`,
    color: colour,
    roughness: spec.roughness,
    metalness: 0,
    clearcoat: spec.clearcoat,
    clearcoatRoughness: spec.clearcoatRoughness,
    sheen: spec.sheen,
    sheenRoughness: 0.6,
    sheenColor: new Color(spec.sheenColor),
  })

  // Ligaments and membranes are often single sheets (the broad ligament, the
  // eardrum): both faces must render or the far side reads as a dark hole.
  if (kind === 'ligament') material.side = DoubleSide

  if (spec.opacity < 1) {
    material.transparent = true
    material.opacity = spec.opacity
    material.depthWrite = false
  }

  material.userData = { ...material.userData, tissueKind: kind, tissueNode: node }

  const uniforms: TissueUniforms = {
    tsParams: { value: new Vector4(spec.pattern, spec.scale, spec.bump, spec.mottle) },
    tsMottleColour: { value: new Color(spec.mottleColor) },
    tsAxis: { value: axis.clone().normalize() },
    // One noise seed per organ, not per structure, so the surface pattern runs
    // on unbroken across the cut between two regions of one surface.
    tsSurface: {
      value: new Vector4(spec.roughnessVariation, hash01(organSeedOf(node)) * 97, 0, 0),
    },
  }

  return installTissue(material, uniforms)
}

function organSeedOf(node: string): string {
  const split = node.indexOf('__')
  return split > 0 ? node.slice(0, split) : node
}

/** A pipeline material: its name ends in `-tissue` and it carries no colour map. */
export function isPipelineTissue(material: Material): boolean {
  const map = (material as Material & { map?: unknown }).map
  return /-tissue$/.test(material.name) && (map === null || map === undefined)
}

/** The structure node a mesh belongs to: itself or the nearest ancestor named `<organ>__<x>`. */
function structureNodeOf(mesh: Object3D): string | null {
  let current: Object3D | null = mesh
  while (current !== null) {
    if (current.name.includes('__')) return current.name
    current = current.parent
  }
  return null
}

function longestAxis(mesh: Mesh): Vector3 {
  const geometry = mesh.geometry
  if (geometry.boundingBox === null) geometry.computeBoundingBox()
  const box = geometry.boundingBox ?? new Box3()
  const size = box.getSize(new Vector3())
  if (size.x >= size.y && size.x >= size.z) return new Vector3(1, 0, 0)
  if (size.y >= size.z) return new Vector3(0, 1, 0)
  return new Vector3(0, 0, 1)
}

/**
 * Replaces every pipeline tissue material under `root` with a per-structure
 * tissue material. Returns how many meshes were changed.
 *
 * The replaced material is disposed only when no mesh still uses it; textures
 * are not involved (pipeline tissue has none).
 */
export function applyTissueMaterials(root: Object3D): number {
  let changed = 0
  const replaced = new Set<Material>()
  const stillUsed = new Set<Material>()

  root.traverse((object) => {
    if (!(object instanceof Mesh)) return
    if (Array.isArray(object.material)) {
      for (const material of object.material) stillUsed.add(material)
      return
    }

    const source = object.material as Material
    const node = structureNodeOf(object)

    if (node === null || !isPipelineTissue(source)) {
      stillUsed.add(source)
      return
    }

    object.material = createTissueMaterial(node, source.name, longestAxis(object))
    replaced.add(source)
    changed += 1
  })

  for (const material of replaced) {
    if (!stillUsed.has(material)) material.dispose()
  }

  return changed
}

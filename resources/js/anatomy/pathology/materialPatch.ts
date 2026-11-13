/**
 * One shader patch for every pathology preset.
 *
 * Each patched material is a clone of the organ's own material with an
 * `onBeforeCompile` hook that splices a small block of GLSL into three's
 * standard/physical shaders. The hook is a single module-level function and
 * every patched material reports the same `customProgramCacheKey`, so three
 * shares one program per *base* material variant (textured physical, untextured
 * physical, …) across all eighteen presets, every intensity and every seed. What
 * differs between presets is uniform values only.
 *
 * Everything is computed in world space, which for the viewer is FIT_SIZE pivot
 * space (the organ root is normalised and the model group is the identity), so
 * noise stays glued to the organ as the camera orbits and a region around an
 * anchor means the same thing here as a hotspot does.
 *
 * Pieces of the patch:
 * - vertex: world-space displacement (swelling, radial scale, pattern relief,
 *   a raised mass, a crack offset), converted back to object space;
 * - fragment, after the colour map: colour shifts, blotches, dots, pattern
 *   colours, the mass and the crack, and alpha for translucency;
 * - fragment, after the normal maps: derivative bump mapping from the same
 *   height field, so relief reads even where the mesh is too coarse to displace;
 * - roughness, clearcoat and emissive offsets.
 */

import { Color, Vector3, Vector4, type Material, type WebGLRenderer } from 'three'
import { PATTERN_KIND, type PresetSpec } from './presets'
import { isTissueMaterial, patchTissueShader, TISSUE_PROGRAM_KEY } from '../tissue'
import { AUTHORED_THICKNESS, featureScale, shapeScale } from './geometryFx'

/** Bumped whenever the GLSL below changes, so stale cached programs are not reused. */
export const PATHOLOGY_PROGRAM_KEY = 'anatolab-pathology-v2'

/** Uniform objects, shared by reference between every material of one condition. */
export interface PathologyUniforms {
  readonly paIntensity: { value: number }
  readonly paSeed: { value: Vector3 }
  readonly paCentre: { value: Vector3 }
  readonly paBoundsMin: { value: Vector3 }
  readonly paBoundsMax: { value: Vector3 }
  /** xyz centre, w radius; w ≤ 0 means no region limit. */
  readonly paRegion: { value: Vector4 }
  /** xyz direction, w amount. */
  readonly paBias: { value: Vector4 }
  /** x from, y to (normalised position along the bias direction). */
  readonly paBiasEdge: { value: Vector4 }
  /** x pale, y desaturate, z darken. */
  readonly paTone: { value: Vector4 }
  readonly paTint: { value: Vector4 }
  readonly paMottle: { value: Vector4 }
  /** x scale, y threshold, z softness. */
  readonly paMottleShape: { value: Vector4 }
  readonly paSpeckle: { value: Vector4 }
  /** x scale, y size, z density. */
  readonly paSpeckleShape: { value: Vector4 }
  /** x kind, y scale, z bump, w displace. */
  readonly paPattern: { value: Vector4 }
  readonly paRecess: { value: Vector4 }
  readonly paEdge: { value: Vector4 }
  /** x roughness, y clearcoat, z translucency, w grain. */
  readonly paSurface: { value: Vector4 }
  readonly paEmissive: { value: Vector4 }
  /** x swell, y radial, z bulge. */
  readonly paShape: { value: Vector4 }
  /** xyz centre, w radius (0 = none). */
  readonly paLump: { value: Vector4 }
  /** rgb colour, w height. */
  readonly paLumpColour: { value: Vector4 }
  /** xyz plane normal, w width (0 = none). */
  readonly paCrack: { value: Vector4 }
  /** x plane constant, y gap, z shear. */
  readonly paCrackShape: { value: Vector4 }
  readonly paCrackTangent: { value: Vector3 }
  readonly paCrackColour: { value: Vector4 }
  readonly paHalo: { value: Vector4 }
  /**
   * Fit to the subject's thickness: x swell/growth scale, y pattern frequency
   * multiplier, z thickness-relative push per unit of radial growth, w mass
   * radius scale. (1, 1, 0, 1) for an organ-sized subject.
   */
  readonly paFit: { value: Vector4 }
  /** x pattern relief scale; y share of the accent colour laid flat over a thin subject. */
  readonly paFitDetail: { value: Vector4 }
  /** The preset's signature colour, for subjects too thin to show its pattern. */
  readonly paAccent: { value: Vector4 }
}

/** Where the condition sits on the organ, all in FIT space. */
export interface PatchGeometry {
  readonly centre: Vector3
  readonly boundsMin: Vector3
  readonly boundsMax: Vector3
  /** A sphere the effect fades out of, or null for the whole subject. */
  readonly region: { readonly centre: Vector3; readonly radius: number } | null
  readonly lumpCentre: Vector3 | null
  readonly crack: {
    readonly normal: Vector3
    readonly constant: number
    readonly tangent: Vector3
  } | null
  /** Noise offset derived from the seed. */
  readonly seedOffset: Vector3
  /**
   * `meanThickness` of the subject, FIT units. Relief and displacement are
   * authored for an organ; a thinner subject gets proportionally less of it
   * and a finer pattern. Omitted means organ-sized.
   */
  readonly thickness?: number
}

function colourMix(hex: string | undefined, amount: number | undefined): Vector4 {
  if (hex === undefined) return new Vector4(0, 0, 0, 0)
  const colour = new Color(hex)
  return new Vector4(colour.r, colour.g, colour.b, amount ?? 0)
}

const BIAS_DIRECTION = {
  whole: new Vector3(0, 0, 0),
  upper: new Vector3(0, 1, 0),
  anterior: new Vector3(0, 0, 1),
} as const

/** Builds the uniform set for one preset on one subject. Intensity starts at 0. */
export function createPathologyUniforms(
  spec: PresetSpec,
  geometry: PatchGeometry,
): PathologyUniforms {
  const bias = spec.bias
  // A region already says where; a bias would fight it.
  const useBias = bias !== undefined && geometry.region === null
  const pattern = spec.pattern
  const crack = spec.crack

  return {
    paIntensity: { value: 0 },
    paSeed: { value: geometry.seedOffset.clone() },
    paCentre: { value: geometry.centre.clone() },
    paBoundsMin: { value: geometry.boundsMin.clone() },
    paBoundsMax: { value: geometry.boundsMax.clone() },
    paRegion: {
      value:
        geometry.region === null
          ? new Vector4(0, 0, 0, 0)
          : new Vector4(
              geometry.region.centre.x,
              geometry.region.centre.y,
              geometry.region.centre.z,
              geometry.region.radius,
            ),
    },
    paBias: {
      value: useBias
        ? new Vector4(
            BIAS_DIRECTION[bias.toward].x,
            BIAS_DIRECTION[bias.toward].y,
            BIAS_DIRECTION[bias.toward].z,
            bias.toward === 'whole' ? 0 : bias.amount,
          )
        : new Vector4(0, 0, 0, 0),
    },
    paBiasEdge: { value: new Vector4(bias?.from ?? 0, bias?.to ?? 1, 0, 0) },
    paTone: { value: new Vector4(spec.pale ?? 0, spec.desaturate ?? 0, spec.darken ?? 0, 0) },
    paTint: { value: colourMix(spec.tint?.colour, spec.tint?.amount) },
    paMottle: { value: colourMix(spec.mottle?.colour, spec.mottle?.amount) },
    paMottleShape: {
      value: new Vector4(
        spec.mottle?.scale ?? 1,
        spec.mottle?.threshold ?? 0,
        spec.mottle?.softness ?? 0.2,
        0,
      ),
    },
    paSpeckle: { value: colourMix(spec.speckle?.colour, spec.speckle?.amount) },
    paSpeckleShape: {
      value: new Vector4(
        spec.speckle?.scale ?? 1,
        spec.speckle?.size ?? 0.3,
        spec.speckle?.density ?? 0.5,
        0,
      ),
    },
    paPattern: {
      value: new Vector4(
        pattern === undefined ? 0 : PATTERN_KIND[pattern.kind],
        pattern?.scale ?? 1,
        pattern?.bump ?? 0,
        pattern?.displace ?? 0,
      ),
    },
    paRecess: { value: colourMix(pattern?.recess?.colour, pattern?.recess?.amount) },
    paEdge: { value: colourMix(pattern?.edge?.colour, pattern?.edge?.amount) },
    paSurface: {
      value: new Vector4(
        spec.surface?.roughness ?? 0,
        spec.surface?.clearcoat ?? 0,
        spec.surface?.translucency ?? 0,
        spec.surface?.grain ?? 0,
      ),
    },
    paEmissive: {
      value: colourMix(spec.surface?.emissive?.colour, spec.surface?.emissive?.amount),
    },
    paShape: {
      value: new Vector4(
        spec.shape?.swell ?? 0,
        spec.shape?.radial ?? 0,
        spec.shape?.bulge ?? 0,
        0,
      ),
    },
    paLump: {
      value:
        spec.lump === undefined || geometry.lumpCentre === null
          ? new Vector4(0, 0, 0, 0)
          : new Vector4(
              geometry.lumpCentre.x,
              geometry.lumpCentre.y,
              geometry.lumpCentre.z,
              spec.lump.radius,
            ),
    },
    paLumpColour: { value: colourMix(spec.lump?.colour, spec.lump?.height) },
    paCrack: {
      value:
        crack === undefined || geometry.crack === null
          ? new Vector4(0, 0, 0, 0)
          : new Vector4(
              geometry.crack.normal.x,
              geometry.crack.normal.y,
              geometry.crack.normal.z,
              crack.width,
            ),
    },
    paCrackShape: {
      value: new Vector4(geometry.crack?.constant ?? 0, crack?.gap ?? 0, crack?.shear ?? 0, 0),
    },
    paCrackTangent: { value: geometry.crack?.tangent.clone() ?? new Vector3(1, 0, 0) },
    paCrackColour: { value: colourMix(crack?.colour, 1) },
    paHalo: { value: colourMix(crack?.halo.colour, crack?.halo.amount) },
    paFit: { value: fitFor(geometry.thickness ?? AUTHORED_THICKNESS) },
    paFitDetail: { value: fitDetailFor(geometry.thickness ?? AUTHORED_THICKNESS) },
    paAccent: { value: colourMix(accentOf(spec), 1) },
  }
}

/**
 * The colour that says which condition this is when there is no room for its
 * pattern: blotches, dots and pits are finer than a nerve is wide, so on a thin
 * subject a share of this colour is laid over it flat.
 */
export function accentOf(spec: PresetSpec): string | undefined {
  // A mass, a crack, stones and cysts are local by nature; washing the whole
  // subject in their colour would say "all of it" when the point is "here".
  if (spec.lump !== undefined || spec.crack !== undefined || spec.inclusions !== undefined) {
    return undefined
  }
  return spec.mottle?.colour ?? spec.pattern?.recess?.colour ?? spec.tint?.colour
}

export function fitDetailFor(thickness: number): Vector4 {
  const scale = featureScale(thickness)
  return new Vector4(scale, 0.55 * (1 - scale), 0, 0)
}

/**
 * The `paFit` uniform for a subject this thick. A thin subject keeps the
 * colour of a preset in full but only its share of the relief — and grows by
 * a fraction of its own thickness, so an enlarged nerve reads as a thicker
 * nerve rather than a longer one.
 */
export function fitFor(thickness: number): Vector4 {
  const scale = featureScale(thickness)
  return new Vector4(
    shapeScale(thickness),
    1 / Math.sqrt(scale),
    2.5 * Math.max(thickness, 0) * (1 - scale),
    Math.min(1, Math.max(0.45, scale * 1.2)),
  )
}

const UNIFORM_NAMES: readonly (keyof PathologyUniforms)[] = [
  'paIntensity',
  'paSeed',
  'paCentre',
  'paBoundsMin',
  'paBoundsMax',
  'paRegion',
  'paBias',
  'paBiasEdge',
  'paTone',
  'paTint',
  'paMottle',
  'paMottleShape',
  'paSpeckle',
  'paSpeckleShape',
  'paPattern',
  'paRecess',
  'paEdge',
  'paSurface',
  'paEmissive',
  'paShape',
  'paLump',
  'paLumpColour',
  'paCrack',
  'paCrackShape',
  'paCrackTangent',
  'paCrackColour',
  'paHalo',
  'paFit',
  'paFitDetail',
  'paAccent',
]

// --------------------------------------------------------------------- GLSL

/**
 * Declarations and functions shared by both stages. Noise is our own: a PCG-
 * style integer hash, quintic gradient noise, four-octave fBm and a 27-cell
 * Worley search that also returns the nearest cell's random id.
 */
const GLSL_COMMON = /* glsl */ `
uniform float paIntensity;
uniform vec3 paSeed;
uniform vec3 paCentre;
uniform vec3 paBoundsMin;
uniform vec3 paBoundsMax;
uniform vec4 paRegion;
uniform vec4 paBias;
uniform vec4 paBiasEdge;
uniform vec4 paTone;
uniform vec4 paTint;
uniform vec4 paMottle;
uniform vec4 paMottleShape;
uniform vec4 paSpeckle;
uniform vec4 paSpeckleShape;
uniform vec4 paPattern;
uniform vec4 paRecess;
uniform vec4 paEdge;
uniform vec4 paSurface;
uniform vec4 paEmissive;
uniform vec4 paShape;
uniform vec4 paLump;
uniform vec4 paLumpColour;
uniform vec4 paCrack;
uniform vec4 paCrackShape;
uniform vec3 paCrackTangent;
uniform vec4 paCrackColour;
uniform vec4 paHalo;
uniform vec4 paFit;
uniform vec4 paFitDetail;
uniform vec4 paAccent;

varying vec3 vPaPos;

uvec3 paHashU(uvec3 v) {
  v = v * 1664525u + 1013904223u;
  v.x += v.y * v.z; v.y += v.z * v.x; v.z += v.x * v.y;
  v ^= v >> 16u;
  v.x += v.y * v.z; v.y += v.z * v.x; v.z += v.x * v.y;
  return v;
}

vec3 paHash(vec3 cell) {
  uvec3 u = paHashU(uvec3(ivec3(cell) + ivec3(32768)));
  return vec3(u) * (1.0 / 4294967295.0);
}

float paCorner(vec3 i, vec3 f, vec3 o) {
  return dot(paHash(i + o) * 2.0 - 1.0, f - o);
}

float paNoise(vec3 p) {
  vec3 i = floor(p);
  vec3 f = p - i;
  vec3 u = f * f * f * (f * (f * 6.0 - 15.0) + 10.0);
  float x00 = mix(paCorner(i, f, vec3(0.0, 0.0, 0.0)), paCorner(i, f, vec3(1.0, 0.0, 0.0)), u.x);
  float x10 = mix(paCorner(i, f, vec3(0.0, 1.0, 0.0)), paCorner(i, f, vec3(1.0, 1.0, 0.0)), u.x);
  float x01 = mix(paCorner(i, f, vec3(0.0, 0.0, 1.0)), paCorner(i, f, vec3(1.0, 0.0, 1.0)), u.x);
  float x11 = mix(paCorner(i, f, vec3(0.0, 1.0, 1.0)), paCorner(i, f, vec3(1.0, 1.0, 1.0)), u.x);
  return mix(mix(x00, x10, u.y), mix(x01, x11, u.y), u.z) * 1.5;
}

float paFbm(vec3 p) {
  float sum = 0.0;
  float amplitude = 0.55;
  for (int octave = 0; octave < 4; octave++) {
    sum += amplitude * paNoise(p);
    p = p * 2.03 + vec3(17.1, 5.3, 11.7);
    amplitude *= 0.5;
  }
  return sum;
}

// x: F1, y: F2, z: random id of the nearest active cell.
vec3 paCells(vec3 p, float density) {
  vec3 i = floor(p);
  vec3 f = p - i;
  float f1 = 8.0;
  float f2 = 8.0;
  float id = 0.0;
  for (int z = -1; z <= 1; z++) {
    for (int y = -1; y <= 1; y++) {
      for (int x = -1; x <= 1; x++) {
        vec3 g = vec3(float(x), float(y), float(z));
        vec3 h = paHash(i + g);
        if (h.x > density) continue;
        vec3 jitter = fract(h.yzx * 7.31 + h.zxy * 3.17);
        float d = length(g + 0.15 + 0.7 * jitter - f);
        if (d < f1) { f2 = f1; f1 = d; id = h.y; }
        else if (d < f2) { f2 = d; }
      }
    }
  }
  return vec3(f1, f2, id);
}

float paWeight(vec3 p) {
  float w = 1.0;
  if (paRegion.w > 0.0) {
    // Squashed along the view axis (z): an anchor on the back of a lobe still
    // marks the front of that lobe, which is the side a student is shown.
    float d = length((p - paRegion.xyz) * vec3(1.0, 1.0, 0.5));
    w *= 1.0 - smoothstep(paRegion.w * 0.5, paRegion.w, d);
  }
  if (paBias.w > 0.0) {
    vec3 extent = max(paBoundsMax - paBoundsMin, vec3(1e-3));
    vec3 q = (p - (paBoundsMin + paBoundsMax) * 0.5) / (extent * 0.5);
    float t = dot(q, paBias.xyz) + 0.12 * paNoise((p + paSeed) * 1.7);
    w *= mix(1.0, smoothstep(paBiasEdge.x, paBiasEdge.y, t), paBias.w);
  }
  return w;
}

struct PaSample {
  float w;
  float h;
  float recess;
  float edge;
  float mottle;
  float speck;
  float lump;
  float lumpDetail;
  float crack;
  float halo;
  float side;
};

PaSample paEvaluate(vec3 p) {
  PaSample s;
  // Eased so the low end of the slider is visible: 0.3 should already look like
  // something, not like a healthy organ with a filter on it.
  s.w = paWeight(p) * (1.0 - pow(1.0 - clamp(paIntensity, 0.0, 1.0), 1.8));
  s.h = 0.0; s.recess = 0.0; s.edge = 0.0; s.mottle = 0.0; s.speck = 0.0;
  s.lump = 0.0; s.lumpDetail = 0.0; s.crack = 0.0; s.halo = 0.0; s.side = 0.0;
  vec3 q = p + paSeed;

  int kind = int(paPattern.x + 0.5);
  float scale = paPattern.y * paFit.y;
  if (kind == 1) {
    vec3 c = paCells(q * scale, 1.0);
    float gap = c.y - c.x;
    s.edge = 1.0 - smoothstep(0.02, 0.13, gap);
    s.h = smoothstep(0.0, 0.45, gap) * (0.7 + 0.3 * c.z);
    s.recess = s.edge;
  } else if (kind == 2) {
    vec3 c = paCells(q * scale, 0.8);
    float r = 0.2 + 0.2 * c.z;
    float pit = 1.0 - smoothstep(r * 0.45, r, c.x);
    s.h = -pit;
    s.recess = pit;
  } else if (kind == 3) {
    float n = paNoise(q * scale) + 0.35 * paNoise(q * scale * 2.1 + 3.7);
    float groove = pow(1.0 - min(abs(n), 1.0), 8.0);
    s.h = -groove;
    s.recess = groove;
  } else if (kind == 4) {
    vec3 c = paCells(q * scale, 0.5);
    float r = 0.3 + 0.16 * c.z;
    float d = c.x + 0.05 * paNoise(q * scale * 4.0);
    float bowl = 1.0 - smoothstep(r * 0.5, r, d);
    float rim = smoothstep(r * 0.7, r, d) * (1.0 - smoothstep(r, r * 1.55, d));
    s.h = -bowl + 0.35 * rim;
    s.recess = bowl;
    s.edge = rim;
  } else if (kind == 5) {
    s.h = paFbm(q * scale);
  } else if (kind == 6) {
    vec3 warped = q * scale + 0.7 * vec3(paNoise(q * scale * 0.6), paNoise(q * scale * 0.6 + 9.1), paNoise(q * scale * 0.6 + 4.3));
    vec3 c = paCells(warped, 0.4);
    float r = 0.3 + 0.18 * c.z;
    float plaque = 1.0 - smoothstep(r * 0.5, r, c.x + 0.1 * paNoise(q * scale * 3.0));
    s.h = plaque;
    s.recess = plaque;
  }

  if (paMottle.w > 0.0) {
    float threshold = paMottleShape.y + (1.0 - paIntensity) * 0.16;
    float n = paFbm(q * paMottleShape.x * paFit.y + 11.3);
    s.mottle = smoothstep(threshold - paMottleShape.z, threshold + paMottleShape.z, n);
  }

  if (paSpeckle.w > 0.0) {
    vec3 c = paCells(q * paSpeckleShape.x * paFit.y + 5.1, paSpeckleShape.z * (0.35 + 0.65 * paIntensity));
    s.speck = 1.0 - smoothstep(paSpeckleShape.y * 0.45, paSpeckleShape.y, c.x);
  }

  if (paLump.w > 0.0) {
    float d = distance(p, paLump.xyz);
    float radius = paLump.w * paFit.w * (0.55 + 0.45 * paIntensity) * (0.85 + 0.3 * paNoise(q * 2.4));
    s.lump = 1.0 - smoothstep(0.0, radius, d);
    s.lumpDetail = paFbm(q * 3.2);
  }

  if (paCrack.w > 0.0) {
    float sd = dot(p, paCrack.xyz) - paCrackShape.x + 0.05 * paFbm(q * 5.0);
    float regionFade = step(0.02, s.w);
    s.crack = (1.0 - smoothstep(paCrack.w * 0.25, paCrack.w, abs(sd))) * regionFade;
    s.halo = (1.0 - smoothstep(paCrack.w, paCrack.w * 9.0, abs(sd))) * regionFade;
    s.side = smoothstep(-0.004, 0.004, sd);
  }

  return s;
}
`

/** Replaces `#include <project_vertex>`: displaces in world space, then projects. */
/** Vertex-stage only: the displacement field, so it can be sampled three times. */
const GLSL_VERTEX_PARS = /* glsl */ `
bool paMoves() {
  return paIntensity > 0.0 && (
    abs(paShape.x) + abs(paShape.y) + abs(paShape.z) + abs(paPattern.w) > 0.0 ||
    paLump.w > 0.0 || paCrack.w > 0.0);
}

vec3 paDisplace(vec3 p, vec3 n) {
  PaSample s = paEvaluate(p);
  float w = s.w;
  float push = (paShape.x * w
    + paLumpColour.w * pow(smoothstep(0.0, 1.0, s.lump), 0.85) * paIntensity * (1.0 + 0.2 * s.lumpDetail)
    + paShape.z * w * (0.5 + 0.5 * paNoise((p + paSeed) * 0.8))) * paFit.x
    + paPattern.w * s.h * w * paFitDetail.x
    + paShape.y * paFit.z * w;
  vec3 delta = n * push + (p - paCentre) * paShape.y * w;
  if (paCrack.w > 0.0) {
    delta += (paCrack.xyz * paCrackShape.y + paCrackTangent * paCrackShape.z) * s.side * w * max(paFit.x, 0.25);
  }
  return delta;
}
`

/**
 * Replaces `#include <project_vertex>`: displaces in world space, then projects.
 *
 * The displaced normal is rebuilt by finite differences — two extra samples of
 * the field along the surface tangents — because a raised mass or a nodule lit
 * with the healthy organ's normal reads as a flat decal rather than relief.
 */
const GLSL_VERTEX = /* glsl */ `
{
  vec3 paWorld = (modelMatrix * vec4(transformed, 1.0)).xyz;
  vPaPos = paWorld;
  if (paMoves()) {
    vec3 paNormal = normalize(mat3(modelMatrix) * objectNormal);
    vec3 paDelta = paDisplace(paWorld, paNormal);
    transformed += inverse(mat3(modelMatrix)) * paDelta;
    #ifndef FLAT_SHADED
      vec3 paT1 = normalize(cross(paNormal, abs(paNormal.y) < 0.95 ? vec3(0.0, 1.0, 0.0) : vec3(1.0, 0.0, 0.0)));
      vec3 paT2 = cross(paNormal, paT1);
      const float paStep = 0.012;
      vec3 paP0 = paWorld + paDelta;
      vec3 paP1 = paWorld + paT1 * paStep + paDisplace(paWorld + paT1 * paStep, paNormal);
      vec3 paP2 = paWorld + paT2 * paStep + paDisplace(paWorld + paT2 * paStep, paNormal);
      vec3 paBent = cross(paP1 - paP0, paP2 - paP0);
      if (dot(paBent, paBent) > 1e-14) {
        paBent = normalize(paBent);
        if (dot(paBent, paNormal) < 0.0) paBent = -paBent;
        vNormal = normalize(mat3(viewMatrix) * paBent);
      }
    #endif
  }
}
#include <project_vertex>
`

/** After `#include <color_fragment>`: colour and alpha. */
const GLSL_COLOUR = /* glsl */ `
PaSample paS = paEvaluate(vPaPos);
{
  float w = paS.w;
  vec3 c = diffuseColor.rgb;
  float lum = dot(c, vec3(0.2126, 0.7152, 0.0722));
  c = mix(c, vec3(lum), paTone.y * w);
  c = mix(c, 1.0 - (1.0 - c) * 0.42, paTone.x * w);
  c *= 1.0 - paTone.z * w;
  float detail = clamp(lum / max(dot(paTint.rgb, vec3(0.2126, 0.7152, 0.0722)), 0.02), 0.55, 1.35);
  c = mix(c, paTint.rgb * mix(1.0, detail, 0.5), paTint.w * w);
  c = mix(c, paAccent.rgb, paFitDetail.y * paAccent.w * w);
  c = mix(c, paMottle.rgb, paMottle.w * paS.mottle * w);
  c = mix(c, paSpeckle.rgb, paSpeckle.w * paS.speck * min(w * 1.4, 1.0));
  c = mix(c, paRecess.rgb, paRecess.w * paS.recess * min(w * 1.25, 1.0));
  c = mix(c, paEdge.rgb, paEdge.w * paS.edge * min(w * 1.25, 1.0));
  if (paLump.w > 0.0) {
    vec3 mass = paLumpColour.rgb * (0.9 + 0.18 * paS.lumpDetail);
    mass = mix(mass, vec3(0.3, 0.05, 0.05), smoothstep(0.3, 0.7, paS.lumpDetail) * 0.3);
    c = mix(c, mass, 0.9 * smoothstep(0.12, 0.38, paS.lump) * paIntensity);
    // A dusky margin where the mass meets healthy tissue, so a pale mass on a
    // pale organ still has an edge.
    float paMargin = smoothstep(0.02, 0.12, paS.lump) * (1.0 - smoothstep(0.14, 0.3, paS.lump));
    c = mix(c, vec3(0.32, 0.12, 0.12), 0.55 * paMargin * paIntensity);
  }
  if (paCrack.w > 0.0) {
    c = mix(c, paHalo.rgb, paHalo.w * paS.halo * w);
    c = mix(c, paCrackColour.rgb, 0.92 * paS.crack * paIntensity);
  }
  diffuseColor.rgb = c;
  diffuseColor.a *= 1.0 - paSurface.z * w * (0.8 + 0.2 * paS.mottle);
}
`

/** After `#include <roughnessmap_fragment>`. */
const GLSL_ROUGHNESS = /* glsl */ `
roughnessFactor = clamp(roughnessFactor + paSurface.x * paS.w + 0.25 * paS.recess * paS.w, 0.04, 1.0);
`

/**
 * After `#include <normal_fragment_maps>`: bump mapping from screen-space
 * derivatives of the height field (Mikkelsen's unparametrised-surface method),
 * so no tangents or UVs are needed and it works on every mesh.
 */
const GLSL_NORMAL = /* glsl */ `
{
  float paHeight = paPattern.z * sqrt(paFitDetail.x) * paS.h * paS.w
    + paLumpColour.w * 0.06 * paFit.x * paS.lump * paS.lumpDetail * paIntensity
    - 0.03 * paS.crack * paIntensity
    + paSurface.w * paS.w * paNoise((vPaPos + paSeed) * 38.0);
  vec3 paSigmaX = dFdx(-vViewPosition);
  vec3 paSigmaY = dFdy(-vViewPosition);
  vec3 paR1 = cross(paSigmaY, normal);
  vec3 paR2 = cross(normal, paSigmaX);
  float paDet = dot(paSigmaX, paR1) * faceDirection;
  vec2 paDh = vec2(dFdx(paHeight), dFdy(paHeight));
  vec3 paGrad = sign(paDet) * (paDh.x * paR1 + paDh.y * paR2);
  vec3 paBumped = abs(paDet) * normal - paGrad;
  if (dot(paBumped, paBumped) > 1e-12) normal = normalize(paBumped);
}
`

/** After `#include <emissivemap_fragment>`. */
const GLSL_EMISSIVE = /* glsl */ `
totalEmissiveRadiance += paEmissive.rgb * paEmissive.w * paS.w;
`

/** After `#include <lights_physical_fragment>`: the wet or greasy film. */
const GLSL_CLEARCOAT = /* glsl */ `
#ifdef USE_CLEARCOAT
  material.clearcoat = clamp(material.clearcoat + paSurface.y * paS.w, 0.0, 1.0);
  material.clearcoatRoughness = clamp(material.clearcoatRoughness - 0.5 * max(paSurface.y, 0.0) * paS.w, 0.03, 1.0);
#endif
`

/** A shader object as `onBeforeCompile` receives it; only these fields are touched. */
export interface PatchableShader {
  vertexShader: string
  fragmentShader: string
  uniforms: Record<string, { value: unknown }>
}

/** Which injection points a patch found. A missing one is a skipped feature, not an error. */
export interface PatchReport {
  readonly vertex: boolean
  readonly colour: boolean
  readonly roughness: boolean
  readonly normal: boolean
  readonly emissive: boolean
  readonly clearcoat: boolean
}

function inject(source: string, include: string, code: string, where: 'after' | 'replace'): string {
  const token = `#include <${include}>`
  if (!source.includes(token)) return source
  return source.replace(token, where === 'after' ? `${token}\n${code}` : code)
}

/**
 * Splices the pathology GLSL into a shader. Pure string work, so it is unit
 * tested against three's real ShaderLib sources.
 */
export function patchShader(shader: PatchableShader, uniforms: PathologyUniforms): PatchReport {
  for (const name of UNIFORM_NAMES) {
    shader.uniforms[name] = uniforms[name]
  }

  const vertexHas = shader.vertexShader.includes('#include <project_vertex>')
  const fragmentHasColour = shader.fragmentShader.includes('#include <color_fragment>')

  // Without both anchors the declarations would dangle, so the stage is left alone.
  if (vertexHas && shader.vertexShader.includes('#include <common>')) {
    shader.vertexShader = inject(
      shader.vertexShader,
      'common',
      `${GLSL_COMMON}\n${GLSL_VERTEX_PARS}`,
      'after',
    )
    shader.vertexShader = inject(shader.vertexShader, 'project_vertex', GLSL_VERTEX, 'replace')
  }

  const report = {
    vertex: vertexHas,
    colour: fragmentHasColour,
    roughness: false,
    normal: false,
    emissive: false,
    clearcoat: false,
  }

  if (!fragmentHasColour || !shader.fragmentShader.includes('#include <common>')) {
    return { ...report, colour: false }
  }

  let fragment = inject(shader.fragmentShader, 'common', GLSL_COMMON, 'after')
  fragment = inject(fragment, 'color_fragment', GLSL_COLOUR, 'after')

  report.roughness = fragment.includes('#include <roughnessmap_fragment>')
  fragment = inject(fragment, 'roughnessmap_fragment', GLSL_ROUGHNESS, 'after')

  // Bump needs `normal`, `faceDirection` and `vViewPosition`, which exist
  // exactly where normal_fragment_maps does.
  report.normal =
    fragment.includes('#include <normal_fragment_maps>') && fragment.includes('vViewPosition')
  if (report.normal) fragment = inject(fragment, 'normal_fragment_maps', GLSL_NORMAL, 'after')

  report.emissive = fragment.includes('#include <emissivemap_fragment>')
  fragment = inject(fragment, 'emissivemap_fragment', GLSL_EMISSIVE, 'after')

  report.clearcoat = fragment.includes('#include <lights_physical_fragment>')
  fragment = inject(fragment, 'lights_physical_fragment', GLSL_CLEARCOAT, 'after')

  shader.fragmentShader = fragment
  return report
}

// ---------------------------------------------------------------- materials

/** The uniforms each patched material draws from. Not in userData: that is JSON-cloned. */
const materialUniforms = new WeakMap<Material, PathologyUniforms>()

/**
 * The one `onBeforeCompile` every patched material shares. A single function
 * object, so the default cache key would already match — the explicit
 * `customProgramCacheKey` below just makes the sharing independent of that.
 */
function onBeforeCompilePathology(
  this: Material,
  shader: PatchableShader,
  _renderer: WebGLRenderer,
): void {
  const uniforms = materialUniforms.get(this)
  if (uniforms === undefined) return
  patchShader(shader, uniforms)
  // A per-structure tissue material (../tissue.ts) keeps its surface detail
  // under a condition. Patched second so its colour block runs first, and the
  // condition acts on the tissue colour rather than the other way round.
  patchTissueShader(shader, this)
}

function pathologyProgramKey(this: Material): string {
  return isTissueMaterial(this)
    ? `${PATHOLOGY_PROGRAM_KEY}|${TISSUE_PROGRAM_KEY}`
    : PATHOLOGY_PROGRAM_KEY
}

/** True for a material this module patched. */
export function isPatched(material: Material): boolean {
  return materialUniforms.has(material)
}

export function uniformsOf(material: Material): PathologyUniforms | null {
  return materialUniforms.get(material) ?? null
}

/**
 * Installs the patch on a material in place. Also makes the material's own
 * `clone()` carry the patch, so the per-structure hover highlight — which
 * clones whatever material a mesh is wearing — does not flash the healthy
 * organ back while a condition is on.
 */
export function installPatch<M extends Material>(material: M, uniforms: PathologyUniforms): M {
  materialUniforms.set(material, uniforms)
  material.onBeforeCompile = onBeforeCompilePathology as Material['onBeforeCompile']
  material.customProgramCacheKey = pathologyProgramKey

  // The material's own clone, which for a tissue material carries the tissue
  // registration along; the prototype's for anything else.
  const baseClone = material.clone as (this: M) => M
  material.clone = function clonePatched(this: M): M {
    return installPatch(baseClone.call(this), uniforms)
  }

  material.needsUpdate = true
  return material
}

/** A patched copy of `original`. The original is never modified. */
export function createPatchedMaterial<M extends Material>(
  original: M,
  uniforms: PathologyUniforms,
): M {
  return installPatch(original.clone(), uniforms)
}

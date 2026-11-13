/**
 * How each BodyParts3D layer looks in the Body Atlas.
 *
 * The layers arrive in atlas space (contract C1 of handover 19) and are drawn
 * as they are, never re-normalised. What changes is only the material:
 *
 * - **skin** is a lit, translucent skin shader. Its centre alpha follows the
 *   body-opacity slider (at 1 it is an opaque, realistically shaded body; the
 *   default lets the organs read through it) and a fresnel rim keeps the
 *   silhouette even when the centre is nearly clear. Lighting is in view space,
 *   so the body is always lit from the viewer's side, as in an anatomy plate.
 * - every **solid** layer (skeleton, muscles, vessels, nerves, lymphatics) gets
 *   one tissue colour, cloned per part group so selecting the rib cage never
 *   lights the femur that shares its GLB material.
 * - the **organs** layer keeps the tissue colours A1 baked into the GLB.
 */

import {
  Color,
  FrontSide,
  MeshStandardMaterial,
  NormalBlending,
  ShaderMaterial,
  type Material,
} from 'three'
import type { AtlasLayerKey } from './types'

export const ATLAS_LAYER_KEYS: readonly AtlasLayerKey[] = [
  'skin',
  'skeleton',
  'muscles',
  'arteries',
  'veins',
  'nerves',
  'lymphatic',
  'organs',
]

export function isAtlasLayerKey(value: unknown): value is AtlasLayerKey {
  return typeof value === 'string' && (ATLAS_LAYER_KEYS as readonly string[]).includes(value)
}

/**
 * Draw order. Opaque parts ignore it (the depth test decides), but under
 * X-ray or isolation many parts are translucent, and three sorts those by
 * render order first. Inner layers first, outer layers blended over them, so
 * a see-through rib cage lies over the lungs rather than behind them.
 */
export const LAYER_RENDER_ORDER: Readonly<Record<AtlasLayerKey, number>> = {
  organs: 0,
  arteries: 1,
  veins: 1,
  nerves: 1,
  lymphatic: 1,
  skeleton: 2,
  muscles: 3,
  skin: 10,
}

/** Opacity of each layer under X-ray. The organs stay the most solid. */
export const XRAY_LAYER_OPACITY: Readonly<Record<Exclude<AtlasLayerKey, 'skin'>, number>> = {
  organs: 0.55,
  arteries: 0.55,
  veins: 0.55,
  nerves: 0.7,
  lymphatic: 0.6,
  skeleton: 0.26,
  muscles: 0.1,
}

interface SolidLook {
  readonly color: string
  readonly roughness: number
  readonly emissive?: string
  readonly emissiveIntensity?: number
}

/** Tissue colours, close to scripts/bp3d/lib/palette.mjs so thumbnails and atlas agree. */
export const SOLID_LOOKS: Readonly<Record<Exclude<AtlasLayerKey, 'skin' | 'organs'>, SolidLook>> = {
  skeleton: { color: '#e9dfcd', roughness: 0.62 },
  muscles: { color: '#b0524a', roughness: 0.55 },
  arteries: { color: '#c7372f', roughness: 0.42, emissive: '#3a0604', emissiveIntensity: 0.3 },
  veins: { color: '#3d5bb5', roughness: 0.42, emissive: '#0a1438', emissiveIntensity: 0.25 },
  nerves: { color: '#e2bf4d', roughness: 0.5, emissive: '#4a3806', emissiveIntensity: 0.25 },
  lymphatic: { color: '#6aae72', roughness: 0.5 },
}

export function createSolidMaterial(
  key: Exclude<AtlasLayerKey, 'skin' | 'organs'>,
): MeshStandardMaterial {
  const look = SOLID_LOOKS[key]
  const material = new MeshStandardMaterial({
    color: look.color,
    roughness: look.roughness,
    metalness: 0,
    emissive: look.emissive ?? '#000000',
    emissiveIntensity: look.emissiveIntensity ?? 0,
  })
  material.name = `atlas-${key}`
  return material
}

// ------------------------------------------------------------------ skin

const SKIN_LIGHT = '#e7c3a8'
const SKIN_DEEP = '#b86f58'
const SKIN_RIM = '#c98068'
const SKIN_RIM_XRAY = '#9fb3c8'

const SKIN_VERTEX = /* glsl */ `
  varying vec3 vNormal;
  varying vec3 vViewPosition;

  void main() {
    vec4 mvPosition = modelViewMatrix * vec4(position, 1.0);
    vNormal = normalize(normalMatrix * normal);
    vViewPosition = -mvPosition.xyz;
    gl_Position = projectionMatrix * mvPosition;
  }
`

const SKIN_FRAGMENT = /* glsl */ `
  uniform vec3 uLight;
  uniform vec3 uDeep;
  uniform vec3 uRimColor;
  uniform float uAlpha;
  uniform float uRim;
  uniform vec3 uHighlight;
  varying vec3 vNormal;
  varying vec3 vViewPosition;

  void main() {
    vec3 n = normalize(vNormal);
    vec3 v = normalize(vViewPosition);
    // BodyParts3D skin has an outer and an inner surface; light both as seen.
    if (dot(n, v) < 0.0) n = -n;
    float facing = clamp(dot(n, v), 0.0, 1.0);

    // Key light above and to the viewer's left, fill from the right.
    vec3 key = normalize(vec3(-0.35, 0.55, 0.76));
    vec3 fill = normalize(vec3(0.6, 0.1, 0.8));
    // Wrapped diffuse: light bleeds past the terminator, as it does in skin.
    float wrapKey = clamp((dot(n, key) + 0.4) / 1.4, 0.0, 1.0);
    float wrapFill = clamp((dot(n, fill) + 0.4) / 1.4, 0.0, 1.0);
    float light = 0.34 + 0.62 * wrapKey + 0.18 * wrapFill;

    // Where the light falls away the skin warms: a cheap stand-in for scatter.
    vec3 base = mix(uDeep, uLight, smoothstep(0.1, 0.95, wrapKey));
    vec3 color = base * light;

    vec3 h = normalize(key + v);
    float spec = pow(max(dot(n, h), 0.0), 28.0) * 0.07;
    color += vec3(spec);

    float rim = pow(1.0 - facing, 2.4);
    color = mix(color, uRimColor, rim * 0.55);
    color += uHighlight;

    float alpha = clamp(uAlpha + rim * uRim, 0.0, 1.0);
    gl_FragColor = vec4(color, alpha);

    #include <tonemapping_fragment>
    #include <colorspace_fragment>
  }
`

export interface SkinLookState {
  /** 0..1 from the body-opacity slider. */
  readonly opacity: number
  readonly xray: boolean
  /** Another system is isolated: the skin becomes a faint outline. */
  readonly faded: boolean
  /** Hover or selection glow; null for none. */
  readonly highlight: { readonly color: string; readonly strength: number } | null
}

export interface SkinLook {
  readonly material: ShaderMaterial
  apply(state: SkinLookState): void
  /** Alpha at the centre of the body, for picking: below ~0.6 a click goes through. */
  readonly centreAlpha: number
  dispose(): void
}

/** At default opacity the skin is a clear, warm film; at 1 it is opaque skin. */
export const DEFAULT_BODY_OPACITY = 0.3

export function skinCentreAlpha(state: Pick<SkinLookState, 'opacity' | 'xray' | 'faded'>): number {
  if (state.faded) return 0
  const opacity = Math.min(1, Math.max(0, state.opacity))
  const alpha = Math.pow(opacity, 1.6)
  return state.xray ? Math.min(alpha, 0.03) : alpha
}

export function createSkinLook(): SkinLook {
  const material = new ShaderMaterial({
    name: 'atlas-skin',
    uniforms: {
      uLight: { value: new Color(SKIN_LIGHT) },
      uDeep: { value: new Color(SKIN_DEEP) },
      uRimColor: { value: new Color(SKIN_RIM) },
      uAlpha: {
        value: skinCentreAlpha({ opacity: DEFAULT_BODY_OPACITY, xray: false, faded: false }),
      },
      uRim: { value: 0.6 },
      uHighlight: { value: new Color(0, 0, 0) },
    },
    vertexShader: SKIN_VERTEX,
    fragmentShader: SKIN_FRAGMENT,
    transparent: true,
    depthWrite: false,
    side: FrontSide,
    blending: NormalBlending,
  })

  let centreAlpha = skinCentreAlpha({ opacity: DEFAULT_BODY_OPACITY, xray: false, faded: false })

  return {
    material,
    get centreAlpha(): number {
      return centreAlpha
    },
    apply(state: SkinLookState): void {
      centreAlpha = skinCentreAlpha(state)
      const opacity = Math.min(1, Math.max(0, state.opacity))
      let rim = 0.6 * Math.min(1, 0.35 + opacity * 2.6)
      if (state.xray) rim = 0.85
      if (state.faded) rim = 0.16
      setUniform(material, 'uAlpha', centreAlpha)
      setUniform(material, 'uRim', rim)
      ;(material.uniforms['uRimColor']?.value as Color).set(state.xray ? SKIN_RIM_XRAY : SKIN_RIM)
      const highlight = material.uniforms['uHighlight']?.value as Color
      if (state.highlight === null) highlight.setRGB(0, 0, 0)
      else highlight.set(state.highlight.color).multiplyScalar(state.highlight.strength)
      // An opaque body should hide what is inside it, including in depth.
      material.depthWrite = centreAlpha >= 0.99
    },
    dispose(): void {
      material.dispose()
    },
  }
}

export function readSkinUniform(material: Material, name: string): number | null {
  if (!(material instanceof ShaderMaterial)) return null
  const value: unknown = material.uniforms[name]?.value
  return typeof value === 'number' ? value : null
}

function setUniform(material: ShaderMaterial, name: string, value: number): void {
  const uniform = material.uniforms[name]
  if (uniform !== undefined) uniform.value = value
}

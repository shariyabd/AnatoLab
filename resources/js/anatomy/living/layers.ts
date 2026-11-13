/**
 * How each body layer looks.
 *
 * The skin is the atlas's fresnel shell idea — nearly clear where it faces the
 * camera, dense at the silhouette — with one addition: the front of the chest
 * rises with each breath, displaced in the vertex shader so it costs a uniform
 * write per frame. Every other layer gets **one shared material per layer**
 * (a skeleton of 200 bones is 200 meshes and one shader program), replacing
 * whatever the GLB carried so every layer reads as a system at a glance.
 */

import {
  Color,
  FrontSide,
  Mesh,
  MeshStandardMaterial,
  NormalBlending,
  ShaderMaterial,
  Vector3,
  type Material,
  type Object3D,
} from 'three'
import type { LivingLayerKey } from './types'

export const DEFAULT_LAYER_VISIBILITY: Readonly<Record<LivingLayerKey, boolean>> = {
  skin: true,
  skeleton: true,
  muscles: false,
  arteries: true,
  veins: true,
  nerves: false,
  lymphatic: false,
  organs: true,
}

/** Draw order: solid layers first, organs, then the translucent skin over everything. */
export const LAYER_RENDER_ORDER: Readonly<Record<LivingLayerKey, number>> = {
  skeleton: 0,
  muscles: 1,
  arteries: 2,
  veins: 2,
  nerves: 2,
  lymphatic: 2,
  organs: 3,
  skin: 10,
}

interface SolidLook {
  readonly color: string
  readonly roughness: number
  readonly emissive?: string
  readonly emissiveIntensity?: number
  /** Opacity under X-ray. */
  readonly xrayOpacity: number
}

const SOLID_LOOKS: Readonly<Record<Exclude<LivingLayerKey, 'skin' | 'organs'>, SolidLook>> = {
  skeleton: { color: '#e8dcc8', roughness: 0.65, xrayOpacity: 0.3 },
  muscles: { color: '#a4473f', roughness: 0.55, xrayOpacity: 0.15 },
  arteries: {
    color: '#c9302c',
    roughness: 0.4,
    emissive: '#4a0806',
    emissiveIntensity: 0.35,
    xrayOpacity: 0.65,
  },
  veins: {
    color: '#3553b8',
    roughness: 0.4,
    emissive: '#0a1640',
    emissiveIntensity: 0.3,
    xrayOpacity: 0.65,
  },
  nerves: {
    color: '#e3c14b',
    roughness: 0.5,
    emissive: '#5a4508',
    emissiveIntensity: 0.3,
    xrayOpacity: 0.75,
  },
  lymphatic: { color: '#5fae6a', roughness: 0.5, xrayOpacity: 0.6 },
}

export interface LayerLook {
  readonly material: Material
  setXray(enabled: boolean): void
  /** Skin only: chest rise, 0..~2.5 (inflation × depth). */
  setBreath(amount: number): void
  /**
   * Skin only: 0..1 warm glow when the skin itself is hovered or selected. The
   * skin is one shader shared with the breathing, so it is lit through a
   * uniform rather than a cloned material. Solid layers glow per organ instead.
   */
  setHighlight(amount: number): void
  dispose(): void
}

const SKIN_BASE = '#ecd9cb'
const SKIN_RIM = '#c47a63'
const SKIN_RIM_XRAY = '#b4553f'
const SKIN_GLOW = '#f0a27e'

const SKIN_VERTEX = /* glsl */ `
  uniform float uBreath;
  uniform vec3 uChest;
  uniform float uChestRadius;
  varying vec3 vNormal;
  varying vec3 vViewDir;

  void main() {
    vec4 world = modelMatrix * vec4(position, 1.0);
    vec3 worldNormal = normalize(mat3(modelMatrix) * normal);
    vec3 d = world.xyz - uChest;
    // Only the front of the thorax rises: a soft ball around the chest,
    // weighted to surfaces that face forward.
    float w = exp(-dot(d, d) / (uChestRadius * uChestRadius))
      * smoothstep(-0.2, 0.6, worldNormal.z);
    world.xyz += worldNormal * uBreath * 0.03 * w;
    vec4 mvPosition = viewMatrix * world;
    vNormal = normalize(mat3(viewMatrix) * worldNormal);
    vViewDir = normalize(-mvPosition.xyz);
    gl_Position = projectionMatrix * mvPosition;
  }
`

const SKIN_FRAGMENT = /* glsl */ `
  uniform vec3 uBase;
  uniform vec3 uRim;
  uniform float uBaseAlpha;
  uniform float uRimStrength;
  uniform float uRimPower;
  uniform vec3 uGlow;
  uniform float uHighlight;
  varying vec3 vNormal;
  varying vec3 vViewDir;

  void main() {
    float facing = abs(dot(normalize(vNormal), normalize(vViewDir)));
    float rim = pow(1.0 - facing, uRimPower);
    vec3 color = mix(mix(uBase, uRim, rim), uGlow, uHighlight * 0.55);
    float alpha = clamp(uBaseAlpha + uHighlight * 0.1 + rim * uRimStrength, 0.0, 1.0);
    gl_FragColor = vec4(color, alpha);

    #include <tonemapping_fragment>
    #include <colorspace_fragment>
  }
`

/** Atlas-space chest centre and radius for the breathing displacement. */
export const CHEST_CENTRE = new Vector3(0, 2.35, 0.25)
const CHEST_RADIUS = 0.75

export function createSkinLook(): LayerLook & { material: ShaderMaterial } {
  const material = new ShaderMaterial({
    uniforms: {
      uBase: { value: new Color(SKIN_BASE) },
      uRim: { value: new Color(SKIN_RIM) },
      uBaseAlpha: { value: 0.07 },
      uRimStrength: { value: 0.55 },
      uRimPower: { value: 2.4 },
      uBreath: { value: 0 },
      uChest: { value: CHEST_CENTRE.clone() },
      uChestRadius: { value: CHEST_RADIUS },
      uGlow: { value: new Color(SKIN_GLOW) },
      uHighlight: { value: 0 },
    },
    vertexShader: SKIN_VERTEX,
    fragmentShader: SKIN_FRAGMENT,
    transparent: true,
    depthWrite: false,
    side: FrontSide,
    blending: NormalBlending,
  })

  return {
    material,
    setXray(enabled: boolean): void {
      setUniform(material, 'uBaseAlpha', enabled ? 0.025 : 0.07)
      setUniform(material, 'uRimStrength', enabled ? 0.85 : 0.55)
      setUniform(material, 'uRimPower', enabled ? 3.2 : 2.4)
      ;(material.uniforms['uRim']?.value as Color).set(enabled ? SKIN_RIM_XRAY : SKIN_RIM)
    },
    setBreath(amount: number): void {
      setUniform(material, 'uBreath', amount)
    },
    setHighlight(amount: number): void {
      setUniform(material, 'uHighlight', Math.min(1, Math.max(0, amount)))
    },
    dispose(): void {
      material.dispose()
    },
  }
}

export function createSolidLook(key: Exclude<LivingLayerKey, 'skin' | 'organs'>): LayerLook {
  const look = SOLID_LOOKS[key]
  const material = new MeshStandardMaterial({
    color: look.color,
    roughness: look.roughness,
    metalness: 0,
    emissive: look.emissive ?? '#000000',
    emissiveIntensity: look.emissiveIntensity ?? 0,
  })
  return {
    material,
    setXray(enabled: boolean): void {
      const opacity = enabled ? look.xrayOpacity : 1
      if (material.transparent !== opacity < 1) material.needsUpdate = true
      material.transparent = opacity < 1
      material.opacity = opacity
      material.depthWrite = opacity >= 1
    },
    setBreath(): void {},
    setHighlight(): void {},
    dispose(): void {
      material.dispose()
    },
  }
}

/**
 * Puts `material` on every mesh under `root` and frees the materials it
 * replaced (textures included: a layer's own maps are no longer referenced).
 */
export function replaceMaterials(root: Object3D, material: Material, renderOrder: number): void {
  const replaced = new Set<Material>()
  root.traverse((object) => {
    if (!(object instanceof Mesh)) return
    const current = (
      Array.isArray(object.material) ? object.material : [object.material]
    ) as Material[]
    for (const m of current) if (m !== material) replaced.add(m)
    object.material = material
    object.renderOrder = renderOrder
    object.castShadow = false
    object.receiveShadow = false
  })
  for (const m of replaced) {
    for (const value of Object.values(m)) {
      if (isTexture(value)) value.dispose()
    }
    m.dispose()
  }
}

export function readUniform(material: ShaderMaterial, name: string): number | null {
  const value: unknown = material.uniforms[name]?.value
  return typeof value === 'number' ? value : null
}

function setUniform(material: ShaderMaterial, name: string, value: number): void {
  const uniform = material.uniforms[name]
  if (uniform !== undefined) uniform.value = value
}

function isTexture(value: unknown): value is { dispose(): void } {
  return (
    typeof value === 'object' &&
    value !== null &&
    (value as { isTexture?: boolean }).isTexture === true
  )
}

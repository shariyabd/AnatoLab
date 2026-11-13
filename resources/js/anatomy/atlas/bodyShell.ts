/**
 * The translucent figure the atlas organs sit inside.
 *
 * Procedural on purpose. A sculpted body GLB would be one more asset with a
 * licence to clear (docs/asset-sources.md) and several megabytes to download
 * before the first organ appears; this is a few kilobytes of arithmetic, and
 * because the shell is a *reference frame* rather than anatomy, smooth lathe
 * profiles read better than a detailed skin would — detail on the shell would
 * compete with the organs it exists to frame.
 *
 * Everything is authored in atlas space (./types.ts): y up, soles at -5, crown
 * at +5, +z anterior. Proportions follow the usual ~7.5-heads figure: chin at
 * about 3.7, shoulders at 3.05, navel near 1.2, crotch at 0, knees at -2.55.
 *
 * The limbs are built by *rotating* rotationally symmetric lathes into place,
 * never by reflecting them. A reflected geometry has its triangle winding
 * reversed, and a front-face-culled translucent shell would then show its
 * inside wall on one side of the body only.
 */

import {
  BufferGeometry,
  CircleGeometry,
  Color,
  FrontSide,
  Group,
  LatheGeometry,
  Mesh,
  NormalBlending,
  ShaderMaterial,
  SphereGeometry,
  SplineCurve,
  TorusGeometry,
  Vector2,
  Vector3,
} from 'three'
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js'
import { disposeObject3D } from '../dispose'
import { SHADOW_INK } from '../palette'

/** Warm, pale body tone — `--color-surface-sunk` pushed a step towards skin. */
const SKIN_BASE = '#ecd9cb'
/**
 * The rim. It has to hold against a warm-white page (`--color-paper`), so it is
 * a muted terracotta between `--color-accent` and `--color-ink-soft` rather
 * than a pale glow that would vanish into the card.
 */
const SKIN_RIM = '#c47a63'
const SKIN_RIM_XRAY = '#b4553f'
/** Bone hint: warm grey, quieter than the skin so it never reads as a skeleton model. */
const BONE_BASE = '#d9cbbd'
const BONE_RIM = '#9c8574'

/** Name of each part, so a test (or a debugger) can find it in the scene. */
export const BODY_SHELL_NAME = 'atlas-body-shell'
export const SKELETON_HINT_NAME = 'atlas-skeleton-hint'
export const FLOOR_DISC_NAME = 'atlas-floor-disc'

interface RimLook {
  readonly baseAlpha: number
  readonly rimStrength: number
  readonly rimPower: number
  readonly rim: string
}

const SKIN_LOOK: RimLook = {
  baseAlpha: 0.07,
  rimStrength: 0.55,
  rimPower: 2.4,
  rim: SKIN_RIM,
}
const SKIN_LOOK_XRAY: RimLook = {
  baseAlpha: 0.025,
  rimStrength: 0.85,
  rimPower: 3.2,
  rim: SKIN_RIM_XRAY,
}
const BONE_LOOK: RimLook = {
  baseAlpha: 0.05,
  rimStrength: 0.3,
  rimPower: 1.8,
  rim: BONE_RIM,
}
const BONE_LOOK_XRAY: RimLook = {
  baseAlpha: 0.1,
  rimStrength: 0.5,
  rimPower: 1.6,
  rim: BONE_RIM,
}

const RIM_VERTEX = /* glsl */ `
  varying vec3 vNormal;
  varying vec3 vViewDir;

  void main() {
    vec4 mvPosition = modelViewMatrix * vec4(position, 1.0);
    vNormal = normalize(normalMatrix * normal);
    vViewDir = normalize(-mvPosition.xyz);
    gl_Position = projectionMatrix * mvPosition;
  }
`

/**
 * Fresnel rim: nearly clear where the surface faces the camera, dense where it
 * turns away. That is what lets organs read *through* the torso while the
 * silhouette still says "body". `abs()` keeps the response symmetric, so a
 * sliver of a limb seen edge-on never goes black.
 */
const RIM_FRAGMENT = /* glsl */ `
  uniform vec3 uBase;
  uniform vec3 uRim;
  uniform float uBaseAlpha;
  uniform float uRimStrength;
  uniform float uRimPower;
  uniform float uOpacity;

  varying vec3 vNormal;
  varying vec3 vViewDir;

  void main() {
    float facing = abs(dot(normalize(vNormal), normalize(vViewDir)));
    float rim = pow(1.0 - facing, uRimPower);
    vec3 color = mix(uBase, uRim, rim);
    float alpha = clamp((uBaseAlpha + rim * uRimStrength) * uOpacity, 0.0, 1.0);
    gl_FragColor = vec4(color, alpha);

    #include <tonemapping_fragment>
    #include <colorspace_fragment>
  }
`

const FLOOR_FRAGMENT = /* glsl */ `
  uniform vec3 uColor;
  uniform float uOpacity;
  varying vec2 vUv;

  void main() {
    float r = distance(vUv, vec2(0.5)) * 2.0;
    float falloff = pow(1.0 - smoothstep(0.0, 1.0, r), 1.8);
    gl_FragColor = vec4(uColor, falloff * uOpacity);

    #include <colorspace_fragment>
  }
`

const FLOOR_VERTEX = /* glsl */ `
  varying vec2 vUv;

  void main() {
    vUv = uv;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`

/** Radial and profile resolution. Smooth at 1080p; the whole shell is ~25k triangles. */
const RADIAL_SEGMENTS = 48
const PROFILE_SAMPLES = 56

export interface BodyShell {
  /** Shell + skeleton hint. Add to the scene once. */
  readonly group: Group
  /** 0..1, scales every alpha in the figure; 0 hides it outright. */
  setOpacity(opacity: number): void
  /** Raises the rim and brings the skeleton hint forward. */
  setXray(enabled: boolean): void
  readonly opacity: number
  readonly xray: boolean
  dispose(): void
}

export interface BodyShellOptions {
  /** Include the faint spine and ribcage hint. Default true. */
  readonly skeleton?: boolean
}

export function createBodyShell(options: BodyShellOptions = {}): BodyShell {
  const group = new Group()
  group.name = 'atlas-body'

  const skinMaterial = createRimMaterial(SKIN_BASE, SKIN_LOOK)
  const skin = new Mesh(buildBodyGeometry(), skinMaterial)
  skin.name = BODY_SHELL_NAME
  // Drawn after the organs and after any organ made translucent by X-ray, so
  // the rim lies over them rather than being sorted under them.
  skin.renderOrder = 10
  group.add(skin)

  let boneMaterial: ShaderMaterial | null = null
  if (options.skeleton !== false) {
    boneMaterial = createRimMaterial(BONE_BASE, BONE_LOOK)
    const bones = new Mesh(buildSkeletonHintGeometry(), boneMaterial)
    bones.name = SKELETON_HINT_NAME
    bones.renderOrder = 9
    group.add(bones)
  }

  let opacity = 1
  let xray = false

  const apply = (): void => {
    applyLook(skinMaterial, xray ? SKIN_LOOK_XRAY : SKIN_LOOK, opacity)
    if (boneMaterial !== null) applyLook(boneMaterial, xray ? BONE_LOOK_XRAY : BONE_LOOK, opacity)
    // Zero means gone, not "drawn with alpha 0": skip the draw calls entirely.
    group.visible = opacity > 0.001
  }

  return {
    group,
    get opacity() {
      return opacity
    },
    get xray() {
      return xray
    },
    setOpacity(value: number): void {
      opacity = Number.isFinite(value) ? Math.min(1, Math.max(0, value)) : 1
      apply()
    },
    setXray(enabled: boolean): void {
      xray = enabled
      apply()
    },
    dispose(): void {
      disposeObject3D(group)
    },
  }
}

/**
 * A soft warm pool under the feet — the atlas's plinth. Shader-drawn rather
 * than canvas-textured, so it exists (and is disposed) in every environment,
 * including the headless test suite.
 */
export function createFloorDisc(radius = 3.2): Mesh {
  const geometry = new CircleGeometry(radius, 64)
  geometry.rotateX(-Math.PI / 2)

  const material = new ShaderMaterial({
    uniforms: {
      uColor: { value: new Color(SHADOW_INK) },
      uOpacity: { value: 0.2 },
    },
    vertexShader: FLOOR_VERTEX,
    fragmentShader: FLOOR_FRAGMENT,
    transparent: true,
    depthWrite: false,
    toneMapped: false,
  })

  const disc = new Mesh(geometry, material)
  disc.name = FLOOR_DISC_NAME
  disc.position.y = -5.01
  disc.renderOrder = -1
  return disc
}

function createRimMaterial(base: string, look: RimLook): ShaderMaterial {
  const material = new ShaderMaterial({
    uniforms: {
      uBase: { value: new Color(base) },
      uRim: { value: new Color(look.rim) },
      uBaseAlpha: { value: look.baseAlpha },
      uRimStrength: { value: look.rimStrength },
      uRimPower: { value: look.rimPower },
      uOpacity: { value: 1 },
    },
    vertexShader: RIM_VERTEX,
    fragmentShader: RIM_FRAGMENT,
    transparent: true,
    // Never write depth: the shell must not occlude the organs inside it, and
    // its own far wall should show through its near one.
    depthWrite: false,
    side: FrontSide,
    blending: NormalBlending,
  })
  return material
}

function applyLook(material: ShaderMaterial, look: RimLook, opacity: number): void {
  const uniforms = material.uniforms
  ;(uniforms['uRim']?.value as Color).set(look.rim)
  setUniform(material, 'uBaseAlpha', look.baseAlpha)
  setUniform(material, 'uRimStrength', look.rimStrength)
  setUniform(material, 'uRimPower', look.rimPower)
  setUniform(material, 'uOpacity', opacity)
}

function setUniform(material: ShaderMaterial, name: string, value: number): void {
  const uniform = material.uniforms[name]
  if (uniform !== undefined) uniform.value = value
}

/** Reads a uniform back; exported for the tests, which cannot see a GPU. */
export function readUniform(material: ShaderMaterial, name: string): number | null {
  const value: unknown = material.uniforms[name]?.value
  return typeof value === 'number' ? value : null
}

// ------------------------------------------------------------------ geometry

/**
 * A lathe through a smooth spline of (radius, y) control points.
 *
 * Points run bottom to top; a radius of 0 at an end closes it. The spline is
 * what makes a dozen hand-picked numbers read as a body rather than a stack of
 * cones.
 */
function smoothLathe(
  profile: readonly [number, number][],
  samples = PROFILE_SAMPLES,
): LatheGeometry {
  const curve = new SplineCurve(profile.map(([r, y]) => new Vector2(r, y)))
  const points = curve.getSpacedPoints(samples).map((p) => new Vector2(Math.max(0, p.x), p.y))
  return new LatheGeometry(points, RADIAL_SEGMENTS)
}

function buildBodyGeometry(): BufferGeometry {
  const parts: BufferGeometry[] = []

  // Torso and pelvis, one profile from the perineum to the base of the neck.
  // Elliptical in section: depth is ~62 % of width at the chest.
  const torso = smoothLathe([
    [0, -0.42],
    [0.42, -0.36],
    [0.7, -0.1],
    [0.78, 0.28],
    [0.72, 0.8],
    [0.61, 1.3],
    [0.66, 1.85],
    [0.78, 2.35],
    [0.86, 2.8],
    [0.84, 3.08],
    [0.6, 3.32],
    [0.28, 3.46],
    [0.22, 3.52],
  ])
  torso.scale(1, 1, 0.62)
  parts.push(torso)

  // Neck: an open tube whose ends are buried in the torso and the head.
  const neck = smoothLathe(
    [
      [0.25, 3.36],
      [0.21, 3.6],
      [0.21, 3.72],
      [0.24, 3.86],
    ],
    16,
  )
  neck.scale(1, 1, 0.95)
  neck.translate(0, 0, -0.03)
  parts.push(neck)

  // Head: an egg, deeper than it is wide, with the jaw narrowing to the chin.
  const head = smoothLathe([
    [0, 3.72],
    [0.2, 3.75],
    [0.34, 3.86],
    [0.42, 4.1],
    [0.47, 4.42],
    [0.45, 4.72],
    [0.33, 4.93],
    [0, 5.0],
  ])
  head.scale(0.94, 1, 1.12)
  head.translate(0, 0, 0.03)
  parts.push(head)

  for (const side of [1, -1] as const) {
    parts.push(...buildLeg(side), ...buildArm(side))
  }

  const merged = mergeGeometries(parts, false)
  for (const part of parts) part.dispose()
  if (merged === null) throw new Error('Body shell geometry could not be merged.')
  merged.computeBoundingSphere()
  return merged
}

/** `side` is +1 for the patient's left (+x), -1 for the right. */
function buildLeg(side: 1 | -1): BufferGeometry[] {
  const leg = smoothLathe([
    [0.1, -4.8],
    [0.13, -4.5],
    [0.2, -3.75],
    [0.2, -3.2],
    [0.165, -2.55],
    [0.23, -2.0],
    [0.3, -1.0],
    [0.35, -0.3],
    [0.3, 0.05],
  ])
  // Pivot at the hip and angle the leg in, so the ankles sit closer together
  // than the hip joints — the gentle taper of a standing figure.
  const hipY = -0.1
  leg.translate(0, -hipY, 0)
  leg.rotateZ(-side * 0.022)
  leg.translate(side * 0.4, hipY, 0)

  const foot = new SphereGeometry(1, 20, 12)
  foot.scale(0.13, 0.09, 0.36)
  foot.translate(side * 0.31, -4.91, 0.12)

  return [leg, foot]
}

function buildArm(side: 1 | -1): BufferGeometry[] {
  // Hanging from the shoulder at the origin, then swung out a little.
  const length = 3.35
  const arm = smoothLathe([
    [0.075, -length],
    [0.1, -3.0],
    [0.13, -2.35],
    [0.11, -1.9],
    [0.14, -1.45],
    [0.17, -0.7],
    [0.19, -0.15],
    [0.12, 0.14],
  ])
  const abduction = side * 0.16
  const shoulder = new Vector3(side * 0.98, 3.0, -0.03)
  arm.rotateZ(abduction)
  arm.translate(shoulder.x, shoulder.y, shoulder.z)

  const deltoid = new SphereGeometry(0.25, 20, 14)
  deltoid.scale(1, 1.05, 0.95)
  deltoid.translate(shoulder.x, shoulder.y + 0.02, shoulder.z)

  // The hand continues the forearm's line.
  const handCentre = new Vector3(0, -length - 0.34, 0)
    .applyAxisAngle(new Vector3(0, 0, 1), abduction)
    .add(shoulder)
  const hand = new SphereGeometry(1, 16, 12)
  hand.scale(0.085, 0.36, 0.17)
  hand.rotateZ(abduction)
  hand.translate(handCentre.x, handCentre.y, handCentre.z)

  return [arm, deltoid, hand]
}

/**
 * Spine and ribcage, as a hint. Thin, few, and in the same rim material as the
 * skin — enough to orient the eye (the heart sits *behind* the sternum gap,
 * the kidneys either side of the lumbar spine) without pretending to be a
 * skeleton model.
 */
function buildSkeletonHintGeometry(): BufferGeometry {
  const parts: BufferGeometry[] = []

  // Vertebrae along a gentle S: lumbar lordosis, thoracic kyphosis, cervical
  // lordosis. z is posterior of the midline, inside the back wall.
  const vertebrae = 24
  for (let i = 0; i < vertebrae; i++) {
    const t = i / (vertebrae - 1)
    const y = -0.05 + t * 3.6
    const z = -0.3 + 0.06 * Math.sin(t * Math.PI * 2 - 0.4) - 0.05 * t
    const radius = 0.075 - t * 0.025
    const vertebra = new SphereGeometry(radius, 10, 6)
    vertebra.scale(1.25, 0.65, 1)
    vertebra.translate(0, y, z)
    parts.push(vertebra)
  }

  // Ten ribs from the upper chest to the costal margin, each an arc open at
  // the front (where cartilage and the sternum would be), sloping down
  // anteriorly as real ribs do.
  const ribs = 10
  for (let i = 0; i < ribs; i++) {
    const t = i / (ribs - 1)
    const y = 3.0 - t * 1.45
    const halfWidth = 0.52 + Math.sin(t * Math.PI * 0.85) * 0.2
    const gap = 0.55 + t * 0.9
    const arc = Math.PI * 2 - gap

    const rib = new TorusGeometry(1, 0.022, 5, 40, arc)
    rib.rotateX(Math.PI / 2)
    rib.rotateY(-(Math.PI / 2 + gap / 2))
    rib.scale(halfWidth, 1, halfWidth * 0.66)
    rib.rotateX(0.28)
    rib.translate(0, y, -0.04)
    parts.push(rib)
  }

  const merged = mergeGeometries(parts, false)
  for (const part of parts) part.dispose()
  if (merged === null) throw new Error('Skeleton hint geometry could not be merged.')
  merged.computeBoundingSphere()
  return merged
}

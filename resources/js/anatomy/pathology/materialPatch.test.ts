import { describe, expect, it } from 'vitest'
import {
  DataTexture,
  MeshLambertMaterial,
  MeshPhysicalMaterial,
  MeshStandardMaterial,
  RGBAFormat,
  ShaderLib,
  Vector3,
  type Material,
  type WebGLRenderer,
} from 'three'
import {
  PATHOLOGY_PRESETS,
  PATHOLOGY_PRESET_KEYS,
  createRandom,
  defaultSeed,
  isPathologyPreset,
} from './presets'
import {
  PATHOLOGY_PROGRAM_KEY,
  createPathologyUniforms,
  createPatchedMaterial,
  isPatched,
  patchShader,
  uniformsOf,
  type PatchGeometry,
  type PatchableShader,
} from './materialPatch'
import type { PathologyPreset } from '../types'

/** The two kinds every preset must run on: a textured Tripo shell and an untextured BP3D node. */
function texturedPhysical(): MeshPhysicalMaterial {
  const texture = new DataTexture(new Uint8Array([200, 80, 70, 255]), 1, 1, RGBAFormat)
  return new MeshPhysicalMaterial({ map: texture, roughness: 0.45, clearcoat: 0.25 })
}

function untexturedStandard(): MeshStandardMaterial {
  return new MeshStandardMaterial({ color: 0xc74849, roughness: 0.45 })
}

const GEOMETRY: PatchGeometry = {
  centre: new Vector3(0, 0, 0),
  boundsMin: new Vector3(-1.9, -1.9, -1.9),
  boundsMax: new Vector3(1.9, 1.9, 1.9),
  region: null,
  lumpCentre: new Vector3(0, 0, 1.9),
  crack: { normal: new Vector3(0, 1, 0), constant: 0, tangent: new Vector3(1, 0, 0) },
  seedOffset: new Vector3(1, 2, 3),
}

function shaderFor(kind: 'physical' | 'standard' | 'lambert'): PatchableShader {
  const source = ShaderLib[kind]
  return {
    vertexShader: source.vertexShader,
    fragmentShader: source.fragmentShader,
    uniforms: {},
  }
}

/** Runs a material's own onBeforeCompile the way the renderer does. */
function compile(material: Material, kind: 'physical' | 'standard'): PatchableShader {
  const shader = shaderFor(kind)
  material.onBeforeCompile(shader as never, {} as WebGLRenderer)
  return shader
}

describe('pathology presets', () => {
  it('defines exactly the eighteen C5 keys, each describing itself', () => {
    expect(PATHOLOGY_PRESET_KEYS).toHaveLength(18)
    expect(Object.keys(PATHOLOGY_PRESETS).sort()).toEqual([...PATHOLOGY_PRESET_KEYS].sort())
    for (const key of PATHOLOGY_PRESET_KEYS) {
      const spec = PATHOLOGY_PRESETS[key]
      expect(spec.key).toBe(key)
      expect(spec.look.length).toBeGreaterThan(10)
      expect(spec.suits.length).toBeGreaterThan(0)
      expect(spec.regionRadius).toBeGreaterThan(0)
    }
  })

  it('recognises preset keys and nothing else', () => {
    expect(isPathologyPreset('tar-deposits')).toBe(true)
    expect(isPathologyPreset('smoking')).toBe(false)
    expect(isPathologyPreset(null)).toBe(false)
  })

  it('gives each preset a stable default seed and a deterministic random stream', () => {
    expect(defaultSeed('stones')).toBe(defaultSeed('stones'))
    expect(defaultSeed('stones')).not.toBe(defaultSeed('cysts'))

    const a = createRandom(42)
    const b = createRandom(42)
    const c = createRandom(43)
    const first = [a(), a(), a()]
    expect([b(), b(), b()]).toEqual(first)
    expect([c(), c(), c()]).not.toEqual(first)
    for (const value of first) {
      expect(value).toBeGreaterThanOrEqual(0)
      expect(value).toBeLessThan(1)
    }
  })

  it('keeps every preset visually distinct at the uniform level', () => {
    const fingerprints = PATHOLOGY_PRESET_KEYS.map((key) => {
      const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS[key], GEOMETRY)
      return JSON.stringify(
        Object.entries(uniforms)
          .filter(([name]) => !['paIntensity', 'paSeed', 'paCentre'].includes(name))
          .map(([, uniform]) => uniform.value),
      )
    })
    expect(new Set(fingerprints).size).toBe(PATHOLOGY_PRESET_KEYS.length)
  })
})

describe('pathology material patch', () => {
  describe.each(PATHOLOGY_PRESET_KEYS)('%s', (preset: PathologyPreset) => {
    it.each([
      ['textured physical (Tripo)', texturedPhysical, 'physical'],
      ['untextured standard (BodyParts3D)', untexturedStandard, 'standard'],
    ] as const)('patches a %s material without throwing', (_label, make, kind) => {
      const original = make()
      const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS[preset], GEOMETRY)
      const patched = createPatchedMaterial(original, uniforms)

      const shader = compile(patched, kind)

      expect(shader.vertexShader).toContain('paDisplace(')
      expect(shader.vertexShader).toContain('#include <project_vertex>')
      expect(shader.fragmentShader).toContain('PaSample paS = paEvaluate(vPaPos);')
      expect(shader.fragmentShader).toContain('roughnessFactor = clamp(')
      expect(shader.fragmentShader).toContain('paBumped')
      expect(shader.fragmentShader).toContain('totalEmissiveRadiance += paEmissive')
      // Every uniform bound, and bound to the condition's own object.
      for (const [name, uniform] of Object.entries(uniforms)) {
        expect(shader.uniforms[name]).toBe(uniform)
      }
      // The original is never touched.
      expect(isPatched(original)).toBe(false)
      expect(original.customProgramCacheKey()).not.toBe(PATHOLOGY_PROGRAM_KEY)
    })
  })

  it('reports every injection point on the physical shader', () => {
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS['tar-deposits'], GEOMETRY)
    const report = patchShader(shaderFor('physical'), uniforms)
    expect(report).toEqual({
      vertex: true,
      colour: true,
      roughness: true,
      normal: true,
      emissive: true,
      clearcoat: true,
    })
  })

  it('degrades on a non-PBR shader instead of throwing', () => {
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS.inflammation, GEOMETRY)
    const shader = shaderFor('lambert')
    const report = patchShader(shader, uniforms)
    expect(report.colour).toBe(true)
    expect(report.roughness).toBe(false)
    expect(report.clearcoat).toBe(false)
    expect(shader.fragmentShader).not.toContain('roughnessFactor = clamp(')

    const lambert = createPatchedMaterial(new MeshLambertMaterial(), uniforms)
    expect(() =>
      lambert.onBeforeCompile(shaderFor('lambert') as never, {} as WebGLRenderer),
    ).not.toThrow()
  })

  it('shares one program key across presets, seeds and base materials', () => {
    const keys = new Set<string>()
    for (const preset of PATHOLOGY_PRESET_KEYS) {
      const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS[preset], GEOMETRY)
      keys.add(createPatchedMaterial(texturedPhysical(), uniforms).customProgramCacheKey())
      keys.add(createPatchedMaterial(untexturedStandard(), uniforms).customProgramCacheKey())
    }
    expect([...keys]).toEqual([PATHOLOGY_PROGRAM_KEY])

    // One hook function for all of them, so the default key would match too.
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS.stones, GEOMETRY)
    const a = createPatchedMaterial(texturedPhysical(), uniforms)
    const b = createPatchedMaterial(untexturedStandard(), uniforms)
    expect(a.onBeforeCompile).toBe(b.onBeforeCompile)
  })

  it('carries the patch through clone(), sharing the uniforms', () => {
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS.haemorrhage, GEOMETRY)
    const patched = createPatchedMaterial(texturedPhysical(), uniforms)
    const hoverClone = patched.clone()

    expect(isPatched(hoverClone)).toBe(true)
    expect(uniformsOf(hoverClone)).toBe(uniforms)
    expect(hoverClone.customProgramCacheKey()).toBe(PATHOLOGY_PROGRAM_KEY)
    expect(hoverClone.map).toBe(patched.map)
  })

  it('shares textures with the original rather than copying them', () => {
    const original = texturedPhysical()
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS.atrophy, GEOMETRY)
    const patched = createPatchedMaterial(original, uniforms)
    expect(patched).not.toBe(original)
    expect(patched.map).toBe(original.map)
  })

  it('builds identical uniforms from identical inputs', () => {
    const a = createPathologyUniforms(PATHOLOGY_PRESETS.fracture, GEOMETRY)
    const b = createPathologyUniforms(PATHOLOGY_PRESETS.fracture, GEOMETRY)
    expect(JSON.stringify(a)).toBe(JSON.stringify(b))
    expect(a.paIntensity.value).toBe(0)
  })

  it('drops the bias when a region already says where', () => {
    const regional = createPathologyUniforms(PATHOLOGY_PRESETS.clouding, {
      ...GEOMETRY,
      region: { centre: new Vector3(1, 0, 0), radius: 0.5 },
    })
    expect(regional.paBias.value.w).toBe(0)
    expect(regional.paRegion.value.toArray()).toEqual([1, 0, 0, 0.5])

    const whole = createPathologyUniforms(PATHOLOGY_PRESETS.clouding, GEOMETRY)
    expect(whole.paBias.value.w).toBe(1)
  })
})

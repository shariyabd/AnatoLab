import { describe, expect, it } from 'vitest'
import {
  BoxGeometry,
  DataTexture,
  Group,
  Mesh,
  MeshPhysicalMaterial,
  MeshStandardMaterial,
  RGBAFormat,
  ShaderLib,
  Vector3,
  type Material,
  type WebGLRenderer,
} from 'three'
import {
  TISSUE_PROGRAM_KEY,
  applyTissueMaterials,
  classifyTissue,
  createTissueMaterial,
  isPipelineTissue,
  isTissueMaterial,
  tissueKindOf,
  tissueLook,
  type TissuePatchableShader,
} from './tissue'
import {
  PATHOLOGY_PROGRAM_KEY,
  createPathologyUniforms,
  createPatchedMaterial,
  type PatchGeometry,
} from './pathology/materialPatch'
import { PATHOLOGY_PRESETS } from './pathology/presets'

function physicalShader(): TissuePatchableShader {
  return {
    vertexShader: ShaderLib.physical.vertexShader,
    fragmentShader: ShaderLib.physical.fragmentShader,
    uniforms: {},
  }
}

function compile(material: Material): TissuePatchableShader {
  const shader = physicalShader()
  material.onBeforeCompile(shader as never, {} as WebGLRenderer)
  return shader
}

describe('classifyTissue', () => {
  it.each([
    ['heart__aorta', 'cardiovascular-tissue', 'artery'],
    ['heart__coronary-arteries', 'cardiovascular-tissue', 'artery'],
    ['heart__superior-vena-cava', 'cardiovascular-tissue', 'vein'],
    ['heart__pulmonary-trunk', 'cardiovascular-tissue', 'vein'],
    ['heart__left-ventricle', 'cardiovascular-tissue', 'muscle'],
    ['biceps-brachii__long-head', 'muscle-tissue', 'muscle'],
    ['biceps-brachii__humerus', 'bone-tissue', 'bone'],
    ['knee-joint__medial-meniscus', 'cartilage-tissue', 'cartilage'],
    ['knee-joint__anterior-cruciate-ligament', 'ligament-tissue', 'ligament'],
    ['liver__right-lobe', 'digestive-tissue', 'gland'],
    ['kidneys__left-kidney', 'urinary-tissue', 'gland'],
    ['kidneys__right-ureter', 'urinary-tissue', 'mucosa'],
    ['stomach__fundus', 'digestive-tissue', 'mucosa'],
    ['lungs__right-superior-lobe', 'respiratory-tissue', 'lung'],
    ['lungs__trachea', 'respiratory-tissue', 'cartilage'],
    ['brain__frontal-lobe', 'nervous-tissue', 'neural'],
    ['peripheral-nerves__sciatic-nerve', 'nervous-tissue', 'nerve'],
    ['eyeball__vitreous-body', 'sensory-tissue', 'fluid'],
    ['skull__teeth', 'teeth-tissue', 'enamel'],
    ['lymphatic-system__thoracic-duct', 'lymphatic-tissue', 'lymph'],
    ['lymphatic-system__spleen', 'lymphatic-tissue', 'gland'],
    ['diaphragm__central-tendon', 'respiratory-tissue', 'ligament'],
    ['diaphragm__left-dome', 'respiratory-tissue', 'muscle'],
    ['thymus__left-brachiocephalic-vein', 'lymphatic-tissue', 'vein'],
    ['skin__abdomen', 'skin-tissue', 'skin'],
    // `adductor` contains `duct`; it is a muscle, not a duct.
    ['hand__adductor-pollicis', 'musculoskeletal-tissue', 'muscle'],
    ['pancreas__pancreatic-duct', 'digestive-tissue', 'mucosa'],
  ] as const)('%s is %s → %s', (node, material, kind) => {
    expect(classifyTissue(node, material).kind).toBe(kind)
  })

  it('colours organs by their own specimen colour, not one per system', () => {
    const liver = classifyTissue('liver__right-lobe', 'digestive-tissue').color
    const pancreas = classifyTissue('pancreas__head', 'digestive-tissue').color
    const stomach = classifyTissue('stomach__body', 'digestive-tissue').color

    expect(new Set([liver, pancreas, stomach]).size).toBe(3)
    expect(classifyTissue('liver__gallbladder', 'digestive-tissue').color).not.toBe(liver)
  })

  it('draws vessels in the atlas convention whatever the organ', () => {
    expect(classifyTissue('pancreas__splenic-artery', 'digestive-tissue').color).toBe(
      tissueLook('artery').color,
    )
    expect(classifyTissue('spleen__splenic-vein', 'lymphatic-tissue').color).toBe(
      tissueLook('vein').color,
    )
  })
})

describe('createTissueMaterial', () => {
  it('builds a physical material with the kind’s finish', () => {
    const material = createTissueMaterial('knee-joint__femur', 'bone-tissue')

    expect(material).toBeInstanceOf(MeshPhysicalMaterial)
    expect(isTissueMaterial(material)).toBe(true)
    expect(tissueKindOf(material)).toBe('bone')
    expect(material.roughness).toBeCloseTo(tissueLook('bone').roughness)
    expect(material.customProgramCacheKey()).toBe(TISSUE_PROGRAM_KEY)
  })

  it('makes fluids see-through', () => {
    const material = createTissueMaterial('eyeball__vitreous-body', 'sensory-tissue')

    expect(material.transparent).toBe(true)
    expect(material.opacity).toBeLessThan(1)
    expect(material.depthWrite).toBe(false)
  })

  it('splices the procedural surface into three’s physical shader', () => {
    const shader = compile(createTissueMaterial('heart__left-ventricle', 'cardiovascular-tissue'))

    expect(shader.fragmentShader).toContain('vec2 tsF = tsField(vTsPos);')
    expect(shader.fragmentShader).toContain('float tsHeight')
    expect(shader.vertexShader).toContain('vTsPos = transformed;')
    expect(Object.keys(shader.uniforms)).toEqual(
      expect.arrayContaining(['tsParams', 'tsMottleColour', 'tsAxis', 'tsSurface']),
    )
  })

  it('keeps the patch through clone(), which the hover highlight relies on', () => {
    const material = createTissueMaterial('stomach__body', 'digestive-tissue')
    const copy = material.clone()

    expect(isTissueMaterial(copy)).toBe(true)
    expect(copy.customProgramCacheKey()).toBe(TISSUE_PROGRAM_KEY)
    expect(compile(copy).fragmentShader).toContain('tsField')
  })
})

describe('applyTissueMaterials', () => {
  function organ(): { root: Group; meshes: Record<string, Mesh> } {
    const shared = new MeshStandardMaterial({ name: 'cardiovascular-tissue', color: 0x571010 })
    const root = new Group()
    root.name = 'heart'
    const meshes: Record<string, Mesh> = {}
    for (const name of ['heart__aorta', 'heart__left-ventricle', 'heart__superior-vena-cava']) {
      const mesh = new Mesh(new BoxGeometry(1, 3, 1), shared)
      mesh.name = name
      root.add(mesh)
      meshes[name] = mesh
    }
    return { root, meshes }
  }

  it('gives every pipeline structure its own tissue material', () => {
    const { root, meshes } = organ()

    expect(applyTissueMaterials(root)).toBe(3)

    const aorta = meshes['heart__aorta']?.material as Material
    const ventricle = meshes['heart__left-ventricle']?.material as Material
    const cava = meshes['heart__superior-vena-cava']?.material as Material

    expect(tissueKindOf(aorta)).toBe('artery')
    expect(tissueKindOf(ventricle)).toBe('muscle')
    expect(tissueKindOf(cava)).toBe('vein')
    expect(aorta).not.toBe(ventricle)
  })

  it('runs fibres along each mesh’s long axis', () => {
    const { root, meshes } = organ()
    applyTissueMaterials(root)
    const material = meshes['heart__aorta']?.material as MeshPhysicalMaterial
    const shader = compile(material)

    expect((shader.uniforms['tsAxis']?.value as Vector3).toArray()).toEqual([0, 1, 0])
  })

  it('leaves textured, unnamed and non-structure materials alone', () => {
    const texture = new DataTexture(new Uint8Array([200, 80, 70, 255]), 1, 1, RGBAFormat)
    const textured = new MeshStandardMaterial({ name: 'digestive-tissue', map: texture })
    const unnamed = new MeshStandardMaterial({ color: 0xc74849 })
    const loose = new MeshStandardMaterial({ name: 'digestive-tissue' })

    const root = new Group()
    const a = new Mesh(new BoxGeometry(), textured)
    a.name = 'stomach__body'
    const b = new Mesh(new BoxGeometry(), unnamed)
    b.name = 'stomach__fundus'
    const c = new Mesh(new BoxGeometry(), loose)
    c.name = 'stomach'
    root.add(a, b, c)

    expect(isPipelineTissue(textured)).toBe(false)
    expect(applyTissueMaterials(root)).toBe(0)
    expect(a.material).toBe(textured)
    expect(b.material).toBe(unnamed)
    expect(c.material).toBe(loose)
  })
})

describe('tissue under a pathology condition', () => {
  const geometry: PatchGeometry = {
    centre: new Vector3(0, 0, 0),
    boundsMin: new Vector3(-1.9, -1.9, -1.9),
    boundsMax: new Vector3(1.9, 1.9, 1.9),
    region: null,
    lumpCentre: null,
    crack: null,
    seedOffset: new Vector3(1, 2, 3),
  }

  it('keeps the tissue surface and gets its own program key', () => {
    const tissue = createTissueMaterial('stomach__body', 'digestive-tissue')
    const uniforms = createPathologyUniforms(PATHOLOGY_PRESETS.inflammation, geometry)
    const patched = createPatchedMaterial(tissue, uniforms)

    expect(patched.customProgramCacheKey()).toBe(`${PATHOLOGY_PROGRAM_KEY}|${TISSUE_PROGRAM_KEY}`)

    const shader = compile(patched)
    expect(shader.fragmentShader).toContain('paEvaluate')
    expect(shader.fragmentShader).toContain('tsField')
    // Tissue colour first, then the condition acts on it.
    expect(shader.fragmentShader.indexOf('vec2 tsF')).toBeLessThan(
      shader.fragmentShader.indexOf('PaSample paS = paEvaluate'),
    )

    // The hover clone of a patched tissue material keeps both.
    const hover = patched.clone()
    expect(hover.customProgramCacheKey()).toBe(`${PATHOLOGY_PROGRAM_KEY}|${TISSUE_PROGRAM_KEY}`)
  })
})

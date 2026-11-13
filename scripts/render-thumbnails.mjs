#!/usr/bin/env node
/**
 * Renders one specimen thumbnail per shipped organ model — handover 18, lane
 * W1-THUMBS; BodyParts3D mode added by handover 19, lane A1. The Explore
 * library cards and the atlas legend read these through
 * `organs.thumbnail_path`; nothing on the request path renders WebGL to get one.
 *
 * Why a real browser: the models are meshopt-compressed, and the only renderer
 * that draws them exactly as a student sees them is the one in the viewer —
 * three.js on WebGL. Headless Chromium with SwiftShader gives us that without a
 * GPU, so the command runs the same on a laptop and in CI.
 *
 *   static server (repo root) → headless Chromium → three.js scene per organ
 *   → PNG with alpha → sharp → public/images/organs/<slug>.webp
 *
 * Usage:
 *   node scripts/render-thumbnails.mjs                   every model in public/models
 *   node scripts/render-thumbnails.mjs --only=heart,lungs
 *   node scripts/render-thumbnails.mjs --png-dir=<dir>   also keep the raw 512px PNGs
 *
 * BodyParts3D organs (untextured). Every structure gets the organ viewer's own
 * tissue material — resources/js/anatomy/tissue.ts, transpiled at start-up and
 * served to the page, so a thumbnail and the Explore viewer classify a
 * structure identically (muscle, bone, cartilage, mucosa, gland, vessel …) —
 * plus a thumbnail finish on top (THUMB_* tables below): a little more
 * per-structure tint so neighbouring regions read apart, a wetter clearcoat on
 * linings, and a few organ-specific surfaces (the tongue's papillae). The
 * whole-body networks (vascular system, lymphatic system, peripheral nerves)
 * are thickened and drawn over a faint silhouette of the body's skin, framed
 * head to mid-thigh with the lower edge faded out:
 *   node scripts/render-thumbnails.mjs --manifest=public/models/bp3d/manifest.json [--only=stomach]
 *     Never overwrites the thumbnail of an organ that has a textured model in
 *     public/models/ (the nine Tripo organs keep theirs); pass
 *     --suffix=-bp3d to render those under a different name instead.
 *   --out-dir=<dir>     write the .webp files there instead of public/images/organs
 *                       (QA renders that must not replace a shipped thumbnail)
 *
 *   --debug-structures  colour every structure a distinct hue (QA of region splits;
 *                       combine with --png-dir and --suffix so no shipped file changes)
 *   --turn=<degrees>    yaw of the organ view (default −30, the three-quarter view)
 *
 * Full-body layer composite, for checking orientation and proportion:
 *   node scripts/render-thumbnails.mjs --manifest=public/models/bp3d/manifest.json \
 *     --layers=skin,skeleton --out=<file.png> [--view=front|left|right|back]
 */

import { existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs'
import { createServer } from 'node:http'
import { dirname, extname, relative, resolve, sep } from 'node:path'
import { parseArgs } from 'node:util'

import { chromium } from '@playwright/test'
import sharp from 'sharp'

import { transformSync } from 'esbuild'

import { LAYER_TISSUE, SYSTEM_TISSUE } from './bp3d/lib/palette.mjs'
import { MODEL_DIR, readFitSize, repoRoot } from './lib/config.mjs'

/** Canvas the scene is drawn at. Downsampled afterwards, which is free antialiasing. */
const RENDER_SIZE = 512
/** What ships. Library cards display at ≤ 192 CSS px, so this covers 2× screens. */
const OUTPUT_SIZE = 384
const WEBP_QUALITY = 82
/** Fraction of the frame the organ's longest projected side should fill. */
const FILL = 0.8

const PAGE_PATH = '/__render-thumbnails.html'
/** The organ viewer's tissue module, transpiled for the page (see the header). */
const TISSUE_PATH = '/__tissue.mjs'
const TISSUE_SOURCE = resolve(repoRoot, 'resources/js/anatomy/tissue.ts')

/**
 * Whole-body networks: at FIT size a nerve or a lymphatic vessel is a hairline,
 * so these are inflated along their normals (FIT units) and drawn over a faint
 * silhouette of the skin layer, framed from the crown down to `keep` of the
 * body's height with the lower `fade` of the frame faded out.
 */
const THUMB_NETWORKS = {
  'vascular-system': { inflate: 0.006, keep: 0.55, fade: 0.2, turn: -14 },
  'lymphatic-system': { inflate: 0.007, keep: 0.55, fade: 0.2, turn: -14 },
  'peripheral-nerves': { inflate: 0.009, keep: 0.55, fade: 0.2, turn: -14 },
}

/** Yaw (degrees) for organs the default three-quarter view (−30°) shows badly. */
const THUMB_TURN = {
  // In profile the nasal bones, cartilages and septum read as a nose.
  nose: -75,
  // From behind: the pineal body sits between the thalami, above the colliculi.
  'pineal-gland': 160,
}

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.mjs': 'text/javascript; charset=utf-8',
  '.json': 'application/json',
  '.glb': 'model/gltf-binary',
  '.gltf': 'model/gltf+json',
  '.wasm': 'application/wasm',
  '.webp': 'image/webp',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.ktx2': 'image/ktx2',
}

const { values: args } = parseArgs({
  options: {
    only: { type: 'string' },
    'png-dir': { type: 'string' },
    manifest: { type: 'string' },
    suffix: { type: 'string' },
    layers: { type: 'string' },
    out: { type: 'string' },
    view: { type: 'string' },
    'debug-structures': { type: 'boolean' },
    turn: { type: 'string' },
    'out-dir': { type: 'string' },
    help: { type: 'boolean', short: 'h' },
  },
})

const OUTPUT_DIR = resolve(repoRoot, args['out-dir'] ?? 'public/images/organs')
const FIT_SIZE = readFitSize()

if (args.help) {
  console.log(readFileSync(new URL(import.meta.url), 'utf8').split('*/')[0])
  process.exit(0)
}

const onlyList = args.only
  ? args.only
      .split(',')
      .map((slug) => slug.trim())
      .filter(Boolean)
  : null

/** Organs with a textured (Tripo) model: their thumbnails are never overwritten here. */
const texturedSlugs = readdirSync(resolve(repoRoot, MODEL_DIR))
  .filter((name) => name.endsWith('.glb'))
  .map((name) => name.slice(0, -'.glb'.length))
  .sort()

/**
 * The render queue: `{ slug, url, output, tissue? }`. `tissue` switches the page
 * to the untextured BodyParts3D material path.
 */
let jobs = []
let layerJob = null

if (args.manifest) {
  const manifestPath = resolve(repoRoot, args.manifest)
  const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'))

  if (args.layers) {
    const keys = args.layers
      .split(',')
      .map((key) => key.trim())
      .filter(Boolean)
    const layers = keys.map((key) => {
      const layer = manifest.layers.find((candidate) => candidate.key === key)
      if (!layer) {
        console.error(`The manifest has no layer "${key}".`)
        process.exit(1)
      }
      return { key, url: `/public/${layer.file}`, tissue: LAYER_TISSUE[key] }
    })

    if (!args.out) {
      console.error('--layers needs --out=<file.png>.')
      process.exit(1)
    }

    layerJob = { layers, output: resolve(args.out), view: args.view ?? 'front' }
  } else {
    const suffix = args.suffix ?? ''
    const organs = manifest.organs.filter(
      (organ) => onlyList === null || onlyList.includes(organ.slug),
    )
    const unknown = (onlyList ?? []).filter((slug) => !organs.some((organ) => organ.slug === slug))

    if (unknown.length > 0) {
      console.error(`Not in ${args.manifest}: ${unknown.join(', ')}`)
      process.exit(1)
    }

    for (const organ of organs) {
      if (suffix === '' && texturedSlugs.includes(organ.slug)) {
        console.log(
          `– ${organ.slug}: keeps its textured-model thumbnail (use --suffix to render anyway)`,
        )
        continue
      }

      const network = THUMB_NETWORKS[organ.slug]
      const skin = manifest.layers?.find((layer) => layer.key === 'skin')
      jobs.push({
        slug: organ.slug,
        url: `/public/${organ.file}`,
        output: resolve(OUTPUT_DIR, `${organ.slug}${suffix}.webp`),
        tissue: SYSTEM_TISSUE[organ.system] ?? SYSTEM_TISSUE.digestive,
        network:
          network && skin
            ? {
                ...network,
                // FIT space → atlas: atlas = position + p · size / FIT_SIZE (C1),
                // so the skin goes into the organ's frame by the inverse.
                ghost: {
                  url: `/public/${skin.file}`,
                  position: organ.placement.position,
                  scale: FIT_SIZE / organ.placement.size,
                },
              }
            : null,
      })
    }
  }
} else {
  const requested = onlyList ?? texturedSlugs
  const unknown = requested.filter((slug) => !texturedSlugs.includes(slug))
  if (unknown.length > 0) {
    console.error(`No model for: ${unknown.join(', ')}. Available: ${texturedSlugs.join(', ')}`)
    process.exit(1)
  }

  jobs = requested.map((slug) => ({
    slug,
    url: `/public/models/${slug}.glb`,
    output: resolve(OUTPUT_DIR, `${slug}.webp`),
    tissue: null,
  }))
}

// ---------------------------------------------------------------------------
// The page. Plain ES modules straight out of node_modules via an import map, so
// there is no bundler step between the viewer's three.js and this one.
// ---------------------------------------------------------------------------

const PAGE_HTML = `<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>html,body{margin:0;background:transparent}canvas{display:block}</style>
<script type="importmap">
{ "imports": {
  "three": "/node_modules/three/build/three.module.js",
  "three/addons/": "/node_modules/three/examples/jsm/"
} }
</script>
</head>
<body>
<script type="module">
import * as THREE from 'three'
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js'
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js'
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js'
import { createTissueMaterial } from '${TISSUE_PATH}'

const SIZE = ${RENDER_SIZE}
const FILL = ${FILL}

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true })
renderer.setPixelRatio(1)
renderer.setSize(SIZE, SIZE)
renderer.setClearColor(0x000000, 0)
renderer.outputColorSpace = THREE.SRGBColorSpace
renderer.toneMapping = THREE.ACESFilmicToneMapping
renderer.toneMappingExposure = 1.0
document.body.appendChild(renderer.domElement)

const scene = new THREE.Scene()
const pmrem = new THREE.PMREMGenerator(renderer)
scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture
scene.environmentIntensity = 0.8
pmrem.dispose()

// Warm key from upper left-front, cool rim from behind, soft fill from below:
// the classic specimen-photography triangle. The room map supplies the rest.
const key = new THREE.DirectionalLight(0xffe4c4, 2.8)
key.position.set(-3, 4, 5)
const rim = new THREE.DirectionalLight(0xcfe0ff, 1.4)
rim.position.set(3.5, 2.5, -4)
const fill = new THREE.HemisphereLight(0xfff6ee, 0x2a2622, 0.55)
scene.add(key, rim, fill)

const camera = new THREE.PerspectiveCamera(28, 1, 0.01, 200)

const loader = new GLTFLoader()
loader.setMeshoptDecoder(MeshoptDecoder)

let current = []

/** Every vertex in world space — the exact silhouette, not a loose bounding box. */
function worldPoints(roots) {
  const points = []
  const v = new THREE.Vector3()
  for (const root of roots) {
    root.updateMatrixWorld(true)
    root.traverse((node) => {
      if (!node.isMesh) return
      const position = node.geometry.attributes.position
      const step = Math.max(1, Math.floor(position.count / 40000))
      for (let i = 0; i < position.count; i += step) {
        v.fromBufferAttribute(position, i).applyMatrix4(node.matrixWorld)
        points.push(v.clone())
      }
    })
  }
  return points
}

/**
 * Centre the projected silhouette and scale it so its longer side fills FILL of
 * the frame. Iterated because perspective makes both corrections interact.
 */
function frame(points, direction, fillRatio = FILL) {
  const box = new THREE.Box3().setFromPoints(points)
  const target = box.getCenter(new THREE.Vector3())
  let distance = box.getSize(new THREE.Vector3()).length() * 2
  const right = new THREE.Vector3()
  const up = new THREE.Vector3()
  const p = new THREE.Vector3()

  for (let pass = 0; pass < 6; pass++) {
    camera.position.copy(target).addScaledVector(direction, distance)
    camera.lookAt(target)
    camera.updateMatrixWorld(true)
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity
    for (const point of points) {
      p.copy(point).project(camera)
      if (p.x < minX) minX = p.x
      if (p.x > maxX) maxX = p.x
      if (p.y < minY) minY = p.y
      if (p.y > maxY) maxY = p.y
    }
    const extent = Math.max((maxX - minX) * camera.aspect, maxY - minY) / 2
    // Shift the target so the silhouette's NDC centre lands on 0,0.
    const halfHeight = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * distance
    right.setFromMatrixColumn(camera.matrixWorld, 0)
    up.setFromMatrixColumn(camera.matrixWorld, 1)
    target.addScaledVector(right, ((minX + maxX) / 2) * halfHeight * camera.aspect)
    target.addScaledVector(up, ((minY + maxY) / 2) * halfHeight)
    distance *= extent / fillRatio
  }
  camera.position.copy(target).addScaledVector(direction, distance)
  camera.lookAt(target)
  camera.near = distance / 50
  camera.far = distance * 50
  camera.updateProjectionMatrix()
}

function clear() {
  for (const model of current) {
    scene.remove(model)
    model.traverse((node) => {
      if (!node.isMesh) return
      node.geometry.dispose()
      for (const material of [node.material].flat()) {
        for (const value of Object.values(material)) if (value && value.isTexture) value.dispose()
        material.dispose()
      }
    })
  }
  current = []
}

/** Small, stable hash of a node name → 0…1, for per-structure tint variation. */
function hash01(text) {
  let h = 2166136261
  for (let i = 0; i < text.length; i++) h = Math.imul(h ^ text.charCodeAt(i), 16777619)
  return ((h >>> 0) % 10000) / 10000
}

/**
 * The BodyParts3D material: geometry-only source, so colour is ours. A
 * physical material with a wet clearcoat and a little sheen reads as tissue
 * rather than plastic. Vessels named in the node are coloured as vessels.
 */
function tissueMaterial(tissue, nodeName, options = {}) {
  const colour = new THREE.Color(tissue.color)
  if (/arter|aorta/.test(nodeName)) colour.set('#b8322c')
  else if (/vein|vena|sinus/.test(nodeName)) colour.set('#3d5aa3')
  else if (/nerve/.test(nodeName)) colour.set('#e2c65e')

  if (options.debug) {
    colour.setHSL((hash01(nodeName) * 7.3) % 1, 0.8, 0.5)
  } else if (options.tint !== false) {
    const t = hash01(nodeName) - 0.5
    const hsl = {}
    colour.getHSL(hsl)
    colour.setHSL(
      (hsl.h + t * 0.012 + 1) % 1,
      Math.min(1, hsl.s * (1 + t * 0.12)),
      Math.min(0.9, Math.max(0.05, hsl.l * (1 + t * 0.1))),
    )
  }

  const material = new THREE.MeshPhysicalMaterial({
    color: colour,
    roughness: tissue.roughness ?? 0.55,
    metalness: 0,
    clearcoat: options.clearcoat ?? 0.25,
    clearcoatRoughness: 0.5,
    sheen: 0.15,
    sheenRoughness: 0.7,
    sheenColor: new THREE.Color('#e8a494'),
  })

  if (options.opacity !== undefined && options.opacity < 1) {
    material.transparent = true
    material.opacity = options.opacity
    material.depthWrite = false
  }

  return material
}

function applyTissue(model, tissue, options) {
  model.traverse((node) => {
    if (!node.isMesh) return
    // The structure name lives on the node that owns the mesh (the loader may
    // add a child mesh object under it).
    const name = node.name || node.parent?.name || ''
    for (const material of [node.material].flat()) material.dispose()
    node.material = tissueMaterial(tissue, name, options)
  })
}

/** The structure node a mesh belongs to: itself or the nearest ancestor named <organ>__<x>. */
function structureNodeOf(mesh) {
  for (let node = mesh; node; node = node.parent) if (node.name.includes('__')) return node.name
  return mesh.name || ''
}

function longestAxis(mesh) {
  mesh.geometry.computeBoundingBox()
  const size = mesh.geometry.boundingBox.getSize(new THREE.Vector3())
  if (size.x >= size.y && size.x >= size.z) return new THREE.Vector3(1, 0, 0)
  return size.y >= size.z ? new THREE.Vector3(0, 1, 0) : new THREE.Vector3(0, 0, 1)
}

/**
 * Structures tissue.ts misreads, classified as another name would be. (Its
 * /duct/ rule catches "adductor" before the muscle rule does.)
 */
const CLASSIFY_AS = {
  'hand__adductor-pollicis': 'hand__pollicis-muscle',
}

/**
 * Thumbnail finish per tissue kind, on top of the viewer's look: more
 * lightness spread between structures (so the regions of one organ read
 * apart at card size) and a wetter coat on linings and glands.
 */
const FINISH = {
  mucosa: { spread: 0.24, hue: 0.02, clearcoat: 0.72, clearcoatRoughness: 0.16 },
  // The viewer's lobule rims read as cracks at card size: softer here.
  gland: {
    spread: 0.12,
    hue: 0.015,
    clearcoat: 0.65,
    clearcoatRoughness: 0.2,
    surface: [3, 10, 0.003, 0.12],
  },
  muscle: { spread: 0.14, hue: 0.012, clearcoat: 0.5, clearcoatRoughness: 0.28 },
  cartilage: { spread: 0.06, hue: 0.01, clearcoat: 0.7, clearcoatRoughness: 0.16 },
  ligament: { spread: 0.05, hue: 0.006, clearcoat: 0.6, clearcoatRoughness: 0.2 },
  // A shade warmer than the viewer's ivory, so bone and the white of ligament
  // and cartilage part at card size.
  bone: { spread: 0.05, hue: 0.006, color: '#e0cba3' },
  neural: { spread: 0.08, hue: 0.01, clearcoat: 0.3, clearcoatRoughness: 0.35 },
  artery: { spread: 0.06, hue: 0.004, clearcoat: 0.7, clearcoatRoughness: 0.18 },
  vein: { spread: 0.06, hue: 0.004, clearcoat: 0.7, clearcoatRoughness: 0.18 },
  nerve: { spread: 0.05, hue: 0.004 },
  lymph: { spread: 0.08, hue: 0.01, clearcoat: 0.6, clearcoatRoughness: 0.2 },
}

/**
 * Organ-specific surfaces, matched on the structure node. \`surface\` replaces
 * the tissue pattern's [pattern id, scale, bump, mottle] (tissue.ts PATTERN).
 * The tongue's dorsum is a pink mucosa studded with papillae: the lobule
 * pattern at papilla scale, raised cells with dark rims.
 */
const STRUCTURE_FINISH = [
  [/^tongue__(apex|body|root)$/, { color: '#cf7472', mottleColor: '#b0565a', surface: [3, 34, 0.004, 0.2] }],
  [/^tongue__(genioglossus|hyoglossus)$/, { color: '#9c3a33' }],
  [/^tonsils__(tongue|uvula)$/, { color: '#cf7472', mottleColor: '#b0565a', surface: [3, 34, 0.004, 0.2] }],
  // Outer (serosal) surfaces: smooth and glistening, a faint mottle, no rugae.
  [/^stomach__(cardia|fundus|body|pyloric-antrum|pyloric-canal|pylorus)$/, { color: '#bb5f58', surface: [4, 4, 0.004, 0.45] }],
  [/^urinary-bladder__/, { color: '#c07a6c', surface: [4, 4, 0.004, 0.4] }],
  [/^vagina__/, { surface: [4, 6, 0.006, 0.3] }],
  [/^uterus__(fundus|body|isthmus)$/, { surface: [1, 6, 0.006, 0.25] }],
  // The broad ligament is a thin fold of peritoneum: a see-through veil, not a white board.
  [/^uterus__broad-ligament$/, { color: '#e8c9bd', opacity: 0.45 }],
  // The networks sit over a pale body silhouette: deeper nerve yellow and lymph green.
  [/^peripheral-nerves__/, { color: '#d9b23f' }],
  [/^lymphatic-system__(?!spleen$|thymus$)/, { color: '#6a9f58' }],
  // Capsules (tunica albuginea): smooth, pearly, faintly mottled.
  [/^ovaries__.*ovary$/, { color: '#e0b9ab', surface: [7, 4, 0.003, 0.15] }],
  [/^testes__.*testis$/, { color: '#e4cfc6', surface: [7, 4, 0.003, 0.15] }],
]

function finishTissue(material, node, inflate) {
  const kind = material.userData.tissueKind
  const finish = FINISH[kind] ?? {}
  const own = { ...STRUCTURE_FINISH.find(([pattern]) => pattern.test(node))?.[1] }
  own.surface ??= finish.surface

  if (own.color ?? finish.color) material.color.set(own.color ?? finish.color)
  const t = hash01(node + '#thumb') - 0.5
  const hsl = {}
  material.color.getHSL(hsl)
  material.color.setHSL(
    (hsl.h + t * (finish.hue ?? 0) + 1) % 1,
    hsl.s,
    Math.min(0.92, Math.max(0.04, hsl.l * (1 + t * (finish.spread ?? 0)))),
  )
  if (own.opacity !== undefined) {
    material.transparent = true
    material.opacity = own.opacity
    material.depthWrite = false
    material.side = THREE.DoubleSide
  }
  if (finish.clearcoat !== undefined) material.clearcoat = finish.clearcoat
  if (finish.clearcoatRoughness !== undefined)
    material.clearcoatRoughness = finish.clearcoatRoughness

  if (!own.surface && !own.mottleColor && !inflate) return
  const patch = material.onBeforeCompile
  material.onBeforeCompile = function (shader, renderer) {
    patch.call(this, shader, renderer)
    if (own.surface && shader.uniforms.tsParams)
      shader.uniforms.tsParams = { value: new THREE.Vector4(...own.surface) }
    if (own.mottleColor && shader.uniforms.tsMottleColour)
      shader.uniforms.tsMottleColour = { value: new THREE.Color(own.mottleColor) }
    if (inflate)
      shader.vertexShader = shader.vertexShader.replace(
        '#include <begin_vertex>',
        '#include <begin_vertex>\\ntransformed += normalize(objectNormal) * ' + inflate.toFixed(5) + ';',
      )
  }
  const key = material.customProgramCacheKey()
  if (inflate) material.customProgramCacheKey = () => key + '-inflate-' + inflate
}

/** Per-structure tissue materials, exactly as the organ viewer classifies them. */
function applyStructureTissue(model, inflate) {
  model.traverse((mesh) => {
    if (!mesh.isMesh) return
    const node = structureNodeOf(mesh)
    const source = mesh.material
    const material = createTissueMaterial(CLASSIFY_AS[node] ?? node, source.name, longestAxis(mesh))
    finishTissue(material, node, inflate)
    source.dispose()
    mesh.material = material
  })
}

/** A faint see-through body: a soft fill with a brighter rim, never over the organ. */
function ghostMaterial() {
  return new THREE.ShaderMaterial({
    transparent: true,
    depthWrite: false,
    toneMapped: false,
    uniforms: { colour: { value: new THREE.Color('#d9c2b6') } },
    vertexShader: \`
      varying vec3 vNormalV;
      varying vec3 vView;
      void main() {
        vec4 mv = modelViewMatrix * vec4(position, 1.0);
        vNormalV = normalize(normalMatrix * normal);
        vView = normalize(-mv.xyz);
        gl_Position = projectionMatrix * mv;
      }\`,
    fragmentShader: \`
      uniform vec3 colour;
      varying vec3 vNormalV;
      varying vec3 vView;
      void main() {
        float rim = pow(1.0 - abs(dot(normalize(vNormalV), normalize(vView))), 2.2);
        gl_FragColor = vec4(colour, 0.05 + 0.34 * rim);
      }\`,
  })
}

const ghostScene = new THREE.Scene()

window.renderOrgan = async (url, tissue, debug = false, turn = -30, slug = '', network = null) => {
  clear()
  for (const child of [...ghostScene.children]) ghostScene.remove(child)
  renderer.setSize(SIZE, SIZE)
  camera.aspect = 1

  const gltf = await loader.loadAsync(url)
  const model = gltf.scene
  // A three-quarter view: turned 30° toward the viewer's left, tipped 8°
  // forward, so the organ reads as a volume rather than a silhouette.
  const rotation = new THREE.Euler(THREE.MathUtils.degToRad(8), THREE.MathUtils.degToRad(turn), 0)
  model.rotation.copy(rotation)
  if (tissue && debug) {
    applyTissue(model, tissue, { debug })
  } else if (tissue) {
    applyStructureTissue(model, network?.inflate ?? 0)
  } else {
    model.traverse((node) => {
      if (!node.isMesh) return
      for (const material of [node.material].flat()) {
        if ('envMapIntensity' in material) material.envMapIntensity = 1
        material.needsUpdate = true
      }
    })
  }
  scene.add(model)
  current = [model]

  const direction = new THREE.Vector3(0, 0.12, 1).normalize()
  let points = worldPoints(current)

  if (network) {
    const skin = (await loader.loadAsync(network.ghost.url)).scene
    const material = ghostMaterial()
    skin.traverse((node) => {
      if (node.isMesh) node.material = material
    })
    // Atlas → this organ's FIT frame, then the organ's own view rotation.
    const holder = new THREE.Group()
    holder.rotation.copy(rotation)
    skin.scale.setScalar(network.ghost.scale)
    skin.position.fromArray(network.ghost.position).multiplyScalar(-network.ghost.scale)
    holder.add(skin)
    ghostScene.add(holder)
    // Frame the body from the crown down to \`keep\` of its height.
    const body = worldPoints([holder])
    const box = new THREE.Box3().setFromPoints(body)
    const floor = box.max.y - (box.max.y - box.min.y) * network.keep
    points = body.filter((p) => p.y >= floor)
  }

  frame(points, direction)

  if (!network) {
    renderer.render(scene, camera)
    return renderer.domElement.toDataURL('image/png')
  }

  // The silhouette first, then the network over it with a fresh depth buffer,
  // so no vessel is dimmed by the skin in front of it.
  renderer.autoClear = false
  renderer.clear()
  renderer.render(ghostScene, camera)
  renderer.clearDepth()
  renderer.render(scene, camera)
  renderer.autoClear = true

  // Fade the cut-off lower edge out.
  const canvas = document.createElement('canvas')
  canvas.width = SIZE
  canvas.height = SIZE
  const context = canvas.getContext('2d')
  context.drawImage(renderer.domElement, 0, 0)
  context.globalCompositeOperation = 'destination-in'
  const gradient = context.createLinearGradient(0, SIZE * (1 - network.fade), 0, SIZE)
  gradient.addColorStop(0, 'rgba(0,0,0,1)')
  gradient.addColorStop(1, 'rgba(0,0,0,0)')
  context.fillStyle = gradient
  context.fillRect(0, 0, SIZE, SIZE)
  return canvas.toDataURL('image/png')
}

/** Several atlas-space layers in one frame; the first one listed is drawn see-through if it is skin. */
window.renderLayers = async (layers, view) => {
  clear()
  const width = 640
  const height = 1024
  renderer.setSize(width, height)
  camera.aspect = width / height

  for (const layer of layers) {
    const gltf = await loader.loadAsync(layer.url)
    const model = gltf.scene
    applyTissue(model, layer.tissue, {
      tint: layer.key !== 'skin',
      opacity: layer.key === 'skin' && layers.length > 1 ? 0.28 : undefined,
    })
    if (layer.key === 'skin') model.renderOrder = 10
    scene.add(model)
    current.push(model)
  }

  const directions = {
    front: new THREE.Vector3(0, 0, 1),
    back: new THREE.Vector3(0, 0, -1),
    left: new THREE.Vector3(1, 0, 0),
    right: new THREE.Vector3(-1, 0, 0),
  }
  frame(worldPoints(current), directions[view] ?? directions.front, 0.92)
  renderer.render(scene, camera)
  return renderer.domElement.toDataURL('image/png')
}

window.rendererReady = true
</script>
</body>
</html>`

// ---------------------------------------------------------------------------
// Static server. Read-only, repo root, nothing outside it.
// ---------------------------------------------------------------------------

let tissueCache = null

/** tissue.ts as a browser ES module; `three` resolves through the page's import map. */
function tissueModule() {
  tissueCache ??= transformSync(readFileSync(TISSUE_SOURCE, 'utf8'), {
    loader: 'ts',
    format: 'esm',
    target: 'es2022',
    sourcefile: 'tissue.ts',
  }).code
  return tissueCache
}

function startServer() {
  const server = createServer((request, response) => {
    const url = new URL(request.url ?? '/', 'http://localhost')
    if (url.pathname === PAGE_PATH) {
      response.writeHead(200, { 'content-type': MIME['.html'] })
      response.end(PAGE_HTML)
      return
    }
    if (url.pathname === TISSUE_PATH) {
      response.writeHead(200, { 'content-type': MIME['.mjs'] })
      response.end(tissueModule())
      return
    }

    const file = resolve(repoRoot, '.' + decodeURIComponent(url.pathname))
    if (!file.startsWith(repoRoot + sep)) {
      response.writeHead(403).end()
      return
    }

    try {
      if (!statSync(file).isFile()) throw new Error('not a file')
      response.writeHead(200, {
        'content-type': MIME[extname(file)] ?? 'application/octet-stream',
      })
      response.end(readFileSync(file))
    } catch {
      response.writeHead(404).end()
    }
  })

  return new Promise((resolveServer) => {
    server.listen(0, '127.0.0.1', () => resolveServer(server))
  })
}

// ---------------------------------------------------------------------------

const server = await startServer()
const origin = `http://127.0.0.1:${server.address().port}`
const browser = await chromium.launch({
  args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'],
})

let failed = 0
try {
  const page = await browser.newPage({
    viewport: { width: RENDER_SIZE, height: RENDER_SIZE },
  })
  const errors = []
  page.on('pageerror', (error) => errors.push(error.message))
  page.on('console', (message) => {
    if (message.type() === 'error') errors.push(message.text())
  })

  await page.goto(origin + PAGE_PATH)
  await page
    .waitForFunction(() => window.rendererReady === true, null, {
      timeout: 30_000,
    })
    .catch(() => {
      throw new Error(
        `The render page did not start:\n  ${errors.join('\n  ') || '(no console output)'}`,
      )
    })

  if (layerJob) {
    const dataUrl = await page.evaluate(({ layers, view }) => window.renderLayers(layers, view), {
      layers: layerJob.layers,
      view: layerJob.view,
    })
    const png = Buffer.from(dataUrl.slice(dataUrl.indexOf(',') + 1), 'base64')
    mkdirSync(dirname(layerJob.output), { recursive: true })
    writeFileSync(layerJob.output, png)
    console.log(
      `✓ layers ${layerJob.layers.map((layer) => layer.key).join('+')} → ${layerJob.output}`,
    )
  }

  mkdirSync(OUTPUT_DIR, { recursive: true })
  if (args['png-dir']) mkdirSync(resolve(args['png-dir']), { recursive: true })

  for (const job of jobs) {
    const started = Date.now()
    try {
      if (!existsSync(resolve(repoRoot, '.' + job.url)))
        throw new Error(`${job.url} does not exist`)

      const dataUrl = await page.evaluate(
        ({ url, tissue, debug, turn, slug, network }) =>
          window.renderOrgan(url, tissue, debug, turn, slug, network),
        {
          url: job.url,
          tissue: job.tissue,
          debug: args['debug-structures'] === true,
          turn:
            args.turn !== undefined
              ? Number(args.turn)
              : (job.network?.turn ?? THUMB_TURN[job.slug] ?? -30),
          slug: job.slug,
          network: job.network ?? null,
        },
      )
      const png = Buffer.from(dataUrl.slice(dataUrl.indexOf(',') + 1), 'base64')
      if (args['png-dir']) writeFileSync(resolve(args['png-dir'], `${job.slug}.png`), png)

      const stats = await sharp(png).stats()
      if (stats.channels[3].max === 0) throw new Error('rendered an empty frame')

      await sharp(png)
        .resize(OUTPUT_SIZE, OUTPUT_SIZE, { kernel: 'lanczos3' })
        .webp({ quality: WEBP_QUALITY, alphaQuality: 100, effort: 6 })
        .toFile(job.output)

      const bytes = statSync(job.output).size
      console.log(
        `✓ ${job.slug.padEnd(10)} ${relative(repoRoot, job.output)}  ${(bytes / 1024).toFixed(1)} KB  ${Date.now() - started} ms`,
      )
    } catch (error) {
      failed++
      console.error(
        `✗ ${job.slug}: ${error.message}${errors.length ? `\n  ${errors.join('\n  ')}` : ''}`,
      )
      errors.length = 0
    }
  }
} finally {
  await browser.close()
  server.close()
}

if (failed > 0) {
  console.error(`${failed} of ${jobs.length} thumbnails failed.`)
  process.exit(1)
}

#!/usr/bin/env node
/**
 * One x-ray overview of the whole assembled body — handover 19 contract C1 QA.
 *
 *   node scripts/bp3d/overview.mjs --out=<file.png> [--manifest=public/models/bp3d/manifest.json]
 *     [--paths=systemicArterial,…]  only these flow networks
 *     [--mode=flows]                every column shows the flow scene (front, left, oblique)
 *     [--focus=x,y,halfHeight]      the bottom row's close-up (default 0,2.3,2.9)
 *
 * Three columns from public/models/bp3d/manifest.json, all in atlas space
 * (top row the whole body, bottom row head to pelvis):
 *   1. front, every layer (skin, muscles and bones faint; vessels, nerves,
 *      lymphatics and organs solid),
 *   2. the left side, the same,
 *   3. front, bones faint + organs + every flow network drawn as lines
 *      (arterial red, venous blue, pulmonary purple, airway cyan, digestive
 *      orange, spinal yellow, urinary green).
 *
 * The front view looks at the patient, so the patient's left (+x) is on the
 * image's right. Nothing under public/ is written; the PNG goes where --out says.
 */

import { mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs'
import { createServer } from 'node:http'
import { dirname, extname, resolve, sep } from 'node:path'
import { parseArgs } from 'node:util'

import { chromium } from '@playwright/test'

import { repoRoot } from '../lib/config.mjs'

const { values: args } = parseArgs({
  options: {
    out: { type: 'string' },
    manifest: { type: 'string' },
    width: { type: 'string' },
    paths: { type: 'string' },
    focus: { type: 'string' },
    mode: { type: 'string' },
  },
})

if (!args.out) {
  console.error('Usage: node scripts/bp3d/overview.mjs --out=<file.png>')
  process.exit(1)
}

const manifest = JSON.parse(
  readFileSync(resolve(repoRoot, args.manifest ?? 'public/models/bp3d/manifest.json'), 'utf8'),
)
const panel = Number(args.width ?? 420)

const PAGE_PATH = '/__bp3d-overview.html'
const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.glb': 'model/gltf-binary',
  '.wasm': 'application/wasm',
}

const PAGE_HTML = `<!doctype html>
<html><head><meta charset="utf-8">
<style>html,body{margin:0;background:#0b0f14}canvas{display:block}</style>
<script type="importmap">
{ "imports": {
  "three": "/node_modules/three/build/three.module.js",
  "three/addons/": "/node_modules/three/examples/jsm/"
} }
</script></head><body>
<script type="module">
import * as THREE from 'three'
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js'
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js'

const LOOK = {
  skin: { color: '#d7a68a', opacity: 0.07 },
  muscles: { color: '#a8423a', opacity: 0.06 },
  skeleton: { color: '#e8dcc2', opacity: 0.22 },
  arteries: { color: '#d8342c', opacity: 0.85 },
  veins: { color: '#4a6fd0', opacity: 0.85 },
  nerves: { color: '#f0d45a', opacity: 0.9 },
  lymphatic: { color: '#7fc07a', opacity: 0.85 },
  organs: { opacity: 1 },
}
const PATH_COLOURS = {
  systemicArterial: '#ff3b30', systemicVenous: '#2f7bff', pulmonary: '#b45cff',
  airway: '#34e0ff', digestive: '#ff9f0a', spinal: '#ffe14d', urinary: '#30d158',
}

window.render = async ({ layers, networks, panel, focus, mode }) => {
  const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true })
  renderer.setPixelRatio(1)
  renderer.setSize(panel * 3, panel * 4)
  renderer.setClearColor('#0b0f14', 1)
  renderer.outputColorSpace = THREE.SRGBColorSpace
  renderer.setScissorTest(true)
  document.body.appendChild(renderer.domElement)

  const loader = new GLTFLoader()
  loader.setMeshoptDecoder(MeshoptDecoder)
  const models = {}
  for (const layer of layers) models[layer.key] = (await loader.loadAsync(layer.url)).scene

  const style = (root, key, look) => {
    root.traverse((node) => {
      if (!node.isMesh) return
      const base = look.color ? new THREE.Color(look.color) : node.material.color.clone()
      node.material = new THREE.MeshLambertMaterial({
        color: base,
        transparent: look.opacity < 1,
        opacity: look.opacity,
        depthWrite: look.opacity >= 0.5,
        side: THREE.DoubleSide,
      })
      node.renderOrder = look.opacity < 0.5 ? 10 : 0
    })
    return root
  }

  const light = (scene) => {
    scene.add(new THREE.HemisphereLight('#ffffff', '#303040', 1.6))
    const key = new THREE.DirectionalLight('#ffffff', 1.4)
    key.position.set(-2, 4, 6)
    scene.add(key)
    const back = new THREE.DirectionalLight('#ffffff', 0.8)
    back.position.set(3, 2, -5)
    scene.add(back)
  }

  const full = new THREE.Scene()
  light(full)
  for (const [key, root] of Object.entries(models)) full.add(style(root.clone(true), key, LOOK[key]))

  const flows = new THREE.Scene()
  light(flows)
  if (models.skeleton) flows.add(style(models.skeleton.clone(true), 'skeleton', { color: '#e8dcc2', opacity: 0.12 }))
  if (models.skin) flows.add(style(models.skin.clone(true), 'skin', { color: '#d7a68a', opacity: 0.05 }))
  if (models.organs) flows.add(style(models.organs.clone(true), 'organs', { opacity: 0.35 }))
  for (const [key, network] of Object.entries(networks)) {
    for (const line of network) {
      const geometry = new THREE.BufferGeometry().setFromPoints(line.points.map((p) => new THREE.Vector3(...p)))
      const material = new THREE.LineBasicMaterial({ color: PATH_COLOURS[key], depthTest: false, transparent: true })
      const object = new THREE.Line(geometry, material)
      object.renderOrder = 20
      flows.add(object)
      const start = new THREE.Mesh(new THREE.SphereGeometry(0.018), new THREE.MeshBasicMaterial({ color: PATH_COLOURS[key], depthTest: false }))
      start.position.set(...line.points[0])
      start.renderOrder = 21
      flows.add(start)
    }
  }

  const camera = (direction, centre, half) => {
    const c = new THREE.OrthographicCamera(-half / 2, half / 2, half, -half, 0.1, 100)
    c.position.set(centre[0] + direction[0] * 20, centre[1] + direction[1] * 20, centre[2] + direction[2] * 20)
    c.lookAt(...centre)
    return c
  }
  const draw = (scene, cam, x, y, w, h) => {
    renderer.setViewport(x, y, w, h)
    renderer.setScissor(x, y, w, h)
    renderer.render(scene, cam)
  }

  // Top row: whole body. Bottom row: head-to-pelvis close-up.
  const h = panel * 2
  const [fx, fy, half] = focus
  const oblique = [0.7, 0, 0.7]
  const columns =
    mode === 'flows'
      ? [[flows, [0, 0, 1]], [flows, [1, 0, 0]], [flows, oblique]]
      : [[full, [0, 0, 1]], [full, [1, 0, 0]], [flows, [0, 0, 1]]]
  columns.forEach(([scene, direction], i) => {
    draw(scene, camera(direction, [0, 0, 0], 5.3), panel * i, h, panel, h)
    draw(scene, camera(direction, [fx, fy, 0], half), panel * i, 0, panel, h)
  })
  return renderer.domElement.toDataURL('image/png')
}
window.ready = true
</script></body></html>`

function startServer() {
  const server = createServer((request, response) => {
    const url = new URL(request.url ?? '/', 'http://localhost')
    if (url.pathname === PAGE_PATH) {
      response.writeHead(200, { 'content-type': MIME['.html'] })
      response.end(PAGE_HTML)
      return
    }
    const file = resolve(repoRoot, '.' + decodeURIComponent(url.pathname))
    if (!file.startsWith(repoRoot + sep)) {
      response.writeHead(403).end()
      return
    }
    try {
      if (!statSync(file).isFile()) throw new Error('not a file')
      response.writeHead(200, { 'content-type': MIME[extname(file)] ?? 'application/octet-stream' })
      response.end(readFileSync(file))
    } catch {
      response.writeHead(404).end()
    }
  })
  return new Promise((done) => server.listen(0, '127.0.0.1', () => done(server)))
}

const server = await startServer()
const browser = await chromium.launch({
  args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'],
})

try {
  const page = await browser.newPage({ viewport: { width: panel * 3, height: panel * 4 } })
  const errors = []
  page.on('pageerror', (error) => errors.push(error.message))
  await page.goto(`http://127.0.0.1:${server.address().port}${PAGE_PATH}`)
  await page.waitForFunction(() => window.ready === true, null, { timeout: 30_000 })
  const dataUrl = await page.evaluate((input) => window.render(input), {
    layers: manifest.layers.map((layer) => ({ key: layer.key, url: `/public/${layer.file}` })),
    networks: Object.fromEntries(
      Object.entries(
        manifest.pathNetworks && Object.keys(manifest.pathNetworks).length > 0
          ? manifest.pathNetworks
          : Object.fromEntries(
              Object.entries(manifest.paths).map(([key, points]) => [
                key,
                [{ id: 'main', points }],
              ]),
            ),
      ).filter(([key]) => !args.paths || args.paths.split(',').includes(key)),
    ),
    panel,
    focus: (args.focus ?? '0,2.3,2.9').split(',').map(Number),
    mode: args.mode ?? 'body',
  })
  if (errors.length > 0) throw new Error(errors.join('\n'))
  const output = resolve(args.out)
  mkdirSync(dirname(output), { recursive: true })
  writeFileSync(output, Buffer.from(dataUrl.slice(dataUrl.indexOf(',') + 1), 'base64'))
  console.log(`✓ overview → ${output}`)
} finally {
  await browser.close()
  server.close()
}

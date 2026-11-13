/**
 * Uterus, ovaries, uterine tubes and vagina — procedural, illustrative models
 * (handover 19 decision D7; register PRC-02, this project's own work).
 *
 * BodyParts3D 4.0 is a single male subject: neither archive has any female
 * reproductive element (checked with `build.mjs --search` for uter|ovar|vagin|
 * fallopian|salping|clitor|vulva — nothing). So these four organs are drawn
 * here from adult reference dimensions, and **no BodyParts3D geometry is in
 * their files**:
 *
 *   uterus   ≈ 75 mm long (cervix ≈ 27 mm), 50 mm wide at the fundus, 25–30 mm deep;
 *            anteverted (cervix ≈ 80° to the vagina) and anteflexed ≈ 20°
 *   ovary    ≈ 30 × 20 × 12 mm, long axis near-vertical, in the ovarian fossa
 *   tube     ≈ 100–110 mm: intramural part, narrow isthmus, wide ampulla arching
 *            over the ovary, funnel-shaped infundibulum fringed by fimbriae
 *   vagina   ≈ 75–80 mm, upward and backward at ≈ 70° to the horizontal, flattened
 *            front-to-back; the posterior fornix deeper than the anterior
 *
 * One shared layout (`femaleLayout`) positions all four in atlas space, so the
 * tube meets the uterine horn, the ovarian ligament reaches the uterus and the
 * vagina surrounds the cervix when the organs are shown together. The layout
 * is *placed* from BodyParts3D landmarks of this body — the urinary bladder
 * FJ3149 and the internal iliac arteries FJ3569 / FJ3468 — which fixes where the
 * pelvis is; only positions are read, no geometry is copied.
 *
 * Atlas space: +x patient's left, +y up, +z anterior; 1 unit ≈ 172 mm.
 */

import { elementInAtlas } from '../lib/build.mjs'
import { boundsCentre, meshBounds, mergeMeshes } from '../lib/geometry.mjs'
import {
  compact,
  ellipsoidMesh,
  outward,
  placeMesh,
  random,
  spline,
  sweepMesh,
  vec,
} from './frame-repro-kit.mjs'

const MM = 1 / 171.95 // atlas units per millimetre (the BodyParts3D frame, 171.95 mm per unit)

const smoothstep = (t) => {
  const x = Math.min(1, Math.max(0, t))
  return x * x * (3 - 2 * x)
}
const lerp = (a, b, t) => a + (b - a) * t

// ---------------------------------------------------------------------------
// The uterus in its own frame: y along the axis from the external os (0) to
// the top of the fundus (L), x to the patient's left, z toward the anterior
// (vesical) surface. Bent (anteflexion) and then placed in atlas space.
// ---------------------------------------------------------------------------

const U = {
  length: 77 * MM,
  cervixEnd: 27 * MM,
  isthmusEnd: 34 * MM,
  hornLevel: 63 * MM,
  cervixHalfWidth: 12 * MM,
  cervixHalfDepth: 11 * MM,
  isthmusHalfWidth: 13 * MM,
  fundusHalfWidth: 26 * MM,
  bodyHalfDepth: 17 * MM,
  flexion: (20 * Math.PI) / 180,
}

/** Half-width and half-depth of the uterus at local height y. */
function uterusProfile(y) {
  const dome = 5 * MM
  if (y <= dome) {
    const k = Math.sqrt(Math.max(0, 1 - ((dome - y) / dome) ** 2))
    return { w: U.cervixHalfWidth * k, d: U.cervixHalfDepth * k }
  }
  if (y <= U.cervixEnd) return { w: U.cervixHalfWidth, d: U.cervixHalfDepth }
  if (y <= U.isthmusEnd) {
    const t = (y - U.cervixEnd) / (U.isthmusEnd - U.cervixEnd)
    return {
      w: lerp(U.cervixHalfWidth, U.isthmusHalfWidth, t),
      d: lerp(U.cervixHalfDepth, U.cervixHalfDepth * 1.05, t),
    }
  }
  const bodyTop = U.hornLevel + 1 * MM
  if (y <= bodyTop) {
    const t = smoothstep((y - U.isthmusEnd) / (bodyTop - U.isthmusEnd))
    const eased = Math.sqrt(t)
    return {
      w: lerp(U.isthmusHalfWidth, U.fundusHalfWidth, eased),
      d: lerp(U.cervixHalfDepth * 1.05, U.bodyHalfDepth, eased),
    }
  }
  const k = Math.sqrt(Math.max(0, 1 - ((y - bodyTop) / (U.length - bodyTop)) ** 2))
  return { w: U.fundusHalfWidth * k, d: U.bodyHalfDepth * k }
}

/** Anteflexion: points above the isthmus rotate toward +z about the isthmus. */
function bend([x, y, z]) {
  const pivot = U.isthmusEnd
  if (y <= pivot) return [x, y, z]
  const phi = U.flexion * smoothstep((y - pivot) / (U.length - pivot))
  const dy = y - pivot
  return [x, pivot + dy * Math.cos(phi) - z * Math.sin(phi), dy * Math.sin(phi) + z * Math.cos(phi)]
}

/** The shared placement of every female organ, in atlas space. */
export function femaleLayout(source, frame, cache) {
  const bladder = meshBounds(elementInAtlas(source, frame, 'FJ3149', cache))
  // The uterine artery leaves the anterior division of the internal iliac
  // artery low on the pelvic side wall: the lower end of each vessel's box.
  const iliacOriginOf = (id) => {
    const box = meshBounds(elementInAtlas(source, frame, id, cache))
    const centre = boundsCentre(box)
    return [centre[0], box.min[1] + 6 * MM, centre[2]]
  }
  const iliacRight = iliacOriginOf('FJ3569')
  const iliacLeft = iliacOriginOf('FJ3468')

  // External os: behind the bladder, a little above its base.
  const os = [0, bladder.min[1] + 30 * MM, bladder.min[2] + 4 * MM]
  const cervixAxis = vec.normalise([0, 0.64, 0.77]) // anteverted: up and forward
  const X = [1, 0, 0]
  const Y = cervixAxis
  const Z = vec.cross(X, Y) // the uterus's anterior (vesical) surface faces down-forward

  const uterusToAtlas = (local) => {
    const [x, y, z] = bend(local)
    return [0, 1, 2].map((k) => os[k] + X[k] * x + Y[k] * y + Z[k] * z)
  }

  const horn = (side) => {
    const { w } = uterusProfile(U.hornLevel)
    return uterusToAtlas([side * w * 0.97, U.hornLevel, 0])
  }

  // Vagina: its vault encloses the cervix; axis up and back at ≈ 70° to the horizontal.
  const vaginaAxis = vec.normalise([0, 0.94, -0.342])
  const vaginaTop = vec.add(os, [0, 6 * MM, -6 * MM])
  const vaginaLength = 78 * MM
  const introitus = vec.sub(vaginaTop, vec.scale(vaginaAxis, vaginaLength))

  // Ovary: in the ovarian fossa — lateral, a little below and well behind the horn.
  const ovary = (side) => {
    const h = horn(side)
    return {
      centre: [side * (h[0] * side + 32 * MM), h[1] - 10 * MM, h[2] - 30 * MM],
      long: vec.normalise([side * 0.3, 1, -0.12]),
      radii: [7 * MM, 15 * MM, 10 * MM], // thin (medial–lateral), long, wide
    }
  }

  return {
    os,
    X,
    Y,
    Z,
    uterusToAtlas,
    horn,
    ovary,
    vaginaAxis,
    vaginaTop,
    vaginaLength,
    introitus,
    iliacOrigin: (side) => (side < 0 ? iliacRight : iliacLeft),
    bladder,
  }
}

// ---------------------------------------------------------------------------
// Builders. Each returns parts for buildOrganFromParts (atlas space).
// ---------------------------------------------------------------------------

const part = (slug, name, fma, mesh, tissue) => ({
  slug,
  name,
  fma,
  mesh,
  tissue,
  elements: [],
  illustrative: true,
})

const SIDES = [
  { side: -1, key: 'right', Name: 'Right' },
  { side: 1, key: 'left', Name: 'Left' },
]

/** A thin closed slab between two edge curves (for the broad ligament). */
function slab(pointAt, thickness, ns = 18, nr = 14) {
  const positions = []
  const indices = []
  const normalAt = (s, r) => {
    const e = 1e-3
    const ds = vec.sub(pointAt(Math.min(1, s + e), r), pointAt(Math.max(0, s - e), r))
    const dr = vec.sub(pointAt(s, Math.min(1, r + e)), pointAt(s, Math.max(0, r - e)))
    return vec.normalise(vec.cross(ds, dr))
  }
  for (const face of [1, -1]) {
    for (let i = 0; i <= ns; i++) {
      for (let j = 0; j <= nr; j++) {
        const s = i / ns
        const r = j / nr
        positions.push(...vec.add(pointAt(s, r), vec.scale(normalAt(s, r), (face * thickness) / 2)))
      }
    }
  }
  const grid = (face, i, j) => face * (ns + 1) * (nr + 1) + i * (nr + 1) + j
  for (let i = 0; i < ns; i++) {
    for (let j = 0; j < nr; j++) {
      const [a, b, c, d] = [
        grid(0, i, j),
        grid(0, i + 1, j),
        grid(0, i, j + 1),
        grid(0, i + 1, j + 1),
      ]
      indices.push(a, b, c, b, d, c)
      const [e, f, g, h] = [
        grid(1, i, j),
        grid(1, i + 1, j),
        grid(1, i, j + 1),
        grid(1, i + 1, j + 1),
      ]
      indices.push(e, g, f, f, g, h)
    }
  }
  // Stitch the four edges.
  const stitch = (a0, a1, b0, b1) => indices.push(a0, b0, a1, a1, b0, b1)
  for (let i = 0; i < ns; i++) {
    stitch(grid(0, i, 0), grid(0, i + 1, 0), grid(1, i, 0), grid(1, i + 1, 0))
    stitch(grid(1, i, nr), grid(1, i + 1, nr), grid(0, i, nr), grid(0, i + 1, nr))
  }
  for (let j = 0; j < nr; j++) {
    stitch(grid(1, 0, j), grid(1, 0, j + 1), grid(0, 0, j), grid(0, 0, j + 1))
    stitch(grid(0, ns, j), grid(0, ns, j + 1), grid(1, ns, j), grid(1, ns, j + 1))
  }
  return outward({ positions: Float32Array.from(positions), indices: Uint32Array.from(indices) })
}

export function uterusParts(layout) {
  // Rings from the os to the fundus, denser at both ends.
  const rings = 84
  const sectors = 56
  const positions = []
  const indices = []
  const osPole = 2.2 * MM // the external os: a dimple at the lower pole
  positions.push(...layout.uterusToAtlas([0, osPole, 0]))
  const localY = []
  for (let r = 1; r < rings; r++) {
    const y = U.length * (0.5 - 0.5 * Math.cos((Math.PI * r) / rings))
    localY.push(y)
    const { w, d } = uterusProfile(y)
    for (let s = 0; s < sectors; s++) {
      const angle = (s / sectors) * Math.PI * 2
      positions.push(...layout.uterusToAtlas([Math.cos(angle) * w, y, Math.sin(angle) * d]))
    }
  }
  const topPole = positions.length / 3
  positions.push(...layout.uterusToAtlas([0, U.length, 0]))
  const ringStart = (r) => 1 + r * sectors
  for (let s = 0; s < sectors; s++)
    indices.push(0, ringStart(0) + ((s + 1) % sectors), ringStart(0) + s)
  for (let r = 0; r < rings - 2; r++) {
    for (let s = 0; s < sectors; s++) {
      const a = ringStart(r) + s
      const b = ringStart(r) + ((s + 1) % sectors)
      const c = ringStart(r + 1) + s
      const d = ringStart(r + 1) + ((s + 1) % sectors)
      indices.push(a, b, c, b, d, c)
    }
  }
  const last = ringStart(rings - 2)
  for (let s = 0; s < sectors; s++) indices.push(topPole, last + s, last + ((s + 1) % sectors))
  const body = outward({
    positions: Float32Array.from(positions),
    indices: Uint32Array.from(indices),
  })

  // Label by local height: recover it from the ring index of each vertex.
  const heightOfVertex = (index) =>
    index === 0 ? osPole : index === topPole ? U.length : localY[Math.floor((index - 1) / sectors)]
  const radialOfVertex = (index) => {
    if (index === 0 || index === topPole) return 0
    return heightOfVertex(index) < 6 * MM ? uterusProfile(heightOfVertex(index)).w : Infinity
  }
  const buckets = { 'external-os': [], cervix: [], isthmus: [], body: [], fundus: [] }
  for (let i = 0; i < body.indices.length; i += 3) {
    const tri = [body.indices[i], body.indices[i + 1], body.indices[i + 2]]
    const y = tri.reduce((sum, v) => sum + heightOfVertex(v), 0) / 3
    const radial = Math.max(...tri.map(radialOfVertex))
    let label
    if (y < 3.5 * MM && radial < 5.5 * MM) label = 'external-os'
    else if (y < U.cervixEnd) label = 'cervix'
    else if (y < U.isthmusEnd) label = 'isthmus'
    else if (y < U.hornLevel) label = 'body'
    else label = 'fundus'
    buckets[label].push(...tri)
  }
  const piece = (label) => compact(body.positions, buckets[label])

  // Round ligaments: from the horn, in front of and below the tube, to the deep inguinal ring.
  const roundLigaments = mergeMeshes(
    SIDES.map(({ side }) => {
      const { w } = uterusProfile(U.hornLevel - 4 * MM)
      const start = layout.uterusToAtlas([side * w * 0.9, U.hornLevel - 4 * MM, 6 * MM])
      // Deep inguinal ring: lateral and forward, a little below the horn; then into the canal.
      const ring = [side * 72 * MM, start[1] - 10 * MM, layout.bladder.max[2] + 4 * MM]
      const canal = vec.add(ring, [-side * 16 * MM, -10 * MM, 7 * MM])
      const mid = vec.add(vec.lerp(start, ring, 0.5), [0, -2 * MM, 0])
      return sweepMesh(
        spline([start, mid, ring, canal], 10),
        (t) => ({ a: lerp(2.6, 1.8, t) * MM, b: lerp(2.6, 1.8, t) * MM }),
        {
          segments: 12,
        },
      )
    }),
  )

  // Broad ligament: a thin peritoneal sheet from the lateral margin of the
  // uterus out toward the pelvic wall, its upper edge carrying the tube.
  const broad = mergeMeshes(
    SIDES.map(({ side }) =>
      slab((s, r) => {
        const y = lerp(U.cervixEnd - 4 * MM, U.hornLevel - 1 * MM, r)
        const { w } = uterusProfile(y)
        const inner = layout.uterusToAtlas([side * (w + 0.8 * MM), y, -1 * MM])
        const reach = lerp(34, 44, r) * MM
        const outer = vec.add(inner, [side * reach, -lerp(10, 2, r) * MM, -lerp(10, 16, r) * MM])
        return vec.lerp(inner, outer, s)
      }, 1.4 * MM),
    ),
  )

  // Uterine arteries: from the internal iliac artery, across to the isthmus,
  // then winding up the lateral margin to the horn.
  const arteries = mergeMeshes(
    SIDES.map(({ side }) => {
      const origin = layout.iliacOrigin(side)
      const isthmus = layout.uterusToAtlas([
        side * (U.isthmusHalfWidth + 2 * MM),
        U.cervixEnd + 2 * MM,
        0,
      ])
      const points = [origin, vec.lerp(origin, isthmus, 0.55), isthmus]
      for (let k = 1; k <= 6; k++) {
        const y = lerp(U.cervixEnd + 2 * MM, U.hornLevel - 2 * MM, k / 6)
        const { w } = uterusProfile(y)
        const wiggle = (k % 2 === 0 ? 1 : -1) * 2.5 * MM
        points.push(layout.uterusToAtlas([side * (w + 2.4 * MM), y, wiggle]))
      }
      return sweepMesh(spline(points, 8), () => ({ a: 1.7 * MM, b: 1.7 * MM }), { segments: 10 })
    }),
  )

  return [
    part('fundus', 'Fundus', ['FMA17561'], piece('fundus'), 'uterus'),
    part('body', 'Body of the uterus', ['FMA17739'], piece('body'), 'uterus'),
    part('isthmus', 'Isthmus', ['FMA17778'], piece('isthmus'), 'uterus'),
    part('cervix', 'Cervix', ['FMA17740'], piece('cervix'), 'uterus'),
    part('external-os', 'External os (opening of the cervix)', [], piece('external-os'), 'mucosa'),
    part('round-ligaments', 'Round ligaments', ['FMA20420'], roundLigaments, 'ligament'),
    part('broad-ligament', 'Broad ligament', ['FMA16516'], broad, 'peritoneum'),
    part('uterine-arteries', 'Uterine arteries', ['FMA18830', 'FMA18831'], arteries, 'artery'),
  ]
}

function ovaryFrame(layout, side) {
  const o = layout.ovary(side)
  const Yl = o.long
  const Zl = vec.normalise(vec.sub([0, 0, 1], vec.scale(Yl, Yl[2])))
  const Xl = vec.cross(Yl, Zl)
  return { ...o, axes: [Xl, Yl, Zl] }
}

export function ovariesParts(layout) {
  const out = []
  const follicles = []
  let corpusLuteum = null

  for (const { side, key, Name } of SIDES) {
    const o = ovaryFrame(layout, side)
    const ovaryMesh = ellipsoidMesh(o.centre, o.radii, o.axes, 26, 40)
    out.push(
      part(`${key}-ovary`, `${Name} ovary`, [side < 0 ? 'FMA7213' : 'FMA7214'], ovaryMesh, 'ovary'),
    )

    const lowerPole = vec.add(o.centre, vec.scale(o.long, -o.radii[1] * 0.92))
    const upperPole = vec.add(o.centre, vec.scale(o.long, o.radii[1] * 0.92))
    const hornPoint = layout.uterusToAtlas([
      side * uterusProfile(U.hornLevel - 3 * MM).w * 0.92,
      U.hornLevel - 3 * MM,
      -6 * MM,
    ])
    const ligament = sweepMesh(
      spline(
        [lowerPole, vec.add(vec.lerp(lowerPole, hornPoint, 0.5), [0, -3 * MM, 0]), hornPoint],
        10,
      ),
      () => ({ a: 1.9 * MM, b: 1.6 * MM }),
      { segments: 12 },
    )
    out.push(
      part(
        `${key}-ovarian-ligament`,
        `${Name} ovarian ligament`,
        [side < 0 ? 'FMA55423' : 'FMA55424'],
        ligament,
        'ligament',
      ),
    )

    const brim = vec.add(upperPole, [side * 14 * MM, 24 * MM, -12 * MM])
    const suspensory = sweepMesh(
      spline([upperPole, vec.add(vec.lerp(upperPole, brim, 0.5), [side * 3 * MM, 0, 0]), brim], 10),
      (t) => ({ a: lerp(2.6, 1.8, t) * MM, b: lerp(2.6, 1.8, t) * MM }),
      { segments: 12 },
    )
    out.push(
      part(
        `${key}-suspensory-ligament`,
        `${Name} suspensory ligament (carries the ovarian vessels)`,
        [side < 0 ? 'FMA19823' : 'FMA19824'],
        suspensory,
        'peritoneum',
      ),
    )

    // Follicles bulging from the surface; the corpus luteum on the right ovary.
    const next = random(`ovary-${key}`)
    const surfacePoint = (u, v, lift) => {
      const theta = u * Math.PI * 2
      const phi = 0.35 + v * (Math.PI - 0.7)
      const local = [
        Math.sin(phi) * Math.cos(theta),
        Math.cos(phi),
        Math.sin(phi) * Math.sin(theta),
      ]
      const onSurface = [0, 1, 2].map(
        (k) =>
          o.centre[k] +
          o.axes[0][k] * local[0] * o.radii[0] +
          o.axes[1][k] * local[1] * o.radii[1] +
          o.axes[2][k] * local[2] * o.radii[2],
      )
      const normal = vec.normalise(vec.sub(onSurface, o.centre))
      return vec.add(onSurface, vec.scale(normal, lift))
    }
    for (let k = 0; k < 6; k++) {
      const r = lerp(2.2, 3.6, next()) * MM
      follicles.push(
        ellipsoidMesh(surfacePoint(next(), next(), -r * 0.35), [r, r, r], undefined, 10, 16),
      )
    }
    if (side < 0) {
      const r = 5.2 * MM
      corpusLuteum = ellipsoidMesh(
        surfacePoint(0.55, 0.45, -r * 0.3),
        [r, r * 0.9, r],
        undefined,
        14,
        22,
      )
    }
  }

  out.push(part('ovarian-follicles', 'Ovarian follicles', [], mergeMeshes(follicles), 'follicle'))
  out.push(
    part(
      'corpus-luteum',
      'Corpus luteum (right ovary)',
      ['FMA18621'],
      corpusLuteum,
      'corpus-luteum',
    ),
  )
  return out
}

/** Control points of one uterine tube, from inside the uterine wall to the infundibulum. */
function tubePath(layout, side) {
  const o = ovaryFrame(layout, side)
  const top = vec.add(o.centre, vec.scale(o.long, o.radii[1]))
  const ostium = layout.uterusToAtlas([side * 8 * MM, U.hornLevel + 4 * MM, 0])
  const horn = layout.horn(side)
  const isthmusEnd = vec.add(horn, [side * 26 * MM, 3 * MM, -5 * MM])
  const ampulla1 = vec.add(horn, [side * 40 * MM, 11 * MM, -13 * MM])
  const ampulla2 = [top[0] + side * 12 * MM, top[1] + 12 * MM, o.centre[2] - 2 * MM]
  const ampulla3 = [top[0] + side * 7 * MM, top[1] + 4 * MM, o.centre[2] - 15 * MM]
  const mouth = [top[0] - side * 2 * MM, top[1] - 6 * MM, o.centre[2] - 19 * MM]
  return {
    points: [ostium, horn, isthmusEnd, ampulla1, ampulla2, ampulla3, mouth],
    ovaryTop: top,
    frame: o,
  }
}

export function uterineTubesParts(layout) {
  const out = []
  const SAMPLES = 14
  for (const { side, key, Name } of SIDES) {
    const { points, ovaryTop } = tubePath(layout, side)
    const curve = spline(points, SAMPLES)
    const at = (k) => k * SAMPLES // index of control point k in the sampled curve
    const segment = (from, to, radius, extend = 1) =>
      sweepMesh(curve.slice(at(from), Math.min(curve.length, at(to) + extend)), radius, {
        segments: 16,
      })

    const intramural = segment(0, 1, () => ({ a: 1.8 * MM, b: 1.8 * MM }))
    const isthmus = segment(1, 2, (t) => ({ a: lerp(1.9, 2.4, t) * MM, b: lerp(1.9, 2.4, t) * MM }))
    const ampulla = segment(2, 5, (t) => ({ a: lerp(2.6, 4.6, t) * MM, b: lerp(2.6, 4.4, t) * MM }))
    const infundibulum = segment(5, 6, (t) => ({
      a: lerp(4.8, 9, t ** 1.5) * MM,
      b: lerp(4.6, 8.6, t ** 1.5) * MM,
    }))

    // Fimbriae: finger-like fringes from the rim of the infundibulum, one of
    // them (the ovarian fimbria) reaching the ovary's upper pole.
    const mouth = curve[curve.length - 1]
    const axis = vec.normalise(vec.sub(mouth, curve[curve.length - 4]))
    const u = vec.normalise(vec.cross(axis, [0, 1, 0]))
    const w = vec.cross(axis, u)
    const next = random(`fimbriae-${key}`)
    const fingers = []
    for (let k = 0; k < 11; k++) {
      const theta = (k / 11) * Math.PI * 2 + next() * 0.2
      const rim = vec.add(
        mouth,
        vec.add(vec.scale(u, Math.cos(theta) * 8.4 * MM), vec.scale(w, Math.sin(theta) * 8 * MM)),
      )
      const radial = vec.normalise(vec.sub(rim, mouth))
      const length = lerp(7, 11, next()) * MM
      const tip = vec.add(
        rim,
        vec.add(vec.scale(axis, length * 0.7), vec.scale(radial, length * 0.6)),
      )
      const curl = vec.add(tip, vec.scale(radial, length * 0.25))
      fingers.push(
        sweepMesh(
          spline([rim, tip, curl], 6),
          (t) => ({ a: lerp(1.2, 0.6, t) * MM, b: lerp(1.2, 0.6, t) * MM }),
          { segments: 8 },
        ),
      )
    }
    const rimStart = vec.add(mouth, vec.scale(vec.normalise(vec.sub(ovaryTop, mouth)), 8 * MM))
    fingers.push(
      sweepMesh(
        spline([rimStart, vec.lerp(rimStart, ovaryTop, 0.5), ovaryTop], 8),
        () => ({ a: 1.3 * MM, b: 1 * MM }),
        {
          segments: 8,
        },
      ),
    )

    const fma = (right, left) => [side < 0 ? right : left]
    out.push(
      part(
        `${key}-intramural-part`,
        `${Name} intramural (uterine) part`,
        fma('FMA18487', 'FMA18488'),
        intramural,
        'tube',
      ),
    )
    out.push(
      part(`${key}-isthmus`, `${Name} isthmus`, fma('FMA18493', 'FMA18494'), isthmus, 'tube'),
    )
    out.push(
      part(
        `${key}-ampulla`,
        `${Name} ampulla (where fertilisation happens)`,
        fma('FMA18491', 'FMA18492'),
        ampulla,
        'tube',
      ),
    )
    out.push(
      part(
        `${key}-infundibulum`,
        `${Name} infundibulum`,
        fma('FMA18489', 'FMA18490'),
        infundibulum,
        'tube',
      ),
    )
    out.push(
      part(
        `${key}-fimbriae`,
        `${Name} fimbriae`,
        fma('FMA18497', 'FMA18498'),
        mergeMeshes(fingers),
        'fimbria',
      ),
    )
  }
  return out
}

export function vaginaParts(layout) {
  // Local frame: y along the canal from the introitus (0) to the vault (1),
  // x to the patient's left, z toward the anterior wall.
  const Y = layout.vaginaAxis
  const X = [1, 0, 0]
  const Z = vec.cross(X, Y)
  const L = layout.vaginaLength

  const outerA = (t) => lerp(11, 16, smoothstep(t / 0.8)) * MM // half-width
  const outerB = (t) => lerp(6, 9, smoothstep(t / 0.8)) * MM // half-depth (collapsed front-to-back)

  // Meridian from the closed inner end of the lumen, down the lumen, round the
  // lip of the orifice, up the outside to the vault.
  const rows = []
  const lumenDepth = 0.16
  for (let i = 0; i <= 10; i++) {
    const t = lumenDepth * (1 - i / 10)
    const k = i === 0 ? 0.25 : 1
    rows.push({ t, a: 7.2 * MM * k, b: 1.3 * MM * k })
  }
  for (let i = 1; i <= 6; i++) {
    const angle = (i / 6) * Math.PI
    const blend = (1 - Math.cos(angle)) / 2
    rows.push({
      t: -0.018 * Math.sin(angle),
      a: lerp(7.2 * MM, outerA(0), blend),
      b: lerp(1.3 * MM, outerB(0), blend),
    })
  }
  for (let i = 1; i <= 40; i++) {
    const t = i / 40
    rows.push({ t, a: outerA(t), b: outerB(t) })
  }
  for (let i = 1; i <= 8; i++) {
    const angle = (i / 9) * (Math.PI / 2)
    rows.push({
      t: 1 + (Math.sin(angle) * 11 * MM) / L,
      a: outerA(1) * Math.cos(angle),
      b: outerB(1) * Math.cos(angle),
    })
  }

  const sectors = 48
  const positions = []
  const localOf = []
  const bottom = 0
  positions.push(0, rows[0].t * L, 0)
  localOf.push([0, rows[0].t, 0])
  for (const row of rows.slice(1)) {
    for (let s = 0; s < sectors; s++) {
      const angle = (s / sectors) * Math.PI * 2
      const x = Math.cos(angle) * row.a
      const z = Math.sin(angle) * row.b
      // The posterior fornix is deeper: the vault reaches higher behind the cervix.
      const vault =
        row.t > 0.8
          ? smoothstep((row.t - 0.8) / 0.2) *
            Math.max(0, -Math.sin(angle)) *
            7 *
            MM *
            Math.min(1, row.a / outerA(1))
          : 0
      positions.push(x, row.t * L + vault, z)
      localOf.push([x / Math.max(row.a, 1e-9), row.t, Math.sin(angle)])
    }
  }
  const top = positions.length / 3
  positions.push(0, L + 11 * MM, 0)
  localOf.push([0, 1.1, 0])

  const indices = []
  const ring = (r) => 1 + r * sectors
  // The first row is the inner end of the lumen: fan it.
  for (let s = 0; s < sectors; s++) indices.push(bottom, ring(0) + s, ring(0) + ((s + 1) % sectors))
  const rowCount = rows.length - 1
  for (let r = 0; r < rowCount - 1; r++) {
    for (let s = 0; s < sectors; s++) {
      const a = ring(r) + s
      const b = ring(r) + ((s + 1) % sectors)
      const c = ring(r + 1) + s
      const d = ring(r + 1) + ((s + 1) % sectors)
      indices.push(a, c, b, b, c, d)
    }
  }
  const lastRing = ring(rowCount - 1)
  for (let s = 0; s < sectors; s++) indices.push(top, lastRing + ((s + 1) % sectors), lastRing + s)

  const local = outward({
    positions: Float32Array.from(positions),
    indices: Uint32Array.from(indices),
  })

  // Labels from each triangle's local coordinates.
  const rowIndexOfVertex = (v) =>
    v === 0 ? -1 : v === top ? rowCount : Math.floor((v - 1) / sectors)
  const buckets = new Map()
  for (let i = 0; i < local.indices.length; i += 3) {
    const tri = [local.indices[i], local.indices[i + 1], local.indices[i + 2]]
    const t = tri.reduce((sum, v) => sum + localOf[v][1], 0) / 3
    const cx = tri.reduce((sum, v) => sum + localOf[v][0], 0) / 3
    const cz = tri.reduce((sum, v) => sum + localOf[v][2], 0) / 3
    const onLip = tri.some((v) => rowIndexOfVertex(v) <= 16)
    let label
    if (onLip || t < 0.06) label = 'vaginal-orifice'
    else if (t > 0.8) {
      if (Math.abs(cx) > 0.72) label = 'lateral-fornices'
      else label = cz >= 0 ? 'anterior-fornix' : 'posterior-fornix'
    } else if (Math.abs(cx) > 0.8) label = cx < 0 ? 'right-lateral-wall' : 'left-lateral-wall'
    else label = cz >= 0 ? 'anterior-wall' : 'posterior-wall'
    if (!buckets.has(label)) buckets.set(label, [])
    buckets.get(label).push(...tri)
  }

  const placed = placeMesh(local, layout.introitus, X, Y, Z)
  const piece = (label) => compact(placed.positions, buckets.get(label))

  return [
    part('vaginal-orifice', 'Vaginal orifice', ['FMA19984'], piece('vaginal-orifice'), 'mucosa'),
    part('anterior-wall', 'Anterior wall', ['FMA19972'], piece('anterior-wall'), 'vagina'),
    part('posterior-wall', 'Posterior wall', ['FMA19973'], piece('posterior-wall'), 'vagina'),
    part(
      'right-lateral-wall',
      'Right lateral wall',
      ['FMA20075'],
      piece('right-lateral-wall'),
      'vagina',
    ),
    part(
      'left-lateral-wall',
      'Left lateral wall',
      ['FMA20076'],
      piece('left-lateral-wall'),
      'vagina',
    ),
    part('anterior-fornix', 'Anterior fornix', ['FMA19986'], piece('anterior-fornix'), 'vagina'),
    part('posterior-fornix', 'Posterior fornix', ['FMA19987'], piece('posterior-fornix'), 'vagina'),
    part('lateral-fornices', 'Lateral fornices', ['FMA19988'], piece('lateral-fornices'), 'vagina'),
  ]
}

export const FEMALE_ORGANS = [
  {
    slug: 'uterus',
    name: 'Uterus',
    system: 'reproductive',
    triangleBudget: 60_000,
    build: uterusParts,
  },
  {
    slug: 'ovaries',
    name: 'Ovaries',
    system: 'reproductive',
    triangleBudget: 40_000,
    build: ovariesParts,
  },
  {
    slug: 'uterine-tubes',
    name: 'Uterine Tubes',
    system: 'reproductive',
    triangleBudget: 50_000,
    build: uterineTubesParts,
  },
  {
    slug: 'vagina',
    name: 'Vagina',
    system: 'reproductive',
    triangleBudget: 40_000,
    build: vaginaParts,
  },
]

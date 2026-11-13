/**
 * `ear` — the left ear: outer, middle and inner ear.
 *
 * BodyParts3D 4.0 models only the external ear (FJ2811, one element holding
 * both auricles); the left auricle is taken from it (triangles with x > 0) and
 * smoothed, and stays BodyParts3D-derived (BPD-03). Everything medial to it —
 * ear canal, eardrum, the three ossicles, vestibule and semicircular canals,
 * cochlea, auditory tube, vestibulocochlear nerve — is procedural and clearly
 * illustrative (PRC-04), handover 19 D7.
 *
 * Placement is measured, not guessed: the external acoustic meatus is where a
 * lateral ray first meets the left temporal bone (FJ3281) deepest — a
 * depression ringed by bone — and the eardrum sits at its medial end. Sizes
 * are adult averages: canal ~2.5 cm, eardrum ~9 mm across and tilted to face
 * down and forward, malleus ~8 mm, incus ~7 mm, stapes ~3 mm, cochlea ~9 mm
 * across with 2¾ turns and its apex pointing forward and outward, three
 * semicircular canals at right angles to each other, auditory tube ~3.6 cm
 * running forward, inward and down to the nasopharynx.
 */

import { meshBounds, refineMesh } from '../lib/geometry.mjs'
import {
  add,
  cross,
  mergeMeshes,
  normalise,
  orientedEllipsoid,
  scale,
  selectTriangles,
  spiralPoints,
  sub,
  taper,
  torusArc,
  tubeThrough,
} from './core-systems-shapes.mjs'

const MM = 1 / 171.95 // atlas units per millimetre (lib/atlas.mjs frame)
const EXTERNAL_EAR = 'FJ2811'
const LEFT_TEMPORAL_BONE = 'FJ3281'

/** x of every crossing of the line (y, z) with the mesh, lateral (+x) first. */
function crossingsX(mesh, y, z) {
  const p = mesh.positions
  const index = mesh.indices
  const xs = []
  for (let i = 0; i < index.length; i += 3) {
    const a = index[i] * 3
    const b = index[i + 1] * 3
    const c = index[i + 2] * 3
    const ay = p[a + 1] - y
    const az = p[a + 2] - z
    const by = p[b + 1] - y
    const bz = p[b + 2] - z
    const cy = p[c + 1] - y
    const cz = p[c + 2] - z
    const d1 = ay * bz - az * by
    const d2 = by * cz - bz * cy
    const d3 = cy * az - cz * ay
    if ((d1 > 0 && d2 > 0 && d3 > 0) || (d1 < 0 && d2 < 0 && d3 < 0)) {
      const w = d1 + d2 + d3
      xs.push((d2 * p[a] + d3 * p[b] + d1 * p[c]) / w)
    }
  }
  return xs.sort((u, v) => v - u)
}

/**
 * The bony external acoustic meatus: over the auricle's footprint, the (y, z)
 * where the temporal bone's lateral surface is deepest while bone surrounds it
 * on every side within ~6 mm (which excludes the open space under the
 * zygomatic arch). Returns its medial end (the tympanic ring) and the lateral
 * bone surface around it.
 */
function findMeatus(bone, auricleBounds) {
  const step = 1.5 * MM
  const cells = new Map()
  const [y0, y1] = [auricleBounds.min[1], auricleBounds.max[1]]
  const [z0, z1] = [auricleBounds.min[2] - 0.05, auricleBounds.max[2] + 0.05]
  for (let y = y0; y <= y1; y += step) {
    for (let z = z0; z <= z1; z += step) {
      const xs = crossingsX(bone, y, z)
      if (xs.length > 0) cells.set(`${Math.round(y / step)},${Math.round(z / step)}`, xs[0])
    }
  }

  const ring = Math.round((6 * MM) / step)
  let best = null
  for (const [key, x] of cells) {
    const [iy, iz] = key.split(',').map(Number)
    let surround = 0
    let enclosed = true
    for (const [dy, dz] of [
      [ring, 0],
      [-ring, 0],
      [0, ring],
      [0, -ring],
      [ring, ring],
      [-ring, -ring],
      [ring, -ring],
      [-ring, ring],
    ]) {
      const around = cells.get(`${iy + dy},${iz + dz}`)
      if (around === undefined) {
        enclosed = false
        break
      }
      surround = Math.max(surround, around)
    }
    if (!enclosed) continue
    const depth = surround - x
    if (depth > 8 * MM && (best === null || depth > best.depth)) {
      best = { depth, medial: [x, iy * step, iz * step], lateral: [surround, iy * step, iz * step] }
    }
  }

  if (best === null) throw new Error('ear: no external acoustic meatus found in the temporal bone.')
  return best
}

export async function build(context) {
  // --- Auricle (BodyParts3D): the left half of the external-ear element.
  const both = context.geometryOf(EXTERNAL_EAR)
  const p = both.positions
  const index = both.indices
  let auricle = selectTriangles(
    both,
    (t) => p[index[t * 3] * 3] + p[index[t * 3 + 1] * 3] + p[index[t * 3 + 2] * 3] > 0,
  )
  auricle = refineMesh(auricle, { iterations: 2 })
  const auricleBounds = meshBounds(auricle)

  const meatus = findMeatus(context.geometryOf(LEFT_TEMPORAL_BONE), auricleBounds)
  const drum = meatus.medial // centre of the eardrum (umbo)

  // Local frame: lateral (+x for the left ear), up, anterior.
  const L = [1, 0, 0]
  const U = [0, 1, 0]
  const A = [0, 0, 1]
  const at = (origin, lateral, up, anterior) =>
    add(origin, add(scale(L, lateral * MM), add(scale(U, up * MM), scale(A, anterior * MM))))

  // --- External acoustic meatus: from the concha (the lateral bone surface
  // plus the cartilaginous third) to the drum, gently S-shaped.
  const concha = at(meatus.lateral, 3.5, 1, 1.5)
  const canal = tubeThrough(
    [concha, at(meatus.lateral, -1, 1.6, 1), at(drum, 9, 0.5, 1.5), at(drum, 1.2, 0, 0)],
    taper(4 * MM, 3.4 * MM),
    { segments: 16, step: 0.004 },
  )

  // --- Tympanic membrane: a thin disc, ~9 × 8 mm, facing lateral, down and forward.
  const facing = normalise([1, -0.55, 0.45])
  const drumUp = normalise(sub(U, scale(facing, facing[1])))
  const eardrum = orientedEllipsoid(
    drum,
    [
      [facing, 0.35 * MM],
      [drumUp, 4.6 * MM],
      [cross(facing, drumUp), 4.2 * MM],
    ],
    3,
  )

  // --- Ossicles, lying just medial to the drum in the middle ear.
  const umbo = at(drum, -0.6, -0.5, 0)
  const malleusNeck = at(drum, -1.5, 4.2, 0.3)
  const malleusHead = at(drum, -2.2, 6.4, 0.2)
  const malleus = mergeMeshes([
    tubeThrough([umbo, at(drum, -1, 2, 0.2), malleusNeck], taper(0.45 * MM, 0.7 * MM), {
      segments: 10,
      step: 0.002,
    }),
    tubeThrough([malleusNeck, at(drum, -0.8, 4, 1.8)], 0.35 * MM, { segments: 8, step: 0.002 }),
    orientedEllipsoid(
      malleusHead,
      [
        [U, 1.9 * MM],
        [L, 1.5 * MM],
        [A, 1.6 * MM],
      ],
      3,
    ),
  ])

  const incusBody = at(drum, -3, 6, -2)
  const lenticular = at(drum, -3.6, 1.4, -1.2)
  const incus = mergeMeshes([
    orientedEllipsoid(
      incusBody,
      [
        [U, 1.8 * MM],
        [L, 1.4 * MM],
        [A, 1.6 * MM],
      ],
      3,
    ),
    tubeThrough([incusBody, at(drum, -3.2, 3.5, -1.8), lenticular], taper(0.8 * MM, 0.45 * MM), {
      segments: 10,
      step: 0.002,
    }),
    tubeThrough([incusBody, at(drum, -3.2, 6.6, -5)], taper(0.9 * MM, 0.3 * MM), {
      segments: 8,
      step: 0.002,
    }),
  ])

  // Stapes: head on the lenticular process, two crura, footplate in the oval window.
  const oval = at(drum, -6.8, 1.4, -1)
  const stapesHead = at(drum, -4.3, 1.4, -1.2)
  const crusFront = tubeThrough(
    [stapesHead, at(drum, -5.4, 1.5, 0.2), at(oval, 0.3, 0, 1.2)],
    0.28 * MM,
    { segments: 8, step: 0.0015 },
  )
  const crusBack = tubeThrough(
    [stapesHead, at(drum, -5.4, 1.3, -2.4), at(oval, 0.3, 0, -1.2)],
    0.28 * MM,
    { segments: 8, step: 0.0015 },
  )
  const stapes = mergeMeshes([
    orientedEllipsoid(
      stapesHead,
      [
        [L, 0.6 * MM],
        [U, 0.6 * MM],
        [A, 0.6 * MM],
      ],
      2,
    ),
    crusFront,
    crusBack,
    orientedEllipsoid(
      oval,
      [
        [L, 0.3 * MM],
        [A, 1.5 * MM],
        [U, 0.7 * MM],
      ],
      3,
    ),
  ])

  // --- Inner ear. Vestibule medial to the oval window; canals behind and
  // above it; cochlea in front, its apex turned forward and outward.
  const vestibule = at(oval, -2.4, 0, -0.5)
  const petrousAxis = normalise([-1, 0, 1]) // runs medially and forward
  const acrossPetrous = normalise([1, 0, 1])
  const canalR = 3.2 * MM
  const canalTube = 0.45 * MM
  const superiorCentre = at(vestibule, 0, 4.2, -0.8)
  const posteriorCentre = at(vestibule, -0.4, 1.2, -4.6)
  const lateralCentre = at(vestibule, 3.2, 0.6, -2.2)
  const semicircular = mergeMeshes([
    orientedEllipsoid(
      vestibule,
      [
        [L, 1.8 * MM],
        [U, 2.2 * MM],
        [A, 2.6 * MM],
      ],
      3,
    ),
    torusArc(
      superiorCentre,
      petrousAxis,
      sub(vestibule, superiorCentre),
      canalR,
      canalTube,
      1.45 * Math.PI,
      {
        segments: 8,
        steps: 40,
      },
    ),
    torusArc(
      posteriorCentre,
      acrossPetrous,
      sub(vestibule, posteriorCentre),
      canalR,
      canalTube,
      1.45 * Math.PI,
      {
        segments: 8,
        steps: 40,
      },
    ),
    torusArc(
      lateralCentre,
      normalise([0.25, 1, 0]),
      sub(vestibule, lateralCentre),
      canalR * 0.9,
      canalTube,
      1.45 * Math.PI,
      { segments: 8, steps: 40 },
    ),
  ])

  const cochleaBase = at(vestibule, -1.5, -1.2, 4)
  const modiolus = normalise([0.55, -0.25, 0.8])
  const spiral = spiralPoints(cochleaBase, modiolus, sub(vestibule, cochleaBase), {
    turns: 2.75,
    r0: 4.3 * MM,
    r1: 1.1 * MM,
    height: 4.6 * MM,
    steps: 180,
  })
  const cochlea = tubeThrough([vestibule, ...spiral], taper(1.25 * MM, 0.55 * MM), {
    segments: 12,
    step: 0.0015,
  })

  // --- Vestibulocochlear nerve: from the modiolus and vestibule medially
  // through the internal acoustic meatus toward the brainstem (~2.5 cm).
  const nerve = tubeThrough(
    [
      cochleaBase,
      at(vestibule, -5, 0.3, 1.2),
      at(vestibule, -14, 1, 1.5),
      at(vestibule, -24, 2.5, 0.5),
    ],
    taper(1 * MM, 1.3 * MM),
    { segments: 10, step: 0.003 },
  )

  // --- Auditory (Eustachian) tube: from the front of the middle ear forward,
  // inward and down to the nasopharynx; narrow at the isthmus, flaring at the
  // pharyngeal end.
  const tubeStart = at(drum, -3, -1, 4)
  const direction = normalise([-0.66, -0.42, 0.62])
  const tubeLength = 36 * MM
  const along = (fraction, lift = 0) =>
    add(add(tubeStart, scale(direction, tubeLength * fraction)), scale(U, lift * MM))
  const auditoryTube = tubeThrough(
    [tubeStart, along(0.25, 0.4), along(0.35), along(0.7, -0.6), along(1)],
    (t) => (t < 0.33 ? 1.4 - t * 1.8 : 0.8 + (t - 0.33) * 3.2) * MM,
    { segments: 12, step: 0.003 },
  )

  const illustrative = true
  return {
    slug: 'ear',
    name: 'Ear',
    system: 'sensory',
    triangleBudget: 90_000,
    structures: [
      {
        slug: 'auricle',
        name: 'Auricle (pinna)',
        fma: ['FMA53644'],
        mesh: auricle,
        elements: [EXTERNAL_EAR],
        illustrative: false,
      },
      {
        slug: 'ear-canal',
        name: 'External acoustic meatus (ear canal)',
        fma: ['FMA61734'],
        mesh: canal,
        illustrative,
      },
      {
        slug: 'eardrum',
        name: 'Tympanic membrane (eardrum)',
        fma: ['FMA9595'],
        mesh: eardrum,
        illustrative,
      },
      { slug: 'malleus', name: 'Malleus (hammer)', fma: ['FMA52753'], mesh: malleus, illustrative },
      { slug: 'incus', name: 'Incus (anvil)', fma: ['FMA52752'], mesh: incus, illustrative },
      { slug: 'stapes', name: 'Stapes (stirrup)', fma: ['FMA52751'], mesh: stapes, illustrative },
      {
        slug: 'semicircular-canals',
        name: 'Vestibule and semicircular canals',
        fma: ['FMA60183', 'FMA60186'],
        mesh: semicircular,
        illustrative,
      },
      { slug: 'cochlea', name: 'Cochlea', fma: ['FMA60201'], mesh: cochlea, illustrative },
      {
        slug: 'vestibulocochlear-nerve',
        name: 'Vestibulocochlear nerve (cranial nerve VIII)',
        fma: ['FMA50869'],
        mesh: nerve,
        illustrative,
      },
      {
        slug: 'auditory-tube',
        name: 'Auditory (Eustachian) tube',
        fma: ['FMA9705'],
        mesh: auditoryTube,
        illustrative,
      },
    ],
  }
}

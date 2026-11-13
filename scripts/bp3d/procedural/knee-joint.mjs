/**
 * Knee joint (right) — BodyParts3D bones cut to the joint, plus the soft
 * tissue BodyParts3D 4.0 does not segment.
 *
 * Bones (BodyParts3D, register BPD-03): the right femur FJ3365, tibia FJ3387,
 * fibula FJ3366 and patella FJ3381. The long bones are cut by horizontal planes
 * a hand's breadth above and below the joint line and the cuts are capped, so
 * the joint fills the view instead of two whole leg bones.
 *
 * Soft tissue (procedural, illustrative, register PRC-02): the medial and
 * lateral menisci, the anterior and posterior cruciate ligaments, the medial
 * (tibial) and lateral (fibular) collateral ligaments and the patellar
 * ligament. BodyParts3D has none of them. Each is placed from landmarks found
 * on these same bones — the tibial plateau's two compartments, the femoral
 * epicondyles, the fibular head, the patella's lower pole and the tibial
 * tuberosity — and sized to adult proportions. Every one is flagged
 * `illustrative` in the GLB node extras and in the manifest.
 *
 * Orientation: the right limb, so the medial side is +x (toward the midline)
 * and the lateral side is −x.
 */

import { elementInAtlas } from '../lib/build.mjs'
import { boundsSize, meshBounds, refineMesh } from '../lib/geometry.mjs'
import { clipByPlane, spline, sweepMesh } from './frame-repro-kit.mjs'

export const KNEE_ORGAN = {
  slug: 'knee-joint',
  name: 'Knee Joint',
  system: 'musculoskeletal',
  triangleBudget: 90_000,
}

const FEMUR = 'FJ3365'
const TIBIA = 'FJ3387'
const FIBULA = 'FJ3366'
const PATELLA = 'FJ3381'

/** Vertices of a mesh as [x, y, z] triples, filtered. */
function vertices(mesh, keep = () => true) {
  const out = []
  const p = mesh.positions
  for (let i = 0; i < p.length; i += 3) {
    const v = [p[i], p[i + 1], p[i + 2]]
    if (keep(v)) out.push(v)
  }
  return out
}

const extreme = (points, score) =>
  points.reduce((best, point) => (score(point) > score(best) ? point : best), points[0])

const mean = (points) =>
  [0, 1, 2].map((k) => points.reduce((sum, p) => sum + p[k], 0) / points.length)

/** A C-shaped wedge lying on a tibial compartment, open toward the intercondylar area. */
function meniscus(centre, rx, rz, openToward, gapDegrees, width, height) {
  const gap = (gapDegrees * Math.PI) / 180
  const start = (openToward > 0 ? 0 : Math.PI) + gap / 2
  const sweep = Math.PI * 2 - gap
  const curve = []
  for (let i = 0; i <= 64; i++) {
    const theta = start + (sweep * i) / 64
    curve.push([centre[0] + rx * Math.cos(theta), centre[1], centre[2] + rz * Math.sin(theta)])
  }
  // Thick at the rim, tapering into the horns at both ends.
  return sweepMesh(
    curve,
    (t) => {
      const horn = Math.min(1, Math.sin(Math.PI * t) * 2.2)
      return { a: height * (0.55 + 0.45 * horn), b: width * (0.6 + 0.4 * horn) }
    },
    { segments: 14, side: [0, 1, 0] },
  )
}

function ligament(points, a, b, side, segments = 16) {
  return sweepMesh(spline(points, 10), () => ({ a, b }), { segments, side })
}

export function kneeParts(source, frame, cache) {
  const atlas = (id) => refineMesh(elementInAtlas(source, frame, id, cache), { iterations: 2 })

  const femurWhole = atlas(FEMUR)
  const tibiaWhole = atlas(TIBIA)
  const fibulaWhole = atlas(FIBULA)
  const patella = atlas(PATELLA)

  const femurBox = meshBounds(femurWhole)
  const tibiaBox = meshBounds(tibiaWhole)
  const joint = (femurBox.min[1] + tibiaBox.max[1]) / 2

  const above = 0.62 // ≈ 107 mm of femur above the joint line
  const below = 0.58 // ≈ 100 mm of tibia and fibula below it
  const femur = clipByPlane(femurWhole, [0, -1, 0], -(joint + above))
  const tibia = clipByPlane(tibiaWhole, [0, 1, 0], joint - below)
  const fibula = clipByPlane(fibulaWhole, [0, 1, 0], joint - below)

  // --- Landmarks ------------------------------------------------------------
  const plateauTop = tibiaBox.max[1]
  const plateau = vertices(tibia, (v) => v[1] > plateauTop - 0.05)
  const tibiaCentreX = mean(plateau)[0]
  const plateauBox = meshBounds({ positions: Float32Array.from(plateau.flat()), indices: [] })
  const depth = plateauBox.max[2] - plateauBox.min[2]
  const zAt = (fraction) => plateauBox.min[2] + fraction * depth

  const compartment = (medial) => {
    const points = plateau.filter((v) =>
      medial ? v[0] > tibiaCentreX + 0.02 : v[0] < tibiaCentreX - 0.02,
    )
    const box = meshBounds({ positions: Float32Array.from(points.flat()), indices: [] })
    const size = boundsSize(box)
    return {
      centre: [(box.min[0] + box.max[0]) / 2, box.max[1], (box.min[2] + box.max[2]) / 2],
      halfX: size[0] / 2,
      halfZ: size[2] / 2,
    }
  }
  const medialPlateau = compartment(true)
  const lateralPlateau = compartment(false)

  const femurBand = (low, high) => vertices(femur, (v) => v[1] > joint + low && v[1] < joint + high)
  const medialEpicondyle = extreme(femurBand(0.14, 0.34), (v) => v[0])
  const lateralEpicondyle = extreme(femurBand(0.14, 0.34), (v) => -v[0])

  const tibiaBand = (low, high) => vertices(tibia, (v) => v[1] > joint + low && v[1] < joint + high)
  const medialTibia = extreme(tibiaBand(-0.46, -0.36), (v) => v[0])
  const medialTibiaUpper = extreme(tibiaBand(-0.1, -0.02), (v) => v[0])
  const tuberosity = extreme(tibiaBand(-0.4, -0.2), (v) => v[2])

  const fibulaHead = extreme(vertices(fibula), (v) => v[1])
  const patellaApex = extreme(vertices(patella), (v) => -v[1])

  const notchX = tibiaCentreX
  const outward = (point, dx, dy = 0, dz = 0) => [point[0] + dx, point[1] + dy, point[2] + dz]

  // --- Soft tissue ------------------------------------------------------------
  const menisci = (plateauSide, medial) =>
    meniscus(
      [plateauSide.centre[0], plateauSide.centre[1] + 0.014, plateauSide.centre[2]],
      plateauSide.halfX * 0.62,
      plateauSide.halfZ * 0.72,
      Math.sign(notchX - plateauSide.centre[0]),
      medial ? 80 : 45,
      0.03,
      0.014,
    )

  // ACL: anterior intercondylar area → back of the lateral condyle's inner wall.
  const acl = ligament(
    [
      [notchX + 0.01, plateauTop - 0.005, zAt(0.62)],
      [notchX - 0.02, joint + 0.05, zAt(0.45)],
      [notchX - 0.05, joint + 0.13, zAt(0.27)],
    ],
    0.024,
    0.02,
    [1, 0, 0],
  )
  // PCL: posterior intercondylar area (below the rim) → front of the medial condyle's inner wall.
  const pcl = ligament(
    [
      [notchX, plateauTop - 0.05, zAt(0.06)],
      [notchX + 0.02, joint + 0.04, zAt(0.3)],
      [notchX + 0.05, joint + 0.13, zAt(0.58)],
    ],
    0.028,
    0.022,
    [1, 0, 0],
  )
  // MCL: a broad flat band from the medial epicondyle to the tibia's medial surface.
  const mcl = ligament(
    [
      outward(medialEpicondyle, 0.008),
      outward([medialTibiaUpper[0], joint, medialTibiaUpper[2]], 0.012),
      outward(medialTibia, 0.008),
    ],
    0.009,
    0.05,
    [1, 0, 0],
  )
  // LCL: a round cord from the lateral epicondyle to the head of the fibula.
  const lcl = ligament(
    [outward(lateralEpicondyle, -0.008), outward(fibulaHead, -0.012, 0.01)],
    0.017,
    0.017,
    [0, 0, 1],
  )
  // Patellar ligament: patella's lower pole → tibial tuberosity.
  const patellar = ligament(
    [
      outward(patellaApex, 0, 0.02, -0.01),
      [
        (patellaApex[0] + tuberosity[0]) / 2,
        (patellaApex[1] + tuberosity[1]) / 2,
        Math.max(patellaApex[2], tuberosity[2]) + 0.005,
      ],
      outward(tuberosity, 0, 0.01, -0.005),
    ],
    0.016,
    0.06,
    [0, 0, 1],
  )

  const bone = (slug, name, fma, mesh, element) => ({
    slug,
    name,
    fma,
    mesh,
    tissue: 'bone',
    elements: [element],
  })
  const soft = (slug, name, fma, mesh, tissue) => ({
    slug,
    name,
    fma,
    mesh,
    tissue,
    elements: [],
    illustrative: true,
  })

  return [
    bone('femur', 'Femur (lower end)', ['FMA24474'], femur, FEMUR),
    bone('patella', 'Patella (kneecap)', ['FMA24486'], patella, PATELLA),
    bone('tibia', 'Tibia (upper end)', ['FMA24477'], tibia, TIBIA),
    bone('fibula', 'Head of fibula', ['FMA321499'], fibula, FIBULA),
    soft(
      'medial-meniscus',
      'Medial meniscus',
      ['FMA44622'],
      menisci(medialPlateau, true),
      'cartilage',
    ),
    soft(
      'lateral-meniscus',
      'Lateral meniscus',
      ['FMA44632'],
      menisci(lateralPlateau, false),
      'cartilage',
    ),
    soft(
      'anterior-cruciate-ligament',
      'Anterior cruciate ligament (ACL)',
      ['FMA44615'],
      acl,
      'ligament',
    ),
    soft(
      'posterior-cruciate-ligament',
      'Posterior cruciate ligament (PCL)',
      ['FMA44618'],
      pcl,
      'ligament',
    ),
    soft(
      'medial-collateral-ligament',
      'Medial (tibial) collateral ligament',
      ['FMA44601'],
      mcl,
      'ligament',
    ),
    soft(
      'lateral-collateral-ligament',
      'Lateral (fibular) collateral ligament',
      ['FMA44609'],
      lcl,
      'ligament',
    ),
    soft('patellar-ligament', 'Patellar ligament', ['FMA44585'], patellar, 'ligament'),
  ]
}

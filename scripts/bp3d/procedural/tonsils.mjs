/**
 * Tonsils (Waldeyer's ring) — procedural, illustrative (handover 19 D7; PRC-03).
 *
 * BodyParts3D 4.0 has no tonsillar tissue. The ring is drawn at adult size and
 * placed from this body's real pharynx: the uvula (FJ2762), the posterior
 * pharyngeal wall (pharyngeal raphe, FJ2749) and the tongue (FJ2761):
 *
 *   - pharyngeal tonsil (adenoid) — a ridged pad on the roof and back wall of
 *     the nasopharynx;
 *   - tubal tonsils — small pads beside the openings of the auditory tubes;
 *   - palatine tonsils — almond-shaped, in the side walls of the oropharynx,
 *     level with the uvula and the back of the tongue;
 *   - lingual tonsil — a field of lymphoid nodules over the back third of the
 *     tongue.
 *
 * The tongue and the uvula are real BodyParts3D geometry, included so the
 * ring can be read in place (the mouth and throat it guards).
 */

import { lobulate, orientedEllipsoid, seededRandom, vec } from './viscera-common.mjs'

const UVULA = 'FJ2762'
const RAPHE = 'FJ2749'
const TONGUE = 'FJ2761'

/** The most posterior point of the tongue near (x, y) — its pharyngeal surface. */
function tongueBack(mesh, x, y, window = 0.02) {
  let best = null
  const p = mesh.positions
  for (let i = 0; i < p.length; i += 3) {
    if (Math.abs(p[i] - x) > window || Math.abs(p[i + 1] - y) > window) continue
    if (best === null || p[i + 2] < best[2]) best = [p[i], p[i + 1], p[i + 2]]
  }
  if (best === null) throw new Error(`No tongue surface near x=${x}, y=${y}.`)
  return best
}

export function build(context) {
  const uvulaTip = context.point({ at: UVULA, u: [0.5, 0, 0.5] })
  const tongue = context.bp3d([TONGUE], { refine: 1 })
  const uvula = context.bp3d([UVULA], { refine: 1 })

  const palatine = (sign, seed) =>
    lobulate(
      orientedEllipsoid(
        vec.add(uvulaTip, [sign * 0.05, -0.05, 0.022]),
        [0.028, 0.055, 0.036],
        [
          [1, 0, 0],
          [sign * -0.12, 1, 0.22],
        ],
        4,
      ),
      0.0028,
      150,
      seed,
    )

  const tubal = (sign, seed) =>
    lobulate(
      orientedEllipsoid(
        vec.add(uvulaTip, [sign * 0.052, 0.09, 0.024]),
        [0.01, 0.017, 0.014],
        [
          [1, 0, 0],
          [0, 1, 0.3],
        ],
        3,
      ),
      0.0012,
      220,
      seed,
    )

  // Adenoid: on the front of the posterior pharyngeal wall, high in the nasopharynx.
  const wallHeight = uvulaTip[1] + 0.135
  const raphe = context.geometryOf(RAPHE)
  let wallFront = -Infinity
  for (let i = 0; i < raphe.positions.length; i += 3) {
    if (Math.abs(raphe.positions[i + 1] - wallHeight) < 0.015)
      wallFront = Math.max(wallFront, raphe.positions[i + 2])
  }
  const pharyngeal = lobulate(
    orientedEllipsoid(
      [uvulaTip[0], wallHeight, wallFront + 0.012],
      [0.05, 0.034, 0.014],
      [
        [1, 0, 0],
        [0, 1, -0.35],
      ],
      4,
    ),
    0.003,
    210,
    21,
  )

  // Lingual tonsil: a jittered field of nodules on the back of the tongue.
  const random = seededRandom('lingual-tonsil')
  const nodules = []
  for (const y of [-0.155, -0.13, -0.105, -0.08]) {
    for (const x of [-0.036, -0.018, 0, 0.018, 0.036]) {
      const jitter = [(random() - 0.5) * 0.008, (random() - 0.5) * 0.008, 0]
      const surface = tongueBack(tongue, uvulaTip[0] + x + jitter[0], uvulaTip[1] + y + jitter[1])
      const r = 0.0085 + random() * 0.004
      nodules.push(
        orientedEllipsoid(
          vec.add(surface, [0, 0, -0.002]),
          [r, r * 1.15, r * 0.7],
          [
            [1, 0, 0],
            [0, 1, 0],
          ],
          2,
        ),
      )
    }
  }
  const lingual = context.mergeMeshes(nodules)

  return {
    slug: 'tonsils',
    name: 'Tonsils',
    system: 'lymphatic',
    triangleBudget: 70000,
    structures: [
      {
        slug: 'pharyngeal-tonsil',
        name: 'Pharyngeal tonsil (adenoid)',
        fma: ['FMA54970'],
        mesh: pharyngeal,
        illustrative: true,
      },
      {
        slug: 'right-tubal-tonsil',
        name: 'Right tubal tonsil',
        fma: ['FMA54976'],
        mesh: tubal(-1, 31),
        illustrative: true,
      },
      {
        slug: 'left-tubal-tonsil',
        name: 'Left tubal tonsil',
        fma: ['FMA54977'],
        mesh: tubal(1, 32),
        illustrative: true,
      },
      {
        slug: 'right-palatine-tonsil',
        name: 'Right palatine tonsil',
        fma: ['FMA54973'],
        mesh: palatine(-1, 41),
        illustrative: true,
      },
      {
        slug: 'left-palatine-tonsil',
        name: 'Left palatine tonsil',
        fma: ['FMA54974'],
        mesh: palatine(1, 42),
        illustrative: true,
      },
      {
        slug: 'lingual-tonsil',
        name: 'Lingual tonsil',
        fma: ['FMA54836'],
        mesh: lingual,
        illustrative: true,
      },
      {
        slug: 'tongue',
        name: 'Tongue',
        fma: ['FMA54640'],
        mesh: tongue,
        elements: context.elements([TONGUE]),
      },
      {
        slug: 'uvula',
        name: 'Uvula',
        fma: ['FMA55022'],
        mesh: uvula,
        elements: context.elements([UVULA]),
      },
    ],
  }
}

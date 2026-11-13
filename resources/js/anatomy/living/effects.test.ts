import { describe, expect, it } from 'vitest'
import { Box3, Group, Mesh, SphereGeometry, MeshBasicMaterial, Vector3 } from 'three'
import { PhysiologyModel } from './PhysiologyModel'
import { PolylinePath, PROCEDURAL_PATHS, resolveBranches, resolvePaths } from './path'
import { toLivingLoadInput } from './manifest'
import { cardiacTiming } from './curves'
import { OrganPivot, type EffectContext, type FrameInfo } from './effects/context'
import { BloodFlowEffect, ARTERIAL_RED, VENOUS_BLUE } from './effects/bloodFlow'
import { HEARTBEAT_AMPLITUDE, HeartbeatEffect, heartScaleAt } from './effects/heartbeat'
import { BreathingEffect, breathDepth } from './effects/breathing'
import { BladderEffect, bladderScaleFor } from './effects/bladder'
import { DigestionEffect } from './effects/digestion'
import { NerveSignalsEffect } from './effects/nerveSignals'
import { HormonesEffect } from './effects/hormones'
import { FIXTURE_MANIFEST, createOrgansLayer } from './testing/fixtures'
import type { Vec3 } from './types'

function frame(simDt: number, visualDt = simDt): FrameInfo {
  return { simDt, visualDt }
}

/** Distance from a point to the nearest point of a polyline. */
function distanceToPolyline(point: Vector3, points: readonly Vec3[]): number {
  let best = Number.POSITIVE_INFINITY
  const a = new Vector3()
  const b = new Vector3()
  const closest = new Vector3()
  for (let i = 0; i < points.length - 1; i++) {
    a.fromArray(points[i]!)
    b.fromArray(points[i + 1]!)
    const ab = b.clone().sub(a)
    const t = Math.min(
      1,
      Math.max(0, point.clone().sub(a).dot(ab) / Math.max(1e-12, ab.lengthSq())),
    )
    closest.copy(a).addScaledVector(ab, t)
    best = Math.min(best, closest.distanceTo(point))
  }
  return best
}

interface Harness {
  context: EffectContext
  root: Group
  organs: Group
}

function createContext(overrides: Partial<EffectContext> = {}): Harness {
  const root = new Group()
  const organs = createOrgansLayer()
  organs.updateMatrixWorld(true)
  const pivots = new Map<string, OrganPivot | null>()
  const context: EffectContext = {
    root,
    paths: resolvePaths(FIXTURE_MANIFEST.paths, true),
    branches: resolveBranches(undefined),
    lowPower: false,
    reducedMotion: false,
    pivot: (slug) => {
      if (!pivots.has(slug)) {
        const node = organs.getObjectByName(slug)
        pivots.set(slug, node === undefined ? null : new OrganPivot(node))
      }
      return pivots.get(slug) ?? null
    },
    organCentre: (slug, out) => {
      const node = organs.getObjectByName(slug)
      return node === undefined ? out.set(0, 1.5, 0) : new Box3().setFromObject(node).getCenter(out)
    },
    ...overrides,
  }
  return { context, root, organs }
}

describe('PolylinePath', () => {
  const path = new PolylinePath([
    [0, 0, 0],
    [0, 0, 0],
    [1, 0, 0],
    [1, 2, 0],
  ])

  it('measures arc length and drops duplicate points', () => {
    expect(path.length).toBeCloseTo(3)
    expect(path.pointCount).toBe(3)
    expect(path.usable).toBe(true)
  })

  it('samples by arc length, clamped at both ends', () => {
    const out = new Vector3()
    expect(path.sampleInto(0, out).toArray()).toEqual([0, 0, 0])
    expect(path.sampleInto(1 / 3, out).toArray()).toEqual([1, 0, 0])
    expect(path.sampleInto(2 / 3, out).x).toBeCloseTo(1)
    expect(path.sampleInto(2 / 3, out).y).toBeCloseTo(1)
    expect(path.sampleInto(5, out).toArray()).toEqual([1, 2, 0])
    expect(path.sampleInto(-1, out).toArray()).toEqual([0, 0, 0])
  })

  it('finds the fraction nearest a point', () => {
    expect(path.nearestFraction(new Vector3(0.5, -3, 0))).toBeCloseTo(0.5 / 3)
    expect(path.nearestFraction(new Vector3(4, 1, 0))).toBeCloseTo(2 / 3)
  })

  it('treats fewer than two distinct points as unusable', () => {
    expect(new PolylinePath([]).usable).toBe(false)
    expect(new PolylinePath([[1, 1, 1]]).usable).toBe(false)
    expect(new PolylinePath([[1, 1, 1]]).sampleInto(0.5, new Vector3()).toArray()).toEqual([
      1, 1, 1,
    ])
  })

  it('falls back to the procedural route only when asked', () => {
    const withFallback = resolvePaths({ spinal: [] }, true)
    const without = resolvePaths({ spinal: [] }, false)
    expect(withFallback.spinal.usable).toBe(true)
    expect(withFallback.spinal.length).toBeCloseTo(new PolylinePath(PROCEDURAL_PATHS.spinal).length)
    expect(without.spinal.usable).toBe(false)
  })
})

describe('OrganPivot', () => {
  it('scales an organ about its own centre, whatever its origin', () => {
    const parent = new Group()
    parent.scale.setScalar(2)
    const geometry = new SphereGeometry(1, 8, 6)
    geometry.translate(3, 0, 0) // origin far from the geometry's centre
    const node = new Mesh(geometry, new MeshBasicMaterial())
    node.position.set(1, 1, 0)
    parent.add(node)
    parent.updateMatrixWorld(true)

    const before = new Box3().setFromObject(node).getCenter(new Vector3())
    const pivot = new OrganPivot(node)
    pivot.apply(1.5)
    parent.updateMatrixWorld(true)
    const after = new Box3().setFromObject(node).getCenter(new Vector3())
    expect(after.distanceTo(before)).toBeLessThan(1e-6)

    pivot.apply(1, 0.5)
    parent.updateMatrixWorld(true)
    const dropped = new Box3().setFromObject(node).getCenter(new Vector3())
    expect(dropped.y).toBeCloseTo(before.y - 0.5)

    pivot.reset()
    expect(node.position.toArray()).toEqual([1, 1, 0])
    expect(node.scale.toArray()).toEqual([1, 1, 1])
  })
})

describe('BloodFlowEffect', () => {
  it('keeps every cell on its circuit (within the stream width)', () => {
    const { context } = createContext()
    const effect = new BloodFlowEffect(context, 200)
    const model = new PhysiologyModel()
    for (let i = 0; i < 30; i++) {
      model.step(0.05)
      effect.update(model, frame(0.05))
    }

    const [systemic, pulmonary] = effect.fields
    const [systemicPath, pulmonaryPath] = effect.circuitPaths
    expect(systemic!.count + pulmonary!.count).toBe(200)
    const tolerance = 0.035 * Math.sqrt(3) + 1e-6
    for (const [field, path] of [
      [systemic!, systemicPath!],
      [pulmonary!, pulmonaryPath!],
    ] as const) {
      const points = path.toPoints()
      for (let i = 0; i < field.count; i++) {
        const p = new Vector3(...field.positionOf(i))
        expect(distanceToPolyline(p, points)).toBeLessThanOrEqual(tolerance)
        expect(field.scaleOf(i)).toBeGreaterThan(0)
      }
    }
    effect.dispose()
  })

  it('shades cells arterial red out and venous blue back', () => {
    const { context } = createContext()
    const effect = new BloodFlowEffect(context, 300)
    const model = new PhysiologyModel()
    effect.update(model, frame(0))
    const systemic = effect.fields[0]!
    const path = effect.circuitPaths[0]!
    const arterialFraction =
      new PolylinePath(PROCEDURAL_PATHS.systemicArterial).length / path.length

    let red = 0
    let blue = 0
    for (let i = 0; i < systemic.count; i++) {
      const u = effect.fractionOf(0, i)
      const [r, , b] = systemic.colorOf(i)
      if (u < arterialFraction * 0.8) {
        expect(r).toBeCloseTo(ARTERIAL_RED.r, 3)
        red += 1
      } else if (u > arterialFraction + 0.15) {
        expect(b).toBeCloseTo(VENOUS_BLUE.b, 3)
        blue += 1
      }
    }
    expect(red).toBeGreaterThan(20)
    expect(blue).toBeGreaterThan(20)
    effect.dispose()
  })

  it('moves faster with cardiac output', () => {
    const { context } = createContext()
    const effect = new BloodFlowEffect(context, 50)
    const rest = new PhysiologyModel()
    const running = new PhysiologyModel({ scenario: 'run' })
    // Same beat position (mid-diastole) for both, so only output differs.
    const average = (model: PhysiologyModel): number => {
      let sum = 0
      for (let i = 0; i < 400; i++) {
        model.step(0.01)
        effect.update(model, frame(0))
        sum += effect.speed
      }
      return sum / 400
    }
    const slow = average(rest)
    const fast = average(running)
    expect(fast / slow).toBeGreaterThan(2.5)
    effect.dispose()
  })

  it('advances cells along the path over time', () => {
    const { context } = createContext()
    const effect = new BloodFlowEffect(context, 20)
    const model = new PhysiologyModel()
    effect.update(model, frame(0))
    const field = effect.fields[0]!
    const path = effect.circuitPaths[0]!
    const u0 = effect.fractionOf(0, 3)
    const p0 = new Vector3(...field.positionOf(3))
    effect.update(model, frame(0.5))
    const u1 = effect.fractionOf(0, 3)
    const p1 = new Vector3(...field.positionOf(3))
    expect(u1).toBeGreaterThan(u0)
    // The cell moved by roughly the arc length travelled, along the route.
    expect(p1.distanceTo(p0)).toBeLessThanOrEqual((u1 - u0) * path.length + 1e-6)
    expect(p1.distanceTo(p0)).toBeGreaterThan(0)
    effect.dispose()
  })

  it('halves the particles in low-power mode and frees its buffers', () => {
    const { context, root } = createContext({ lowPower: true } as Partial<EffectContext>)
    const effect = new BloodFlowEffect(context, 400)
    const total = effect.fields.reduce((sum, field) => sum + field.count, 0)
    expect(total).toBe(200)
    let disposed = 0
    for (const field of effect.fields)
      field.mesh.geometry.addEventListener('dispose', () => (disposed += 1))
    effect.dispose()
    expect(disposed).toBe(2)
    expect(root.children).toHaveLength(0)
  })
})

describe('HeartbeatEffect', () => {
  it('pulses the heart on the cardiac waveform, synced to the model', () => {
    const { context, organs } = createContext()
    const heart = organs.getObjectByName('heart')!
    const effect = new HeartbeatEffect(context)
    const model = new PhysiologyModel()
    const { atrial, ventricular } = cardiacTiming(70)
    const period = 60 / 70

    let min = 1
    for (let i = 0; i < 100; i++) {
      model.step(period / 100)
      effect.update(model, frame(period / 100))
      min = Math.min(min, heart.scale.x)
    }
    expect(min).toBeLessThan(1 - HEARTBEAT_AMPLITUDE * 0.9)
    expect(heartScaleAt(atrial + ventricular * 0.3, 70)).toBeCloseTo(1 - HEARTBEAT_AMPLITUDE, 3)
    expect(heartScaleAt(0.97, 70)).toBeCloseTo(1, 3)
    effect.dispose()
    expect(heart.scale.x).toBe(1)
  })
})

describe('BreathingEffect', () => {
  it('inflates the lungs, drops the diaphragm and lifts the chest with each breath', () => {
    const { context, organs } = createContext()
    const diaphragm = organs.getObjectByName('diaphragm')!
    const restingY = diaphragm.position.y
    const chest: number[] = []
    const effect = new BreathingEffect(context, (amount) => chest.push(amount))
    const model = new PhysiologyModel()

    let maxDrop = 0
    let maxInflation = 0
    for (let i = 0; i < 120; i++) {
      model.step(0.05)
      effect.update(model, frame(0.05))
      maxDrop = Math.max(maxDrop, restingY - diaphragm.position.y)
      maxInflation = Math.max(maxInflation, effect.inflation)
    }
    expect(maxInflation).toBeGreaterThan(0.95)
    expect(maxDrop).toBeGreaterThan(0.05)
    expect(Math.max(...chest)).toBeCloseTo(maxInflation, 5)
    expect(breathDepth(2200)).toBeGreaterThan(2)
    effect.dispose()
    expect(diaphragm.position.y).toBe(restingY)
    expect(chest.at(-1)).toBe(0)
  })
})

describe('BladderEffect', () => {
  it('grows the bladder with volume and runs drops down the ureter', () => {
    expect(bladderScaleFor(0)).toBeLessThan(bladderScaleFor(0.5))
    expect(bladderScaleFor(0.5)).toBeLessThan(bladderScaleFor(1))
    const { context, organs } = createContext()
    const bladder = organs.getObjectByName('urinary-bladder')!
    const effect = new BladderEffect(context)
    const model = new PhysiologyModel({ bladderVolume: 400 })
    effect.update(model, frame(0.1))
    expect(bladder.scale.x).toBeCloseTo(bladderScaleFor(0.8), 5)
    effect.dispose()
  })
})

describe('DigestionEffect', () => {
  it('carries the bolus down the digestive path, phase by phase', () => {
    const { context } = createContext()
    const effect = new DigestionEffect(context)
    const model = new PhysiologyModel()
    effect.update(model, frame(0))
    expect(effect.position).toBeNull()

    model.setScenario('eat')
    const positions: number[] = []
    for (let i = 0; i < 400; i++) {
      model.step(1)
      effect.update(model, frame(1))
      if (effect.position !== null) positions.push(effect.position)
    }
    expect(positions[0]).toBe(0)
    for (let i = 1; i < positions.length; i++) {
      expect(positions[i]!).toBeGreaterThanOrEqual(positions[i - 1]! - 1e-9)
    }
    expect(positions.at(-1)!).toBeGreaterThan(0.9)
    effect.dispose()
  })
})

describe('event-driven pulses', () => {
  it('runs a nerve impulse along the cord and retires it', () => {
    const { context } = createContext()
    const effect = new NerveSignalsEffect(context)
    const model = new PhysiologyModel()
    effect.fire(0, 1)
    expect(effect.activeCount).toBe(1)
    effect.update(model, frame(0, 0.3))
    effect.update(model, frame(0, 2))
    expect(effect.activeCount).toBe(0)
    effect.dispose()
  })

  it('carries a hormone pulse from gland to target', () => {
    const { context } = createContext()
    const effect = new HormonesEffect(context)
    const model = new PhysiologyModel()
    effect.release('insulin', 'pancreas', 'liver')
    effect.update(model, frame(0, 1))
    expect(effect.activeCount).toBe(1)
    effect.update(model, frame(0, 2))
    expect(effect.activeCount).toBe(0)
    effect.dispose()
  })
})

describe('toLivingLoadInput', () => {
  it('maps the C1 manifest onto the viewer input', () => {
    const input = toLivingLoadInput(FIXTURE_MANIFEST, {
      baseUrl: '/assets',
      organs: { heart: { name: 'হৃদপিণ্ড', accentColor: '#d1584f' } },
      visibleLayers: { muscles: true },
    })
    expect(input.layers.map((l) => l.key)).toEqual([
      'skin',
      'skeleton',
      'muscles',
      'arteries',
      'veins',
      'nerves',
      'organs',
    ])
    expect(input.layers[0]!.url).toBe('/assets/models/bp3d/body/skin.glb')
    expect(input.layers.find((l) => l.key === 'muscles')!.visible).toBe(true)
    const heart = input.organs.find((o) => o.slug === 'heart')!
    expect(heart).toMatchObject({
      name: 'হৃদপিণ্ড',
      url: '/assets/models/bp3d/organs/heart.glb',
      system: { slug: 'cardiovascular' },
    })
    expect(heart.placement?.size).toBe(0.45)
    expect(input.paths.spinal).toBe(FIXTURE_MANIFEST.paths['spinal'])
  })
})

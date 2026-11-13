import { describe, expect, it } from 'vitest'
import { Group, Vector3 } from 'three'
import { FIT_SIZE } from '../constants'
import { applyPlacement, atlasScaleFor } from './placement'
import type { AtlasPlacement } from './types'

describe('atlas placement', () => {
  it('scales a FIT_SIZE-normalised model so its longest axis measures `size`', () => {
    expect(FIT_SIZE).toBe(3.8)
    expect(atlasScaleFor(3.8)).toBeCloseTo(1)
    expect(atlasScaleFor(1.9)).toBeCloseTo(0.5)
    expect(atlasScaleFor(0.24)).toBeCloseTo(0.24 / 3.8)
    // The longest axis of a normalised model is FIT_SIZE; after scaling it is `size`.
    expect(FIT_SIZE * atlasScaleFor(1.3)).toBeCloseTo(1.3)
  })

  it('never produces a zero, negative or NaN scale from bad data', () => {
    for (const size of [0, -2, Number.NaN, Number.POSITIVE_INFINITY]) {
      const scale = atlasScaleFor(size)
      expect(Number.isFinite(scale)).toBe(true)
      expect(scale).toBeGreaterThan(0)
    }
  })

  it('writes position, rotation and uniform scale', () => {
    const object = new Group()
    applyPlacement(object, {
      position: [0.3, 2.2, 0.15],
      size: 1.9,
      rotation: [0.1, 0.2, 0.3],
    })

    expect(object.position.toArray()).toEqual([0.3, 2.2, 0.15])
    expect([object.rotation.x, object.rotation.y, object.rotation.z]).toEqual([0.1, 0.2, 0.3])
    expect(object.scale.x).toBeCloseTo(0.5)
    expect(object.scale.y).toBeCloseTo(0.5)
    expect(object.scale.z).toBeCloseTo(0.5)
  })

  it('makes the mirrored instance the exact reflection of the primary across x = 0', () => {
    const placement: AtlasPlacement = {
      position: [0.22, 4.35, 0.38],
      size: 0.24,
      rotation: [0.4, -0.7, 0.25],
      mirror: true,
    }
    const primary = new Group()
    const mirror = new Group()
    applyPlacement(primary, placement)
    applyPlacement(mirror, placement, true)

    expect(mirror.position.x).toBeCloseTo(-0.22)
    expect(mirror.position.y).toBeCloseTo(4.35)
    expect(mirror.scale.x).toBeLessThan(0)

    // Any local point, mapped through each transform, lands on reflected positions.
    for (const local of [
      new Vector3(1.9, 0, 0),
      new Vector3(0, 1.9, 0),
      new Vector3(0.3, -1.1, 1.4),
    ]) {
      const a = local.clone().applyMatrix4(primary.matrixWorld)
      const b = local.clone().applyMatrix4(mirror.matrixWorld)
      expect(b.x).toBeCloseTo(-a.x)
      expect(b.y).toBeCloseTo(a.y)
      expect(b.z).toBeCloseTo(a.z)
    }
  })
})

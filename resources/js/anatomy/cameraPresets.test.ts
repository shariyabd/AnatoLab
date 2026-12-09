import { describe, expect, it } from 'vitest'
import {
  CAMERA_PRESETS,
  MAX_PITCH,
  anglesOf,
  clampPitch,
  isCameraPreset,
  normaliseYaw,
  orbitPosition,
  presetAngles,
  shortestYaw,
} from './cameraPresets'

describe('camera presets', () => {
  it('maps every preset to fixed angles, and reset to the default framing', () => {
    expect(CAMERA_PRESETS).toHaveLength(7)
    expect(presetAngles('anterior')).toEqual({ yaw: 0, pitch: 0 })
    expect(presetAngles('posterior')).toEqual({ yaw: 180, pitch: 0 })
    expect(presetAngles('left')).toEqual({ yaw: 90, pitch: 0 })
    expect(presetAngles('right')).toEqual({ yaw: -90, pitch: 0 })
    expect(presetAngles('superior')).toEqual({ yaw: 0, pitch: MAX_PITCH })
    expect(presetAngles('inferior')).toEqual({ yaw: 0, pitch: -MAX_PITCH })
    expect(presetAngles('reset')).toBeNull()
  })

  it('is deterministic: the same preset always lands in the same place', () => {
    const a = orbitPosition([0, 0, 0], 5, presetAngles('left')!)
    const b = orbitPosition([0, 0, 0], 5, presetAngles('left')!)
    expect(a).toEqual(b)
    expect(a[0]).toBeCloseTo(5)
    expect(a[2]).toBeCloseTo(0)
  })

  it('recognises only the closed preset set', () => {
    expect(isCameraPreset('anterior')).toBe(true)
    expect(isCameraPreset('top')).toBe(false)
    expect(isCameraPreset(42)).toBe(false)
  })

  it('wraps yaw, clamps pitch, and refuses non-finite numbers', () => {
    expect(normaliseYaw(190)).toBe(-170)
    expect(normaliseYaw(-190)).toBe(170)
    expect(normaliseYaw(180)).toBe(180)
    expect(normaliseYaw(Number.NaN)).toBe(0)
    expect(clampPitch(120)).toBe(MAX_PITCH)
    expect(clampPitch(-120)).toBe(-MAX_PITCH)
    expect(clampPitch(Number.POSITIVE_INFINITY)).toBe(0)
  })

  it('reads angles back from a position', () => {
    const position = orbitPosition([1, 2, 3], 4, { yaw: 30, pitch: 20 })
    const angles = anglesOf(position, [1, 2, 3])
    expect(angles.yaw).toBeCloseTo(30)
    expect(angles.pitch).toBeCloseTo(20)
  })

  it('takes the short way round', () => {
    expect(shortestYaw(170, -170)).toBeCloseTo(190)
    expect(shortestYaw(-170, 170)).toBeCloseTo(-190)
    expect(shortestYaw(0, 90)).toBeCloseTo(90)
  })
})

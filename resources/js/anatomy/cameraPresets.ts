/**
 * Named camera directions and the orbit maths behind `orbitTo` (handover 21).
 *
 * Pure functions over plain numbers: no scene, no renderer, nothing to mock.
 * The viewer frames every organ the same way — front (anterior) towards +z,
 * superior towards +y — so one table of angles means the same view on every
 * organ. Angles are degrees, as the tutor's `rotate` action states them.
 *
 * Anatomical sides are the *patient's*: the organ faces the camera at
 * `anterior`, so the patient's left is on +x, the viewer's right.
 */

import type { CameraPreset } from './types'

/** Every preset, in a stable order, so a guard or a test can enumerate them. */
export const CAMERA_PRESETS: readonly CameraPreset[] = [
  'anterior',
  'posterior',
  'left',
  'right',
  'superior',
  'inferior',
  'reset',
]

/** The steepest pitch either way; straight up or down makes the orbit degenerate. */
export const MAX_PITCH = 80

export interface OrbitAngles {
  /** Around the vertical axis; 0 looks at the anterior face. */
  readonly yaw: number
  /** Above (+) or below (-) the horizontal. */
  readonly pitch: number
}

const PRESET_ANGLES: Readonly<Record<Exclude<CameraPreset, 'reset'>, OrbitAngles>> = {
  anterior: { yaw: 0, pitch: 0 },
  posterior: { yaw: 180, pitch: 0 },
  left: { yaw: 90, pitch: 0 },
  right: { yaw: -90, pitch: 0 },
  superior: { yaw: 0, pitch: MAX_PITCH },
  inferior: { yaw: 0, pitch: -MAX_PITCH },
}

export function isCameraPreset(value: unknown): value is CameraPreset {
  return typeof value === 'string' && (CAMERA_PRESETS as readonly string[]).includes(value)
}

/** The angles for a preset; null for `reset`, which is the viewer's own default framing. */
export function presetAngles(preset: CameraPreset): OrbitAngles | null {
  return preset === 'reset' ? null : PRESET_ANGLES[preset]
}

/** Wraps into -180..180. Non-finite input becomes 0. */
export function normaliseYaw(yaw: number): number {
  if (!Number.isFinite(yaw)) return 0
  const wrapped = ((((yaw + 180) % 360) + 360) % 360) - 180
  return wrapped === -180 && yaw > 0 ? 180 : wrapped
}

/** Clamps into -MAX_PITCH..MAX_PITCH. Non-finite input becomes 0. */
export function clampPitch(pitch: number): number {
  if (!Number.isFinite(pitch)) return 0
  return Math.min(MAX_PITCH, Math.max(-MAX_PITCH, pitch))
}

/** Where a camera `distance` from `target` sits at these angles. */
export function orbitPosition(
  target: readonly [number, number, number],
  distance: number,
  angles: OrbitAngles,
): [number, number, number] {
  const yaw = (normaliseYaw(angles.yaw) * Math.PI) / 180
  const pitch = (clampPitch(angles.pitch) * Math.PI) / 180
  const flat = distance * Math.cos(pitch)

  return [
    target[0] + flat * Math.sin(yaw),
    target[1] + distance * Math.sin(pitch),
    target[2] + flat * Math.cos(yaw),
  ]
}

/** The angles a camera at `position` has around `target`. */
export function anglesOf(
  position: readonly [number, number, number],
  target: readonly [number, number, number],
): OrbitAngles {
  const x = position[0] - target[0]
  const y = position[1] - target[1]
  const z = position[2] - target[2]
  const length = Math.hypot(x, y, z)
  if (length === 0) return { yaw: 0, pitch: 0 }

  return {
    yaw: (Math.atan2(x, z) * 180) / Math.PI,
    pitch: (Math.asin(Math.max(-1, Math.min(1, y / length))) * 180) / Math.PI,
  }
}

/**
 * The yaw to tween towards so the camera takes the short way round: from 170°
 * to -170° is 20°, not 340°.
 */
export function shortestYaw(from: number, to: number): number {
  let delta = normaliseYaw(to) - normaliseYaw(from)
  if (delta > 180) delta -= 360
  if (delta < -180) delta += 360
  return from + delta
}

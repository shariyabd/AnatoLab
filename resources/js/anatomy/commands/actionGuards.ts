/**
 * Runtime shape guards for `ViewerAction` (handover 21).
 *
 * The server validated these actions already (TutorActionValidator); the
 * client checks again because a type annotation on a JSON payload is a hope,
 * not a check. A guard may narrow — clamp a number, drop a bad id from a list
 * — but never widen: nothing that fails here is ever approximated. No `eval`,
 * no dynamic dispatch: one `switch` over the closed set of types.
 */

import { CAMERA_PRESETS, MAX_PITCH } from '../cameraPresets'
import type {
  CameraPreset,
  HighlightTone,
  ViewerAction,
  ViewerActionType,
  ViewerLayer,
} from '../types'

export const VIEWER_ACTION_TYPES: readonly ViewerActionType[] = [
  'focus',
  'highlight',
  'isolate',
  'clear',
  'camera',
  'rotate',
  'layer',
  'visibility',
  'animate',
  'trace',
  'compare',
  'relate',
  'simulate',
]

export const MAX_HIGHLIGHT = 6
export const MIN_TRACE = 2
export const MAX_TRACE = 12

const LAYERS: readonly ViewerLayer[] = ['solid', 'wireframe', 'section']
const TONES: readonly HighlightTone[] = ['primary', 'secondary']
const ID_MAX_LENGTH = 100
const SLUG = /^[a-z0-9][a-z0-9-]{0,99}$/

/** Why an action was not run. Stable strings: tests and analytics key off them. */
export type SkipReason =
  | 'malformed'
  | 'unknown-type'
  | 'unknown-structure'
  | 'unknown-animation'
  | 'hook-unavailable'
  | 'unsupported'
  | 'failed'
  | 'cancelled'

export type GuardResult =
  | { readonly ok: true; readonly action: ViewerAction }
  | { readonly ok: false; readonly reason: SkipReason }

type Bag = Readonly<Record<string, unknown>>

function isBag(value: unknown): value is Bag {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function isId(value: unknown): value is string {
  return typeof value === 'string' && value.length > 0 && value.length <= ID_MAX_LENGTH
}

function idList(value: unknown, max: number): string[] | null {
  if (!Array.isArray(value)) return null
  const ids = value.filter(isId).slice(0, max)
  return ids
}

function finite(value: unknown): number | null {
  return typeof value === 'number' && Number.isFinite(value) ? value : null
}

function isOneOf<T extends string>(value: unknown, allowed: readonly T[]): value is T {
  return typeof value === 'string' && (allowed as readonly string[]).includes(value)
}

const malformed: GuardResult = { ok: false, reason: 'malformed' }

/** Checks one untrusted value against the closed vocabulary. Never throws. */
export function guardAction(value: unknown): GuardResult {
  if (!isBag(value)) return malformed
  const type = value.type
  if (!isOneOf(type, VIEWER_ACTION_TYPES)) return { ok: false, reason: 'unknown-type' }

  switch (type) {
    case 'focus':
    case 'isolate':
    case 'relate':
      return isId(value.structureId)
        ? { ok: true, action: { type, structureId: value.structureId } }
        : malformed
    case 'highlight': {
      const ids = idList(value.structureIds, MAX_HIGHLIGHT)
      if (ids === null || ids.length === 0) return malformed
      const tone: HighlightTone = isOneOf(value.tone, TONES) ? value.tone : 'primary'
      return { ok: true, action: { type, structureIds: ids, tone } }
    }
    case 'clear':
      return { ok: true, action: { type } }
    case 'camera':
      return isOneOf<CameraPreset>(value.preset, CAMERA_PRESETS)
        ? { ok: true, action: { type, preset: value.preset } }
        : malformed
    case 'rotate': {
      const yaw = finite(value.yaw)
      const pitch = finite(value.pitch)
      if (yaw === null || pitch === null) return malformed
      return {
        ok: true,
        action: {
          type,
          yaw: Math.min(180, Math.max(-180, yaw)),
          pitch: Math.min(MAX_PITCH, Math.max(-MAX_PITCH, pitch)),
        },
      }
    }
    case 'layer':
      return isOneOf(value.layer, LAYERS)
        ? { ok: true, action: { type, layer: value.layer } }
        : malformed
    case 'visibility':
      return isId(value.structureId) && typeof value.visible === 'boolean'
        ? { ok: true, action: { type, structureId: value.structureId, visible: value.visible } }
        : malformed
    case 'animate':
      return isId(value.animationId)
        ? { ok: true, action: { type, animationId: value.animationId } }
        : malformed
    case 'trace': {
      const ids = idList(value.structureIds, MAX_TRACE)
      return ids !== null && ids.length >= MIN_TRACE
        ? { ok: true, action: { type, structureIds: ids } }
        : malformed
    }
    case 'compare': {
      const ids = value.structureIds
      return Array.isArray(ids) &&
        ids.length === 2 &&
        isId(ids[0]) &&
        isId(ids[1]) &&
        ids[0] !== ids[1]
        ? { ok: true, action: { type, structureIds: [ids[0], ids[1]] } }
        : malformed
    }
    case 'simulate':
      return typeof value.simulationSlug === 'string' && SLUG.test(value.simulationSlug)
        ? { ok: true, action: { type, simulationSlug: value.simulationSlug } }
        : malformed
  }
}

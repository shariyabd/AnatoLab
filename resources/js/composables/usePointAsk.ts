/**
 * Point-and-Ask (handover 22): the six one-tap questions and the 3D view
 * that travels with them.
 *
 * `buildView` and `nearestPreset` are pure, so the page can read the view at
 * the moment of asking and a test can pin the maths. The chip list reads its
 * wording from `point-ask.json` — the same strings App\Enums\TutorIntent uses.
 *
 * `point_ask` itself is recorded by the server when a request carries an
 * intent: the browser events endpoint does not accept that event type.
 */

import { computed, type ComputedRef } from 'vue'
import { CAMERA_PRESETS, presetAngles } from '@/anatomy/cameraPresets'
import type { CameraPreset, CameraState, ViewState } from '@/anatomy/types'
import { useI18n } from '@/i18n'
import type { PendingQuestion, PointAskView, TutorIntent } from '@/types/tutor'

/** The six PRD questions, in chip order. `free` is the text box. */
export const POINT_ASK_INTENTS = [
  'what_is',
  'function',
  'importance',
  'connections',
  'failure',
  'keep_healthy',
] as const satisfies readonly TutorIntent[]

export type PointAskIntent = (typeof POINT_ASK_INTENTS)[number]

export interface PointAskChip extends PendingQuestion {
  readonly intent: PointAskIntent
  readonly label: string
}

type NamedPreset = Exclude<CameraPreset, 'reset'>

/**
 * The named direction closest to where the camera looks from, or null when
 * the camera state is unknown or degenerate.
 */
export function nearestPreset(camera: CameraState | null): NamedPreset | null {
  if (camera === null) return null

  const dx = camera.position[0] - camera.target[0]
  const dy = camera.position[1] - camera.target[1]
  const dz = camera.position[2] - camera.target[2]
  const length = Math.hypot(dx, dy, dz)

  if (!Number.isFinite(length) || length === 0) return null

  let best: NamedPreset | null = null
  let bestDot = -Infinity

  for (const preset of CAMERA_PRESETS) {
    const angles = presetAngles(preset)
    if (angles === null) continue

    const yaw = (angles.yaw * Math.PI) / 180
    const pitch = (angles.pitch * Math.PI) / 180
    const dot =
      (dx * Math.cos(pitch) * Math.sin(yaw) +
        dy * Math.sin(pitch) +
        dz * Math.cos(pitch) * Math.cos(yaw)) /
      length

    if (dot > bestDot) {
      bestDot = dot
      best = preset as NamedPreset
    }
  }

  return best
}

export interface ViewInput {
  readonly viewState: ViewState | null
  readonly isolated: boolean
  readonly camera: CameraState | null
}

/** The `view` object a tutor request carries. */
export function buildView(input: ViewInput): PointAskView {
  return {
    nearest_preset: nearestPreset(input.camera),
    isolated: input.isolated,
    layer: input.viewState?.layer ?? 'solid',
    cross_section: input.viewState?.section.enabled ?? false,
  }
}

/** The chips, labelled in the reader's language. */
export function usePointAsk(): { chips: ComputedRef<readonly PointAskChip[]> } {
  const { t } = useI18n()

  const chips = computed<readonly PointAskChip[]>(() =>
    POINT_ASK_INTENTS.map((intent) => ({
      intent,
      label: t(`point-ask.intent.${intent}.label`),
      text: t(`point-ask.intent.${intent}.question`),
    })),
  )

  return { chips }
}

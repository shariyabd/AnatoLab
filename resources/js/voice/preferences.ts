/**
 * Voice settings, saved — handover 23.
 *
 * Mirrors App\Http\Resources\Voice\VoicePreferenceResource. Always kept in
 * localStorage, so a guest or a failed request still remembers them on this
 * device; for a signed-in learner they are also saved to
 * /api/v1/voice/preferences and follow them to other devices.
 */

import { jsonHeaders, unwrap } from '@/composables/useTutor'
import { MAX_RATE, MIN_RATE, VOICE_MODES, type VoiceGender, type VoiceMode } from './types'

export const PREFERENCES_ENDPOINT = '/api/v1/voice/preferences'
export const PREFERENCES_KEY = 'anatolab.voice.preferences'

export interface VoicePreferences {
  voiceUri: string | null
  gender: VoiceGender | null
  rate: number
  mode: VoiceMode
  autoRead: boolean
}

export const DEFAULT_PREFERENCES: Readonly<VoicePreferences> = Object.freeze({
  voiceUri: null,
  gender: null,
  rate: 1,
  mode: 'toggle',
  autoRead: false,
})

/** Anything from storage or the network, made safe. */
export function sanitizePreferences(raw: unknown): VoicePreferences {
  const value = (raw !== null && typeof raw === 'object' ? raw : {}) as Record<string, unknown>
  const rate = typeof value.rate === 'number' ? value.rate : Number(value.rate)

  return {
    voiceUri:
      typeof value.voiceUri === 'string' && value.voiceUri !== ''
        ? value.voiceUri.slice(0, 255)
        : null,
    gender:
      value.gender === 'female' || value.gender === 'male' || value.gender === 'any'
        ? value.gender
        : null,
    rate: Number.isFinite(rate) ? Math.min(MAX_RATE, Math.max(MIN_RATE, rate)) : 1,
    mode: VOICE_MODES.includes(value.mode as VoiceMode) ? (value.mode as VoiceMode) : 'toggle',
    autoRead: value.autoRead === true,
  }
}

/** Saved on this device, or null when nothing was. */
export function loadLocalPreferences(): VoicePreferences | null {
  try {
    const stored = window.localStorage.getItem(PREFERENCES_KEY)

    return stored === null ? null : sanitizePreferences(JSON.parse(stored))
  } catch {
    return null
  }
}

export function saveLocalPreferences(preferences: VoicePreferences): void {
  try {
    window.localStorage.setItem(PREFERENCES_KEY, JSON.stringify(preferences))
  } catch {
    // Storage blocked: the settings still apply for this visit.
  }
}

/** The learner's saved settings, or null when they cannot be read. */
export async function fetchPreferences(
  fetchImpl: typeof fetch = fetch,
): Promise<VoicePreferences | null> {
  try {
    const response = await fetchImpl(PREFERENCES_ENDPOINT, {
      credentials: 'same-origin',
      headers: jsonHeaders(false),
    })
    if (!response.ok) return null

    return sanitizePreferences(unwrap(await response.json()))
  } catch {
    return null
  }
}

/** Save on this device, and for a signed-in learner on the server. */
export async function savePreferences(
  preferences: VoicePreferences,
  options: { remote: boolean; fetch?: typeof fetch },
): Promise<boolean> {
  saveLocalPreferences(preferences)
  if (!options.remote) return true

  try {
    const response = await (options.fetch ?? fetch)(PREFERENCES_ENDPOINT, {
      method: 'PUT',
      credentials: 'same-origin',
      headers: jsonHeaders(true),
      body: JSON.stringify(preferences),
    })

    return response.ok
  } catch {
    return false
  }
}

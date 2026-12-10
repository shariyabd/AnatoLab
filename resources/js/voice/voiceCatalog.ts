/**
 * Voice scoring and the curated gender map — handover 23.
 *
 * `pickVoice()` is the handover 18/19 scorer, moved here unchanged so both
 * `useVoice` and `WebSpeechOutput` use it; `useVoice` re-exports it.
 *
 * Gender: the Web Speech API declares none, so a voice's gender is only what
 * this curated name map says. Anything it does not recognise is `unknown`,
 * and the settings hide the male/female filter when no voice on the device is
 * known ("where the platform supports it"). Never guessed from pitch.
 */

import type { VoiceOption } from './types'

const NATURAL = /natural|neural|premium|enhanced|wavenet/i
const PLEASANT = /google|samantha|daniel|karen|serena|moira|aria|jenny|guy|libby|sonia|ava|allison/i
const ROBOTIC =
  /espeak|compact|fred|albert|zarvox|trinoids|bad news|bells|boing|bubbles|cellos|whisper/i

/** Regional tags to prefer, in order, when the exact one is not installed. */
const REGIONAL_PREFERENCE: Record<string, readonly string[]> = {
  en: ['en-gb', 'en-us'],
  bn: ['bn-bd', 'bn-in'],
}

export function primaryOf(lang: string): string {
  return lang.replace('_', '-').toLowerCase().split('-')[0] ?? ''
}

/** The minimum a scorer needs: a SpeechSynthesisVoice or a VoiceOption. */
export interface ScorableVoice {
  readonly name: string
  readonly lang: string
  readonly localService?: boolean
  readonly local?: boolean
  readonly default?: boolean
}

function scoreVoice(voice: ScorableVoice, lang: string): number | null {
  const voiceLang = voice.lang.replace('_', '-').toLowerCase()
  const primary = primaryOf(lang)
  if (primaryOf(voiceLang) !== primary) return null

  const regional = REGIONAL_PREFERENCE[primary] ?? []
  let score = 0
  if (voiceLang === lang.toLowerCase()) score += 4
  else if (regional.includes(voiceLang)) score += 3 - regional.indexOf(voiceLang)
  if (NATURAL.test(voice.name)) score += 6
  if (PLEASANT.test(voice.name)) score += 3
  if (ROBOTIC.test(voice.name)) score -= 8
  if (voice.localService === true || voice.local === true) score += 1
  if (voice.default === true) score += 1

  return score
}

/**
 * The most natural voice on offer for `lang`'s language (English by default),
 * or null when the device has none — then the caller decides whether to let
 * the browser pick. Voice lists differ on every platform.
 */
export function pickVoice<T extends ScorableVoice>(voices: readonly T[], lang = 'en-GB'): T | null {
  let best: T | null = null
  let bestScore = -Infinity

  for (const voice of voices) {
    const score = scoreVoice(voice, lang)
    if (score === null) continue
    if (score > bestScore) {
      best = voice
      bestScore = score
    }
  }

  return best
}

/*
 * Curated names, matched as whole words. `female` is tested before `male`
 * because the one contains the other. Bangla: Microsoft's Nabanita and
 * Tanishaa are female, Pradeep and Bashkar male; Apple's Lekha (bn/hi) female.
 */
const FEMALE =
  /\b(female|woman|samantha|karen|serena|moira|tessa|fiona|victoria|veena|zira|aria|jenny|libby|sonia|hazel|susan|ava|allison|kate|emma|amy|joanna|salli|kimberly|ivy|natasha|catherine|nabanita|tanishaa|lekha|heera|kalpana|swara|neerja|clara|michelle|ana|sara)\b/i
const MALE =
  /\b(male|man|daniel|alex|fred|tom|oliver|guy|ryan|george|david|mark|james|rishi|thomas|arthur|brian|matthew|justin|joey|eric|christopher|roger|steffan|william|prabhat|ravi|hemant|pradeep|bashkar|madhur|aaron|gordon)\b/i

export function genderOf(name: string): VoiceOption['gender'] {
  if (FEMALE.test(name)) return 'female'
  if (MALE.test(name)) return 'male'

  return 'unknown'
}

/** A browser voice as the provider-neutral option the UI lists. */
export function toVoiceOption(voice: SpeechSynthesisVoice): VoiceOption {
  return {
    id: voice.voiceURI || voice.name,
    name: voice.name,
    lang: voice.lang.replace('_', '-'),
    gender: genderOf(voice.name),
    local: voice.localService === true,
  }
}

/** Does any of these voices declare a gender? Drives "where supported". */
export function hasKnownGender(voices: readonly VoiceOption[]): boolean {
  return voices.some((voice) => voice.gender !== 'unknown')
}

/** Voices of `lang`'s language, best first. */
export function voicesFor<T extends ScorableVoice>(voices: readonly T[], lang: string): T[] {
  return voices
    .map((voice) => ({ voice, score: scoreVoice(voice, lang) }))
    .filter((entry): entry is { voice: T; score: number } => entry.score !== null)
    .sort((a, b) => b.score - a.score)
    .map((entry) => entry.voice)
}

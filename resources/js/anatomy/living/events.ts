/**
 * Every i18n key the Living Body emits, with the params each carries — the
 * list the page lane translates (`lang/<locale>/ui/living.json`). Kept as data
 * so a test can assert the model never emits a key that is not here.
 */

import type { LivingEventKey } from './types'

export const LIVING_EVENT_KEYS: Readonly<Record<LivingEventKey, readonly string[]>> = {
  'living.event.scenarioChanged': ['scenario'],
  'living.event.heartbeat.atrialSystole': ['organ', 'bpm'],
  'living.event.heartbeat.ventricularSystole': ['organ', 'bpm'],
  'living.event.heartbeat.diastole': ['organ', 'bpm'],
  'living.event.breath.inhale': ['organ', 'rate'],
  'living.event.breath.exhale': ['organ', 'rate'],
  'living.event.digestion.chewing': ['organ'],
  'living.event.digestion.swallow': ['organ'],
  'living.event.digestion.enteredStomach': ['organ'],
  'living.event.digestion.enteredSmallIntestine': ['organ'],
  'living.event.digestion.absorption': ['organ', 'target', 'glucose'],
  'living.event.digestion.complete': ['organ'],
  'living.event.glucosePeak': ['organ', 'glucose'],
  'living.event.insulinReleased': ['organ', 'target', 'glucose'],
  'living.event.adrenalineReleased': ['organ', 'target', 'level'],
  'living.event.adhReleased': ['organ', 'target', 'level'],
  'living.event.bladder.firstUrge': ['organ', 'volume'],
  'living.event.bladder.strongUrge': ['organ', 'volume'],
  'living.event.bladder.emptied': ['organ', 'volume'],
  'living.event.nerve.swallowReflex': ['organ', 'target'],
  'living.event.nerve.coughReflex': ['organ', 'target'],
  'living.event.nerve.sympathetic': ['organ', 'target'],
  'living.event.nerve.bladderStretch': ['organ', 'target'],
  'living.event.temperature.sweating': ['organ', 'temperature'],
}

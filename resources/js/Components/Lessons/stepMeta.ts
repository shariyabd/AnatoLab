import type { LessonDifficulty, LessonStepType } from '@/types/lessons'

/**
 * Display metadata for lesson steps and difficulties, shared by the step rail,
 * the step card and the library cards. Icon names are Atelier icons
 * (Components/Atelier/iconPaths.ts).
 */
export const STEP_ICONS: Readonly<Record<LessonStepType, string>> = {
  objective: 'target',
  exploration: 'cube',
  explanation: 'book-open',
  activity: 'route',
  knowledge_check: 'help',
  reflection: 'lightbulb',
}

/** i18n keys (lang/<locale>/ui/lessons.json), resolved with `t()` where shown. */
export const DIFFICULTY_KEYS: Readonly<Record<LessonDifficulty, string>> = {
  beginner: 'lessons.difficulty.beginner',
  intermediate: 'lessons.difficulty.intermediate',
  advanced: 'lessons.difficulty.advanced',
}

export const DIFFICULTY_TONES: Readonly<Record<LessonDifficulty, 'success' | 'info' | 'warning'>> =
  {
    beginner: 'success',
    intermediate: 'info',
    advanced: 'warning',
  }

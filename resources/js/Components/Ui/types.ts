/**
 * Shared prop vocabulary for the Ui primitives — handover 18 (C7).
 *
 * Exported through ./index.ts so a page can type its own option lists
 * against the same unions the components accept.
 */

export type UiTone = 'neutral' | 'accent' | 'success' | 'warning' | 'danger' | 'info'

export type UiSize = 'sm' | 'md' | 'lg'

export type UiButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'soft'

export interface UiOption<T extends string | number = string> {
  value: T
  label: string
  disabled?: boolean
  /** An Atelier icon name. Used by UiSegmented; ignored by UiSelect. */
  icon?: string
}

export interface UiTab {
  key: string
  label: string
  icon?: string
  /** A small count or word shown beside the label. */
  badge?: string | number
  disabled?: boolean
}

/** Ink/soft token pair for each tone — the one place tones map to tokens. */
export const TONE_CLASSES: Readonly<Record<UiTone, string>> = {
  neutral: 'bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]',
  accent: 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]',
  success: 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]',
  warning: 'bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)]',
  danger: 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]',
  info: 'bg-[var(--color-info-soft)] text-[var(--color-info-ink)]',
}

/** The ink alone, for strokes and bare text. */
export const TONE_INK: Readonly<Record<UiTone, string>> = {
  neutral: 'var(--color-ink-soft)',
  accent: 'var(--color-accent-strong)',
  success: 'var(--color-success-ink)',
  warning: 'var(--color-warning-ink)',
  danger: 'var(--color-danger-ink)',
  info: 'var(--color-info-ink)',
}

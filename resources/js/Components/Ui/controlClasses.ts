/**
 * The shared look of a text-entry control — handover 18 (C7).
 *
 * The boundary is --color-hairline-strong (3.19:1, SC 1.4.11), never the
 * decorative hairline. Focus draws a soft accent ring as well as the global
 * :focus-visible outline, because a text field is focused by mouse as often as
 * by keyboard and still needs to say so.
 */
export function controlClasses(invalid: boolean): string {
  return [
    'w-full rounded-tile border bg-[var(--color-surface)] text-ui text-[var(--color-ink)]',
    'placeholder:text-[var(--color-ink-muted)]',
    'transition-[border-color,box-shadow] duration-[var(--duration-quick)] ease-[var(--ease-atelier)]',
    'focus:outline-none focus:ring-4 focus:ring-[color-mix(in_srgb,var(--color-accent)_22%,transparent)]',
    'disabled:cursor-not-allowed disabled:bg-[var(--color-surface-sunk)] disabled:opacity-70',
    invalid
      ? 'border-[var(--color-danger-ink)] focus:border-[var(--color-danger-ink)]'
      : 'border-[var(--color-hairline-strong)] hover:border-[var(--color-ink-muted)] focus:border-[var(--color-accent-strong)]',
  ].join(' ')
}

export function describedBy(
  id: string,
  error?: string | null,
  hint?: string | null,
): string | undefined {
  if (error) return `${id}-error`
  if (hint) return `${id}-hint`

  return undefined
}

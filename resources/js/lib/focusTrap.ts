/**
 * Focus containment for overlays — handover 18 (C7).
 *
 * Shared by UiModal, the command palette and the mobile navigation drawer, so
 * the three behave identically for a keyboard user: Tab and Shift+Tab cycle
 * inside the overlay, Escape asks it to close, and focus returns to whatever
 * opened it. Framework-free so it can be unit-tested against plain DOM.
 *
 * Traps stack. A modal opened from inside the drawer owns the keyboard until
 * it closes, then the drawer gets it back — only the top of the stack reacts.
 */

export const FOCUSABLE_SELECTOR = [
  'a[href]',
  'area[href]',
  'button:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  'textarea:not([disabled])',
  'iframe',
  '[tabindex]:not([tabindex="-1"])',
  '[contenteditable="true"]',
].join(',')

export function focusableWithin(root: HTMLElement): HTMLElement[] {
  return [...root.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)].filter(
    (element) => !element.hasAttribute('inert') && element.getAttribute('aria-hidden') !== 'true',
  )
}

export interface FocusTrapOptions {
  /** Focused on activation. Defaults to the first focusable, then the root. */
  initialFocus?: HTMLElement | null
  /** Called on Escape. The trap does not close anything itself. */
  onEscape?: () => void
  /** Return focus to the previously focused element on release. Default true. */
  restoreFocus?: boolean
}

interface ActiveTrap {
  root: HTMLElement
  options: FocusTrapOptions
}

const stack: ActiveTrap[] = []

function onKeydown(event: KeyboardEvent): void {
  const top = stack.at(-1)

  if (top === undefined) return

  if (event.key === 'Escape') {
    if (top.options.onEscape !== undefined) {
      event.preventDefault()
      event.stopPropagation()
      top.options.onEscape()
    }

    return
  }

  if (event.key !== 'Tab') return

  const focusable = focusableWithin(top.root)

  if (focusable.length === 0) {
    event.preventDefault()
    top.root.focus()

    return
  }

  const first = focusable[0] as HTMLElement
  const last = focusable[focusable.length - 1] as HTMLElement
  const active = document.activeElement

  if (event.shiftKey && (active === first || !top.root.contains(active))) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && (active === last || !top.root.contains(active))) {
    event.preventDefault()
    first.focus()
  }
}

/** Activate a trap on `root`. Returns the release function. */
export function trapFocus(root: HTMLElement, options: FocusTrapOptions = {}): () => void {
  const previous = document.activeElement instanceof HTMLElement ? document.activeElement : null
  const entry: ActiveTrap = { root, options }

  if (stack.length === 0) {
    document.addEventListener('keydown', onKeydown, true)
  }

  stack.push(entry)

  if (!root.hasAttribute('tabindex')) root.setAttribute('tabindex', '-1')

  const target = options.initialFocus ?? focusableWithin(root)[0] ?? root
  target.focus({ preventScroll: true })

  let released = false

  return () => {
    if (released) return
    released = true

    const index = stack.indexOf(entry)
    if (index !== -1) stack.splice(index, 1)

    if (stack.length === 0) {
      document.removeEventListener('keydown', onKeydown, true)
    }

    if (options.restoreFocus !== false && previous !== null && previous.isConnected) {
      previous.focus({ preventScroll: true })
    }
  }
}

let scrollLocks = 0
let previousOverflow = ''

/**
 * Stop the page scrolling behind an overlay. Counted, so two overlays open at
 * once do not unlock the page when the first one closes.
 */
export function lockScroll(): () => void {
  if (scrollLocks === 0) {
    previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
  }

  scrollLocks++
  let released = false

  return () => {
    if (released) return
    released = true
    scrollLocks--

    if (scrollLocks === 0) {
      document.body.style.overflow = previousOverflow
    }
  }
}

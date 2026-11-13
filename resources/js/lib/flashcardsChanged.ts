/**
 * A same-page signal that the student's flashcard deck changed — a card was
 * added or graded — so the header's due badge can re-read its count without
 * waiting for the next navigation. Flashcard writes happen over fetch, not
 * Inertia, so no page prop would carry the change.
 */
export const FLASHCARDS_CHANGED = 'anatolab:flashcards-changed'

export function notifyFlashcardsChanged(): void {
  if (typeof window === 'undefined') return
  window.dispatchEvent(new Event(FLASHCARDS_CHANGED))
}

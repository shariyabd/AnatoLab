import type { SpeechInputEvent } from './types'

type Listener = (payload: unknown) => void

/** A tiny event hub shared by the speech input providers. */
export class InputEmitter {
  private readonly listeners = new Map<SpeechInputEvent, Set<Listener>>()

  on(event: SpeechInputEvent, fn: Listener): () => void {
    let set = this.listeners.get(event)
    if (set === undefined) {
      set = new Set()
      this.listeners.set(event, set)
    }
    set.add(fn)

    return () => {
      set.delete(fn)
    }
  }

  emit(event: SpeechInputEvent, payload?: unknown): void {
    for (const fn of [...(this.listeners.get(event) ?? [])]) fn(payload)
  }
}

/**
 * Typed event emitter for the Living Body — same guarantees as the atlas and
 * organ-viewer emitters (a Set per event, idempotent unsubscribe, handlers
 * copied before iteration), keyed on `LivingEventMap`, so neither of those
 * frozen contracts has to widen.
 */

import type { LivingEventMap, LivingEventName, Unsubscribe } from './types'

type Handler<E extends LivingEventName> = (payload: LivingEventMap[E]) => void

export class LivingEmitter {
  readonly #handlers = new Map<LivingEventName, Set<Handler<never>>>()

  on<E extends LivingEventName>(event: E, handler: Handler<E>): Unsubscribe {
    let set = this.#handlers.get(event)
    if (set === undefined) {
      set = new Set()
      this.#handlers.set(event, set)
    }
    set.add(handler as Handler<never>)

    let attached = true
    return () => {
      if (!attached) return
      attached = false
      this.#handlers.get(event)?.delete(handler as Handler<never>)
    }
  }

  emit<E extends LivingEventName>(event: E, payload: LivingEventMap[E]): void {
    const set = this.#handlers.get(event)
    if (set === undefined) return
    for (const handler of [...set]) {
      ;(handler as Handler<E>)(payload)
    }
  }

  countFor(event: LivingEventName): number {
    return this.#handlers.get(event)?.size ?? 0
  }

  clear(): void {
    this.#handlers.clear()
  }
}

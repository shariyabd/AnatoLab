/**
 * Typed event emitter for the Body Atlas.
 *
 * Same shape and guarantees as `../emitter.ts` — a Set per event, idempotent
 * unsubscribe, handlers copied before iteration — but keyed on
 * `AtlasEventMap`. The organ viewer's emitter is typed against its own frozen
 * event map, and widening that map to carry atlas events would change a
 * contract other lanes code against (handover 18 §2.8).
 */

import type { AtlasEventMap, AtlasEventName, Unsubscribe } from './types'

type Handler<E extends AtlasEventName> = (payload: AtlasEventMap[E]) => void

export class AtlasEmitter {
  readonly #handlers = new Map<AtlasEventName, Set<Handler<never>>>()

  on<E extends AtlasEventName>(event: E, handler: Handler<E>): Unsubscribe {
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

  emit<E extends AtlasEventName>(event: E, payload: AtlasEventMap[E]): void {
    const set = this.#handlers.get(event)
    if (set === undefined) return
    for (const handler of [...set]) {
      ;(handler as Handler<E>)(payload)
    }
  }

  countFor(event: AtlasEventName): number {
    return this.#handlers.get(event)?.size ?? 0
  }

  clear(): void {
    this.#handlers.clear()
  }
}

/**
 * The hands-free conversation loop — handover 23, phase 5.
 *
 *   idle → listening → sending → speaking → listening → …
 *
 * Framework-free and provider-free: everything it does goes through `deps`,
 * so it runs the same over browser or server speech and is tested with
 * fakes. While a reply is read aloud it keeps listening, and speech that is
 * not the reply's own echo stops the reply (barge-in). It stops itself after
 * two silent turns in a row or five minutes, and on `stop()` releases the
 * microphone and the speaker at once.
 */

export type LoopState = 'idle' | 'listening' | 'sending' | 'speaking'
export type LoopStopReason = 'user' | 'silence' | 'timeout'

export interface ListenTurnHandlers {
  onFinal(text: string): void
  onEnd(heard: boolean): void
  onInterim(text: string): void
  /** True while a reply is playing: listen without silencing it. */
  keepSpeaking: boolean
}

export interface ConversationLoopDeps {
  listen(handlers: ListenTurnHandlers): void
  cancelListening(): void
  /** Ask the tutor; resolves the reply's plain text, or null when there is none. */
  send(text: string): Promise<string | null>
  /** Read a reply aloud; resolves when it ends or is stopped. */
  speak(text: string): Promise<boolean>
  stopSpeaking(): void
  onState?(state: LoopState): void
  onStop?(reason: LoopStopReason): void
  setTimer?(fn: () => void, ms: number): unknown
  clearTimer?(handle: unknown): void
}

export interface ConversationLoopOptions {
  maxSilentTurns?: number
  maxDurationMs?: number
  minChars?: number
}

export const MAX_SILENT_TURNS = 2
export const MAX_DURATION_MS = 5 * 60 * 1000
export const MIN_CHARS = 3

function normalise(text: string): string {
  return text
    .toLowerCase()
    .replace(/[^\p{L}\p{N}\s]/gu, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

/** Is `heard` just the reply being picked up by the microphone? */
export function isEcho(heard: string, spoken: string | null): boolean {
  if (spoken === null) return false
  const said = normalise(heard)

  return said === '' || normalise(spoken).includes(said)
}

export class ConversationLoop {
  private current: LoopState = 'idle'
  private epoch = 0
  private silentTurns = 0
  private spoken: string | null = null
  private heard: string | null = null
  private timer: unknown = null
  private turn = 0
  private readonly maxSilentTurns: number
  private readonly maxDurationMs: number
  private readonly minChars: number

  constructor(
    private readonly deps: ConversationLoopDeps,
    options: ConversationLoopOptions = {},
  ) {
    this.maxSilentTurns = options.maxSilentTurns ?? MAX_SILENT_TURNS
    this.maxDurationMs = options.maxDurationMs ?? MAX_DURATION_MS
    this.minChars = options.minChars ?? MIN_CHARS
  }

  get state(): LoopState {
    return this.current
  }

  get active(): boolean {
    return this.current !== 'idle'
  }

  /** Must be called from a user gesture: it opens the microphone. */
  start(): void {
    if (this.active) return
    this.epoch += 1
    this.silentTurns = 0
    this.spoken = null
    const setTimer = this.deps.setTimer ?? ((fn: () => void, ms: number) => setTimeout(fn, ms))
    this.timer = setTimer(() => this.stop('timeout'), this.maxDurationMs)
    this.setState('listening')
    this.listenTurn(false)
  }

  stop(reason: LoopStopReason = 'user'): void {
    if (!this.active) return
    this.epoch += 1
    this.clearTimer()
    this.spoken = null
    this.heard = null
    this.setState('idle')
    this.deps.cancelListening()
    this.deps.stopSpeaking()
    this.deps.onStop?.(reason)
  }

  private clearTimer(): void {
    if (this.timer === null) return
    const clearTimer =
      this.deps.clearTimer ??
      ((handle: unknown) => clearTimeout(handle as ReturnType<typeof setTimeout>))
    clearTimer(this.timer)
    this.timer = null
  }

  private setState(next: LoopState): void {
    if (next === this.current) return
    this.current = next
    this.deps.onState?.(next)
  }

  private usable(text: string): boolean {
    return text.trim().length >= this.minChars
  }

  private listenTurn(keepSpeaking: boolean): void {
    const epoch = this.epoch
    this.heard = null

    this.deps.listen({
      keepSpeaking,
      onInterim: (text) => {
        if (epoch !== this.epoch || this.current !== 'speaking') return
        if (this.usable(text) && !isEcho(text, this.spoken)) this.bargeIn()
      },
      onFinal: (text) => {
        if (epoch !== this.epoch) return
        this.heard = text
      },
      onEnd: () => {
        if (epoch !== this.epoch) return
        const text = (this.heard ?? '').trim()
        this.heard = null
        this.afterTurn(text)
      },
    })
  }

  private afterTurn(text: string): void {
    if (this.current === 'speaking') {
      if (this.usable(text) && !isEcho(text, this.spoken)) {
        this.bargeIn()
        void this.converse(text)
        return
      }
      // Only the reply itself, or nothing: keep listening while it plays.
      this.listenTurn(true)
      return
    }

    if (this.current !== 'listening') return

    if (this.usable(text)) {
      void this.converse(text)
      return
    }

    this.silentTurns += 1
    if (this.silentTurns >= this.maxSilentTurns) {
      this.stop('silence')
      return
    }
    this.listenTurn(false)
  }

  /** The learner spoke over the reply: stop it and listen to them. */
  private bargeIn(): void {
    this.spoken = null
    this.deps.stopSpeaking()
    this.setState('listening')
  }

  private async converse(text: string): Promise<void> {
    const epoch = this.epoch
    const turn = ++this.turn
    this.silentTurns = 0
    this.setState('sending')

    let reply: string | null = null
    try {
      reply = await this.deps.send(text)
    } catch {
      reply = null
    }
    if (epoch !== this.epoch || turn !== this.turn) return

    if (reply === null || reply.trim() === '') {
      this.setState('listening')
      this.listenTurn(false)
      return
    }

    this.spoken = reply
    this.setState('speaking')
    const speaking = this.deps.speak(reply)
    this.listenTurn(true)
    await speaking.catch(() => false)
    // A barge-in may already have started the next turn.
    if (epoch !== this.epoch || turn !== this.turn) return
    if (this.current === 'speaking') {
      this.spoken = null
      this.setState('listening')
    }
  }
}

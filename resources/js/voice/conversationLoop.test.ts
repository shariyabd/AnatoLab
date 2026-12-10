import { describe, expect, it, vi } from 'vitest'
import {
  ConversationLoop,
  isEcho,
  type ConversationLoopDeps,
  type ListenTurnHandlers,
  type LoopState,
} from './conversationLoop'

async function settle(): Promise<void> {
  for (let i = 0; i < 6; i += 1) await Promise.resolve()
}

function harness(replies: Array<string | null> = ['The left ventricle pumps blood.']) {
  const turns: ListenTurnHandlers[] = []
  const states: LoopState[] = []
  const stops: string[] = []
  let finishSpeaking: (() => void) | null = null
  let timeout: (() => void) | null = null

  const deps = {
    listen: vi.fn((handlers: ListenTurnHandlers) => turns.push(handlers)),
    cancelListening: vi.fn(),
    send: vi.fn(async () => replies.shift() ?? null),
    speak: vi.fn(
      () =>
        new Promise<boolean>((resolve) => {
          finishSpeaking = () => resolve(true)
        }),
    ),
    stopSpeaking: vi.fn(() => finishSpeaking?.()),
    onState: (state: LoopState) => states.push(state),
    onStop: (reason: string) => stops.push(reason),
    setTimer: vi.fn((fn: () => void) => {
      timeout = fn
      return 1
    }),
    clearTimer: vi.fn(),
  } satisfies ConversationLoopDeps

  const loop = new ConversationLoop(deps)
  const turn = (): ListenTurnHandlers => {
    const last = turns[turns.length - 1]
    if (last === undefined) throw new Error('not listening')
    return last
  }
  const say = (text: string): void => {
    turn().onFinal(text)
    turn().onEnd(true)
  }
  const silence = (): void => turn().onEnd(false)

  return {
    loop,
    deps,
    turns,
    states,
    stops,
    say,
    silence,
    turn,
    finishSpeaking: () => finishSpeaking?.(),
    fireTimeout: () => timeout?.(),
  }
}

describe('ConversationLoop', () => {
  it('cycles listening → sending → speaking → listening', async () => {
    const h = harness()

    h.loop.start()
    expect(h.loop.state).toBe('listening')
    expect(h.turns).toHaveLength(1)
    expect(h.turns[0]?.keepSpeaking).toBe(false)

    h.say('What is this?')
    expect(h.loop.state).toBe('sending')
    expect(h.deps.send).toHaveBeenCalledWith('What is this?')

    await settle()
    expect(h.loop.state).toBe('speaking')
    expect(h.deps.speak).toHaveBeenCalledWith('The left ventricle pumps blood.')
    // Listening carries on under the reply, without silencing it.
    expect(h.turns[1]?.keepSpeaking).toBe(true)

    h.finishSpeaking()
    await settle()
    expect(h.loop.state).toBe('listening')
    expect(h.states).toEqual(['listening', 'sending', 'speaking', 'listening'])
  })

  it('stops the reply when the learner speaks over it (barge-in)', async () => {
    const h = harness(['The left ventricle pumps blood to the body.', 'Because it feeds the body.'])
    h.loop.start()
    h.say('What is this?')
    await settle()
    expect(h.loop.state).toBe('speaking')

    h.turn().onInterim('why is it')
    expect(h.deps.stopSpeaking).toHaveBeenCalled()
    expect(h.loop.state).toBe('listening')

    h.say('Why is it important?')
    expect(h.deps.send).toHaveBeenLastCalledWith('Why is it important?')
  })

  it('ignores the reply echoing back through the microphone', async () => {
    const h = harness()
    h.loop.start()
    h.say('What is this?')
    await settle()

    h.turn().onInterim('the left ventricle')
    expect(h.deps.stopSpeaking).not.toHaveBeenCalled()
    expect(h.loop.state).toBe('speaking')

    // A turn that heard only the echo keeps listening while the reply plays.
    h.say('pumps blood')
    expect(h.deps.send).toHaveBeenCalledTimes(1)
    expect(h.turns.at(-1)?.keepSpeaking).toBe(true)
  })

  it('stops itself after two silent turns in a row', () => {
    const h = harness()
    h.loop.start()

    h.silence()
    expect(h.loop.state).toBe('listening')
    h.say('um')
    expect(h.loop.active).toBe(false)
    expect(h.stops).toEqual(['silence'])
    expect(h.deps.cancelListening).toHaveBeenCalled()
  })

  it('resets the silence count after a real question', async () => {
    const h = harness(['One.', 'Two.'])
    h.loop.start()
    h.silence()
    h.say('What is this?')
    await settle()
    h.finishSpeaking()
    await settle()
    h.silence()

    expect(h.loop.active).toBe(true)
  })

  it('stops after five minutes', () => {
    const h = harness()
    h.loop.start()
    expect(h.deps.setTimer).toHaveBeenCalledWith(expect.any(Function), 300000)

    h.fireTimeout()

    expect(h.loop.active).toBe(false)
    expect(h.stops).toEqual(['timeout'])
  })

  it('stop releases the microphone and the speaker, and ignores late replies', async () => {
    const h = harness()
    h.loop.start()
    h.say('What is this?')
    h.loop.stop()
    await settle()

    expect(h.deps.cancelListening).toHaveBeenCalled()
    expect(h.deps.stopSpeaking).toHaveBeenCalled()
    expect(h.deps.speak).not.toHaveBeenCalled()
    expect(h.loop.state).toBe('idle')
    expect(h.stops).toEqual(['user'])
  })

  it('listens again when the tutor gives no reply', async () => {
    const h = harness([null])
    h.loop.start()
    h.say('What is this?')
    await settle()

    expect(h.loop.state).toBe('listening')
    expect(h.turns).toHaveLength(2)
  })
})

describe('isEcho', () => {
  it('matches heard text contained in the reply, ignoring case and punctuation', () => {
    expect(isEcho('the Left ventricle', 'The left ventricle pumps blood.')).toBe(true)
    expect(isEcho('why is it important', 'The left ventricle pumps blood.')).toBe(false)
    expect(isEcho('anything', null)).toBe(false)
  })
})

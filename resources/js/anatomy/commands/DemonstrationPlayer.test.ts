import { afterEach, describe, expect, it, vi } from 'vitest'
import { DemonstrationPlayer } from './DemonstrationPlayer'
import PLAYER_SOURCE from './DemonstrationPlayer.ts?raw'
import TYPES_SOURCE from './demonstration.ts?raw'
import type {
  DemonstrationExecutor,
  DemonstrationNarrator,
  DemonstrationScript,
  DemonstrationState,
} from './demonstration'
import type { CameraState, RunReport } from '../types'

/**
 * Handover 30 phase 4: the framework-free player, driven by a fake executor
 * (records action batches) and a fake narrator (promises the test resolves).
 */

const OK: RunReport = { executed: 1, skipped: [], cancelled: false }

class FakeExecutor implements DemonstrationExecutor {
  readonly batches: unknown[][] = []
  cancels = 0
  report: RunReport = OK

  run(actions: readonly unknown[]): Promise<RunReport> {
    this.batches.push([...actions])
    return Promise.resolve(this.report)
  }

  cancel(): void {
    this.cancels += 1
  }
}

class FakeNarrator implements DemonstrationNarrator {
  readonly said: string[] = []
  readonly log: string[] = []
  #pending: (() => void)[] = []

  say(text: string, signal: AbortSignal): Promise<void> {
    this.said.push(text)
    this.log.push(`say:${text}`)
    return new Promise((resolve) => {
      this.#pending.push(resolve)
      signal.addEventListener('abort', () => resolve())
    })
  }

  /** Finishes the oldest narration still speaking. */
  finish(): void {
    this.#pending.shift()?.()
  }

  pause(): void {
    this.log.push('pause')
  }

  resume(): void {
    this.log.push('resume')
  }

  stop(): void {
    this.log.push('stop')
    for (const resolve of this.#pending.splice(0)) resolve()
  }
}

const SCRIPT: DemonstrationScript = {
  title: 'Fixture',
  pathwaySlug: 'fixture',
  steps: [
    { kind: 'explain', text: 'Intro' },
    {
      kind: 'action',
      text: 'Left ventricle',
      actions: [
        { type: 'clear' },
        { type: 'highlight', structureIds: ['lv'], tone: 'primary' },
        { type: 'focus', structureId: 'lv' },
      ],
    },
    { kind: 'pause', text: 'Think about it' },
    { kind: 'predict', text: 'Where next?', predictionSlug: 'lv-next' },
    {
      kind: 'action',
      text: 'Aorta',
      actions: [{ type: 'clear' }, { type: 'focus', structureId: 'ao' }],
    },
  ],
}

function setup(script: DemonstrationScript = SCRIPT, camera?: { saved: CameraState }) {
  const executor = new FakeExecutor()
  const narrator = new FakeNarrator()
  const restored: CameraState[] = []
  const player = new DemonstrationPlayer(script, {
    executor,
    narrator,
    ...(camera === undefined
      ? {}
      : {
          camera: {
            get: () => camera.saved,
            set: (state: CameraState) => {
              restored.push(state)
              return Promise.resolve()
            },
          },
        }),
  })
  const states: DemonstrationState[] = []
  const steps: number[] = []
  player.on('state', ({ state }) => states.push(state))
  player.on('step', ({ index }) => steps.push(index))

  return { player, executor, narrator, states, steps, restored }
}

const flush = () => new Promise<void>((resolve) => setTimeout(resolve, 0))

afterEach(() => {
  vi.restoreAllMocks()
})

describe('DemonstrationPlayer', () => {
  it('plays in order, waits at pause and predict, and ends with stepsSeen', async () => {
    const { player, executor, narrator, steps } = setup()
    const waiting: unknown[] = []
    const ended: unknown[] = []
    player.on('waiting', (event) => waiting.push(event))
    player.on('ended', (event) => ended.push(event))

    player.play()
    expect(player.state).toBe('playing')
    expect(steps).toEqual([0])

    narrator.finish() // Intro
    await flush()
    expect(steps).toEqual([0, 1])
    expect(executor.batches).toHaveLength(1)

    narrator.finish() // Left ventricle: actions already done, narration ends the step
    await flush()
    expect(steps).toEqual([0, 1, 2])

    narrator.finish() // pause step's text
    await flush()
    expect(player.state).toBe('waiting')
    expect(waiting).toEqual([{ index: 2, kind: 'pause' }])
    expect(steps).toEqual([0, 1, 2])

    player.continue()
    await flush()
    expect(steps).toEqual([0, 1, 2, 3])
    narrator.finish()
    await flush()
    expect(player.state).toBe('waiting')
    expect(waiting).toEqual([
      { index: 2, kind: 'pause' },
      { index: 3, kind: 'predict', predictionSlug: 'lv-next' },
    ])

    player.continue()
    await flush()
    narrator.finish()
    await flush()

    expect(player.state).toBe('ended')
    expect(ended).toEqual([{ stepsSeen: 5 }])
    expect(narrator.said).toEqual([
      'Intro',
      'Left ventricle',
      'Think about it',
      'Where next?',
      'Aorta',
    ])
  })

  it('runs an action step and its narration concurrently', async () => {
    const { player, executor, narrator } = setup()
    player.goTo(1)
    await flush()

    // Actions ran while the narration is still speaking.
    expect(executor.batches.at(-1)).toEqual(SCRIPT.steps[1]!.actions)
    expect(narrator.said.at(-1)).toBe('Left ventricle')
    expect(player.index).toBe(1)
  })

  it('pauses advancement during narration and resumes', async () => {
    const { player, narrator, steps } = setup()
    player.goTo(1)
    await flush()

    player.pause()
    expect(player.state).toBe('paused')
    expect(narrator.log).toContain('pause')

    narrator.finish()
    await flush()
    expect(steps.at(-1)).toBe(1) // finished, but did not advance

    player.resume()
    await flush()
    expect(narrator.log).toContain('resume')
    expect(player.state).toBe('playing')
    expect(steps.at(-1)).toBe(2)
  })

  it('re-runs the previous action step silently before an explain step', async () => {
    const script: DemonstrationScript = {
      title: 'Fixture',
      steps: [
        {
          kind: 'action',
          text: 'One',
          actions: [{ type: 'clear' }, { type: 'focus', structureId: 'a' }],
        },
        {
          kind: 'action',
          text: 'Two',
          actions: [{ type: 'clear' }, { type: 'focus', structureId: 'b' }],
        },
        { kind: 'explain', text: 'Beyond the heart' },
        {
          kind: 'action',
          text: 'Three',
          actions: [{ type: 'clear' }, { type: 'focus', structureId: 'c' }],
        },
      ],
    }
    const { player, executor, narrator } = setup(script)
    player.goTo(3)
    await flush()
    const before = executor.batches.length
    const said = narrator.said.length

    player.previous()
    await flush()

    expect(player.index).toBe(2)
    // The batch for step "Two" ran again, with no narration of its text.
    expect(executor.batches.slice(before)).toEqual([script.steps[1]!.actions])
    expect(narrator.said.slice(said)).toEqual(['Beyond the heart'])
    expect(executor.cancels).toBeGreaterThan(0)
    expect(narrator.log).toContain('stop')
  })

  it('restarts the first step on previous() at index 0, and clamps next() at the end', async () => {
    const { player, steps } = setup()
    player.play()
    await flush()
    player.previous()
    await flush()
    expect(steps).toEqual([0, 0])

    player.goTo(4)
    await flush()
    player.next()
    await flush()
    expect(player.index).toBe(4)
  })

  it('exits: cancels, stops, clears, and restores the camera captured at play()', async () => {
    const saved: CameraState = { position: [0, 0, 5], target: [0, 0, 0], zoom: 1 }
    const { player, executor, narrator, restored } = setup(SCRIPT, { saved })

    player.play()
    await flush()
    const cancels = executor.cancels
    await player.exit()

    expect(executor.cancels).toBe(cancels + 1)
    expect(narrator.log).toContain('stop')
    expect(executor.batches.at(-1)).toEqual([{ type: 'clear' }])
    expect(restored).toEqual([saved])
    expect(player.state).toBe('idle')

    // A stale narration resolving later does not move the player.
    narrator.finish()
    await flush()
    expect(player.state).toBe('idle')
  })

  it('reports skipped actions and carries on', async () => {
    const { player, executor, narrator } = setup()
    executor.report = {
      executed: 1,
      skipped: [{ index: 1, reason: 'unknown-structure' }],
      cancelled: false,
    }
    const skipped: unknown[] = []
    player.on('skipped', (event) => skipped.push(event))

    player.goTo(1)
    await flush()
    narrator.finish()
    await flush()

    expect(skipped).toEqual([{ index: 1, report: executor.report }])
    expect(player.index).toBe(2)
  })

  it('never uses animation frames or intervals', async () => {
    const raf = vi.fn()
    vi.stubGlobal('requestAnimationFrame', raf)
    const interval = vi.spyOn(globalThis, 'setInterval')
    const { player, narrator } = setup()

    player.play()
    for (let i = 0; i < 6; i++) {
      narrator.finish()
      await flush()
      player.continue()
      await flush()
    }

    expect(player.state).toBe('ended')
    expect(raf).not.toHaveBeenCalled()
    expect(interval).not.toHaveBeenCalled()
    vi.unstubAllGlobals()
  })

  it('stops listening after dispose', async () => {
    const { player, narrator, steps } = setup()
    player.play()
    player.dispose()
    narrator.finish()
    await flush()
    expect(steps).toEqual([0])
    player.play()
    expect(steps).toEqual([0])
  })

  it('stays framework-free', () => {
    for (const source of [PLAYER_SOURCE, TYPES_SOURCE]) {
      // Spelled in pieces so /boundary-audit's own grep does not flag this test.
      const forbidden = [
        "from 'v" + "ue'",
        '@inertia' + 'js',
        'axi' + 'os',
        'fetch' + '(',
        'speechSynthesis',
      ]
      for (const word of forbidden) expect(source).not.toContain(word)
      const imports = [...source.matchAll(/from ['"]([^'"]+)['"]/g)].map((match) => match[1])
      for (const path of imports) expect(['../types', './demonstration']).toContain(path)
    }
  })
})

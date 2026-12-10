import { describe, expect, it, vi } from 'vitest'
import { levelMeterSupported, rmsLevel, startLevelMeter } from './levelMeter'
import { fakeAudioContext, fakeStream } from './testing'

describe('rmsLevel', () => {
  it('is the root mean square, clamped to 0..1', () => {
    expect(rmsLevel([])).toBe(0)
    expect(rmsLevel([0, 0, 0])).toBe(0)
    expect(rmsLevel([0.5, -0.5])).toBeCloseTo(0.5)
    expect(rmsLevel([3, -3])).toBe(1)
  })
})

describe('startLevelMeter', () => {
  it('resolves null where WebAudio or the microphone is missing', async () => {
    expect(levelMeterSupported({})).toBe(false)
    await expect(
      startLevelMeter({
        onLevel: vi.fn(),
        env: { AudioContext: undefined, mediaDevices: undefined },
      }),
    ).resolves.toBeNull()
  })

  it('resolves null when permission is refused', async () => {
    const { Ctx } = fakeAudioContext()
    const meter = await startLevelMeter({
      onLevel: vi.fn(),
      env: {
        AudioContext: Ctx,
        mediaDevices: { getUserMedia: vi.fn(async () => Promise.reject(new Error('denied'))) },
      },
    })

    expect(meter).toBeNull()
  })

  it('reports levels each frame and releases the microphone track on stop', async () => {
    const { track, stream } = fakeStream()
    const { Ctx, close } = fakeAudioContext(0.5)
    const frames: Array<() => void> = []
    const onLevel = vi.fn()

    const meter = await startLevelMeter({
      onLevel,
      env: {
        AudioContext: Ctx,
        mediaDevices: { getUserMedia: vi.fn(async () => stream) },
        requestFrame: (callback) => frames.push(callback),
        cancelFrame: vi.fn(),
      },
    })

    expect(onLevel).toHaveBeenLastCalledWith(0.5)
    frames.shift()?.()
    expect(onLevel).toHaveBeenCalledTimes(2)

    meter?.stop()

    expect(track.stop).toHaveBeenCalledTimes(1)
    expect(close).toHaveBeenCalled()
    expect(onLevel).toHaveBeenLastCalledWith(0)
    // Stop is idempotent.
    meter?.stop()
    expect(track.stop).toHaveBeenCalledTimes(1)
  })

  it('leaves a stream it was given running', async () => {
    const { track, stream } = fakeStream()
    const { Ctx } = fakeAudioContext()

    const meter = await startLevelMeter({
      onLevel: vi.fn(),
      stream,
      env: { AudioContext: Ctx, requestFrame: () => 1 },
    })
    meter?.stop()

    expect(track.stop).not.toHaveBeenCalled()
  })
})

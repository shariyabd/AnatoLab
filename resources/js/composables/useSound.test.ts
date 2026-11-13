import { beforeEach, describe, expect, it, vi } from 'vitest'

/*
 | useSound is a thin bridge; what matters is that every caller shares one
 | muted state and that toggling goes through the engine. The engine itself is
 | covered by resources/js/lib/sound.test.ts.
 */
function memoryStorage(): Storage {
  const data = new Map<string, string>()

  return {
    getItem: (key: string) => data.get(key) ?? null,
    setItem: (key: string, value: string) => void data.set(key, value),
    removeItem: (key: string) => void data.delete(key),
    clear: () => data.clear(),
    key: () => null,
    get length() {
      return data.size
    },
  }
}

describe('useSound', () => {
  beforeEach(() => {
    vi.resetModules()
    // The runtime's own localStorage can throw without a backing file; the
    // engine survives that (sound.test.ts), but this test wants to read back.
    Object.defineProperty(window, 'localStorage', { value: memoryStorage(), configurable: true })
  })

  it('shares one muted ref across callers and toggles it through the engine', async () => {
    const { useSound } = await import('./useSound')
    const first = useSound()
    const second = useSound()
    const before = first.muted.value

    first.toggleMute()

    expect(first.muted.value).toBe(!before)
    expect(second.muted.value).toBe(!before)
    expect(window.localStorage.getItem('anatolab:sound-muted')).toBe(before ? '0' : '1')
  })

  it('forwards play to the shared engine', async () => {
    const sound = await import('@/lib/sound')
    const spy = vi.spyOn(sound.soundEngine(), 'playCue')
    const { useSound } = await import('./useSound')

    useSound().play('correct')

    expect(spy).toHaveBeenCalledWith('correct')
  })
})

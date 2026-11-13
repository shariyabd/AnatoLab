import { readonly, ref, type Ref } from 'vue'
import { soundEngine, type SoundCue } from '@/lib/sound'

/**
 * The Vue bridge to resources/js/lib/sound.ts — handover 18 (C7).
 *
 * `muted` is one module-level ref shared by every caller, kept in step by the
 * engine's own listener, so the header toggle and any page that reads it can
 * never disagree. No lifecycle hooks: the subscription lives as long as the
 * app, which is exactly as long as the engine does.
 */
let mutedRef: Ref<boolean> | null = null

function sharedMuted(): Ref<boolean> {
  if (mutedRef === null) {
    const engine = soundEngine()
    const state = ref(engine.isMuted())
    engine.onMutedChange((value) => {
      state.value = value
    })
    mutedRef = state
  }

  return mutedRef
}

export function useSound(): {
  play: (cue: SoundCue) => void
  muted: Readonly<Ref<boolean>>
  toggleMute: () => void
  setMuted: (muted: boolean) => void
} {
  const muted = sharedMuted()
  const engine = soundEngine()

  return {
    play: (cue) => engine.playCue(cue),
    muted: readonly(muted),
    toggleMute: () => engine.setMuted(!engine.isMuted()),
    setMuted: (value) => engine.setMuted(value),
  }
}

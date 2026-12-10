/**
 * Which speech providers to use — handover 23.
 *
 * `voiceProvider` is the Inertia prop VoiceServiceProvider shares. `browser`
 * (the default) and `null` (offline) both mean the browser's own Web Speech:
 * nothing is recorded or uploaded. Any other value names a server adapter;
 * then the server records and speaks, with the browser as the fallback voice.
 */

import { ServerSpeechInput } from './ServerSpeechInput'
import { ServerSpeechOutput } from './ServerSpeechOutput'
import { WebSpeechInput } from './WebSpeechInput'
import { WebSpeechOutput } from './WebSpeechOutput'
import type { SpeechInputProvider, SpeechOutputProvider } from './types'

export function usesServerSpeech(provider: unknown): boolean {
  return (
    typeof provider === 'string' && provider !== '' && provider !== 'browser' && provider !== 'null'
  )
}

export function speechProvidersFor(provider: unknown): {
  input: SpeechInputProvider
  output: SpeechOutputProvider
} {
  const browserOutput = new WebSpeechOutput()
  if (!usesServerSpeech(provider)) return { input: new WebSpeechInput(), output: browserOutput }

  const serverInput = new ServerSpeechInput()

  return {
    input: serverInput.supported ? serverInput : new WebSpeechInput(),
    output: new ServerSpeechOutput({ fallback: browserOutput }),
  }
}

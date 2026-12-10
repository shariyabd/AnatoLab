import { describe, expect, it } from 'vitest'
import { genderOf, hasKnownGender, pickVoice, toVoiceOption, voicesFor } from './voiceCatalog'
import { fakeVoice } from './testing'

describe('voiceCatalog', () => {
  it('knows curated genders and leaves the rest unknown', () => {
    expect(genderOf('Google UK English Female')).toBe('female')
    expect(genderOf('Google UK English Male')).toBe('male')
    expect(genderOf('Microsoft Nabanita Online (Natural) - Bangla (Bangladesh)')).toBe('female')
    expect(genderOf('Microsoft Pradeep Online (Natural) - Bangla (Bangladesh)')).toBe('male')
    expect(genderOf('Google বাংলা')).toBe('unknown')
  })

  it('reports whether any voice has a known gender', () => {
    const unknown = [toVoiceOption(fakeVoice('Google বাংলা', 'bn-BD'))]
    expect(hasKnownGender(unknown)).toBe(false)
    expect(hasKnownGender([...unknown, toVoiceOption(fakeVoice('Samantha', 'en-US'))])).toBe(true)
  })

  it('maps a browser voice to an option', () => {
    expect(toVoiceOption(fakeVoice('Lekha', 'bn_IN', { localService: true }))).toEqual({
      id: 'Lekha',
      name: 'Lekha',
      lang: 'bn-IN',
      gender: 'female',
      local: true,
    })
  })

  it('orders voices of a language best first and drops other languages', () => {
    const list = voicesFor(
      [fakeVoice('eSpeak', 'en-GB'), fakeVoice('Lekha', 'bn-IN'), fakeVoice('Daniel', 'en-GB')],
      'en-GB',
    )
    expect(list.map((voice) => voice.name)).toEqual(['Daniel', 'eSpeak'])
  })

  it('scores provider-neutral options the same way', () => {
    const options = [
      toVoiceOption(fakeVoice('Fred', 'en-US')),
      toVoiceOption(fakeVoice('Microsoft Aria Online (Natural)', 'en-US')),
    ]
    expect(pickVoice(options, 'en-US')?.name).toBe('Microsoft Aria Online (Natural)')
  })
})

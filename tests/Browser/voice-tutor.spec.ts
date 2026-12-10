import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 23: the hands-free voice tutor over browser speech, offline.
 *
 * Chromium's real SpeechRecognition needs a microphone and Google's service,
 * so a fake one is injected before the page loads; `window.__voice.say()`
 * plays the part of the learner. speechSynthesis is faked too, so a reply
 * "finishes" when the test says so. Nothing else is stubbed: the questions go
 * to the real offline tutor (AI_PROVIDER=null, VOICE_PROVIDER=browser).
 *
 * Requires a running server and a migrated, seeded database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */

declare global {
  interface Window {
    __voice: {
      say(text: string): void
      hear(text: string): void
      finishSpeaking(): void
      started: number
      aborted: number
      spoken: string[]
      cancelled: number
    }
  }
}

async function installFakeSpeech(page: Page): Promise<void> {
  await page.addInitScript(() => {
    type Handler<T> = ((event: T) => void) | null
    let active: FakeRecognition | null = null
    const state = {
      started: 0,
      aborted: 0,
      spoken: [] as string[],
      cancelled: 0,
      current: null as { onend: (() => void) | null } | null,
      hear(text: string): void {
        const recognition = active
        if (recognition === null) throw new Error('not listening')
        const result = Object.assign([{ transcript: text }], { isFinal: true })
        recognition.onresult?.({ resultIndex: 0, results: [result] })
      },
      say(text: string): void {
        const recognition = active
        if (recognition === null) throw new Error('not listening')
        const result = Object.assign([{ transcript: text }], { isFinal: true })
        recognition.onresult?.({ resultIndex: 0, results: [result] })
        active = null
        recognition.onend?.()
      },
      finishSpeaking(): void {
        const utterance = state.current
        state.current = null
        utterance?.onend?.()
      },
    }

    class FakeRecognition {
      lang = ''
      interimResults = false
      continuous = false
      maxAlternatives = 1
      onresult: Handler<unknown> = null
      onerror: Handler<{ error: string }> = null
      onend: (() => void) | null = null
      start(): void {
        state.started += 1
        active = this
      }
      stop(): void {
        if (active === this) active = null
        this.onend?.()
      }
      abort(): void {
        state.aborted += 1
        if (active === this) active = null
      }
    }

    class FakeUtterance {
      voice: unknown = null
      lang = ''
      rate = 1
      pitch = 1
      onend: (() => void) | null = null
      onerror: (() => void) | null = null
      constructor(public text: string) {}
    }

    Object.defineProperty(window, 'webkitSpeechRecognition', { value: FakeRecognition })
    Object.defineProperty(window, 'SpeechRecognition', { value: FakeRecognition })
    Object.defineProperty(window, 'SpeechSynthesisUtterance', { value: FakeUtterance })
    Object.defineProperty(window, 'speechSynthesis', {
      value: {
        getVoices: () => [
          {
            name: 'Google UK English Female',
            lang: 'en-GB',
            localService: true,
            default: true,
            voiceURI: 'gb-f',
          },
          {
            name: 'Google UK English Male',
            lang: 'en-GB',
            localService: true,
            default: false,
            voiceURI: 'gb-m',
          },
        ],
        speak: (utterance: FakeUtterance) => {
          state.spoken.push(utterance.text)
          state.current = utterance
        },
        cancel: () => {
          state.cancelled += 1
          state.current = null
        },
        addEventListener: () => undefined,
        removeEventListener: () => undefined,
      },
    })
    // No level meter in the test: a fake browser has no microphone.
    Object.defineProperty(navigator, 'mediaDevices', { value: undefined })
    window.__voice = state as unknown as Window['__voice']
  })
}

async function signIn(page: Page): Promise<void> {
  const email = `voice-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Voice Tutor Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

function nextAsk(page: Page) {
  return page.waitForRequest((request) => request.url().endsWith('/api/v1/ai/tutor/ask'))
}

test.describe('Voice tutor', () => {
  test.beforeEach(async ({ page }) => {
    await installFakeSpeech(page)
    await signIn(page)
  })

  test('a hands-free conversation about the selected structure', async ({ page }) => {
    await page.goto('/explore/heart')
    await page
      .getByRole('list', { name: 'Structures in this organ' })
      .getByRole('button', { name: /^Left ventricle/i })
      .click()
    await page.getByRole('tab', { name: 'Tutor' }).click()
    await expect(page.locator('[data-context-chip]')).toContainText(/left ventricle/i)

    // Choose the hands-free mode; it is saved for this learner.
    await page.getByRole('button', { name: 'Voice settings' }).click()
    const saved = page.waitForResponse(
      (response) =>
        response.url().endsWith('/api/v1/voice/preferences') &&
        response.request().method() === 'PUT',
    )
    await page.getByLabel('Hands-free conversation').check()
    expect((await saved).status()).toBe(200)
    await page.getByRole('button', { name: 'Close voice settings' }).click()

    await page.getByRole('button', { name: 'Start a hands-free voice conversation' }).click()
    await expect(page.locator('[data-listening-indicator]')).toHaveAttribute(
      'data-state',
      'listening',
    )

    const first = nextAsk(page)
    const turn = page.waitForRequest((request) => request.url().endsWith('/api/v1/voice/turns'))
    await page.evaluate(() => window.__voice.say('What is this?'))
    const firstBody = (await first).postDataJSON() as Record<string, unknown>
    expect(firstBody.question).toBe('What is this?')
    expect(firstBody.structureId).toBeTruthy()
    expect((await turn).postDataJSON()).toEqual({ mode: 'continuous' })

    // The reply is read aloud, and listening continues under it.
    await expect.poll(() => page.evaluate(() => window.__voice.spoken.length)).toBe(1)
    await expect(page.locator('[data-listening-indicator]')).toHaveAttribute(
      'data-state',
      'speaking',
    )
    await page.evaluate(() => window.__voice.finishSpeaking())

    const followUp = nextAsk(page)
    await page.evaluate(() => window.__voice.say('Why is it important?'))
    const followUpBody = (await followUp).postDataJSON() as Record<string, unknown>
    expect(followUpBody.question).toBe('Why is it important?')
    expect(followUpBody.conversationId).toBeTruthy()

    // Leaving the page stops the microphone and the speech.
    await expect.poll(() => page.evaluate(() => window.__voice.spoken.length)).toBe(2)
    const before = await page.evaluate(() => ({
      aborted: window.__voice.aborted,
      cancelled: window.__voice.cancelled,
    }))
    await page.getByRole('button', { name: 'End the voice conversation' }).click()
    const after = await page.evaluate(() => ({
      aborted: window.__voice.aborted,
      cancelled: window.__voice.cancelled,
    }))
    expect(after.aborted).toBeGreaterThan(before.aborted)
    expect(after.cancelled).toBeGreaterThan(before.cancelled)
    await expect(page.locator('[data-listening-indicator]')).toHaveCount(0)
  })

  test('hold to talk sends on release', async ({ page }) => {
    await page.goto('/explore/heart')
    await page.getByRole('tab', { name: 'Tutor' }).click()
    await page.getByRole('button', { name: 'Voice settings' }).click()
    await page.getByLabel('Hold to talk', { exact: true }).check()
    await page.getByRole('button', { name: 'Close voice settings' }).click()

    const mic = page.locator('[data-mic]')
    await expect(mic).toHaveAttribute('data-mode', 'hold')
    await mic.focus()
    await page.keyboard.down('Space')
    await expect.poll(() => page.evaluate(() => window.__voice.started)).toBeGreaterThan(0)

    const ask = nextAsk(page)
    // Heard while held; sent only when the key is released.
    await page.evaluate(() => window.__voice.hear('Where is the heart?'))
    await page.keyboard.up('Space')
    expect(((await ask).postDataJSON() as Record<string, unknown>).question).toBe(
      'Where is the heart?',
    )
  })
})

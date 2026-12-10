import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 30: "Show me" demonstrations, offline (AI_PROVIDER=null).
 *
 * Heart → Show me → Systemic circulation plays a deterministic script built
 * from the seeded pathway; Next twice, then Exit clears the model. The tutor
 * offers the same demonstration as a chip beside its normal reply, and only
 * plays it when the chip is pressed.
 *
 * Requires a running server with AI_PROVIDER=null and a migrated, seeded
 * database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */
async function signIn(page: Page): Promise<void> {
  const email = `show-me-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Show Me Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

test.describe('Show me', () => {
  test.beforeEach(async ({ page }) => {
    await signIn(page)
  })

  test('heart → Show me → systemic circulation → Next ×2 → Exit', async ({ page }) => {
    await page.goto('/explore/heart')

    const menu = page.locator('[data-show-me-button]')
    await expect(menu).toBeVisible()
    await menu.click()

    const script = page.waitForResponse(
      (response) =>
        response.url().endsWith('/api/v1/show-me') && response.request().method() === 'POST',
    )
    await page.locator('[data-show-me-option="systemic-circulation"]').click()
    const body = (await (await script).json()) as {
      data: { title: string; pathwaySlug: string; steps: { kind: string }[] }
    }
    expect(body.data.pathwaySlug).toBe('systemic-circulation')

    const overlay = page.getByRole('region', { name: /Show me: Systemic circulation/ })
    await expect(overlay).toBeVisible()
    await expect(overlay.locator('[data-step-of]')).toHaveText(
      `Step 1 of ${String(body.data.steps.length)}`,
    )
    // Focus moved into the overlay; the keyboard drives it.
    await expect(overlay.locator('[data-play-pause]')).toBeFocused()

    await overlay.getByRole('button', { name: 'Next step' }).click()
    await expect(overlay.locator('[data-step-of]')).toHaveText(/^Step 2 of /)
    await page.keyboard.press('ArrowRight')
    await expect(overlay.locator('[data-step-of]')).toHaveText(/^Step 3 of /)
    await expect(overlay.locator('[data-caption]')).not.toBeEmpty()

    await page.keyboard.press('Space')
    await expect(overlay.locator('[data-play-pause]')).toHaveAttribute('aria-label', 'Play')

    await overlay.getByRole('button', { name: 'Exit demonstration' }).click()
    await expect(overlay).toBeHidden()
  })

  test('the tutor offers a demonstration and never starts it on its own', async ({ page }) => {
    await page.goto('/explore/heart')
    await page.getByRole('tab', { name: 'Tutor' }).click()

    const match = page.waitForResponse((response) =>
      response.url().endsWith('/api/v1/show-me/match'),
    )
    await page.getByLabel('Ask the tutor a question').fill('Show me how oxygenated blood travels')
    await page.getByRole('button', { name: 'Ask', exact: true }).click()
    await match

    const chip = page.getByRole('button', { name: 'Watch: Systemic circulation' })
    await expect(chip).toBeVisible()
    await expect(page.locator('[data-demonstration-overlay]')).toHaveCount(0)

    await chip.click()
    await expect(page.locator('[data-demonstration-overlay]')).toBeVisible()
  })

  test('an ordinary question gets no offer', async ({ page }) => {
    await page.goto('/explore/heart')
    await page.getByRole('tab', { name: 'Tutor' }).click()

    const match = page.waitForResponse((response) =>
      response.url().endsWith('/api/v1/show-me/match'),
    )
    await page.getByLabel('Ask the tutor a question').fill('What is the aorta?')
    await page.getByRole('button', { name: 'Ask', exact: true }).click()
    await match

    await expect(page.locator('[data-show-me-offer]')).toHaveCount(0)
  })
})

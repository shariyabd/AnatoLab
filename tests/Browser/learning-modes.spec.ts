import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 24: learning modes.
 *
 * Switch to Explorer with a narrator in /settings/learning; the layout root
 * flips to `data-learning-mode="explorer"` without a full reload, the
 * narrator avatar appears, and every Explore tool-rail button measures at
 * least 52px (the --touch-target-min token).
 *
 * Lives in tests/Browser (playwright.config testDir), not tests/e2e as the
 * handover names it. Requires a running server and a migrated, seeded
 * database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */
async function register(page: Page): Promise<void> {
  const email = `learning-modes-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Learning Modes Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

test.describe('Learning modes', () => {
  test.beforeEach(async ({ page }) => {
    await register(page)
  })

  test('switching to explorer shows the narrator and enlarges controls', async ({ page }) => {
    await page.goto('/settings/learning')
    const root = page.locator('[data-learning-mode]').first()
    await expect(root).toHaveAttribute('data-learning-mode', 'student')
    await expect(page.getByTestId('narrator-avatar')).toHaveCount(0)

    // A marker that survives only if the document is not reloaded.
    await page.evaluate(() => ((window as unknown as { __noReload: boolean }).__noReload = true))

    await page.getByRole('radio', { name: /explorer/i }).check()
    await page.getByRole('radio', { name: 'Heart Buddy' }).check()
    await page.getByRole('button', { name: 'Save' }).click()

    await expect(root).toHaveAttribute('data-learning-mode', 'explorer')
    await expect(page.getByTestId('narrator-avatar')).toBeVisible()
    expect(
      await page.evaluate(() => (window as unknown as { __noReload?: boolean }).__noReload),
    ).toBe(true)

    await page.goto('/explore/heart')
    const tools = page.getByRole('toolbar').getByRole('button')
    await expect(tools.first()).toBeVisible()

    for (const box of await tools.evaluateAll((buttons) =>
      buttons.map((button) => button.getBoundingClientRect()).map((r) => [r.width, r.height]),
    )) {
      expect(box[0]).toBeGreaterThanOrEqual(52)
      expect(box[1]).toBeGreaterThanOrEqual(52)
    }
  })

  test('advanced shows the TA term with the structure', async ({ page }) => {
    await page.goto('/settings/learning')
    await page.getByRole('radio', { name: /advanced/i }).check()
    await page.getByRole('button', { name: 'Save' }).click()
    await expect(page.locator('[data-learning-mode]').first()).toHaveAttribute(
      'data-learning-mode',
      'advanced',
    )

    await page.goto('/explore/heart')
    await page
      .locator('[data-structure-list]')
      .getByRole('button', { name: /left ventricle/i })
      .first()
      .click()

    const term = page.locator('[data-mode-term="advanced"]')
    await expect(term).toBeVisible()
    await expect(term.locator('i[lang="la"]')).toHaveText('Ventriculus sinister')
  })
})

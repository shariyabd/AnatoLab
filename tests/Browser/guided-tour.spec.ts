import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 31: the five-minute heart tour, end to end, offline
 * (AI_PROVIDER=null).
 *
 * Open /tours/heart-in-five-minutes → play the chambers stop → Continue
 * through valves, vessels, blood flow and function (health is skipped while
 * no statement is approved) → answer the four closing questions → "Tour
 * complete". Also checks the Explore entry link and the tutor's "Open: …"
 * chip.
 *
 * Requires a running server with AI_PROVIDER=null and a migrated, seeded
 * database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */
async function signIn(page: Page): Promise<void> {
  const email = `tour-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Guided Tour Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

/** Steps to the last step of the playing stop, then waits for it to end. */
async function finishStop(page: Page): Promise<void> {
  const stepOf = page.locator('[data-step-of]')
  await expect(stepOf).toBeVisible()

  for (let guard = 0; guard < 60; guard++) {
    const text = (await stepOf.textContent()) ?? ''
    const match = /Step (\d+) of (\d+)/.exec(text)
    if (match !== null && match[1] === match[2]) break
    await page.locator('[data-next]').click()
  }
}

test.describe('Guided tour', () => {
  test.beforeEach(async ({ page }) => {
    await signIn(page)
  })

  test('plays the heart tour through to the check and completes it', async ({ page }) => {
    await page.goto('/tours/heart-in-five-minutes')

    const rail = page.locator('[data-tour-rail]')
    await expect(rail.locator('[data-tour-stop]')).toHaveCount(6)
    await expect(rail.locator('[data-tour-stop="health"]')).toHaveCount(0)

    await page.locator('[data-tour-start]').click()
    await expect(page.locator('[data-caption]')).toBeVisible()
    await expect(rail.locator('[aria-current="step"]')).toHaveAttribute(
      'data-tour-stop',
      'chambers',
    )

    for (const next of ['valves', 'vessels', 'blood-flow', 'function', 'check']) {
      await finishStop(page)
      const offer = page.locator('[data-tour-next]')
      await expect(offer).toBeVisible({ timeout: 60_000 })
      await page.locator('[data-tour-continue]').click()
      await expect(rail.locator('[aria-current="step"]')).toHaveAttribute('data-tour-stop', next)
    }

    const check = page.locator('[data-tour-assessment]')
    await expect(check).toBeVisible()

    for (let question = 1; question <= 4; question++) {
      const option = check.locator('[data-option-key="1"]')
      if ((await option.count()) > 0) {
        await option.click()
      } else {
        // Spatial: pick a structure from the list.
        await check.locator('fieldset ul button').first().click()
      }
      const feedback = page.locator('.exam-feedback')
      await expect(feedback).toBeVisible()
      await feedback.getByRole('button').click()
    }

    await expect(page.locator('[data-tour-finished]')).toContainText('Tour complete')
  })

  test('the tutor drawer pauses the tour and Back resumes the same stop', async ({ page }) => {
    await page.goto('/tours/heart-in-five-minutes')
    await page.locator('[data-tour-start]').click()
    await expect(page.locator('[data-caption]')).toBeVisible()

    await page.locator('[data-tour-ask-tutor]').click()
    const drawer = page.getByRole('dialog', { name: /Ask the tutor/ })
    await expect(drawer).toBeVisible()
    await expect(page.locator('[data-play-pause]')).toHaveAttribute('aria-label', 'Play')

    await page.keyboard.press('Escape')
    await expect(drawer).toBeHidden()
    await expect(page.locator('[data-tour-rail] [aria-current="step"]')).toHaveAttribute(
      'data-tour-stop',
      'chambers',
    )

    // Reload mid-tour: Resume continues at the saved stop.
    await page.reload()
    await expect(page.locator('[data-tour-resume]')).toBeVisible()
    await page.locator('[data-tour-resume-button]').click()
    await expect(page.locator('[data-tour-rail] [aria-current="step"]')).toHaveAttribute(
      'data-tour-stop',
      'chambers',
    )
  })

  test('Explore offers the tour on the heart, not the lungs, and from the tutor', async ({
    page,
  }) => {
    await page.goto('/explore/heart')
    await expect(page.locator('[data-tour-entry]')).toHaveText('Take the 5-minute tour')

    await page.getByRole('tab', { name: 'Tutor' }).click()
    await page.getByRole('textbox').first().fill("Let's explore the heart in five minutes")
    await page.keyboard.press('Enter')

    const chip = page.locator('[data-show-me-offer="link"]')
    await expect(chip).toHaveText('Open: The heart in five minutes')
    await expect(page).toHaveURL(/\/explore\/heart/)
    await chip.click()
    await expect(page).toHaveURL(/\/tours\/heart-in-five-minutes/)

    await page.goto('/explore/lungs')
    await expect(page.locator('[data-tour-entry]')).toHaveCount(0)
  })
})

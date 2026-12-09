import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 21: the offline tutor (AI_PROVIDER=null) moves the 3D model.
 *
 * Ask "where is the left ventricle?" on the heart; the reply carries a
 * validated `focus` + `highlight`, the command runner drives the viewer, and
 * the viewer's focus selects the structure — which the tutor's context chip
 * then names. "Show me again" replays the same actions from the keyboard.
 *
 * Requires a running server with AI_PROVIDER=null and a migrated, seeded
 * database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */
async function signIn(page: Page): Promise<void> {
  const email = `tutor-actions-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Tutor Actions Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

test.describe('Tutor actions', () => {
  test.beforeEach(async ({ page }) => {
    await signIn(page)
  })

  test('an offline answer focuses and highlights the structure it is about', async ({ page }) => {
    await page.goto('/explore/heart')
    await page.getByRole('tab', { name: 'Tutor' }).click()

    const reply = page.waitForResponse((response) =>
      response.url().endsWith('/api/v1/ai/tutor/ask'),
    )
    await page.getByLabel('Ask the tutor a question').fill('Where is the left ventricle?')
    await page.getByRole('button', { name: 'Ask', exact: true }).click()

    const body = (await (await reply).json()) as {
      data: { source: string; actions: { type: string; structureId?: string }[] }
    }
    expect(body.data.source).toBe('offline')
    const focus = body.data.actions.find((action) => action.type === 'focus')
    expect(focus?.structureId).toBeTruthy()
    expect(body.data.actions.some((action) => action.type === 'highlight')).toBe(true)

    // The viewer's focus selected the structure; the tutor now names it.
    await expect(page.locator('[data-context-chip]')).toContainText(/left ventricle/i)

    // Replay is a real button, reachable and operable from the keyboard.
    const replay = page.getByRole('button', { name: /show this answer on the 3d model again/i })
    await expect(replay).toBeVisible()
    await replay.focus()
    await page.keyboard.press('Enter')
    await expect(replay).toBeFocused()
  })
})

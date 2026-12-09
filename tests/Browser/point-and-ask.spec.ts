import { expect, test, type Page } from '@playwright/test'

/**
 * Handover 22: Point-and-Ask and the relationship graph, end to end.
 *
 * Select the left ventricle, tap "What is it connected to?": the offline tutor
 * (AI_PROVIDER=null) answers and asks the viewer to `relate`, which opens the
 * Connections tab on the graph. Choosing the aorta there selects it.
 *
 * Lives in tests/Browser (playwright.config.ts `testDir`), not tests/e2e.
 * Requires a running server with AI_PROVIDER=null and a migrated, seeded
 * database:
 *   php artisan migrate:fresh --seed && php artisan serve
 */
async function signIn(page: Page): Promise<void> {
  const email = `point-ask-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`

  await page.goto('/register')
  await page.getByLabel('Name').fill('Point Ask Test User')
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill('correct-horse-battery')
  await page.getByLabel('Confirm password').fill('correct-horse-battery')
  await page.getByRole('button', { name: /register|create/i }).click()

  await expect(page).toHaveURL(/\/dashboard/)
}

test.describe('Point-and-Ask', () => {
  test.beforeEach(async ({ page }) => {
    await signIn(page)
  })

  test('connections chip opens the graph, and a node selects its structure', async ({ page }) => {
    await page.goto('/explore/heart')

    const list = page.locator('[data-structure-list]')
    await list
      .getByRole('button', { name: /left ventricle/i })
      .first()
      .click()

    const chips = page.locator('[data-point-ask]')
    await expect(chips.getByRole('button')).toHaveCount(6)

    const reply = page.waitForResponse((response) =>
      response.url().endsWith('/api/v1/ai/tutor/ask'),
    )
    await chips.getByRole('button', { name: 'What is it connected to?' }).click()

    const body = (await (await reply).json()) as {
      data: { source: string; actions: { type: string }[] }
    }
    expect(body.data.source).toBe('offline')
    expect(body.data.actions.some((action) => action.type === 'relate')).toBe(true)

    // `relate` opened the Connections tab on the left ventricle's graph.
    await expect(page.getByRole('tab', { name: 'Connections' })).toHaveAttribute(
      'aria-selected',
      'true',
    )
    const tree = page.getByRole('tree')
    await expect(tree).toBeVisible()
    for (const name of [/atrium/i, /aorta/i, /right ventricle/i, /pulmonary trunk/i]) {
      await expect(tree.getByRole('treeitem', { name }).first()).toBeVisible()
    }

    await tree.getByRole('treeitem', { name: /^flows into aorta$/i }).click()

    await expect(list.getByRole('button', { name: /^aorta/i, pressed: true })).toBeVisible()
  })
})

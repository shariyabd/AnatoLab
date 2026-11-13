import { expect, type Page } from '@playwright/test'

/**
 * Pins the signed-in account's interface language (handover 19, C3).
 *
 * The locale is saved on the user row, so an account shared with another run
 * (the seeded demo student) arrives in whatever language that run last chose.
 * A spec that reads English copy says so up front instead of inheriting it.
 * Posts to the real `POST /locale` endpoint with the page's own XSRF token,
 * then reloads so the page re-renders with the new catalog.
 */
export async function useLocale(page: Page, locale: 'en' | 'bn'): Promise<void> {
  const cookies = await page.context().cookies()
  const token = decodeURIComponent(cookies.find((c) => c.name === 'XSRF-TOKEN')?.value ?? '')
  const response = await page.request.post('/locale', {
    data: { locale },
    headers: { 'X-XSRF-TOKEN': token, Accept: 'application/json' },
  })
  expect(response.status(), 'POST /locale').toBe(200)

  if (page.url().startsWith('http')) await page.reload()
  await expect(page.locator('html')).toHaveAttribute('lang', locale)
}

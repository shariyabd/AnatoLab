import { expect, test, type Page } from '@playwright/test'

/**
 * Header layout — handover 19 wave C (lane C3).
 *
 * With eleven main destinations, the EN / বাংলা switch and Bangla labels that
 * are wider than the English ones, a fixed "five pills at lg, seven at xl"
 * split let the More button slide under the round search button. The header
 * now measures what fits (AppLayout.vue + Components/Shell/nav.ts fitCount).
 *
 * This spec signs in, then for both languages and every desktop width from
 * 1024 to 1920 reads the bounding boxes of every visible control in the header
 * and asserts that no two overlap, that nothing leaves the viewport, and that
 * the pills plus the More list still reach every destination. A second pass
 * does the same for a guest's header at phone and tablet widths (the wordmark,
 * the language switch, Log in and Register) and checks the page never scrolls
 * sideways.
 *
 * Same conventions as the other specs here: the server is started by whoever
 * runs the test (APP_URL, default http://127.0.0.1:8000).
 */

const STUDENT = { email: 'student@anatolab.test', password: 'password' }
const WIDTHS = [1024, 1100, 1180, 1280, 1366, 1440, 1536, 1680, 1920]
const LOCALES = ['en', 'bn'] as const

interface Box {
  name: string
  left: number
  right: number
  top: number
  bottom: number
}

test.describe.configure({ mode: 'serial' })

/** Signs in through the session endpoint; the browser context shares its cookies. */
async function signIn(page: Page): Promise<void> {
  await page.goto('/login')
  const cookies = await page.context().cookies()
  const token = decodeURIComponent(cookies.find((c) => c.name === 'XSRF-TOKEN')?.value ?? '')
  const response = await page.request.post('/login', {
    form: STUDENT,
    headers: { 'X-XSRF-TOKEN': token },
    maxRedirects: 0,
  })
  expect(response.status(), 'login redirects').toBe(302)
}

/**
 * The saved locale lives on the user row (shared with anyone else signed in as
 * the demo student), so check it on every visit and set it when it differs.
 */
async function visitIn(page: Page, locale: (typeof LOCALES)[number]): Promise<void> {
  for (let attempt = 0; attempt < 3; attempt += 1) {
    await page.goto('/dashboard')
    const ready = await page
      .locator('header nav')
      .waitFor({ state: 'visible', timeout: 10_000 })
      .then(() => true)
      .catch(() => false)

    if (ready && (await page.locator('html').getAttribute('lang')) === locale) break

    const cookies = await page.context().cookies()
    const token = decodeURIComponent(cookies.find((c) => c.name === 'XSRF-TOKEN')?.value ?? '')
    await page.request.post('/locale', {
      data: { locale },
      headers: { 'X-XSRF-TOKEN': token, Accept: 'application/json' },
    })
  }

  await expect(page.locator('html')).toHaveAttribute('lang', locale)
  await page.waitForLoadState('networkidle').catch(() => undefined)
  await page.evaluate(() => document.fonts.ready)
}

async function headerBoxes(page: Page): Promise<Box[]> {
  return page.evaluate(() => {
    const nav = document.querySelector('header nav')
    if (nav === null) return []

    return Array.from(nav.querySelectorAll<HTMLElement>('a, button'))
      .filter((el) => el.offsetParent !== null && el.closest('[aria-hidden="true"]') === null)
      .map((el) => {
        const r = el.getBoundingClientRect()
        const name = (el.getAttribute('aria-label') ?? el.textContent ?? '').trim()

        return { name, left: r.left, right: r.right, top: r.top, bottom: r.bottom }
      })
  })
}

test.beforeEach(async ({ context }) => {
  await context.routeWebSocket(/:5173\b/, () => undefined)
})

for (const locale of LOCALES) {
  test(`header controls never overlap from 1024 to 1920 (${locale})`, async ({ page }) => {
    await signIn(page)

    for (const width of WIDTHS) {
      await page.setViewportSize({ width, height: 800 })
      await visitIn(page, locale)

      const boxes = await headerBoxes(page)
      expect(boxes.length, `${locale} @ ${width}: header controls`).toBeGreaterThan(5)

      for (const box of boxes) {
        expect(box.left, `${locale} @ ${width}: "${box.name}" left edge`).toBeGreaterThanOrEqual(0)
        expect(box.right, `${locale} @ ${width}: "${box.name}" right edge`).toBeLessThanOrEqual(
          width,
        )
      }

      for (let i = 0; i < boxes.length; i += 1) {
        for (let j = i + 1; j < boxes.length; j += 1) {
          const a = boxes[i] as Box
          const b = boxes[j] as Box
          const overlaps =
            a.left < b.right - 0.5 &&
            b.left < a.right - 0.5 &&
            a.top < b.bottom - 0.5 &&
            b.top < a.bottom - 0.5

          expect(overlaps, `${locale} @ ${width}: "${a.name}" overlaps "${b.name}"`).toBe(false)
        }
      }

      // Every main destination is still one click away: in the bar or in More.
      const main = page.getByRole('navigation', { name: /.+/ }).first()
      const pills = await main.locator('ul > li > a:visible').count()
      const more = main.locator('button[aria-controls^="nav-more-"]')
      let overflow = 0
      if (await more.isVisible()) {
        await more.click()
        overflow = await page.locator('[id^="nav-more-"] ul').first().locator('a').count()
        await page.keyboard.press('Escape')
      }
      expect(
        pills + overflow,
        `${locale} @ ${width}: destinations reachable`,
      ).toBeGreaterThanOrEqual(11)
    }
  })
}

function assertNoOverlap(boxes: Box[], label: string, width: number): void {
  for (const box of boxes) {
    expect(box.left, `${label}: "${box.name}" left edge`).toBeGreaterThanOrEqual(0)
    expect(box.right, `${label}: "${box.name}" right edge`).toBeLessThanOrEqual(width)
  }

  for (let i = 0; i < boxes.length; i += 1) {
    for (let j = i + 1; j < boxes.length; j += 1) {
      const a = boxes[i] as Box
      const b = boxes[j] as Box
      const overlaps =
        a.left < b.right - 0.5 &&
        b.left < a.right - 0.5 &&
        a.top < b.bottom - 0.5 &&
        b.top < a.bottom - 0.5

      expect(overlaps, `${label}: "${a.name}" overlaps "${b.name}"`).toBe(false)
    }
  }
}

for (const locale of LOCALES) {
  test(`a guest's header fits from 360 to 1024 without overlap or sideways scroll (${locale})`, async ({
    page,
  }) => {
    await page.goto('/login')
    const cookies = await page.context().cookies()
    const token = decodeURIComponent(cookies.find((c) => c.name === 'XSRF-TOKEN')?.value ?? '')
    await page.request.post('/locale', {
      data: { locale },
      headers: { 'X-XSRF-TOKEN': token, Accept: 'application/json' },
    })

    for (const width of [360, 390, 430, 640, 768, 1024]) {
      await page.setViewportSize({ width, height: 800 })
      await page.goto('/')
      await expect(page.locator('html')).toHaveAttribute('lang', locale)
      await page.waitForLoadState('networkidle').catch(() => undefined)
      await page.evaluate(() => document.fonts.ready)

      // The wordmark's accent dot hangs outside its link, so measure it too.
      const boxes = await page.evaluate(() => {
        const nav = document.querySelector('header nav')
        if (nav === null) return []
        const controls = Array.from(
          nav.querySelectorAll<HTMLElement>('a:not([href="/"]), button, [role="group"]'),
        )
          // The language group is measured as one box, not as its two buttons.
          .filter((el) => el.offsetParent !== null)
          .filter((el) => el.matches('[role="group"]') || el.closest('[role="group"]') === null)
        const wordmark = nav.querySelector<HTMLElement>('a[href="/"] > span')

        return [...(wordmark ? [wordmark] : []), ...controls].map((el) => {
          const r = el.getBoundingClientRect()
          const dot = el.querySelector('span')?.getBoundingClientRect()
          const right = el === wordmark && dot ? Math.max(r.right, dot.right) : r.right

          return {
            name: (el.getAttribute('aria-label') ?? el.textContent ?? '').trim(),
            left: r.left,
            right,
            top: r.top,
            bottom: r.bottom,
          }
        })
      })

      expect(boxes.length, `${locale} @ ${width}: guest controls`).toBeGreaterThanOrEqual(4)
      assertNoOverlap(boxes, `guest ${locale} @ ${width}`, width)

      const sideways = await page.evaluate(
        () => document.documentElement.scrollWidth - window.innerWidth,
      )
      expect(sideways, `guest ${locale} @ ${width}: horizontal scroll`).toBeLessThanOrEqual(0)
    }
  })
}

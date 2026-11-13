import { expect, test, type BrowserContext, type Page } from '@playwright/test'
import { useLocale } from './support/locale'

/**
 * Showcase route sweep: every main page a signed-in student can reach answers
 * 200, throws no uncaught page error, and renders a landmark (a <main> or an h1).
 *
 * Same conventions as the other specs in this folder: no webServer block, the
 * server is started by whoever runs the test. For the QA wave:
 *
 *   php artisan migrate:fresh --seed
 *   scripts/qa/serve.sh                      # :8123, built assets
 *   APP_URL=http://127.0.0.1:8123 npx playwright test showcase-routes
 *
 * Signs in once as the seeded demo student (student@anatolab.test) through the
 * real login form and reuses that session for every route.
 */

const STUDENT = { email: 'student@anatolab.test', password: 'password' }

/** Static student routes. */
const ROUTES: string[] = [
  '/dashboard',
  '/explore',
  '/explore/heart',
  '/explore/lungs',
  '/atlas',
  '/lessons',
  '/quizzes',
  '/quizzes/heart',
  '/exams',
  '/review',
  '/missions',
  '/simulations',
  '/tutor',
  '/attribution',
]

/** "The first X": resolved from the index page's links, the way a student gets there. */
const FIRST_CHILD: { index: string; prefix: string }[] = [
  { index: '/lessons', prefix: '/lessons' },
  { index: '/missions', prefix: '/missions' },
  { index: '/simulations', prefix: '/simulations' },
]

test.describe.configure({ mode: 'serial' })

let context: BrowserContext
let page: Page
let pageErrors: string[] = []

async function signIn(p: Page): Promise<void> {
  await p.goto('/login')
  await p.getByRole('textbox', { name: /^email/i }).fill(STUDENT.email)
  await p.locator('#password, input[type="password"]').first().fill(STUDENT.password)
  await p.getByRole('button', { name: /^log in$/i }).click()
  await expect(p).not.toHaveURL(/\/login/)
  // The demo student is shared; this spec reads English copy, so pin it.
  await useLocale(p, 'en')
}

async function expectHealthy(path: string): Promise<void> {
  pageErrors = []
  const response = await page.goto(path)

  expect(response, `no response for ${path}`).not.toBeNull()
  expect(response?.status(), `${path} status`).toBe(200)
  // A route that silently bounces to /login is a broken session, not a pass.
  await expect(page).not.toHaveURL(/\/login(\?|$)/)

  await page.waitForLoadState('networkidle').catch(() => undefined)

  await expect(page.locator('main, [role="main"], h1').first()).toBeVisible()
  expect(pageErrors, `page errors on ${path}`).toEqual([])
}

test.beforeAll(async ({ browser }) => {
  context = await browser.newContext()
  // If the server is pointed at a live Vite dev server (public/hot), stub its
  // HMR socket so someone saving a file does not reload the page mid-test.
  await context.routeWebSocket(/:5173\b/, () => undefined)
  page = await context.newPage()
  page.on('pageerror', (error) => pageErrors.push(error.message))
  await signIn(page)
})

test.afterAll(async () => {
  await context.close()
})

for (const path of ROUTES) {
  test(`${path} renders for a signed-in student`, async () => {
    await expectHealthy(path)
  })
}

for (const { index, prefix } of FIRST_CHILD) {
  test(`the first item under ${prefix} renders`, async () => {
    await page.goto(index)
    await page.waitForLoadState('networkidle').catch(() => undefined)

    const hrefs = await page
      .locator(`a[href^="${prefix}/"], a[href*="${prefix}/"]`)
      .evaluateAll((links) => links.map((a) => a.getAttribute('href') ?? ''))
    const pattern = new RegExp(`${prefix}/[a-z0-9-]+/?$`, 'i')
    const target = hrefs.map((h) => new URL(h, 'http://x').pathname).find((h) => pattern.test(h))

    expect(target, `no ${prefix}/<item> link on ${index}`).toBeTruthy()
    await expectHealthy(target as string)
  })
}

test('the structure deep link opens with a structure selected', async () => {
  await expectHealthy('/explore/heart')

  // The structure id comes from the page's own Inertia props, not a hard-coded seed id.
  const id = await page.evaluate(() => {
    const raw = document.querySelector('#app[data-page]')?.getAttribute('data-page')
    if (!raw) return null
    const organ = (JSON.parse(raw) as { props?: { organ?: { structures?: unknown } } }).props?.organ
    const structures = organ?.structures as
      { data?: { id: number }[] } | { id: number }[] | undefined
    const list = Array.isArray(structures) ? structures : (structures?.data ?? [])
    return list[0]?.id ?? null
  })
  expect(id, 'no structure id in /explore/heart props').not.toBeNull()

  await expectHealthy(`/explore/heart?structure=${String(id)}`)
  await expect(page.getByRole('region', { name: /selected structure/i })).toBeVisible()
})

test('an unknown page answers 404 without a page error', async () => {
  pageErrors = []
  const response = await page.goto('/this-page-does-not-exist-showcase')
  expect(response?.status()).toBe(404)
  expect(pageErrors).toEqual([])
})

import { execFileSync } from 'node:child_process'
import { expect, test, type Locator, type Page } from '@playwright/test'
import { useLocale } from './support/locale'

/**
 * Showcase journey: the interactions a demo leans on hardest.
 *
 *   1. Explore the heart, pick a structure from the list, and the info panel
 *      follows the selection.
 *   2. Build a practice exam from /exams, answer one question, finish, and land
 *      on a result page that shows a score.
 *   3. The core learning loop, at desktop and phone width: Home → log in →
 *      Dashboard study plan → Body Atlas heart → Explore in 3D → Left
 *      Ventricle → ask the tutor → "Quiz me" → AI practice → result with weak
 *      structures and the examiner's debrief → add to flashcards → grade the
 *      card in Review → the dashboard reflects it.
 *   4. A proctored exam, passed, to a publicly verifiable certificate. The
 *      answers come from tests/Browser/support/exam-key.php, run against the
 *      app's own database: the browser is never sent a key (invariant 4).
 *
 * Signs in as the seeded demo student through the real login form. No webServer
 * block, matching the rest of this folder:
 *
 *   php artisan migrate:fresh --seed
 *   scripts/qa/serve.sh
 *   APP_URL=http://127.0.0.1:8123 npx playwright test showcase-journey
 *
 * Selectors go through roles and visible text, with fallbacks where the markup
 * is still settling; tighten them in the QA pass.
 */

const STUDENT = { email: 'student@anatolab.test', password: 'password' }

async function signIn(page: Page): Promise<void> {
  await page.goto('/login')
  await fillLogin(page)
}

async function fillLogin(page: Page): Promise<void> {
  await page.getByRole('textbox', { name: /^email/i }).fill(STUDENT.email)
  await page.locator('#password, input[type="password"]').first().fill(STUDENT.password)
  await page.getByRole('button', { name: /^log in$/i }).click()
  await expect(page).not.toHaveURL(/\/login/)
  // The demo student is shared; this spec reads English copy, so pin it.
  await useLocale(page, 'en')
}

test.describe('Showcase journey', () => {
  let pageErrors: string[]

  test.beforeEach(async ({ page }) => {
    pageErrors = []
    page.on('pageerror', (error) => pageErrors.push(error.message))
    // If the server is pointed at a live Vite dev server (public/hot), stub its
    // HMR socket so someone saving a file does not reload the page mid-test.
    await page.context().routeWebSocket(/:5173\b/, () => undefined)
    await signIn(page)
  })

  test.afterEach(() => {
    expect(pageErrors, 'uncaught page errors').toEqual([])
  })

  test('selecting a structure in Explore updates the info panel', async ({ page }) => {
    await page.goto('/explore/heart')
    await expect(page.getByRole('heading', { level: 1 })).toContainText(/heart/i)

    const list = page.getByRole('list', { name: /structures in this organ/i })
    // Each row carries a select button and an icon-only "Hide <name>" toggle;
    // the select button is the first one in the row.
    const buttons = list
      .getByRole('listitem')
      .filter({ has: page.getByRole('button') })
      .locator('button:not([aria-label^="Hide" i]):not([aria-label^="Show" i])')
    await expect(buttons.first()).toBeVisible()

    const panel = page.getByRole('region', { name: /selected structure/i })

    // Pick two different structures so we prove the panel *follows* the
    // selection rather than just rendering a default.
    const count = await buttons.count()
    const picks = count > 1 ? [1, 0] : [0]

    for (const index of picks) {
      const button = buttons.nth(index)
      const label = ((await button.innerText()).split('\n')[0] ?? '').trim()
      expect(label, 'structure button has no visible name').not.toBe('')

      await button.click()

      await expect(panel).toBeVisible()
      // Match on the first word only: the list may add a count or subtitle.
      const firstWord = label.split(/\s+/)[0] ?? label
      await expect(panel).toContainText(new RegExp(firstWord, 'i'))
    }
  })

  test('a practice exam can be started, answered, submitted and scored', async ({ page }) => {
    await page.goto('/exams')
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()

    // Mode: Practice (radio card). Scope defaults are fine for a demo seed.
    const practice = page.getByRole('radio', { name: /practice/i }).first()
    if (await practice.isVisible().catch(() => false)) await practice.click()

    const start = page.getByRole('button', { name: /start practice|start/i }).last()
    await expect(start).toBeEnabled()
    await start.click()

    await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}$/i, { timeout: 20_000 })

    // Answer the first question, whatever type it is.
    const question = page.locator('section[aria-labelledby^="exam-question-"]').first()
    await expect(question).toBeVisible()

    const textarea = question.getByLabel(/your answer/i)
    if (await textarea.isVisible().catch(() => false)) {
      await textarea.fill('It pumps blood through the body.')
      await question.getByRole('button', { name: /check answer|save answer/i }).click()
    } else {
      // MCQ options and spatial structure choices are both aria-pressed buttons.
      await question.locator('button[aria-pressed]').first().click()
    }

    // Finish: the header button, then confirm in the dialog.
    await page
      .getByRole('button', { name: /^(finish|done|submit)$/i })
      .first()
      .click()
    const dialog = page.getByRole('dialog')
    await expect(dialog).toBeVisible()
    await dialog.getByRole('button', { name: /^(finish|submit exam)$/i }).click()

    await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}\/result$/i, { timeout: 20_000 })
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    await expect(
      page
        .getByText(/\d+\s+of\s+\d+\s+marks/i)
        .or(page.getByLabel(/score, \d+ percent/i))
        .first(),
    ).toBeVisible()
  })
})

/** Answer every question of an open practice session, alternating options so some are wrong. */
async function answerPractice(page: Page): Promise<void> {
  const question = page.locator('section[aria-labelledby^="exam-question-"]').first()
  await expect(question).toBeVisible()

  const total = Number(
    (
      (
        await page
          .getByText(/\d+\/\d+ answered/)
          .first()
          .innerText()
      ).split('/')[1] ?? ''
    ).replace(/\D/g, ''),
  )
  expect(total).toBeGreaterThan(0)

  for (let index = 0; index < total; index++) {
    const heading = question.locator('h2').first()
    const before = await heading.innerText()
    const options = question.locator('button[aria-pressed]')

    if ((await options.count()) > 0) {
      await options.nth(index % 2 === 0 ? 0 : 1).click()
    } else {
      await question.getByLabel(/your answer/i).fill('the aorta')
      await question.getByRole('button', { name: /check answer/i }).click()
    }

    // Practice grades at once: the verdict card appears before moving on.
    await expect(
      page.getByRole('status').filter({ hasText: /^\s*(Correct|Not quite)/ }),
    ).toBeVisible()

    if (index < total - 1) {
      await page.getByRole('button', { name: /^next/i }).click()
      await expect(heading).not.toHaveText(before)
    }
  }
}

async function finishSession(page: Page, confirm: RegExp): Promise<void> {
  await page
    .getByRole('button', { name: /^(finish|submit)$/i })
    .first()
    .click()
  const dialog = page.getByRole('dialog')
  await expect(dialog).toBeVisible()
  await dialog.getByRole('button', { name: confirm }).click()
  await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}\/result$/i, { timeout: 30_000 })
}

async function coreLoop(page: Page, phone: boolean): Promise<void> {
  // Home, as a visitor, then the real login form.
  await page.goto('/')
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
  await page
    .getByRole('link', { name: /^log in$/i })
    .first()
    .click()
  await expect(page).toHaveURL(/\/login/)
  await fillLogin(page)
  await expect(page).toHaveURL(/\/dashboard/)

  // Dashboard: the study coach's plan is there.
  await expect(page.getByRole('heading', { name: 'Your study plan' })).toBeVisible()
  await expect(page.getByText(/focus areas|next steps/i).first()).toBeVisible()

  // Body Atlas: pick the heart, then open it in 3D.
  await page.goto('/atlas')
  const organsTab = page.getByRole('tab', { name: 'Organs' })
  // The atlas side panel is tabbed (Systems | Layers | Organs) at every
  // width since it moved to the full BodyParts3D body; the list is one tab.
  await organsTab.click()
  await page.getByRole('button', { name: 'Heart', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Heart', level: 2 })).toBeVisible()
  await page.getByRole('link', { name: /explore in 3d/i }).click()
  await expect(page).toHaveURL(/\/explore\/heart/)

  // Explore: select the Left Ventricle, and ask the tutor about it.
  await page
    .getByRole('button', { name: /^Left Ventricle/ })
    .first()
    .click()
  await page.getByRole('tab', { name: 'Tutor' }).click()
  const tutor = page.getByRole('tabpanel')
  await expect(tutor.getByText(/asking about left ventricle/i)).toBeVisible()
  const box = tutor.getByRole('textbox').first()
  await box.fill('what does this do?')
  await box.press('Enter')
  const answer = tutor
    .getByRole('list', { name: 'Conversation' })
    .locator('li[data-role="assistant"]')
    .last()
  await expect(answer).toContainText(/left ventricle/i, { timeout: 30_000 })

  // "Quiz me" builds an AI practice session about this structure.
  await tutor.getByRole('button', { name: 'Quiz me' }).last().click()
  await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}$/i, { timeout: 30_000 })
  await expect(page.getByRole('heading', { level: 1 })).toContainText(/left ventricle/i)
  await answerPractice(page)
  await finishSession(page, /^finish$/i)

  // Result: a score, the examiner's debrief, and the structures to work on.
  await expect(
    page
      .getByText(/\d+\s+of\s+\d+\s+marks/i)
      .or(page.getByLabel(/score, \d+ percent/i))
      .first(),
  ).toBeVisible()
  await expect(page.getByRole('heading', { name: /examiner.s debrief/i })).toBeVisible()
  const weak = page.getByRole('list', { name: /structures you missed/i })
  let added: Locator | null = null
  if (await weak.isVisible().catch(() => false)) {
    added = weak.getByRole('button', { name: /^add to flashcards/i }).first()
    if (await added.isVisible().catch(() => false)) {
      await added.click()
      await expect(weak.getByRole('button', { name: /^in flashcards/i }).first()).toBeVisible()
    }
  } else {
    // Everything alternating-right still leaves a mark; say so if not.
    await expect(page.getByText('No weak spots')).toBeVisible()
  }

  // Review: a card is waiting; flip it and grade it.
  await page.goto('/review')
  await expect(page.getByRole('heading', { name: 'Review', level: 1 })).toBeVisible()
  const flip = page.getByRole('button', { name: /show answer/i })
  const caughtUp = page.getByText(/all caught up|nothing due|no cards/i).first()
  // Wait for the deck to load before deciding which state it is in.
  await expect(flip.or(caughtUp)).toBeVisible()
  if (await flip.isVisible()) {
    await flip.click()
    await page.getByRole('button', { name: /^good, next review/i }).click()
    await expect(
      page.getByText(/session complete/i).or(page.getByRole('button', { name: /show answer/i })),
    ).toBeVisible()
  } else {
    await expect(page.getByText(/all caught up|nothing due|no cards/i).first()).toBeVisible()
  }

  // Dashboard reflects it: the practice session heads the recent exams.
  await page.goto('/dashboard')
  await expect(page.getByRole('heading', { name: 'Your study plan' })).toBeVisible()
  await expect(
    page.getByRole('link', { name: /AI practice: Left Ventricle/ }).first(),
  ).toBeVisible()
}

test.describe('Showcase core loop', () => {
  let pageErrors: string[]

  test.beforeEach(async ({ page }) => {
    pageErrors = []
    page.on('pageerror', (error) => pageErrors.push(error.message))
    await page.context().routeWebSocket(/:5173\b/, () => undefined)
  })

  test.afterEach(() => {
    expect(pageErrors, 'uncaught page errors').toEqual([])
  })

  test('explore → tutor → quiz me → debrief → flashcards → review → dashboard (desktop)', async ({
    page,
  }) => {
    test.setTimeout(180_000)
    await page.setViewportSize({ width: 1440, height: 900 })
    await coreLoop(page, false)
  })

  test('the same loop at phone width', async ({ page }) => {
    test.setTimeout(180_000)
    await page.setViewportSize({ width: 375, height: 812 })
    await coreLoop(page, true)
    const overflow = await page.evaluate(
      () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    )
    expect(overflow, 'horizontal overflow at 375px').toBeLessThanOrEqual(0)
  })

  test('a proctored exam, passed, issues a verifiable certificate', async ({ page, context }) => {
    test.setTimeout(180_000)
    await signIn(page)

    await page.goto('/exams')
    await page.getByRole('radio', { name: /^Heart/ }).click()
    await page.getByRole('radio', { name: /^Exam/ }).click()
    await page.getByRole('radio', { name: '10', exact: true }).click()
    const proctored = page.getByRole('switch', { name: /proctored/i })
    if ((await proctored.getAttribute('aria-checked')) !== 'true') await proctored.click()
    await page.getByRole('button', { name: /^start exam/i }).click()
    await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}$/i, { timeout: 30_000 })

    // Consent first; the clock starts on Begin.
    const consent = page.getByRole('dialog')
    await expect(consent).toContainText(/proctored/i)
    const begin = consent.getByRole('button', { name: /begin exam/i })
    await expect(begin).toBeDisabled()
    await consent.getByRole('switch', { name: /agree/i }).click()
    await begin.click()
    await expect(page.getByText(/proctoring active/i)).toBeVisible()

    const uuid = new URL(page.url()).pathname.split('/').pop() ?? ''
    const key = JSON.parse(
      execFileSync('php', ['tests/Browser/support/exam-key.php', uuid]).toString(),
    ) as Record<string, { optionLabel?: string; structureName?: string; answerText?: string }>

    const question = page.locator('section[aria-labelledby^="exam-question-"]').first()
    const ids = Object.keys(key)
    for (let index = 0; index < ids.length; index++) {
      const id = ((await question.getAttribute('aria-labelledby')) ?? '').replace(
        'exam-question-',
        '',
      )
      const answer = key[id]
      expect(answer, `no key for question ${id}`).toBeDefined()

      if (answer?.answerText !== undefined) {
        await question.getByLabel(/your answer/i).fill(answer.answerText)
        await question.getByRole('button', { name: /save answer/i }).click()
      } else {
        const label = answer?.optionLabel ?? answer?.structureName ?? ''
        await question.locator('button[aria-pressed]').filter({ hasText: label }).first().click()
      }

      if (index < ids.length - 1) {
        await page.getByRole('button', { name: /^next/i }).click()
        await expect(question).not.toHaveAttribute('aria-labelledby', `exam-question-${id}`)
      }
    }

    await finishSession(page, /^submit exam$/i)
    await expect(page.getByText(/passed/i).first()).toBeVisible()

    const certificate = page.getByRole('link', { name: /view certificate/i })
    await expect(certificate).toBeVisible()
    const href = (await certificate.getAttribute('href')) ?? ''
    expect(href).toMatch(/\/certificates\/ANAT-[A-Z0-9]{4}-[A-Z0-9]{4}$/)

    // Verifiable by anyone, signed in or not.
    await context.clearCookies()
    await page.goto(href)
    await expect(page.getByText('Verified').first()).toBeVisible()
    await expect(page.getByText(/has passed the Heart exam/i)).toBeVisible()
  })
})

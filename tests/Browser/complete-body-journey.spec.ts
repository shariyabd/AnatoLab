import { readFileSync } from 'node:fs'
import { join } from 'node:path'
import { expect, test, type Browser, type Locator, type Page } from '@playwright/test'

/**
 * Handover 19 — the complete bilingual body journey, walked by one new student.
 *
 *   Home → switch language → log in → Dashboard (study plan) → Living Body:
 *   Rest → Run → Eat (watch the meal reach the stomach) → click the stomach →
 *   drawer → Let it speak (captions) → Explore the stomach → Body story →
 *   Health: peptic ulcer, compared with the healthy organ → Tutor: "how does
 *   the stomach work?" answered in the page's language with citations → Quiz
 *   me → practice → result and the examiner's debrief → a weak structure into
 *   flashcards → Review → Body Atlas → the knee joint → Explore in 3D → the
 *   dashboard now shows the practice.
 *
 * Walked in Bangla at desktop and phone width and in English at desktop. Every
 * label is read from the same lang/<locale>/ui catalog the page renders, so a
 * copy edit does not break a selector while a missing translation does.
 *
 * Each run registers its own student: the saved locale lives on the user row,
 * and a shared demo account is switched by whoever else is signed in to it.
 *
 * Requires the running app, a seeded database with the knowledge corpus
 * ingested per locale (KnowledgeCorpusSeeder, after the
 * add_locale_to_knowledge_documents migration) and the Vite build or dev
 * server:
 *
 *   APP_URL=http://127.0.0.1:8123 npx playwright test complete-body-journey
 *
 * Invariant 4 is checked on the wire: no response the browser receives in
 * either language carries an answer-key field.
 */

type Locale = 'en' | 'bn'
type Catalog = Record<string, string>

const LANG_DIR = join(process.cwd(), 'lang')
const PASSWORD = 'journey-password-123'
const ANSWER_KEY = /"(is_correct|correct_structure_id|correct_option_id|correct_sequence|rubric)"/

/** Seeded content names (database/seeders/data/body/**), per locale. */
const CONTENT: Record<Locale, { stomach: string; ulcer: string; knee: string; aiTitle: string }> = {
  en: {
    stomach: 'Stomach',
    ulcer: 'Peptic ulcer',
    knee: 'Knee Joint',
    aiTitle: 'AI practice: Stomach',
  },
  bn: {
    stomach: 'পাকস্থলী',
    ulcer: 'পেপটিক আলসার',
    knee: 'হাঁটুর অস্থিসন্ধি',
    aiTitle: 'AI অনুশীলন: পাকস্থলী',
  },
}

function flatten(prefix: string, value: unknown, out: Catalog): void {
  if (typeof value === 'string') {
    out[prefix] = value
    return
  }
  if (value !== null && typeof value === 'object') {
    for (const [key, child] of Object.entries(value)) flatten(`${prefix}.${key}`, child, out)
  }
}

function catalog(locale: Locale): Catalog {
  const out: Catalog = {}
  for (const ns of [
    'shell',
    'home',
    'auth',
    'coach',
    'living',
    'explore',
    'health',
    'tutor',
    'exams',
    'review',
    'atlas',
    'dashboard',
  ]) {
    flatten(ns, JSON.parse(readFileSync(join(LANG_DIR, locale, 'ui', `${ns}.json`), 'utf8')), out)
  }
  return out
}

/** The catalog line, with `{param}`s filled and the plural form picked. */
function translator(
  locale: Locale,
): (key: string, params?: Record<string, string | number>) => string {
  const lines = catalog(locale)
  return (key, params = {}) => {
    const line = lines[key]
    if (line === undefined) throw new Error(`missing catalog key ${key} (${locale})`)
    const forms = line.split('|')
    const count = typeof params.count === 'number' ? params.count : null
    const form =
      forms.length > 1 && count !== null ? (forms[count === 1 ? 0 : 1] ?? forms[0]) : forms[0]
    return (form ?? '').replace(/\{(\w+)\}/g, (_, name: string) =>
      String(params[name] ?? `{${name}}`),
    )
  }
}

const escape = (text: string): string => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

/** A rendered catalog line as a pattern, with its number written in either script. */
function catalogPattern(line: string, number: string): RegExp {
  return new RegExp(`^\\s*${escape(line).replace(number, '[\\d০-৯]+')}\\s*$`)
}

async function registerStudent(browser: Browser, baseURL: string, locale: Locale): Promise<string> {
  const email = `journey-${locale}-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`
  const context = await browser.newContext({ baseURL })
  const page = await context.newPage()
  await page.goto('/register')
  const token = decodeURIComponent(
    (await context.cookies()).find((cookie) => cookie.name === 'XSRF-TOKEN')?.value ?? '',
  )
  const response = await context.request.post('/register', {
    form: {
      name: 'Journey Student',
      email,
      password: PASSWORD,
      password_confirmation: PASSWORD,
      education_level: 'high_school',
      difficulty_preference: 'intermediate',
    },
    headers: { 'X-XSRF-TOKEN': token },
    maxRedirects: 0,
  })
  expect(response.status(), 'registration redirects').toBe(302)
  await context.close()
  return email
}

async function expectNoSidewaysScroll(page: Page, where: string): Promise<void> {
  const overflow = await page.evaluate(
    () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
  )
  expect(overflow, `horizontal overflow on ${where}`).toBeLessThanOrEqual(0)
}

/** The first of these that is visible (desktop and phone render different copies). */
async function firstVisible(locator: Locator): Promise<Locator> {
  await expect(locator.first()).toBeAttached()
  for (const candidate of await locator.all()) {
    if (await candidate.isVisible()) return candidate
  }
  return locator.first()
}

const RUNS: { locale: Locale; width: number; height: number }[] = [
  { locale: 'bn', width: 1440, height: 900 },
  { locale: 'bn', width: 390, height: 844 },
  { locale: 'en', width: 1440, height: 900 },
]

for (const run of RUNS) {
  test(`the complete body journey in ${run.locale} at ${String(run.width)}px`, async ({
    page,
    browser,
    baseURL,
  }) => {
    test.setTimeout(480_000)
    const phone = run.width < 1024
    const t = translator(run.locale)
    const names = CONTENT[run.locale]
    const email = await registerStudent(browser, baseURL ?? 'http://127.0.0.1:8000', run.locale)

    const pageErrors: string[] = []
    const answerKeys: string[] = []
    page.on('pageerror', (error) => pageErrors.push(error.message))
    page.on('response', async (response) => {
      const type = response.headers()['content-type'] ?? ''
      if (!type.includes('json') && !type.includes('html')) return
      const body = await response.text().catch(() => '')
      const leak = ANSWER_KEY.exec(body)
      if (leak) answerKeys.push(`${response.url()} → ${leak[1] ?? ''}`)
    })
    await page.context().routeWebSocket(/:5173\b/, () => undefined)
    await page.setViewportSize({ width: run.width, height: run.height })

    const html = page.locator('html')

    await test.step('home: switch the language first', async () => {
      await page.goto('/')
      if (run.locale === 'bn') {
        await (await firstVisible(page.locator('button[lang="bn"]'))).click()
      }
      await expect(html).toHaveAttribute('lang', run.locale)
      await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    })

    await test.step('log in', async () => {
      await page
        .getByRole('main')
        .getByRole('link', { name: t('home.hero.log_in') })
        .first()
        .click()
      await expect(page).toHaveURL(/\/login/)
      await page.locator('input[type="email"]').fill(email)
      await page.locator('input[type="password"]').fill(PASSWORD)
      await page.locator('form button[type="submit"]').click()
      await expect(page).toHaveURL(/\/dashboard/)
      await expect(html).toHaveAttribute('lang', run.locale)
    })

    await test.step('dashboard: the study plan, in the chosen language', async () => {
      await expect(page.getByRole('heading', { name: t('coach.heading') })).toBeVisible({
        timeout: 30_000,
      })
      if (phone) await expectNoSidewaysScroll(page, '/dashboard')
    })

    await test.step('living body: rest, run, then eat and watch the meal', async () => {
      await page.goto('/living-body')
      await expect(page.getByTestId('living-loading')).toHaveCount(0, { timeout: 180_000 })
      const heart = page.getByTestId('living-heart-rate')

      await page.getByTestId('living-scenario-rest').click()
      await expect(page.getByTestId('living-scenario-rest')).toHaveAttribute('aria-checked', 'true')
      await page.getByTestId('living-scenario-run').click()
      await expect(page.getByTestId('living-scenario-run')).toHaveAttribute('aria-checked', 'true')

      await page.getByTestId('living-scenario-eat').click()
      await expect(page.getByTestId('living-scenario-eat')).toHaveAttribute('aria-checked', 'true')
      // Faster, so the meal reaches the stomach sooner. The compact (phone)
      // bar has no speed control; the meal still arrives, just later.
      const faster = page.getByTestId('living-speed-up')
      if (await faster.isVisible()) for (let i = 0; i < 3; i++) await faster.click()
      if (phone) await page.getByTestId('living-tab-events').click()
      const stomachInFeed = page
        .getByTestId('living-feed-item')
        .getByRole('button', { name: new RegExp(escape(names.stomach)) })
        .first()
      await expect(stomachInFeed).toBeVisible({ timeout: 180_000 })
      if (!phone) await expect(heart).toBeVisible()
      if (phone) await expectNoSidewaysScroll(page, '/living-body')

      await test.step('click the stomach: the drawer opens and it speaks', async () => {
        await stomachInFeed.click()
        const drawer = page.getByTestId('living-organ-drawer')
        await expect(drawer).toBeVisible({ timeout: 30_000 })
        await expect(drawer).toContainText(names.stomach)
        await page.getByTestId('living-speak').click()
        const captions = page.getByTestId('living-captions')
        await expect(captions).toBeVisible()
        if (run.locale === 'bn') await expect(captions).toContainText(/[ঀ-৿]{3,}/)
        else await expect(captions).toContainText(/I am your stomach/i)
      })
    })

    await test.step('explore the stomach', async () => {
      await page
        .getByRole('link', { name: t('living.drawer.open_in_explore') })
        .first()
        .click()
      await expect(page).toHaveURL(/\/explore\/stomach/, { timeout: 30_000 })
      await expect(page.getByRole('heading', { level: 1 })).toContainText(names.stomach)
      await expect(html).toHaveAttribute('lang', run.locale)
    })

    await test.step('body story', async () => {
      await page.getByRole('tab', { name: t('explore.tabs.story') }).click()
      const story = page.getByRole('tabpanel')
      await expect(
        story.getByRole('heading', { name: t('explore.story.how_it_works') }),
      ).toBeVisible()
      await expect(
        story.getByRole('button', { name: t('explore.story.speak', { organ: names.stomach }) }),
      ).toBeVisible()
    })

    await test.step('health: peptic ulcer, compared with the healthy organ', async () => {
      await page.getByRole('tab', { name: t('explore.tabs.health') }).click()
      const health = page.getByRole('tabpanel')
      const ulcer = health.getByRole('button', { name: new RegExp(escape(names.ulcer)) }).first()
      await ulcer.click()
      await expect(ulcer).toHaveAttribute('aria-pressed', 'true')
      await health.getByRole('button', { name: t('health.compare') }).click()
      await expect(health.getByRole('button', { name: t('health.compare_stop') })).toHaveAttribute(
        'aria-pressed',
        'true',
      )
      if (phone) await expectNoSidewaysScroll(page, '/explore/stomach (health)')
    })

    await test.step('tutor: a grounded answer, with its sources', async () => {
      await page.getByRole('tab', { name: t('explore.tabs.tutor') }).click()
      const tutor = page.getByRole('tabpanel')
      const box = tutor.getByRole('textbox').first()
      await box.fill(
        run.locale === 'bn' ? 'পাকস্থলী কীভাবে কাজ করে?' : 'How does the stomach work?',
      )
      await box.press('Enter')
      const answer = tutor.locator('li[data-role="assistant"]').last()
      await expect(answer).toBeVisible({ timeout: 45_000 })
      if (run.locale === 'bn') await expect(answer).toContainText(/পাকস্থলী/)
      else await expect(answer).toContainText(/stomach/i)
      // Cited: the answer names its sources, and they open.
      const sources = answer
        .getByText(catalogPattern(t('tutor.message.sources', { count: 2 }), '2'))
        .or(answer.getByText(catalogPattern(t('tutor.message.sources', { count: 1 }), '1')))
      await expect(sources.first()).toBeVisible({ timeout: 15_000 })
    })

    await test.step('quiz me: an AI practice session on the stomach', async () => {
      const tutor = page.getByRole('tabpanel')
      await tutor
        .getByRole('button', { name: t('tutor.panel.quiz_me') })
        .last()
        .click()
      await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}$/i, { timeout: 45_000 })
      await expect(page.getByRole('heading', { level: 1 })).toContainText(names.aiTitle)
    })

    await test.step('practice: answer every question, then finish', async () => {
      const question = page.locator('section[aria-labelledby^="exam-question-"]').first()
      await expect(question).toBeVisible()
      const verdict = page.getByRole('status').filter({
        hasText: new RegExp(
          `^\\s*(${escape(t('exams.feedback.correct'))}|${escape(t('exams.feedback.not_quite'))})`,
        ),
      })

      for (let index = 0; index < 20; index++) {
        const heading = question.locator('h2').first()
        const before = await heading.innerText()
        const options = question.locator('button[aria-pressed]')
        if ((await options.count()) > 0) {
          // Alternate, so some answers are wrong and a weak structure appears.
          await options.nth(index % 2 === 0 ? 0 : Math.min(1, (await options.count()) - 1)).click()
        } else {
          await question
            .getByRole('textbox')
            .first()
            .fill(run.locale === 'bn' ? 'খাবার হজম করে' : 'it digests food')
          await question.getByRole('button', { name: t('exams.question.check') }).click()
        }
        await expect(verdict.first()).toBeVisible({ timeout: 15_000 })

        const next = page
          .getByRole('button', { name: new RegExp(`^${escape(t('exams.take.next'))}`) })
          .first()
        if (!(await next.isVisible()) || !(await next.isEnabled())) break
        await next.click()
        await expect(heading).not.toHaveText(before)
      }

      await page
        .getByRole('button', {
          name: new RegExp(
            `^(${escape(t('exams.take.finish'))}|${escape(t('exams.take.submit'))})$`,
          ),
        })
        .first()
        .click()
      const dialog = page.getByRole('dialog')
      await expect(dialog).toBeVisible()
      await dialog.getByRole('button', { name: t('exams.submit.finish') }).click()
      await expect(page).toHaveURL(/\/exams\/[0-9a-f-]{36}\/result$/i, { timeout: 45_000 })
    })

    await test.step("result and the examiner's debrief, in the chosen language", async () => {
      await expect(page.getByRole('heading', { name: t('exams.debrief.title') })).toBeVisible({
        timeout: 45_000,
      })
      await expect(html).toHaveAttribute('lang', run.locale)
      if (phone) await expectNoSidewaysScroll(page, 'the result page')
    })

    let addedCard = false
    await test.step('a weak structure goes into flashcards', async () => {
      const weak = page.getByRole('list', { name: t('exams.weak.label') })
      if (await weak.isVisible().catch(() => false)) {
        await weak
          .getByRole('button', { name: new RegExp(`^${escape(t('exams.weak.add'))}`) })
          .first()
          .click()
        await expect(
          weak
            .getByRole('button', { name: new RegExp(`^${escape(t('exams.weak.added'))}`) })
            .first(),
        ).toBeVisible({ timeout: 15_000 })
        addedCard = true
      } else {
        await expect(page.getByText(t('exams.result.no_weak_title'))).toBeVisible()
      }
    })

    await test.step('review the card', async () => {
      await page.goto('/review')
      await expect(page.getByRole('heading', { name: t('review.heading'), level: 1 })).toBeVisible()
      if (addedCard) {
        // The button also shows its keyboard shortcut, so match the label's start.
        const flip = page.getByRole('button', {
          name: new RegExp(`^${escape(t('review.card.show_answer'))}`),
        })
        await expect(flip).toBeVisible({ timeout: 20_000 })
        await flip.click()
        await page
          .getByRole('button', { name: new RegExp(`^${escape(t('review.grades.good'))}`) })
          .first()
          .click()
        await expect(page.getByText(t('review.summary.eyebrow'))).toBeVisible({ timeout: 15_000 })
      } else {
        await expect(
          page
            .getByText(t('review.empty.caught_up_title'))
            .or(page.getByText(t('review.empty.start_title')))
            .first(),
        ).toBeVisible({ timeout: 20_000 })
      }
    })

    await test.step('body atlas: the knee joint, then explore it in 3D', async () => {
      await page.goto('/atlas')
      await (
        await firstVisible(page.getByRole('tab', { name: t('atlas.panels.organs'), exact: true }))
      ).click()
      await page
        .locator('[data-testid="atlas-organ-knee-joint"] [data-testid="atlas-organ-select"]')
        .click()
      const card = page.getByTestId('atlas-organ-card')
      await expect(card).toBeVisible({ timeout: 30_000 })
      await expect(card.getByRole('heading', { level: 2 })).toContainText(names.knee)
      if (phone) await expectNoSidewaysScroll(page, '/atlas')
      await card.getByTestId('atlas-explore-link').click()
      await expect(page).toHaveURL(/\/explore\/knee-joint/, { timeout: 30_000 })
      await expect(page.getByRole('heading', { level: 1 })).toContainText(names.knee)
    })

    await test.step('the dashboard adapts: the practice heads the recent exams', async () => {
      await page.goto('/dashboard')
      await expect(page.getByRole('heading', { name: t('coach.heading') })).toBeVisible({
        timeout: 30_000,
      })
      await expect(
        page.getByRole('link', { name: new RegExp(escape(names.aiTitle)) }).first(),
      ).toBeVisible()
      await expect(html).toHaveAttribute('lang', run.locale)
      if (phone) await expectNoSidewaysScroll(page, '/dashboard (after practice)')
    })

    expect(answerKeys, 'answer-key fields on the wire').toEqual([])
    expect(pageErrors, 'uncaught page errors').toEqual([])
  })
}

import { expect, test, type Browser, type Page } from '@playwright/test'
import { useLocale } from './support/locale'

/**
 * Handover 44, phase 5 — the teacher and classroom journey, end to end:
 *
 *   1. an admin promotes a freshly registered account to teacher;
 *   2. that teacher creates a class and a published class lesson;
 *   3. a student joins with the class code;
 *   4. the student sees, and opens, the class lesson.
 *
 * Needs the seeded demo database (admin@anatolab.test / password):
 *
 *   php artisan migrate:fresh --seed --force
 *   php artisan serve --port=8123 &
 *   APP_URL=http://127.0.0.1:8123 npx playwright test teacher-classroom
 */

const ADMIN = { email: 'admin@anatolab.test', password: 'password' }
const PASSWORD = 'correct-horse-battery-staple'

test.describe.configure({ mode: 'serial' })

function uniqueEmail(prefix: string): string {
  return `${prefix}-${String(Date.now())}-${String(Math.floor(Math.random() * 1e6))}@example.test`
}

async function register(page: Page, name: string, email: string): Promise<void> {
  await page.goto('/register')
  await page.getByLabel('Name').fill(name)
  await page.getByLabel('Email').fill(email)
  await page.getByLabel(/^Password\b/).fill(PASSWORD)
  await page.getByLabel('Confirm password').fill(PASSWORD)
  await page.getByRole('button', { name: /register|create/i }).click()
  await expect(page).toHaveURL(/\/dashboard/)
  await useLocale(page, 'en')
}

async function signIn(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login')
  await page.getByRole('textbox', { name: /^email/i }).fill(email)
  await page.locator('#password, input[type="password"]').first().fill(password)
  await page.getByRole('button', { name: /^log in$/i }).click()
  await expect(page).not.toHaveURL(/\/login/)
  await useLocale(page, 'en')
}

async function newPage(browser: Browser): Promise<Page> {
  return (await browser.newContext()).newPage()
}

test('an admin promotes a teacher, who runs a class a student joins', async ({ browser }) => {
  const teacherEmail = uniqueEmail('teacher')
  const lessonSlug = `class-lesson-${String(Date.now())}`
  const lessonTitle = 'Our class: the four chambers'

  // A new account starts as a student and cannot reach /teach.
  const teacher = await newPage(browser)
  await register(teacher, 'Journey Teacher', teacherEmail)
  const blocked = await teacher.goto('/teach')
  expect(blocked?.status()).toBe(403)

  // 1. The admin promotes it.
  const admin = await newPage(browser)
  await signIn(admin, ADMIN.email, ADMIN.password)
  await admin.goto(`/admin/teachers?search=${encodeURIComponent(teacherEmail)}`)
  await admin.getByRole('button', { name: 'Make teacher' }).click()
  await expect(admin.getByText('Journey Teacher is now a teacher.')).toBeVisible()

  // 2. The teacher creates a class…
  await teacher.goto('/teach')
  await teacher.getByRole('link', { name: 'New class' }).click()
  await teacher.getByLabel('Class name').fill('Journey Biology')
  await teacher.getByRole('button', { name: 'Create class' }).click()
  await expect(teacher.getByRole('heading', { name: 'Journey Biology' })).toBeVisible()
  const code = (await teacher.getByTestId('join-code').innerText()).trim()
  expect(code).toMatch(/^[A-HJ-NP-Z2-9]{8}$/)

  // …and a published class lesson.
  await teacher.getByRole('link', { name: /Class lessons/ }).click()
  await teacher.getByRole('link', { name: 'New lesson' }).click()
  await teacher.getByLabel('Organ').selectOption({ index: 1 })
  await teacher.getByLabel('Status').selectOption('published')
  await teacher.getByLabel('Title', { exact: true }).fill(lessonTitle)
  await teacher.getByLabel('Slug').fill(lessonSlug)
  await teacher.getByLabel('Objective').fill('Name the four chambers of the heart.')
  await teacher.getByRole('button', { name: 'Add step' }).click()
  await teacher.locator('#lesson-step-0-title').fill('Two sides, four rooms')
  await teacher.locator('#lesson-step-0-body').fill('Two atria above, two ventricles below.')
  await teacher.getByRole('button', { name: 'Create lesson' }).click()
  await expect(teacher).toHaveURL(new RegExp(`/lessons/${lessonSlug}/edit$`))

  // 3. A student joins with the code.
  const student = await newPage(browser)
  await register(student, 'Journey Student', uniqueEmail('student'))

  // A class lesson is not reachable before joining.
  const before = await student.goto(`/lessons/${lessonSlug}`)
  expect(before?.status()).toBe(404)

  await student.goto('/classes/join')
  await student.getByLabel('Class code').fill(code.toLowerCase())
  await student.getByRole('button', { name: 'Join' }).click()
  await expect(student.getByText('You joined “Journey Biology”.')).toBeVisible()

  // 4. The student sees the class lesson and opens it.
  const card = student.getByTestId('student-class').filter({ hasText: 'Journey Biology' })
  await expect(card.getByText('Teacher: Journey Teacher')).toBeVisible()
  await card.getByRole('link', { name: lessonTitle }).click()
  await expect(student).toHaveURL(new RegExp(`/lessons/${lessonSlug}$`))
  await expect(student.getByText(lessonTitle).first()).toBeVisible()

  // The roster shows the student by name only.
  await teacher.goto('/teach')
  await teacher.getByRole('link', { name: /Journey Biology/ }).click()
  await expect(
    teacher.getByTestId('roster-row').filter({ hasText: 'Journey Student' }),
  ).toBeVisible()
})

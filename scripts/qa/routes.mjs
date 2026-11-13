/**
 * The route list the QA screenshot sweep walks (scripts/qa/screenshot-routes.mjs).
 *
 * Each entry:
 *   slug     — file name for the screenshot (scripts/qa/out/<viewport>/<slug>.png)
 *   as       — 'guest' | 'student' | 'admin': which signed-in context visits it
 *   path     — a literal path, or
 *   resolve  — async (page) => path | null, run once (student/admin context, desktop)
 *              to turn "the first lesson" into a concrete URL. Returning null marks
 *              the route "unresolved" in the report instead of crashing the run.
 *   expect   — expected HTTP status (default 200). The 404 probe sets 404.
 *
 * Routes that do not exist yet are fine: they are reported with their real status
 * (404) and the run continues.
 */

/** Read the Inertia page object from the current document. */
export async function inertiaPage(page) {
  return page.evaluate(() => {
    const el = document.querySelector('#app[data-page]')
    if (el) {
      try {
        return JSON.parse(el.getAttribute('data-page') ?? 'null')
      } catch {
        return null
      }
    }
    const script = document.querySelector('script[data-page]')
    if (script) {
      try {
        return JSON.parse(script.textContent ?? 'null')
      } catch {
        return null
      }
    }
    return null
  })
}

/**
 * First href on `indexPath` whose pathname is `<prefix>/<something>` (one segment deeper).
 * Links are how a student reaches the page, so that is what we resolve against.
 */
function firstChildLink(indexPath, prefix, exclude = []) {
  return async (page) => {
    const res = await page.goto(indexPath, { waitUntil: 'domcontentloaded' })
    if (!res || res.status() >= 400) return null
    await page.waitForLoadState('networkidle').catch(() => {})
    const hrefs = await page.$$eval('a[href]', (as) => as.map((a) => a.getAttribute('href') ?? ''))
    const re = new RegExp(`^(?:https?://[^/]+)?${prefix}/([a-z0-9-]+)/?(?:[?#].*)?$`, 'i')
    for (const href of hrefs) {
      const m = href.match(re)
      if (m && !exclude.includes(m[1])) return `${prefix}/${m[1]}`
    }
    return null
  }
}

/** /explore/heart?structure=<first structure id from the page's own props>. */
async function heartStructure(page) {
  const res = await page.goto('/explore/heart', { waitUntil: 'domcontentloaded' })
  if (!res || res.status() >= 400) return null
  const data = await inertiaPage(page)
  const organ = data?.props?.organ
  const list = organ?.structures?.data ?? organ?.structures ?? data?.props?.structures?.data ?? []
  const id = Array.isArray(list) && list.length > 0 ? list[0]?.id : null
  return id == null ? null : `/explore/heart?structure=${encodeURIComponent(String(id))}`
}

export const routes = [
  // Public / guest
  { slug: 'home', as: 'guest', path: '/' },
  { slug: 'login', as: 'guest', path: '/login' },
  { slug: 'register', as: 'guest', path: '/register' },
  { slug: 'attribution', as: 'guest', path: '/attribution' },
  { slug: 'design-tokens', as: 'guest', path: '/design-tokens' },
  { slug: 'not-found', as: 'guest', path: '/this-route-does-not-exist-qa', expect: 404 },

  // Student
  { slug: 'dashboard', as: 'student', path: '/dashboard' },
  { slug: 'explore', as: 'student', path: '/explore' },
  { slug: 'explore-heart', as: 'student', path: '/explore/heart' },
  { slug: 'explore-lungs', as: 'student', path: '/explore/lungs' },
  { slug: 'explore-heart-structure', as: 'student', resolve: heartStructure },
  { slug: 'atlas', as: 'student', path: '/atlas' },
  { slug: 'living-body', as: 'student', path: '/living-body' },
  { slug: 'explore-stomach', as: 'student', path: '/explore/stomach' },
  { slug: 'explore-knee-joint', as: 'student', path: '/explore/knee-joint' },
  { slug: 'explore-thyroid-gland', as: 'student', path: '/explore/thyroid-gland' },
  { slug: 'lessons', as: 'student', path: '/lessons' },
  { slug: 'lesson-first', as: 'student', resolve: firstChildLink('/lessons', '/lessons') },
  { slug: 'quizzes', as: 'student', path: '/quizzes' },
  { slug: 'quizzes-heart', as: 'student', path: '/quizzes/heart' },
  { slug: 'exams', as: 'student', path: '/exams' },
  { slug: 'review', as: 'student', path: '/review' },
  { slug: 'missions', as: 'student', path: '/missions' },
  { slug: 'mission-first', as: 'student', resolve: firstChildLink('/missions', '/missions') },
  { slug: 'simulations', as: 'student', path: '/simulations' },
  {
    slug: 'simulation-first',
    as: 'student',
    resolve: firstChildLink('/simulations', '/simulations'),
  },
  { slug: 'tutor', as: 'student', path: '/tutor' },
  { slug: 'student-404', as: 'student', path: '/explore/no-such-organ-qa', expect: 404 },

  // Admin
  { slug: 'admin', as: 'admin', path: '/admin' },
  { slug: 'admin-analytics', as: 'admin', path: '/admin/analytics' },
  { slug: 'admin-organs', as: 'admin', path: '/admin/organs' },
  { slug: 'admin-organs-create', as: 'admin', path: '/admin/organs/create' },
  { slug: 'admin-organ-heart-edit', as: 'admin', path: '/admin/organs/heart/edit' },
  { slug: 'admin-organ-heart-author', as: 'admin', path: '/admin/organs/heart/author' },
  { slug: 'admin-lessons', as: 'admin', path: '/admin/lessons' },
  { slug: 'admin-lessons-create', as: 'admin', path: '/admin/lessons/create' },
  { slug: 'admin-questions', as: 'admin', path: '/admin/questions' },
  { slug: 'admin-questions-review', as: 'admin', path: '/admin/questions/review' },
  { slug: 'admin-questions-create', as: 'admin', path: '/admin/questions/create' },
  { slug: 'admin-missions', as: 'admin', path: '/admin/missions' },
  { slug: 'admin-missions-create', as: 'admin', path: '/admin/missions/create' },
  { slug: 'admin-knowledge', as: 'admin', path: '/admin/knowledge' },
]

export const viewports = [
  { name: 'mobile', width: 360, height: 780 },
  { name: 'tablet', width: 820, height: 1180 },
  { name: 'desktop', width: 1440, height: 900 },
]

export const accounts = {
  student: { email: 'student@anatolab.test', password: 'password' },
  admin: { email: 'admin@anatolab.test', password: 'password' },
}

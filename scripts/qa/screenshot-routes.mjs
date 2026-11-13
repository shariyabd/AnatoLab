#!/usr/bin/env node
/**
 * QA screenshot sweep.
 *
 * Logs in through the real login form (student, and admin for /admin routes),
 * visits every route in scripts/qa/routes.mjs at three viewports, and records
 * per route/viewport: HTTP status, console errors, page errors, failed requests
 * (4xx/5xx or network failures), horizontal overflow and load time. Full-page
 * screenshots go to scripts/qa/out/<viewport>/<slug>.png; the whole run goes to
 * scripts/qa/out/report.json. A compact table is printed at the end.
 *
 * Usage:
 *   node scripts/qa/screenshot-routes.mjs [baseUrl] [options]
 *
 *   baseUrl                default $QA_BASE_URL or http://127.0.0.1:8123
 *   --only=slug,slug       only these route slugs
 *   --as=guest,student     only routes for these contexts
 *   --viewports=mobile,…   subset of mobile,tablet,desktop
 *   --delay=1500           extra settle delay (ms) after network idle, for WebGL
 *   --no-screenshots       record metrics only
 *   --headed               show the browser
 *   --allow-hmr            do NOT silence the Vite HMR websocket (see below)
 *
 * Built assets vs. the Vite dev server: Laravel serves whatever public/hot says.
 * If a Vite dev server is running (public/hot exists), pages load from it, and
 * every file another person saves triggers an HMR full reload mid-capture. By
 * default the sweep answers the HMR websocket with a silent stub so pages stay
 * put. Prefer scripts/qa/serve.sh + `npm run build` for a release-grade run.
 * `assetsFrom` in the report records which one was used.
 *
 * Exit code: 0 always unless the run itself failed (login broken, server down),
 * so the report is produced even when routes are broken. Use --strict to exit 1
 * when any route misses its expected status or throws a page error.
 */
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { chromium } from 'playwright'
import { accounts, routes as allRoutes, viewports as allViewports } from './routes.mjs'

const MAX_CAPTURE_HEIGHT = Number(process.env.QA_MAX_CAPTURE_HEIGHT ?? 7_500)
const here = dirname(fileURLToPath(import.meta.url))
const outDir = join(here, 'out')

// ---------------------------------------------------------------- args
const args = process.argv.slice(2)
const flag = (name) => {
  const hit = args.find((a) => a === `--${name}` || a.startsWith(`--${name}=`))
  if (!hit) return undefined
  return hit.includes('=') ? hit.slice(hit.indexOf('=') + 1) : true
}
const list = (v) =>
  typeof v === 'string'
    ? v
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean)
    : null

const baseUrl = (
  args.find((a) => !a.startsWith('--')) ??
  process.env.QA_BASE_URL ??
  'http://127.0.0.1:8123'
).replace(/\/$/, '')
const only = list(flag('only'))
const asFilter = list(flag('as'))
const vpFilter = list(flag('viewports'))
const settleDelay = Number(flag('delay') ?? 1500)
const takeShots = !flag('no-screenshots')
const strict = Boolean(flag('strict'))
const headed = Boolean(flag('headed'))
const allowHmr = Boolean(flag('allow-hmr'))

const routes = allRoutes.filter(
  (r) => (!only || only.includes(r.slug)) && (!asFilter || asFilter.includes(r.as)),
)
const viewports = allViewports.filter((v) => !vpFilter || vpFilter.includes(v.name))

// ---------------------------------------------------------------- helpers
function withTimeout(promise, ms, label) {
  let timer
  return Promise.race([
    promise,
    new Promise((_, reject) => {
      timer = setTimeout(() => reject(new Error(`${label} timed out after ${ms}ms`)), ms)
    }),
  ]).finally(() => clearTimeout(timer))
}

async function newContext(browser) {
  const context = await browser.newContext({ ignoreHTTPSErrors: true, reducedMotion: 'reduce' })
  context.setDefaultTimeout(20_000)
  context.setDefaultNavigationTimeout(45_000)
  if (!allowHmr) {
    // Accept the Vite HMR socket and never forward anything: no full reloads.
    await context.routeWebSocket(/:5173\b|vite-hmr|\/@vite\//, () => {})
  }
  return context
}

const loginLandings = []

async function login(context, who) {
  const { email, password } = accounts[who]
  const page = await context.newPage()
  try {
    await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle' })
    const emailField = page.locator('#email').or(page.getByLabel('Email')).first()
    const passwordField = page
      .locator('#password')
      .or(page.getByLabel('Password', { exact: true }))
      .first()
    await emailField.fill(email)
    await passwordField.fill(password)
    // Record what the landing page does right after sign-in: requests fired
    // across the login redirect are where stale-CSRF (419) bugs show up.
    const landing = { as: who, url: null, failedRequests: [], consoleErrors: [] }
    page.on('response', (res) => {
      if (res.status() >= 400)
        landing.failedRequests.push(
          `${res.status()} ${res.request().method()} ${res.url().replace(baseUrl, '')}`,
        )
    })
    page.on('console', (msg) => {
      if (msg.type() === 'error') landing.consoleErrors.push(msg.text().slice(0, 300))
    })
    await Promise.all([
      page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 20_000 }),
      page.getByRole('button', { name: /^log in$/i }).click(),
    ])
    await page.waitForLoadState('networkidle', { timeout: 15_000 }).catch(() => {})
    landing.url = page.url().replace(baseUrl, '')
    loginLandings.push(landing)
  } catch (err) {
    throw new Error(`Login as ${who} (${email}) failed: ${err.message}`)
  } finally {
    await page.close()
  }
}

async function resolvePaths(contexts) {
  const resolved = new Map()
  for (const route of routes) {
    if (route.path) {
      resolved.set(route.slug, route.path)
      continue
    }
    const ctx = contexts[route.as]
    const page = await ctx.newPage()
    page.setDefaultNavigationTimeout(30_000)
    // Resolvers use relative paths; give them the base.
    const goto = page.goto.bind(page)
    page.goto = (url, opts) => goto(url.startsWith('http') ? url : `${baseUrl}${url}`, opts)
    try {
      resolved.set(
        route.slug,
        (await withTimeout(route.resolve(page), 45_000, `resolve ${route.slug}`)) ?? null,
      )
    } catch (err) {
      console.warn(`  ! could not resolve ${route.slug}: ${err.message}`)
      resolved.set(route.slug, null)
    } finally {
      await page.close()
    }
  }
  return resolved
}

async function visit(context, route, path, viewport) {
  const page = await context.newPage()
  await page.setViewportSize({ width: viewport.width, height: viewport.height })

  const consoleErrors = []
  const pageErrors = []
  const failedRequests = []
  // Full document loads only (Inertia's pushState visits also fire framenavigated,
  // so that would over-count). >1 means the page reloaded itself.
  let documentLoads = 0
  page.on('load', () => {
    documentLoads += 1
  })

  const expected = route.expect ?? 200
  page.on('console', (msg) => {
    if (msg.type() !== 'error') return
    const text = msg.text()
    // The browser logs the document's own non-2xx status as a console error.
    // For a route that is *expected* to 404 that is the point, not a finding.
    const fromDocument = (msg.location()?.url ?? '').replace(baseUrl, '') === path
    if (fromDocument && expected >= 400 && text.includes(`status of ${expected}`)) return
    consoleErrors.push(text.slice(0, 300))
  })
  page.on('pageerror', (err) => pageErrors.push(String(err.message ?? err).slice(0, 300)))
  page.on('response', (res) => {
    if (res.status() >= 400)
      failedRequests.push(
        `${res.status()} ${res.request().method()} ${res.url().replace(baseUrl, '')}`,
      )
  })
  page.on('requestfailed', (req) => {
    const reason = req.failure()?.errorText ?? 'failed'
    if (reason.includes('ERR_ABORTED')) return // navigation / cancelled fetches
    failedRequests.push(`ERR ${req.method()} ${req.url().replace(baseUrl, '')} (${reason})`)
  })

  const started = Date.now()
  let status = null
  let finalUrl = null
  let navError = null
  let loadMs = null
  let overflow = null
  let hasLandmark = null
  let screenshot = null
  let screenshotNote = null
  let pageHeight = null
  let canvases = null
  let webglFallback = null
  let overflowCulprits = []

  const run = async () => {
    const res = await page.goto(`${baseUrl}${path}`, {
      waitUntil: 'domcontentloaded',
      timeout: 45_000,
    })
    status = res ? res.status() : null
    await page.waitForLoadState('networkidle', { timeout: 20_000 }).catch(() => {})
    loadMs = Date.now() - started
    const hasCanvas = (await page.locator('canvas').count()) > 0
    await page.waitForTimeout(hasCanvas ? settleDelay : Math.min(settleDelay, 400))
    finalUrl = page.url().replace(baseUrl, '')

    const metrics = await page.evaluate(() => ({
      scrollWidth: document.documentElement.scrollWidth,
      innerWidth: window.innerWidth,
      landmark: Boolean(document.querySelector('main, [role="main"], h1')),
      height: document.documentElement.scrollHeight,
      canvases: document.querySelectorAll('canvas').length,
      webglFallback: /cannot show 3D graphics/i.test(document.body?.innerText ?? ''),
      // The outermost elements poking past the right edge: where to look first.
      overflowCulprits:
        document.documentElement.scrollWidth <= window.innerWidth
          ? []
          : [...document.body.querySelectorAll('*')]
              .filter((el) => {
                const r = el.getBoundingClientRect()
                if (r.width === 0 || r.right <= window.innerWidth + 1) return false
                const parent = el.parentElement?.getBoundingClientRect()
                return !parent || parent.right <= window.innerWidth + 1
              })
              .slice(0, 3)
              .map((el) => {
                const cls =
                  typeof el.className === 'string'
                    ? el.className.trim().split(/\s+/).slice(0, 3).join('.')
                    : ''
                return `${el.tagName.toLowerCase()}${el.id ? `#${el.id}` : ''}${cls ? `.${cls}` : ''} (right=${Math.round(el.getBoundingClientRect().right)})`
              }),
    }))
    overflowCulprits = metrics.overflowCulprits
    canvases = metrics.canvases
    webglFallback = metrics.webglFallback
    pageHeight = metrics.height
    overflow =
      metrics.scrollWidth > metrics.innerWidth ? metrics.scrollWidth - metrics.innerWidth : 0
    hasLandmark = metrics.landmark

    if (takeShots) {
      const file = join(outDir, viewport.name, `${route.slug}.png`)
      mkdirSync(dirname(file), { recursive: true })
      // Chromium cannot capture very tall pages (seen at ~9000px+ with
      // swiftshader), and a failed attempt takes the GPU process down with it:
      // every later page in the run then shows the no-WebGL fallback. So never
      // attempt it — clip tall pages up front and say so in the report.
      if (pageHeight > MAX_CAPTURE_HEIGHT) {
        await page.screenshot({
          path: file,
          fullPage: true,
          clip: { x: 0, y: 0, width: viewport.width, height: MAX_CAPTURE_HEIGHT },
          timeout: 30_000,
        })
        screenshotNote = `page is ${pageHeight}px tall; clipped to ${MAX_CAPTURE_HEIGHT}px`
      } else {
        await page.screenshot({ path: file, fullPage: true, timeout: 30_000 })
      }
      screenshot = file.replace(`${here}/`, '')
    }
  }
  try {
    await withTimeout(run(), 120_000, `visit ${path}`)
  } catch (err) {
    navError = String(err.message ?? err)
      .split('\n')[0]
      .slice(0, 300)
  } finally {
    await page.close()
  }

  // The document's own 4xx is already in `status`; don't double-report it.
  const docEntry = `${status} GET ${path}`
  return {
    slug: route.slug,
    as: route.as,
    path,
    viewport: viewport.name,
    status,
    expected,
    ok: status === expected && pageErrors.length === 0 && !navError,
    finalUrl,
    loadMs,
    reloads: Math.max(0, documentLoads - 1),
    pageHeight,
    canvases,
    webglFallback,
    overflowCulprits,
    overflowPx: overflow,
    hasLandmark,
    consoleErrors,
    pageErrors,
    failedRequests: failedRequests.filter((r) => r !== docEntry),
    navError,
    screenshot,
    screenshotNote,
  }
}

// ---------------------------------------------------------------- run
async function main() {
  console.log(`QA sweep → ${baseUrl}  (${routes.length} routes × ${viewports.length} viewports)`)
  mkdirSync(outDir, { recursive: true })

  const browser = await chromium.launch({
    headless: !headed,
    args: [
      '--use-angle=swiftshader',
      '--enable-unsafe-swiftshader',
      '--ignore-gpu-blocklist',
      // After a few GPU context losses Chromium blocks WebGL for the whole origin
      // ("cannot show 3D graphics" on every later page). A sweep opens hundreds of
      // contexts, so turn that heuristic off.
      '--disable-domain-blocking-for-3d-apis',
      '--enable-webgl',
    ],
  })

  const needed = new Set(routes.map((r) => r.as))
  const contexts = {}
  for (const who of ['guest', 'student', 'admin']) {
    if (!needed.has(who)) continue
    contexts[who] = await newContext(browser)
    if (who !== 'guest') await login(contexts[who], who)
  }

  let assetsFrom = 'unknown'
  {
    const probe = await (Object.values(contexts)[0] ?? (await newContext(browser))).newPage()
    try {
      await probe.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' })
      const html = await probe.content()
      assetsFrom = /@vite\/client/.test(html)
        ? 'vite-dev-server (public/hot present)'
        : 'public/build'
    } catch {
      /* reported as unknown */
    } finally {
      await probe.close()
    }
  }
  console.log(
    `Assets from: ${assetsFrom}${!allowHmr && assetsFrom.startsWith('vite') ? ' — HMR websocket silenced' : ''}`,
  )

  const paths = await resolvePaths(contexts)
  const results = []

  for (const route of routes) {
    const path = paths.get(route.slug)
    if (!path) {
      for (const vp of viewports) {
        results.push({
          slug: route.slug,
          as: route.as,
          path: null,
          viewport: vp.name,
          status: null,
          expected: route.expect ?? 200,
          ok: false,
          navError: 'unresolved (index page missing or has no child links)',
          consoleErrors: [],
          pageErrors: [],
          failedRequests: [],
        })
      }
      continue
    }
    for (const vp of viewports) {
      const r = await visit(contexts[route.as], route, path, vp)
      results.push(r)
      process.stdout.write(r.ok ? '.' : 'x')
    }
  }
  process.stdout.write('\n')
  await browser.close()

  const report = {
    baseUrl,
    generatedAt: new Date().toISOString(),
    assetsFrom,
    loginLandings,
    viewports,
    summary: {
      visits: results.length,
      ok: results.filter((r) => r.ok).length,
      statusMismatch: results.filter((r) => r.status !== r.expected).length,
      withPageErrors: results.filter((r) => r.pageErrors.length > 0).length,
      withConsoleErrors: results.filter((r) => r.consoleErrors.length > 0).length,
      withFailedRequests: results.filter((r) => r.failedRequests.length > 0).length,
      withOverflow: results.filter((r) => (r.overflowPx ?? 0) > 0).length,
      withWebglFallback: results.filter((r) => r.webglFallback).length,
    },
    results,
  }
  writeFileSync(join(outDir, 'report.json'), JSON.stringify(report, null, 2))

  printTable(results)
  for (const l of loginLandings) {
    if (l.failedRequests.length || l.consoleErrors.length)
      console.log(`\n! after login as ${l.as} (landed on ${l.url}): ${l.failedRequests.join(', ')}`)
  }
  console.log(`\nSummary: ${JSON.stringify(report.summary)}`)
  console.log(`Report: ${join(outDir, 'report.json')}`)

  if (strict && report.summary.ok !== report.summary.visits) process.exitCode = 1
}

function printTable(results) {
  const bySlug = new Map()
  for (const r of results) {
    if (!bySlug.has(r.slug)) bySlug.set(r.slug, [])
    bySlug.get(r.slug).push(r)
  }
  const pad = (s, n) =>
    String(s ?? '')
      .padEnd(n)
      .slice(0, n)
  const rpad = (s, n) =>
    String(s ?? '')
      .padStart(n)
      .slice(-n)
  console.log(
    `\n${pad('route', 28)} ${pad('as', 7)} ${rpad('st', 4)} ${rpad('ms', 6)} ${rpad('cons', 4)} ${rpad('perr', 4)} ${rpad('req', 4)}  overflow(m/t/d)  note`,
  )
  console.log('-'.repeat(100))
  for (const [slug, rows] of bySlug) {
    const first = rows[0]
    const statuses = [...new Set(rows.map((r) => r.status))].join('/')
    const ms = Math.max(...rows.map((r) => r.loadMs ?? 0))
    const sum = (k) => rows.reduce((n, r) => n + (r[k]?.length ?? 0), 0)
    const ov = rows.map((r) => (r.overflowPx == null ? '-' : r.overflowPx)).join('/')
    const notes = []
    if (!rows.every((r) => r.status === r.expected)) notes.push(`expected ${first.expected}`)
    if (rows.some((r) => r.navError)) notes.push(rows.find((r) => r.navError).navError.slice(0, 50))
    if (rows.some((r) => r.hasLandmark === false)) notes.push('no h1/main')
    if (rows.some((r) => r.webglFallback)) notes.push('WebGL fallback shown')
    if (rows.some((r) => r.screenshotNote)) notes.push('screenshot clipped')
    if (rows.some((r) => (r.reloads ?? 0) > 0))
      notes.push(`reloads ${Math.max(...rows.map((r) => r.reloads ?? 0))}`)
    if (rows.some((r) => r.finalUrl && r.path && r.finalUrl !== r.path))
      notes.push(`→ ${rows.find((r) => r.finalUrl !== r.path).finalUrl}`)
    const mark = rows.every((r) => r.ok) ? ' ' : '!'
    console.log(
      `${mark}${pad(slug, 27)} ${pad(first.as, 7)} ${rpad(statuses, 4)} ${rpad(ms, 6)} ${rpad(sum('consoleErrors'), 4)} ${rpad(sum('pageErrors'), 4)} ${rpad(sum('failedRequests'), 4)}  ${pad(ov, 15)}  ${notes.join('; ')}`,
    )
  }
}

main().catch((err) => {
  console.error(err)
  process.exit(2)
})

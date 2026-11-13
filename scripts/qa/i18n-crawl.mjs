#!/usr/bin/env node
/**
 * Bangla i18n crawl — handover 19, wave C QA.
 *
 * Signs in (guest, student, admin), switches each context to Bangla through
 * POST /locale (exactly what the header EN / বাংলা switch does), then visits:
 *
 *   - every route in scripts/qa/routes.mjs (resolvers included),
 *   - /living-body (and each guided-tour picker entry),
 *   - /explore/<slug> for every organ in public/models/bp3d/manifest.json plus
 *     any other organ linked from /explore, clicking through EVERY panel tab
 *     (Overview, Structure, Body story, Health, Tutor) and opening the first
 *     structure and the first condition,
 *   - key dialogs: the command palette (Ctrl+K, with a query typed), the user
 *     menu, and the mobile navigation drawer at phone width.
 *
 * On every state it collects the visible text nodes (and the accessible
 * aria-label / title / placeholder / alt attributes) and reports:
 *
 *   untranslated  — a run of ≥ 2 consecutive Latin-letter words that is not in
 *                   parentheses (the glossary puts the English term there on
 *                   purpose), not under an element marked lang="en", and not
 *                   made only of allow-listed words (brands, units, codes,
 *                   Latin anatomical terms, proper names).
 *   missingKey    — a raw i18n key rendered as text ("explore.tabs.overview").
 *   englishUi     — text that equals an English catalog value whose Bangla is
 *                   missing, empty or identical (a UI fallback; catches single
 *                   words the 2-word rule cannot).
 *
 * Each unique finding is classified and located:
 *   ui-catalog    — the English text is a catalog value: fix lang/bn/ui/<ns>.json
 *   hardcoded     — the literal appears in resources/js or resources/views or
 *                   app/ (file:line given)
 *   content       — found in database seed data (content translation gap)
 *   unknown       — found nowhere literally (interpolated or database-only)
 *
 * Output: scripts/qa/out/i18n-report.json and a summary on stdout.
 *
 * Usage:
 *   node scripts/qa/i18n-crawl.mjs [baseUrl] [--only-organs=heart,lungs]
 *        [--skip-organs] [--skip-routes] [--as=guest,student,admin] [--headed]
 *
 * Side effect: switching language while signed in saves users.locale. The run
 * puts every account back to English when it finishes (also on failure).
 * Exit code 0 unless the run itself broke; --strict exits 1 when anything
 * outside the allow-list is found.
 */
import { execFileSync } from 'node:child_process'
import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs'
import { dirname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { chromium } from 'playwright'
import { accounts, routes as allRoutes } from './routes.mjs'

const here = dirname(fileURLToPath(import.meta.url))
const root = join(here, '..', '..')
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
const onlyOrgans = list(flag('only-organs'))
const skipOrgans = Boolean(flag('skip-organs'))
const skipRoutes = Boolean(flag('skip-routes'))
const asFilter = list(flag('as')) ?? ['guest', 'student', 'admin']
const headed = Boolean(flag('headed'))
const strict = Boolean(flag('strict'))

// ---------------------------------------------------------------- catalogs
const uiDir = (locale) => join(root, 'lang', locale, 'ui')
function flatten(obj, prefix, out) {
  for (const [k, v] of Object.entries(obj)) {
    const key = prefix ? `${prefix}.${k}` : k
    if (v !== null && typeof v === 'object') flatten(v, key, out)
    else out[key] = String(v)
  }
  return out
}
function loadCatalog(locale) {
  const out = {}
  if (!existsSync(uiDir(locale))) return out
  for (const file of readdirSync(uiDir(locale))) {
    if (!file.endsWith('.json')) continue
    const ns = file.replace(/\.json$/, '')
    flatten(JSON.parse(readFileSync(join(uiDir(locale), file), 'utf8')), ns, out)
  }
  return out
}
const enCatalog = loadCatalog('en')
const bnCatalog = loadCatalog('bn')
const namespaces = readdirSync(uiDir('en'))
  .filter((f) => f.endsWith('.json'))
  .map((f) => f.replace(/\.json$/, ''))

const hasLatin = (s) => /[A-Za-z]{2,}/.test(s)
/** Catalog keys whose Bangla is missing, empty, or still the English text. */
const catalogGaps = Object.entries(enCatalog)
  .filter(([key, en]) => hasLatin(en.replace(/\{[^}]*\}/g, '')))
  .filter(([key, en]) => !bnCatalog[key] || bnCatalog[key].trim() === '' || bnCatalog[key] === en)
  .map(([key, en]) => ({ key, en, bn: bnCatalog[key] ?? null }))
/** English value → keys, for the gaps only (what a Bangla page would fall back to). */
const fallbackByText = new Map()
for (const gap of catalogGaps) {
  for (const variant of gap.en.split('|')) {
    const text = variant
      .replace(/\{[^}]*\}/g, '')
      .replace(/\s+/g, ' ')
      .trim()
    if (text.length < 2 || !hasLatin(text)) continue
    if (!fallbackByText.has(text)) fallbackByText.set(text, [])
    fallbackByText.get(text).push(gap.key)
  }
}

// ---------------------------------------------------------------- allow-list
/**
 * Words that may legitimately stay in Latin script on a Bangla page. Matched
 * case-insensitively, word by word: a run is reported only when at least two
 * of its words are NOT here. Keep this list to real proper names, units,
 * codes and Latin anatomical terms — never ordinary English words.
 */
const ALLOW_WORDS = new Set(
  [
    // brands, products, projects, people-free proper names
    'AnatoLab',
    'BodyParts3D',
    'BodyParts',
    'DBCLS',
    'Tripo',
    'Tripo3D',
    'Three',
    'js',
    'WebGL',
    'Noto',
    'Sans',
    'Serif',
    'Bengali',
    'Fraunces',
    'Spectral',
    'Inter',
    'Google',
    'Fonts',
    'Laravel',
    'Vue',
    'Inertia',
    'GitHub',
    'Sketchfab',
    'Z-Anatomy',
    'Anthropic',
    'Claude',
    'OpenAI',
    'Chrome',
    'Safari',
    'Firefox',
    'Edge',
    'Android',
    'iOS',
    'macOS',
    'Windows',
    'glTF',
    'GLB',
    'FMA',
    'NCTB',
    'DOI',
    'API',
    'URL',
    'JSON',
    'CSV',
    'PDF',
    // licence identifiers
    'CC',
    'BY',
    'SA',
    'NC',
    'ND',
    'OFL',
    'SIL',
    'MIT',
    // units, vitals, codes
    'mmHg',
    'mg',
    'dL',
    'bpm',
    'SpO',
    'SpO₂',
    'CO',
    'CO₂',
    'O₂',
    'pH',
    'mL',
    'ml',
    'kg',
    'km',
    'cm',
    'mm',
    'kcal',
    'XP',
    'Hz',
    'kHz',
    'dB',
    'mmol',
    'L',
    'IU',
    'ECG',
    'EKG',
    'DNA',
    'RNA',
    'ATP',
    'ADH',
    'TSH',
    'HCl',
    'LDL',
    'HDL',
    'BMI',
    'Ctrl',
    'Cmd',
    'Esc',
    'Enter',
    'Tab',
    'Shift',
    'Alt',
    'EN',
    'BN',
    'SM-2',
    // hormone and lab abbreviations textbooks keep in Latin script
    'ACTH',
    'FSH',
    'LH',
    'GH',
    'T3',
    'T4',
    'GnRH',
    'PTH',
    'HCG',
    'hCG',
    'ANP',
    'LSD',
    'AI',
    // Latin anatomical terms that textbooks keep in Latin in both languages
    'musculus',
    'biceps',
    'triceps',
    'brachii',
    'femoris',
    'quadriceps',
    'gluteus',
    'maximus',
    'medius',
    'minimus',
    'rectus',
    'abdominis',
    'deltoid',
    'deltoideus',
    'pectoralis',
    'major',
    'minor',
    'latissimus',
    'dorsi',
    'trapezius',
    'sartorius',
    'gastrocnemius',
    'soleus',
    'tibialis',
    'anterior',
    'posterior',
    'longus',
    'brevis',
    'caput',
    'corpus',
    'callosum',
    'cor',
    'pulmo',
    'pulmones',
    'hepar',
    'ren',
    'renes',
    'lien',
    'splen',
    'ventriculus',
    'gaster',
    'vesica',
    'urinaria',
    'fellea',
    'biliaris',
    'uterus',
    'ovarium',
    'ovaria',
    'testis',
    'testes',
    'prostata',
    'glandula',
    'thyroidea',
    'thyroid',
    'suprarenalis',
    'suprarenales',
    'pancreas',
    'thymus',
    'encephalon',
    'cerebrum',
    'cerebellum',
    'medulla',
    'spinalis',
    'oblongata',
    'oculus',
    'bulbus',
    'oculi',
    'auris',
    'interna',
    'externa',
    'media',
    'nasus',
    'cavitas',
    'nasi',
    'larynx',
    'pharynx',
    'trachea',
    'oesophagus',
    'esophagus',
    'intestinum',
    'tenue',
    'crassum',
    'colon',
    'rectum',
    'duodenum',
    'jejunum',
    'ileum',
    'cutis',
    'dens',
    'dentes',
    'lingua',
    'cranium',
    'skeleton',
    'costae',
    'cavea',
    'thoracis',
    'columna',
    'vertebralis',
    'pelvis',
    'os',
    'ossa',
    'coxae',
    'femur',
    'tibia',
    'fibula',
    'humerus',
    'radius',
    'ulna',
    'scapula',
    'clavicula',
    'sternum',
    'patella',
    'articulatio',
    'genus',
    'manus',
    'pes',
    'nervus',
    'nervi',
    'vagus',
    'systema',
    'nervosum',
    'periphericum',
    'arteria',
    'arteriae',
    'vena',
    'venae',
    'cava',
    'aorta',
    'lymphaticum',
    'lymphatica',
    'nodi',
    'lymphoidei',
    'vasa',
    'sanguinea',
    'diaphragma',
    'mamma',
    'mammae',
    'glandulae',
    'mammaria',
    'hypophysis',
    'cerebri',
    'epiphysis',
    'pinealis',
    'palatina',
    'tonsilla',
    'tonsillae',
    'appendix',
    'vermiformis',
    'cordis',
    'ventriculi',
    'atrium',
    'dextrum',
    'sinistrum',
    'dexter',
    'sinister',
    'superior',
    'inferior',
    'lobus',
    'et',
    'de',
  ].map((w) => w.toLowerCase()),
)

/** Whole phrases allowed verbatim (licence and attribution strings). */
const ALLOW_PHRASES = [
  /Database Center for Life Science/i,
  /Creative Commons/i,
  /Attribution[- ]Share ?Alike/i,
  /Open Font License/i,
  /licensed under/i,
]

// ---------------------------------------------------------------- detection
const ENGLISH_FUNCTION_WORDS = new Set(
  'the a an and or of to in on at for with from by is are was be it its this that your you our how what why when which into as not no all'.split(
    ' ',
  ),
)
let italicLatin = 0
/** Latin digits that are codes, not quantities: licence versions, HTTP status codes. */
const DIGIT_ALLOW = [/CC BY(?:-SA)? \d/, /ত্রুটি \d{3}\b/]
// A word may lead with digits ("3D") so it is kept whole and judged as a code.
const WORD = /\d*[A-Za-z][A-Za-z0-9'’₂]*(?:[-.][A-Za-z0-9₂]+)*/g

/** Remove every (…) group, nested ones too, so glossary "(English)" asides are skipped. */
function stripParens(text) {
  let prev
  let s = text
  do {
    prev = s
    s = s.replace(/\([^()]*\)/g, ' ')
  } while (s !== prev)
  return s
}

/** Runs of ≥ 2 consecutive Latin words (only spaces / light punctuation between them). */
function latinRuns(text) {
  const s = stripParens(text)
  const runs = []
  const re =
    /(?<![A-Za-z0-9])\d*[A-Za-z][A-Za-z0-9'’₂]*(?:[-.][A-Za-z0-9₂]+)*(?:[ \t ,:;/&–—-]+\d*[A-Za-z][A-Za-z0-9'’₂]*(?:[-.][A-Za-z0-9₂]+)*)+/g
  for (const m of s.matchAll(re)) {
    const phrase = m[0].trim()
    const words = phrase.match(WORD) ?? []
    if (words.length < 2) continue
    if (ALLOW_PHRASES.some((r) => r.test(phrase))) continue
    const foreign = words.filter((w) => !ALLOW_WORDS.has(w.toLowerCase()))
    // Codes like "C1", "T12", "S1–S5" are not words.
    const realForeign = foreign.filter((w) => !/^[A-Z]{0,3}\d+[A-Za-z]?$/.test(w))
    if (realForeign.length < 2) continue
    runs.push(phrase)
  }
  return runs
}

const KEY_RE = new RegExp(
  `\\b(?:${namespaces.map((n) => n.replace(/-/g, '\\-')).join('|')})\\.[a-z0-9_]+(?:\\.[a-z0-9_]+)*\\b`,
  'g',
)
function missingKeys(text) {
  return [...text.matchAll(KEY_RE)]
    .map((m) => m[0])
    .filter((k) => !/\.(test|com|org|js|ts|glb|json|php)$/.test(k))
}

// ---------------------------------------------------------------- browser-side extraction
/** Runs in the page: visible text nodes + accessible attributes, with lang="en" marking. */
function extractInPage() {
  const SKIP = new Set([
    'SCRIPT',
    'STYLE',
    'NOSCRIPT',
    'TEMPLATE',
    'CODE',
    'PRE',
    'KBD',
    'SAMP',
    'svg',
    'SVG',
  ])
  const visible = (el) => {
    if (!el) return false
    if (typeof el.checkVisibility === 'function') {
      if (!el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })) return false
    }
    const r = el.getBoundingClientRect()
    return r.width > 0 && r.height > 0
  }
  const markedEnglish = (el) => {
    const hit = el.closest('[lang]')
    return hit
      ? hit.getAttribute('lang').toLowerCase().startsWith('en') && hit !== document.documentElement
      : false
  }
  const describe = (el) => {
    const parts = []
    let node = el
    for (let i = 0; node && node !== document.body && i < 4; i += 1) {
      let part = node.tagName.toLowerCase()
      if (node.id) part += `#${node.id}`
      else if (node.getAttribute('data-testid'))
        part += `[data-testid=${node.getAttribute('data-testid')}]`
      else if (node.getAttribute('role')) part += `[role=${node.getAttribute('role')}]`
      parts.unshift(part)
      node = node.parentElement
    }
    return parts.join(' > ')
  }
  const out = []
  const italic = (el) => getComputedStyle(el).fontStyle === 'italic'
  const segmentOf = (node) => {
    const el = node.parentElement
    if (!el || SKIP.has(el.tagName) || el.closest('code,pre,kbd,samp,script,style,svg')) return null
    if (!visible(el)) return null
    const text = node.nodeValue.replace(/\s+/g, ' ').trim()
    if (!text) return null
    return { text, english: markedEnglish(el), italic: italic(el) }
  }
  // Group text nodes by their block so "Hear its <b>story</b>" is judged
  // whole; English-marked (lang="en") and italic runs are kept apart — the
  // first is deliberate, the second is how Latin names are set.
  const blocks = new Map()
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT)
  for (let n = walker.nextNode(); n; n = walker.nextNode()) {
    const seg = segmentOf(n)
    if (!seg) continue
    const block =
      n.parentElement.closest(
        'p,li,button,a,h1,h2,h3,h4,h5,h6,label,td,th,dt,dd,figcaption,legend,summary,option',
      ) ?? n.parentElement
    if (!blocks.has(block)) blocks.set(block, [])
    blocks.get(block).push(seg)
  }
  const seen = new Set()
  const push = (item) => {
    const key = `${item.kind}\u0000${item.text}\u0000${item.where}`
    if (seen.has(key)) return
    seen.add(key)
    out.push(item)
  }
  for (const [block, segs] of blocks) {
    const where = describe(block)
    const plain = segs
      .filter((s) => !s.english && !s.italic)
      .map((s) => s.text)
      .join(' ')
      .trim()
    if (plain) push({ kind: 'text', text: plain, where, english: false, italic: false })
    for (const s of segs.filter((x) => x.english || x.italic)) {
      push({ kind: 'text', text: s.text, where, english: s.english, italic: s.italic })
    }
  }
  for (const el of document.querySelectorAll('[aria-label],[title],[placeholder],img[alt]')) {
    if (!visible(el) && !el.matches('[aria-label]')) continue
    if (el.closest('[aria-hidden="true"]')) continue
    for (const attr of ['aria-label', 'title', 'placeholder', 'alt']) {
      const v = el.getAttribute(attr)
      if (!v || !v.trim()) continue
      out.push({
        kind: attr,
        text: v.replace(/\s+/g, ' ').trim(),
        where: describe(el),
        english: markedEnglish(el),
      })
    }
  }
  let userName = null
  try {
    const el = document.querySelector('#app[data-page]')
    const data = el
      ? JSON.parse(el.getAttribute('data-page'))
      : JSON.parse(document.querySelector('script[data-page]')?.textContent ?? 'null')
    userName = data?.props?.auth?.user?.name ?? null
  } catch {
    userName = null
  }
  return {
    lang: document.documentElement.lang,
    title: document.title,
    userName,
    items: out,
  }
}

// ---------------------------------------------------------------- run state
const states = [] // { as, url, state, lang, counts }
const raw = [] // { type, text, as, url, state, where, kind }
const errors = []

function analyse(as, url, state, snapshot) {
  const found = { untranslated: 0, missingKey: 0, englishUi: 0 }
  for (const item of snapshot.items) {
    for (const k of missingKeys(item.text)) {
      raw.push({ type: 'missingKey', text: k, as, url, state, where: item.where, kind: item.kind })
      found.missingKey += 1
    }
    if (item.english) continue
    // The signed-in user's own name (and initials) and e-mail addresses are data, not UI.
    let text = item.text.replace(/\S+@\S+\.\S+/g, ' ')
    if (snapshot.userName) {
      const initials = snapshot.userName
        .split(/\s+/)
        .map((w) => w[0] ?? '')
        .join('')
      text = text
        .split(snapshot.userName)
        .join(' ')
        .replace(new RegExp(`\\b${initials}\\b`, 'g'), ' ')
    }
    // File paths ("models/heart.glb") are data.
    text = text.replace(/\S*\/\S*\.(?:glb|gltf|png|jpe?g|webp|json|md|pdf)\b/g, ' ')
    const runs = latinRuns(text)
    // Bangla pages use Bangla digits: a free-standing Latin number in Bangla prose
    // means a raw number bypassed n(). Codes such as C1, 3D, CO₂ or SM-2 are fine.
    if (
      !item.italic &&
      item.kind === 'text' &&
      /[\u0980-\u09FF]/.test(text) &&
      !DIGIT_ALLOW.some((re) => re.test(text))
    ) {
      for (const m of text.matchAll(
        /(?<![A-Za-z0-9₀-₉.\-/:])\d+(?:[.,]\d+)*(?![A-Za-z0-9₀-₉\-/])/g,
      )) {
        raw.push({
          type: 'latinDigits',
          text: text.slice(0, 120),
          digit: m[0],
          context: text.slice(0, 200),
          as,
          url,
          state,
          where: item.where,
          kind: item.kind,
        })
        found.latinDigits = (found.latinDigits ?? 0) + 1
      }
    }
    if (item.italic) {
      // Italic is how Latin names are set: allowed when no English function word is in it.
      const latin = runs.filter(
        (r) => !(r.match(WORD) ?? []).some((w) => ENGLISH_FUNCTION_WORDS.has(w.toLowerCase())),
      )
      italicLatin += latin.length
      runs.splice(0, runs.length, ...runs.filter((r) => !latin.includes(r)))
    }
    for (const run of runs) {
      raw.push({
        type: 'untranslated',
        text: run,
        context: item.text.slice(0, 200),
        as,
        url,
        state,
        where: item.where,
        kind: item.kind,
      })
      found.untranslated += 1
    }
    const bare = text.replace(/\s+/g, ' ').trim()
    if (
      fallbackByText.has(bare) &&
      latinRuns(bare).length === 0 &&
      !ALLOW_WORDS.has(bare.toLowerCase())
    ) {
      raw.push({
        type: 'englishUi',
        text: bare,
        as,
        url,
        state,
        where: item.where,
        kind: item.kind,
        keys: fallbackByText.get(bare),
      })
      found.englishUi += 1
    }
  }
  states.push({ as, url, state, lang: snapshot.lang, ...found })
  if (snapshot.lang !== 'bn')
    errors.push(`${as} ${url} [${state}] rendered with <html lang="${snapshot.lang}">`)
}

/**
 * Run one page's walk; if another run flipped the shared account back to
 * English part-way (any state rendered lang != bn), drop what it recorded,
 * switch to Bangla again and walk it once more.
 */
async function withBangla(context, label, fn) {
  for (let attempt = 0; attempt < 3; attempt += 1) {
    const s0 = states.length
    const r0 = raw.length
    const e0 = errors.length
    await fn()
    if (states.slice(s0).every((s) => s.lang === 'bn')) return
    states.length = s0
    raw.length = r0
    errors.length = e0
    relocalised += 1
    await setLocale(context, 'bn')
  }
  errors.push(`${label}: kept rendering in English (account switched back by another run)`)
}

async function snap(page, as, state) {
  await page.waitForTimeout(150)
  const url = page.url().replace(baseUrl, '')
  try {
    analyse(as, url, state, await page.evaluate(extractInPage))
  } catch (err) {
    errors.push(`${as} ${url} [${state}] extract failed: ${err.message}`)
  }
}

// ---------------------------------------------------------------- helpers
async function newContext(browser, viewport = { width: 1440, height: 900 }) {
  const context = await browser.newContext({
    ignoreHTTPSErrors: true,
    reducedMotion: 'reduce',
    viewport,
  })
  context.setDefaultTimeout(15_000)
  context.setDefaultNavigationTimeout(45_000)
  await context.routeWebSocket(/:5173\b|vite-hmr|\/@vite\//, () => {})
  return context
}

async function login(context, who) {
  const { email, password } = accounts[who]
  const page = await context.newPage()
  try {
    await page.goto(`${baseUrl}/login`, { waitUntil: 'networkidle' })
    await page.locator('#email').first().fill(email)
    await page.locator('#password').first().fill(password)
    await Promise.all([
      page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 20_000 }),
      page.locator('form button[type="submit"]').first().click(),
    ])
  } finally {
    await page.close()
  }
}

/** POST /locale with the XSRF token — what the header switch does. */
async function setLocale(context, locale) {
  const page = await context.newPage()
  try {
    await page.goto(`${baseUrl}/attribution`, { waitUntil: 'domcontentloaded' })
    const status = await page.evaluate(async (loc) => {
      const raw = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
      const token = raw ? decodeURIComponent(raw.slice('XSRF-TOKEN='.length)) : ''
      const res = await fetch('/locale', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-XSRF-TOKEN': token,
        },
        body: JSON.stringify({ locale: loc }),
      })
      return res.status
    }, locale)
    if (status >= 400) throw new Error(`POST /locale ${locale} → ${status}`)
  } finally {
    await page.close()
  }
}

async function goto(page, path, retry = true) {
  const res = await page.goto(`${baseUrl}${path}`, {
    waitUntil: 'domcontentloaded',
    timeout: 45_000,
  })
  await page.waitForLoadState('networkidle', { timeout: 12_000 }).catch(() => {})
  await page.waitForTimeout(350)
  // The dev accounts are shared with other runs: if someone switched this user
  // back to English meanwhile, switch again and reload rather than report noise.
  const lang = await page.evaluate(() => document.documentElement.lang).catch(() => 'bn')
  if (retry && lang !== 'bn') {
    relocalised += 1
    await setLocale(page.context(), 'bn')
    return goto(page, path, false)
  }
  return res ? res.status() : null
}
let relocalised = 0

/** Click through every tab of every visible tablist, snapshotting each. */
async function walkTabs(page, as, prefix, onTab) {
  const lists = page.locator('[role="tablist"]')
  const count = await lists.count()
  for (let l = 0; l < count; l += 1) {
    const list = lists.nth(l)
    if (!(await list.isVisible().catch(() => false))) continue
    const tabs = list.locator('[role="tab"]')
    const n = await tabs.count()
    for (let i = 0; i < n; i += 1) {
      const tab = tabs.nth(i)
      if (!(await tab.isVisible().catch(() => false))) continue
      const id = (await tab.getAttribute('id')) ?? `${l}-${i}`
      try {
        // A stage overlay (callout, compare divider) can sit over the tab strip
        // after the previous tab's action; press Escape, then force the click.
        await tab.click({ timeout: 5_000 }).catch(async () => {
          await page.keyboard.press('Escape').catch(() => {})
          await tab.click({ timeout: 5_000, force: true })
        })
        await page.waitForTimeout(400)
        await page.waitForLoadState('networkidle', { timeout: 5_000 }).catch(() => {})
        await snap(page, as, `${prefix}tab:${id}`)
        if (onTab) await onTab(id)
      } catch (err) {
        errors.push(
          `${as} ${page.url().replace(baseUrl, '')} tab ${id}: ${err.message.split('\n')[0]}`,
        )
      }
    }
  }
}

async function tryClick(page, locator, as, state, settle = 500) {
  try {
    const target = locator.first()
    if (!(await target.isVisible().catch(() => false))) return false
    await target
      .click({ timeout: 5_000 })
      .catch(() => target.click({ timeout: 5_000, force: true }))
    await page.waitForTimeout(settle)
    await snap(page, as, state)
    return true
  } catch (err) {
    errors.push(
      `${as} ${page.url().replace(baseUrl, '')} [${state}]: ${err.message.split('\n')[0]}`,
    )
    return false
  }
}

async function explorePage(page, as, slug) {
  const status = await goto(page, `/explore/${slug}`)
  if (status !== 200) {
    errors.push(`${as} /explore/${slug} → ${status}`)
    return
  }
  await page.waitForTimeout(600)
  await snap(page, as, 'load')
  await walkTabs(page, as, '', async (tabId) => {
    if (tabId.endsWith('-tab-structure')) {
      const panel = page.locator(`[id$="-panel-structure"]`)
      await tryClick(page, panel.locator('ul button, li button'), as, 'structure:first')
    }
    if (tabId.endsWith('-tab-health')) {
      const panel = page.locator(`[id$="-panel-health"]`)
      await tryClick(page, panel.locator('li button, ul button'), as, 'health:first-condition', 800)
    }
  })
}

async function dialogs(context, as) {
  const page = await context.newPage()
  try {
    await goto(page, '/dashboard')
    // Command palette: open, type, look at results and the empty state.
    await page.keyboard.press('Control+k')
    await page.waitForTimeout(400)
    await snap(page, as, 'dialog:palette')
    await page.keyboard.type('hea')
    await page.waitForTimeout(900)
    await snap(page, as, 'dialog:palette-query')
    await page.keyboard.type('zzzzqx')
    await page.waitForTimeout(900)
    await snap(page, as, 'dialog:palette-empty')
    await page.keyboard.press('Escape')
    // User menu.
    await tryClick(page, page.locator('button[aria-haspopup="menu"]'), as, 'dialog:user-menu')
    await page.keyboard.press('Escape')
  } catch (err) {
    errors.push(`${as} dialogs: ${err.message.split('\n')[0]}`)
  } finally {
    await page.close()
  }
}

async function mobileDrawer(browser, storageState, as) {
  const context = await browser.newContext({
    viewport: { width: 390, height: 844 },
    storageState,
    reducedMotion: 'reduce',
  })
  await context.routeWebSocket(/:5173\b|vite-hmr|\/@vite\//, () => {})
  const page = await context.newPage()
  try {
    await goto(page, as === 'guest' ? '/' : '/dashboard')
    await snap(page, as, 'mobile:load')
    const opener = page
      .locator('header button[aria-controls], header button[aria-expanded]')
      .filter({ hasNot: page.locator('[aria-haspopup="menu"]') })
    const n = await opener.count()
    for (let i = 0; i < n; i += 1) {
      const b = opener.nth(i)
      if (!(await b.isVisible().catch(() => false))) continue
      await b.click().catch(() => {})
      await page.waitForTimeout(500)
      if (
        await page
          .locator('[role="dialog"]')
          .first()
          .isVisible()
          .catch(() => false)
      ) {
        await snap(page, as, 'mobile:drawer')
        break
      }
    }
  } catch (err) {
    errors.push(`${as} mobile drawer: ${err.message.split('\n')[0]}`)
  } finally {
    await context.close()
  }
}

async function livingBody(page, as) {
  const status = await goto(page, '/living-body')
  if (status !== 200) {
    errors.push(`${as} /living-body → ${status}`)
    return
  }
  await page.waitForTimeout(1500)
  await snap(page, as, 'load')
  await walkTabs(page, as, '')
  // Each scenario (radio group) and the first guided tour.
  const radios = page.locator('[role="radio"]')
  const n = await radios.count()
  for (let i = 0; i < n; i += 1) {
    const r = radios.nth(i)
    if (!(await r.isVisible().catch(() => false))) continue
    await r.click({ timeout: 4_000 }).catch(() => {})
    await page.waitForTimeout(700)
    await snap(page, as, `scenario:${i}`)
  }
  await tryClick(page, page.locator('[data-testid^="living-tour-"]'), as, 'tour:first', 1200)
}

// ---------------------------------------------------------------- organ list
async function organSlugs(page) {
  const slugs = new Set()
  try {
    const manifest = JSON.parse(
      readFileSync(join(root, 'public/models/bp3d/manifest.json'), 'utf8'),
    )
    for (const o of manifest.organs ?? []) slugs.add(o.slug)
  } catch {
    /* no manifest */
  }
  await goto(page, '/explore')
  const hrefs = await page.$$eval('a[href]', (as) => as.map((a) => a.getAttribute('href') ?? ''))
  for (const h of hrefs) {
    const m = h.match(/^(?:https?:\/\/[^/]+)?\/explore\/([a-z0-9-]+)\/?(?:[?#].*)?$/)
    if (m) slugs.add(m[1])
  }
  return [...slugs].sort()
}

// ---------------------------------------------------------------- locate
const SOURCE_DIRS = ['resources/js', 'resources/views', 'app']
function grepLiteral(text, dirs) {
  try {
    const out = execFileSync(
      'grep',
      [
        '-rnF',
        '--exclude=*.test.ts',
        '--exclude=*.spec.ts',
        '--exclude-dir=testing',
        '--',
        text,
        ...dirs.map((d) => join(root, d)),
      ],
      { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 },
    )
    return (
      out
        .split('\n')
        .filter(Boolean)
        // A hit inside a doc comment is not where the string comes from.
        .filter((line) => !/^\s*(?:\*|\/\/|\/\*|#)/.test(line.split(':').slice(2).join(':')))
        .map((line) => {
          const [file, ln] = line.split(':')
          return `${relative(root, file)}:${ln}`
        })
        .slice(0, 5)
    )
  } catch {
    return []
  }
}
/**
 * Pages whose English is by design, reported under `exempt` rather than as
 * findings: /design-tokens is the design-system specimen sheet (type ramps and
 * sample copy quoted from theme.css / palette.ts), not a learner page.
 */
const EXEMPT_URLS = [/^\/design-tokens\b/]
function classify(finding) {
  if (finding.exempt === true) {
    return { category: 'exempt', where: ['design-tokens specimen page'] }
  }
  if (finding.type === 'missingKey') {
    return {
      category: enCatalog[finding.text] ? 'missing-in-shared-messages' : 'missing-key',
      where: [],
    }
  }
  if (finding.type === 'latinDigits') return { category: 'digits', where: [] }
  if (finding.type === 'englishUi')
    return {
      category: 'ui-catalog',
      where: finding.keys.map((k) => `lang/bn/ui/${k.split('.')[0]}.json → ${k}`),
    }
  const catalogKeys = Object.entries(enCatalog)
    .filter(([, v]) => v.includes(finding.text))
    .map(([k]) => k)
  if (catalogKeys.length > 0) {
    return {
      category: 'ui-catalog',
      where: catalogKeys
        .slice(0, 5)
        .map(
          (k) =>
            `lang/{en,bn}/ui/${k.split('.')[0]}.json → ${k} (bn: ${JSON.stringify((bnCatalog[k] ?? '').slice(0, 60))})`,
        ),
    }
  }
  const src = grepLiteral(finding.text, SOURCE_DIRS)
  if (src.length > 0) return { category: 'hardcoded', where: src }
  const content = grepLiteral(finding.text, ['database/seeders'])
  if (content.length > 0) return { category: 'content', where: content }
  return { category: 'unknown', where: [] }
}

// ---------------------------------------------------------------- main
async function main() {
  const browser = await chromium.launch({
    headless: !headed,
    args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'],
  })
  const contexts = {}
  const started = Date.now()
  try {
    for (const who of asFilter) {
      const ctx = await newContext(browser)
      if (who !== 'guest') await login(ctx, who)
      await setLocale(ctx, 'bn')
      contexts[who] = ctx
    }

    // Routes from routes.mjs.
    if (!skipRoutes) {
      for (const route of allRoutes) {
        const ctx = contexts[route.as]
        if (!ctx) continue
        const page = await ctx.newPage()
        try {
          let path = route.path
          if (!path && route.resolve) {
            const goto0 = page.goto.bind(page)
            page.goto = (url, opts) =>
              goto0(url.startsWith('http') ? url : `${baseUrl}${url}`, opts)
            path = await route.resolve(page).catch(() => null)
            page.goto = goto0
          }
          if (!path) {
            errors.push(`${route.as} ${route.slug}: unresolved`)
            continue
          }
          if (/^\/explore\/[a-z0-9-]+$/.test(path) && route.slug !== 'student-404') continue // walked below
          await withBangla(ctx, `${route.as} ${path}`, async () => {
            const status = await goto(page, path)
            if (status !== (route.expect ?? 200))
              errors.push(`${route.as} ${path} → ${status} (expected ${route.expect ?? 200})`)
            await snap(page, route.as, 'load')
            await walkTabs(page, route.as, '')
          })
          process.stdout.write('.')
        } catch (err) {
          errors.push(`${route.as} ${route.slug}: ${err.message.split('\n')[0]}`)
        } finally {
          await page.close()
        }
      }
      for (const who of Object.keys(contexts)) {
        if (who === 'guest') continue
        await dialogs(contexts[who], who)
      }
      for (const who of Object.keys(contexts)) {
        await mobileDrawer(browser, await contexts[who].storageState(), who)
      }
      if (contexts.student) {
        const page = await contexts.student.newPage()
        try {
          await withBangla(contexts.student, 'student /living-body', () =>
            livingBody(page, 'student'),
          )
        } catch (err) {
          errors.push(`student /living-body: ${err.message.split('\n')[0]}`)
        } finally {
          await page.close()
        }
      }
      process.stdout.write('\n')
    }

    // Every organ, every Explore tab.
    if (!skipOrgans && contexts.student) {
      const probe = await contexts.student.newPage()
      const slugs = onlyOrgans ?? (await organSlugs(probe))
      await probe.close()
      console.log(`Explore: ${slugs.length} organs`)
      for (const slug of slugs) {
        const page = await contexts.student.newPage()
        try {
          await withBangla(contexts.student, `student /explore/${slug}`, () =>
            explorePage(page, 'student', slug),
          )
          process.stdout.write('o')
        } catch (err) {
          errors.push(`student /explore/${slug}: ${err.message.split('\n')[0]}`)
        } finally {
          await page.close()
        }
      }
      process.stdout.write('\n')
    }
  } finally {
    // Put signed-in accounts back to English: users.locale is shared dev state.
    for (const [who, ctx] of Object.entries(contexts)) {
      if (who !== 'guest')
        await setLocale(ctx, 'en').catch((e) => errors.push(`reset locale ${who}: ${e.message}`))
      await ctx.close().catch(() => {})
    }
    await browser.close()
  }

  // ---------------------------------------------------------------- report
  const unique = new Map()
  for (const f of raw) {
    const key = `${f.type}\u0000${f.text}`
    if (!unique.has(key))
      unique.set(key, {
        type: f.type,
        text: f.text,
        kind: f.kind,
        keys: f.keys,
        context: f.context,
        occurrences: [],
      })
    const u = unique.get(key)
    if (u.occurrences.length < 6) u.occurrences.push(`${f.as} ${f.url} [${f.state}] ${f.where}`)
    u.urls = [...new Set([...(u.urls ?? []), f.url.split('?')[0]])]
    if (!EXEMPT_URLS.some((re) => re.test(f.url))) u.exempt = false
    else if (u.exempt === undefined) u.exempt = true
    u.count = (u.count ?? 0) + 1
  }
  const findings = [...unique.values()].map((f) => ({ ...f, ...classify(f) }))
  findings.sort((a, b) => a.category.localeCompare(b.category) || b.count - a.count)
  const byCategory = {}
  for (const f of findings) byCategory[f.category] = (byCategory[f.category] ?? 0) + 1
  const byType = {}
  for (const f of findings) byType[f.type] = (byType[f.type] ?? 0) + 1

  const report = {
    generatedAt: new Date().toISOString(),
    baseUrl,
    durationSeconds: Math.round((Date.now() - started) / 1000),
    statesVisited: states.length,
    urlsVisited: new Set(states.map((s) => s.url.split('?')[0])).size,
    summary: {
      relocalised,
      italicLatinAllowed: italicLatin,
      uniqueFindings: findings.length,
      byType,
      byCategory,
      catalogGaps: catalogGaps.length,
      errors: errors.length,
    },
    catalogGaps,
    findings,
    errors,
    states,
  }
  mkdirSync(outDir, { recursive: true })
  writeFileSync(join(outDir, 'i18n-report.json'), `${JSON.stringify(report, null, 2)}\n`)

  console.log(
    `\ni18n crawl — ${report.statesVisited} states on ${report.urlsVisited} URLs in ${report.durationSeconds}s`,
  )
  console.log(`catalog gaps (bn missing/empty/identical): ${catalogGaps.length}`)
  console.log(`unique findings: ${findings.length}`, byType, byCategory)
  for (const f of findings.slice(0, 80)) {
    console.log(
      `  [${f.category}] ${f.type} ×${f.count}: ${JSON.stringify(f.text).slice(0, 90)}  ← ${(f.where[0] ?? f.occurrences[0] ?? '').slice(0, 110)}`,
    )
  }
  if (findings.length > 80)
    console.log(`  … ${findings.length - 80} more in scripts/qa/out/i18n-report.json`)
  if (errors.length) {
    console.log(`run errors (${errors.length}):`)
    for (const e of errors.slice(0, 30)) console.log(`  ! ${e}`)
  }
  console.log(`report: ${relative(process.cwd(), join(outDir, 'i18n-report.json'))}`)
  if (strict && findings.some((f) => f.category !== 'exempt')) process.exitCode = 1
}

main().catch((err) => {
  console.error(err)
  process.exit(2)
})

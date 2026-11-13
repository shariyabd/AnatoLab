#!/usr/bin/env node
/**
 * Bangla editorial lint — handover 19 (lane C6).
 *
 * Reads every Bangla string AnatoLab ships and reports what breaks the house
 * style in lang/bn-glossary.json (`style`):
 *
 *   lang/bn/ui/*.json                      UI catalogs (compared with lang/en/ui)
 *   lang/bn/*.php                          Laravel catalogs (compared with lang/en when present)
 *   database/seeders/data/body/*\/bn.php   organ content (and _shared)
 *
 * Checks
 *   empty            an empty value (a UI catalog reads it as "not translated yet")
 *   glossary         a variant the glossary replaces (`avoid` lists, matched in any
 *                    inflection), the spelling / register / address rules in `style`,
 *                    and organ, structure and body-system names that differ from
 *                    the glossary entry for that slug
 *   latin-digit      a Latin digit in Bangla text, outside a code such as C1, T12, CO₂,
 *                    B12, a {placeholder}, a Laravel :param or plural markup ({0}, [1,*])
 *   english          a leftover English sentence (3+ Latin words in a row outside
 *                    parentheses and quotes, at least two of them lower-case, so
 *                    acronym lists pass), or a whole value in English
 *   params           {name} / :name placeholders differ from the English twin, or the
 *                    Bangla file has a key the English one does not
 *   plural           the one|other shape differs from the English twin
 *   punctuation      a full stop after Bangla instead of the দাঁড়ি (abbreviations such
 *                    as ই. কোলাই and numbered headings pass), a space before । ? !,
 *                    a দাঁড়ি glued to the next word, a doubled end mark, straight
 *                    quotes around Bangla, or "|" used as a দাঁড়ি in content
 *
 * Answer-matching lists (rubric accepted / rejected) skip the glossary rules: they
 * list the misspellings a student may type on purpose. A variant inside
 * parentheses is the glossary's sanctioned "বৃক্ক (কিডনি)" pattern and passes.
 *
 * Usage
 *   node scripts/i18n/lint-bn.mjs              report findings, exit 1 if any
 *   node scripts/i18n/lint-bn.mjs --summary    counts per check and per file only
 *   node scripts/i18n/lint-bn.mjs --json       machine-readable findings
 *   node scripts/i18n/lint-bn.mjs path…        lint only these files
 *
 * PHP files are read by running `php` (the arrays are plain data), so php must
 * be on PATH. LINT_BN_ROOT points the lint at another tree (used to test it).
 */

import { execFileSync } from 'node:child_process'
import { existsSync, readFileSync, readdirSync } from 'node:fs'
import { basename, dirname, join, relative, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = process.env.LINT_BN_ROOT
  ? resolve(process.env.LINT_BN_ROOT)
  : resolve(dirname(fileURLToPath(import.meta.url)), '..', '..')
const args = process.argv.slice(2)
const flags = new Set(args.filter((a) => a.startsWith('--')))
const only = args.filter((a) => !a.startsWith('--')).map((a) => resolve(root, a))

const glossary = JSON.parse(readFileSync(join(root, 'lang', 'bn-glossary.json'), 'utf8'))

// ---------------------------------------------------------------------------
// Loading
// ---------------------------------------------------------------------------

function readPhpArrays(files) {
  if (files.length === 0) return {}
  const code =
    '$o = []; foreach (array_slice($argv, 1) as $f) { $o[$f] = require $f; } ' +
    'echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);'
  const out = execFileSync('php', ['-r', code, ...files], { maxBuffer: 256 * 1024 * 1024 })
  return JSON.parse(out.toString('utf8'))
}

/** Flattens nested arrays/objects into [path, string] pairs. */
function flatten(value, prefix = '', out = []) {
  if (typeof value === 'string') out.push([prefix, value])
  else if (Array.isArray(value)) value.forEach((v, i) => flatten(v, `${prefix}[${i}]`, out))
  else if (value && typeof value === 'object')
    for (const [k, v] of Object.entries(value)) flatten(v, prefix ? `${prefix}.${k}` : k, out)
  return out
}

function listDir(dir, filter) {
  return existsSync(dir) ? readdirSync(dir).filter(filter).sort() : []
}

/**
 * Sources: { file, kind: 'ui'|'laravel'|'content', entries: [[path, bn]], en: Map|null }
 */
function collectSources() {
  const sources = []

  const uiBn = join(root, 'lang', 'bn', 'ui')
  for (const name of listDir(uiBn, (f) => f.endsWith('.json'))) {
    const file = join(uiBn, name)
    const enFile = join(root, 'lang', 'en', 'ui', name)
    const en = existsSync(enFile)
      ? new Map(flatten(JSON.parse(readFileSync(enFile, 'utf8'))))
      : null
    sources.push({ file, kind: 'ui', entries: flatten(JSON.parse(readFileSync(file, 'utf8'))), en })
  }

  const langBn = join(root, 'lang', 'bn')
  const laravel = listDir(langBn, (f) => f.endsWith('.php')).map((f) => join(langBn, f))
  const laravelEn = laravel.map((f) => join(root, 'lang', 'en', basename(f))).filter(existsSync)

  const bodyDir = join(root, 'database', 'seeders', 'data', 'body')
  const content = listDir(bodyDir, () => true)
    .map((d) => join(bodyDir, d, 'bn.php'))
    .filter(existsSync)

  const php = readPhpArrays([...laravel, ...laravelEn, ...content])
  for (const file of laravel) {
    const enFile = join(root, 'lang', 'en', basename(file))
    const en = php[enFile] ? new Map(flatten(php[enFile])) : null
    sources.push({ file, kind: 'laravel', entries: flatten(php[file]), en })
  }
  for (const file of content)
    sources.push({ file, kind: 'content', entries: flatten(php[file]), en: null, data: php[file] })

  return only.length ? sources.filter((s) => only.includes(s.file)) : sources
}

// ---------------------------------------------------------------------------
// Rules
// ---------------------------------------------------------------------------

const L = '[\\p{L}\\p{M}]'
const BN = /[ঀ-৿]/u

/** A whole-word matcher for Bangla (JS \b does not see Bangla letters). */
const word = (term) => new RegExp(`(?<!${L})${escape(term)}(?!${L})`, 'gu')
/** A word-start matcher: the term and any inflection of it. */
const prefix = (term) => new RegExp(`(?<!${L})${escape(term)}`, 'gu')
const escape = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

/**
 * Variant → preferred. The `avoid` lists in the glossary are the source for
 * terminology and match any inflected form (বক্ষাস্থির is caught by বক্ষাস্থি);
 * the rest come from `style` (spelling, register) and match whole words only,
 * because the preferred form can be a prefix of a correct inflection (যকৃৎ →
 * যকৃতের).
 */
function variantRules() {
  const rules = []
  for (const section of ['systems', 'organs', 'structures', 'terms']) {
    for (const entry of Object.values(glossary[section] ?? {})) {
      for (const bad of entry.avoid ?? []) {
        rules.push({ re: prefix(bad), bad, good: entry.bn, why: `glossary: ${entry.en}` })
      }
    }
  }
  const style = [
    // spelling (style.spelling)
    ['ধমনী', 'ধমনি'],
    ['শ্রেণী', 'শ্রেণি'],
    ['সরকারী', 'সরকারি'],
    ['তৈরী', 'তৈরি'],
    ['দেরী', 'দেরি'],
    ['পাখী', 'পাখি'],
    ['হৃদপিণ্ড', 'হৃৎপিণ্ড'],
    ['হৃদপিন্ড', 'হৃৎপিণ্ড'],
    ['হৃৎপিন্ড', 'হৃৎপিণ্ড'],
    ['যকৃত', 'যকৃৎ'],
    ['ক্যান্সার', 'ক্যানসার'],
    ['ক্যালোরি', 'ক্যালরি'],
    ['ইনসুলীন', 'ইনসুলিন'],
    ['কিডনী', 'কিডনি'],
    ['নালী', 'নালি'],
    ['শ্বাসনালী', 'শ্বাসনালি'],
    ['রক্তনালী', 'রক্তনালি'],
    ['প্রানী', 'প্রাণী'],
    ['পেশী', 'পেশি'],
    ['উপরের', 'ওপরের'],
    // register (style.register): no সাধু forms, Bangladeshi words
    ['করিয়া', 'করে'],
    ['তাহার', 'তার'],
    ['হইবে', 'হবে'],
    ['হইয়া', 'হয়ে'],
    ['জল', 'পানি'],
    // transliteration (style.transliteration)
    ['বডি (দেহ)', 'দেহ'],
  ]
  for (const [bad, good] of style) rules.push({ re: word(bad), bad, good, why: 'style' })
  return rules
}

const VARIANTS = variantRules()

/** Informal address (style.address): content and UI speak as আপনি. */
const INFORMAL = ['তুমি', 'তোমার', 'তোমাকে', 'তোমরা', 'তোমাদের', 'তুই', 'তোর']

/** Strips what the language rules must not see: placeholders, tags, URLs, plural markup. */
function scrub(text) {
  return text
    .replace(/\{[A-Za-z_][A-Za-z0-9_.]*\}/g, '⁠')
    .replace(/(?<![\p{L}\p{N}]):[a-z_]+/gu, '⁠')
    .replace(/(^|\|)\s*(\{\d+\}|\[\d+,\s*[\d*]+\])/g, '$1')
    .replace(/<[^>]+>/g, ' ')
    .replace(/https?:\/\/\S+/g, ' ')
    .replace(/[\w.-]+@[\w.-]+/g, ' ')
}

/**
 * Codes that keep Latin digits (style.digits): letters glued to digits and their
 * ranges (C1, T12, C1–C7, CO2, B12, SpO2, H2O), and subscript formulas (CO₂).
 * A bare quantity (72, 3.5, 3D) is not a code.
 */
function stripCodes(text) {
  return text
    .replace(/[A-Za-z]+[0-9]+(?:[–-][A-Za-z]*[0-9]+)?[A-Za-z]*/g, ' ')
    .replace(/[0-9]+[A-Za-z]*[₀-₉]/g, ' ')
}

/** Proper names that stay in English inside Bangla text (attribution, licences). */
const PROPER_NAMES = [
  'The Database Center for Life Science',
  'Creative Commons',
  'Life Science Database Archive',
]

const PLACEHOLDER = /\{([A-Za-z_][A-Za-z0-9_.]*)\}/g
const LARAVEL_PARAM = /(?<![\p{L}\p{N}]):([a-z_]+)/gu

const setOf = (text, re) => [...new Set([...text.matchAll(re)].map((m) => m[1]))].sort().join(',')

/** Answer-matching lists and non-text fields the language rules skip. */
const ANSWER_LIST = /(^|\.)(accepted|rejected|keywords|synonyms)(\[\d+\])?$|\.(accepted|rejected)\[/
const NON_TEXT =
  /(^|\.)(icon|slug|channel|color|accent_color|target_structure|preset|node|value_key)$/

/** Glossary names the content must use verbatim (structures, organs, systems). */
function nameChecks(source, add) {
  if (source.kind !== 'content') return
  const organ = basename(dirname(source.file))
  const data = source.data ?? {}
  if (organ === '_shared') {
    for (const [slug, row] of Object.entries(data.systems ?? {})) {
      const want = glossary.systems?.[slug]?.bn
      if (want && row?.name && row.name !== want)
        add(
          `systems.${slug}.name`,
          'glossary',
          `system name “${row.name}” → “${want}” (glossary systems.${slug})`,
          row.name,
        )
    }
    return
  }
  const organName = data.organ?.name
  const wantOrgan = glossary.organs?.[organ]?.bn
  if (organName && wantOrgan && organName !== wantOrgan)
    add(
      'organ.name',
      'glossary',
      `organ name “${organName}” → “${wantOrgan}” (glossary organs.${organ})`,
      organName,
    )
  for (const [slug, row] of Object.entries(data.structures ?? {})) {
    const entry = glossary.structures?.[`${organ}__${slug}`]
    if (!entry)
      add(
        `structures.${slug}`,
        'glossary',
        `no glossary entry structures.${organ}__${slug}`,
        row?.name ?? '',
      )
    else if (row?.name && row.name !== entry.bn)
      add(
        `structures.${slug}.name`,
        'glossary',
        `structure name “${row.name}” → “${entry.bn}” (glossary structures.${organ}__${slug})`,
        row.name,
      )
  }
}

function check(source) {
  const findings = []
  const add = (path, rule, message, value) =>
    findings.push({ file: relative(root, source.file), path, rule, message, value })

  nameChecks(source, add)

  for (const [path, value] of source.entries) {
    if (source.kind === 'content' && NON_TEXT.test(path)) continue
    const answerList = ANSWER_LIST.test(path)

    const en = source.en?.get(path)

    if (value.trim() === '') {
      add(path, 'empty', 'empty value', value)
      continue
    }

    const text = scrub(value)

    if (!answerList) {
      // A variant in parentheses after the preferred term is the sanctioned
      // "বৃক্ক (কিডনি)" pattern, so parentheses are not checked for variants.
      const prose = text.replace(/\([^()]*\)/g, ' ')
      const hits = []
      for (const r of VARIANTS) {
        r.re.lastIndex = 0
        if (r.re.test(r.bad.includes('(') ? text : prose) && !hits.some((h) => h.bad === r.bad))
          hits.push(r)
      }
      // One finding per variant: drop a hit contained in a longer one
      // (বক্ষদেশীয় inside বক্ষদেশীয় কশেরুকা).
      for (const r of hits) {
        if (hits.some((h) => h !== r && h.bad.length > r.bad.length && h.bad.includes(r.bad)))
          continue
        add(path, 'glossary', `“${r.bad}” → “${r.good}” (${r.why})`, value)
      }
      for (const w of INFORMAL) {
        if (word(w).test(prose))
          add(path, 'glossary', `informal “${w}” → আপনি form (style.address)`, value)
      }
    }

    const digits = stripCodes(text).replace(/\(([^()]*[A-Za-z][^()]*)\)/g, ' ')
    if (BN.test(value) && /[0-9]/.test(digits))
      add(path, 'latin-digit', 'Latin digit in Bangla text', value)

    // Leftover English: 3+ Latin words in a row (at least two of them lower-case,
    // so acronym lists such as "TSH, ACTH, FSH" pass) outside parentheses and
    // quotes, or a value with no Bangla at all while the English is a sentence.
    let outside = text.replace(/\([^()]*\)/g, ' ').replace(/“[^”]*”/g, ' ')
    for (const name of PROPER_NAMES) outside = outside.replaceAll(name, ' ')
    const runs = outside.match(/(?:[A-Za-z][A-Za-z'’-]*[,;:]?\s+){3,}[A-Za-z][A-Za-z'’-]*/g) ?? []
    const run = runs.find((r) => (r.match(/\b[a-z][a-z'’-]+\b/g) ?? []).length >= 2)
    if (run) add(path, 'english', `English run “${run.trim()}”`, value)
    else if (
      !answerList &&
      !BN.test(value) &&
      /[a-z]{2,}\s+[a-z]{2,}/.test(outside) &&
      (en === undefined || /\s/.test(en))
    )
      add(path, 'english', 'value has no Bangla', value)

    if (en !== undefined) {
      const re = source.kind === 'laravel' ? LARAVEL_PARAM : PLACEHOLDER
      if (setOf(en, re) !== setOf(value, re))
        add(
          path,
          'params',
          `placeholders differ: en {${setOf(en, re)}} bn {${setOf(value, re)}}`,
          value,
        )
      const forms = (s) =>
        source.kind === 'ui' || /(^|\|)\s*(\{\d+\}|\[\d+,)/.test(s) || /\|/.test(en)
          ? s.split('|').length
          : 1
      if (forms(en) !== forms(value))
        add(path, 'plural', `plural forms: en ${forms(en)} bn ${forms(value)}`, value)
    }

    // Punctuation (style.punctuation). Abbreviations (ই. কোলাই) and numbered
    // headings (১. ছাঁকন) keep their full stop.
    const sentences = text
      .replace(/[০-৯]\.[০-৯]/g, '')
      .replace(/(?<![\p{L}\p{M}])[অ-হ][া-ৌ]?\.(?=\s)/gu, '')
      .replace(/(^|\s)[০-৯]+\.(?=\s)/g, '$1')
    if (/[ঀ-৿][)”’"']?\.(?=\s|$)/u.test(sentences))
      add(path, 'punctuation', 'full stop after Bangla — use ।', value)
    if (/ [।?!]/u.test(value)) add(path, 'punctuation', 'space before । ? !', value)
    if (/।(?=[\p{L}])/u.test(value)) add(path, 'punctuation', 'no space after ।', value)
    if (/।।|।\.|\.।/u.test(value)) add(path, 'punctuation', 'doubled end mark', value)
    if (/"[^"]*[ঀ-৿][^"]*"/u.test(value))
      add(path, 'punctuation', 'straight quotes around Bangla — use “ ”', value)
    if (source.kind === 'content' && /[ঀ-৿]\s?\|/u.test(value))
      add(path, 'punctuation', '“|” used as a দাঁড়ি', value)
  }

  // Keys the Bangla file has that English does not (a stale or typo'd key).
  if (source.en) {
    for (const [path] of source.entries)
      if (!source.en.has(path)) add(path, 'params', 'key missing from the English twin', '')
  }
  return findings
}

// ---------------------------------------------------------------------------
// Report
// ---------------------------------------------------------------------------

const sources = collectSources()
const findings = sources.flatMap(check)
const strings = sources.reduce((n, s) => n + s.entries.length, 0)

if (flags.has('--json')) {
  process.stdout.write(JSON.stringify({ files: sources.length, strings, findings }, null, 2) + '\n')
} else {
  const byRule = {}
  const byFile = {}
  for (const f of findings) {
    byRule[f.rule] = (byRule[f.rule] ?? 0) + 1
    byFile[f.file] = (byFile[f.file] ?? 0) + 1
  }
  if (!flags.has('--summary')) {
    for (const f of findings) {
      const shown = f.value.length > 140 ? f.value.slice(0, 140) + '…' : f.value
      console.log(`${f.file}  ${f.path}\n  [${f.rule}] ${f.message}${shown ? `\n  ${shown}` : ''}`)
    }
    console.log('')
  }
  console.log(`bn lint: ${sources.length} files, ${strings} strings, ${findings.length} findings`)
  for (const [rule, n] of Object.entries(byRule).sort()) console.log(`  ${rule.padEnd(12)} ${n}`)
  if (flags.has('--summary'))
    for (const [file, n] of Object.entries(byFile).sort())
      console.log(`  ${String(n).padStart(4)}  ${file}`)
}

process.exit(findings.length ? 1 : 0)

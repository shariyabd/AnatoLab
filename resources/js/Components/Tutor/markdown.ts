/**
 * A deliberately tiny Markdown parser for tutor replies — handover 18 (C3).
 *
 * Model output is untrusted text. It is parsed into a plain data tree here and
 * rendered as VNodes by MarkdownText.vue, so nothing the model writes can ever
 * become markup: `<script>` stays the eight characters it is. There is no
 * `v-html` anywhere on this path, and no link syntax — a clickable URL written
 * by a model is a phishing surface the tutor does not need.
 *
 * Supported: paragraphs, line breaks, `**bold**`, `*italic*`, `` `code` ``,
 * bullet lists (`-`, `*`, `•`) and numbered lists (`1.` / `1)`). A heading
 * line (`## Title`) degrades to a bold paragraph. Anything unmatched is text.
 */

export type MdInline =
  | { readonly type: 'text'; readonly text: string }
  | { readonly type: 'strong'; readonly children: readonly MdInline[] }
  | { readonly type: 'em'; readonly children: readonly MdInline[] }
  | { readonly type: 'code'; readonly text: string }
  | { readonly type: 'br' }

export type MdBlock =
  | { readonly type: 'p'; readonly children: readonly MdInline[] }
  | { readonly type: 'ul'; readonly items: readonly (readonly MdInline[])[] }
  | {
      readonly type: 'ol'
      readonly start: number
      readonly items: readonly (readonly MdInline[])[]
    }

const BULLET = /^\s{0,3}[-*•]\s+(.*)$/
const NUMBERED = /^\s{0,3}(\d{1,3})[.)]\s+(.*)$/
const HEADING = /^\s{0,3}#{1,6}\s+(.*?)\s*#*\s*$/

/** Parses inline emphasis and code. Unclosed markers are kept as literal text. */
export function parseInline(source: string): MdInline[] {
  const nodes: MdInline[] = []
  let buffer = ''
  let i = 0

  const flush = (): void => {
    if (buffer !== '') nodes.push({ type: 'text', text: buffer })
    buffer = ''
  }

  while (i < source.length) {
    const char = source[i]

    if (char === '`') {
      const end = source.indexOf('`', i + 1)
      if (end > i + 1) {
        flush()
        nodes.push({ type: 'code', text: source.slice(i + 1, end) })
        i = end + 1
        continue
      }
    }

    if (char === '*' && source[i + 1] === '*') {
      const end = findClosing(source, '**', i + 2)
      if (end !== -1) {
        flush()
        nodes.push({ type: 'strong', children: parseInline(source.slice(i + 2, end)) })
        i = end + 2
        continue
      }
    }

    if (char === '*' && source[i + 1] !== '*') {
      const end = findClosing(source, '*', i + 1)
      if (end !== -1) {
        flush()
        nodes.push({ type: 'em', children: parseInline(source.slice(i + 1, end)) })
        i = end + 1
        continue
      }
    }

    buffer += char
    i += 1
  }

  flush()

  return nodes
}

/**
 * The index of a closing marker, or -1. The content must be non-empty and must
 * not start or end with whitespace, so "2 * 3 * 4" stays arithmetic.
 */
function findClosing(source: string, marker: string, from: number): number {
  if (from >= source.length || /\s/.test(source[from] ?? '')) return -1

  let index = source.indexOf(marker, from)
  while (index !== -1) {
    const before = source[index - 1] ?? ''
    // A single `*` must not be half of a `**`.
    const partOfDouble = marker === '*' && (source[index + 1] === '*' || before === '*')
    if (index > from && !/\s/.test(before) && !partOfDouble) return index
    index = source.indexOf(marker, index + marker.length)
  }

  return -1
}

/** Joins a paragraph's lines, keeping single newlines as explicit breaks. */
function paragraph(lines: readonly string[]): MdBlock {
  const children: MdInline[] = []
  lines.forEach((line, index) => {
    if (index > 0) children.push({ type: 'br' })
    children.push(...parseInline(line.trim()))
  })

  return { type: 'p', children }
}

export function parseMarkdown(source: string): MdBlock[] {
  const blocks: MdBlock[] = []
  const lines = source.replace(/\r\n?/g, '\n').split('\n')

  let para: string[] = []
  let list: { type: 'ul' | 'ol'; start: number; items: string[] } | null = null

  const closeParagraph = (): void => {
    if (para.length > 0) blocks.push(paragraph(para))
    para = []
  }
  const closeList = (): void => {
    if (list === null) return
    const items = list.items.map((item) => parseInline(item.trim()))
    blocks.push(
      list.type === 'ul' ? { type: 'ul', items } : { type: 'ol', start: list.start, items },
    )
    list = null
  }

  for (const line of lines) {
    if (line.trim() === '') {
      closeParagraph()
      closeList()
      continue
    }

    const bullet = BULLET.exec(line)
    const numbered = bullet === null ? NUMBERED.exec(line) : null

    if (bullet !== null || numbered !== null) {
      closeParagraph()
      const type = bullet !== null ? 'ul' : 'ol'
      const text = bullet !== null ? (bullet[1] ?? '') : (numbered?.[2] ?? '')
      if (list === null || list.type !== type) {
        closeList()
        list = { type, start: numbered !== null ? Number(numbered[1]) : 1, items: [] }
      }
      list.items.push(text)
      continue
    }

    // An indented line directly under a list item continues that item.
    if (list !== null && /^\s+/.test(line)) {
      const last = list.items.length - 1
      list.items[last] = `${list.items[last] ?? ''} ${line.trim()}`
      continue
    }

    closeList()

    const heading = HEADING.exec(line)
    if (heading !== null) {
      closeParagraph()
      blocks.push({
        type: 'p',
        children: [{ type: 'strong', children: parseInline(heading[1] ?? '') }],
      })
      continue
    }

    para.push(line)
  }

  closeParagraph()
  closeList()

  return blocks
}

function inlineText(nodes: readonly MdInline[]): string {
  return nodes
    .map((node) => {
      switch (node.type) {
        case 'text':
        case 'code':
          return node.text
        case 'br':
          return ' '
        default:
          return inlineText(node.children)
      }
    })
    .join('')
}

/** The reply as plain prose — what read-aloud speaks. */
export function toPlainText(source: string): string {
  return parseMarkdown(source)
    .map((block) =>
      block.type === 'p'
        ? inlineText(block.children)
        : block.items.map((item) => inlineText(item)).join('. '),
    )
    .join('\n')
    .replace(/[ \t]+/g, ' ')
    .trim()
}

/** Words in one run of text, as the reveal counts them. Code counts as at least one. */
export function wordsIn(text: string): number {
  return text.split(/\s+/).filter((word) => word !== '').length
}

function inlineWords(nodes: readonly MdInline[]): number {
  return nodes.reduce((total, node) => {
    switch (node.type) {
      case 'text':
        return total + wordsIn(node.text)
      case 'code':
        return total + Math.max(1, wordsIn(node.text))
      case 'br':
        return total
      default:
        return total + inlineWords(node.children)
    }
  }, 0)
}

/** How many words the rendered reply holds — the unit the reveal animates in. */
export function countWords(blocks: readonly MdBlock[]): number {
  return blocks.reduce(
    (total, block) =>
      total +
      (block.type === 'p'
        ? inlineWords(block.children)
        : block.items.reduce((sum, item) => sum + inlineWords(item), 0)),
    0,
  )
}

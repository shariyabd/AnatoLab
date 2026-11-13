<script lang="ts">
import { computed, defineComponent, h, type PropType, type VNode } from 'vue'
import { parseMarkdown, wordsIn, type MdBlock, type MdInline } from './markdown'

/**
 * Renders a tutor reply's light Markdown as VNodes — handover 18 (C3).
 *
 * Every string from the model reaches the DOM as a text node through `h()`,
 * never through `v-html`, so a reply containing `<img onerror=…>` shows those
 * characters and runs nothing.
 *
 * `words` limits how much is rendered, counted in whole words across the
 * parsed tree, which is how the panel's word-by-word reveal works without ever
 * showing a half-parsed `**bold` marker. `null` renders everything.
 */
interface Budget {
  left: number
}

function renderText(text: string, budget: Budget | null): string {
  if (budget === null) return text
  if (budget.left <= 0) return ''

  let out = ''
  for (const part of text.split(/(\s+)/)) {
    if (part === '') continue
    if (/^\s+$/.test(part)) {
      out += part
      continue
    }
    if (budget.left <= 0) break
    out += part
    budget.left -= 1
  }

  return out.replace(/\s+$/, budget.left <= 0 ? '' : ' ')
}

function renderInline(nodes: readonly MdInline[], budget: Budget | null): (VNode | string)[] {
  const out: (VNode | string)[] = []

  for (const node of nodes) {
    if (budget !== null && budget.left <= 0) break

    switch (node.type) {
      case 'text': {
        const text = renderText(node.text, budget)
        if (text !== '') out.push(text)
        break
      }
      case 'code':
        if (budget !== null) budget.left -= Math.max(1, wordsIn(node.text))
        out.push(
          h(
            'code',
            {
              class:
                'rounded-[0.3rem] bg-[var(--color-surface-sunk)] px-1 py-px font-mono text-[0.85em]',
            },
            node.text,
          ),
        )
        break
      case 'br':
        out.push(h('br'))
        break
      case 'strong':
        out.push(h('strong', { class: 'font-semibold' }, renderInline(node.children, budget)))
        break
      case 'em':
        out.push(h('em', renderInline(node.children, budget)))
        break
    }
  }

  return out
}

function renderBlock(block: MdBlock, budget: Budget | null): VNode | null {
  if (budget !== null && budget.left <= 0) return null

  if (block.type === 'p') {
    return h('p', renderInline(block.children, budget))
  }

  const items: VNode[] = []
  for (const item of block.items) {
    if (budget !== null && budget.left <= 0) break
    items.push(h('li', { class: 'pl-1' }, renderInline(item, budget)))
  }

  return block.type === 'ul'
    ? h('ul', { class: 'list-disc space-y-1 pl-5 marker:text-[var(--color-accent)]' }, items)
    : h(
        'ol',
        {
          class: 'list-decimal space-y-1 pl-5 marker:text-[var(--color-ink-muted)]',
          start: block.start === 1 ? undefined : block.start,
        },
        items,
      )
}

export default defineComponent({
  name: 'MarkdownText',
  props: {
    source: { type: String, required: true },
    /** Render only this many words; `null` renders the whole reply. */
    words: { type: Number as PropType<number | null>, default: null },
  },
  setup(props) {
    const blocks = computed(() => parseMarkdown(props.source))

    return () => {
      const budget = props.words === null ? null : { left: Math.max(0, props.words) }
      const rendered = blocks.value
        .map((block) => renderBlock(block, budget))
        .filter((node): node is VNode => node !== null)

      return h('div', { class: 'tutor-markdown space-y-2.5', 'data-markdown': '' }, rendered)
    }
  },
})
</script>

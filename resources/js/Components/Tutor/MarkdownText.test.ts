import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import MarkdownText from './MarkdownText.vue'
import { countWords, parseMarkdown, parseInline, toPlainText } from './markdown'

function render(source: string, words: number | null = null) {
  return mount(MarkdownText, { props: { source, words } })
}

describe('parseMarkdown', () => {
  it('splits paragraphs on blank lines and keeps single newlines as breaks', () => {
    const blocks = parseMarkdown('First line\nsecond line\n\nNext paragraph')

    expect(blocks).toHaveLength(2)
    expect(blocks[0]).toEqual({
      type: 'p',
      children: [
        { type: 'text', text: 'First line' },
        { type: 'br' },
        { type: 'text', text: 'second line' },
      ],
    })
  })

  it('reads bullet and numbered lists, keeping the start number', () => {
    const blocks = parseMarkdown('- one\n* two\n\n3. three\n4) four')

    expect(blocks.map((block) => block.type)).toEqual(['ul', 'ol'])
    expect(blocks[1]).toMatchObject({ type: 'ol', start: 3 })
  })

  it('leaves unmatched and arithmetic asterisks as text', () => {
    expect(parseInline('2 * 3 * 4')).toEqual([{ type: 'text', text: '2 * 3 * 4' }])
    expect(parseInline('**open')).toEqual([{ type: 'text', text: '**open' }])
  })

  it('nests italic inside bold', () => {
    expect(parseInline('**very *thick* wall**')).toEqual([
      {
        type: 'strong',
        children: [
          { type: 'text', text: 'very ' },
          { type: 'em', children: [{ type: 'text', text: 'thick' }] },
          { type: 'text', text: ' wall' },
        ],
      },
    ])
  })

  it('turns headings into bold paragraphs', () => {
    expect(parseMarkdown('## Blood flow')).toEqual([
      {
        type: 'p',
        children: [{ type: 'strong', children: [{ type: 'text', text: 'Blood flow' }] }],
      },
    ])
  })

  it('produces plain text for read-aloud and counts rendered words', () => {
    const source = 'The **left ventricle** pumps:\n\n- to the *aorta*\n- hard'

    expect(toPlainText(source)).toBe('The left ventricle pumps:\nto the aorta. hard')
    expect(countWords(parseMarkdown(source))).toBe(8)
  })
})

describe('MarkdownText', () => {
  it('renders bold, italic, inline code, breaks and lists as elements', () => {
    const wrapper = render('The **wall** is *thick*.\nSee `LV`.\n\n- apex\n- base\n\n1. first')

    expect(wrapper.get('strong').text()).toBe('wall')
    expect(wrapper.get('em').text()).toBe('thick')
    expect(wrapper.get('code').text()).toBe('LV')
    expect(wrapper.findAll('br')).toHaveLength(1)
    expect(wrapper.findAll('ul li').map((li) => li.text())).toEqual(['apex', 'base'])
    expect(wrapper.findAll('ol li')).toHaveLength(1)
  })

  it.each([
    '<script>alert(1)</script>',
    '<img src=x onerror="alert(1)">',
    '**<b onclick="x()">bold</b>**',
    '[click](javascript:alert(1))',
    '`<iframe src="evil"></iframe>`',
  ])('renders %s as inert text, never markup', (payload) => {
    const wrapper = render(payload)

    expect(wrapper.find('script').exists()).toBe(false)
    expect(wrapper.find('img').exists()).toBe(false)
    expect(wrapper.find('iframe').exists()).toBe(false)
    expect(wrapper.find('b').exists()).toBe(false)
    expect(wrapper.find('a').exists()).toBe(false)
    expect(wrapper.find('[onclick]').exists()).toBe(false)
    expect(wrapper.find('[onerror]').exists()).toBe(false)
    // The characters survive as text.
    expect(wrapper.text()).toContain(payload.includes('<') ? '<' : 'javascript:')
  })

  it('renders only as many words as it is given, never a half marker', () => {
    const wrapper = render('The **left ventricle** pumps blood', 2)

    expect(wrapper.text()).toBe('The left')
    expect(wrapper.text()).not.toContain('*')
    expect(wrapper.get('strong').text()).toBe('left')
  })

  it('renders nothing at zero words and everything at null', () => {
    expect(render('One two three', 0).text()).toBe('')
    expect(render('One two three', null).text()).toBe('One two three')
  })
})

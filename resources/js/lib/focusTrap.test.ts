import { afterEach, describe, expect, it, vi } from 'vitest'
import { lockScroll, trapFocus } from './focusTrap'

function build(html: string): HTMLElement {
  const root = document.createElement('div')
  root.innerHTML = html
  document.body.appendChild(root)
  return root
}

function tab(shift = false): void {
  document.dispatchEvent(
    new KeyboardEvent('keydown', { key: 'Tab', shiftKey: shift, bubbles: true }),
  )
}

afterEach(() => {
  document.body.innerHTML = ''
  document.body.style.overflow = ''
})

describe('trapFocus', () => {
  it('focuses the first focusable, cycles Tab both ways, and restores focus', () => {
    const opener = build('<button id="opener">open</button>').querySelector('button') as HTMLElement
    opener.focus()
    const root = build('<button id="a">a</button><input id="b" /><button id="c">c</button>')

    const release = trapFocus(root)
    expect(document.activeElement?.id).toBe('a')

    ;(root.querySelector('#c') as HTMLElement).focus()
    tab()
    expect(document.activeElement?.id).toBe('a')

    tab(true)
    expect(document.activeElement?.id).toBe('c')

    release()
    expect(document.activeElement).toBe(opener)
  })

  it('calls onEscape and only for the top-most trap', () => {
    const outer = vi.fn()
    const inner = vi.fn()
    const releaseOuter = trapFocus(build('<button>x</button>'), { onEscape: outer })
    const releaseInner = trapFocus(build('<button>y</button>'), { onEscape: inner })

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(inner).toHaveBeenCalledOnce()
    expect(outer).not.toHaveBeenCalled()

    releaseInner()
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(outer).toHaveBeenCalledOnce()
    releaseOuter()
  })

  it('honours an explicit initial focus target', () => {
    const root = build('<button id="a">a</button><input id="b" />')
    const release = trapFocus(root, { initialFocus: root.querySelector<HTMLElement>('#b') })

    expect(document.activeElement?.id).toBe('b')
    release()
  })
})

describe('lockScroll', () => {
  it('counts nested locks', () => {
    const first = lockScroll()
    const second = lockScroll()
    expect(document.body.style.overflow).toBe('hidden')

    first()
    expect(document.body.style.overflow).toBe('hidden')

    second()
    expect(document.body.style.overflow).toBe('')
  })
})

/**
 * Labels mode: a compact name chip for every structure, joined to its dot by a
 * thin leader line (handover 18 C5).
 *
 * DOM, not canvas text. A chip has to be crisp at any pixel ratio, take the
 * page's font and theme, and cost nothing to restyle — three things a texture
 * atlas does badly. It is positioned imperatively, the same rule the hover chip
 * and the callout follow: binding forty numbers a frame to reactive state would
 * re-render the page every time the model turned.
 *
 * It only ever runs inside a drawn frame, so it inherits render-on-demand: an
 * idle viewer with labels on costs exactly what an idle viewer with labels off
 * does, which is nothing.
 *
 * Per-frame work allocates nothing it can avoid. Slots are built once per
 * organ, the two layout columns are reused arrays, and a style is only written
 * when the value it carries has actually moved.
 */

import type { Camera } from 'three'
import type { ScreenStateVisitor } from './HotspotLayer'
import type { StructureDto, StructureId } from './types'

/** Horizontal distance from the dot to the near edge of its chip, in CSS px. */
const LEADER_PX = 26
/** Minimum vertical gap between two chips in one column. */
const GAP_PX = 4
/** Chips stay this far inside the stage edge. */
const MARGIN_PX = 8
/** The leader starts at the dot's edge rather than its centre. */
const DOT_CLEARANCE_PX = 7
/** Below this a chip is on the far side of the organ and leaves the layout. */
const MIN_OPACITY = 0.05

/** Used until the chip has been laid out once and can be measured. */
const FALLBACK_HEIGHT_PX = 22
const FALLBACK_CHAR_PX = 6.6
const FALLBACK_PADDING_PX = 18

const SVG_NS = 'http://www.w3.org/2000/svg'

/**
 * The chip's look. Every selector is wrapped in `:where()`, which has zero
 * specificity, so any host rule for `.anatomy-viewer__label` wins without
 * `!important`. The viewer ships a sensible default; the page owns the design.
 */
const STYLESHEET = `
:where(.anatomy-viewer__label) {
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--color-ink, #2a2320) 12%, transparent);
  background: color-mix(in srgb, var(--color-surface, #ffffff) 92%, transparent);
  box-shadow: 0 1px 2px rgb(42 35 32 / 0.16);
  color: var(--color-ink, #2a2320);
  font-family: inherit;
  font-size: 11px;
  font-weight: 500;
  line-height: 1.35;
  white-space: nowrap;
}
:where(.anatomy-viewer__label.is-selected) {
  z-index: 1;
  border-color: transparent;
  background: var(--color-hotspot-live, #2563eb);
  color: #ffffff;
}
:where(.anatomy-viewer__label-leaders line) {
  stroke: var(--color-ink, #2a2320);
  stroke-opacity: 0.45;
  stroke-width: 1;
}
`

/** What the layer reads marker positions from. `HotspotLayer` satisfies it. */
export interface LabelSource {
  forEachScreenState(camera: Camera, width: number, height: number, visit: ScreenStateVisitor): void
}

interface LabelSlot {
  readonly id: StructureId
  readonly chip: HTMLDivElement
  readonly leader: SVGLineElement
  readonly textLength: number
  width: number
  height: number
  // Per-frame layout state.
  anchorX: number
  anchorY: number
  x: number
  y: number
  opacity: number
  side: 1 | -1
  // Last values written to the DOM, so an unmoved chip costs no style write.
  writtenX: number
  writtenY: number
  writtenOpacity: number
  /** Leader end points as last written, rounded to whole pixels. */
  writtenLine: [number, number, number, number]
}

export class LabelLayer {
  readonly #root: HTMLDivElement
  readonly #leaders: SVGSVGElement
  #slots: LabelSlot[] = []
  readonly #left: LabelSlot[] = []
  readonly #right: LabelSlot[] = []
  #visible = false
  #selectedId: StructureId | null = null
  #width = 1
  #height = 1

  /** Bound once: handed to `forEachScreenState` every frame without allocating. */
  readonly #collect: ScreenStateVisitor = (index, x, y, opacity) => {
    const slot = this.#slots[index]
    if (slot === undefined) return
    slot.anchorX = x
    slot.anchorY = y
    // Map the dot's floor (0.08, "there is something round the back") to zero:
    // a label is text, and faint text on the far side is clutter, not a hint.
    slot.opacity = Math.max(0, (opacity - 0.08) / 0.92)
  }

  constructor(container: HTMLElement) {
    const document = container.ownerDocument

    const root = document.createElement('div')
    root.className = 'anatomy-viewer__labels'
    // Decorative: every name is already announced by the structure index.
    root.setAttribute('aria-hidden', 'true')
    root.hidden = true
    Object.assign(root.style, {
      position: 'absolute',
      inset: '0',
      overflow: 'hidden',
      pointerEvents: 'none',
      zIndex: '1',
    })

    const style = document.createElement('style')
    style.textContent = STYLESHEET

    const leaders = document.createElementNS(SVG_NS, 'svg')
    leaders.setAttribute('class', 'anatomy-viewer__label-leaders')
    leaders.setAttribute('width', '100%')
    leaders.setAttribute('height', '100%')
    Object.assign(leaders.style, {
      position: 'absolute',
      inset: '0',
      overflow: 'visible',
    })

    root.append(style, leaders)
    container.append(root)

    this.#root = root
    this.#leaders = leaders
  }

  get visible(): boolean {
    return this.#visible
  }

  /** The overlay element, for tests and for a host that wants to restyle it. */
  get element(): HTMLElement {
    return this.#root
  }

  setVisible(visible: boolean): void {
    this.#visible = visible
    this.#root.hidden = !visible
  }

  /** Rebuilds one chip per structure, in the same order the markers were attached. */
  setStructures(structures: readonly StructureDto[]): void {
    for (const slot of this.#slots) {
      slot.chip.remove()
      slot.leader.remove()
    }

    const document = this.#root.ownerDocument
    this.#slots = structures.map((structure) => {
      const chip = document.createElement('div')
      chip.className = 'anatomy-viewer__label'
      chip.dataset.structureId = structure.id
      chip.textContent = structure.name
      Object.assign(chip.style, {
        position: 'absolute',
        top: '0',
        left: '0',
        opacity: '0',
        visibility: 'hidden',
        willChange: 'transform, opacity',
      })
      if (structure.id === this.#selectedId) chip.classList.add('is-selected')

      const leader = document.createElementNS(SVG_NS, 'line')
      leader.setAttribute('stroke-opacity', '0')

      this.#root.append(chip)
      this.#leaders.append(leader)

      return {
        id: structure.id,
        chip,
        leader,
        textLength: structure.name.length,
        width: 0,
        height: 0,
        anchorX: 0,
        anchorY: 0,
        x: 0,
        y: 0,
        opacity: 0,
        side: 1,
        writtenX: Number.NaN,
        writtenY: Number.NaN,
        writtenOpacity: -1,
        writtenLine: [Number.NaN, Number.NaN, Number.NaN, Number.NaN],
      }
    })
  }

  setSelected(id: StructureId | null): void {
    this.#selectedId = id
    for (const slot of this.#slots) {
      slot.chip.classList.toggle('is-selected', slot.id === id)
    }
  }

  /**
   * One layout pass. Called from the viewer's render frame, after the markers
   * have run their occlusion test, so a chip fades exactly as its dot does.
   *
   * `centreX` is where the organ's pivot projects to: chips to its right lean
   * right and chips to its left lean left, which keeps leaders short and stops
   * them crossing the organ.
   */
  update(
    source: LabelSource,
    camera: Camera,
    width: number,
    height: number,
    centreX: number,
  ): void {
    if (!this.#visible || this.#slots.length === 0) return

    this.#width = Math.max(1, width)
    this.#height = Math.max(1, height)
    source.forEachScreenState(camera, this.#width, this.#height, this.#collect)

    const left = this.#left
    const right = this.#right
    left.length = 0
    right.length = 0

    for (const slot of this.#slots) {
      if (slot.opacity < MIN_OPACITY) continue
      this.#measure(slot)

      slot.side = slot.anchorX >= centreX ? 1 : -1
      slot.x = slot.side === 1 ? slot.anchorX + LEADER_PX : slot.anchorX - LEADER_PX - slot.width
      slot.x = clamp(slot.x, MARGIN_PX, this.#width - MARGIN_PX - slot.width)
      slot.y = slot.anchorY - slot.height / 2
      ;(slot.side === 1 ? right : left).push(slot)
    }

    this.#stack(left)
    this.#stack(right)

    for (const slot of this.#slots) this.#write(slot)
  }

  dispose(): void {
    this.#slots = []
    this.#left.length = 0
    this.#right.length = 0
    this.#root.remove()
  }

  /**
   * Overlap avoidance, one column at a time: sort by the height each chip
   * wants, push each one down clear of the one above, then walk back up from
   * the bottom edge so an overfull column compresses upwards rather than
   * running off the stage. Two passes, no search, stable from frame to frame.
   */
  #stack(column: LabelSlot[]): void {
    if (column.length === 0) return
    sortByY(column)

    let floor = MARGIN_PX
    for (const slot of column) {
      if (slot.y < floor) slot.y = floor
      floor = slot.y + slot.height + GAP_PX
    }

    let ceiling = this.#height - MARGIN_PX
    for (let index = column.length - 1; index >= 0; index -= 1) {
      const slot = column[index] as LabelSlot
      if (slot.y + slot.height > ceiling) slot.y = ceiling - slot.height
      ceiling = slot.y - GAP_PX
    }
  }

  /**
   * Chip size, read from layout once and cached. `offsetWidth` forces a
   * layout, so it is read on the first frame a chip is shown and never again;
   * where there is no layout at all (a test DOM) the size is estimated.
   */
  #measure(slot: LabelSlot): void {
    if (slot.width > 0) return

    const width = slot.chip.offsetWidth
    const height = slot.chip.offsetHeight
    slot.width = width > 0 ? width : slot.textLength * FALLBACK_CHAR_PX + FALLBACK_PADDING_PX
    slot.height = height > 0 ? height : FALLBACK_HEIGHT_PX
  }

  #write(slot: LabelSlot): void {
    const active = slot.opacity >= MIN_OPACITY
    const opacity = active ? Math.round(slot.opacity * 100) / 100 : 0

    if (opacity !== slot.writtenOpacity) {
      const shown = opacity > 0
      slot.chip.style.opacity = String(opacity)
      slot.chip.style.visibility = shown ? 'visible' : 'hidden'
      slot.leader.setAttribute('stroke-opacity', String(opacity * 0.45))
      if (!shown) slot.leader.setAttribute('visibility', 'hidden')
      else slot.leader.removeAttribute('visibility')
      slot.writtenOpacity = opacity
    }

    if (!active) return

    const x = Math.round(slot.x)
    const y = Math.round(slot.y)
    if (x !== slot.writtenX || y !== slot.writtenY) {
      slot.chip.style.transform = `translate3d(${String(x)}px, ${String(y)}px, 0)`
      slot.writtenX = x
      slot.writtenY = y
    }

    // The leader runs from the dot's edge to the middle of the chip's near side.
    const endX = slot.side === 1 ? x : x + slot.width
    const endY = y + slot.height / 2
    const dx = endX - slot.anchorX
    const dy = endY - slot.anchorY
    const length = Math.hypot(dx, dy)
    const startX =
      length > DOT_CLEARANCE_PX ? slot.anchorX + (dx / length) * DOT_CLEARANCE_PX : endX
    const startY =
      length > DOT_CLEARANCE_PX ? slot.anchorY + (dy / length) * DOT_CLEARANCE_PX : endY

    const line = slot.writtenLine
    const x1 = Math.round(startX)
    const y1 = Math.round(startY)
    const x2 = Math.round(endX)
    const y2 = Math.round(endY)
    if (line[0] === x1 && line[1] === y1 && line[2] === x2 && line[3] === y2) return

    slot.leader.setAttribute('x1', String(x1))
    slot.leader.setAttribute('y1', String(y1))
    slot.leader.setAttribute('x2', String(x2))
    slot.leader.setAttribute('y2', String(y2))
    line[0] = x1
    line[1] = y1
    line[2] = x2
    line[3] = y2
  }
}

/** Insertion sort, in place: n is a dozen, and `Array.sort` would want a closure. */
function sortByY(column: LabelSlot[]): void {
  for (let index = 1; index < column.length; index += 1) {
    const slot = column[index] as LabelSlot
    let cursor = index - 1
    while (cursor >= 0 && (column[cursor] as LabelSlot).y > slot.y) {
      column[cursor + 1] = column[cursor] as LabelSlot
      cursor -= 1
    }
    column[cursor + 1] = slot
  }
}

function clamp(value: number, min: number, max: number): number {
  return max < min ? min : Math.min(max, Math.max(min, value))
}

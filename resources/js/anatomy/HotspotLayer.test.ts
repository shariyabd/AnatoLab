import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Color, Mesh, PerspectiveCamera, Plane, Vector3 } from 'three'
import { HotspotLayer, snapAllToSurface } from './HotspotLayer'
import { HOTSPOT_SURFACE_OFFSET } from './constants'
import { normaliseIntoFitCube } from './AssetManager'
import { FIXTURE_RADIUS, createFixtureModel, createStructure } from './testing/fixtures'
import { restoreCanvasContext, stubCanvasContext } from './testing/dom'

function createNormalisedSphere() {
  const model = createFixtureModel()
  normaliseIntoFitCube(model)
  return model
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

function createCamera(): PerspectiveCamera {
  const camera = new PerspectiveCamera(42, 800 / 600, 0.1, 200)
  camera.position.set(0, 0, 6)
  camera.lookAt(0, 0, 0)
  camera.updateMatrixWorld()
  return camera
}

describe('snapAllToSurface', () => {
  it('snaps an anchor authored inside the shell onto the nearest surface', () => {
    const organ = createNormalisedSphere()
    const structure = createStructure({ anchorPosition: [0, 0, 1] })

    const result = snapAllToSurface([structure], organ).get(structure.id)

    expect(result).toBeDefined()
    // Surface radius plus the float-off offset, within one vertex of the
    // 24×16 sphere tessellation.
    expect(result!.position.length()).toBeCloseTo(FIXTURE_RADIUS + HOTSPOT_SURFACE_OFFSET, 1)
  })

  it('never snaps through to the far side of a hollow shell', () => {
    // The failure the direction cone exists to prevent: nearest-vertex alone can
    // pick the far wall for an anchor authored near the centre, putting the dot
    // behind the organ (docs/project-context.md §2.4).
    const organ = createNormalisedSphere()
    const structure = createStructure({ anchorPosition: [0, 0, 0.05] })

    const result = snapAllToSurface([structure], organ).get(structure.id)!

    expect(result.position.z).toBeGreaterThan(0)
    expect(result.normal.z).toBeGreaterThan(0)
  })

  it('resolves every structure in a single pass', () => {
    const organ = createNormalisedSphere()
    const structures = [
      createStructure({ id: 'a', anchorPosition: [0, 0, 1.5] }),
      createStructure({ id: 'b', anchorPosition: [0, 1.5, 0] }),
      createStructure({ id: 'c', anchorPosition: [-1.5, 0, 0] }),
    ]

    const results = snapAllToSurface(structures, organ)

    expect([...results.keys()]).toEqual(['a', 'b', 'c'])
    expect(results.get('a')!.position.z).toBeGreaterThan(0)
    expect(results.get('b')!.position.y).toBeGreaterThan(0)
    expect(results.get('c')!.position.x).toBeLessThan(0)
  })

  it('keeps the authored coordinate when there is no geometry to snap to', () => {
    const structure = createStructure({ anchorPosition: [1, 0, 0] })
    const result = snapAllToSurface([structure], createFixtureModel().clear()).get(structure.id)!

    expect(result.position.x).toBeCloseTo(1 + HOTSPOT_SURFACE_OFFSET, 5)
  })

  it('offsets the marker off the surface along the normal', () => {
    const organ = createNormalisedSphere()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })

    const result = snapAllToSurface([structure], organ).get(structure.id)!
    const surface = result.position.clone().addScaledVector(result.normal, -HOTSPOT_SURFACE_OFFSET)

    expect(result.position.length()).toBeGreaterThan(surface.length())
  })
})

/** Children are added halo-first, dot-second, one pair per structure. */
function haloOf(layer: HotspotLayer, index = 0): MarkerQuad {
  return layer.group.children[index * 2] as never as MarkerQuad
}

function dotOf(layer: HotspotLayer, index = 0): MarkerQuad {
  return layer.group.children[index * 2 + 1] as never as MarkerQuad
}

interface MarkerQuad {
  readonly material: { opacity: number; color: Color }
  readonly scale: Vector3
}

describe('HotspotLayer', () => {
  let layer: HotspotLayer
  let container: HTMLElement

  beforeEach(() => {
    stubCanvasContext()
    container = document.createElement('div')
    document.body.append(container)
    layer = new HotspotLayer()
  })

  afterEach(() => {
    layer.dispose()
    container.remove()
    restoreCanvasContext()
  })

  it('adds a dot and a halo per structure', () => {
    layer.attach([createStructure()], createNormalisedSphere())
    expect(layer.group.children).toHaveLength(2)
    expect(layer.structures).toHaveLength(1)
  })

  it('mirrors the markers as an accessible list of buttons', () => {
    // PRD §31: every 3D interaction needs a textual equivalent.
    const onIndexSelect = vi.fn()
    layer.dispose()
    layer = new HotspotLayer({ onIndexSelect })
    layer.mountIndex(container)
    layer.attach([createStructure({ name: 'Left ventricle' })], createNormalisedSphere())

    const button = container.querySelector<HTMLButtonElement>('.hotspot-index button')
    expect(button?.textContent).toBe('Left ventricle')

    button?.click()
    expect(onIndexSelect).toHaveBeenCalledOnce()
  })

  it('takes the accessible name of its list from the host, before and after it is built', () => {
    // The library never localises; a Bangla page passes its own wording.
    layer.setIndexLabel('এই মডেলের অংশগুলো')
    layer.mountIndex(container)
    layer.attach([createStructure()], createNormalisedSphere())

    const list = container.querySelector('.hotspot-index')
    expect(list?.getAttribute('aria-label')).toBe('এই মডেলের অংশগুলো')

    layer.setIndexLabel('Structures in this model')
    expect(list?.getAttribute('aria-label')).toBe('Structures in this model')
  })

  it('reflects selection in the accessible list', () => {
    layer.mountIndex(container)
    const structure = createStructure()
    layer.attach([structure], createNormalisedSphere())

    layer.setSelected(structure.id)

    expect(container.querySelector('button')?.getAttribute('aria-pressed')).toBe('true')
  })

  it('fades a marker on the far side and keeps the near one bright', () => {
    const organ = createNormalisedSphere()
    const front = createStructure({
      id: 'front',
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    const back = createStructure({
      id: 'back',
      anchorPosition: [0, 0, -FIXTURE_RADIUS],
    })
    layer.attach([front, back], organ)

    layer.update(createCamera())

    const [, frontDot, , backDot] = layer.group.children
    expect(
      (frontDot as never as { material: { opacity: number } }).material.opacity,
    ).toBeGreaterThan(0.9)
    expect((backDot as never as { material: { opacity: number } }).material.opacity).toBeLessThan(
      0.2,
    )
  })

  it('picks the marker under the pointer', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)

    const screen = layer.screenPosition(structure.id, camera, 800, 600)!
    expect(screen.visible).toBe(true)

    expect(layer.pick(screen.x, screen.y, camera, 800, 600)?.id).toBe(structure.id)
  })

  it('returns nothing when the pointer is outside the pick radius', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)

    const screen = layer.screenPosition(structure.id, camera, 800, 600)!
    expect(layer.pick(screen.x + 200, screen.y, camera, 800, 600)).toBeNull()
  })

  it('will not pick a marker the facing test has faded out', () => {
    // Clicking through the organ to its far side is never what the student meant.
    const camera = createCamera()
    const back = createStructure({
      id: 'back',
      anchorPosition: [0, 0, -FIXTURE_RADIUS],
    })
    layer.attach([back], createNormalisedSphere())
    layer.update(camera)

    const screen = layer.screenPosition(back.id, camera, 800, 600)!
    expect(screen.visible).toBe(false)
    expect(layer.pick(screen.x, screen.y, camera, 800, 600)).toBeNull()
  })

  it('picks nothing at all in author mode', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)
    const screen = layer.screenPosition(structure.id, camera, 800, 600)!

    layer.setInteractive(false)

    expect(layer.pick(screen.x, screen.y, camera, 800, 600)).toBeNull()
  })

  it('flashes green for correct and red for wrong', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.flash(structure.id, true)
    layer.update(camera)
    const correct = (
      layer.group.children[1] as never as {
        material: { color: { getHex(): number } }
      }
    ).material.color.getHex()

    layer.flash(structure.id, false)
    layer.update(camera)
    const wrong = (
      layer.group.children[1] as never as {
        material: { color: { getHex(): number } }
      }
    ).material.color.getHex()

    expect(correct).toBe(0x35c46a)
    expect(wrong).toBe(0xe2564a)
  })

  it('keeps the loop awake only while something is animating', () => {
    const structure = createStructure()
    layer.attach([structure], createNormalisedSphere())

    expect(layer.isAnimating).toBe(false)
    layer.flash(structure.id, true)
    expect(layer.isAnimating).toBe(true)
  })

  it('dims every marker but the isolated one', () => {
    const camera = createCamera()
    const solo = createStructure({
      id: 'solo',
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    const other = createStructure({
      id: 'other',
      anchorPosition: [0, FIXTURE_RADIUS, 0],
    })
    layer.attach([solo, other], createNormalisedSphere())

    layer.setSolo('solo')
    layer.update(camera)

    const opacityOf = (index: number) =>
      (
        layer.group.children[index] as never as {
          material: { opacity: number }
        }
      ).material.opacity

    expect(opacityOf(1)).toBeGreaterThan(opacityOf(3))
  })

  it('holds a marker the same size on screen as the camera dollies', () => {
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    const near = createCamera()
    layer.update(near)
    const nearScale = (layer.group.children[1] as { scale: Vector3 }).scale.x

    const far = createCamera()
    far.position.set(0, 0, 12)
    far.updateMatrixWorld()
    layer.update(far)
    const farScale = (layer.group.children[1] as { scale: Vector3 }).scale.x

    // Twice the distance, twice the world size — the same pixels.
    expect(farScale / nearScale).toBeCloseTo((12 - FIXTURE_RADIUS) / (6 - FIXTURE_RADIUS), 1)
  })

  it('draws a resting marker in the hotspot colour and an active one in the live colour', () => {
    // Handover 15 phase 4. Markers take no colour from the organ or the
    // structure: a marker has to be legible on pale lung and dark liver alike,
    // and it has to say which of two states it is in.
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.update(camera)
    expect(dotOf(layer).material.color.getHex()).toBe(0xe8722e)

    layer.setSelected(structure.id)
    layer.update(camera)
    expect(dotOf(layer).material.color.getHex()).toBe(0x2563eb)
  })

  it('ignores the structure marker colour the organ data carries', () => {
    // `StructureDto.markerColor` is still in the contract and still drives the
    // structure list and the callout dot. It does not drive the canvas.
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
      markerColor: '#6e8bb5',
    })
    layer.attach([structure], createNormalisedSphere())

    layer.update(camera)

    expect(dotOf(layer).material.color.getHex()).toBe(0xe8722e)
  })

  it('keeps the ring and its drop shadow white at every state', () => {
    // The halo is what makes an orange dot readable on orange tissue. Tinting it
    // with the state colour would remove its only reason to exist.
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.update(camera)
    expect(haloOf(layer).material.color.getHex()).toBe(0xffffff)

    layer.setSelected(structure.id)
    layer.update(camera)
    expect(haloOf(layer).material.color.getHex()).toBe(0xffffff)

    layer.flash(structure.id, false)
    layer.update(camera)
    expect(haloOf(layer).material.color.getHex()).toBe(0xffffff)
  })

  it('scales an activated marker in once and then stops', async () => {
    // Once, not for ever. A looping pulse means every frame is a changed frame,
    // which spends the whole render-on-demand budget on decoration
    // (docs/architecture.md §15.1).
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)
    const resting = dotOf(layer).scale.x

    layer.setSelected(structure.id)
    layer.update(camera)

    expect(dotOf(layer).scale.x).toBeLessThan(resting * 1.35)
    expect(layer.isAnimating).toBe(true)

    await sleep(450)
    layer.update(camera)

    expect(dotOf(layer).scale.x / resting).toBeCloseTo(1.35, 2)
    expect(layer.isAnimating).toBe(false)
  })

  it('lands on the active size immediately under reduced motion', async () => {
    layer.dispose()
    layer = new HotspotLayer({ reducedMotion: true })

    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)
    const resting = dotOf(layer).scale.x

    layer.setSelected(structure.id)
    layer.update(camera)

    expect(dotOf(layer).scale.x / resting).toBeCloseTo(1.35, 5)
    // The size difference is the signal; the 400 ms getting there is not, so
    // nothing keeps the loop awake for it.
    expect(layer.isAnimating).toBe(false)
  })

  it('restarts the ease only when a marker was not already active', async () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.setSelected(structure.id)
    await sleep(450)
    layer.update(camera)
    const settled = dotOf(layer).scale.x

    // A lesson highlighting the structure the student already selected must not
    // make the marker jump back to its resting size and grow again.
    layer.setHighlighted(structure.id)
    layer.update(camera)

    expect(dotOf(layer).scale.x).toBeCloseTo(settled, 5)
    expect(layer.isAnimating).toBe(false)
  })

  it('frees its quad and textures on dispose', () => {
    layer.attach([createStructure()], createNormalisedSphere())
    const material = (layer.group.children[1] as never as { material: { dispose(): void } })
      .material
    const spy = vi.spyOn(material, 'dispose')

    layer.dispose()

    expect(spy).toHaveBeenCalledOnce()
    expect(layer.group.children).toHaveLength(0)
  })
})

describe('HotspotLayer — wave 10', () => {
  let layer: HotspotLayer

  beforeEach(() => {
    stubCanvasContext()
    layer = new HotspotLayer()
  })

  afterEach(() => {
    layer.dispose()
    restoreCanvasContext()
  })

  /** The selection ring is parented to the selected dot, not to the group. */
  function pulseOf(): Mesh | undefined {
    return (dotOf(layer) as unknown as Mesh).children[0] as Mesh | undefined
  }

  it('rings the selected dot once, then stops', async () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.setSelected(structure.id)
    layer.update(camera)

    const pulse = pulseOf()
    expect(pulse).toBeDefined()
    expect(pulse!.visible).toBe(true)
    // Group children stay one halo and one dot per structure.
    expect(layer.group.children).toHaveLength(2)

    await sleep(470)
    layer.update(camera)

    expect(pulseOf()).toBeUndefined()
    expect(layer.isAnimating).toBe(false)
  })

  it('does not ring again for a structure that is already selected', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.setSelected(structure.id)
    layer.update(camera)
    const scale = pulseOf()!.scale.x

    layer.setSelected(structure.id)
    layer.update(camera)

    expect(pulseOf()!.scale.x).toBeGreaterThanOrEqual(scale)
  })

  it('has no ring under reduced motion', () => {
    layer.dispose()
    layer = new HotspotLayer({ reducedMotion: true })
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())

    layer.setSelected(structure.id)
    layer.update(camera)

    expect(pulseOf()).toBeUndefined()
    expect(layer.isAnimating).toBe(false)
  })

  it('hides a marker and makes it unpickable until it is shown again', () => {
    const camera = createCamera()
    const structure = createStructure({
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    layer.attach([structure], createNormalisedSphere())
    layer.update(camera)
    const at = layer.screenPosition(structure.id, camera, 800, 600)!

    layer.setHidden(structure.id, true)

    expect(layer.hiddenIds).toEqual([structure.id])
    expect(layer.pick(at.x, at.y, camera, 800, 600)).toBeNull()
    expect(layer.screenPosition(structure.id, camera, 800, 600)!.visible).toBe(false)

    layer.setHidden(structure.id, false)
    layer.update(camera)

    expect(layer.pick(at.x, at.y, camera, 800, 600)?.id).toBe(structure.id)
  })

  it('hides markers on the clipped side of a section plane', () => {
    const camera = createCamera()
    const front = createStructure({
      id: 'front',
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    const top = createStructure({
      id: 'top',
      anchorPosition: [0, FIXTURE_RADIUS, 0],
    })
    layer.attach([front, top], createNormalisedSphere())

    // Keeps z <= 0: the front marker is on the removed side.
    layer.setClipPlane(new Plane(new Vector3(0, 0, -1), 0))
    layer.update(camera)

    expect(dotOf(layer, 0).material.opacity).toBe(0)
    expect(dotOf(layer, 1).material.opacity).toBeGreaterThan(0)
  })

  it('reports every marker to a screen-state visitor without allocating a result', () => {
    const camera = createCamera()
    const front = createStructure({
      id: 'front',
      anchorPosition: [0, 0, FIXTURE_RADIUS],
    })
    const back = createStructure({
      id: 'back',
      anchorPosition: [0, 0, -FIXTURE_RADIUS],
    })
    layer.attach([front, back], createNormalisedSphere())
    layer.update(camera)

    const seen: [number, number][] = []
    layer.forEachScreenState(camera, 800, 600, (index, x, _y, opacity) => {
      seen.push([index, opacity])
      expect(x).toBeCloseTo(400, 0)
    })

    expect(seen.map(([index]) => index)).toEqual([0, 1])
    expect(seen[0]![1]).toBeGreaterThan(0.9)
    expect(seen[1]![1]).toBeLessThan(0.35)
  })
})

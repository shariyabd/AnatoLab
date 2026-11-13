import { describe, expect, it } from 'vitest'
import { Box3, Mesh, ShaderMaterial, Vector3, type BufferGeometry } from 'three'
import {
  BODY_SHELL_NAME,
  SKELETON_HINT_NAME,
  createBodyShell,
  createFloorDisc,
  readUniform,
} from './bodyShell'
import { disposeObject3D } from '../dispose'

function part(
  shell: ReturnType<typeof createBodyShell>,
  name: string,
): Mesh<BufferGeometry, ShaderMaterial> {
  const mesh = shell.group.getObjectByName(name)
  expect(mesh).toBeInstanceOf(Mesh)
  return mesh as Mesh<BufferGeometry, ShaderMaterial>
}

/**
 * Fraction of triangles whose winding agrees with their vertex normals. A
 * front-face-culled translucent shell with reversed winding shows its inside
 * wall, so this has to be ~1 for the whole merged figure.
 */
function windingAgreement(geometry: BufferGeometry): number {
  const position = geometry.getAttribute('position')
  const normal = geometry.getAttribute('normal')
  const index = geometry.getIndex()!
  const [a, b, c, na, nb, nc] = Array.from({ length: 6 }, () => new Vector3())
  let agree = 0
  let total = 0
  for (let i = 0; i < index.count; i += 3) {
    const [ia, ib, ic] = [index.getX(i), index.getX(i + 1), index.getX(i + 2)]
    a!.fromBufferAttribute(position, ia)
    b!.fromBufferAttribute(position, ib)
    c!.fromBufferAttribute(position, ic)
    const face = b!.clone().sub(a!).cross(c!.clone().sub(a!))
    if (face.lengthSq() < 1e-12) continue // degenerate pole triangles
    na!.fromBufferAttribute(normal, ia)
    nb!.fromBufferAttribute(normal, ib)
    nc!.fromBufferAttribute(normal, ic)
    total += 1
    if (face.dot(na!.clone().add(nb!).add(nc!)) > 0) agree += 1
  }
  return agree / total
}

describe('body shell', () => {
  it('fits the atlas body: soles at -5, crown at +5, centred on x', () => {
    const shell = createBodyShell()
    const bounds = new Box3().setFromObject(part(shell, BODY_SHELL_NAME))

    expect(bounds.min.y).toBeCloseTo(-5, 1)
    expect(bounds.max.y).toBeCloseTo(5, 1)
    expect(bounds.min.x).toBeCloseTo(-bounds.max.x, 3)
    // Wider than deep, as a standing figure is.
    const size = bounds.getSize(new Vector3())
    expect(size.x).toBeGreaterThan(size.z * 1.5)
    shell.dispose()
  })

  it('winds every part outward so front-face culling shows the outer wall', () => {
    const shell = createBodyShell()
    expect(windingAgreement(part(shell, BODY_SHELL_NAME).geometry)).toBeGreaterThan(0.99)
    expect(windingAgreement(part(shell, SKELETON_HINT_NAME).geometry)).toBeGreaterThan(0.99)
    shell.dispose()
  })

  it('uses a translucent rim material that never writes depth', () => {
    const shell = createBodyShell()
    const material = part(shell, BODY_SHELL_NAME).material
    expect(material).toBeInstanceOf(ShaderMaterial)
    expect(material.transparent).toBe(true)
    expect(material.depthWrite).toBe(false)
    shell.dispose()
  })

  it('scales its opacity, clamps it, and hides itself at zero', () => {
    const shell = createBodyShell()
    const material = part(shell, BODY_SHELL_NAME).material

    shell.setOpacity(0.4)
    expect(readUniform(material, 'uOpacity')).toBeCloseTo(0.4)
    expect(shell.group.visible).toBe(true)

    shell.setOpacity(7)
    expect(shell.opacity).toBe(1)

    shell.setOpacity(0)
    expect(shell.group.visible).toBe(false)
    shell.dispose()
  })

  it('raises the rim and brings the skeleton forward under X-ray', () => {
    const shell = createBodyShell()
    const skin = part(shell, BODY_SHELL_NAME).material
    const bone = part(shell, SKELETON_HINT_NAME).material
    const rimBefore = readUniform(skin, 'uRimStrength')!
    const boneBefore = readUniform(bone, 'uBaseAlpha')!

    shell.setXray(true)
    expect(shell.xray).toBe(true)
    expect(readUniform(skin, 'uRimStrength')!).toBeGreaterThan(rimBefore)
    expect(readUniform(bone, 'uBaseAlpha')!).toBeGreaterThan(boneBefore)

    shell.setXray(false)
    expect(readUniform(skin, 'uRimStrength')).toBeCloseTo(rimBefore)
    shell.dispose()
  })

  it('can leave the skeleton hint out', () => {
    const shell = createBodyShell({ skeleton: false })
    expect(shell.group.getObjectByName(SKELETON_HINT_NAME)).toBeUndefined()
    shell.dispose()
  })

  it('disposes every geometry and material it created', () => {
    const shell = createBodyShell()
    const floor = createFloorDisc()
    const disposed: string[] = []
    for (const mesh of [
      part(shell, BODY_SHELL_NAME),
      part(shell, SKELETON_HINT_NAME),
      floor as Mesh<BufferGeometry, ShaderMaterial>,
    ]) {
      mesh.geometry.addEventListener('dispose', () => disposed.push(`${mesh.name}:geometry`))
      mesh.material.addEventListener('dispose', () => disposed.push(`${mesh.name}:material`))
    }

    shell.dispose()
    expect(disposed).toHaveLength(4)
    disposeObject3D(floor)
    expect(disposed).toHaveLength(6)
    expect(shell.group.children).toHaveLength(0)
  })
})

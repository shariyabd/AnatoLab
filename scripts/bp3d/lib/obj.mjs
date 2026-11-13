/**
 * Wavefront OBJ, as BodyParts3D 4.0 writes it.
 *
 * Every element file is a comment header (licence, FMA concept, English name,
 * bounds in millimetres), then `v` positions, `vn` normals and `f a//a b//b c//c`
 * triangles. There are no texture coordinates, no groups and no materials, so the
 * parser reads positions and faces and nothing else: the normals are recomputed
 * after welding and simplification anyway, and carrying the source ones through
 * a decimation would only produce normals that belong to vertices that no
 * longer exist.
 *
 * Polygons with more than three corners are fan-triangulated rather than
 * rejected, and negative (relative) indices are honoured, so the parser is not
 * silently wrong on an OBJ that is valid but written by another tool.
 */

/** Header keys as BodyParts3D writes them, mapped to the property we expose. */
const HEADER_KEYS = {
  'File ID': 'elementId',
  'Representation ID': 'representationId',
  'Concept ID': 'fma',
  'English name': 'name',
  'Bounds(mm)': 'bounds',
  'Volume(cm3)': 'volume',
}

/**
 * The comment header only. Cheap enough to run over all 2,000+ elements to
 * build a name index, because it stops at the first non-comment line.
 */
export function parseObjHeader(text) {
  const header = {}

  for (const line of text.split('\n')) {
    if (!line.startsWith('#')) {
      if (line.trim() === '') continue
      break
    }

    const matched = line.match(/^#\s*([^:]+?)\s*:\s*(.*)$/)
    if (!matched) continue

    const key = HEADER_KEYS[matched[1].trim()]
    if (key === undefined) continue

    const value = matched[2].trim()

    if (key === 'bounds') {
      const numbers = value.match(/-?\d+(?:\.\d+)?(?:e[-+]?\d+)?/gi)?.map(Number) ?? []
      if (numbers.length === 6) {
        header.bounds = { min: numbers.slice(0, 3), max: numbers.slice(3, 6) }
      }
    } else if (key === 'volume') {
      header.volume = Number.parseFloat(value)
    } else {
      header[key] = value
    }
  }

  return header
}

/**
 * Positions and triangle indices.
 *
 * @returns {{ positions: Float32Array, indices: Uint32Array, header: object }}
 */
export function parseObj(text) {
  const positions = []
  const indices = []

  let lineStart = 0
  const length = text.length

  while (lineStart < length) {
    let lineEnd = text.indexOf('\n', lineStart)
    if (lineEnd === -1) lineEnd = length

    const first = text.charCodeAt(lineStart)
    const second = text.charCodeAt(lineStart + 1)

    // 'v' followed by a space or tab — not 'vn' or 'vt'.
    if (first === 118 && (second === 32 || second === 9)) {
      const parts = text
        .slice(lineStart + 2, lineEnd)
        .trim()
        .split(/\s+/)
      positions.push(Number(parts[0]), Number(parts[1]), Number(parts[2]))
    } else if (first === 102 && (second === 32 || second === 9)) {
      const corners = text
        .slice(lineStart + 2, lineEnd)
        .trim()
        .split(/\s+/)
        .map((corner) => {
          const index = Number.parseInt(corner.split('/')[0], 10)
          // OBJ indices are 1-based; negative ones count back from the end.
          return index < 0 ? positions.length / 3 + index : index - 1
        })

      for (let i = 1; i + 1 < corners.length; i++) {
        indices.push(corners[0], corners[i], corners[i + 1])
      }
    }

    lineStart = lineEnd + 1
  }

  const vertexCount = positions.length / 3

  for (const index of indices) {
    if (!Number.isInteger(index) || index < 0 || index >= vertexCount) {
      throw new Error(`OBJ face references vertex ${index + 1}, but only ${vertexCount} exist.`)
    }
  }

  return {
    positions: Float32Array.from(positions),
    indices: Uint32Array.from(indices),
    header: parseObjHeader(text.slice(0, 2048)),
  }
}

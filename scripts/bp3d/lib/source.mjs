/**
 * The raw BodyParts3D 4.0 download, and the indexes over it.
 *
 * The raw files never live in the repository (docs/asset-register.md BPD-01):
 * they sit in a directory named by `--source=<dir>` or `BP3D_SOURCE`, laid out
 * exactly as the archive unzips —
 *
 *   <source>/partof_BP3D_4.0_obj_99/FJxxxx.obj     1,258 part-of elements
 *   <source>/isa_BP3D_4.0_obj_99/FJxxxx.obj        2,234 is-a elements (optional)
 *   <source>/partof_element_parts.txt              concept → element (part-of tree)
 *   <source>/isa_element_parts.txt                 concept → element (is-a tree)
 *   <source>/partof_parts_list_e.txt, isa_parts_list_e.txt   concept names
 *
 * `node scripts/bp3d/fetch.mjs` produces that layout.
 *
 * An element is one OBJ file, one mesh. A concept (an FMA id) is a *set* of
 * elements, and the sets overlap — a wall element belongs to "heart", "right
 * ventricle" and "tricuspid valve" at once. Both trees are merged: a concept
 * that appears in both resolves to the union of its elements, restricted to the
 * elements actually present on disk, so a map may name a concept from either
 * tree without knowing which one it came from.
 */

import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs'
import { homedir } from 'node:os'
import { join, resolve } from 'node:path'

import { parseObj, parseObjHeader } from './obj.mjs'

export const ELEMENT_DIRECTORIES = ['partof_BP3D_4.0_obj_99', 'isa_BP3D_4.0_obj_99']
export const ELEMENT_PART_FILES = ['partof_element_parts.txt', 'isa_element_parts.txt']
export const PART_LIST_FILES = ['partof_parts_list_e.txt', 'isa_parts_list_e.txt']

/** Where the raw download lives when nothing says otherwise. Never inside the repo. */
export function defaultSourceDir() {
  return process.env.BP3D_SOURCE
    ? resolve(process.env.BP3D_SOURCE)
    : join(homedir(), '.cache', 'anatolab', 'bp3d')
}

const FMA_PATTERN = /^FMA\d+$/
const ELEMENT_PATTERN = /^FJ\d+M?$/

export function isConceptId(value) {
  return typeof value === 'string' && FMA_PATTERN.test(value)
}

export function isElementId(value) {
  return typeof value === 'string' && ELEMENT_PATTERN.test(value)
}

function readTable(path) {
  if (!existsSync(path)) return []

  return readFileSync(path, 'utf8')
    .split('\n')
    .slice(1)
    .map((line) => line.replace(/\r$/, ''))
    .filter((line) => line.trim() !== '')
    .map((line) => line.split('\t'))
}

/** Bump when the index shape changes, so a stale cache is rebuilt rather than trusted. */
const INDEX_VERSION = 2
const INDEX_FILE = '.anatolab-element-index.json'

/**
 * Opens a source directory. Throws, with the fix, when it is not one.
 */
export function openSource(dir = defaultSourceDir()) {
  const root = resolve(dir)
  const directories = ELEMENT_DIRECTORIES.map((name) => join(root, name)).filter((path) =>
    existsSync(path),
  )

  if (directories.length === 0) {
    throw new Error(
      `No BodyParts3D elements under ${root}. Run \`node scripts/bp3d/fetch.mjs --source=${root}\` ` +
        'or point BP3D_SOURCE / --source at the unzipped archive.',
    )
  }

  // Element id → absolute path. The part-of directory wins when both hold the
  // same id: it is the archive the adoption record names first.
  const elementPaths = new Map()

  for (const directory of directories) {
    for (const file of readdirSync(directory)) {
      if (!file.endsWith('.obj')) continue

      const id = file.slice(0, -'.obj'.length)
      if (!elementPaths.has(id)) elementPaths.set(id, join(directory, file))
    }
  }

  const index = loadElementIndex(root, elementPaths)

  // Concept → elements, merged across both trees and restricted to what exists.
  const conceptElements = new Map()
  const conceptNames = new Map()

  const claim = (concept, element) => {
    if (!elementPaths.has(element)) return

    let set = conceptElements.get(concept)
    if (!set) conceptElements.set(concept, (set = new Set()))
    set.add(element)
  }

  for (const file of ELEMENT_PART_FILES) {
    for (const [concept, name, element] of readTable(join(root, file))) {
      if (!conceptNames.has(concept)) conceptNames.set(concept, name)
      claim(concept, element)
    }
  }

  for (const file of PART_LIST_FILES) {
    for (const [concept, , name] of readTable(join(root, file))) {
      if (!conceptNames.has(concept)) conceptNames.set(concept, name)
    }
  }

  // Every element is, by its own header, a member of its own concept. The
  // tables already say so for almost all of them; this closes the gap for any
  // that are not listed.
  for (const [element, info] of Object.entries(index)) {
    if (info.fma) {
      claim(info.fma, element)
      if (!conceptNames.has(info.fma) && info.name) conceptNames.set(info.fma, info.name)
    }
  }

  const geometryCache = new Map()

  return {
    root,
    directories,

    hasElement: (id) => elementPaths.has(id),
    listElements: () => [...elementPaths.keys()].sort(),
    elementInfo: (id) => index[id] ?? null,

    /** The elements a concept id or element id stands for. Empty when unknown. */
    expand(token) {
      if (isElementId(token)) return elementPaths.has(token) ? new Set([token]) : new Set()
      return new Set(conceptElements.get(token) ?? [])
    },

    conceptName: (id) => conceptNames.get(id) ?? index[id]?.name ?? null,

    /** Parsed geometry in the BodyParts3D body frame (millimetres). Cached. */
    readElement(id) {
      if (geometryCache.has(id)) return geometryCache.get(id)

      const path = elementPaths.get(id)
      if (!path) throw new Error(`Element ${id} is not in the source directory ${root}.`)

      const parsed = parseObj(readFileSync(path, 'utf8'))
      geometryCache.set(id, parsed)

      return parsed
    },
  }
}

/**
 * Element id → { fma, name, bounds, triangles }, read from each file's header.
 *
 * Cached beside the download because reading 2,000+ headers takes seconds and
 * the answer only changes when the archive does.
 */
function loadElementIndex(root, elementPaths) {
  const cachePath = join(root, INDEX_FILE)

  if (existsSync(cachePath)) {
    try {
      const cached = JSON.parse(readFileSync(cachePath, 'utf8'))
      if (
        cached.version === INDEX_VERSION &&
        Object.keys(cached.elements).length === elementPaths.size
      ) {
        return cached.elements
      }
    } catch {
      // Unreadable cache: rebuild it below.
    }
  }

  const elements = {}

  for (const [id, path] of elementPaths) {
    const text = readFileSync(path, 'utf8')
    const header = parseObjHeader(text.slice(0, 2048))
    let faces = 0

    for (let at = text.indexOf('\nf '); at !== -1; at = text.indexOf('\nf ', at + 3)) faces++

    elements[id] = {
      fma: header.fma ?? null,
      name: header.name ?? null,
      bounds: header.bounds ?? null,
      triangles: faces,
    }
  }

  try {
    writeFileSync(cachePath, JSON.stringify({ version: INDEX_VERSION, elements }))
  } catch {
    // A read-only source directory is fine; the index is rebuilt next run.
  }

  return elements
}

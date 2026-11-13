/**
 * Tissue colours. BodyParts3D ships geometry only — no UVs, no materials — so
 * the colour a student sees is chosen here, once, per system and per layer.
 *
 * These are *specimen* colours (what the tissue looks like), deliberately not
 * the UI accent colours in BodyTaxonomySeeder, which exist to be told apart on
 * a chart rather than to look like a stomach. The thumbnail renderer and the
 * viewers may override them; the GLB carries them so a file opened anywhere
 * still reads as anatomy.
 */

export const SYSTEM_TISSUE = {
  cardiovascular: { color: '#9e2f2c', roughness: 0.45 },
  respiratory: { color: '#d99a95', roughness: 0.55 },
  nervous: { color: '#e3c6b4', roughness: 0.6 },
  digestive: { color: '#b85a55', roughness: 0.5 },
  urinary: { color: '#a8544a', roughness: 0.5 },
  sensory: { color: '#e6cdb8', roughness: 0.45 },
  integumentary: { color: '#d7a68a', roughness: 0.65 },
  musculoskeletal: { color: '#e8dcc2', roughness: 0.7 },
  endocrine: { color: '#c98a5e', roughness: 0.55 },
  lymphatic: { color: '#b98a9a', roughness: 0.55 },
  reproductive: { color: '#c98590', roughness: 0.5 },
}

export const LAYER_TISSUE = {
  skin: { color: '#d7a68a', roughness: 0.65 },
  skeleton: { color: '#e8dcc2', roughness: 0.7 },
  muscles: { color: '#a8423a', roughness: 0.55 },
  arteries: { color: '#c0302b', roughness: 0.4 },
  veins: { color: '#3b5aa8', roughness: 0.4 },
  nerves: { color: '#e8cf6a', roughness: 0.5 },
  lymphatic: { color: '#7fb07a', roughness: 0.5 },
  organs: { color: '#c7746a', roughness: 0.5 },
}

export function systemMaterial(system) {
  const tissue = SYSTEM_TISSUE[system]
  if (!tissue) throw new Error(`No tissue colour for system "${system}".`)
  return { name: `${system}-tissue`, ...tissue }
}

export function layerMaterial(layer) {
  const tissue = LAYER_TISSUE[layer]
  if (!tissue) throw new Error(`No tissue colour for layer "${layer}".`)
  return { name: `${layer}-tissue`, ...tissue }
}

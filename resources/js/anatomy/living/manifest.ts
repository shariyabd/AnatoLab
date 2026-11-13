/**
 * From the C1 asset manifest to the viewer's `LivingLoadInput`.
 *
 * Pure mapping, no fetching: the host (the page's props, or the bridge
 * composable) owns getting the manifest; this only resolves its relative
 * `file` paths against a base URL and merges in what the manifest does not
 * know — display names and colours, which come translated from the server.
 */

import { PATH_KEYS } from './path'
import type {
  Bp3dManifest,
  LivingLayerKey,
  LivingLoadInput,
  LivingOrganDto,
  LivingPathNetworks,
  LivingPaths,
  LivingSex,
} from './types'

const LAYER_KEYS: readonly LivingLayerKey[] = [
  'skin',
  'skeleton',
  'muscles',
  'arteries',
  'veins',
  'nerves',
  'lymphatic',
  'organs',
]

export interface ManifestMappingOptions {
  /** Prefix for the manifest's relative paths. Default '/'. */
  readonly baseUrl?: string
  /** Per-slug display data (name, system, accent) from the server, already translated. */
  readonly organs?: Readonly<Record<string, Omit<LivingOrganDto, 'slug' | 'url' | 'placement'>>>
  /** Initial layer visibility overrides. */
  readonly visibleLayers?: Partial<Record<LivingLayerKey, boolean>>
}

export function toLivingLoadInput(
  manifest: Bp3dManifest,
  options: ManifestMappingOptions = {},
): LivingLoadInput {
  const base = (options.baseUrl ?? '/').replace(/\/?$/, '/')
  const resolve = (file: string): string =>
    /^(https?:)?\/\//.test(file) || file.startsWith('/') ? file : `${base}${file}`

  const layers = manifest.layers
    .filter((layer): layer is { key: LivingLayerKey; file: string } =>
      (LAYER_KEYS as readonly string[]).includes(layer.key),
    )
    .map((layer) => {
      const visible = options.visibleLayers?.[layer.key]
      return {
        key: layer.key,
        url: resolve(layer.file),
        ...(visible === undefined ? {} : { visible }),
      }
    })

  // The organs layer tags each reproductive organ with the body it belongs to.
  const sexes = new Map<string, LivingSex>()
  for (const node of manifest.layers.find((layer) => layer.key === 'organs')?.nodes ?? []) {
    if (node.sex === 'male' || node.sex === 'female') sexes.set(node.node, node.sex)
  }

  const organs: LivingOrganDto[] = manifest.organs.map((organ) => {
    const extra = options.organs?.[organ.slug]
    const sex = sexes.get(organ.slug)
    return {
      slug: organ.slug,
      system: { slug: organ.system },
      ...(sex === undefined ? {} : { sex }),
      ...extra,
      url: resolve(organ.file),
      ...(organ.placement === undefined ? {} : { placement: organ.placement }),
    }
  })

  const paths: LivingPaths = {}
  const networks: LivingPathNetworks = {}
  for (const key of PATH_KEYS) {
    const points = manifest.paths[key]
    if (points !== undefined) paths[key] = points
    const network = manifest.pathNetworks?.[key]
    if (network !== undefined && network.length > 0) networks[key] = network
  }

  return { layers, organs, paths, networks }
}

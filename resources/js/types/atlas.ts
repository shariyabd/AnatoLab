/**
 * The Body Atlas page payload (handover 18 C6; the BodyParts3D body from
 * handover 19, lane B-ATLAS-V2).
 *
 * `AtlasOrgan` is the library's `AtlasOrganDto` plus the copy the selected
 * organ card shows; `AtlasLayer` is its `AtlasLayerDto`. They are mirrored
 * exactly by app/Http/Resources/Atlas/AtlasOrganResource.php and
 * AtlasLayerResource.php; the composable hands them to the atlas untouched,
 * and the library ignores the extra keys.
 *
 * The DTO types are re-declared rather than imported from `@/anatomy/atlas`:
 * only `composables/useBodyAtlas.ts` may import the library (invariant 3), and a
 * structural copy here keeps pages and components on the right side of that
 * line. `useBodyAtlas.ts` checks at compile time that the two stay assignable.
 */

export type AtlasVec3 = readonly [number, number, number]

export type AtlasLayerKey =
  'skin' | 'skeleton' | 'muscles' | 'arteries' | 'veins' | 'nerves' | 'lymphatic' | 'organs'

/** The layer panel's order: outside in. */
export const ATLAS_LAYER_ORDER: readonly AtlasLayerKey[] = [
  'skin',
  'skeleton',
  'muscles',
  'arteries',
  'veins',
  'nerves',
  'lymphatic',
  'organs',
]

export type AtlasSex = 'male' | 'female'

export interface AtlasSystemRef {
  readonly slug: string
  readonly name: string
  readonly color: string
}

export interface AtlasOrganPlacement {
  readonly position: AtlasVec3
  readonly size: number
  readonly rotation: AtlasVec3
  readonly mirror?: boolean
}

export interface AtlasPartRef {
  readonly layer: AtlasLayerKey
  readonly node: string
}

export type AtlasOrganSource =
  | { readonly kind: 'layer'; readonly parts: readonly AtlasPartRef[] }
  | { readonly kind: 'model'; readonly url: string; readonly placement: AtlasOrganPlacement }

export interface AtlasKeyFact {
  readonly icon: string
  readonly label: string
  readonly value: string
}

export interface AtlasOrgan {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly system: AtlasSystemRef
  readonly accentColor: string
  readonly sex: AtlasSex | null
  readonly source: AtlasOrganSource
  /** False for a taxonomy draft: drawn in the body, not yet in the organ library. */
  readonly published: boolean
  /** Built wholly or partly from procedural geometry (handover 19 D7, C1). */
  readonly illustrative: boolean
  readonly tagline: string | null
  readonly thumbnailUrl: string | null
  readonly structureCount: number
  readonly keyFacts: readonly AtlasKeyFact[]
}

export interface AtlasLayer {
  readonly key: AtlasLayerKey
  readonly url: string
  readonly bytes: number
  readonly visible: boolean
  readonly system: string | null
  readonly nodeSystems?: Readonly<Record<string, string>>
  readonly sexNodes?: Readonly<Record<string, AtlasSex>>
  readonly redundantNodes?: readonly string[]
}

/** One legend row. `organCount` counts atlas organs, not the system's taxonomy. */
export interface AtlasSystem {
  readonly slug: string
  readonly name: string
  readonly color: string
  readonly organCount: number
}

export interface AtlasPageProps {
  readonly organs: readonly AtlasOrgan[]
  readonly layers: readonly AtlasLayer[]
  readonly systems: readonly AtlasSystem[]
}

export type AtlasLayerStatus = 'idle' | 'loading' | 'loaded' | 'failed'

/** Why the whole atlas cannot draw (a single layer failing is not this). */
export type AtlasFailure = {
  readonly reason: 'webgl-unavailable' | 'model-not-found' | 'decode-failed' | 'network'
  readonly detail: string
}

/**
 * Page-side types for Explore.
 *
 * The anatomy DTOs and viewer enums are re-exported from `@/anatomy/types`
 * rather than restated here. That file is the frozen contract the API
 * Resources mirror (docs/feature-plan.md §7.8); a second declaration of the
 * same shape is a second thing to keep in sync.
 *
 * Importing from `@/anatomy/` is otherwise forbidden (invariant 3), and this
 * is the one narrow exception: `types.ts` is declarations only — no runtime
 * code, no imports of its own — so a `import type` from it is erased at build
 * and creates no dependency on the viewer library. Anything with behaviour
 * still comes through `useAnatomyViewer`, and only through it.
 */

export type {
  CapabilityDegraded,
  OrganDto,
  SectionAxis,
  StructureDto,
  StructureId,
  ViewerLayer,
  ViewState,
} from '@/anatomy/types'

import type { StructureDto } from '@/anatomy/types'

/**
 * One card in the organ library.
 *
 * Mirrors `App\Http\Resources\Explore\ExploreOrganResource` — deliberately not
 * an `OrganDto`: a card draws a thumbnail and a name, and shipping every
 * structure of every organ to do that is what `OrganSummaryResource` exists to
 * avoid. `modelUrl` is here only so hovering a card can warm the GLB.
 */
export interface ExploreOrganCard {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly scientificName: string | null
  readonly description: string | null
  readonly accentColor: string
  readonly thumbnailUrl: string | null
  readonly modelUrl: string
  readonly bodySystem?: { readonly slug: string; readonly name: string }
  readonly structureCount?: number
  /** The information panel's copy (handover 18, C1); null when the organ has none. */
  readonly editorial: OrganEditorial | null
  /** Whether the Body Atlas can place this organ (it has an `atlas_placement`). */
  readonly inAtlas?: boolean
}

/**
 * One inert row in the coverage roadmap — handover 16, handover 15 Phase 7.
 *
 * Mirrors `App\Http\Resources\Explore\UpcomingOrganResource`. The three keys
 * `ExploreOrganCard` has that this does not — `modelUrl`, `thumbnailUrl`,
 * `structureCount` — are missing on purpose and are documented on that
 * Resource. The type is the enforcement: a row that cannot be given a
 * `modelUrl` cannot be handed to `prefetchOrgan`, and one that cannot be
 * prefetched is one the panel cannot accidentally make clickable.
 */
export interface UpcomingOrganCard {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly scientificName: string | null
  readonly description: string | null
  readonly accentColor: string
  readonly bodySystem?: { readonly slug: string; readonly name: string }
}

/** One entry in a structure's `relatedStructures`. */
export interface RelatedStructure {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly taTerm: string | null
  readonly relationType: string | null
  readonly relationLabel: string | null
}

/**
 * The info panel's payload for one structure.
 *
 * Mirrors `App\Http\Resources\Anatomy\StructureDetailResource`: a superset of
 * `StructureDto`, so the same object can be handed straight to the viewer
 * without a transform.
 */
export interface StructureDetail extends StructureDto {
  readonly location: string | null
  /** Handover 24: simpler text for Explorer mode; null falls back to `description`. */
  readonly explorerDescription?: string | null
  /** Handover 24: deeper notes for Advanced mode. */
  readonly advancedNotes?: string | null
  readonly metadata: Readonly<Record<string, unknown>>
  readonly organ: {
    readonly id: string
    readonly slug: string
    readonly name: string
    readonly accentColor: string
  }
  readonly relatedStructures?: readonly RelatedStructure[]
}

/**
 * One row of the information panel's `KEY FACTS` block.
 *
 * `icon` is a name resolved by `Components/Atelier/Icon.vue`; an unknown name
 * renders nothing rather than a broken glyph.
 */
export interface OrganKeyFact {
  readonly icon: string
  readonly label: string
  readonly value: string
}

/**
 * The editorial copy the information panel renders — handover 15 Phase 5,
 * delivered by handover 18 (C1).
 *
 * Rides on the library card (`ExploreOrganCard.editorial`), not on the
 * `OrganDto`, because that shape is frozen for the viewer. The page finds the
 * selected organ's card by slug. Every block that reads it is still
 * `v-if`-guarded: an organ with partial copy shows less, never invented text.
 */
export interface OrganEditorial {
  readonly tagline: string | null
  readonly keyFacts: readonly OrganKeyFact[]
  readonly medicalImportance: string | null
  readonly didYouKnow: string | null
}

/** One mission link on the information panel. Mirrors `ExplorePathwaysResource`. */
export interface OrganMissionLink {
  readonly slug: string
  readonly title: string
  readonly type: string
  readonly typeLabel: string
  readonly stepCount: number
}

/**
 * Where the panel's calls to action lead for the organ on stage — the Explore
 * page's `pathways` prop (`App\Http\Resources\Explore\ExplorePathwaysResource`).
 * Null when there is no organ on stage.
 */
export interface OrganPathways {
  readonly firstLesson: {
    readonly slug: string
    readonly title: string
    readonly estimatedMinutes: number
  } | null
  readonly lessonCount: number
  readonly missions: readonly OrganMissionLink[]
}

/** The five panes of the Explore page's right-hand panel (handovers 18 and 19). */
export type ExplorePanelTab = 'overview' | 'structure' | 'story' | 'health' | 'tutor'

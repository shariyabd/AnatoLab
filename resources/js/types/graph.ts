/**
 * Knowledge graph and pathway DTOs (handover 20).
 *
 * Mirror the JSON of `/api/v1/structures/{id}/graph`, `/api/v1/organs/{slug}/graph`,
 * `/api/v1/pathways` and `/api/v1/pathways/{slug}` exactly (each wrapped in `{ data }`).
 */

export type StructureRelationTypeValue =
  | 'adjacent'
  | 'part_of'
  | 'flows_into'
  | 'counterpart'
  | 'connects_to'
  | 'supplies'
  | 'drains'
  | 'innervates'
  | 'regulates'

export type PathwayKind =
  'blood_flow' | 'airway' | 'oxygen' | 'digestive' | 'neural' | 'urinary' | 'lymph' | 'hormonal'

/** A structure id (as in StructureDto) or `organ:<slug>` for a whole organ. */
export interface GraphNodeDto {
  id: string
  name: string
  organSlug: string
  kind: 'structure' | 'organ'
}

export interface GraphEdgeDto {
  from: string
  to: string
  type: StructureRelationTypeValue | 'pathway'
  label: string | null
}

export interface RelationGraphDto {
  root: Pick<GraphNodeDto, 'id' | 'name' | 'organSlug'>
  nodes: GraphNodeDto[]
  edges: GraphEdgeDto[]
}

export interface PathwayStepDto {
  position: number
  /** Null for a whole-organ step. */
  structureId: string | null
  organSlug: string
  name: string
  caption: string | null
  edgeLabel: string | null
}

export interface PathwayDto {
  slug: string
  name: string
  kind: PathwayKind
  steps: PathwayStepDto[]
}

export interface PathwaySummaryDto {
  slug: string
  name: string
  kind: PathwayKind
  stepCount: number
  organSlugs: string[]
}

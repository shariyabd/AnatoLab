/**
 * Body stories and conditions (handover 19, contract C4).
 *
 * Mirrored exactly by app/Http/Resources/Body/OrganStoryResource.php and
 * OrganConditionResource.php. The Explore page receives them as its `story`
 * and `conditions` props (both in its partial-reload list with `organ`), and
 * `GET /api/v1/organs/{slug}/story` returns `BodyStoryPayload`.
 *
 * Every string is already in the request's locale; icons, channels and
 * presets are identifiers and are never translated.
 */

/** How one body part talks to another. */
export type CommunicationChannel = 'nerve' | 'hormone' | 'blood' | 'lymph' | 'mechanical'

export type ConditionCategory = 'lifestyle' | 'disease' | 'injury' | 'ageing'

/**
 * The C5 pathology preset keys. Kept in step with `PATHOLOGY_PRESET_KEYS` in
 * resources/js/anatomy/pathology/presets.ts (and App\Enums\PathologyPreset);
 * re-declared here so pages need not import the viewer library (invariant 3).
 */
export type ConditionPreset =
  | 'tar-deposits'
  | 'fatty-infiltration'
  | 'nodular-scarring'
  | 'enlargement'
  | 'atrophy'
  | 'plaque-narrowing'
  | 'stones'
  | 'inflammation'
  | 'clouding'
  | 'ulceration'
  | 'demineralisation'
  | 'fracture'
  | 'tumour-mass'
  | 'swelling'
  | 'haemorrhage'
  | 'discolouration'
  | 'cysts'
  | 'thinning'

export interface StoryCard {
  readonly icon: string
  readonly title: string
  readonly detail: string
}

export interface StoryLink {
  /** Display name of the other body part, localised. */
  readonly partner: string
  /** Its organ slug when it is an organ in the taxonomy; null otherwise. */
  readonly organ: string | null
  readonly channel: CommunicationChannel
  readonly message: string
}

export interface StoryNumber {
  readonly label: string
  readonly value: string
}

export interface OrganStoryDto {
  readonly howItWorks: string
  readonly needs: readonly StoryCard[]
  readonly harms: readonly StoryCard[]
  readonly communication: readonly StoryLink[]
  /** First person, 80–140 words in English; spoken by useNarration (C7). */
  readonly narration: string
  readonly dailyNumbers: readonly StoryNumber[]
}

export interface OrganConditionDto {
  readonly slug: string
  readonly name: string
  readonly category: ConditionCategory
  readonly visualPreset: ConditionPreset
  /** 0–1, the default strength for `applyCondition`. */
  readonly intensity: number
  /** A model node, `<organ>__<structure>`, or null for the whole organ. */
  readonly targetStructure: string | null
  readonly summary: string
  readonly causes: readonly string[]
  readonly signs: readonly string[]
  readonly prevention: readonly string[]
  /** Always true: the picture is generated from the healthy mesh (decision D4). */
  readonly illustrative: boolean
}

export interface BodyStoryOrganRef {
  readonly slug: string
  readonly name: string
}

export interface BodyStoryPayload {
  readonly organ: BodyStoryOrganRef
  readonly story: OrganStoryDto | null
  readonly conditions: readonly OrganConditionDto[]
}

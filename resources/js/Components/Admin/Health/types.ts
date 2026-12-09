/**
 * Admin health page props — handover 36. Mirrors the Admin\Health resources.
 */

export type ReviewStatus = 'unreviewed' | 'draft' | 'in_review' | 'approved' | 'retired'

export interface AdminHealthSourceRef {
  readonly id?: string
  readonly title: string
  readonly publisher: string
  readonly url: string
  readonly trustTier: number
}

export interface AdminHealthStatement {
  readonly id: string
  readonly key: string | null
  readonly body: string
  readonly approvedBody: string | null
  readonly nutritionRole: string | null
  readonly ageBand: string
  readonly regions: readonly string[] | null
  readonly evidenceReference: string
  readonly contentVersion: number
  readonly reviewStatus: ReviewStatus
  readonly reviewedAt: string | null
  readonly reviewNotes: string | null
  readonly reviewer?: string | null
  readonly topic?: {
    readonly id: string
    readonly topic: string
    readonly subjectType: string
    readonly subjectKey: string
  }
  readonly source?: AdminHealthSourceRef & { readonly id: string }
  readonly updatedAt: string | null
}

export interface AdminHealthSource {
  readonly id: string
  readonly slug: string
  readonly title: string
  readonly publisher: string
  readonly url: string
  readonly sourceType: string
  readonly trustTier: number
  readonly accessedAt: string
  readonly licenceNote: string | null
  readonly statementCount?: number
  readonly redFlagCount?: number
}

export interface AdminRedFlag {
  readonly id: string
  readonly slug: string
  readonly label: string
  readonly description: string
  readonly actionText: string
  readonly bodySystemId: string | null
  readonly bodySystem?: string | null
  readonly healthSourceId: string
  readonly source?: AdminHealthSourceRef
  readonly regions: readonly string[] | null
  readonly reviewStatus: ReviewStatus
}

export interface PickerOption {
  readonly id: string
  readonly label: string
}

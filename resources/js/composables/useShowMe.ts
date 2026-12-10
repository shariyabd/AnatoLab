/**
 * The HTTP client for "Show me" demonstrations (handover 30).
 *
 * The only place a demonstration touches the network: the player and its
 * types in `resources/js/anatomy/commands/` stay framework-free (invariant 3).
 * Follows `useExamApi`'s convention — `fetch`, same-origin credentials, the
 * CSRF token from `<meta name="csrf-token">`, snake_case bodies, a `{data}`
 * envelope back. Nothing here throws: a failed match offers nothing, a failed
 * options call lists nothing, and a failed script says why.
 */

import type { DemonstrationScript } from '@/anatomy/commands/demonstration'
import { csrfToken, wireId } from '@/composables/useExamApi'

/** Mirrors App\Http\Resources\Demo\ShowMeOfferResource. */
export interface ShowMeOffer {
  readonly kind: 'demonstration' | 'link'
  readonly title: string
  /** Set for kind `demonstration`. */
  readonly pathwaySlug?: string
  /** Set for kind `link` (handover 31's tours). */
  readonly href?: string
  readonly matchedBy: 'alias' | 'keyword' | 'ai' | 'tour'
}

/** What `TutorPanel` emits as `show-me`. */
export type ShowMeOfferPayload = ShowMeOffer

/** Mirrors App\Http\Resources\Demo\ShowMeOptionResource. */
export interface ShowMeOption {
  readonly pathwaySlug: string
  readonly title: string
  readonly onStageSteps: number
}

export interface ShowMeScriptRequest {
  readonly organSlug: string
  readonly pathwaySlug?: string | null
  readonly query?: string | null
  readonly structureId?: string | number | null
}

export type ShowMeScriptResult =
  | { readonly ok: true; readonly script: DemonstrationScript }
  | { readonly ok: false; readonly error: 'not_demonstrable' | 'failed' }

const BASE = '/api/v1/show-me'

function headers(withBody: boolean): Record<string, string> {
  return {
    ...(withBody ? { 'Content-Type': 'application/json' } : {}),
    Accept: 'application/json',
    'X-CSRF-TOKEN': csrfToken(),
    'X-Requested-With': 'XMLHttpRequest',
  }
}

async function send(method: 'GET' | 'POST', url: string, body?: unknown): Promise<Response> {
  return fetch(url, {
    method,
    credentials: 'same-origin',
    headers: headers(body !== undefined),
    ...(body === undefined ? {} : { body: JSON.stringify(body) }),
  })
}

async function data<T>(response: Response): Promise<T | null> {
  try {
    const payload = (await response.json()) as { data?: T }
    return payload?.data ?? null
  } catch {
    return null
  }
}

function withStructure(
  body: Record<string, unknown>,
  structureId: string | number | null | undefined,
): Record<string, unknown> {
  return structureId === null || structureId === undefined || structureId === ''
    ? body
    : { ...body, structure_id: wireId(structureId) }
}

export function useShowMe() {
  /** Something to offer for the student's free text, or null (also on any failure). */
  async function match(
    query: string,
    organSlug: string,
    structureId?: string | number | null,
  ): Promise<ShowMeOffer | null> {
    try {
      const response = await send(
        'POST',
        `${BASE}/match`,
        withStructure({ query, organ_slug: organSlug }, structureId),
      )
      if (!response.ok) return null
      return (await data<{ offer: ShowMeOffer | null }>(response))?.offer ?? null
    } catch {
      return null
    }
  }

  /** The demonstration script for a pathway, the student's words, or a structure. */
  async function script(request: ShowMeScriptRequest): Promise<ShowMeScriptResult> {
    const body = withStructure(
      {
        organ_slug: request.organSlug,
        ...(request.pathwaySlug ? { pathway_slug: request.pathwaySlug } : {}),
        ...(request.query ? { query: request.query } : {}),
      },
      request.structureId,
    )

    try {
      const response = await send('POST', BASE, body)
      if (response.status === 404) return { ok: false, error: 'not_demonstrable' }
      if (!response.ok) return { ok: false, error: 'failed' }

      const result = await data<DemonstrationScript>(response)
      return result === null || !Array.isArray(result.steps)
        ? { ok: false, error: 'failed' }
        : { ok: true, script: result }
    } catch {
      return { ok: false, error: 'failed' }
    }
  }

  /** Pathways demonstrable on this organ (through this structure, when given). */
  async function options(
    organSlug: string,
    structureId?: string | number | null,
  ): Promise<ShowMeOption[]> {
    const params = new URLSearchParams({ organ: organSlug })
    if (structureId !== null && structureId !== undefined && structureId !== '') {
      params.set('structure', String(structureId))
    }

    try {
      const response = await send('GET', `${BASE}/options?${params.toString()}`)
      if (!response.ok) return []
      const list = await data<ShowMeOption[]>(response)
      return Array.isArray(list) ? list : []
    } catch {
      return []
    }
  }

  /** Records `demonstration_completed` server-side. True when it was accepted. */
  async function complete(pathwaySlug: string, stepsSeen: number): Promise<boolean> {
    try {
      const response = await send('POST', `${BASE}/complete`, {
        pathway_slug: pathwaySlug,
        steps_seen: Math.max(1, Math.min(40, Math.round(stepsSeen))),
      })
      return response.ok
    } catch {
      return false
    }
  }

  return { match, script, options, complete }
}

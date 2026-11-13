/**
 * Data for the tutor workspace page — handover 18 (C3).
 *
 *   GET /api/v1/ai/agents               → [{key, name, role, description}]
 *   GET /api/v1/ai/conversations        → [{id, title, contextType, contextId, updatedAt}]
 *   GET /api/v1/ai/conversations/{id}   → {…, messages: [{id, role, content, createdAt}]}
 *
 * The agent roster is fixed metadata, so if its endpoint is missing or fails
 * the page falls back to the built-in descriptions (the `tutor.agents.*`
 * catalog strings) instead of showing an error over four cards that never
 * change.
 */

import { ref, shallowRef } from 'vue'
import { jsonHeaders, unwrap } from '@/composables/useTutor'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type { TutorAgent, TutorConversation } from '@/types/tutor'

export type AgentKind = 'tutor' | 'quizmaster' | 'coach' | 'examiner' | 'other'

/** The built-in roster in the page's language (handover 19). */
export function defaultAgents(t: (key: string) => string): readonly TutorAgent[] {
  return (['tutor', 'quizmaster', 'coach', 'examiner'] as const).map((key) => ({
    key,
    name: t(`tutor.agents.${key}.name`),
    role: t(`tutor.agents.${key}.role`),
    description: t(`tutor.agents.${key}.description`),
  }))
}

/** Maps whatever key the server uses onto the four agents the page knows. */
export function agentKind(agent: Pick<TutorAgent, 'key' | 'name'>): AgentKind {
  const key = `${agent.key} ${agent.name}`.toLowerCase().replace(/[^a-z ]/g, '')
  if (key.includes('quiz')) return 'quizmaster'
  if (key.includes('coach') || key.includes('plan')) return 'coach'
  if (key.includes('exam')) return 'examiner'
  if (key.includes('tutor')) return 'tutor'

  return 'other'
}

async function getJson<T>(url: string, signal?: AbortSignal): Promise<T> {
  const response = await fetch(url, { headers: jsonHeaders(false), signal })
  if (!response.ok) throw new Error(String(response.status))

  return unwrap<T>(await response.json())
}

export function useTutorAgents() {
  const { t } = useTutorI18n()
  const agents = shallowRef<readonly TutorAgent[]>(defaultAgents(t))
  const isLoading = ref(false)

  async function load(): Promise<void> {
    isLoading.value = true
    try {
      const list = await getJson<TutorAgent[]>('/api/v1/ai/agents')
      agents.value = Array.isArray(list) && list.length > 0 ? list : defaultAgents(t)
    } catch {
      agents.value = defaultAgents(t)
    } finally {
      isLoading.value = false
    }
  }

  return { agents, isLoading, load }
}

export function useTutorConversations() {
  const { t } = useTutorI18n()
  const conversations = shallowRef<readonly TutorConversation[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  const openingId = ref<number | null>(null)
  const openError = ref<string | null>(null)

  async function load(): Promise<void> {
    isLoading.value = true
    error.value = null
    try {
      const list = await getJson<TutorConversation[]>('/api/v1/ai/conversations')
      conversations.value = Array.isArray(list) ? list : []
    } catch {
      error.value = t('tutor.history.load_failed')
    } finally {
      isLoading.value = false
    }
  }

  /** One conversation with its transcript, or null when it could not be read. */
  async function open(id: number): Promise<TutorConversation | null> {
    openingId.value = id
    openError.value = null
    try {
      return await getJson<TutorConversation>(`/api/v1/ai/conversations/${id}`)
    } catch {
      openError.value = t('tutor.history.open_failed')
      return null
    } finally {
      openingId.value = null
    }
  }

  return { conversations, isLoading, error, openingId, openError, load, open }
}

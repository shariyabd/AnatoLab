import { ref, shallowRef, watch, type Ref } from 'vue'
import type { BodyStoryPayload, OrganStoryDto } from '@/types/body'

/**
 * The selected organ's full story for the Living Body drawer, fetched when the
 * drawer opens (`GET /api/v1/organs/{slug}/story`, handover 19 C4) and cached
 * per slug for the life of the page. The page props carry only the narration;
 * forty full stories would be most of the page weight for one click.
 *
 * `slug` is null when nothing is selected, or when the organ has no story to
 * fetch (a draft organ) — then nothing is requested.
 */
export function useOrganStory(slug: Readonly<Ref<string | null>>, locale: Readonly<Ref<string>>) {
  const story = shallowRef<OrganStoryDto | null>(null)
  const isLoading = ref(false)
  const failed = ref(false)
  const cache = new Map<string, OrganStoryDto | null>()
  let token = 0

  async function load(target: string): Promise<void> {
    const cacheKey = `${locale.value}:${target}`
    if (cache.has(cacheKey)) {
      story.value = cache.get(cacheKey) ?? null
      failed.value = false
      return
    }

    const mine = ++token
    isLoading.value = true
    failed.value = false
    story.value = null
    try {
      const response = await fetch(`/api/v1/organs/${encodeURIComponent(target)}/story`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      })
      if (!response.ok) throw new Error(`HTTP ${String(response.status)}`)
      const body = (await response.json()) as { data: BodyStoryPayload }
      cache.set(cacheKey, body.data.story)
      if (mine === token) story.value = body.data.story
    } catch {
      // The drawer still shows the tagline, "right now" and the narration.
      if (mine === token) failed.value = true
    } finally {
      if (mine === token) isLoading.value = false
    }
  }

  watch(
    [slug, locale],
    ([next]) => {
      token += 1
      story.value = null
      failed.value = false
      isLoading.value = false
      if (next !== null) void load(next)
    },
    { immediate: true },
  )

  return {
    story,
    isLoading,
    failed,
    retry: (): void => {
      if (slug.value === null) return
      cache.delete(`${locale.value}:${slug.value}`)
      void load(slug.value)
    },
  }
}

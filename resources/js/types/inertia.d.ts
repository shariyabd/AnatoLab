export interface AuthUser {
  id: number
  name: string
  email: string
  role: 'student' | 'admin' | 'teacher'
  educationLevel: string
  difficultyPreference: string
  xp: number
  level: number
  /** Handover 44: display only, never an authorization decision. */
  isTeacher?: boolean
}

export interface NavItem {
  key: string
  label: string
  href: string
  icon: string | null
}

/**
 * Props HandleInertiaRequests shares with every page.
 *
 * Mirrors app/Http/Middleware/HandleInertiaRequests::share(). Adding a shared
 * prop means changing both — the two-way contract rule applies here as it does
 * to the viewer DTOs (docs/feature-plan.md §7.8).
 *
 * Declared as an augmentation of Inertia's own PageProps so `usePage()` is
 * typed everywhere without each call site repeating a generic. Note this does
 * NOT extend PageProps: PageProps is what we are adding to, and extending it
 * here would be circular.
 */
declare module '@inertiajs/core' {
  interface PageProps {
    auth: { user: AuthUser | null }
    navigation: Record<string, NavItem[]>
    /** Handover 24: presentation mode and narrator (LearningModeResolver::sharedProp). */
    learningMode: { mode: 'explorer' | 'student' | 'advanced'; narrator: string }
    flash: { success: string | null; error: string | null }
    /** Kept in step with the meta tag by app.ts; see HandleInertiaRequests. */
    csrfToken: string
    /** Handover 19 (C3): the request's locale, chosen by SetLocale. */
    locale: 'en' | 'bn'
    /** Every locale the switcher offers. */
    locales: { code: 'en' | 'bn'; label: string; nativeLabel: string }[]
    /** Flat UI catalog for `locale`, English merged underneath. Read through useI18n(). */
    messages: Record<string, string>
  }
}

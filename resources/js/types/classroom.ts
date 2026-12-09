/**
 * Classroom payloads — handover 44.
 *
 * Mirrors app/Http/Resources/Classroom/*. Privacy is part of the contract: no
 * roster or student-facing payload carries an email, and a student only ever
 * sees the teacher's display name.
 */

export type ClassroomMemberRole = 'student' | 'co_teacher'

/** A class as its teacher sees it (ClassroomResource). */
export interface TeacherClassroom {
  readonly uuid: string
  readonly name: string
  readonly description: string | null
  /** Present for the owner, a co-teacher and an admin only. */
  readonly joinCode: string
  readonly joinEnabled: boolean
  readonly archived: boolean
  readonly memberCount: number
  readonly lessonCount: number
  readonly teacherName: string
  readonly createdAt: string | null
}

/** One roster row (RosterEntryResource). Intentionally no email. */
export interface RosterEntry {
  readonly userId: number
  readonly displayName: string
  readonly role: ClassroomMemberRole
  readonly joinedAt: string
  readonly lastActiveAt: string | null
}

/** A class as a student sees it (StudentClassroomResource). */
export interface StudentClassroom {
  readonly id: string
  readonly name: string
  readonly teacherName: string
  readonly lessons?: readonly ClassLessonLink[]
}

/** A published class lesson, linked from the student's class list. */
export interface ClassLessonLink {
  readonly slug: string
  readonly title: string
  readonly estimatedMinutes: number
}

/** A class lesson row on the teacher's lesson list (TeacherLessonResource). */
export interface TeacherLesson {
  readonly id: string
  readonly slug: string
  readonly title: string
  readonly status: 'draft' | 'published'
  readonly statusLabel: string
  readonly stepCount: number
  readonly organName: string | null
  readonly authorName: string | null
  readonly updatedAt: string | null
}

/** One account on the admin's teacher-management page (TeacherAccountResource). */
export interface TeacherAccount {
  readonly id: number
  readonly name: string
  readonly email: string
  readonly role: 'student' | 'teacher' | 'admin'
  readonly roleLabel: string
  readonly classCount: number
}

<?php

declare(strict_types=1);

/*
| Enum labels (handover 19, lane B-SERVICE-I18N).
|
| Read by App\Enums\Concerns\TranslatesLabel as
| `enums.<snake_enum_name>.<case value>`. Every case of every enum that uses
| the trait has a line here and in lang/bn/enums.php (EnumLabelTest).
*/

return [

    'achievement_criterion' => [
        'mastery_at_least' => 'Reach a mastery score',
        'organ_explored' => 'Explore an organ',
        'structures_identified' => 'Identify structures',
        'lessons_completed' => 'Complete lessons',
        'streak_days' => 'Keep a daily streak',
        'structures_explored' => 'Explore structures',
        'all_organs_explored' => 'Explore every organ',
        'flashcard_reviews' => 'Review flashcards',
        'exams_passed' => 'Pass exams',
        'perfect_exams' => 'Score full marks in an exam',
        'certificates_earned' => 'Earn certificates',
    ],

    'assessment_mode' => [
        'practice' => 'Practice',
        'exam' => 'Exam',
    ],

    'assessment_scope' => [
        'organ' => 'Organ',
        'system' => 'Body system',
        'mixed' => 'Mixed review',
        'ai' => 'AI practice',
    ],

    'assessment_status' => [
        'in_progress' => 'In progress',
        'submitted' => 'Submitted',
        'expired' => 'Time ran out',
    ],

    'condition_category' => [
        'lifestyle' => 'Lifestyle',
        'disease' => 'Disease',
        'injury' => 'Injury',
        'ageing' => 'Ageing',
    ],

    'difficulty_preference' => [
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
    ],

    'education_level' => [
        'middle_school' => 'Middle school',
        'high_school' => 'High school',
        'advanced' => 'Advanced',
    ],

    'integrity_event_type' => [
        'tab_hidden' => 'Switched to another tab',
        'window_blur' => 'Left the exam window',
        'fullscreen_exit' => 'Left full screen',
        'copy_attempt' => 'Tried to copy',
        'paste_attempt' => 'Tried to paste',
        'context_menu' => 'Opened the right-click menu',
        'camera_denied' => 'Camera permission refused',
        'camera_lost' => 'Camera disconnected',
        'devtools_suspected' => 'Developer tools may be open',
    ],

    'knowledge_document_status' => [
        'pending' => 'Queued',
        'processing' => 'Processing',
        'indexed' => 'Indexed',
        'failed' => 'Failed',
    ],

    'knowledge_source_type' => [
        'textbook' => 'Textbook',
        'reference' => 'Anatomy reference',
        'curriculum' => 'Curriculum material',
        'lesson' => 'Teacher lesson',
    ],

    'lesson_progress_status' => [
        'in_progress' => 'In progress',
        'completed' => 'Completed',
    ],

    'lesson_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],

    'lesson_step_type' => [
        'objective' => 'Objective',
        'exploration' => '3D exploration',
        'explanation' => 'Explanation',
        'activity' => 'Activity',
        'knowledge_check' => 'Knowledge check',
        'reflection' => 'Reflection',
    ],

    'mission_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],

    'mission_step_outcome' => [
        'correct' => 'Correct',
        'correct_after_hint' => 'Correct, after a hint',
        'wrong' => 'Not this one',
    ],

    'mission_type' => [
        'trace_pathway' => 'Trace the pathway',
        'identify' => 'Find them all',
    ],

    'organ_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],

    'question_status' => [
        'draft' => 'Draft',
        'review' => 'Awaiting review',
        'published' => 'Published',
    ],

    'question_type' => [
        'mcq' => 'Multiple choice',
        'spatial' => 'Find it on the model',
        'short_answer' => 'Short answer',
    ],

    'recommended_activity' => [
        'lesson' => 'Lesson',
        'quiz' => 'Quiz',
    ],

    'simulation_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],

    'structure_relation_type' => [
        'adjacent' => 'Adjacent to',
        'part_of' => 'Part of',
        'flows_into' => 'Flows into',
        'counterpart' => 'Counterpart of',
        'connects_to' => 'Connects to',
        'supplies' => 'Supplies blood to',
        'drains' => 'Drains',
        'innervates' => 'Innervates',
        'regulates' => 'Regulates',
    ],

    'topic_type' => [
        'structure' => 'Structure',
        'organ' => 'Organ',
        'system' => 'Body system',
    ],

    'user_role' => [
        'student' => 'Student',
        'admin' => 'Administrator',
        'teacher' => 'Teacher',
    ],

    'classroom_member_role' => [
        'student' => 'Student',
        'co_teacher' => 'Co-teacher',
    ],

    // Handover 36 — health content enums.

    'health_topic_type' => [
        'function' => 'Function',
        'healthy_habits' => 'Healthy habits',
        'nutrition' => 'Nutrition',
        'risk_factors' => 'Risk factors',
        'conditions' => 'Conditions',
        'prevention' => 'Prevention',
        'warning_signs' => 'Warning signs',
        'professional_care' => 'Professional care',
    ],

    'health_source_type' => [
        'government' => 'Government',
        'public_health_org' => 'Public health organisation',
        'medical_institution' => 'Medical institution',
        'peer_reviewed' => 'Peer-reviewed',
        'clinical_guideline' => 'Clinical guideline',
    ],

    'review_status' => [
        'unreviewed' => 'Unreviewed',
        'draft' => 'Draft',
        'in_review' => 'In review',
        'approved' => 'Approved',
        'retired' => 'Retired',
    ],

    'health_age_band' => [
        'all' => 'Everyone',
        'under_13' => 'Under 13',
        '13_18' => '13 to 18',
        '18_plus' => '18 and over',
    ],

    'nutrition_role' => [
        'encourage' => 'Encourage',
        'limit' => 'Limit',
    ],

];

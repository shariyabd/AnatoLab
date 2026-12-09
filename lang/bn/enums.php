<?php

declare(strict_types=1);

/*
| Enum labels — Bangla (handover 19, lane B-SERVICE-I18N).
|
| Same keys as lang/en/enums.php. Terms follow lang/bn-glossary.json.
*/

return [

    'achievement_criterion' => [
        'mastery_at_least' => 'নির্দিষ্ট দক্ষতা স্কোরে পৌঁছান',
        'organ_explored' => 'একটি অঙ্গ অন্বেষণ করুন',
        'structures_identified' => 'গঠন শনাক্ত করুন',
        'lessons_completed' => 'পাঠ শেষ করুন',
        'streak_days' => 'প্রতিদিন টানা পড়াশোনা চালিয়ে যান',
        'structures_explored' => 'গঠনগুলো অন্বেষণ করুন',
        'all_organs_explored' => 'সব অঙ্গ অন্বেষণ করুন',
        'flashcard_reviews' => 'ফ্ল্যাশকার্ড পুনরালোচনা করুন',
        'exams_passed' => 'পরীক্ষায় উত্তীর্ণ হন',
        'perfect_exams' => 'কোনো পরীক্ষায় পূর্ণ নম্বর পান',
        'certificates_earned' => 'সনদ অর্জন করুন',
    ],

    'assessment_mode' => [
        'practice' => 'অনুশীলন',
        'exam' => 'পরীক্ষা',
    ],

    'assessment_scope' => [
        'organ' => 'অঙ্গ',
        'system' => 'তন্ত্র',
        'mixed' => 'মিশ্র পুনরালোচনা',
        'ai' => 'AI অনুশীলন',
    ],

    'assessment_status' => [
        'in_progress' => 'চলমান',
        'submitted' => 'জমা দেওয়া হয়েছে',
        'expired' => 'সময় শেষ',
    ],

    'condition_category' => [
        'lifestyle' => 'জীবনযাপন',
        'disease' => 'রোগ',
        'injury' => 'আঘাত',
        'ageing' => 'বার্ধক্য',
    ],

    'difficulty_preference' => [
        'beginner' => 'প্রাথমিক',
        'intermediate' => 'মাঝারি',
        'advanced' => 'উচ্চতর',
    ],

    'education_level' => [
        'middle_school' => 'নিম্ন মাধ্যমিক',
        'high_school' => 'মাধ্যমিক',
        'advanced' => 'উচ্চ মাধ্যমিক',
    ],

    'integrity_event_type' => [
        'tab_hidden' => 'অন্য ট্যাবে যাওয়া হয়েছে',
        'window_blur' => 'পরীক্ষার উইন্ডো ছেড়ে যাওয়া হয়েছে',
        'fullscreen_exit' => 'পূর্ণ পর্দা থেকে বের হওয়া হয়েছে',
        'copy_attempt' => 'কপি করার চেষ্টা',
        'paste_attempt' => 'পেস্ট করার চেষ্টা',
        'context_menu' => 'রাইট-ক্লিক মেনু খোলা হয়েছে',
        'camera_denied' => 'ক্যামেরার অনুমতি দেওয়া হয়নি',
        'camera_lost' => 'ক্যামেরার সংযোগ বিচ্ছিন্ন',
        'devtools_suspected' => 'ডেভেলপার টুলস খোলা থাকতে পারে',
    ],

    'knowledge_document_status' => [
        'pending' => 'অপেক্ষমাণ',
        'processing' => 'প্রক্রিয়াধীন',
        'indexed' => 'সূচিভুক্ত',
        'failed' => 'ব্যর্থ',
    ],

    'knowledge_source_type' => [
        'textbook' => 'পাঠ্যবই',
        'reference' => 'শারীরস্থানের সহায়ক গ্রন্থ',
        'curriculum' => 'শিক্ষাক্রম-উপকরণ',
        'lesson' => 'শিক্ষকের পাঠ',
    ],

    'lesson_progress_status' => [
        'in_progress' => 'চলমান',
        'completed' => 'সম্পন্ন',
    ],

    'lesson_status' => [
        'draft' => 'খসড়া',
        'published' => 'প্রকাশিত',
    ],

    'lesson_step_type' => [
        'objective' => 'শিখনফল',
        'exploration' => 'ত্রিমাত্রিক অন্বেষণ',
        'explanation' => 'ব্যাখ্যা',
        'activity' => 'কাজ',
        'knowledge_check' => 'জ্ঞান যাচাই',
        'reflection' => 'ভেবে দেখুন',
    ],

    'mission_status' => [
        'draft' => 'খসড়া',
        'published' => 'প্রকাশিত',
    ],

    'mission_step_outcome' => [
        'correct' => 'সঠিক',
        'correct_after_hint' => 'সঠিক, তবে ইঙ্গিত দেখে',
        'wrong' => 'এটি নয়',
    ],

    'mission_type' => [
        'trace_pathway' => 'পথটি অনুসরণ করুন',
        'identify' => 'সবগুলো খুঁজে বের করুন',
    ],

    'organ_status' => [
        'draft' => 'খসড়া',
        'published' => 'প্রকাশিত',
    ],

    'question_status' => [
        'draft' => 'খসড়া',
        'review' => 'পর্যালোচনার অপেক্ষায়',
        'published' => 'প্রকাশিত',
    ],

    'question_type' => [
        'mcq' => 'বহুনির্বাচনি',
        'spatial' => 'মডেলে খুঁজে বের করুন',
        'short_answer' => 'সংক্ষিপ্ত উত্তর',
    ],

    'recommended_activity' => [
        'lesson' => 'পাঠ',
        'quiz' => 'কুইজ',
    ],

    'simulation_status' => [
        'draft' => 'খসড়া',
        'published' => 'প্রকাশিত',
    ],

    'structure_relation_type' => [
        'adjacent' => 'পাশে অবস্থিত',
        'part_of' => 'যার অংশ',
        'flows_into' => 'যেখানে প্রবাহিত হয়',
        'counterpart' => 'বিপরীত পাশের প্রতিরূপ',
        'connects_to' => 'যার সাথে সংযুক্ত',
        'supplies' => 'যেখানে রক্ত সরবরাহ করে',
        'drains' => 'যেখান থেকে রক্ত বের করে আনে',
        'innervates' => 'যেখানে স্নায়ু সরবরাহ করে',
        'regulates' => 'যাকে নিয়ন্ত্রণ করে',
    ],

    'topic_type' => [
        'structure' => 'গঠন',
        'organ' => 'অঙ্গ',
        'system' => 'তন্ত্র',
    ],

    'user_role' => [
        'student' => 'শিক্ষার্থী',
        'admin' => 'প্রশাসক',
        'teacher' => 'শিক্ষক',
    ],

    'classroom_member_role' => [
        'student' => 'শিক্ষার্থী',
        'co_teacher' => 'সহ-শিক্ষক',
    ],

    // Handover 36 — health content enums.

    'health_topic_type' => [
        'function' => 'কাজ',
        'healthy_habits' => 'স্বাস্থ্যকর অভ্যাস',
        'nutrition' => 'পুষ্টি',
        'risk_factors' => 'ঝুঁকির কারণ',
        'conditions' => 'রোগ ও অবস্থা',
        'prevention' => 'প্রতিরোধ',
        'warning_signs' => 'সতর্কতার লক্ষণ',
        'professional_care' => 'পেশাদার চিকিৎসা',
    ],

    'health_source_type' => [
        'government' => 'সরকারি',
        'public_health_org' => 'জনস্বাস্থ্য সংস্থা',
        'medical_institution' => 'চিকিৎসা প্রতিষ্ঠান',
        'peer_reviewed' => 'পিয়ার-রিভিউড',
        'clinical_guideline' => 'ক্লিনিক্যাল নির্দেশিকা',
    ],

    'review_status' => [
        'unreviewed' => 'অপর্যালোচিত',
        'draft' => 'খসড়া',
        'in_review' => 'পর্যালোচনায়',
        'approved' => 'অনুমোদিত',
        'retired' => 'অবসরপ্রাপ্ত',
    ],

    'health_age_band' => [
        'all' => 'সবার জন্য',
        'under_13' => '১৩ বছরের কম',
        '13_18' => '১৩ থেকে ১৮',
        '18_plus' => '১৮ ও তার বেশি',
    ],

    'nutrition_role' => [
        'encourage' => 'বেশি খান',
        'limit' => 'কম খান',
    ],

];

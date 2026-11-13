<?php

declare(strict_types=1);

/*
| Exam and practice prose the server composes — Bangla (handover 19, lane B-SERVICE-I18N).
|
| Same keys as lang/en/exams.php. Numbers arrive in Bangla digits.
*/

return [

    'title' => [
        'practice' => ':scope অনুশীলন',
        'exam' => ':scope পরীক্ষা',
        'mixed_practice' => 'মিশ্র পুনরালোচনা অনুশীলন',
        'mixed_exam' => 'মিশ্র পুনরালোচনা পরীক্ষা',
        'ai' => 'AI অনুশীলন: :scope',
    ],

    'scope' => [
        'all_organs' => 'সব অঙ্গ',
    ],

    'certificate' => [
        'title' => ':scope পরীক্ষা',
        'mixed_title' => 'মিশ্র পুনরালোচনা পরীক্ষা',
    ],

    'difficulty' => [
        'foundation' => 'প্রাথমিক',
        'intermediate' => 'মাঝারি',
        'advanced' => 'উচ্চতর',
    ],

    'difficulty_notice' => [
        'sentence' => ':available, :topped_up',
        'available' => '{0} এখানে :level স্তরের কোনো প্রশ্ন নেই|[1,*] এখানে :level স্তরের মাত্র :countটি প্রশ্ন আছে',
        'topped_up' => '{1} তাই কাছাকাছি কাঠিন্য-স্তর থেকে :countটি প্রশ্ন নেওয়া হয়েছে।|[0,*] তাই কাছাকাছি কাঠিন্য-স্তরগুলো থেকে :countটি প্রশ্ন নেওয়া হয়েছে।',
    ],

    'errors' => [
        'question_in_open_exam' => 'এই প্রশ্নটি আপনার চলমান আরেকটি পরীক্ষার অংশ। আগে সেই পরীক্ষাটি শেষ করুন।',
        'session_closed' => 'এই সেশনটি বন্ধ হয়ে গেছে। এর ফলাফল প্রস্তুত।',
        'result_not_ready' => 'সেশনটি জমা দেওয়ার পরই ফলাফল দেখা যাবে।',
        'question_not_in_session' => 'প্রশ্নটি এই সেশনের অংশ নয়।',
        'no_questions' => 'এই পছন্দের জন্য এখনো কোনো প্রশ্ন নেই। অন্য কোনো অঙ্গ, তন্ত্র বা কাঠিন্য-স্তর বেছে নিন।',
    ],

];

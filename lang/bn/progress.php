<?php

declare(strict_types=1);

/*
| Progress prose the server composes — Bangla (handover 19, lane B-SERVICE-I18N).
|
| Same keys as lang/en/progress.php. Numbers arrive already in Bangla digits
| (App\Support\I18n\Phrase).
*/

return [

    'recommendation' => [
        'quiz_title' => ':organ কুইজ',
        'opening_reason' => ':organ নিয়ে আপনি এখনো কোনো প্রশ্নের উত্তর দেননি — আপনি কোথায় দাঁড়িয়ে আছেন, তা জানার সবচেয়ে দ্রুত উপায় এটিই।',
    ],

    'factor' => [
        'accuracy' => 'এই অংশে আপনার উত্তরগুলো এখনো ঠিক হচ্ছে না — আন্দাজে উত্তর না দিয়ে ব্যাখ্যাগুলো মন দিয়ে পড়ুন।',
        'recency' => 'এটি একসময় আপনার জানা ছিল। বেশ কিছুদিন পেরিয়ে গেছে; নতুন কিছু শুরু করার চেয়ে অল্প একটু ঝালিয়ে নিলে দ্রুত মনে পড়বে।',
        'hint_reliance' => 'আপনি এগুলো ঠিকই করছেন, তবে বেশির ভাগ সময় ইঙ্গিত দেখে। এবার কোনো ইঙ্গিত না খুলে একবার চেষ্টা করুন।',
        'coverage' => 'যে অংশগুলো অনুশীলন করেছেন সেগুলোতে আপনি ভালো করছেন, কিন্তু এখানকার অল্প কয়েকটি গঠনই আপনার দেখা হয়েছে — বাকিগুলো এখনো দেখা বাকি।',
    ],

    'activity' => [
        'with_context' => ':line · :context',
        'repeated' => ':line ×:count',

        'one' => [
            'organ_viewed' => 'একটি অঙ্গ খুলেছেন',
            'structure_selected' => 'একটি গঠন দেখেছেন',
            'structure_isolated' => 'একটি গঠন আলাদা করে দেখেছেন',
            'layer_changed' => 'মডেলের স্তর বদলেছেন',
            'lesson_started' => 'একটি পাঠ শুরু করেছেন',
            'lesson_completed' => 'একটি পাঠ শেষ করেছেন',
            'question_answered' => 'একটি প্রশ্নের উত্তর দিয়েছেন',
            'hint_requested' => 'একটি ইঙ্গিত দেখেছেন',
            'mission_started' => 'একটি মিশন শুরু করেছেন',
            'mission_completed' => 'একটি মিশন সম্পন্ন করেছেন',
            'ai_question_asked' => 'টিউটরকে একটি প্রশ্ন করেছেন',
            'simulation_started' => 'একটি সিমুলেশন শুরু করেছেন',
            'simulation_completed' => 'একটি সিমুলেশন সম্পন্ন করেছেন',
            'flashcard_reviewed' => 'একটি ফ্ল্যাশকার্ড পুনরালোচনা করেছেন',
            'tutor_action_run' => 'টিউটরকে মডেলে দেখাতে দেখেছেন',
            'point_ask' => 'একটি অংশ সম্পর্কে দ্রুত প্রশ্ন করেছেন',
            'voice_turn' => 'টিউটরকে কণ্ঠে প্রশ্ন করেছেন',
            'demonstration_completed' => 'মডেলে একটি নির্দেশিত প্রদর্শন দেখেছেন',
            'tour_completed' => 'একটি নির্দেশিত ট্যুর শেষ করেছেন',
        ],

        'many' => [
            'question_answered' => ':countটি প্রশ্নের উত্তর দিয়েছেন',
            'flashcard_reviewed' => ':countটি ফ্ল্যাশকার্ড পুনরালোচনা করেছেন',
            'hint_requested' => ':countটি ইঙ্গিত দেখেছেন',
            'ai_question_asked' => 'টিউটরকে :countটি প্রশ্ন করেছেন',
        ],
    ],

];

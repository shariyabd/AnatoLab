<?php

declare(strict_types=1);

/*
| Shared Bangla — what belongs to no single organ (handover 19, contract C3).
|
| Keyed by slug: the body systems BodyTaxonomySeeder and AnatomySeeder write,
| and the achievements AchievementSeeder, ExamAchievementSeeder and
| ExtendedAchievementSeeder write. BodyContentSeeder::seedShared() reads only
| `systems` and `achievements`; an unknown slug is skipped. Missions and
| simulations always belong to an organ, so they are translated in that
| organ's bn.php. System names follow lang/bn-glossary.json (`systems`).
*/

return [

    'systems' => [
        'cardiovascular' => [
            'name' => 'রক্তসংবহনতন্ত্র',
            'description' => 'হৃৎপিণ্ড ও রক্তনালি, যারা মিলে সারা দেহে রক্ত, অক্সিজেন, পুষ্টি, হরমোন আর তাপ বয়ে নিয়ে যায়।',
        ],
        'respiratory' => [
            'name' => 'শ্বসনতন্ত্র',
            'description' => 'শ্বাসপথ ও ফুসফুস, যেখানে অক্সিজেন রক্তে ঢোকে আর কার্বন ডাইঅক্সাইড রক্ত থেকে বেরিয়ে যায়।',
        ],
        'nervous' => [
            'name' => 'স্নায়ুতন্ত্র',
            'description' => 'মস্তিষ্ক, সুষুম্নাকাণ্ড ও স্নায়ু, যারা চারপাশের জগৎকে অনুভব করে, দেহের সব কাজের সমন্বয় করে, আর চিন্তা ও স্মৃতি তৈরি করে।',
        ],
        'digestive' => [
            'name' => 'পরিপাকতন্ত্র',
            'description' => 'পৌষ্টিকনালি ও এতে রস ঢালা গ্রন্থিগুলো, যারা খাবারকে এত ছোট অণুতে ভেঙে ফেলে যে তা রক্তে প্রবেশ করতে পারে।',
        ],
        'urinary' => [
            'name' => 'রেচনতন্ত্র',
            'description' => 'বৃক্ক ও এদের নিষ্কাশনকারী নালিপথ, যারা রক্ত ছাঁকে এবং দেহের পানি, লবণ ও অম্লের ভারসাম্য ঠিক রাখে।',
        ],
        'sensory' => [
            'name' => 'সংবেদী তন্ত্র',
            'description' => 'জ্ঞানেন্দ্রিয় এবং এদের সংকেত বহনকারী স্নায়ু, যারা আলো, শব্দ, চাপ ও রাসায়নিক উদ্দীপনাকে স্নায়ু উদ্দীপনায় রূপান্তর করে।',
        ],
        'integumentary' => [
            'name' => 'আবরণীতন্ত্র',
            'description' => 'ত্বক ও এর উপাঙ্গ — দেহের বাইরের সীমানা, আর তলের ক্ষেত্রফলের হিসাবে দেহের সবচেয়ে বড় অঙ্গ।',
        ],
        'musculoskeletal' => [
            'name' => 'কঙ্কাল ও পেশিতন্ত্র',
            'description' => 'অস্থি, অস্থিসন্ধি, পেশি, টেন্ডন ও লিগামেন্ট, যারা মিলে দেহকে আকৃতি দেয়, অঙ্গগুলোকে রক্ষা করে, আর পেশির সংকোচনকে চলনে পরিণত করে।',
        ],
        'endocrine' => [
            'name' => 'অন্তঃক্ষরা গ্রন্থিতন্ত্র',
            'description' => 'যেসব গ্রন্থি সরাসরি রক্তে হরমোন ছাড়ে; এরাই বৃদ্ধি, বিপাক, মানসিক চাপে সাড়া আর প্রজননচক্রের গতি ঠিক করে দেয়।',
        ],
        'lymphatic' => [
            'name' => 'লসিকা ও প্রতিরক্ষাতন্ত্র',
            'description' => 'লসিকাবাহিকা, লসিকাগ্রন্থি ও লসিকা অঙ্গ, যারা কলা থেকে তরল সংগ্রহ করে রক্তে ফিরিয়ে দেয়, আর সংক্রমণের মোকাবিলা করা শ্বেত রক্তকণিকাদের আশ্রয় দেয়।',
        ],
        'reproductive' => [
            'name' => 'প্রজননতন্ত্র',
            'description' => 'যেসব অঙ্গ জননকোষ ও যৌন হরমোন তৈরি করে, এবং যেখানে নিষেক ও গর্ভাবস্থা ঘটে।',
        ],
    ],

    'achievements' => [
        'heart-explorer' => [
            'name' => 'হৃৎপিণ্ড অভিযাত্রী',
            'description' => 'ত্রিমাত্রিক ভিউয়ারে হৃৎপিণ্ড খুলে দেখেছেন।',
        ],
        'structure-hunter' => [
            'name' => 'গঠন-সন্ধানী',
            'description' => 'দশটি ভিন্ন গঠন সঠিকভাবে চিনেছেন।',
        ],
        'first-steps' => [
            'name' => 'প্রথম পদক্ষেপ',
            'description' => 'আপনার প্রথম পাঠ শেষ করেছেন।',
        ],
        'blood-flow-master' => [
            'name' => 'রক্তপ্রবাহের ওস্তাদ',
            'description' => 'হৃৎপিণ্ডে ৮০% দক্ষতা অর্জন করেছেন।',
        ],
        'respiratory-specialist' => [
            'name' => 'শ্বসন বিশেষজ্ঞ',
            'description' => 'শ্বসনতন্ত্রে ৭০% দক্ষতা অর্জন করেছেন।',
        ],
        'three-day-streak' => [
            'name' => 'টানা তিন দিন',
            'description' => 'পরপর তিন দিন পড়াশোনা করেছেন।',
        ],
        'exam-ready' => [
            'name' => 'পরীক্ষার জন্য প্রস্তুত',
            'description' => 'আপনার প্রথম পরীক্ষায় উত্তীর্ণ হয়েছেন।',
        ],
        'perfect-score' => [
            'name' => 'পূর্ণ নম্বর',
            'description' => 'একটি পরীক্ষার প্রতিটি প্রশ্নের সঠিক উত্তর দিয়েছেন।',
        ],
        'certified' => [
            'name' => 'সনদপ্রাপ্ত',
            'description' => 'আপনার প্রথম সনদ অর্জন করেছেন।',
        ],
        'first-look' => [
            'name' => 'প্রথম দেখা',
            'description' => 'ত্রিমাত্রিক ভিউয়ারে আপনার প্রথম গঠনটি ঘুরে দেখেছেন।',
        ],
        'cartographer' => [
            'name' => 'মানচিত্রকার',
            'description' => 'প্রকাশিত প্রতিটি অঙ্গ অন্তত একবার খুলে দেখেছেন।',
        ],
        'flash-fluent' => [
            'name' => 'ফ্ল্যাশকার্ডে পারদর্শী',
            'description' => 'পঞ্চাশটি ফ্ল্যাশকার্ড পুনরালোচনা করেছেন।',
        ],
        'week-warrior' => [
            'name' => 'সপ্তাহের যোদ্ধা',
            'description' => 'টানা সাত দিন পড়াশোনা করেছেন।',
        ],
        'scholar' => [
            'name' => 'বিদ্বান',
            'description' => 'পাঁচটি পাঠ শেষ করেছেন।',
        ],
    ],

];

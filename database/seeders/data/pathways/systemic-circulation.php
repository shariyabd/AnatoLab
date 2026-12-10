<?php

declare(strict_types=1);

/*
| Systemic circulation (handover 20). The aortic valve has no structure row
| yet, so it appears as an edge label.
*/

return [
    'slug' => 'systemic-circulation',
    'kind' => 'blood_flow',
    'organ' => null,
    'body_system' => 'cardiovascular',
    'name' => ['en' => 'Systemic circulation', 'bn' => 'দেহ-সংবহন'],
    'description' => [
        'en' => 'The long loop that carries oxygen-rich blood from the left side of the heart to every tissue and returns oxygen-poor blood to the right side.',
        'bn' => 'বড় একটি চক্র: হৃৎপিণ্ডের বাম দিক থেকে অক্সিজেনসমৃদ্ধ রক্ত দেহের প্রতিটি কলায় যায় এবং অক্সিজেনহীন রক্ত হৃৎপিণ্ডের ডান দিকে ফিরে আসে।',
    ],
    'aliases' => [
        'en' => ['systemic circulation', 'blood flow to the body', 'heart to body', 'systemic circuit', 'oxygenated blood', 'oxygen-rich blood'],
        'bn' => ['দেহ-সংবহন', 'সিস্টেমিক সংবহন', 'দেহে রক্ত প্রবাহ', 'অক্সিজেনসমৃদ্ধ রক্ত'],
    ],
    'steps' => [
        [
            'at' => 'heart/left-atrium',
            'caption' => [
                'en' => 'Oxygen-rich blood from the lungs collects in the left atrium.',
                'bn' => 'ফুসফুস থেকে আসা অক্সিজেনসমৃদ্ধ রক্ত বাম অলিন্দে জমা হয়।',
            ],
        ],
        [
            'at' => 'heart/mitral-valve',
            'caption' => [
                'en' => 'The mitral valve opens to let blood into the left ventricle, then shuts so it cannot flow back.',
                'bn' => 'মাইট্রাল কপাটিকা খুলে রক্তকে বাম নিলয়ে যেতে দেয়, তারপর বন্ধ হয়ে যায় যাতে রক্ত ফিরে আসতে না পারে।',
            ],
        ],
        [
            'at' => 'heart/left-ventricle',
            'caption' => [
                'en' => 'The thick-walled left ventricle pumps the blood out to the whole body.',
                'bn' => 'পুরু দেয়ালের বাম নিলয় সারা দেহে রক্ত পাম্প করে পাঠায়।',
            ],
            'edge_label' => ['en' => 'through the aortic valve', 'bn' => 'অ্যাওর্টিক কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'heart/aorta',
            'caption' => [
                'en' => 'The aorta, the largest artery, carries the blood away from the heart.',
                'bn' => 'সবচেয়ে বড় ধমনি মহাধমনি রক্তকে হৃৎপিণ্ড থেকে দূরে বয়ে নিয়ে যায়।',
            ],
            'edge_label' => ['en' => 'branching into smaller arteries', 'bn' => 'ছোট ছোট ধমনিতে ভাগ হয়ে'],
        ],
        [
            'at' => 'vascular-system',
            'caption' => [
                'en' => 'Arteries branch into capillaries in every tissue, where oxygen and nutrients are delivered.',
                'bn' => 'ধমনিগুলো প্রতিটি কলায় কৈশিকনালিতে ভাগ হয়; সেখানে অক্সিজেন ও পুষ্টি পৌঁছে দেওয়া হয়।',
            ],
            'edge_label' => ['en' => 'collected by the veins', 'bn' => 'শিরায় জমা হয়ে'],
        ],
        [
            'at' => 'vascular-system/venae-cavae',
            'caption' => [
                'en' => 'The superior and inferior venae cavae return the oxygen-poor blood to the heart.',
                'bn' => 'ঊর্ধ্ব ও নিম্ন মহাশিরা অক্সিজেনহীন রক্ত হৃৎপিণ্ডে ফিরিয়ে আনে।',
            ],
        ],
        [
            'at' => 'heart/right-atrium',
            'caption' => [
                'en' => 'The blood re-enters the heart at the right atrium, and the cycle begins again.',
                'bn' => 'রক্ত ডান অলিন্দ দিয়ে আবার হৃৎপিণ্ডে ঢোকে, আর চক্রটি নতুন করে শুরু হয়।',
            ],
        ],
    ],
];

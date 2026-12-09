<?php

declare(strict_types=1);

/*
| The journey of one breath of oxygen, from the nose to the aorta
| (handover 20).
*/

return [
    'slug' => 'oxygen-pathway',
    'kind' => 'oxygen',
    'organ' => null,
    'body_system' => 'respiratory',
    'name' => ['en' => 'Oxygen pathway', 'bn' => 'অক্সিজেনের পথ'],
    'description' => [
        'en' => 'How oxygen travels from the air you breathe, through the lungs and the heart, into the blood that leaves for the body.',
        'bn' => 'শ্বাসের বাতাস থেকে অক্সিজেন কীভাবে ফুসফুস ও হৃৎপিণ্ড পেরিয়ে দেহের দিকে রওনা হওয়া রক্তে পৌঁছায়।',
    ],
    'aliases' => [
        'en' => ['oxygen pathway', 'path of oxygen', 'where does oxygen go', 'oxygen journey'],
        'bn' => ['অক্সিজেনের পথ', 'অক্সিজেন কোথায় যায়', 'অক্সিজেনের যাত্রা'],
    ],
    'steps' => [
        [
            'at' => 'nose',
            'caption' => [
                'en' => 'Air is breathed in through the nose, which warms, moistens and filters it.',
                'bn' => 'নাক দিয়ে বাতাস ভেতরে টানা হয়; নাক বাতাসকে উষ্ণ, আর্দ্র ও পরিষ্কার করে।',
            ],
            'edge_label' => ['en' => 'through the pharynx and larynx', 'bn' => 'গলবিল ও স্বরযন্ত্র হয়ে'],
        ],
        [
            'at' => 'lungs/trachea',
            'caption' => [
                'en' => 'The trachea carries the air down into the chest.',
                'bn' => 'শ্বাসনালি বাতাসকে বুকের ভেতরে নামিয়ে নেয়।',
            ],
        ],
        [
            'at' => 'lungs/carina',
            'caption' => [
                'en' => 'At the carina the trachea divides into the two main bronchi.',
                'bn' => 'ক্যারিনায় শ্বাসনালি দুটি প্রধান ব্রঙ্কাসে ভাগ হয়।',
            ],
            'edge_label' => ['en' => 'along the branching bronchi', 'bn' => 'শাখা-প্রশাখায় ভাগ হওয়া ব্রঙ্কাই বেয়ে'],
        ],
        [
            'at' => 'lungs',
            'caption' => [
                'en' => 'In the alveoli, oxygen passes from the air into the blood.',
                'bn' => 'বায়ুথলিতে (অ্যালভিওলাই) অক্সিজেন বাতাস থেকে রক্তে চলে যায়।',
            ],
        ],
        [
            'at' => 'vascular-system/pulmonary-vessels',
            'caption' => [
                'en' => 'The pulmonary veins carry the newly oxygenated blood to the heart.',
                'bn' => 'ফুসফুসীয় শিরা সদ্য অক্সিজেনযুক্ত রক্ত হৃৎপিণ্ডে নিয়ে যায়।',
            ],
        ],
        [
            'at' => 'heart/left-atrium',
            'caption' => [
                'en' => 'Oxygen-rich blood enters the left atrium.',
                'bn' => 'অক্সিজেনসমৃদ্ধ রক্ত বাম অলিন্দে ঢোকে।',
            ],
            'edge_label' => ['en' => 'through the mitral valve', 'bn' => 'মাইট্রাল কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'heart/left-ventricle',
            'caption' => [
                'en' => 'The left ventricle pumps the oxygen-rich blood out of the heart.',
                'bn' => 'বাম নিলয় অক্সিজেনসমৃদ্ধ রক্ত হৃৎপিণ্ডের বাইরে পাম্প করে।',
            ],
            'edge_label' => ['en' => 'through the aortic valve', 'bn' => 'অ্যাওর্টিক কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'heart/aorta',
            'caption' => [
                'en' => 'The aorta sends the oxygen on to every organ of the body.',
                'bn' => 'মহাধমনি সেই অক্সিজেন দেহের প্রতিটি অঙ্গে পৌঁছে দেয়।',
            ],
        ],
    ],
];

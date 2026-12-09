<?php

declare(strict_types=1);

/*
| The airway, from the nostrils to the lobes of the right lung
| (handover 20). The left side mirrors it through the left main bronchus.
*/

return [
    'slug' => 'airway',
    'kind' => 'airway',
    'organ' => null,
    'body_system' => 'respiratory',
    'name' => ['en' => 'Airway', 'bn' => 'শ্বাসপথ'],
    'description' => [
        'en' => 'The passage air follows from the nose, past the larynx and down the trachea and bronchi into the lungs.',
        'bn' => 'নাক থেকে স্বরযন্ত্র পেরিয়ে শ্বাসনালি ও ব্রঙ্কাই বেয়ে ফুসফুসে পৌঁছানোর যে পথ বাতাস অনুসরণ করে।',
    ],
    'aliases' => [
        'en' => ['airway', 'path of air', 'breathing route', 'how air reaches the lungs'],
        'bn' => ['শ্বাসপথ', 'বাতাসের পথ', 'বাতাস কীভাবে ফুসফুসে যায়'],
    ],
    'steps' => [
        [
            'at' => 'nose',
            'caption' => [
                'en' => 'Air enters through the nostrils, where hairs and mucus trap dust.',
                'bn' => 'নাসারন্ধ্র দিয়ে বাতাস ঢোকে; সেখানে লোম ও শ্লেষ্মা ধুলোবালি আটকে দেয়।',
            ],
            'edge_label' => ['en' => 'through the pharynx', 'bn' => 'গলবিল হয়ে'],
        ],
        [
            'at' => 'larynx/epiglottis',
            'caption' => [
                'en' => 'The epiglottis stands open for breathing and folds down over the larynx when you swallow.',
                'bn' => 'শ্বাস নেওয়ার সময় এপিগ্লটিস খোলা থাকে, আর গেলার সময় স্বরযন্ত্রের ওপর ঢাকনার মতো নেমে আসে।',
            ],
        ],
        [
            'at' => 'larynx/vocal-folds',
            'caption' => [
                'en' => 'Air passes between the vocal folds, the narrowest part of the adult airway.',
                'bn' => 'বাতাস স্বররজ্জুর মাঝখান দিয়ে যায়; প্রাপ্তবয়স্কের শ্বাসপথের সবচেয়ে সরু অংশ এটিই।',
            ],
        ],
        [
            'at' => 'lungs/trachea',
            'caption' => [
                'en' => 'The trachea, held open by C-shaped rings of cartilage, runs down into the chest.',
                'bn' => 'C-আকৃতির তরুণাস্থির বলয় শ্বাসনালিকে খোলা রাখে; এটি বুকের ভেতরে নেমে যায়।',
            ],
        ],
        [
            'at' => 'lungs/carina',
            'caption' => [
                'en' => 'At the carina the airway splits into right and left.',
                'bn' => 'ক্যারিনায় শ্বাসপথ ডান ও বাম দুই ভাগে বিভক্ত হয়।',
            ],
        ],
        [
            'at' => 'lungs/right-main-bronchus',
            'caption' => [
                'en' => 'The right main bronchus is wider, shorter and more vertical than the left.',
                'bn' => 'ডান প্রধান ব্রঙ্কাস বামটির চেয়ে চওড়া, খাটো ও বেশি খাড়া।',
            ],
            'edge_label' => ['en' => 'dividing into lobar bronchi', 'bn' => 'খণ্ডীয় ব্রঙ্কাসে ভাগ হয়ে'],
        ],
        [
            'at' => 'lungs/right-inferior-lobe',
            'caption' => [
                'en' => 'Ever smaller branches end in alveoli, where gas exchange happens.',
                'bn' => 'ক্রমশ সরু শাখাগুলো শেষ হয় বায়ুথলিতে, যেখানে গ্যাসের বিনিময় ঘটে।',
            ],
        ],
    ],
];

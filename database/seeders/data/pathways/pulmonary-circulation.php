<?php

declare(strict_types=1);

/*
| Pulmonary circulation (handover 20). Steps are `organ-slug` or
| `organ-slug/structure-slug`, in the order blood travels. The tricuspid and
| pulmonary valves have no structure row yet, so they appear as edge labels.
*/

return [
    'slug' => 'pulmonary-circulation',
    'kind' => 'blood_flow',
    'organ' => null,
    'body_system' => 'cardiovascular',
    'name' => ['en' => 'Pulmonary circulation', 'bn' => 'ফুসফুসীয় সংবহন'],
    'description' => [
        'en' => 'The short loop that carries oxygen-poor blood from the right side of the heart to the lungs and brings it back, oxygen-rich, to the left side.',
        'bn' => 'ছোট একটি চক্র: হৃৎপিণ্ডের ডান দিক থেকে অক্সিজেনহীন রক্ত ফুসফুসে যায় এবং অক্সিজেনসমৃদ্ধ হয়ে হৃৎপিণ্ডের বাম দিকে ফিরে আসে।',
    ],
    'aliases' => [
        'en' => ['pulmonary circulation', 'blood flow to the lungs', 'heart to lungs', 'pulmonary circuit'],
        'bn' => ['ফুসফুসীয় সংবহন', 'ফুসফুসে রক্ত প্রবাহ', 'হৃৎপিণ্ড থেকে ফুসফুস'],
    ],
    'steps' => [
        [
            'at' => 'heart/right-atrium',
            'caption' => [
                'en' => 'Oxygen-poor blood returning from the body collects in the right atrium.',
                'bn' => 'দেহ থেকে ফিরে আসা অক্সিজেনহীন রক্ত ডান অলিন্দে জমা হয়।',
            ],
            'edge_label' => ['en' => 'through the tricuspid valve', 'bn' => 'ট্রাইকাসপিড কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'heart/right-ventricle',
            'caption' => [
                'en' => 'The right ventricle contracts and pumps the blood out of the heart.',
                'bn' => 'ডান নিলয় সংকুচিত হয়ে রক্তকে হৃৎপিণ্ডের বাইরে পাম্প করে।',
            ],
            'edge_label' => ['en' => 'through the pulmonary valve', 'bn' => 'পালমোনারি কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'heart/pulmonary-trunk',
            'caption' => [
                'en' => 'The pulmonary trunk divides into the right and left pulmonary arteries.',
                'bn' => 'ফুসফুসীয় ধমনিকাণ্ড ডান ও বাম ফুসফুসীয় ধমনিতে ভাগ হয়ে যায়।',
            ],
            'edge_label' => ['en' => 'along the pulmonary arteries', 'bn' => 'ফুসফুসীয় ধমনি বেয়ে'],
        ],
        [
            'at' => 'lungs',
            'caption' => [
                'en' => 'In the capillaries around the alveoli the blood gives up carbon dioxide and picks up oxygen.',
                'bn' => 'বায়ুথলির (অ্যালভিওলাই) চারপাশের কৈশিকনালিতে রক্ত কার্বন ডাই-অক্সাইড ছেড়ে দেয় এবং অক্সিজেন গ্রহণ করে।',
            ],
            'edge_label' => ['en' => 'into the pulmonary veins', 'bn' => 'ফুসফুসীয় শিরায়'],
        ],
        [
            'at' => 'vascular-system/pulmonary-vessels',
            'caption' => [
                'en' => 'Four pulmonary veins carry the oxygen-rich blood back towards the heart.',
                'bn' => 'চারটি ফুসফুসীয় শিরা অক্সিজেনসমৃদ্ধ রক্ত হৃৎপিণ্ডের দিকে ফিরিয়ে আনে।',
            ],
        ],
        [
            'at' => 'heart/left-atrium',
            'caption' => [
                'en' => 'Oxygen-rich blood arrives in the left atrium, ready for the systemic circulation.',
                'bn' => 'অক্সিজেনসমৃদ্ধ রক্ত বাম অলিন্দে পৌঁছায়, দেহ-সংবহনে যাওয়ার জন্য প্রস্তুত হয়ে।',
            ],
        ],
    ],
];

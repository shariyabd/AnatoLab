<?php

declare(strict_types=1);

/*
| The five-minute heart tour (handover 31).
|
| Anatomy and references only. The health stop names topics; what it shows is
| whatever a human has approved in /admin/health/statements, and nothing when
| nothing is approved. No health text is written here.
|
| Closing questions are matched by their exact English text on the heart.
*/

return [
    'slug' => 'heart-in-five-minutes',
    'organ' => 'heart',
    'title' => ['en' => 'The heart in five minutes', 'bn' => 'পাঁচ মিনিটে হৃৎপিণ্ড'],
    'summary' => [
        'en' => 'A guided walk through the chambers, valves, major vessels and blood flow of the heart, ending with a short check.',
        'bn' => 'হৃৎপিণ্ডের প্রকোষ্ঠ, কপাটিকা, প্রধান রক্তনালি ও রক্তপ্রবাহের মধ্য দিয়ে একটি নির্দেশিত ভ্রমণ, শেষে একটি ছোট যাচাই।',
    ],
    'aliases' => [
        'en' => ['heart tour', 'explore the heart in five minutes', 'tour of the heart'],
        'bn' => ['হৃৎপিণ্ডের ট্যুর', 'পাঁচ মিনিটে হৃৎপিণ্ড'],
    ],
    'is_published' => true,
    'position' => 0,
    'stops' => [
        [
            'key' => 'chambers',
            'kind' => 'structures',
            'title' => ['en' => 'Chambers', 'bn' => 'প্রকোষ্ঠ'],
            'structures' => ['right-atrium', 'right-ventricle', 'left-atrium', 'left-ventricle'],
            'estimated_seconds' => 55,
        ],
        [
            'key' => 'valves',
            'kind' => 'structures',
            'title' => ['en' => 'Valves', 'bn' => 'কপাটিকা'],
            'intro' => [
                'en' => 'The heart has four valves. This model marks one of them, the mitral valve. You will pass the other three on the blood-flow route.',
                'bn' => 'হৃৎপিণ্ডে চারটি কপাটিকা আছে। এই মডেলে চিহ্নিত আছে একটি — মাইট্রাল কপাটিকা। বাকি তিনটি রক্তপ্রবাহের পথে দেখা যাবে।',
            ],
            'structures' => ['mitral-valve'],
            'estimated_seconds' => 30,
        ],
        [
            'key' => 'vessels',
            'kind' => 'structures',
            'title' => ['en' => 'Major vessels', 'bn' => 'প্রধান রক্তনালি'],
            'structures' => ['aorta', 'pulmonary-trunk', 'superior-vena-cava'],
            'estimated_seconds' => 40,
        ],
        [
            'key' => 'blood-flow',
            'kind' => 'pathway',
            'title' => ['en' => 'Blood flow', 'bn' => 'রক্তপ্রবাহ'],
            // Orientation only (anatomy, not a health claim): the stop plays the
            // pathway's script with this intro step in front of it.
            'intro' => [
                'en' => 'Now follow the blood: from the lungs into the left side of the heart, out through the aorta to the body, and back to the right side.',
                'bn' => 'এবার রক্তের পথ ধরে চলুন: ফুসফুস থেকে হৃৎপিণ্ডের বাম দিকে, মহাধমনী দিয়ে দেহে, তারপর আবার ডান দিকে ফিরে আসা।',
            ],
            'pathway' => 'systemic-circulation',
            'estimated_seconds' => 70,
        ],
        [
            'key' => 'function',
            'kind' => 'story',
            'title' => ['en' => 'Heart function', 'bn' => 'হৃৎপিণ্ডের কাজ'],
            'estimated_seconds' => 35,
        ],
        [
            'key' => 'health',
            'kind' => 'health',
            'title' => ['en' => 'Common health concepts', 'bn' => 'স্বাস্থ্য বিষয়ক ধারণা'],
            'health_topics' => ['healthy_habits', 'prevention'],
            'estimated_seconds' => 25,
        ],
        [
            'key' => 'check',
            'kind' => 'assessment',
            'title' => ['en' => 'Short check', 'bn' => 'ছোট যাচাই'],
            'estimated_seconds' => 45,
        ],
    ],
    'questions' => [
        'How many chambers does the human heart have?',
        'Find the valve between the left atrium and the left ventricle.',
        'Which vessel carries oxygenated blood from the heart to the rest of the body?',
        'Which chamber receives oxygenated blood returning from the lungs?',
    ],
];

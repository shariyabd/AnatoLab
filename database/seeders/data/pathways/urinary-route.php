<?php

declare(strict_types=1);

/*
| The urinary route, from the blood entering the kidney to the bladder neck
| (handover 20). There is no urethra structure, so the last caption names it.
*/

return [
    'slug' => 'urinary-route',
    'kind' => 'urinary',
    'organ' => null,
    'body_system' => 'urinary',
    'name' => ['en' => 'Urinary route', 'bn' => 'মূত্রের পথ'],
    'description' => [
        'en' => 'How the kidneys filter the blood into urine, and the path the urine takes to the bladder and out of the body.',
        'bn' => 'বৃক্ক কীভাবে রক্ত ছেঁকে মূত্র তৈরি করে, আর সেই মূত্র মূত্রথলি হয়ে দেহের বাইরে যাওয়ার পথ।',
    ],
    'aliases' => [
        'en' => ['urinary route', 'path of urine', 'how urine is made', 'urinary tract'],
        'bn' => ['মূত্রের পথ', 'মূত্র কীভাবে তৈরি হয়', 'মূত্রতন্ত্রের পথ'],
    ],
    'steps' => [
        [
            'at' => 'kidneys/renal-artery',
            'caption' => [
                'en' => 'The renal artery brings blood to the kidney to be filtered.',
                'bn' => 'বৃক্কীয় ধমনি ছাঁকার জন্য রক্ত বৃক্কে নিয়ে আসে।',
            ],
        ],
        [
            'at' => 'kidneys/cortex',
            'caption' => [
                'en' => 'In the cortex, about a million tiny filters (glomeruli) in each kidney strain the blood to make filtrate.',
                'bn' => 'প্রতিটি বৃক্কের কর্টেক্সে প্রায় দশ লাখ ক্ষুদ্র ছাঁকনি (গ্লোমেরুলাস) রক্ত ছেঁকে পরিস্রুত তরল তৈরি করে।',
            ],
        ],
        [
            'at' => 'kidneys/medulla',
            'caption' => [
                'en' => 'In the medulla, the tubules reabsorb water and concentrate the urine.',
                'bn' => 'মেডুলায় নালিকাগুলো পানি পুনঃশোষণ করে মূত্রকে ঘন করে।',
            ],
        ],
        [
            'at' => 'kidneys/major-calyx',
            'caption' => [
                'en' => 'Urine drains into the calyces.',
                'bn' => 'মূত্র ক্যালিক্সে এসে জমা হয়।',
            ],
        ],
        [
            'at' => 'kidneys/renal-pelvis',
            'caption' => [
                'en' => 'The calyces join to form the funnel-shaped renal pelvis.',
                'bn' => 'ক্যালিক্সগুলো মিলে ফানেল-আকৃতির বৃক্কীয় পেলভিস তৈরি করে।',
            ],
        ],
        [
            'at' => 'kidneys/ureter',
            'caption' => [
                'en' => 'Waves of muscle contraction push the urine down the ureter.',
                'bn' => 'পেশির ঢেউয়ের মতো সংকোচন মূত্রকে মূত্রনালি দিয়ে নিচে ঠেলে দেয়।',
            ],
        ],
        [
            'at' => 'urinary-bladder/trigone',
            'caption' => [
                'en' => 'Each ureter opens into the bladder at a corner of the trigone.',
                'bn' => 'প্রতিটি মূত্রনালি ট্রাইগোনের এক কোণে মূত্রথলিতে খোলে।',
            ],
        ],
        [
            'at' => 'urinary-bladder/neck',
            'caption' => [
                'en' => 'When the bladder empties, urine leaves through its neck into the urethra.',
                'bn' => 'মূত্রথলি খালি হওয়ার সময় মূত্র এর গ্রীবা দিয়ে মূত্রপথে (ইউরেথ্রা) বেরিয়ে যায়।',
            ],
        ],
    ],
];

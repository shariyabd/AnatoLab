<?php

declare(strict_types=1);

/*
| The digestive route, mouth to rectum (handover 20). There is no `mouth`
| organ, so the first step is the tongue as a whole organ.
*/

return [
    'slug' => 'digestive-route',
    'kind' => 'digestive',
    'organ' => null,
    'body_system' => 'digestive',
    'name' => ['en' => 'Digestive route', 'bn' => 'খাদ্যের পরিপাক পথ'],
    'description' => [
        'en' => 'The path food takes from the mouth through the oesophagus, stomach and intestines, being broken down and absorbed on the way.',
        'bn' => 'মুখ থেকে অন্ননালি, পাকস্থলী ও অন্ত্র পেরিয়ে খাবার যে পথে যায়, আর পথে ভেঙে গিয়ে শোষিত হয়।',
    ],
    'aliases' => [
        'en' => ['digestive route', 'path of food', 'digestion', 'journey of food', 'digestive tract'],
        'bn' => ['পরিপাক পথ', 'খাদ্যের পথ', 'হজম', 'খাবারের যাত্রা'],
    ],
    'steps' => [
        [
            'at' => 'tongue',
            'caption' => [
                'en' => 'In the mouth, teeth chew the food and saliva starts digestion; the tongue shapes it into a ball and pushes it back.',
                'bn' => 'মুখে দাঁত খাবার চিবায় আর লালা হজম শুরু করে; জিহ্বা খাবারকে দলা পাকিয়ে পেছনের দিকে ঠেলে দেয়।',
            ],
            'edge_label' => ['en' => 'swallowed through the pharynx', 'bn' => 'গলবিল দিয়ে গিলে'],
        ],
        [
            'at' => 'esophagus/upper-sphincter',
            'caption' => [
                'en' => 'The upper oesophageal sphincter relaxes to let the swallowed food in.',
                'bn' => 'গেলা খাবারকে ভেতরে ঢুকতে দিতে ঊর্ধ্ব অন্ননালি স্ফিংক্টার শিথিল হয়।',
            ],
            'edge_label' => ['en' => 'pushed down by peristalsis', 'bn' => 'পেরিস্টালসিস নামের ঢেউয়ের মতো সংকোচনে নিচে ঠেলে'],
        ],
        [
            'at' => 'esophagus/lower-sphincter',
            'caption' => [
                'en' => 'The lower oesophageal sphincter opens into the stomach, then closes to keep acid out of the oesophagus.',
                'bn' => 'নিম্ন অন্ননালি স্ফিংক্টার খুলে খাবারকে পাকস্থলীতে যেতে দেয়, তারপর বন্ধ হয়ে অ্যাসিডকে অন্ননালির বাইরে রাখে।',
            ],
        ],
        [
            'at' => 'stomach/cardia',
            'caption' => [
                'en' => 'Food enters the stomach at the cardia.',
                'bn' => 'কার্ডিয়া দিয়ে খাবার পাকস্থলীতে ঢোকে।',
            ],
        ],
        [
            'at' => 'stomach/body',
            'caption' => [
                'en' => 'In the body of the stomach, acid and enzymes mix with the food to make a soupy chyme.',
                'bn' => 'পাকস্থলীর দেহে অ্যাসিড ও এনজাইম খাবারের সঙ্গে মিশে তরল মণ্ড (কাইম) তৈরি করে।',
            ],
        ],
        [
            'at' => 'stomach/pyloric-antrum',
            'caption' => [
                'en' => 'The muscular antrum grinds the chyme and pushes it on.',
                'bn' => 'পেশিবহুল অ্যান্ট্রাম কাইমকে পিষে সামনে ঠেলে দেয়।',
            ],
        ],
        [
            'at' => 'stomach/pylorus',
            'caption' => [
                'en' => 'The pyloric sphincter lets small amounts of chyme into the small intestine.',
                'bn' => 'পাইলোরিক স্ফিংক্টার অল্প অল্প করে কাইম ক্ষুদ্রান্ত্রে যেতে দেয়।',
            ],
        ],
        [
            'at' => 'intestine/duodenum',
            'caption' => [
                'en' => 'In the duodenum, bile and pancreatic juice join the chyme.',
                'bn' => 'ডিওডেনামে পিত্তরস ও অগ্ন্যাশয় রস কাইমের সঙ্গে মেশে।',
            ],
        ],
        [
            'at' => 'intestine/jejunum',
            'caption' => [
                'en' => 'The jejunum absorbs most of the nutrients.',
                'bn' => 'জেজুনাম বেশির ভাগ পুষ্টি শোষণ করে।',
            ],
        ],
        [
            'at' => 'intestine/ileum',
            'caption' => [
                'en' => 'The ileum absorbs what remains, including vitamin B12 and bile salts.',
                'bn' => 'ইলিয়াম বাকি পুষ্টি শোষণ করে, যার মধ্যে ভিটামিন বি১২ ও পিত্ত-লবণও আছে।',
            ],
            'edge_label' => ['en' => 'through the ileocaecal valve', 'bn' => 'ইলিওসিকাল কপাটিকা দিয়ে'],
        ],
        [
            'at' => 'intestine/caecum',
            'caption' => [
                'en' => 'Undigested material enters the large intestine at the caecum.',
                'bn' => 'হজম না হওয়া অংশ সিকাম দিয়ে বৃহদন্ত্রে ঢোকে।',
            ],
        ],
        [
            'at' => 'intestine/colon',
            'caption' => [
                'en' => 'The colon absorbs water and salts, turning the waste into stool.',
                'bn' => 'কোলন পানি ও লবণ শোষণ করে বর্জ্যকে মলে পরিণত করে।',
            ],
        ],
        [
            'at' => 'intestine/sigmoid-colon',
            'caption' => [
                'en' => 'The S-shaped sigmoid colon holds stool before it moves on.',
                'bn' => 'S-আকৃতির সিগময়েড কোলন মল সামনে এগোনোর আগে জমিয়ে রাখে।',
            ],
        ],
        [
            'at' => 'intestine/rectum',
            'caption' => [
                'en' => 'The rectum stores the stool until it leaves the body.',
                'bn' => 'মল দেহ থেকে বের হওয়া পর্যন্ত মলাশয় তা ধরে রাখে।',
            ],
        ],
    ],
];

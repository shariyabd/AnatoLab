<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Pancreas lessons, read by OrganLessonSeeder. Shape: see data/lessons/liver.php.
*/

return [
    [
        'organ' => 'pancreas',
        'slug' => 'parts-of-the-pancreas',
        'title' => 'Head, Neck, Body and Tail',
        'description' => 'Where the pancreas hides behind the stomach and how its five parts are named.',
        'objective' => 'Identify the parts of the pancreas and describe where it sits in the abdomen.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 10,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'The pancreas is about 15 centimetres long and lies across the back of the abdomen, tucked behind the stomach. Its parts are named like an animal lying on its side: a head, a neck, a body and a tail.',
                    'outcomes' => [
                        'Find the head, neck, body and tail of the pancreas.',
                        'Find the uncinate process and say what it hooks around.',
                        'Describe which neighbouring organs touch each end.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'From head to tail',
                'payload' => [
                    'instruction' => 'Start at the wide head of the pancreas. Move left along the narrow neck and the long body until you reach the tapering tail.',
                    'structures' => ['head', 'neck', 'body', 'tail'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the hook',
                'payload' => [
                    'instruction' => 'Look at the lower part of the head. The uncinate process is a small hook of tissue that curls behind two important blood vessels.',
                    'structures' => ['uncinate-process', 'head'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'A well-hidden organ',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'The head sits in the duodenum\'s curve',
                            'body' => 'The head of the pancreas nestles inside the C-shaped curve of the duodenum, the first part of the small intestine. That closeness is useful: the pancreas empties its digestive juice straight into the duodenum.',
                        ],
                        [
                            'heading' => 'The tail reaches the spleen',
                            'body' => 'The body crosses in front of the spine and the aorta, and the tail stretches to the left until it almost touches the spleen.',
                        ],
                        [
                            'heading' => 'Why position matters',
                            'body' => 'Because the pancreas is deep behind the stomach, problems with it are hard to feel from outside. Pain from an inflamed pancreas often spreads through to the back for the same reason.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Name them in order',
                'payload' => [
                    'instruction' => 'Select the parts in order from right to left across the body, starting with the part nearest the duodenum.',
                    'structures' => ['head', 'neck', 'body', 'tail'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Which part of the pancreas sits inside the curve of the duodenum?',
                    'reference' => 'parts-of-the-pancreas.duodenal-curve',
                ],
                'question' => [
                    'explanation' => 'The head of the pancreas lies within the C-shaped loop of the duodenum. The tail is at the opposite end, near the spleen.',
                    'options' => [
                        ['value' => 'head', 'label' => 'The head', 'correct' => true],
                        ['value' => 'neck', 'label' => 'The neck'],
                        ['value' => 'body', 'label' => 'The body'],
                        ['value' => 'tail', 'label' => 'The tail'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A tumour grows in the head of the pancreas and presses on the common bile duct that runs through it. What symptom might the patient notice first?',
                    'placeholder' => 'Think about what bile carries out of the body.',
                ],
            ],
        ],
    ],
    [
        'organ' => 'pancreas',
        'slug' => 'pancreas-two-jobs',
        'title' => 'One Organ, Two Jobs: Enzymes and Insulin',
        'description' => 'The pancreas is both a digestive gland and a hormone gland. See where each job is done.',
        'objective' => 'Distinguish the exocrine and endocrine roles of the pancreas and explain how insulin controls blood sugar.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 14,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Most of the pancreas makes digestive juice and sends it down a duct. Scattered through it are about a million tiny islands of cells that do something completely different: they release hormones into the blood.',
                    'outcomes' => [
                        'Find the pancreatic duct and the accessory duct.',
                        'Explain the difference between an exocrine and an endocrine gland.',
                        'Describe how insulin and glucagon keep blood sugar steady.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the ducts and islets',
                'payload' => [
                    'instruction' => 'Find the main pancreatic duct running the length of the gland, and the smaller accessory duct in the head. Then find the marker for the islets of Langerhans.',
                    'structures' => ['duct', 'accessory-duct', 'islets'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Down a duct, or into the blood',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Exocrine: digestive juice',
                            'body' => 'About 98 per cent of the pancreas is made of cells that produce around 1.5 litres of pancreatic juice a day. It contains amylase for starch, protease for protein and lipase for fat, plus bicarbonate to neutralise stomach acid. The juice flows along the pancreatic duct into the duodenum.',
                        ],
                        [
                            'heading' => 'Endocrine: hormones',
                            'body' => 'The islets of Langerhans have no duct. Their beta cells release insulin and their alpha cells release glucagon directly into the blood, which carries them all over the body.',
                        ],
                        [
                            'heading' => 'A balancing act',
                            'body' => 'After a meal, blood glucose rises and insulin is released. Insulin tells the liver and muscles to take glucose in and store it as glycogen. Between meals, glucose falls and glucagon tells the liver to release glucose. In type 1 diabetes, the beta cells are destroyed, so no insulin is made.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Sort the two systems',
                'payload' => [
                    'instruction' => 'Select the two structures that carry digestive juice, then the one that releases hormones into the blood.',
                    'structures' => ['duct', 'accessory-duct', 'islets'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Which cells in the pancreas release insulin?',
                    'reference' => 'pancreas-two-jobs.insulin-source',
                ],
                'question' => [
                    'explanation' => 'Insulin is made by beta cells inside the islets of Langerhans. Alpha cells in the same islets make glucagon, and the acinar cells around them make digestive enzymes.',
                    'options' => [
                        ['value' => 'alpha', 'label' => 'Alpha cells in the islets'],
                        ['value' => 'beta', 'label' => 'Beta cells in the islets', 'correct' => true],
                        ['value' => 'acinar', 'label' => 'Enzyme-making cells around the ducts'],
                        ['value' => 'duct-lining', 'label' => 'Cells lining the pancreatic duct'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'If the pancreatic duct were blocked, which of the two jobs would stop, and which would carry on? Explain why.',
                    'placeholder' => 'Which job needs the duct, and which uses the blood?',
                ],
            ],
        ],
    ],
];

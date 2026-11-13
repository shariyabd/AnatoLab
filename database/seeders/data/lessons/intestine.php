<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Intestine lessons, read by OrganLessonSeeder. Shape: see data/lessons/liver.php.
*/

return [
    [
        'organ' => 'intestine',
        'slug' => 'small-intestine-absorption',
        'title' => 'The Small Intestine: Where Food Gets In',
        'description' => 'Six metres of tube folded into your abdomen, and the trick that gives it the surface area of a tennis court.',
        'objective' => 'Name the three parts of the small intestine and explain how it is adapted for absorption.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 12,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Digestion breaks food into small molecules, but it is absorption that actually gets them into your body. Almost all of it happens in the small intestine.',
                    'outcomes' => [
                        'Find the duodenum, jejunum and ileum in order.',
                        'Explain what villi are and why there are so many.',
                        'Say what happens in each part of the small intestine.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Follow the small intestine',
                'payload' => [
                    'instruction' => 'Start at the short, C-shaped duodenum just after the stomach. Follow it into the jejunum, then into the long, coiled ileum.',
                    'structures' => ['duodenum', 'jejunum', 'ileum'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Built for absorption',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Duodenum: mixing',
                            'body' => 'The duodenum is only about 25 centimetres long. Here, partly digested food from the stomach meets bile from the liver and enzymes from the pancreas, and the acid from the stomach is neutralised.',
                        ],
                        [
                            'heading' => 'Jejunum and ileum: absorbing',
                            'body' => 'The jejunum absorbs most sugars, amino acids and fats. The ileum finishes the job and absorbs vitamin B12 and bile salts so they can be reused.',
                        ],
                        [
                            'heading' => 'Villi and microvilli',
                            'body' => 'The inner wall is folded and covered in millions of finger-like villi, each about 1 millimetre tall, and every cell on a villus has its own tiny microvilli. Together they give an absorbing surface of around 30 square metres. Each villus has a thin wall and a dense network of capillaries, so molecules have a very short distance to diffuse into the blood.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'A meal\'s journey',
                'payload' => [
                    'instruction' => 'A sandwich has just left your stomach. Select each part of the small intestine in the order it passes through, and say one thing that happens in each.',
                    'structures' => ['duodenum', 'jejunum', 'ileum'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'What is the main advantage of the villi that line the small intestine?',
                    'reference' => 'small-intestine-absorption.villi',
                ],
                'question' => [
                    'explanation' => 'Villi and the microvilli on their cells hugely increase the surface area available for absorption, and their thin walls and rich blood supply keep diffusion distances short.',
                    'options' => [
                        ['value' => 'surface-area', 'label' => 'They greatly increase the surface area for absorption', 'correct' => true],
                        ['value' => 'enzymes', 'label' => 'They produce bile to digest fat'],
                        ['value' => 'push', 'label' => 'They push food along the intestine'],
                        ['value' => 'bacteria', 'label' => 'They store helpful bacteria'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'In coeliac disease, eating gluten damages and flattens the villi. Predict what would happen to a person\'s weight and energy over time, and explain why.',
                    'placeholder' => 'Link the shape of the villi to how much food can be absorbed.',
                ],
            ],
        ],
    ],
    [
        'organ' => 'intestine',
        'slug' => 'large-intestine-and-appendix',
        'title' => 'The Large Intestine: Water, Bacteria and the Appendix',
        'description' => 'What happens to the leftovers: the caecum, the appendix, the colon and the rectum.',
        'objective' => 'Trace the large intestine from caecum to rectum and explain its role in absorbing water.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 13,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'By the time food reaches the large intestine, most of the nutrients are gone. What is left is water, fibre and salts, and trillions of bacteria are waiting for it.',
                    'outcomes' => [
                        'Trace the large intestine from the caecum to the rectum.',
                        'Explain how the colon absorbs water and why that matters.',
                        'Locate the appendix and describe appendicitis.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Where the small meets the large',
                'payload' => [
                    'instruction' => 'Find where the ileum joins the pouch-like caecum. Hanging from the caecum is the narrow, worm-shaped appendix.',
                    'structures' => ['ileum', 'caecum', 'appendix'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Around the frame',
                'payload' => [
                    'instruction' => 'Follow the colon as it rises, crosses and descends around the edge of the abdomen. Then find the S-shaped sigmoid colon and the rectum at the end.',
                    'structures' => ['colon', 'sigmoid-colon', 'rectum'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Drying out and fermenting',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Water recovery',
                            'body' => 'About 1.5 litres of watery material enters the large intestine each day. The colon absorbs most of the remaining water and salts, leaving around 100 to 200 grams of faeces. If material moves through too fast, less water is absorbed and the result is diarrhoea; too slowly and it becomes constipation.',
                        ],
                        [
                            'heading' => 'Gut bacteria',
                            'body' => 'The colon is home to trillions of bacteria. They ferment fibre that our own enzymes cannot digest, produce useful vitamins such as vitamin K, and help keep harmful microbes out.',
                        ],
                        [
                            'heading' => 'The appendix',
                            'body' => 'The appendix is a blind-ended tube about 9 centimetres long. It contains lymphatic tissue and may act as a reserve of good bacteria. If it becomes blocked and infected, it swells, a condition called appendicitis, which usually needs surgery.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'The final stretch',
                'payload' => [
                    'instruction' => 'Select each structure in the order that undigested material passes through it, from the end of the small intestine to the exit.',
                    'structures' => ['ileum', 'caecum', 'colon', 'sigmoid-colon', 'rectum'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'What is the main job of the colon?',
                    'reference' => 'large-intestine-and-appendix.colon-role',
                ],
                'question' => [
                    'explanation' => 'Nearly all nutrients are absorbed in the small intestine. The colon\'s main job is to absorb water and salts from what remains, forming solid faeces.',
                    'options' => [
                        ['value' => 'protein', 'label' => 'Digesting protein with enzymes'],
                        ['value' => 'water', 'label' => 'Absorbing water and salts', 'correct' => true],
                        ['value' => 'bile', 'label' => 'Producing bile'],
                        ['value' => 'glucose', 'label' => 'Absorbing most of the glucose from food'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A person has severe diarrhoea for three days. Why is dehydration the main danger, and what does that tell you about how much water the colon normally recovers?',
                    'placeholder' => 'Two or three sentences is plenty.',
                ],
            ],
        ],
    ],
];

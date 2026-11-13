<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Liver lessons, read by OrganLessonSeeder.
|
| Shape: LessonSeeder's lesson definition, plus one authoring-only key — the
| `question` on a knowledge_check step. OrganLessonSeeder strips it from the
| step before the lesson is saved and writes it as a lesson-bound MCQ instead,
| so the step payload the client receives is still `{prompt, reference}` and
| never an answer (invariant 4).
*/

return [
    [
        'organ' => 'liver',
        'slug' => 'liver-lobes-and-blood-supply',
        'title' => 'The Liver and Its Double Blood Supply',
        'description' => 'Why the largest gland in the body receives blood from two directions at once, and where that blood leaves.',
        'objective' => 'Identify the liver\'s lobes and explain the job of each vessel entering and leaving it.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 12,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Almost every organ has one artery bringing blood in. The liver has two, and one of them is not an artery at all. Understanding why is the key to understanding what the liver does.',
                    'outcomes' => [
                        'Find the right and left lobes and the ligament that divides them.',
                        'Name the two vessels that bring blood into the liver and say what each one carries.',
                        'Say where blood leaves the liver and where it goes next.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the lobes',
                'payload' => [
                    'instruction' => 'Rotate the liver to look at it from the front. Find the large right lobe, the smaller left lobe, and the thin falciform ligament that marks the line between them.',
                    'structures' => ['right-lobe', 'left-lobe', 'falciform-ligament'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the vessels',
                'payload' => [
                    'instruction' => 'Turn the liver over to see its underside. Find the hepatic portal vein and the hepatic artery going in, then look towards the top of the organ for the hepatic veins coming out.',
                    'structures' => ['portal', 'hepatic-artery', 'hepatic-veins'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Two ways in, one way out',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'The hepatic artery: oxygen',
                            'body' => 'The hepatic artery brings oxygen-rich blood straight from the aorta. It supplies roughly a quarter of the liver\'s blood but about half of its oxygen. Liver cells work hard and need a steady supply.',
                        ],
                        [
                            'heading' => 'The portal vein: everything you just ate',
                            'body' => 'The hepatic portal vein collects blood from the stomach, intestines, pancreas and spleen and carries it to the liver before it reaches anywhere else. That blood is full of absorbed sugars, amino acids, and anything harmful that came in with food. The liver gets first look at it: it stores glucose as glycogen, builds proteins, and breaks down toxins and drugs.',
                        ],
                        [
                            'heading' => 'The hepatic veins: back to the heart',
                            'body' => 'After passing through the liver, blood drains into the hepatic veins, which empty into the inferior vena cava just below the heart. So the liver sits between the gut and the rest of the body like a checkpoint.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Follow a sugar molecule',
                'payload' => [
                    'instruction' => 'A glucose molecule has just been absorbed from your small intestine. Select each structure in the order it would pass through, and say what the liver might do with it on the way.',
                    'structures' => ['portal', 'right-lobe', 'hepatic-veins'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Which vessel brings nutrient-rich blood from the intestines to the liver?',
                    'reference' => 'liver-lobes-and-blood-supply.portal-vein',
                ],
                'question' => [
                    'explanation' => 'The hepatic portal vein drains the stomach, intestines, pancreas and spleen and carries that blood to the liver first, so absorbed nutrients and toxins are processed before they reach the rest of the body.',
                    'options' => [
                        ['value' => 'hepatic-artery', 'label' => 'The hepatic artery'],
                        ['value' => 'portal-vein', 'label' => 'The hepatic portal vein', 'correct' => true],
                        ['value' => 'hepatic-veins', 'label' => 'The hepatic veins'],
                        ['value' => 'common-bile-duct', 'label' => 'The common bile duct'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'Some medicines are broken down so quickly by the liver that they are given as an injection or under the tongue rather than swallowed. Using the portal vein, explain why swallowing them would not work well.',
                    'placeholder' => 'Think about where the blood goes first after it leaves the gut.',
                ],
            ],
        ],
    ],
    [
        'organ' => 'liver',
        'slug' => 'bile-from-liver-to-gut',
        'title' => 'Bile: Made in the Liver, Stored in the Gallbladder',
        'description' => 'Follow bile from the liver cells that make it to the small intestine where it breaks up fat.',
        'objective' => 'Trace the path of bile and explain how it helps digest fat.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 11,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'The liver makes up to a litre of bile every day, yet it releases almost none of it until you eat a fatty meal. A small green bag and a single tube are the reason.',
                    'outcomes' => [
                        'Find the gallbladder and the common bile duct.',
                        'Explain how bile helps enzymes digest fat.',
                        'Describe what happens when a gallstone blocks the duct.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the bile system',
                'payload' => [
                    'instruction' => 'Look underneath the right lobe for the pear-shaped gallbladder. Then find the common bile duct leading down and away from the liver towards the intestine.',
                    'structures' => ['gallbladder', 'common-bile-duct', 'right-lobe'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Detergent for your dinner',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Made continuously',
                            'body' => 'Liver cells make bile all the time: water, salts, cholesterol and a yellow-green pigment called bilirubin, which comes from worn-out red blood cells. Bile is how the liver gets rid of bilirubin, and it is why bile is green.',
                        ],
                        [
                            'heading' => 'Stored and concentrated',
                            'body' => 'Between meals, bile backs up into the gallbladder, which holds about 50 millilitres and removes water to make it stronger. When fatty food enters the duodenum, a hormone signals the gallbladder to squeeze, and bile flows down the common bile duct into the small intestine.',
                        ],
                        [
                            'heading' => 'Emulsification',
                            'body' => 'Bile contains no enzymes. Its bile salts work like washing-up liquid, breaking large fat droplets into many tiny ones. That gives the fat-digesting enzyme lipase a far larger surface to work on, so fats are digested much faster.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Trace the bile',
                'payload' => [
                    'instruction' => 'Select the structures in the order bile passes through them after a fatty meal, starting where it is made.',
                    'structures' => ['right-lobe', 'gallbladder', 'common-bile-duct'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'How does bile help with the digestion of fat?',
                    'reference' => 'bile-from-liver-to-gut.emulsification',
                ],
                'question' => [
                    'explanation' => 'Bile salts emulsify fat: they break large droplets into many small ones, increasing the surface area that lipase can act on. Bile itself contains no digestive enzymes.',
                    'options' => [
                        ['value' => 'enzyme', 'label' => 'It contains enzymes that break fat into fatty acids'],
                        ['value' => 'emulsify', 'label' => 'It breaks large fat droplets into smaller ones', 'correct' => true],
                        ['value' => 'absorb', 'label' => 'It absorbs fat into the bloodstream'],
                        ['value' => 'store', 'label' => 'It stores fat in the gallbladder'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A gallstone blocks the common bile duct. The patient\'s skin and eyes turn yellow. Using what you know about bilirubin, explain why.',
                    'placeholder' => 'Where does the pigment go if it cannot leave through the duct?',
                ],
            ],
        ],
    ],
];

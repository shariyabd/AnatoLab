<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| An extra lungs lesson, read by OrganLessonSeeder. Shape: see
| data/lessons/liver.php. LessonSeeder owns the other two lungs lessons.
*/

return [
    [
        'organ' => 'lungs',
        'slug' => 'breathing-and-gas-exchange',
        'title' => 'Breathing and Gas Exchange',
        'description' => 'How air is pulled in by the diaphragm and how oxygen crosses into the blood in the alveoli.',
        'objective' => 'Explain how breathing moves air into the lungs and how gases are exchanged in the alveoli.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 15,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Breathing and respiration are not the same thing. Breathing moves air in and out; gas exchange gets oxygen into the blood. Both depend on the lungs being built like an enormous, thin, wet sponge.',
                    'outcomes' => [
                        'Describe how the diaphragm and rib muscles move air in and out.',
                        'Explain how oxygen and carbon dioxide cross the alveolar wall.',
                        'List three features that make the alveoli good at gas exchange.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'The route in',
                'payload' => [
                    'instruction' => 'Follow the trachea down to where it splits at the carina. Take the right main bronchus into the right lung and find its lower lobe, which sits on top of the diaphragm.',
                    'structures' => ['trachea', 'carina', 'right-main-bronchus', 'right-inferior-lobe'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Pressure pulls, diffusion delivers',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Breathing in',
                            'body' => 'The dome-shaped diaphragm contracts and flattens, and the external intercostal muscles pull the ribs up and out. The chest gets bigger, so the pressure inside the lungs falls below the air pressure outside, and air rushes in. Breathing out at rest is mostly passive: the muscles relax and the stretchy lungs recoil.',
                        ],
                        [
                            'heading' => 'Down to the alveoli',
                            'body' => 'Each bronchus branches about 23 times into ever smaller bronchioles, ending in clusters of tiny air sacs called alveoli. An adult has around 300 to 500 million alveoli, with a total surface area of about 70 square metres.',
                        ],
                        [
                            'heading' => 'Gas exchange',
                            'body' => 'Each alveolus is wrapped in capillaries. Oxygen diffuses from the air in the alveolus, where its concentration is high, into the blood, where it is low. Carbon dioxide diffuses the other way. The barrier between air and blood is only about one cell thick in each wall, and the constant blood flow and breathing keep the concentration gradients steep.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Follow an oxygen molecule',
                'payload' => [
                    'instruction' => 'An oxygen molecule is breathed in. Select each airway in the order it passes through on the way to the left lung\'s upper lobe.',
                    'structures' => ['trachea', 'carina', 'left-main-bronchus', 'left-superior-lobe'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'By what process does oxygen move from the alveoli into the blood?',
                    'reference' => 'breathing-and-gas-exchange.oxygen-transfer',
                ],
                'question' => [
                    'explanation' => 'Oxygen moves by diffusion, from a high concentration in the alveolar air to a lower concentration in the blood. No energy is needed; breathing and blood flow keep the gradient steep.',
                    'options' => [
                        ['value' => 'diffusion', 'label' => 'Diffusion down a concentration gradient', 'correct' => true],
                        ['value' => 'active', 'label' => 'Active transport using energy'],
                        ['value' => 'osmosis', 'label' => 'Osmosis'],
                        ['value' => 'pumped', 'label' => 'It is pumped in by the diaphragm'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'In emphysema, the walls between alveoli break down, leaving fewer, larger air spaces. Explain why a person with emphysema becomes breathless even at rest.',
                    'placeholder' => 'What happens to the surface area?',
                ],
            ],
        ],
    ],
];

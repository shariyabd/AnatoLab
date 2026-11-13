<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Skin lessons, read by OrganLessonSeeder. Shape: see data/lessons/liver.php.
*/

return [
    [
        'organ' => 'skin',
        'slug' => 'layers-of-the-skin',
        'title' => 'The Three Layers of the Skin',
        'description' => 'Epidermis, dermis and hypodermis: what each layer is made of and what it protects you from.',
        'objective' => 'Identify the layers of the skin and describe the main job of each.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 10,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Skin is the body\'s largest organ: about 2 square metres and 4 kilograms in an adult. It is built in layers, and each layer has a different job.',
                    'outcomes' => [
                        'Find the stratum corneum, epidermis, dermis and hypodermis.',
                        'Explain how the outer layer is constantly replaced.',
                        'Say which layer holds the blood vessels, nerves and glands.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Top to bottom',
                'payload' => [
                    'instruction' => 'Start at the very surface with the stratum corneum. Move down through the rest of the epidermis, into the thick dermis, and finally into the fatty hypodermis.',
                    'structures' => ['stratum-corneum', 'epidermis', 'dermis', 'hypodermis'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'A wall that rebuilds itself',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Epidermis: the barrier',
                            'body' => 'The epidermis has no blood vessels. New cells are made at its base and pushed upwards, filling with the tough protein keratin and dying as they go. The top layer, the stratum corneum, is made of 15 to 30 layers of flat dead cells that keep water in and germs out. The whole epidermis replaces itself roughly every four weeks.',
                        ],
                        [
                            'heading' => 'Dermis: the living layer',
                            'body' => 'The dermis is thick and strong, made of collagen and stretchy elastin fibres. It contains blood vessels, nerve endings, hair follicles, sweat glands and oil glands. A cut that bleeds has reached the dermis.',
                        ],
                        [
                            'heading' => 'Hypodermis: padding and insulation',
                            'body' => 'Beneath the dermis is the hypodermis, mostly fat. It cushions the body against knocks, stores energy and insulates against heat loss. It also anchors the skin to the muscles below.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'How deep is the cut?',
                'payload' => [
                    'instruction' => 'A splinter goes into your finger until it draws blood. Select each layer it passes through, in order, until it reaches the first layer with blood vessels.',
                    'structures' => ['stratum-corneum', 'epidermis', 'dermis'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Which layer of the skin contains blood vessels, nerve endings and sweat glands?',
                    'reference' => 'layers-of-the-skin.dermis-contents',
                ],
                'question' => [
                    'explanation' => 'The dermis holds the skin\'s blood vessels, nerves, glands and hair follicles. The epidermis above it has no blood vessels, and the hypodermis below is mostly fat.',
                    'options' => [
                        ['value' => 'stratum-corneum', 'label' => 'The stratum corneum'],
                        ['value' => 'epidermis', 'label' => 'The epidermis'],
                        ['value' => 'dermis', 'label' => 'The dermis', 'correct' => true],
                        ['value' => 'hypodermis', 'label' => 'The hypodermis'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A graze that only scrapes the epidermis heals without a scar, but a deep cut into the dermis often leaves one. Suggest why.',
                    'placeholder' => 'Think about which layer can rebuild itself from its base.',
                ],
            ],
        ],
    ],
    [
        'organ' => 'skin',
        'slug' => 'skin-glands-and-temperature',
        'title' => 'Sweat, Oil and Touch: The Working Skin',
        'description' => 'How the glands, hair and sensors in your skin keep you cool, protected and aware.',
        'objective' => 'Explain how sweat glands, sebaceous glands and hair follicles help control temperature and protect the body.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 13,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Your skin is not just a wrapper. It sweats to cool you, oils itself to stay supple, raises hairs when you are cold and senses the lightest vibration.',
                    'outcomes' => [
                        'Find the sweat gland, sebaceous gland, hair follicle and Pacinian corpuscle.',
                        'Explain how sweating cools the body.',
                        'Describe what the skin does when you are too hot or too cold.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the glands',
                'payload' => [
                    'instruction' => 'In the dermis, find the coiled sweat gland with its duct running up to the surface. Then find the hair follicle and the sebaceous gland attached to its side.',
                    'structures' => ['sweat-gland', 'follicle', 'sebaceous-gland'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find a pressure sensor',
                'payload' => [
                    'instruction' => 'Look deep in the dermis, near the hypodermis, for the onion-like Pacinian corpuscle.',
                    'structures' => ['pacinian-corpuscle', 'dermis', 'hypodermis'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Keeping 37 degrees',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Too hot: sweat and flush',
                            'body' => 'When you overheat, sweat glands release a salty fluid onto the skin. As the water evaporates it takes heat energy with it, cooling the skin. At the same time, blood vessels near the surface widen (vasodilation) so more heat is lost from the blood, which is why you go red. On a hot day you can lose over a litre of sweat an hour.',
                        ],
                        [
                            'heading' => 'Too cold: shiver and goosebumps',
                            'body' => 'When you are cold, surface blood vessels narrow (vasoconstriction) to keep warm blood deeper. Tiny muscles attached to each hair follicle contract and raise the hairs, which gives goosebumps. In furry animals this traps a layer of warm air.',
                        ],
                        [
                            'heading' => 'Oil and touch',
                            'body' => 'Sebaceous glands release sebum into the hair follicle. Sebum keeps skin and hair supple and waterproof and slows the growth of some bacteria. Pacinian corpuscles are layered pressure sensors that respond to deep pressure and vibration.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Hot or cold?',
                'payload' => [
                    'instruction' => 'Select the structure most involved in cooling you down on a hot day, then the one that gives you goosebumps, then the one that keeps your hair from drying out.',
                    'structures' => ['sweat-gland', 'follicle', 'sebaceous-gland'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'How does sweating cool the body down?',
                    'reference' => 'skin-glands-and-temperature.evaporation',
                ],
                'question' => [
                    'explanation' => 'Evaporating water needs energy, which it takes from the skin as heat. Sweat that drips off without evaporating cools you far less.',
                    'options' => [
                        ['value' => 'cold-fluid', 'label' => 'Sweat is colder than the body when it is released'],
                        ['value' => 'evaporation', 'label' => 'Heat energy is used to evaporate the sweat from the skin', 'correct' => true],
                        ['value' => 'blocks-sun', 'label' => 'Sweat reflects sunlight away from the skin'],
                        ['value' => 'removes-blood', 'label' => 'Sweat carries warm blood out of the body'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'Sweating keeps you cooler on a hot, dry day than on a hot, humid one. Explain why.',
                    'placeholder' => 'What does humid air do to evaporation?',
                ],
            ],
        ],
    ],
];

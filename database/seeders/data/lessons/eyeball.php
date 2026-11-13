<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Eyeball lessons, read by OrganLessonSeeder. Shape: see data/lessons/liver.php.
*/

return [
    [
        'organ' => 'eyeball',
        'slug' => 'how-the-eye-focuses',
        'title' => 'Focusing Light: Cornea, Iris and Lens',
        'description' => 'How the front of the eye controls how much light gets in and bends it into a sharp image.',
        'objective' => 'Explain how the cornea, iris and lens work together to form a focused image on the retina.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 12,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Your eye works a lot like a camera: it has a window, an adjustable opening and a focusing lens, all aimed at a light-sensitive screen at the back.',
                    'outcomes' => [
                        'Find the cornea, iris, lens and retina.',
                        'Explain how the iris controls the size of the pupil.',
                        'Describe how the lens changes shape to focus on near and far objects.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Follow the light',
                'payload' => [
                    'instruction' => 'Start at the clear, dome-shaped cornea at the front. Behind it find the coloured iris, then the lens just behind the iris, and finally the retina lining the back of the eye.',
                    'structures' => ['cornea', 'iris', 'lens', 'retina'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Bend, control, fine-tune',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'The cornea does most of the bending',
                            'body' => 'Light bends (refracts) most when it passes from air into the curved cornea. The cornea provides about two-thirds of the eye\'s focusing power, but its shape is fixed.',
                        ],
                        [
                            'heading' => 'The iris controls the light',
                            'body' => 'The iris is a ring of muscle with a hole in the middle, the pupil. In bright light, circular muscles contract and the pupil shrinks; in dim light, radial muscles contract and the pupil widens. This reflex protects the retina and helps you see in the dark.',
                        ],
                        [
                            'heading' => 'The lens fine-tunes',
                            'body' => 'The lens is flexible. To look at something close, the ciliary muscles contract and the lens becomes fatter and bends light more. To look far away, they relax and the lens is pulled thinner. This is called accommodation. With age the lens stiffens, which is why many people need reading glasses after about 45.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Light\'s path',
                'payload' => [
                    'instruction' => 'Select each structure in the order light passes through or reaches it on its way to forming an image.',
                    'structures' => ['cornea', 'iris', 'lens', 'retina'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Which part of the eye provides most of its focusing power?',
                    'reference' => 'how-the-eye-focuses.focusing-power',
                ],
                'question' => [
                    'explanation' => 'The cornea provides about two-thirds of the eye\'s focusing power because light bends most at the boundary between air and the cornea. The lens adjusts the focus for near and far objects.',
                    'options' => [
                        ['value' => 'cornea', 'label' => 'The cornea', 'correct' => true],
                        ['value' => 'lens', 'label' => 'The lens'],
                        ['value' => 'iris', 'label' => 'The iris'],
                        ['value' => 'retina', 'label' => 'The retina'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'When you open your eyes underwater, everything looks blurry. Using what you know about the cornea, explain why a pair of goggles fixes this.',
                    'placeholder' => 'What is in front of the cornea in each case?',
                ],
            ],
        ],
    ],
    [
        'organ' => 'eyeball',
        'slug' => 'retina-and-optic-nerve',
        'title' => 'From Light to Signal: Retina and Optic Nerve',
        'description' => 'How the back of the eye turns light into nerve impulses, and why you have a blind spot you never notice.',
        'objective' => 'Describe the layers at the back of the eye and explain how visual signals reach the brain.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 14,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'The retina is a sheet of nervous tissue thinner than a credit card, yet it holds over 100 million light-sensitive cells. It is backed by two supporting layers and wired to the brain by a single cable.',
                    'outcomes' => [
                        'Identify the sclera, choroid and retina in order.',
                        'Explain the difference between rods and cones and where each is concentrated.',
                        'Explain why every eye has a blind spot.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Three layers of the wall',
                'payload' => [
                    'instruction' => 'Find the tough white sclera on the outside, the dark, blood-rich choroid beneath it, and the retina lining the inside.',
                    'structures' => ['sclera', 'choroid', 'retina'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'The sharpest spot and the exit',
                'payload' => [
                    'instruction' => 'Find the macula at the centre of the back of the retina. Then find the optic nerve leaving the eye slightly towards the nose.',
                    'structures' => ['macula', 'optic'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Rods, cones and a gap',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Support layers',
                            'body' => 'The sclera is the white of the eye; it keeps the eyeball\'s shape and anchors the muscles that move it. The choroid carries blood vessels that feed the retina, and its dark pigment absorbs stray light so it does not bounce around inside the eye.',
                        ],
                        [
                            'heading' => 'Rods and cones',
                            'body' => 'Rods, about 120 million of them, work in dim light and see only in shades of grey. Cones, about 6 million, need bright light and detect colour. The macula, and the small pit at its centre called the fovea, is packed with cones, which is why you look straight at something to see it in detail.',
                        ],
                        [
                            'heading' => 'The blind spot',
                            'body' => 'Nerve fibres from the whole retina gather at one point, the optic disc, and leave the eye as the optic nerve. There are no rods or cones at the optic disc, so an image falling there is not detected. Your brain fills the gap using information from the other eye and the surrounding area.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Signal to brain',
                'payload' => [
                    'instruction' => 'Light has already been focused. Select, in order, the layer that detects it, the region that gives the sharpest detail, and the structure that carries the signal to the brain.',
                    'structures' => ['retina', 'macula', 'optic'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Why does each eye have a blind spot?',
                    'reference' => 'retina-and-optic-nerve.blind-spot',
                ],
                'question' => [
                    'explanation' => 'Where the optic nerve leaves the eye, at the optic disc, there are no rods or cones, so light landing there cannot be detected.',
                    'options' => [
                        ['value' => 'no-receptors', 'label' => 'There are no rods or cones where the optic nerve leaves the eye', 'correct' => true],
                        ['value' => 'iris-blocks', 'label' => 'The iris blocks light from reaching part of the retina'],
                        ['value' => 'choroid', 'label' => 'The choroid absorbs all the light at that point'],
                        ['value' => 'macula', 'label' => 'The macula has only rods, which cannot see colour'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'At night, a faint star is easier to see if you look slightly to one side of it rather than straight at it. Using rods and cones, explain why.',
                    'placeholder' => 'Where are the rods concentrated compared with the cones?',
                ],
            ],
        ],
    ],
];

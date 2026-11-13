<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| An extra heart lesson, read by OrganLessonSeeder. Shape: see
| data/lessons/liver.php. LessonSeeder owns the other three heart lessons.
*/

return [
    [
        'organ' => 'heart',
        'slug' => 'the-cardiac-cycle',
        'title' => 'One Heartbeat: Systole and Diastole',
        'description' => 'Slow a single heartbeat down to see what the chambers and valves are doing at every moment.',
        'objective' => 'Describe the stages of the cardiac cycle and what the valves do during each.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 14,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'At rest your heart beats about 70 times a minute, so each beat lasts under a second. In that time the atria and ventricles take turns to fill and squeeze, in a fixed order.',
                    'outcomes' => [
                        'Explain what systole and diastole mean.',
                        'Put the stages of one heartbeat in order.',
                        'Say what the mitral valve is doing when the ventricle contracts.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the players',
                'payload' => [
                    'instruction' => 'Find the left atrium and left ventricle, the mitral valve between them, and the aorta leaving the ventricle. Then find the apex, where the heartbeat is felt against the chest wall.',
                    'structures' => ['left-atrium', 'mitral-valve', 'left-ventricle', 'aorta', 'apex'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Squeeze and relax',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'Diastole: filling',
                            'body' => 'Diastole means relaxation. The ventricles relax, their pressure drops below the atria\'s, and the mitral and tricuspid valves open. Blood flows from the atria into the ventricles. This is the longest part of the cycle, about two-thirds of each beat at rest.',
                        ],
                        [
                            'heading' => 'Atrial systole: topping up',
                            'body' => 'Systole means contraction. The atria contract first and push the last of their blood into the ventricles, topping them up.',
                        ],
                        [
                            'heading' => 'Ventricular systole: ejection',
                            'body' => 'The ventricles contract from the apex upwards. Their pressure rises above the atria\'s, so the mitral and tricuspid valves snap shut, making the first heart sound, "lub". Pressure keeps rising until it pushes open the aortic and pulmonary valves, and blood is ejected. When the ventricles relax again, those valves close, making "dub".',
                        ],
                        [
                            'heading' => 'Numbers to remember',
                            'body' => 'Each beat, the left ventricle ejects about 70 millilitres. At 70 beats a minute that is roughly 5 litres a minute, about the whole volume of blood in your body.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Order the beat',
                'payload' => [
                    'instruction' => 'Select the structures in the order blood moves through the left side during one beat: filling chamber, the valve it passes, the pumping chamber, and the exit vessel.',
                    'structures' => ['left-atrium', 'mitral-valve', 'left-ventricle', 'aorta'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'While the left ventricle is contracting and pushing blood into the aorta, what is the mitral valve doing?',
                    'reference' => 'the-cardiac-cycle.mitral-during-systole',
                ],
                'question' => [
                    'explanation' => 'During ventricular systole the pressure in the left ventricle is higher than in the left atrium, so the mitral valve is held shut. That stops blood flowing back into the atrium.',
                    'options' => [
                        ['value' => 'closed', 'label' => 'It is closed, preventing backflow into the left atrium', 'correct' => true],
                        ['value' => 'open', 'label' => 'It is open, letting blood into the ventricle'],
                        ['value' => 'half', 'label' => 'It is half open to control the pressure'],
                        ['value' => 'aorta', 'label' => 'It is open, letting blood into the aorta'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'When your heart rate rises to 150 beats a minute during exercise, diastole gets much shorter while systole changes less. What problem could this cause for filling the ventricles, and how might the atria help?',
                    'placeholder' => 'Think about which stage does the filling.',
                ],
            ],
        ],
    ],
];

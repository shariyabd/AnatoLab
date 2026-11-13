<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| An extra brain lesson, read by OrganLessonSeeder. Shape: see
| data/lessons/liver.php. LessonSeeder owns the other two brain lessons.
*/

return [
    [
        'organ' => 'brain',
        'slug' => 'two-hemispheres',
        'title' => 'Two Hemispheres and the Crossed Wiring',
        'description' => 'Why the left side of your brain moves the right side of your body, and what joins the two halves.',
        'objective' => 'Explain how the two cerebral hemispheres are divided, connected and linked to opposite sides of the body.',
        'difficulty' => DifficultyPreference::Advanced,
        'estimated_minutes' => 16,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'The cerebrum is split almost completely in two by a deep groove. Each half controls, and feels, the opposite side of the body, and a thick bridge of nerve fibres keeps the two halves talking.',
                    'outcomes' => [
                        'Find the longitudinal fissure and the lobes on each side of it.',
                        'Explain what "contralateral control" means.',
                        'Predict which side of the body a one-sided brain injury would affect.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Split down the middle',
                'payload' => [
                    'instruction' => 'Look at the brain from above and find the longitudinal fissure running from front to back. Then find the frontal and parietal lobes on either side of it.',
                    'structures' => ['longitudinal-fissure', 'frontal-lobe', 'parietal-lobe'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Crossed wires',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'The division',
                            'body' => 'The longitudinal fissure separates the left and right cerebral hemispheres. Deep at its floor lies the corpus callosum, a band of around 200 million nerve fibres that lets the two hemispheres share information.',
                        ],
                        [
                            'heading' => 'Movement and touch cross over',
                            'body' => 'The strip at the back of the frontal lobe, the primary motor cortex, sends commands to the muscles. Most of these nerve fibres cross to the other side in the lower brainstem, in the medulla oblongata. Touch signals cross too, arriving at the parietal lobe on the opposite side. So the left hemisphere controls and feels the right side of the body.',
                        ],
                        [
                            'heading' => 'Not quite mirror images',
                            'body' => 'In most people, the main language areas are in the left hemisphere: Broca\'s area in the frontal lobe for producing speech and Wernicke\'s area near the temporal lobe for understanding it. The popular idea of "left-brained" and "right-brained" personalities is a myth, though: healthy people use both hemispheres all the time.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Follow a command',
                'payload' => [
                    'instruction' => 'You decide to wiggle your right toes. Select, in order, the lobe where the command starts, the part of the brainstem where the signal crosses sides, and the lobe that feels the toes move.',
                    'structures' => ['frontal-lobe', 'medulla-oblongata', 'parietal-lobe'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'A stroke damages the motor area of the left frontal lobe. Which part of the body is most likely to be weakened?',
                    'reference' => 'two-hemispheres.contralateral-stroke',
                ],
                'question' => [
                    'explanation' => 'Motor pathways cross in the medulla oblongata, so the left motor cortex controls the right side of the body. Damage on the left weakens the right side.',
                    'options' => [
                        ['value' => 'left', 'label' => 'The left side of the body'],
                        ['value' => 'right', 'label' => 'The right side of the body', 'correct' => true],
                        ['value' => 'both', 'label' => 'Both sides equally'],
                        ['value' => 'legs', 'label' => 'Only the legs'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A right-handed person has a stroke that causes weakness in their right arm and difficulty speaking. Why do these two problems often appear together?',
                    'placeholder' => 'Which hemisphere handles each problem?',
                ],
            ],
        ],
    ],
];

<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Kidney lessons, read by OrganLessonSeeder. Shape: see data/lessons/liver.php.
*/

return [
    [
        'organ' => 'kidneys',
        'slug' => 'inside-a-kidney',
        'title' => 'Inside a Kidney: Cortex to Ureter',
        'description' => 'Cut a kidney open on screen and follow the route urine takes from where it is made to where it leaves.',
        'objective' => 'Name the internal regions of the kidney and trace the path of urine out of it.',
        'difficulty' => DifficultyPreference::Beginner,
        'estimated_minutes' => 12,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'A kidney is about the size of your fist, but inside it is organised like a factory with a collection system: an outer layer where the work happens, an inner layer that fine-tunes it, and a funnel that drains it.',
                    'outcomes' => [
                        'Identify the capsule, cortex, medulla, calyces and renal pelvis.',
                        'Trace urine from the cortex to the ureter.',
                        'Say which region holds most of the filtering units.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Work from the outside in',
                'payload' => [
                    'instruction' => 'Start with the tough renal capsule wrapped around the outside. Move inwards to the paler renal cortex, then to the darker renal medulla beneath it.',
                    'structures' => ['renal-capsule', 'cortex', 'medulla'],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Find the drainage system',
                'payload' => [
                    'instruction' => 'Look towards the notch on the inner edge of the kidney. Find a major calyx, the funnel-shaped renal pelvis it drains into, and the ureter leaving the kidney.',
                    'structures' => ['major-calyx', 'renal-pelvis', 'ureter'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Filter, adjust, drain',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => 'The cortex filters',
                            'body' => 'Each kidney holds about a million nephrons, the tiny tubes that make urine. Every nephron starts in the cortex with a glomerulus, a knot of capillaries where fluid is squeezed out of the blood.',
                        ],
                        [
                            'heading' => 'The medulla concentrates',
                            'body' => 'The nephron\'s loop dips down into the medulla, which is arranged in cone-shaped pyramids. Here the kidney pulls water back into the blood so your body does not lose too much. This is how you can make small amounts of strong urine when you are thirsty.',
                        ],
                        [
                            'heading' => 'The pelvis collects',
                            'body' => 'Finished urine drips from the tips of the pyramids into minor calyces, which join into two or three major calyces. These empty into the renal pelvis, and the ureter carries the urine down to the bladder using waves of muscle contraction.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Trace a drop of urine',
                'payload' => [
                    'instruction' => 'Select each region in the order a drop of urine passes through it, from the place it is first filtered to the tube that leaves the kidney.',
                    'structures' => ['cortex', 'medulla', 'major-calyx', 'renal-pelvis', 'ureter'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'In which region of the kidney are the glomeruli, where blood is first filtered?',
                    'reference' => 'inside-a-kidney.glomeruli-location',
                ],
                'question' => [
                    'explanation' => 'Glomeruli sit in the renal cortex. The loops of the nephrons dip into the medulla, and the calyces and pelvis only collect urine that has already been made.',
                    'options' => [
                        ['value' => 'cortex', 'label' => 'The renal cortex', 'correct' => true],
                        ['value' => 'medulla', 'label' => 'The renal medulla'],
                        ['value' => 'pelvis', 'label' => 'The renal pelvis'],
                        ['value' => 'ureter', 'label' => 'The ureter'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'A kidney stone forms in the renal pelvis and moves into the ureter. Why do you think this is so painful, and why might it come in waves?',
                    'placeholder' => 'Think about how the ureter moves urine along.',
                ],
            ],
        ],
    ],
    [
        'organ' => 'kidneys',
        'slug' => 'how-kidneys-clean-blood',
        'title' => 'How the Kidneys Clean Your Blood',
        'description' => 'Filtration, reabsorption and secretion: the three steps that turn 180 litres of filtrate into under two litres of urine.',
        'objective' => 'Explain how the kidneys filter blood and why most of the filtrate is reabsorbed.',
        'difficulty' => DifficultyPreference::Intermediate,
        'estimated_minutes' => 15,
        'steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'What you will learn',
                'payload' => [
                    'body' => 'Your kidneys filter your entire blood plasma around 60 times a day. They do it by throwing almost everything out and then taking back what they want to keep.',
                    'outcomes' => [
                        'Find the renal artery and renal vein and say what each carries.',
                        'Describe filtration, reabsorption and secretion in order.',
                        'Explain why healthy urine contains no glucose.',
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Exploration->value,
                'title' => 'Blood in, blood out',
                'payload' => [
                    'instruction' => 'Find the renal artery bringing blood into the kidney from the aorta and the renal vein taking cleaned blood back towards the heart. Then find the cortex, where that blood is filtered.',
                    'structures' => ['renal-artery', 'renal-vein', 'cortex'],
                ],
            ],
            [
                'type' => LessonStepType::Explanation->value,
                'title' => 'Throw it out, take it back',
                'payload' => [
                    'blocks' => [
                        [
                            'heading' => '1. Filtration',
                            'body' => 'Blood pressure in the glomerulus pushes water, salts, glucose, urea and other small molecules out of the blood and into the nephron. Blood cells and large proteins are too big to pass. About 180 litres of this filtrate are made every day.',
                        ],
                        [
                            'heading' => '2. Reabsorption',
                            'body' => 'As the filtrate flows along the nephron, about 99 per cent of the water and all of the glucose are taken back into the blood, along with whatever salts the body needs. What is left, roughly 1.5 litres a day, becomes urine.',
                        ],
                        [
                            'heading' => '3. Secretion',
                            'body' => 'The nephron also actively pumps some substances from the blood into the urine, such as extra hydrogen ions and certain drugs. This helps control the blood\'s acidity.',
                        ],
                        [
                            'heading' => 'Hormones fine-tune it',
                            'body' => 'When you are dehydrated, a hormone called ADH makes the collecting ducts in the medulla more permeable to water, so more water is reabsorbed and urine becomes darker and more concentrated.',
                        ],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Activity->value,
                'title' => 'Blood to urine',
                'payload' => [
                    'instruction' => 'Select the structures in this order: where blood enters, where it is filtered, where water is reclaimed, and where cleaned blood leaves.',
                    'structures' => ['renal-artery', 'cortex', 'medulla', 'renal-vein'],
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                'payload' => [
                    'prompt' => 'Glucose is filtered out of the blood in the glomerulus, yet healthy urine contains none. Why?',
                    'reference' => 'how-kidneys-clean-blood.glucose-reabsorbed',
                ],
                'question' => [
                    'explanation' => 'Glucose is small enough to be filtered, but the nephron reabsorbs all of it back into the blood. Glucose appears in urine only when blood sugar is so high that reabsorption cannot keep up, as in untreated diabetes.',
                    'options' => [
                        ['value' => 'too-big', 'label' => 'Glucose is too large to be filtered'],
                        ['value' => 'reabsorbed', 'label' => 'All of it is reabsorbed back into the blood', 'correct' => true],
                        ['value' => 'broken-down', 'label' => 'The kidney breaks it down for energy'],
                        ['value' => 'secreted', 'label' => 'It is secreted into the bladder instead'],
                    ],
                ],
            ],
            [
                'type' => LessonStepType::Reflection->value,
                'title' => 'Think it through',
                'payload' => [
                    'prompt' => 'On a hot day after a long run, your urine is dark and there is not much of it. Explain what your kidneys are doing and why.',
                    'placeholder' => 'Use the words reabsorption and ADH.',
                ],
            ],
        ],
    ],
];

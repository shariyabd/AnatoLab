<?php

declare(strict_types=1);

/*
| Question bank — heart. Tops up AssessmentSeeder's heart set to the showcase
| mix (docs/handovers/18-showcase-program.md, W1-BANK-A). Format and rules are
| on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the chamber that receives deoxygenated blood returning from the body.',
        'answer' => 'right-atrium',
        'difficulty' => 1,
        'explanation' => 'The right atrium collects blood from the superior and inferior venae '
            .'cavae. It is a receiving chamber, so its wall is thin.',
        'metadata' => ['hint' => 'It sits on the side of the heart that serves the lungs, at the top.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the vessel that carries deoxygenated blood from the right ventricle towards the lungs.',
        'answer' => 'pulmonary-trunk',
        'difficulty' => 2,
        'explanation' => 'The pulmonary trunk leaves the right ventricle and splits into the right '
            .'and left pulmonary arteries — the only arteries that carry deoxygenated blood.',
    ],
    [
        'type' => 'mcq',
        'question' => 'How many chambers does the human heart have?',
        'difficulty' => 1,
        'explanation' => 'Four: two atria that receive blood and two ventricles that pump it out.',
        'options' => [
            ['value' => 'two', 'label' => 'Two'],
            ['value' => 'three', 'label' => 'Three'],
            ['value' => 'four', 'label' => 'Four', 'correct' => true],
            ['value' => 'six', 'label' => 'Six'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which vessel carries oxygenated blood from the heart to the rest of the body?',
        'difficulty' => 1,
        'explanation' => 'The aorta leaves the left ventricle and is the largest artery in the body. '
            .'Every systemic artery is one of its branches.',
        'options' => [
            ['value' => 'aorta', 'label' => 'The aorta', 'correct' => true],
            ['value' => 'pulmonary-trunk', 'label' => 'The pulmonary trunk'],
            ['value' => 'superior-vena-cava', 'label' => 'The superior vena cava'],
            ['value' => 'pulmonary-veins', 'label' => 'The pulmonary veins'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which chamber pumps deoxygenated blood to the lungs?',
        'difficulty' => 2,
        'explanation' => 'The right ventricle pumps blood into the pulmonary trunk. The lungs are '
            .'close and the pressure needed is low, so its wall is much thinner than the left '
            .'ventricle\'s.',
        'options' => [
            ['value' => 'left-ventricle', 'label' => 'The left ventricle'],
            ['value' => 'right-ventricle', 'label' => 'The right ventricle', 'correct' => true],
            ['value' => 'left-atrium', 'label' => 'The left atrium'],
            ['value' => 'right-atrium', 'label' => 'The right atrium'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient\'s mitral valve does not close fully. Into which chamber will blood '
            .'leak backwards each time the left ventricle contracts?',
        'difficulty' => 3,
        'explanation' => 'The mitral valve guards the opening between the left atrium and the left '
            .'ventricle. If it leaks (mitral regurgitation), some blood is pushed back up into the '
            .'left atrium instead of out through the aorta.',
        'options' => [
            ['value' => 'right-atrium', 'label' => 'The right atrium'],
            ['value' => 'right-ventricle', 'label' => 'The right ventricle'],
            ['value' => 'aorta', 'label' => 'The aorta'],
            ['value' => 'left-atrium', 'label' => 'The left atrium', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A doctor feels a patient\'s heartbeat most strongly on the left side of the '
            .'chest, below the nipple line. Which part of the heart lies closest to that point?',
        'difficulty' => 2,
        'explanation' => 'The apex — the tip of the left ventricle — points down and to the left and '
            .'touches the chest wall, so its beat (the apex beat) is felt there.',
        'options' => [
            ['value' => 'aorta', 'label' => 'The aorta'],
            ['value' => 'superior-vena-cava', 'label' => 'The superior vena cava'],
            ['value' => 'apex', 'label' => 'The apex', 'correct' => true],
            ['value' => 'right-atrium', 'label' => 'The right atrium'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which chamber of the heart receives blood returning from the body through the venae cavae?',
        'difficulty' => 1,
        'explanation' => 'The right atrium. Both venae cavae empty into it, and it passes the blood '
            .'down through the tricuspid valve to the right ventricle.',
        'metadata' => [
            'rubric' => ['accepted' => ['right atrium']],
        ],
        'examples' => [
            'pass' => ['Right atrium', 'the right atrium.'],
            'fail' => ['left atrium', 'right ventricle'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the vessel that carries deoxygenated blood away from the heart to the lungs.',
        'difficulty' => 2,
        'explanation' => 'The pulmonary trunk, which divides into the pulmonary arteries. They are '
            .'arteries because they carry blood away from the heart, even though that blood is '
            .'low in oxygen.',
        'metadata' => [
            'rubric' => ['accepted' => ['pulmonary trunk', 'pulmonary artery', 'pulmonary arteries']],
        ],
        'examples' => [
            'pass' => ['Pulmonary trunk', 'the pulmonary artery'],
            'fail' => ['aorta', 'pulmonary vein'],
        ],
    ],
];

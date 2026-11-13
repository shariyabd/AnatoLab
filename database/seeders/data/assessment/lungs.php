<?php

declare(strict_types=1);

/*
| Question bank — lungs. Tops up AssessmentSeeder's lungs set to the showcase
| mix (docs/handovers/18-showcase-program.md, W1-BANK-A). Format and rules are
| on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the airway held open by C-shaped rings of cartilage that carries air down from the larynx.',
        'answer' => 'trachea',
        'difficulty' => 1,
        'explanation' => 'The trachea. Its cartilage rings stop it collapsing when pressure in the '
            .'chest drops during a breath in.',
        'metadata' => ['hint' => 'It is the single tube above the point where the airway divides.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the lobe that exists only in the right lung.',
        'answer' => 'right-middle-lobe',
        'difficulty' => 2,
        'explanation' => 'The right middle lobe sits between the horizontal and oblique fissures. '
            .'The left lung has no middle lobe; its lingula takes that place.',
    ],
    [
        'type' => 'mcq',
        'question' => 'In which tiny air sacs does gas exchange take place in the lungs?',
        'difficulty' => 1,
        'explanation' => 'Alveoli. There are hundreds of millions of them, and their walls are only '
            .'one cell thick, so oxygen and carbon dioxide cross them easily.',
        'options' => [
            ['value' => 'bronchi', 'label' => 'The bronchi'],
            ['value' => 'trachea', 'label' => 'The trachea'],
            ['value' => 'pleura', 'label' => 'The pleura'],
            ['value' => 'alveoli', 'label' => 'The alveoli', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which gas passes from the alveoli into the blood?',
        'difficulty' => 1,
        'explanation' => 'Oxygen diffuses from the air in the alveoli into the blood, while carbon '
            .'dioxide diffuses the other way to be breathed out.',
        'options' => [
            ['value' => 'oxygen', 'label' => 'Oxygen', 'correct' => true],
            ['value' => 'carbon-dioxide', 'label' => 'Carbon dioxide'],
            ['value' => 'nitrogen', 'label' => 'Nitrogen'],
            ['value' => 'water-vapour', 'label' => 'Water vapour'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which muscle does most of the work of breathing in when you are at rest?',
        'difficulty' => 2,
        'explanation' => 'The diaphragm. When it contracts it flattens, the chest gets taller, the '
            .'pressure inside falls and air flows in.',
        'options' => [
            ['value' => 'pectoralis', 'label' => 'The pectoralis major'],
            ['value' => 'diaphragm', 'label' => 'The diaphragm', 'correct' => true],
            ['value' => 'abdominals', 'label' => 'The abdominal muscles'],
            ['value' => 'trapezius', 'label' => 'The trapezius'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient has pneumonia confined to the lobe that lies below the horizontal '
            .'fissure and above the oblique fissure on the right side. Which lobe is affected?',
        'difficulty' => 3,
        'explanation' => 'The right middle lobe. The horizontal fissure separates it from the '
            .'superior lobe above, and the oblique fissure from the inferior lobe below.',
        'options' => [
            ['value' => 'right-superior', 'label' => 'The right superior lobe'],
            ['value' => 'right-inferior', 'label' => 'The right inferior lobe'],
            ['value' => 'right-middle', 'label' => 'The right middle lobe', 'correct' => true],
            ['value' => 'left-superior', 'label' => 'The left superior lobe'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A long-term smoker is told that the cells which sweep mucus up and out of the '
            .'airways have been damaged. What do these cells use to move the mucus?',
        'difficulty' => 2,
        'explanation' => 'Cilia — tiny hair-like projections that beat together to push mucus and '
            .'trapped dust upwards. Smoke paralyses them, which is why smokers cough to clear mucus.',
        'options' => [
            ['value' => 'microvilli', 'label' => 'Microvilli'],
            ['value' => 'cartilage', 'label' => 'Cartilage rings'],
            ['value' => 'alveoli', 'label' => 'Alveoli'],
            ['value' => 'cilia', 'label' => 'Cilia', 'correct' => true],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What is the name of the tube that carries air from the larynx down to the bronchi?',
        'difficulty' => 1,
        'explanation' => 'The trachea, often called the windpipe. It runs down the front of the neck '
            .'in front of the oesophagus.',
        'metadata' => [
            'rubric' => ['accepted' => ['trachea', 'windpipe']],
        ],
        'examples' => [
            'pass' => ['Trachea', 'the windpipe'],
            'fail' => ['oesophagus', 'bronchus'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the gas that the lungs remove from the blood and breathe out as waste.',
        'difficulty' => 1,
        'explanation' => 'Carbon dioxide, a waste product of respiration in every cell. It diffuses '
            .'from the blood into the alveoli and leaves with each breath out.',
        'metadata' => [
            'rubric' => ['accepted' => ['carbon dioxide', 'co2']],
        ],
        'examples' => [
            'pass' => ['Carbon dioxide', 'CO2'],
            'fail' => ['oxygen', 'nitrogen'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which lung has only two lobes, and which organ takes up the space where a third lobe would be?',
        'difficulty' => 3,
        'explanation' => 'The left lung. The heart lies slightly to the left of the midline, and the '
            .'left lung has a notch (the cardiac notch) where it wraps around it.',
        'metadata' => [
            'rubric' => ['required' => ['left', 'heart']],
        ],
        'examples' => [
            'pass' => ['The left lung, because the heart is there', 'Left lung - the heart'],
            'fail' => ['The right lung, because of the heart', 'the left lung, because of the liver'],
        ],
    ],
];

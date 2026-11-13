<?php

declare(strict_types=1);

/*
| Question bank — eyeball (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the clear dome at the front of the eye that does most of the focusing.',
        'answer' => 'cornea',
        'difficulty' => 1,
        'explanation' => 'The cornea bends light more than any other part of the eye, because light '
            .'slows sharply as it passes from air into it.',
        'metadata' => ['hint' => 'It is the very front surface of the eye.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the coloured ring of muscle that controls the size of the pupil.',
        'answer' => 'iris',
        'difficulty' => 1,
        'explanation' => 'The iris has two muscles: a ring that makes the pupil smaller in bright '
            .'light and radial fibres that widen it in dim light.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the tough white outer coat of the eye.',
        'answer' => 'sclera',
        'difficulty' => 2,
        'explanation' => 'The sclera is made of dense collagen. It keeps the eye\'s shape and gives the '
            .'muscles that move the eye something firm to pull on.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the nerve that carries visual signals from the eye to the brain.',
        'answer' => 'optic',
        'difficulty' => 2,
        'explanation' => 'The optic nerve is the second cranial nerve, made of around a million axons '
            .'from the retina\'s ganglion cells.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the area of the retina responsible for sharp central vision.',
        'answer' => 'macula',
        'difficulty' => 3,
        'explanation' => 'The macula is packed with cones. Its central pit, the fovea, gives the '
            .'sharpest vision in the eye — it is what you use to read.',
        'metadata' => ['hint' => 'It lies at the back of the eye, directly in line with the pupil.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which light-sensitive cells in the retina detect colour?',
        'difficulty' => 1,
        'explanation' => 'Cones. There are three kinds, most sensitive to red, green or blue light. '
            .'Rods work in dim light but cannot tell colours apart.',
        'options' => [
            ['value' => 'rods', 'label' => 'Rods'],
            ['value' => 'cones', 'label' => 'Cones', 'correct' => true],
            ['value' => 'nerve-fibres', 'label' => 'Nerve fibres'],
            ['value' => 'blood-cells', 'label' => 'Blood cells'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'What happens to the pupil when you move into bright light?',
        'difficulty' => 1,
        'explanation' => 'It becomes smaller. The ring-shaped muscle of the iris contracts to cut down '
            .'the light reaching the retina — a reflex you cannot control.',
        'options' => [
            ['value' => 'wider', 'label' => 'It becomes wider'],
            ['value' => 'same', 'label' => 'It stays the same size'],
            ['value' => 'colour', 'label' => 'It changes colour'],
            ['value' => 'smaller', 'label' => 'It becomes smaller', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which part of the eye changes shape to focus on near and distant objects?',
        'difficulty' => 2,
        'explanation' => 'The lens. The ciliary muscle lets it become rounder for near objects and '
            .'pulls it flatter for distant ones.',
        'options' => [
            ['value' => 'lens', 'label' => 'The lens', 'correct' => true],
            ['value' => 'cornea', 'label' => 'The cornea'],
            ['value' => 'iris', 'label' => 'The iris'],
            ['value' => 'retina', 'label' => 'The retina'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Why does each eye have a blind spot?',
        'difficulty' => 3,
        'explanation' => 'Where the optic nerve leaves the eye (the optic disc) there are no rods or '
            .'cones, so light landing there is not detected. The brain fills in the gap.',
        'options' => [
            ['value' => 'lens-shadow', 'label' => 'The lens casts a shadow on the retina'],
            ['value' => 'eyelid', 'label' => 'The eyelid blocks part of the view'],
            ['value' => 'no-receptors', 'label' => 'There are no light receptors where the optic nerve leaves', 'correct' => true],
            ['value' => 'dark-choroid', 'label' => 'The choroid absorbs light before it arrives'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which layer of the eye supplies blood to the outer part of the retina?',
        'difficulty' => 2,
        'explanation' => 'The choroid, the dark blood-rich middle coat between the retina and the '
            .'sclera. The photoreceptors depend on it for oxygen.',
        'options' => [
            ['value' => 'sclera', 'label' => 'The sclera'],
            ['value' => 'choroid', 'label' => 'The choroid', 'correct' => true],
            ['value' => 'cornea', 'label' => 'The cornea'],
            ['value' => 'lens', 'label' => 'The lens'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'An older patient\'s vision has become cloudy and blurred because the normally '
            .'clear structure behind the pupil has become opaque. What is this condition?',
        'difficulty' => 2,
        'explanation' => 'A cataract — clouding of the lens. It is treated by replacing the lens with '
            .'a clear artificial one.',
        'options' => [
            ['value' => 'glaucoma', 'label' => 'Glaucoma'],
            ['value' => 'macular', 'label' => 'Macular degeneration'],
            ['value' => 'conjunctivitis', 'label' => 'Conjunctivitis'],
            ['value' => 'cataract', 'label' => 'A cataract', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient says the centre of their vision is blurred, while their side vision is '
            .'normal. Which part of the eye is most likely damaged?',
        'difficulty' => 3,
        'explanation' => 'The macula, which provides sharp central vision. Side vision relies on the '
            .'rest of the retina, which is why it can be spared (as in macular degeneration).',
        'options' => [
            ['value' => 'macula', 'label' => 'The macula', 'correct' => true],
            ['value' => 'peripheral', 'label' => 'The edge of the retina'],
            ['value' => 'sclera', 'label' => 'The sclera'],
            ['value' => 'iris', 'label' => 'The iris'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the layer at the back of the eye that contains the light-sensitive cells.',
        'difficulty' => 1,
        'explanation' => 'The retina. Its rods and cones turn light into electrical signals.',
        'metadata' => [
            'rubric' => ['accepted' => ['retina']],
        ],
        'examples' => [
            'pass' => ['Retina', 'the retina'],
            'fail' => ['choroid', 'sclera'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What is the black opening in the centre of the iris called?',
        'difficulty' => 2,
        'explanation' => 'The pupil. It looks black because light that enters it is absorbed inside '
            .'the eye rather than reflected back out.',
        'metadata' => [
            'rubric' => ['accepted' => ['pupil']],
        ],
        'examples' => [
            'pass' => ['Pupil', 'the pupil'],
            'fail' => ['lens', 'cornea'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which nerve carries signals from the retina to the brain?',
        'difficulty' => 3,
        'explanation' => 'The optic nerve (cranial nerve II). Half of its fibres cross to the other '
            .'side at the optic chiasm on the way to the visual cortex.',
        'metadata' => [
            'rubric' => ['accepted' => ['optic']],
        ],
        'examples' => [
            'pass' => ['Optic nerve', 'the optic nerve'],
            'fail' => ['olfactory nerve', 'facial nerve'],
        ],
    ],
];

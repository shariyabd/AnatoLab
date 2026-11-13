<?php

declare(strict_types=1);

/*
| Question bank — skin (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
|
| No short answer here asks for "dermis": the grader matches substrings, so
| "epidermis" and "hypodermis" would both be marked right.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the outermost of the three layers of the skin.',
        'answer' => 'epidermis',
        'difficulty' => 1,
        'explanation' => 'The epidermis is a stack of cells that constantly divide at its base and '
            .'move up, filling with keratin, until they flake off the surface.',
        'metadata' => ['hint' => 'It is the layer in contact with the air.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the coiled gland that releases a watery fluid to cool the body.',
        'answer' => 'sweat-gland',
        'difficulty' => 1,
        'explanation' => 'Sweat glands push out a dilute salt solution. As it evaporates from the '
            .'skin it carries heat away.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the gland that produces oily sebum.',
        'answer' => 'sebaceous-gland',
        'difficulty' => 2,
        'explanation' => 'Sebaceous glands open into hair follicles. Their sebum keeps hair and the '
            .'skin surface supple and slightly waterproof.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the deepest layer, made largely of fat, that insulates the body.',
        'answer' => 'hypodermis',
        'difficulty' => 2,
        'explanation' => 'The hypodermis (subcutaneous layer) stores fat, cushions the body and '
            .'anchors the skin to the muscles beneath.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the large receptor that detects deep pressure and vibration.',
        'answer' => 'pacinian-corpuscle',
        'difficulty' => 3,
        'explanation' => 'The Pacinian corpuscle is built from onion-like layers around a nerve '
            .'ending. It responds to changes in pressure, which is why it senses vibration so well.',
        'metadata' => ['hint' => 'It lies deep, near the boundary between the two lowest layers.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'What is the largest organ of the human body?',
        'difficulty' => 1,
        'explanation' => 'The skin, covering about two square metres in an adult and making up '
            .'around a seventh of body weight.',
        'options' => [
            ['value' => 'liver', 'label' => 'The liver'],
            ['value' => 'brain', 'label' => 'The brain'],
            ['value' => 'lungs', 'label' => 'The lungs'],
            ['value' => 'skin', 'label' => 'The skin', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which pigment gives skin its colour and helps protect it from ultraviolet light?',
        'difficulty' => 1,
        'explanation' => 'Melanin, made by melanocytes at the base of the epidermis. More sunlight '
            .'triggers more melanin, which is what a tan is.',
        'options' => [
            ['value' => 'melanin', 'label' => 'Melanin', 'correct' => true],
            ['value' => 'haemoglobin', 'label' => 'Haemoglobin'],
            ['value' => 'bilirubin', 'label' => 'Bilirubin'],
            ['value' => 'chlorophyll', 'label' => 'Chlorophyll'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which layer of the skin contains most of its blood vessels, nerve endings and hair follicles?',
        'difficulty' => 2,
        'explanation' => 'The dermis. The epidermis above it has no blood vessels of its own and '
            .'relies on the dermis for nourishment.',
        'options' => [
            ['value' => 'epidermis', 'label' => 'The epidermis'],
            ['value' => 'stratum-corneum', 'label' => 'The stratum corneum'],
            ['value' => 'dermis', 'label' => 'The dermis', 'correct' => true],
            ['value' => 'hypodermis', 'label' => 'The hypodermis'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'How does sweating help to cool the body?',
        'difficulty' => 2,
        'explanation' => 'Turning liquid sweat into vapour takes energy, and that heat energy is taken '
            .'from the skin. Sweat that drips off without evaporating cools very little.',
        'options' => [
            ['value' => 'cold-fluid', 'label' => 'Sweat is colder than the body when it is released'],
            ['value' => 'evaporation', 'label' => 'Evaporating sweat takes heat from the skin', 'correct' => true],
            ['value' => 'blocks-sun', 'label' => 'Sweat blocks heat from the sun'],
            ['value' => 'removes-blood', 'label' => 'Sweat removes warm blood from the skin'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which protein makes the outer layer of the skin tough and waterproof?',
        'difficulty' => 2,
        'explanation' => 'Keratin. Cells fill with it as they rise through the epidermis, and the dead '
            .'keratin-packed cells of the stratum corneum form the barrier.',
        'options' => [
            ['value' => 'collagen', 'label' => 'Collagen'],
            ['value' => 'haemoglobin', 'label' => 'Haemoglobin'],
            ['value' => 'insulin', 'label' => 'Insulin'],
            ['value' => 'keratin', 'label' => 'Keratin', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient has a burn that has destroyed the epidermis and the full depth of the '
            .'dermis. Why might the burned area feel numb rather than painful?',
        'difficulty' => 3,
        'explanation' => 'The nerve endings that sense pain lie in the dermis. A full-thickness burn '
            .'destroys them, so the centre of the burn may feel numb even though the injury is severe.',
        'options' => [
            ['value' => 'melanin', 'label' => 'Melanin blocks the pain signals'],
            ['value' => 'fat', 'label' => 'The fat layer absorbs the pain'],
            ['value' => 'nerves-destroyed', 'label' => 'The nerve endings in the dermis have been destroyed', 'correct' => true],
            ['value' => 'healing', 'label' => 'The skin has already healed'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'On a cold day a person\'s skin looks pale. Which change in the skin causes this?',
        'difficulty' => 3,
        'explanation' => 'Blood vessels near the surface narrow (vasoconstriction), so less warm blood '
            .'flows close to the skin and less heat is lost. With less blood near the surface, the '
            .'skin looks paler.',
        'options' => [
            ['value' => 'vasoconstriction', 'label' => 'Blood vessels near the surface narrow', 'correct' => true],
            ['value' => 'vasodilation', 'label' => 'Blood vessels near the surface widen'],
            ['value' => 'melanin-loss', 'label' => 'The skin loses its melanin'],
            ['value' => 'sweating', 'label' => 'Sweat glands release more sweat'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What is the oily substance made by sebaceous glands called?',
        'difficulty' => 1,
        'explanation' => 'Sebum. Too much of it, trapped in a blocked follicle, is one cause of acne.',
        'metadata' => [
            'rubric' => ['accepted' => ['sebum']],
        ],
        'examples' => [
            'pass' => ['Sebum', 'sebum.'],
            'fail' => ['sweat', 'keratin'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'From what structure in the skin does a hair grow?',
        'difficulty' => 2,
        'explanation' => 'The hair follicle, a tube of epidermis pushed down into the dermis. Dividing '
            .'cells in its bulb build the hair shaft.',
        'metadata' => [
            'rubric' => ['accepted' => ['follicle']],
        ],
        'examples' => [
            'pass' => ['A hair follicle', 'Follicle'],
            'fail' => ['sweat gland', 'sebaceous gland'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Explain how sweating cools the body.',
        'difficulty' => 3,
        'explanation' => 'Sweat evaporates from the skin surface, and the energy needed for '
            .'evaporation is taken from the skin as heat.',
        'metadata' => [
            'rubric' => ['accepted' => ['evaporat']],
        ],
        'examples' => [
            'pass' => ['Sweat evaporates and takes heat away', 'Evaporation removes heat'],
            'fail' => ['it makes the skin wet', 'it closes the pores'],
        ],
    ],
];

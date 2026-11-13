<?php

declare(strict_types=1);

/*
| Question bank — liver (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the sac that stores and concentrates bile between meals.',
        'answer' => 'gallbladder',
        'difficulty' => 1,
        'explanation' => 'The gallbladder sits in a hollow on the underside of the liver. It holds '
            .'about 50 ml of bile and squeezes it out after a fatty meal.',
        'metadata' => ['hint' => 'Look on the underside of the larger lobe.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the fold of peritoneum that marks the boundary between the right and left lobes on the front of the liver.',
        'answer' => 'falciform-ligament',
        'difficulty' => 2,
        'explanation' => 'The falciform ligament is a thin sickle-shaped sheet that anchors the front '
            .'of the liver to the diaphragm and the abdominal wall.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the vessel that brings nutrient-rich blood from the intestines to the liver.',
        'answer' => 'portal',
        'difficulty' => 2,
        'explanation' => 'The hepatic portal vein carries blood from the stomach, intestines, spleen '
            .'and pancreas, so the liver can process absorbed nutrients before they reach the rest '
            .'of the body.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the tube that carries bile down to the duodenum.',
        'answer' => 'common-bile-duct',
        'difficulty' => 2,
        'explanation' => 'The common bile duct forms where the duct from the liver meets the duct from '
            .'the gallbladder, then runs down through the head of the pancreas to the duodenum.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the vessels that drain blood out of the liver into the inferior vena cava.',
        'answer' => 'hepatic-veins',
        'difficulty' => 3,
        'explanation' => 'The hepatic veins — usually three of them — leave the back of the liver and '
            .'open straight into the inferior vena cava just below the heart.',
        'metadata' => ['hint' => 'They leave from the top and back of the liver, not from its underside.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'What is the largest internal organ in the human body?',
        'difficulty' => 1,
        'explanation' => 'The liver, at about 1.5 kg in an adult. (The skin is larger, but it is an '
            .'external organ.)',
        'options' => [
            ['value' => 'brain', 'label' => 'The brain'],
            ['value' => 'liver', 'label' => 'The liver', 'correct' => true],
            ['value' => 'stomach', 'label' => 'The stomach'],
            ['value' => 'kidney', 'label' => 'A kidney'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which substance does the liver produce to help digest fats?',
        'difficulty' => 1,
        'explanation' => 'Bile. It does not contain enzymes; its bile salts break fat into small '
            .'droplets so that lipase can digest it faster.',
        'options' => [
            ['value' => 'insulin', 'label' => 'Insulin'],
            ['value' => 'pepsin', 'label' => 'Pepsin'],
            ['value' => 'amylase', 'label' => 'Amylase'],
            ['value' => 'bile', 'label' => 'Bile', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Roughly how much of the liver\'s blood supply arrives through the hepatic portal vein?',
        'difficulty' => 3,
        'explanation' => 'About three quarters. The remaining quarter, which is rich in oxygen, '
            .'arrives through the hepatic artery.',
        'options' => [
            ['value' => 'tenth', 'label' => 'About one tenth'],
            ['value' => 'quarter', 'label' => 'About one quarter'],
            ['value' => 'three-quarters', 'label' => 'About three quarters', 'correct' => true],
            ['value' => 'all', 'label' => 'All of it'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'In which region of the abdomen does most of the liver lie?',
        'difficulty' => 1,
        'explanation' => 'The right upper quadrant, tucked under the right dome of the diaphragm and '
            .'protected by the lower ribs.',
        'options' => [
            ['value' => 'right-upper', 'label' => 'The right upper quadrant', 'correct' => true],
            ['value' => 'left-upper', 'label' => 'The left upper quadrant'],
            ['value' => 'right-lower', 'label' => 'The right lower quadrant'],
            ['value' => 'left-lower', 'label' => 'The left lower quadrant'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient has a gallstone blocking the common bile duct, so bile cannot reach '
            .'the gut. Which part of the gut normally receives bile?',
        'difficulty' => 2,
        'explanation' => 'The duodenum. The common bile duct opens into it together with the '
            .'pancreatic duct, so a stone here can affect both bile and pancreatic juice.',
        'options' => [
            ['value' => 'stomach', 'label' => 'The stomach'],
            ['value' => 'duodenum', 'label' => 'The duodenum', 'correct' => true],
            ['value' => 'ileum', 'label' => 'The ileum'],
            ['value' => 'colon', 'label' => 'The colon'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient\'s skin and the whites of their eyes have turned yellow because the '
            .'liver is not clearing a pigment made from broken-down red blood cells. Which pigment '
            .'has built up?',
        'difficulty' => 3,
        'explanation' => 'Bilirubin. The liver normally takes it up and excretes it in bile; when it '
            .'builds up in the blood the result is jaundice.',
        'options' => [
            ['value' => 'melanin', 'label' => 'Melanin'],
            ['value' => 'haemoglobin', 'label' => 'Haemoglobin'],
            ['value' => 'carotene', 'label' => 'Carotene'],
            ['value' => 'bilirubin', 'label' => 'Bilirubin', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which vessel brings oxygen-rich blood to the liver?',
        'difficulty' => 2,
        'explanation' => 'The hepatic artery, a branch of the aorta\'s coeliac trunk. The portal vein '
            .'brings more blood, but that blood has already given up much of its oxygen to the gut.',
        'options' => [
            ['value' => 'hepatic-artery', 'label' => 'The hepatic artery', 'correct' => true],
            ['value' => 'portal-vein', 'label' => 'The hepatic portal vein'],
            ['value' => 'hepatic-veins', 'label' => 'The hepatic veins'],
            ['value' => 'ivc', 'label' => 'The inferior vena cava'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which organ stores the bile made by the liver?',
        'difficulty' => 1,
        'explanation' => 'The gallbladder. It concentrates bile by absorbing water and releases it '
            .'into the duodenum when fatty food arrives.',
        'metadata' => [
            'rubric' => ['accepted' => ['gallbladder', 'gall bladder']],
        ],
        'examples' => [
            'pass' => ['Gallbladder', 'the gall bladder'],
            'fail' => ['pancreas', 'bladder'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the vein that carries blood from the stomach and intestines to the liver.',
        'difficulty' => 2,
        'explanation' => 'The hepatic portal vein. A portal vein links two capillary beds — here, '
            .'those of the gut and those of the liver.',
        'metadata' => [
            'rubric' => ['accepted' => ['portal']],
        ],
        'examples' => [
            'pass' => ['Hepatic portal vein', 'the portal vein'],
            'fail' => ['hepatic vein', 'inferior vena cava'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What does bile do to fats in the small intestine?',
        'difficulty' => 3,
        'explanation' => 'It emulsifies them: bile salts break large fat globules into tiny droplets, '
            .'giving the enzyme lipase a much larger surface to work on.',
        'metadata' => [
            'rubric' => ['accepted' => ['emulsif', 'droplets']],
        ],
        'examples' => [
            'pass' => ['It emulsifies them', 'Breaks them into small droplets'],
            'fail' => ['It turns them into glucose', 'it stores them'],
        ],
    ],
];

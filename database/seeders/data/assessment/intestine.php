<?php

declare(strict_types=1);

/*
| Question bank — intestine (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the first part of the small intestine, which receives food from the stomach.',
        'answer' => 'duodenum',
        'difficulty' => 1,
        'explanation' => 'The duodenum is only about 25 cm long. Bile and pancreatic juice enter it '
            .'and neutralise the acid arriving from the stomach.',
        'metadata' => ['hint' => 'It curves in a C-shape high in the abdomen.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the narrow blind-ended tube that hangs from the start of the large intestine.',
        'answer' => 'appendix',
        'difficulty' => 1,
        'explanation' => 'The vermiform appendix hangs from the caecum in the lower right of the '
            .'abdomen. It contains lymphoid tissue that contributes to gut immunity.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the last part of the small intestine, where vitamin B12 is absorbed.',
        'answer' => 'ileum',
        'difficulty' => 2,
        'explanation' => 'The ileum is the longest part of the small intestine and the only stretch '
            .'of gut that absorbs vitamin B12 and recycles bile salts.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the S-shaped section of the large intestine in the lower left of the abdomen.',
        'answer' => 'sigmoid-colon',
        'difficulty' => 2,
        'explanation' => 'The sigmoid colon links the descending colon to the rectum and holds '
            .'faeces until defecation.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the pouch where the small intestine empties into the large intestine.',
        'answer' => 'caecum',
        'difficulty' => 3,
        'explanation' => 'The caecum is the blind-ended first part of the large intestine. The ileum '
            .'joins it at the ileocaecal valve, and the appendix hangs from its lower end.',
        'metadata' => ['hint' => 'It is in the lower right of the abdomen, just above the appendix.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which part of the gut absorbs most of the digested nutrients?',
        'difficulty' => 1,
        'explanation' => 'The small intestine. Its folds, villi and microvilli give it a surface area '
            .'of around 30 square metres for absorption.',
        'options' => [
            ['value' => 'stomach', 'label' => 'The stomach'],
            ['value' => 'large-intestine', 'label' => 'The large intestine'],
            ['value' => 'small-intestine', 'label' => 'The small intestine', 'correct' => true],
            ['value' => 'rectum', 'label' => 'The rectum'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'What is the main job of the colon?',
        'difficulty' => 1,
        'explanation' => 'The colon absorbs most of the remaining water and salts, turning liquid '
            .'waste into solid faeces.',
        'options' => [
            ['value' => 'water', 'label' => 'To absorb water and salts', 'correct' => true],
            ['value' => 'protein', 'label' => 'To digest protein'],
            ['value' => 'bile', 'label' => 'To make bile'],
            ['value' => 'acid', 'label' => 'To produce stomach acid'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'What are the finger-like projections that line the small intestine and increase its surface area?',
        'difficulty' => 2,
        'explanation' => 'Villi. Each one contains capillaries and a lacteal, so absorbed nutrients '
            .'pass straight into the blood or lymph.',
        'options' => [
            ['value' => 'cilia', 'label' => 'Cilia'],
            ['value' => 'alveoli', 'label' => 'Alveoli'],
            ['value' => 'nephrons', 'label' => 'Nephrons'],
            ['value' => 'villi', 'label' => 'Villi', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which is the correct order of the parts of the small intestine, starting from the stomach?',
        'difficulty' => 2,
        'explanation' => 'Duodenum, then jejunum, then ileum. The ileum then empties into the caecum '
            .'of the large intestine.',
        'options' => [
            ['value' => 'ileum-first', 'label' => 'Ileum, jejunum, duodenum'],
            ['value' => 'duodenum-first', 'label' => 'Duodenum, jejunum, ileum', 'correct' => true],
            ['value' => 'jejunum-first', 'label' => 'Jejunum, duodenum, ileum'],
            ['value' => 'duodenum-ileum', 'label' => 'Duodenum, ileum, jejunum'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient has pain that starts around the navel and moves to the lower right of '
            .'the abdomen, with a fever and nausea. Which structure is most likely inflamed?',
        'difficulty' => 2,
        'explanation' => 'The appendix. This is the classic pattern of appendicitis: pain moves to the '
            .'lower right once the inflamed appendix irritates the lining of the abdomen next to it.',
        'options' => [
            ['value' => 'sigmoid', 'label' => 'The sigmoid colon'],
            ['value' => 'duodenum', 'label' => 'The duodenum'],
            ['value' => 'appendix', 'label' => 'The appendix', 'correct' => true],
            ['value' => 'rectum', 'label' => 'The rectum'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'After surgery removed most of a patient\'s ileum, doctors give them regular '
            .'vitamin B12 injections. Why?',
        'difficulty' => 3,
        'explanation' => 'The ileum is the only part of the gut that absorbs vitamin B12. Without it, '
            .'B12 from food passes straight through, so it has to be given by injection.',
        'options' => [
            ['value' => 'only-site', 'label' => 'The ileum is the only place vitamin B12 is absorbed', 'correct' => true],
            ['value' => 'makes-b12', 'label' => 'The ileum manufactures vitamin B12'],
            ['value' => 'stores-b12', 'label' => 'The ileum stores the body\'s vitamin B12'],
            ['value' => 'destroys-b12', 'label' => 'Surgery destroys vitamin B12 in the blood'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Stretching of which structure by arriving faeces triggers the urge to defecate?',
        'difficulty' => 3,
        'explanation' => 'The rectum. It is normally empty; when faeces are pushed into it from the '
            .'sigmoid colon, stretch receptors in its wall create the urge to open the bowels.',
        'options' => [
            ['value' => 'caecum', 'label' => 'The caecum'],
            ['value' => 'appendix', 'label' => 'The appendix'],
            ['value' => 'jejunum', 'label' => 'The jejunum'],
            ['value' => 'rectum', 'label' => 'The rectum', 'correct' => true],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the first part of the small intestine.',
        'difficulty' => 1,
        'explanation' => 'The duodenum. Its name comes from the Latin for "twelve fingers\' breadth", '
            .'roughly its length.',
        'metadata' => [
            'rubric' => ['accepted' => ['duodenum']],
        ],
        'examples' => [
            'pass' => ['Duodenum', 'the duodenum'],
            'fail' => ['jejunum', 'ileum'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What does the large intestine mainly absorb?',
        'difficulty' => 2,
        'explanation' => 'Water, along with salts. If material moves through too quickly, too little '
            .'water is absorbed and the result is diarrhoea.',
        'metadata' => [
            'rubric' => ['accepted' => ['water']],
        ],
        'examples' => [
            'pass' => ['Water', 'water and salts'],
            'fail' => ['glucose', 'amino acids'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which vitamin is absorbed only in the ileum?',
        'difficulty' => 3,
        'explanation' => 'Vitamin B12 (cobalamin). It is absorbed bound to intrinsic factor, a protein '
            .'made in the stomach.',
        'metadata' => [
            'rubric' => ['accepted' => ['b12', 'b 12', 'cobalamin']],
        ],
        'examples' => [
            'pass' => ['Vitamin B12', 'B 12'],
            'fail' => ['vitamin C', 'vitamin D'],
        ],
    ],
];

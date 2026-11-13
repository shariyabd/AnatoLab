<?php

declare(strict_types=1);

/*
| Question bank — pancreas (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the widest part of the pancreas, cradled in the curve of the duodenum.',
        'answer' => 'head',
        'difficulty' => 1,
        'explanation' => 'The head of the pancreas sits inside the C-shaped loop of the duodenum, '
            .'right of the midline.',
        'metadata' => ['hint' => 'It is at the right-hand end of the gland.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the narrow end of the pancreas that reaches towards the spleen.',
        'answer' => 'tail',
        'difficulty' => 1,
        'explanation' => 'The tail of the pancreas reaches left to the spleen and holds the densest '
            .'concentration of hormone-making islets.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the duct that carries pancreatic juice along the gland to the duodenum.',
        'answer' => 'duct',
        'difficulty' => 2,
        'explanation' => 'The main pancreatic duct runs from tail to head, collecting juice from the '
            .'acini, and joins the common bile duct at the duodenum.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the clusters of hormone-producing cells scattered through the gland.',
        'answer' => 'islets',
        'difficulty' => 2,
        'explanation' => 'The islets of Langerhans release insulin and glucagon directly into the '
            .'blood. They make up only a few per cent of the gland.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the hook of pancreatic tissue that projects from the lower part of the head.',
        'answer' => 'uncinate-process',
        'difficulty' => 3,
        'explanation' => 'The uncinate process curls behind the superior mesenteric vessels. Its name '
            .'comes from the Latin for "hook".',
        'metadata' => ['hint' => 'Look below and behind the widest part of the gland.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which hormone, made by the pancreas, lowers blood glucose?',
        'difficulty' => 1,
        'explanation' => 'Insulin. It helps cells take up glucose and tells the liver and muscles to '
            .'store it as glycogen.',
        'options' => [
            ['value' => 'glucagon', 'label' => 'Glucagon'],
            ['value' => 'insulin', 'label' => 'Insulin', 'correct' => true],
            ['value' => 'adrenaline', 'label' => 'Adrenaline'],
            ['value' => 'thyroxine', 'label' => 'Thyroxine'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which pancreatic hormone raises blood glucose when it falls too low?',
        'difficulty' => 2,
        'explanation' => 'Glucagon. It tells the liver to break glycogen down into glucose and release '
            .'it into the blood — the opposite of insulin.',
        'options' => [
            ['value' => 'insulin', 'label' => 'Insulin'],
            ['value' => 'oestrogen', 'label' => 'Oestrogen'],
            ['value' => 'melatonin', 'label' => 'Melatonin'],
            ['value' => 'glucagon', 'label' => 'Glucagon', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Where does pancreatic juice enter the digestive tract?',
        'difficulty' => 2,
        'explanation' => 'The duodenum. Pancreatic juice is alkaline, so as well as digesting food it '
            .'neutralises the acid arriving from the stomach.',
        'options' => [
            ['value' => 'duodenum', 'label' => 'The duodenum', 'correct' => true],
            ['value' => 'stomach', 'label' => 'The stomach'],
            ['value' => 'oesophagus', 'label' => 'The oesophagus'],
            ['value' => 'colon', 'label' => 'The colon'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which enzyme in pancreatic juice digests fats?',
        'difficulty' => 2,
        'explanation' => 'Lipase breaks fats into fatty acids and glycerol. Amylase digests starch and '
            .'trypsin digests protein.',
        'options' => [
            ['value' => 'amylase', 'label' => 'Amylase'],
            ['value' => 'trypsin', 'label' => 'Trypsin'],
            ['value' => 'lipase', 'label' => 'Lipase', 'correct' => true],
            ['value' => 'pepsin', 'label' => 'Pepsin'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Why is the pancreas described as both an exocrine and an endocrine gland?',
        'difficulty' => 3,
        'explanation' => 'Its acinar cells release digestive enzymes into ducts (exocrine), while its '
            .'islets release hormones such as insulin directly into the blood (endocrine).',
        'options' => [
            ['value' => 'bile-insulin', 'label' => 'It makes both bile and insulin'],
            ['value' => 'duct-blood', 'label' => 'It releases enzymes into ducts and hormones into the blood', 'correct' => true],
            ['value' => 'head-tail', 'label' => 'It has both a head and a tail'],
            ['value' => 'position', 'label' => 'It lies both behind and beside the stomach'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A teenager is diagnosed with type 1 diabetes after their immune system destroys '
            .'some of the cells in the pancreas. Which cells have been destroyed?',
        'difficulty' => 2,
        'explanation' => 'The beta cells of the islets of Langerhans, which make insulin. Without them '
            .'the body cannot lower its blood glucose, so insulin must be given as a medicine.',
        'options' => [
            ['value' => 'acinar', 'label' => 'Acinar cells that make digestive enzymes'],
            ['value' => 'duct-lining', 'label' => 'Cells lining the pancreatic duct'],
            ['value' => 'red-cells', 'label' => 'Red blood cells in the spleen'],
            ['value' => 'beta', 'label' => 'Beta cells in the islets of Langerhans', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A tumour in the head of the pancreas presses on the bile duct that passes '
            .'through it, and the patient becomes jaundiced. Why?',
        'difficulty' => 3,
        'explanation' => 'The common bile duct runs through the head of the pancreas. Squeezing it '
            .'shut stops bile draining into the duodenum, so bilirubin builds up in the blood.',
        'options' => [
            ['value' => 'bile-blocked', 'label' => 'Bile cannot drain into the duodenum', 'correct' => true],
            ['value' => 'no-insulin', 'label' => 'The pancreas stops making insulin'],
            ['value' => 'liver-blood', 'label' => 'The liver stops receiving blood'],
            ['value' => 'acid', 'label' => 'Stomach acid flows into the pancreas'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the pancreatic hormone that lowers blood glucose.',
        'difficulty' => 1,
        'explanation' => 'Insulin, made by the beta cells of the islets of Langerhans.',
        'metadata' => [
            'rubric' => ['accepted' => ['insulin']],
        ],
        'examples' => [
            'pass' => ['Insulin', 'insulin.'],
            'fail' => ['glucagon', 'adrenaline'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Into which part of the small intestine does the pancreatic duct empty?',
        'difficulty' => 2,
        'explanation' => 'The duodenum, the first part of the small intestine, at the same opening as '
            .'the common bile duct.',
        'metadata' => [
            'rubric' => ['accepted' => ['duodenum']],
        ],
        'examples' => [
            'pass' => ['Duodenum', 'the duodenum'],
            'fail' => ['jejunum', 'stomach'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What do the islets of Langerhans release, and where do they release it?',
        'difficulty' => 3,
        'explanation' => 'Hormones — mainly insulin and glucagon — released straight into the '
            .'bloodstream rather than into a duct.',
        'metadata' => [
            'rubric' => ['required' => ['hormone', 'blood']],
        ],
        'examples' => [
            'pass' => ['Hormones into the blood', 'They release hormones like insulin into the bloodstream'],
            'fail' => ['enzymes into the duct', 'hormones into the duodenum'],
        ],
    ],
];

<?php

declare(strict_types=1);

/*
| Question bank — kidneys (docs/handovers/18-showcase-program.md, W1-BANK-A).
| Format and rules are on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the outer region of the kidney where blood is first filtered.',
        'answer' => 'cortex',
        'difficulty' => 1,
        'explanation' => 'The renal cortex holds the glomeruli, tiny knots of capillaries where blood '
            .'pressure pushes water and small molecules out of the blood.',
        'metadata' => ['hint' => 'It is the outer shell, just under the capsule.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the tube that carries urine from the kidney down to the bladder.',
        'answer' => 'ureter',
        'difficulty' => 1,
        'explanation' => 'The ureter is a muscular tube 25 to 30 cm long. Waves of contraction '
            .'(peristalsis) push urine along it, so it works even when you are lying down.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the vessel that brings blood from the aorta into the kidney to be filtered.',
        'answer' => 'renal-artery',
        'difficulty' => 2,
        'explanation' => 'The renal artery branches straight off the aorta. Together the two kidneys '
            .'receive about a fifth of all the blood the heart pumps.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the funnel that collects urine from the calyces before it leaves the kidney.',
        'answer' => 'renal-pelvis',
        'difficulty' => 2,
        'explanation' => 'The renal pelvis gathers urine from the major calyces and narrows into the '
            .'ureter as it leaves the hilum.',
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the region of cone-shaped pyramids where urine is concentrated.',
        'answer' => 'medulla',
        'difficulty' => 3,
        'explanation' => 'The renal medulla. Its loops of Henle build up a salty environment that '
            .'draws water back out of the collecting ducts, concentrating the urine.',
        'metadata' => ['hint' => 'It lies deep to the outer shell, between it and the collecting funnel.'],
    ],
    [
        'type' => 'mcq',
        'question' => 'What is the main job of the kidneys?',
        'difficulty' => 1,
        'explanation' => 'They filter the blood, remove wastes such as urea, and balance water and '
            .'salts, producing urine as a result.',
        'options' => [
            ['value' => 'bile', 'label' => 'To produce bile'],
            ['value' => 'pump', 'label' => 'To pump blood'],
            ['value' => 'filter', 'label' => 'To filter the blood and make urine', 'correct' => true],
            ['value' => 'absorb', 'label' => 'To absorb nutrients from food'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'What is the filtering unit of the kidney called?',
        'difficulty' => 1,
        'explanation' => 'The nephron. Each kidney has about a million of them, each with a '
            .'glomerulus for filtering and a tubule for reabsorbing what the body needs.',
        'options' => [
            ['value' => 'nephron', 'label' => 'The nephron', 'correct' => true],
            ['value' => 'neuron', 'label' => 'The neuron'],
            ['value' => 'alveolus', 'label' => 'The alveolus'],
            ['value' => 'villus', 'label' => 'The villus'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which vessel carries filtered blood away from the kidney?',
        'difficulty' => 2,
        'explanation' => 'The renal vein, which drains into the inferior vena cava. Its blood has '
            .'less urea than any other vein in the body.',
        'options' => [
            ['value' => 'renal-artery', 'label' => 'The renal artery'],
            ['value' => 'ureter', 'label' => 'The ureter'],
            ['value' => 'aorta', 'label' => 'The aorta'],
            ['value' => 'renal-vein', 'label' => 'The renal vein', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which nitrogen-containing waste, made by the liver from excess amino acids, is removed by the kidneys?',
        'difficulty' => 2,
        'explanation' => 'Urea. The liver converts toxic ammonia into urea, and the kidneys excrete it '
            .'in urine.',
        'options' => [
            ['value' => 'glucose', 'label' => 'Glucose'],
            ['value' => 'urea', 'label' => 'Urea', 'correct' => true],
            ['value' => 'bile', 'label' => 'Bile'],
            ['value' => 'carbon-dioxide', 'label' => 'Carbon dioxide'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A kidney stone gets stuck in the tube leading from one kidney to the bladder, '
            .'causing severe pain that spreads towards the groin. Which structure is blocked?',
        'difficulty' => 2,
        'explanation' => 'The ureter. Its muscular wall squeezes hard against the stone, which is what '
            .'causes the waves of pain known as renal colic.',
        'options' => [
            ['value' => 'urethra', 'label' => 'The urethra'],
            ['value' => 'renal-artery', 'label' => 'The renal artery'],
            ['value' => 'ureter', 'label' => 'The ureter', 'correct' => true],
            ['value' => 'renal-vein', 'label' => 'The renal vein'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient\'s urine test shows glucose, although healthy kidneys return all '
            .'filtered glucose to the blood. What is the most common cause?',
        'difficulty' => 3,
        'explanation' => 'Diabetes mellitus. When blood glucose is very high, more is filtered than '
            .'the tubules can reabsorb, and the excess spills into the urine.',
        'options' => [
            ['value' => 'diabetes', 'label' => 'Diabetes mellitus', 'correct' => true],
            ['value' => 'dehydration', 'label' => 'Dehydration'],
            ['value' => 'kidney-stone', 'label' => 'A kidney stone'],
            ['value' => 'salt', 'label' => 'A high-salt diet'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'In which order does urine pass out of the kidney?',
        'difficulty' => 3,
        'explanation' => 'Urine drips from the tips of the pyramids into minor and then major '
            .'calyces, which empty into the renal pelvis, which narrows into the ureter.',
        'options' => [
            ['value' => 'ureter-first', 'label' => 'Ureter, renal pelvis, major calyx'],
            ['value' => 'pelvis-first', 'label' => 'Renal pelvis, major calyx, ureter'],
            ['value' => 'calyx-ureter', 'label' => 'Major calyx, ureter, renal pelvis'],
            ['value' => 'calyx-pelvis', 'label' => 'Major calyx, renal pelvis, ureter', 'correct' => true],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Name the liquid waste that the kidneys produce.',
        'difficulty' => 1,
        'explanation' => 'Urine — water carrying urea, excess salts and other wastes filtered out of '
            .'the blood.',
        'metadata' => [
            'rubric' => ['accepted' => ['urine']],
        ],
        'examples' => [
            'pass' => ['Urine', 'urine.'],
            'fail' => ['bile', 'sweat'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which tube carries urine from each kidney to the bladder?',
        'difficulty' => 2,
        'explanation' => 'The ureter. Do not confuse it with the urethra, which carries urine from '
            .'the bladder out of the body.',
        'metadata' => [
            'rubric' => ['accepted' => ['ureter']],
        ],
        'examples' => [
            'pass' => ['The ureter', 'Ureters'],
            'fail' => ['urethra', 'renal vein'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Why is there normally no protein in urine?',
        'difficulty' => 3,
        'explanation' => 'Protein molecules are too large to pass through the filter in the '
            .'glomerulus, so they stay in the blood. Protein in urine can be a sign that the filter '
            .'is damaged.',
        'metadata' => [
            'rubric' => ['accepted' => ['large', 'big']],
        ],
        'examples' => [
            'pass' => ['Protein molecules are too large to be filtered', 'they are too big'],
            'fail' => ['it is reabsorbed in the bladder', 'protein is digested first'],
        ],
    ],
];

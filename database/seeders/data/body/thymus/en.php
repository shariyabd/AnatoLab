<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Thymus — English source (handover 19, lane B5-LYMPH-IMMUNE).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones public/models/bp3d/manifest.json lists for
| models/bp3d/organs/thymus.glb.
*/

return [

    'organ' => [
        'name' => 'Thymus',
        'scientific_name' => 'Thymus',
        'system' => 'lymphatic',
        'tagline' => 'The training school for T cells',
        'description' => 'A soft, two-lobed gland in the upper chest, behind the breastbone and in front of the '
            .'heart. Immature white blood cells arrive here from the bone marrow and are trained to become T '
            .'lymphocytes — the “T” stands for thymus. It is most active in childhood and is slowly replaced by '
            .'fat in adult life.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Upper chest, behind the sternum and in front of the heart and great vessels'],
            ['icon' => 'layers', 'label' => 'Shape', 'value' => 'Two lobes, right and left, joined in the midline'],
            ['icon' => 'weight', 'label' => 'Largest', 'value' => 'About 30–40 g around puberty'],
            ['icon' => 'shield', 'label' => 'Main job', 'value' => 'Trains T cells to attack germs but not the body’s own tissues'],
            ['icon' => 'hourglass', 'label' => 'With age', 'value' => 'Gradually replaced by fat after puberty (involution)'],
            ['icon' => 'droplet', 'label' => 'Hormones', 'value' => 'Thymosin and thymulin, which help T cells mature'],
        ],
        'did_you_know' => 'Only about 2–5 in every 100 young T cells that enter the thymus ever leave it. The '
            .'rest fail its tests — they either cannot recognise germs or would attack your own body — and '
            .'are destroyed.',
        'medical_importance' => 'Without a thymus, the body has almost no T cells, and even mild viral and fungal '
            .'infections become dangerous, as in babies born with DiGeorge syndrome. Tumours of the thymus, '
            .'called thymomas, are rare but are often linked to myasthenia gravis, a disease in which the '
            .'immune system attacks the connection between nerves and muscles and causes weakness.',
    ],

    'structures' => [
        [
            'slug' => 'right-lobe-upper-pole',
            'name' => 'Right lobe, upper pole',
            'taTerm' => 'Lobus dexter thymi',
            'node' => 'thymus__right-lobe-upper-pole',
            'description' => 'The narrow, tapering top end of the right lobe of the thymus.',
            'function' => 'Extends the gland upwards; in children it can reach the lower neck, close to the thyroid gland.',
            'location' => 'Top of the right lobe, behind the upper sternum and reaching towards the root of the neck.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-lobe-body',
            'name' => 'Right lobe, body',
            'taTerm' => 'Lobus dexter thymi',
            'node' => 'thymus__right-lobe-body',
            'description' => 'The main part of the right lobe, divided into many small lobules.',
            'function' => 'Each lobule has a dense outer cortex, where young T cells are tested for whether they '
                .'can recognise germs, and a paler inner medulla, where cells that would attack the body are removed.',
            'location' => 'Right half of the gland, behind the sternum, in front of the great vessels.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-lobe-lower-pole',
            'name' => 'Right lobe, lower pole',
            'taTerm' => 'Lobus dexter thymi',
            'node' => 'thymus__right-lobe-lower-pole',
            'description' => 'The broader bottom end of the right lobe.',
            'function' => 'Rests on the pericardium, the sac around the heart. In a young child it can spread '
                .'down over the front of the heart.',
            'location' => 'Lower end of the right lobe, lying on the front of the pericardium.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-lobe-upper-pole',
            'name' => 'Left lobe, upper pole',
            'taTerm' => 'Lobus sinister thymi',
            'node' => 'thymus__left-lobe-upper-pole',
            'description' => 'The narrow, tapering top end of the left lobe of the thymus.',
            'function' => 'Extends the gland upwards towards the neck, just like the upper pole on the right.',
            'location' => 'Top of the left lobe, behind the upper sternum, near the root of the neck.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-lobe-body',
            'name' => 'Left lobe, body',
            'taTerm' => 'Lobus sinister thymi',
            'node' => 'thymus__left-lobe-body',
            'description' => 'The main part of the left lobe, made of lobules with a cortex and a medulla.',
            'function' => 'Trains T cells in the same way as the right lobe; its medulla also contains Hassall’s '
                .'corpuscles, small whorls of cells found only in the thymus.',
            'location' => 'Left half of the gland, behind the sternum, in front of the arch of the aorta.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-lobe-lower-pole',
            'name' => 'Left lobe, lower pole',
            'taTerm' => 'Lobus sinister thymi',
            'node' => 'thymus__left-lobe-lower-pole',
            'description' => 'The bottom end of the left lobe, usually reaching lower than the right.',
            'function' => 'Lies on the pericardium in front of the heart, marking the lower limit of the gland.',
            'location' => 'Lower end of the left lobe, on the front of the pericardium.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-brachiocephalic-vein',
            'name' => 'Left brachiocephalic vein',
            'taTerm' => 'Vena brachiocephalica sinistra',
            'node' => 'thymus__left-brachiocephalic-vein',
            'description' => 'A large vein that crosses the upper chest from left to right, directly behind the thymus.',
            'function' => 'Drains blood from the left side of the head, neck and left arm. The thymic veins empty '
                .'into it, so newly trained T cells enter the bloodstream here on their way to the rest of the body.',
            'location' => 'Behind the thymus and the upper sternum, running across to join the right brachiocephalic vein and form the superior vena cava.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The thymus is a school for white blood cells. Immature cells travel from the bone '
            .'marrow in the blood and settle in the outer cortex of its lobules. There each one builds its own '
            .'receptor, a unique shape that could fit one particular germ. Then come the tests. In the cortex, '
            .'cells whose receptors cannot recognise the body’s own identity markers are useless and are '
            .'destroyed. In the medulla, special cells show the young T cells samples of proteins from all over '
            .'the body, and any T cell that reacts strongly to them is also destroyed, because it would attack '
            .'healthy tissue. Only a small fraction pass both tests. They leave through the thymic veins as '
            .'mature T cells and settle in the lymph nodes, spleen and tonsils. Most of that training happens '
            .'in childhood, and the T cells it produces then last for decades.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'Enough protein and zinc', 'detail' => 'Fish, eggs, lentils and nuts supply what the thymus needs; in malnutrition it shrinks quickly and makes fewer T cells.'],
            ['icon' => 'moon', 'title' => 'Good sleep', 'detail' => 'Eight to ten hours a night for teenagers keeps stress hormones low and supports immune cells.'],
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Staying active throughout life is linked to the thymus keeping more of its working tissue with age.'],
            ['icon' => 'shield-check', 'title' => 'Vaccines', 'detail' => 'Vaccines give the T cells the thymus trained a safe rehearsal, so they respond faster to the real germ.'],
            ['icon' => 'clock', 'title' => 'Calm and recovery time', 'detail' => 'Long-lasting stress raises cortisol, which destroys young T cells in the thymus.'],
        ],
        'harms' => [
            ['icon' => 'weight', 'title' => 'Malnutrition', 'detail' => 'Too little protein, zinc or energy makes the thymus shrink, which is one reason undernourished children catch infections easily.'],
            ['icon' => 'alert', 'title' => 'Long-term stress and steroid medicines', 'detail' => 'High levels of cortisol, or steroid tablets taken for a long time, kill developing T cells in the cortex.'],
            ['icon' => 'dna', 'title' => 'HIV infection', 'detail' => 'The virus infects T cells and damages the thymus itself, so lost T cells are not replaced.'],
            ['icon' => 'x-circle', 'title' => 'Heavy drinking', 'detail' => 'Alcohol weakens the immune system and speeds up the shrinking of the thymus.'],
            ['icon' => 'flame', 'title' => 'Obesity and inactivity', 'detail' => 'Excess body fat is linked to faster replacement of thymus tissue by fat and to fewer new T cells.'],
        ],
        'communication' => [
            ['partner' => 'Bone marrow', 'organ' => null, 'channel' => 'blood', 'message' => 'The marrow sends immature T-cell precursors through the blood to the thymus, where they begin their training.'],
            ['partner' => 'Lymph nodes', 'organ' => 'lymphatic-system', 'channel' => 'blood', 'message' => 'Fully trained T cells leave the thymus in the blood and settle in the lymph nodes, spleen and tonsils to wait for germs.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'During stress the adrenal glands release cortisol, which tells the thymus to slow down and destroys many young T cells.'],
            ['partner' => 'Testes and ovaries', 'organ' => null, 'channel' => 'hormone', 'message' => 'At puberty, testosterone and oestrogen rise and signal the thymus to begin shrinking and turning into fat.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The thymic veins drain into the left brachiocephalic vein, which carries the new T cells straight back to the heart to be pumped around the body.'],
        ],
        'narration' => 'I am your thymus, a soft gland tucked behind your breastbone, just in front of your '
            .'heart. Right now, as a teenager, I am at my biggest. I run a strict school for white blood cells. '
            .'Young cells arrive from your bone marrow, and I test every one of them: can it spot a germ, and '
            .'will it leave your own body alone? Most fail, and only the best graduate as T cells to guard you '
            .'for decades. The “T” in their name comes from me. As you grow older I will slowly turn into fat, '
            .'but the army I train now will stay with you. Help me do my best work: eat enough protein and get '
            .'a good night’s sleep.',
        'daily_numbers' => [
            ['label' => 'Young T cells that pass the tests', 'value' => 'Only about 2–5 in every 100'],
            ['label' => 'Weight at its largest', 'value' => 'About 30–40 g, around puberty'],
            ['label' => 'By about age 60', 'value' => 'Mostly fat, with small islands still working'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'thymic-involution',
            'name' => 'Thymic involution',
            'category' => 'ageing',
            'visual_preset' => 'atrophy',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'The normal, gradual shrinking of the thymus after puberty, as its working tissue is '
                .'replaced by fat. It is not a disease, but it is one reason older people make fewer new T cells '
                .'and respond less strongly to new infections and vaccines.',
            'causes' => [
                'Rising sex hormones at puberty',
                'Ageing',
                'Speeded up by long-term stress, malnutrition, infection and obesity',
            ],
            'signs' => [
                'No symptoms; it is a normal change',
                'On a scan, an adult thymus looks mostly like fat',
                'In old age, slower responses to new infections and vaccines',
            ],
            'prevention' => [
                'It cannot be stopped, but a balanced diet, exercise and good sleep help keep the immune system strong',
                'Keep vaccines up to date, especially in older age',
            ],
        ],
        [
            'slug' => 'thymoma',
            'name' => 'Thymoma',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'thymus__right-lobe-body',
            'summary' => 'A rare tumour that grows from the cells of the thymus, usually in adults between 40 and '
                .'60. Most grow slowly. Many people with a thymoma also have myasthenia gravis.',
            'causes' => [
                'The exact cause is unknown',
                'It is not caused by lifestyle and cannot be caught from anyone',
            ],
            'signs' => [
                'Often none, and found by chance on a chest X-ray',
                'Cough, chest pain or shortness of breath as it presses on nearby structures',
                'Drooping eyelids, double vision or muscle weakness from myasthenia gravis',
            ],
            'prevention' => [
                'There is no known way to prevent it',
                'See a doctor about muscle weakness that gets worse through the day, or a cough that does not go away',
            ],
        ],
        [
            'slug' => 'thymic-hyperplasia',
            'name' => 'Thymic hyperplasia',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'The thymus becomes larger than expected for a person’s age. It is not cancer. It is '
                .'often linked to autoimmune diseases, and it can also happen as the thymus regrows after a severe '
                .'illness or chemotherapy.',
            'causes' => [
                'Myasthenia gravis',
                'An overactive thyroid gland (Graves’ disease)',
                'Recovery after severe stress, illness or chemotherapy',
            ],
            'signs' => [
                'Usually no symptoms from the enlarged thymus itself',
                'Symptoms of the linked disease, such as muscle weakness or a fast heartbeat',
            ],
            'prevention' => [
                'It cannot be prevented, but the linked diseases can be treated',
                'Follow up with a doctor if a scan shows a larger thymus than expected',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'thymus-school-for-t-cells',
            'title' => 'The Thymus: A School for T Cells',
            'description' => 'Find the lobes of the thymus and the vein behind it, and follow a young white blood cell through its training.',
            'objective' => 'Identify the parts of the thymus and explain how it trains T cells to fight germs without attacking the body.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Every T cell in your body was trained in the thymus. This lesson shows where the gland sits, how its lobes are arranged, and how it decides which cells may graduate.',
                        'outcomes' => [
                            'Find the right and left lobes of the thymus and their upper and lower poles.',
                            'Describe the two tests a young T cell must pass.',
                            'Explain why the thymus shrinks after puberty.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Two lobes',
                    'payload' => [
                        'instruction' => 'Look at the thymus from the front. Find the body of the right lobe and the body of the left lobe, which meet in the midline behind the sternum.',
                        'structures' => ['right-lobe-body', 'left-lobe-body'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Top, bottom and behind',
                    'payload' => [
                        'instruction' => 'Find the upper poles reaching towards the neck and the lower poles resting on the pericardium. Then find the left brachiocephalic vein running across behind the gland.',
                        'structures' => ['right-lobe-upper-pole', 'left-lobe-upper-pole', 'right-lobe-lower-pole', 'left-lobe-lower-pole', 'left-brachiocephalic-vein'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How a T cell is trained',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Arrival from the marrow',
                                'body' => 'Immature cells travel in the blood from the bone marrow and enter the outer cortex of each lobule. There each builds a receptor with a unique shape.',
                            ],
                            [
                                'heading' => 'Test one: can you see?',
                                'body' => 'In the cortex, a young T cell must recognise the body’s own identity markers, the MHC molecules that other cells use to show it what is inside them. A cell that cannot is useless and dies.',
                            ],
                            [
                                'heading' => 'Test two: will you behave?',
                                'body' => 'In the medulla, special cells show the young T cells proteins from all over the body. Any T cell that reacts strongly to them would attack healthy tissue, so it is destroyed. This is how the body learns tolerance.',
                            ],
                            [
                                'heading' => 'Graduation and shrinking',
                                'body' => 'Only about 2–5 in every 100 cells pass. They leave through the thymic veins into the left brachiocephalic vein. After puberty the thymus slowly turns to fat, but the T cells it has already trained survive for many years.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a graduate',
                    'payload' => [
                        'instruction' => 'Select the structures in the order a T cell passes them: training in the body of the right lobe, then leaving through the vein behind the gland.',
                        'structures' => ['right-lobe-body', 'left-brachiocephalic-vein'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What happens in the thymus to a young T cell that reacts strongly against the body’s own proteins?',
                        'reference' => 'thymus-school-for-t-cells.negative-selection',
                    ],
                    'question' => [
                        'explanation' => 'It is destroyed. A T cell that reacts strongly to the body’s own proteins would attack healthy tissue, so the medulla removes it. This protects against autoimmune disease.',
                        'options' => [
                            ['value' => 'released', 'label' => 'It is released early to fight germs'],
                            ['value' => 'destroyed', 'label' => 'It is destroyed', 'correct' => true],
                            ['value' => 'becomes-red-cell', 'label' => 'It turns into a red blood cell'],
                            ['value' => 'stored', 'label' => 'It is stored in the thymus for later'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'In type 1 diabetes, T cells attack the insulin-making cells of the pancreas. Using what you know about the thymus, suggest which step of T-cell training may not have worked properly.',
                        'placeholder' => 'Which test is meant to remove cells that attack the body?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'thymus.spatial.left-brachiocephalic-vein',
            'type' => 'spatial',
            'question' => 'Find the large vein that crosses the upper chest from left to right, directly behind the thymus.',
            'answer' => 'left-brachiocephalic-vein',
            'difficulty' => 2,
            'explanation' => 'The left brachiocephalic vein runs behind the thymus to join the right brachiocephalic vein and form the superior vena cava. The thymic veins drain into it.',
            'metadata' => ['hint' => 'Look behind the gland, not in front of it.'],
        ],
        [
            'key' => 'thymus.spatial.right-lobe-body',
            'type' => 'spatial',
            'question' => 'Find the main part of the right lobe of the thymus.',
            'answer' => 'right-lobe-body',
            'difficulty' => 1,
            'explanation' => 'The body of the right lobe is the bulk of the right half of the gland, made of many lobules with a cortex and a medulla.',
        ],
        [
            'key' => 'thymus.spatial.left-lobe-lower-pole',
            'type' => 'spatial',
            'question' => 'Find the lower end of the left lobe, which rests on the sac around the heart.',
            'answer' => 'left-lobe-lower-pole',
            'difficulty' => 2,
            'explanation' => 'The lower pole of the left lobe lies on the pericardium in front of the heart and usually reaches lower than the right.',
        ],
        [
            'key' => 'thymus.spatial.right-lobe-upper-pole',
            'type' => 'spatial',
            'question' => 'Find the narrow top end of the right lobe, which reaches up towards the neck.',
            'answer' => 'right-lobe-upper-pole',
            'difficulty' => 3,
            'explanation' => 'The upper pole of each lobe tapers upwards behind the upper sternum; in children it can reach the lower neck near the thyroid gland.',
            'metadata' => ['hint' => 'Start at the right lobe and go up.'],
        ],
        [
            'key' => 'thymus.mcq.t-cells',
            'type' => 'mcq',
            'question' => 'Which cells mature in the thymus?',
            'difficulty' => 1,
            'explanation' => 'T lymphocytes (T cells). Immature cells arrive from the bone marrow and are trained in the thymus; the “T” stands for thymus.',
            'options' => [
                ['value' => 'red-cells', 'label' => 'Red blood cells'],
                ['value' => 't-cells', 'label' => 'T lymphocytes', 'correct' => true],
                ['value' => 'platelets', 'label' => 'Platelets'],
                ['value' => 'b-cells', 'label' => 'B lymphocytes'],
            ],
        ],
        [
            'key' => 'thymus.mcq.location',
            'type' => 'mcq',
            'question' => 'Where is the thymus?',
            'difficulty' => 1,
            'explanation' => 'The thymus lies in the upper chest, behind the sternum and in front of the heart and the great vessels.',
            'options' => [
                ['value' => 'neck-front', 'label' => 'In the front of the neck, around the windpipe'],
                ['value' => 'behind-sternum', 'label' => 'In the upper chest, behind the sternum', 'correct' => true],
                ['value' => 'left-abdomen', 'label' => 'In the upper left abdomen, behind the stomach'],
                ['value' => 'above-kidney', 'label' => 'On top of each kidney'],
            ],
        ],
        [
            'key' => 'thymus.mcq.largest',
            'type' => 'mcq',
            'question' => 'At what stage of life does the thymus reach its greatest weight?',
            'difficulty' => 2,
            'explanation' => 'The thymus reaches its greatest weight, about 30–40 g, around puberty. After that, rising sex hormones start its slow replacement by fat.',
            'options' => [
                ['value' => 'before-birth', 'label' => 'Before birth'],
                ['value' => 'puberty', 'label' => 'Around puberty', 'correct' => true],
                ['value' => 'age-40', 'label' => 'Around the age of 40'],
                ['value' => 'old-age', 'label' => 'In old age'],
            ],
        ],
        [
            'key' => 'thymus.mcq.selection',
            'type' => 'mcq',
            'question' => 'What happens to most of the young T cells that enter the thymus?',
            'difficulty' => 3,
            'explanation' => 'About 95–98% fail selection — they either cannot recognise the body’s identity markers or would attack the body — and are destroyed. Only a few graduate.',
            'options' => [
                ['value' => 'all-graduate', 'label' => 'Almost all of them graduate as T cells'],
                ['value' => 'become-b', 'label' => 'They turn into B cells'],
                ['value' => 'most-die', 'label' => 'Most fail the tests and are destroyed', 'correct' => true],
                ['value' => 'return-marrow', 'label' => 'They return to the bone marrow'],
            ],
        ],
        [
            'key' => 'thymus.mcq.scenario-no-thymus',
            'type' => 'mcq',
            'question' => 'A baby born without a thymus keeps getting serious viral and fungal infections, even from germs that rarely harm other children. Which part of the immune system is missing?',
            'difficulty' => 3,
            'explanation' => 'Without a thymus, T cells cannot mature, so the baby has almost no T cells. T cells are essential for fighting viruses and fungi. This happens in DiGeorge syndrome.',
            'options' => [
                ['value' => 'red-cells', 'label' => 'Red blood cells'],
                ['value' => 'platelets', 'label' => 'Platelets'],
                ['value' => 't-cells', 'label' => 'T cells', 'correct' => true],
                ['value' => 'stomach-acid', 'label' => 'Stomach acid'],
            ],
        ],
        [
            'key' => 'thymus.mcq.scenario-involution',
            'type' => 'mcq',
            'question' => 'A 70-year-old has a chest scan for a cough. The report says his thymus is almost entirely fat. What does this most likely mean?',
            'difficulty' => 2,
            'explanation' => 'This is normal thymic involution. After puberty the thymus is slowly replaced by fat, and by old age little working tissue remains. It needs no treatment.',
            'options' => [
                ['value' => 'normal-ageing', 'label' => 'It is a normal change with age', 'correct' => true],
                ['value' => 'tumour', 'label' => 'He has a thymus tumour'],
                ['value' => 'infection', 'label' => 'He has an infection of the thymus'],
                ['value' => 'too-much-food', 'label' => 'He has been eating too much fat'],
            ],
        ],
        [
            'key' => 'thymus.short.t-stands-for',
            'type' => 'short_answer',
            'question' => 'The “T” in “T cell” stands for the name of which organ?',
            'difficulty' => 1,
            'explanation' => 'The thymus, where T cells mature.',
            'metadata' => [
                'rubric' => ['accepted' => ['thymus']],
            ],
        ],
        [
            'key' => 'thymus.short.replaced-by',
            'type' => 'short_answer',
            'question' => 'What tissue gradually replaces the working tissue of the thymus after puberty?',
            'difficulty' => 2,
            'explanation' => 'Fat (adipose tissue). The process is called thymic involution.',
            'metadata' => [
                'rubric' => ['accepted' => ['fat', 'adipose']],
            ],
        ],
    ],

];

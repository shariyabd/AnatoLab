<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Pituitary gland — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder. Structure nodes are the ones A1-MAP-VISCERA wrote
| into public/models/bp3d/organs/pituitary-gland.glb (the lobes are depth
| slabs of one BodyParts3D element; the brain landmarks are real elements).
*/

return [

    'organ' => [
        'name' => 'Pituitary gland',
        'scientific_name' => 'Hypophysis',
        'system' => 'endocrine',
        'tagline' => 'The master gland beneath the brain',
        'description' => 'A pea-sized gland that hangs from the underside of the brain on a thin stalk and rests '
            .'in a bony hollow of the skull. Guided by the hypothalamus just above it, it releases hormones that '
            .'control growth, the thyroid, the adrenal glands, the ovaries and testes, breast milk and the body’s '
            .'water balance.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Base of the brain, behind the eyes, in the sella turcica of the sphenoid bone'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About the size of a pea — roughly 1 centimetre across and 0.5 grams'],
            ['icon' => 'layers', 'label' => 'Parts', 'value' => 'Anterior lobe, posterior lobe and the stalk joining them to the hypothalamus'],
            ['icon' => 'droplet', 'label' => 'Hormones', 'value' => 'At least eight, including growth hormone, TSH, ACTH, FSH, LH, prolactin, ADH and oxytocin'],
            ['icon' => 'brain', 'label' => 'Controlled by', 'value' => 'The hypothalamus, through blood vessels and nerve fibres in the stalk'],
            ['icon' => 'eye', 'label' => 'Close neighbour', 'value' => 'The optic chiasm, where the nerves from the two eyes cross, lies just above it'],
        ],
        'did_you_know' => 'The posterior lobe does not actually make its own hormones. ADH and oxytocin are made '
            .'by nerve cells in the hypothalamus, travel down their long fibres through the stalk and wait in the '
            .'posterior lobe until a nerve signal releases them.',
        'medical_importance' => 'Because the optic chiasm lies just above the pituitary, a tumour growing upwards '
            .'presses on the crossing nerve fibres and typically removes the outer half of vision in both eyes. '
            .'Most pituitary tumours are benign adenomas, but by making too much or too little of a hormone they '
            .'can cause very tall or very short stature, infertility, or problems with the thyroid and adrenal '
            .'glands. Too little ADH causes diabetes insipidus: large amounts of dilute urine and constant thirst.',
    ],

    'structures' => [
        [
            'slug' => 'anterior-lobe',
            'name' => 'Anterior lobe (adenohypophysis)',
            'taTerm' => 'Adenohypophysis',
            'node' => 'pituitary-gland__anterior-lobe',
            'description' => 'The larger front part of the pituitary, about three-quarters of the gland, made of hormone-producing gland cells.',
            'function' => 'Releases growth hormone, TSH, ACTH, FSH, LH and prolactin when releasing hormones from '
                .'the hypothalamus arrive through tiny portal blood vessels in the stalk.',
            'location' => 'Front of the pituitary, resting in the sella turcica, just behind the sphenoid sinus.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'pars-intermedia',
            'name' => 'Pars intermedia',
            'taTerm' => 'Pars intermedia',
            'node' => 'pituitary-gland__pars-intermedia',
            'description' => 'A thin strip of tissue between the anterior and posterior lobes, often containing tiny fluid-filled cysts.',
            'function' => 'In humans it is small and makes little hormone. In many animals it makes '
                .'melanocyte-stimulating hormone, which darkens the skin — how a frog changes colour.',
            'location' => 'Sandwiched between the anterior and posterior lobes.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'posterior-lobe',
            'name' => 'Posterior lobe (neurohypophysis)',
            'taTerm' => 'Neurohypophysis',
            'node' => 'pituitary-gland__posterior-lobe',
            'description' => 'The smaller back part of the gland, made of nerve fibres from the hypothalamus rather than gland cells.',
            'function' => 'Stores and releases ADH, which tells the kidneys to save water, and oxytocin, which '
                .'makes the womb contract during birth and lets breast milk flow.',
            'location' => 'Back of the pituitary, directly continuous with the stalk above it.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'infundibulum',
            'name' => 'Infundibulum (pituitary stalk)',
            'taTerm' => 'Infundibulum',
            'node' => 'pituitary-gland__infundibulum',
            'description' => 'The thin stalk that hangs the pituitary from the base of the hypothalamus.',
            'function' => 'Carries the nerve fibres that feed the posterior lobe and the portal blood vessels that '
                .'bring releasing hormones to the anterior lobe.',
            'location' => 'Between the hypothalamus and the pituitary, just behind the optic chiasm.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'hypothalamus',
            'name' => 'Hypothalamus',
            'taTerm' => 'Hypothalamus',
            'node' => 'pituitary-gland__hypothalamus',
            'description' => 'A small region at the base of the brain, about the size of an almond, below the thalamus.',
            'function' => 'The link between the nervous system and the hormone system. It controls body '
                .'temperature, hunger, thirst and the body clock, and sends releasing hormones and nerve signals to the pituitary.',
            'location' => 'Forms the floor and lower walls of the third ventricle, directly above the pituitary stalk.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'optic-chiasm',
            'name' => 'Optic chiasm',
            'taTerm' => 'Chiasma opticum',
            'node' => 'pituitary-gland__optic-chiasm',
            'description' => 'The X-shaped crossing where the two optic nerves meet.',
            'function' => 'Fibres from the inner half of each retina cross here to the other side, so each half of '
                .'the brain sees the opposite half of the world.',
            'location' => 'Just above and in front of the pituitary stalk, on the underside of the brain.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'mammillary-bodies',
            'name' => 'Mammillary bodies',
            'taTerm' => 'Corpora mammillaria',
            'node' => 'pituitary-gland__mammillary-bodies',
            'description' => 'A pair of small, round bumps on the underside of the brain.',
            'function' => 'Part of the brain’s memory circuit, relaying signals between the hippocampus and the '
                .'thalamus. They are damaged by severe lack of vitamin B1 (thiamine).',
            'location' => 'Behind the pituitary stalk, on the underside of the hypothalamus.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The pituitary is the relay between the brain and most of the other hormone glands. Its '
            .'boss is the hypothalamus, just above it. Nerve cells in the hypothalamus release tiny amounts of '
            .'releasing hormones into a special set of blood vessels, the portal system, which run down the stalk '
            .'straight to the anterior lobe. There, each releasing hormone switches on one type of cell. Growth '
            .'hormone makes bones and muscles grow, especially at night during deep sleep. TSH tells the thyroid '
            .'to work, ACTH tells the adrenal cortex to make cortisol, FSH and LH control the ovaries and testes, '
            .'and prolactin makes breast milk after a baby is born. The posterior lobe works differently: it is an '
            .'extension of the brain itself. ADH and oxytocin made in the hypothalamus travel down nerve fibres '
            .'and are released from here when a nerve signal arrives. Every one of these loops uses negative '
            .'feedback: as hormone levels in the blood rise, the hypothalamus and pituitary ease off.',
        'needs' => [
            ['icon' => 'moon', 'title' => 'Deep sleep', 'detail' => 'Most growth hormone is released in pulses during deep sleep, so teenagers who sleep 8–10 hours give it the best chance to work.'],
            ['icon' => 'heart', 'title' => 'Good nutrition', 'detail' => 'Enough protein, energy, iron, zinc and iodine lets the body respond to pituitary signals; poor nutrition stunts growth even when growth hormone is present.'],
            ['icon' => 'activity', 'title' => 'Vigorous exercise', 'detail' => 'Hard exercise is one of the strongest natural triggers for growth hormone release.'],
            ['icon' => 'shield', 'title' => 'Protecting the head', 'detail' => 'Helmets on bicycles and motorbikes and seat belts in cars prevent head injuries that can tear the pituitary stalk.'],
            ['icon' => 'stethoscope', 'title' => 'Check-ups for growth and vision', 'detail' => 'Regular height checks and prompt eye tests catch growth problems and pressure on the optic chiasm early.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Head injury', 'detail' => 'A hard blow to the head can tear the stalk or its blood vessels and cut the hormone signals.'],
            ['icon' => 'hourglass', 'title' => 'Too little sleep', 'detail' => 'Short or broken sleep reduces growth hormone pulses and upsets the daily cortisol rhythm.'],
            ['icon' => 'zap', 'title' => 'Misused hormones and steroids', 'detail' => 'Steroid tablets and the anabolic steroids some people use for muscle building switch off the pituitary’s own signals through feedback.'],
            ['icon' => 'weight', 'title' => 'Severe undernutrition', 'detail' => 'Very low body weight makes the hypothalamus and pituitary shut down growth and reproductive hormones — periods can stop.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'Alcohol blocks the release of ADH, which is why drinking makes the kidneys lose extra water and leaves the body dehydrated.'],
        ],
        'communication' => [
            ['partner' => 'Brain (hypothalamus)', 'organ' => 'brain', 'channel' => 'hormone', 'message' => 'The hypothalamus sends releasing hormones down the tiny portal vessels in my stalk. TRH, for example, tells my anterior lobe to release TSH.'],
            ['partner' => 'Thyroid gland', 'organ' => 'thyroid-gland', 'channel' => 'hormone', 'message' => 'I send TSH to the thyroid. When thyroid hormone in the blood rises, I send less.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'I send ACTH to the adrenal cortex to release cortisol — most strongly in the early morning.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'When the blood becomes too concentrated, I release ADH, which tells the kidneys to return more water to the blood and make less, darker urine.'],
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'hormone', 'message' => 'From puberty, my FSH and LH tell the ovaries to ripen an egg each month, make oestrogen and release the egg at ovulation.'],
            ['partner' => 'Testes', 'organ' => 'testes', 'channel' => 'hormone', 'message' => 'From puberty, my LH tells the testes to make testosterone and my FSH helps them make sperm.'],
        ],
        'narration' => 'I am your pituitary gland, no bigger than a pea, hanging on a thin stalk just beneath your '
            .'brain and right behind your eyes. People call me the master gland, but I take my orders from the '
            .'hypothalamus above me. When it signals, I send hormones through your blood to the thyroid, the '
            .'adrenal glands and the ovaries or testes, and they respond. I release growth hormone to build your '
            .'bones and muscles, mostly while you are deeply asleep, and ADH to tell your kidneys to save water. '
            .'Through your teenage years I am busier than ever, steering your growth and puberty. My tip: give me '
            .'eight to ten hours of sleep each night, because that is when I help you grow.',
        'daily_numbers' => [
            ['label' => 'Biggest growth hormone pulse', 'value' => 'In the first hours of deep sleep'],
            ['label' => 'Water saved with ADH’s help', 'value' => 'About 180 litres filtered by the kidneys, only 1–2 litres leave as urine'],
            ['label' => 'ACTH and cortisol peak', 'value' => 'Early morning, around waking'],
            ['label' => 'Different hormones released', 'value' => 'At least 8'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'pituitary-adenoma',
            'name' => 'Pituitary adenoma',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'pituitary-gland__anterior-lobe',
            'summary' => 'A benign growth of the anterior lobe. A large one can press upwards on the optic chiasm '
                .'and take away side vision, and some adenomas release too much of one hormone.',
            'causes' => [
                'Usually no known cause',
                'Rarely, an inherited gene change that runs in families',
            ],
            'signs' => [
                'Losing the outer, side vision in both eyes',
                'Headaches',
                'Periods stopping, or breast milk without pregnancy, from too much prolactin',
                'Hands, feet and jaw growing larger in adults, from too much growth hormone',
            ],
            'prevention' => [
                'Adenomas cannot be prevented',
                'See an eye doctor promptly about narrowing side vision',
                'Most are treatable with medicines or with surgery through the nose',
            ],
        ],
        [
            'slug' => 'growth-hormone-deficiency',
            'name' => 'Growth hormone deficiency',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.45,
            'target_structure' => 'pituitary-gland__anterior-lobe',
            'summary' => 'The anterior lobe makes too little growth hormone, so a child grows much more slowly than '
                .'others of the same age, although the body’s proportions stay normal.',
            'causes' => [
                'A problem with how the pituitary formed before birth',
                'A tumour near the pituitary, or its treatment',
                'A head injury or a brain infection',
            ],
            'signs' => [
                'Growing less than about 4 centimetres a year during childhood',
                'Being much shorter than classmates',
                'Puberty starting late',
            ],
            'prevention' => [
                'Record height regularly at school or clinic check-ups',
                'See a doctor early about slow growth — growth hormone treatment works best when started young',
                'Wear a helmet and a seat belt to prevent head injuries',
            ],
        ],
        [
            'slug' => 'diabetes-insipidus',
            'name' => 'Diabetes insipidus',
            'category' => 'disease',
            'visual_preset' => 'thinning',
            'intensity' => 0.5,
            'target_structure' => 'pituitary-gland__infundibulum',
            'summary' => 'Too little ADH reaches the kidneys, so they cannot save water. The person passes large '
                .'amounts of very dilute urine and is constantly thirsty. Despite its name, it has nothing to do with '
                .'blood sugar.',
            'causes' => [
                'A head injury or brain surgery that damages the stalk or posterior lobe',
                'Tumours or infections near the hypothalamus',
                'Sometimes no cause is found',
            ],
            'signs' => [
                'Passing large amounts of pale urine, often more than 3 litres a day',
                'Intense thirst, especially for cold water',
                'Waking at night to pass urine',
                'Dehydration when water is not available',
            ],
            'prevention' => [
                'Protect the head with helmets and seat belts',
                'See a doctor if heavy urination and thirst appear suddenly — simple blood and urine tests tell it apart from sugar diabetes',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'pituitary-gland-master-gland',
            'title' => 'The Pituitary: The Master Gland and Its Boss',
            'description' => 'Find the pituitary, its stalk and the brain structures around it, and follow how the hypothalamus uses it to command the other glands.',
            'objective' => 'Identify the lobes of the pituitary and its neighbours, and explain how the hypothalamus controls each lobe.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'A gland the size of a pea controls your growth, your thyroid, your stress hormones and puberty. But even the “master gland” has a boss.',
                        'outcomes' => [
                            'Find the anterior lobe, pars intermedia, posterior lobe and stalk.',
                            'Locate the hypothalamus, optic chiasm and mammillary bodies around it.',
                            'Explain the two different ways the hypothalamus controls the two lobes.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The gland itself',
                    'payload' => [
                        'instruction' => 'Rotate the model to look from the side. Find the large anterior lobe at the front, the thin pars intermedia, and the posterior lobe at the back.',
                        'structures' => ['anterior-lobe', 'pars-intermedia', 'posterior-lobe'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The stalk and the brain above',
                    'payload' => [
                        'instruction' => 'Follow the infundibulum up to the hypothalamus. In front of the stalk find the X-shaped optic chiasm; behind it, the two round mammillary bodies.',
                        'structures' => ['infundibulum', 'hypothalamus', 'optic-chiasm', 'mammillary-bodies'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Two lobes, two control systems',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Anterior lobe: controlled through blood',
                                'body' => 'The hypothalamus releases tiny amounts of releasing hormones into portal blood vessels in the stalk. They travel only a centimetre to the anterior lobe, which answers with growth hormone, TSH, ACTH, FSH, LH or prolactin.',
                            ],
                            [
                                'heading' => 'Posterior lobe: controlled through nerves',
                                'body' => 'Nerve cells in the hypothalamus make ADH and oxytocin and send them down their fibres through the stalk. The posterior lobe stores them and releases them when a nerve signal arrives.',
                            ],
                            [
                                'heading' => 'Feedback keeps order',
                                'body' => 'When the thyroid, adrenal cortex or gonads make enough hormone, their hormones tell the hypothalamus and pituitary to slow down. This is negative feedback.',
                            ],
                            [
                                'heading' => 'A crowded neighbourhood',
                                'body' => 'The optic chiasm sits just above the pituitary. A tumour pushing upwards presses on the crossing fibres and takes away the outer half of vision in both eyes.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'From brain to gland',
                    'payload' => [
                        'instruction' => 'Select the structures in the order a releasing hormone travels: where it is made, the path it takes and the lobe it switches on.',
                        'structures' => ['hypothalamus', 'infundibulum', 'anterior-lobe'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Where are ADH and oxytocin actually made?',
                        'reference' => 'pituitary-gland-master-gland.posterior-hormones',
                    ],
                    'question' => [
                        'explanation' => 'They are made by nerve cells in the hypothalamus. They travel down the nerve fibres of the stalk and are only stored and released by the posterior lobe.',
                        'options' => [
                            ['value' => 'anterior-lobe', 'label' => 'In the anterior lobe'],
                            ['value' => 'hypothalamus', 'label' => 'In nerve cells of the hypothalamus', 'correct' => true],
                            ['value' => 'kidneys', 'label' => 'In the kidneys'],
                            ['value' => 'optic-chiasm', 'label' => 'In the optic chiasm'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'The pituitary is often called the master gland. Using what you have learned, argue whether the hypothalamus deserves that title more.',
                        'placeholder' => 'Who gives the orders, and how do they reach each lobe?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'pituitary-gland.spatial.anterior-lobe',
            'type' => 'spatial',
            'question' => 'Find the larger front part of the pituitary that releases growth hormone, TSH and ACTH.',
            'answer' => 'anterior-lobe',
            'difficulty' => 1,
            'explanation' => 'The anterior lobe (adenohypophysis) makes up about three-quarters of the gland and is made of hormone-producing gland cells.',
        ],
        [
            'key' => 'pituitary-gland.spatial.posterior-lobe',
            'type' => 'spatial',
            'question' => 'Find the back part of the pituitary that stores ADH and oxytocin.',
            'answer' => 'posterior-lobe',
            'difficulty' => 2,
            'explanation' => 'The posterior lobe (neurohypophysis) is made of nerve fibres from the hypothalamus. It stores and releases ADH and oxytocin.',
        ],
        [
            'key' => 'pituitary-gland.spatial.optic-chiasm',
            'type' => 'spatial',
            'question' => 'Find the X-shaped crossing of the optic nerves that lies just above the pituitary.',
            'answer' => 'optic-chiasm',
            'difficulty' => 2,
            'explanation' => 'The optic chiasm sits just in front of and above the stalk. A pituitary tumour growing upwards presses on it and affects vision.',
            'metadata' => ['hint' => 'Look in front of the stalk.'],
        ],
        [
            'key' => 'pituitary-gland.spatial.mammillary-bodies',
            'type' => 'spatial',
            'question' => 'Find the pair of small round bumps behind the pituitary stalk that belong to the brain’s memory circuit.',
            'answer' => 'mammillary-bodies',
            'difficulty' => 3,
            'explanation' => 'The mammillary bodies lie on the underside of the hypothalamus, behind the stalk, and relay memory signals to the thalamus.',
        ],
        [
            'key' => 'pituitary-gland.mcq.controller',
            'type' => 'mcq',
            'question' => 'Which part of the brain directly controls the pituitary gland?',
            'difficulty' => 1,
            'explanation' => 'The hypothalamus, which sits directly above the pituitary and is joined to it by the stalk.',
            'options' => [
                ['value' => 'cerebellum', 'label' => 'The cerebellum'],
                ['value' => 'hypothalamus', 'label' => 'The hypothalamus', 'correct' => true],
                ['value' => 'medulla-oblongata', 'label' => 'The medulla oblongata'],
                ['value' => 'pineal', 'label' => 'The pineal gland'],
            ],
        ],
        [
            'key' => 'pituitary-gland.mcq.adh',
            'type' => 'mcq',
            'question' => 'ADH released from the posterior lobe acts on the kidneys to do what?',
            'difficulty' => 2,
            'explanation' => 'ADH makes the collecting ducts of the kidneys return more water to the blood, so less, more concentrated urine is made.',
            'options' => [
                ['value' => 'save-water', 'label' => 'Return more water to the blood', 'correct' => true],
                ['value' => 'more-salt', 'label' => 'Remove more salt from the blood'],
                ['value' => 'more-urine', 'label' => 'Make more dilute urine'],
                ['value' => 'more-filtering', 'label' => 'Filter more blood each minute'],
            ],
        ],
        [
            'key' => 'pituitary-gland.mcq.growth-sleep',
            'type' => 'mcq',
            'question' => 'When is most growth hormone released?',
            'difficulty' => 1,
            'explanation' => 'In pulses during deep sleep, especially in the first part of the night. That is one reason teenagers need plenty of sleep.',
            'options' => [
                ['value' => 'after-meals', 'label' => 'Just after meals'],
                ['value' => 'exams', 'label' => 'During exams'],
                ['value' => 'deep-sleep', 'label' => 'During deep sleep at night', 'correct' => true],
                ['value' => 'babies-only', 'label' => 'Only in babies'],
            ],
        ],
        [
            'key' => 'pituitary-gland.mcq.oxytocin',
            'type' => 'mcq',
            'question' => 'Which hormone released from the posterior lobe makes the womb contract during birth and lets breast milk flow?',
            'difficulty' => 3,
            'explanation' => 'Oxytocin. Prolactin, from the anterior lobe, makes the milk; oxytocin makes it flow.',
            'options' => [
                ['value' => 'prolactin', 'label' => 'Prolactin'],
                ['value' => 'fsh', 'label' => 'FSH'],
                ['value' => 'acth', 'label' => 'ACTH'],
                ['value' => 'oxytocin', 'label' => 'Oxytocin', 'correct' => true],
            ],
        ],
        [
            'key' => 'pituitary-gland.mcq.scenario-vision',
            'type' => 'mcq',
            'question' => 'A 40-year-old man keeps bumping into door frames. An eye test shows he has lost the outer half of the vision in both eyes, and a scan finds a tumour. Where is it most likely to be?',
            'difficulty' => 3,
            'explanation' => 'Loss of the outer half of vision in both eyes means the crossing fibres in the optic chiasm are being pressed. A pituitary tumour growing upwards is the classic cause.',
            'options' => [
                ['value' => 'pituitary', 'label' => 'Growing upwards from the pituitary and pressing on the optic chiasm', 'correct' => true],
                ['value' => 'one-retina', 'label' => 'In the retina of one eye'],
                ['value' => 'thyroid', 'label' => 'In the thyroid gland'],
                ['value' => 'adrenal', 'label' => 'In the adrenal medulla'],
            ],
        ],
        [
            'key' => 'pituitary-gland.mcq.scenario-thirst',
            'type' => 'mcq',
            'question' => 'After a road accident with a head injury, a teenager passes huge amounts of pale urine and is always thirsty, but his blood sugar is normal. Which hormone is most likely missing?',
            'difficulty' => 2,
            'explanation' => 'ADH. The injury has probably damaged the stalk or posterior lobe, so the kidneys cannot save water — diabetes insipidus.',
            'options' => [
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'adh', 'label' => 'ADH (antidiuretic hormone)', 'correct' => true],
                ['value' => 'growth-hormone', 'label' => 'Growth hormone'],
                ['value' => 'melatonin', 'label' => 'Melatonin'],
            ],
        ],
        [
            'key' => 'pituitary-gland.short.hypothalamus',
            'type' => 'short_answer',
            'question' => 'The pituitary is called the master gland, yet it takes orders from another part of the brain. Name it.',
            'difficulty' => 1,
            'explanation' => 'The hypothalamus, which controls the anterior lobe through portal blood vessels and the posterior lobe through nerve fibres.',
            'metadata' => [
                'rubric' => ['accepted' => ['hypothalamus', 'hypothalamic']],
            ],
        ],
        [
            'key' => 'pituitary-gland.short.growth-hormone',
            'type' => 'short_answer',
            'question' => 'Name the pituitary hormone that makes bones and muscles grow during childhood and the teenage years.',
            'difficulty' => 2,
            'explanation' => 'Growth hormone (somatotropin), from the anterior lobe.',
            'metadata' => [
                'rubric' => ['accepted' => ['growth hormone', 'somatotropin', 'somatotrophin']],
                'hint' => 'Its name says what it does.',
            ],
        ],
    ],

];

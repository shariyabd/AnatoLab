<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Ovaries — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/ovaries.glb.
| The model is procedural and illustrative (register PRC-02); the description says so.
*/

return [

    'organ' => [
        'name' => 'Ovaries',
        'scientific_name' => 'Ovaria',
        'system' => 'reproductive',
        'tagline' => 'The body’s egg store and hormone makers',
        'description' => 'A pair of almond-shaped glands, one on each side of the uterus. They hold all the '
            .'egg cells a person will ever have, release one about once a month from puberty to menopause, '
            .'and make the hormones oestrogen and progesterone that drive puberty and the menstrual cycle. '
            .'The 3D model is an illustrative reconstruction built from standard adult measurements, not a '
            .'scan of a real body.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'On each side wall of the pelvis, close to the open end of a uterine tube'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 3–5 cm long, 2 cm wide and 1 cm thick — like a large almond'],
            ['icon' => 'dna', 'label' => 'Eggs at birth', 'value' => 'About 1–2 million immature eggs, all formed before birth'],
            ['icon' => 'calendar', 'label' => 'Ovulation', 'value' => 'Usually one egg a cycle, about 14 days before the next period'],
            ['icon' => 'heart-pulse', 'label' => 'Hormones', 'value' => 'Oestrogen, progesterone and small amounts of testosterone'],
        ],
        'did_you_know' => 'Every egg cell in the ovaries was already formed before birth. Of the million '
            .'or more a baby girl is born with, only about 400–500 will ever be released; the rest simply '
            .'fade away over the years, which is why fertility slowly falls with age.',
        'medical_importance' => 'Polycystic ovary syndrome (PCOS) affects roughly one in ten women and is a '
            .'common cause of irregular periods, acne and difficulty becoming pregnant. Sudden, severe pain '
            .'on one side of the lower abdomen can mean ovarian torsion, an emergency in which the ovary '
            .'twists on its blood supply. Ovarian cancer is uncommon in young people but is often found '
            .'late, because its early signs are vague.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'right-ovary',
            'name' => 'Right ovary',
            'taTerm' => 'Ovarium dextrum',
            'node' => 'ovaries__right-ovary',
            'description' => 'The ovary on the right side: a firm, almond-shaped gland with a slightly bumpy surface after puberty.',
            'function' => 'Stores immature eggs inside follicles, ripens and releases an egg in some cycles, '
                .'and makes oestrogen and progesterone.',
            'location' => 'In the ovarian fossa, a shallow hollow on the right side wall of the pelvis, below the right uterine tube.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-ovarian-ligament',
            'name' => 'Right ovarian ligament',
            'taTerm' => 'Ligamentum ovarii proprium',
            'node' => 'ovaries__right-ovarian-ligament',
            'description' => 'A short, rounded cord of fibrous tissue and smooth muscle.',
            'function' => 'Anchors the lower end of the right ovary to the uterus so it stays close to the tube.',
            'location' => 'Runs from the lower pole of the right ovary to the side of the uterus, just below where the right tube enters.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-suspensory-ligament',
            'name' => 'Right suspensory ligament (carries the ovarian vessels)',
            'taTerm' => 'Ligamentum suspensorium ovarii',
            'node' => 'ovaries__right-suspensory-ligament',
            'description' => 'A fold of peritoneum that hangs the right ovary from the side wall of the pelvis.',
            'function' => 'Carries the right ovarian artery, vein, lymph vessels and nerves to the ovary. The '
                .'ovarian artery comes straight from the abdominal aorta.',
            'location' => 'Runs from the upper pole of the right ovary up and outwards to the right pelvic wall.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-ovary',
            'name' => 'Left ovary',
            'taTerm' => 'Ovarium sinistrum',
            'node' => 'ovaries__left-ovary',
            'description' => 'The ovary on the left side, the same shape and size as the right one.',
            'function' => 'Stores and ripens eggs and makes oestrogen and progesterone. The two ovaries do not '
                .'strictly take turns; either one may release the egg in a given cycle.',
            'location' => 'In the ovarian fossa on the left side wall of the pelvis, below the left uterine tube.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-ovarian-ligament',
            'name' => 'Left ovarian ligament',
            'taTerm' => 'Ligamentum ovarii proprium',
            'node' => 'ovaries__left-ovarian-ligament',
            'description' => 'A short, rounded cord of fibrous tissue and smooth muscle on the left side.',
            'function' => 'Anchors the lower end of the left ovary to the uterus.',
            'location' => 'Runs from the lower pole of the left ovary to the side of the uterus, just below where the left tube enters.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-suspensory-ligament',
            'name' => 'Left suspensory ligament (carries the ovarian vessels)',
            'taTerm' => 'Ligamentum suspensorium ovarii',
            'node' => 'ovaries__left-suspensory-ligament',
            'description' => 'A fold of peritoneum that hangs the left ovary from the side wall of the pelvis.',
            'function' => 'Carries the left ovarian artery, vein, lymph vessels and nerves. The left ovarian '
                .'vein drains into the left renal vein.',
            'location' => 'Runs from the upper pole of the left ovary up and outwards to the left pelvic wall.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'ovarian-follicles',
            'name' => 'Ovarian follicles',
            'taTerm' => 'Folliculi ovarici',
            'node' => 'ovaries__ovarian-follicles',
            'description' => 'Tiny fluid-filled sacs in the outer layer of the ovary, each holding one immature egg.',
            'function' => 'Each cycle a group of follicles starts to grow under FSH; usually one becomes a mature '
                .'follicle about 2 cm wide that makes oestrogen and bursts at ovulation to release its egg.',
            'location' => 'In the cortex, the outer layer of each ovary, some bulging from the surface.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'corpus-luteum',
            'name' => 'Corpus luteum (right ovary)',
            'taTerm' => 'Corpus luteum',
            'node' => 'ovaries__corpus-luteum',
            'description' => 'A yellowish body that forms from the empty follicle after it has released its egg; shown here on the right ovary.',
            'function' => 'Makes progesterone and some oestrogen for about 10–14 days to keep the uterine lining '
                .'ready. If pregnancy begins it keeps working; if not, it shrinks into a small white scar.',
            'location' => 'On the surface of whichever ovary ovulated that cycle.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'Each ovary is a store of immature eggs, each wrapped in its own follicle. From '
            .'puberty, the pituitary gland sends FSH through the blood and a small group of follicles begins '
            .'to grow. As they grow they make oestrogen, which builds the lining of the uterus and gives the '
            .'body its adult shape. Usually only one follicle wins the race. When oestrogen is high enough, '
            .'the pituitary answers with a sudden surge of LH, and about a day later the ripe follicle '
            .'bursts and releases its egg — this is ovulation. The fimbriae of the nearby uterine tube sweep '
            .'the egg inside. The empty follicle turns into the corpus luteum, which makes progesterone to '
            .'keep the uterine lining ready. If no pregnancy starts, it fades after about two weeks, hormone '
            .'levels drop, a period begins and a new cycle starts. Around the age of 50 the store of '
            .'follicles runs low and menopause begins.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'A balanced diet and healthy weight', 'detail' => 'Both very low and very high body fat upset the hormone signals that time ovulation.'],
            ['icon' => 'activity', 'title' => 'Regular physical activity', 'detail' => 'Helps the body use insulin well, which keeps ovarian hormones in balance and helps prevent PCOS symptoms.'],
            ['icon' => 'moon', 'title' => 'Enough sleep', 'detail' => 'The brain releases the hormones that control the ovaries in daily rhythms, which regular sleep supports.'],
            ['icon' => 'calendar', 'title' => 'Tracking periods', 'detail' => 'A cycle record shows early if ovulation has become irregular or stopped.'],
            ['icon' => 'stethoscope', 'title' => 'Check-ups when something changes', 'detail' => 'Periods that stop for months, very irregular cycles or one-sided pelvic pain deserve a doctor’s visit.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Chemicals in smoke destroy egg follicles, so smokers tend to reach menopause earlier.'],
            ['icon' => 'weight', 'title' => 'Obesity and insulin resistance', 'detail' => 'Extra insulin makes the ovaries produce more testosterone, which blocks ovulation and worsens PCOS.'],
            ['icon' => 'alert', 'title' => 'Crash dieting and over-training', 'detail' => 'When energy is too low the brain switches off the signals to the ovaries and periods stop.'],
            ['icon' => 'dna', 'title' => 'Untreated pelvic infections', 'detail' => 'Infections such as chlamydia can spread up the tubes and inflame the ovaries.'],
        ],
        'communication' => [
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'The pituitary sends FSH through the blood telling me to ripen a group of follicles, then a surge of LH telling me to release an egg.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'hormone', 'message' => 'My oestrogen and progesterone travel back to the hypothalamus in the brain, which adjusts how strongly the pituitary signals me.'],
            ['partner' => 'Uterus', 'organ' => 'uterus', 'channel' => 'hormone', 'message' => 'I send oestrogen telling the uterus to build its lining, then progesterone telling it to keep the lining ready.'],
            ['partner' => 'Uterine tubes', 'organ' => 'uterine-tubes', 'channel' => 'mechanical', 'message' => 'At ovulation the fimbriae of the uterine tube sweep across my surface and catch the egg I release.'],
            ['partner' => 'Bones', 'organ' => null, 'channel' => 'hormone', 'message' => 'My oestrogen tells bones to hold on to calcium; after menopause, when it falls, bones thin more quickly.'],
        ],
        'narration' => 'I am one of your ovaries, and my twin sits on the other side of your pelvis. We are '
            .'each about the size of an almond, yet we hold every egg cell you will ever have — they were all '
            .'made before you were born. From puberty, your brain whispers hormones to us, and each month a '
            .'few of my follicles begin to grow. Usually just one ripens and releases its egg. I also make '
            .'oestrogen and progesterone, the hormones that shaped your body at puberty and steer your '
            .'menstrual cycle. Keep active, eat well, do not smoke, and see a doctor if your periods stop '
            .'for months.',
        'daily_numbers' => [
            ['label' => 'Eggs at birth', 'value' => 'About 1–2 million'],
            ['label' => 'Eggs left at puberty', 'value' => 'About 300,000–400,000'],
            ['label' => 'Eggs released in a lifetime', 'value' => 'About 400–500'],
            ['label' => 'An egg can be fertilised for', 'value' => 'About 12–24 hours after ovulation'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'polycystic-ovary-syndrome',
            'name' => 'Polycystic ovary syndrome (PCOS)',
            'category' => 'disease',
            'visual_preset' => 'cysts',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'A common hormone condition in which many small follicles start to grow but none '
                .'ripens fully, so ovulation is irregular or stops. The ovaries often show a ring of small '
                .'fluid-filled follicles and make extra testosterone.',
            'causes' => [
                'A mix of genes and hormones; it often runs in families',
                'Insulin resistance, which raises insulin and pushes the ovaries to make more testosterone',
                'Weight gain, which makes the symptoms worse but is not the only cause',
            ],
            'signs' => [
                'Irregular or missing periods',
                'Acne and extra hair on the face or body',
                'Weight gain that is hard to lose',
                'Difficulty becoming pregnant later in life',
            ],
            'prevention' => [
                'Stay active and eat a balanced diet low in sugary drinks and refined snacks',
                'Keep a record of periods and show it to a doctor if they are very irregular',
                'Early treatment controls symptoms and protects long-term health',
            ],
        ],
        [
            'slug' => 'ovarian-torsion',
            'name' => 'Ovarian torsion',
            'category' => 'injury',
            'visual_preset' => 'swelling',
            'intensity' => 0.7,
            'target_structure' => 'ovaries__right-ovary',
            'summary' => 'The ovary twists around its supporting ligaments, cutting off its own blood supply. It '
                .'swells and can die within hours, so it is a surgical emergency. It is more common on the '
                .'right and often happens when a cyst makes the ovary heavier.',
            'causes' => [
                'An ovarian cyst or enlarged ovary that makes it easier to twist',
                'Sudden movement or exercise, although it can happen at rest',
            ],
            'signs' => [
                'Sudden, severe pain on one side of the lower abdomen',
                'Nausea and vomiting',
                'Pain that comes in waves as the ovary twists and untwists',
            ],
            'prevention' => [
                'It cannot always be prevented',
                'Go to hospital at once for sudden severe one-sided pelvic pain — fast surgery can save the ovary',
                'Follow a doctor’s advice about any known ovarian cyst',
            ],
        ],
        [
            'slug' => 'ovarian-cancer',
            'name' => 'Ovarian cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'ovaries__left-ovary',
            'summary' => 'A malignant growth arising in the ovary or the end of the uterine tube. It is rare in '
                .'young people and most common after menopause, and it is often found late because early '
                .'signs are vague.',
            'causes' => [
                'Increasing age, especially after 50',
                'A family history of ovarian or breast cancer, including inherited BRCA gene changes',
                'Never having been pregnant',
            ],
            'signs' => [
                'Persistent bloating or a swollen abdomen',
                'Feeling full quickly or losing appetite',
                'Pelvic or abdominal pain',
                'Needing to pass urine more often',
            ],
            'prevention' => [
                'See a doctor about bloating or pelvic pain that lasts most days for three weeks or more',
                'Tell your doctor about any strong family history of ovarian or breast cancer',
                'Do not smoke and keep a healthy weight',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'ovaries-eggs-and-hormones',
            'title' => 'The Ovaries: Eggs, Ovulation and Hormones',
            'description' => 'Find the ovaries and their ligaments, and follow one follicle from a resting egg to ovulation and the corpus luteum.',
            'objective' => 'Identify the parts of the ovary and explain how FSH, LH, oestrogen and progesterone control ovulation.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The ovaries are small, but they run the monthly cycle. In this lesson you follow a single egg from its resting place in a follicle to the moment it is released, and see the hormones that time each step.',
                        'outcomes' => [
                            'Find both ovaries, their ligaments, the follicles and the corpus luteum.',
                            'Describe the stages from a resting follicle to ovulation.',
                            'Explain how the pituitary and the ovaries signal each other.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the ovaries',
                    'payload' => [
                        'instruction' => 'Find the right ovary and the left ovary. Then find the follicles in the outer layer and the corpus luteum on the right ovary.',
                        'structures' => ['right-ovary', 'left-ovary', 'ovarian-follicles', 'corpus-luteum'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'What holds them in place',
                    'payload' => [
                        'instruction' => 'Find the ovarian ligaments, which tie each ovary to the uterus, and the suspensory ligaments, which carry the blood vessels in from the pelvic wall.',
                        'structures' => ['right-ovarian-ligament', 'left-ovarian-ligament', 'right-suspensory-ligament', 'left-suspensory-ligament'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'From follicle to ovulation',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'A store made before birth',
                                'body' => 'All the eggs are made before birth and rest inside tiny follicles. About 300,000–400,000 remain at puberty.',
                            ],
                            [
                                'heading' => 'FSH: time to grow',
                                'body' => 'At the start of each cycle the pituitary gland releases FSH (follicle-stimulating hormone). A group of follicles begins to grow and make oestrogen; usually only one becomes a mature follicle.',
                            ],
                            [
                                'heading' => 'LH: time to release',
                                'body' => 'When oestrogen is high, the pituitary releases a surge of LH (luteinising hormone). About a day later the mature follicle bursts and releases its egg. This is ovulation, usually about 14 days before the next period.',
                            ],
                            [
                                'heading' => 'The corpus luteum',
                                'body' => 'The empty follicle becomes the corpus luteum, which makes progesterone to prepare the uterus. Without a pregnancy it fades after 10–14 days, progesterone falls and a period begins.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'One cycle in order',
                    'payload' => [
                        'instruction' => 'Select the structures in the order they matter during one cycle: first where the egg grows, then what is left behind after ovulation.',
                        'structures' => ['ovarian-follicles', 'corpus-luteum'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which hormone surge from the pituitary gland triggers ovulation?',
                        'reference' => 'ovaries-eggs-and-hormones.lh-surge',
                    ],
                    'question' => [
                        'explanation' => 'A surge of luteinising hormone (LH) makes the mature follicle burst and release its egg about a day later. FSH starts follicle growth; progesterone comes from the corpus luteum after ovulation.',
                        'options' => [
                            ['value' => 'lh', 'label' => 'Luteinising hormone (LH)', 'correct' => true],
                            ['value' => 'progesterone', 'label' => 'Progesterone'],
                            ['value' => 'insulin', 'label' => 'Insulin'],
                            ['value' => 'adrenaline', 'label' => 'Adrenaline'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A young athlete trains very hard, eats too little and her periods stop. Using the signals in this lesson, explain what has probably happened between her brain and her ovaries.',
                        'placeholder' => 'Think about what the brain does with FSH and LH when the body is short of energy.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'ovaries.spatial.left-ovary',
            'type' => 'spatial',
            'question' => 'Find the ovary on the left side of the body.',
            'answer' => 'left-ovary',
            'difficulty' => 1,
            'explanation' => 'The left ovary lies in the ovarian fossa on the left pelvic wall, below the left uterine tube. Remember that the body’s left is on your right when you face the model.',
            'metadata' => ['hint' => 'Left means the body’s own left side.'],
        ],
        [
            'key' => 'ovaries.spatial.follicles',
            'type' => 'spatial',
            'question' => 'Find the small fluid-filled sacs in the outer layer of the ovary that each hold an immature egg.',
            'answer' => 'ovarian-follicles',
            'difficulty' => 2,
            'explanation' => 'Ovarian follicles lie in the cortex. Each cycle a group starts to grow under FSH, and usually one releases its egg at ovulation.',
        ],
        [
            'key' => 'ovaries.spatial.right-ovarian-ligament',
            'type' => 'spatial',
            'question' => 'Find the short cord that ties the right ovary to the side of the uterus.',
            'answer' => 'right-ovarian-ligament',
            'difficulty' => 2,
            'explanation' => 'The ovarian ligament runs from the lower pole of the ovary to the uterus, just below the entry of the uterine tube.',
        ],
        [
            'key' => 'ovaries.spatial.corpus-luteum',
            'type' => 'spatial',
            'question' => 'Find the yellowish body that forms from the empty follicle after ovulation and makes progesterone.',
            'answer' => 'corpus-luteum',
            'difficulty' => 3,
            'explanation' => 'The corpus luteum (“yellow body”) forms where the egg was released. It makes progesterone for about two weeks, or longer if a pregnancy begins.',
            'metadata' => ['hint' => 'It is shown on the right ovary in this model.'],
        ],
        [
            'key' => 'ovaries.mcq.hormones',
            'type' => 'mcq',
            'question' => 'Which two hormones are made mainly by the ovaries?',
            'difficulty' => 1,
            'explanation' => 'The ovaries make oestrogen and progesterone. FSH and LH are made by the pituitary gland and control the ovaries.',
            'options' => [
                ['value' => 'oestrogen-progesterone', 'label' => 'Oestrogen and progesterone', 'correct' => true],
                ['value' => 'fsh-lh', 'label' => 'FSH and LH'],
                ['value' => 'insulin-glucagon', 'label' => 'Insulin and glucagon'],
                ['value' => 'adrenaline-cortisol', 'label' => 'Adrenaline and cortisol'],
            ],
        ],
        [
            'key' => 'ovaries.mcq.ovulation-timing',
            'type' => 'mcq',
            'question' => 'In a regular 28-day cycle, when does ovulation usually happen?',
            'difficulty' => 1,
            'explanation' => 'Ovulation happens about 14 days before the next period, so around day 14 of a 28-day cycle. In longer or shorter cycles the day changes, but the gap before the next period stays close to 14 days.',
            'options' => [
                ['value' => 'day-1', 'label' => 'On the first day of the period'],
                ['value' => 'day-14', 'label' => 'Around day 14', 'correct' => true],
                ['value' => 'day-28', 'label' => 'On day 28'],
                ['value' => 'every-day', 'label' => 'Every day of the cycle'],
            ],
        ],
        [
            'key' => 'ovaries.mcq.eggs-made',
            'type' => 'mcq',
            'question' => 'When are the egg cells in the ovaries formed?',
            'difficulty' => 2,
            'explanation' => 'All the eggs are formed before birth. After that no new eggs are made; their number only falls with age.',
            'options' => [
                ['value' => 'before-birth', 'label' => 'Before birth', 'correct' => true],
                ['value' => 'puberty', 'label' => 'At puberty'],
                ['value' => 'each-month', 'label' => 'Freshly each month'],
                ['value' => 'pregnancy', 'label' => 'Only during pregnancy'],
            ],
        ],
        [
            'key' => 'ovaries.mcq.fsh-source',
            'type' => 'mcq',
            'question' => 'Which gland releases FSH, the hormone that starts follicles growing each cycle?',
            'difficulty' => 2,
            'explanation' => 'The pituitary gland at the base of the brain releases FSH and LH, under the control of the hypothalamus.',
            'options' => [
                ['value' => 'thyroid', 'label' => 'Thyroid gland'],
                ['value' => 'pituitary', 'label' => 'Pituitary gland', 'correct' => true],
                ['value' => 'adrenal', 'label' => 'Adrenal gland'],
                ['value' => 'pancreas', 'label' => 'Pancreas'],
            ],
        ],
        [
            'key' => 'ovaries.mcq.scenario-pcos',
            'type' => 'mcq',
            'question' => 'Nadia, 17, has periods only four or five times a year, bad acne and dark hair growing on her chin. An ultrasound shows many small follicles around the edge of both ovaries. Which condition fits best?',
            'difficulty' => 2,
            'explanation' => 'Irregular periods, signs of extra testosterone such as acne and facial hair, and many small follicles on ultrasound are the typical picture of polycystic ovary syndrome. It is treatable, and lifestyle changes help.',
            'options' => [
                ['value' => 'pcos', 'label' => 'Polycystic ovary syndrome', 'correct' => true],
                ['value' => 'torsion', 'label' => 'Ovarian torsion'],
                ['value' => 'menopause', 'label' => 'Early menopause'],
                ['value' => 'pregnancy', 'label' => 'Ectopic pregnancy'],
            ],
        ],
        [
            'key' => 'ovaries.mcq.scenario-torsion',
            'type' => 'mcq',
            'question' => 'During a netball game, a 15-year-old suddenly develops severe pain low on the right side of her abdomen and starts vomiting. What is the right action?',
            'difficulty' => 3,
            'explanation' => 'Sudden severe one-sided pelvic pain with vomiting can be ovarian torsion, which cuts off the ovary’s blood supply. It needs hospital care at once; surgery within hours can save the ovary.',
            'options' => [
                ['value' => 'hospital-now', 'label' => 'Take her to hospital immediately', 'correct' => true],
                ['value' => 'rest-a-week', 'label' => 'Rest at home for a week and see'],
                ['value' => 'drink-water', 'label' => 'Drink water and carry on playing'],
                ['value' => 'wait-period', 'label' => 'Wait until her next period'],
            ],
        ],
        [
            'key' => 'ovaries.short.ovulation',
            'type' => 'short_answer',
            'question' => 'What is the release of a mature egg from the ovary called?',
            'difficulty' => 1,
            'explanation' => 'Ovulation. It is triggered by a surge of LH from the pituitary gland.',
            'metadata' => [
                'rubric' => ['accepted' => ['ovulat']],
            ],
        ],
        [
            'key' => 'ovaries.short.corpus-luteum',
            'type' => 'short_answer',
            'question' => 'Name the structure that forms from the empty follicle after ovulation and makes progesterone.',
            'difficulty' => 2,
            'explanation' => 'The corpus luteum. It keeps the uterine lining ready for about two weeks, or longer if a pregnancy begins.',
            'metadata' => [
                'rubric' => ['accepted' => ['corpus luteum', 'luteum', 'yellow body']],
            ],
        ],
    ],

];

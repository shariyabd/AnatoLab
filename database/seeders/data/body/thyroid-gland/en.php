<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Thyroid gland — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder. Structure nodes are the ones A1-MAP-VISCERA wrote
| into public/models/bp3d/organs/thyroid-gland.glb (illustrative lobes built
| around real BodyParts3D cartilages, trachea and arteries).
*/

return [

    'organ' => [
        'name' => 'Thyroid gland',
        'scientific_name' => 'Glandula thyroidea',
        'system' => 'endocrine',
        'tagline' => 'The body’s metabolic thermostat',
        'description' => 'A butterfly-shaped gland wrapped around the front of the windpipe, just below the '
            .'larynx. It uses iodine from food to make thyroxine (T4) and triiodothyronine (T3), the '
            .'hormones that set how fast almost every cell in the body burns fuel, and calcitonin, which '
            .'helps to lower blood calcium.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Front of the neck, below the Adam’s apple, across the upper rings of the trachea'],
            ['icon' => 'weight', 'label' => 'Weight', 'value' => 'About 15–25 grams in an adult'],
            ['icon' => 'droplet', 'label' => 'Main hormones', 'value' => 'Thyroxine (T4), triiodothyronine (T3) and calcitonin'],
            ['icon' => 'shield', 'label' => 'Raw material', 'value' => 'Iodine — about 150 micrograms a day for teenagers and adults'],
            ['icon' => 'heart-pulse', 'label' => 'Blood supply', 'value' => 'Gram for gram, one of the best-supplied organs in the body'],
            ['icon' => 'brain', 'label' => 'Controlled by', 'value' => 'TSH from the pituitary gland, which answers to the hypothalamus'],
        ],
        'did_you_know' => 'The thyroid is the only endocrine gland that stores its hormone outside its cells. '
            .'Locked inside a protein in tiny sacs called follicles, it keeps enough to last the body for '
            .'about two to three months.',
        'medical_importance' => 'Thyroid disorders are among the most common hormone problems, and they affect '
            .'women several times more often than men. Iodine deficiency causes goitre and, during pregnancy, '
            .'can harm a baby’s developing brain, which is why table salt in Bangladesh is iodised. Surgeons '
            .'operating on the thyroid must protect the recurrent laryngeal nerves behind it, which control the '
            .'voice, and the parathyroid glands on its back, which control calcium.',
    ],

    'structures' => [
        [
            'slug' => 'right-lobe',
            'name' => 'Right lobe',
            'taTerm' => 'Lobus dexter glandulae thyroideae',
            'node' => 'thyroid-gland__right-lobe',
            'description' => 'The right half of the gland, a cone-shaped lobe lying against the side of the trachea and larynx.',
            'function' => 'Packed with thousands of follicles that trap iodine and make and store T4 and T3. With '
                .'the left lobe it produces nearly all of the body’s thyroid hormone.',
            'location' => 'Right side of the neck, from the middle of the thyroid cartilage down to about the '
                .'sixth ring of the trachea, under the thin strap muscles.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-lobe',
            'name' => 'Left lobe',
            'taTerm' => 'Lobus sinister glandulae thyroideae',
            'node' => 'thyroid-gland__left-lobe',
            'description' => 'The left half of the gland, the mirror image of the right lobe.',
            'function' => 'Makes and stores thyroid hormone in its follicles, and its scattered C cells make calcitonin.',
            'location' => 'Left side of the neck, beside the trachea and larynx, from the thyroid cartilage down to '
                .'about the sixth tracheal ring.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'isthmus',
            'name' => 'Isthmus',
            'taTerm' => 'Isthmus glandulae thyroideae',
            'node' => 'thyroid-gland__isthmus',
            'description' => 'The narrow bridge of thyroid tissue that joins the two lobes across the front of the trachea.',
            'function' => 'Joins the lobes into one gland and has follicles of its own. Doctors cut through or move '
                .'it when they need to open the trachea in a tracheostomy.',
            'location' => 'Front of the trachea, over the second to fourth tracheal rings, just below the cricoid cartilage.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'pyramidal-lobe',
            'name' => 'Pyramidal lobe',
            'taTerm' => 'Lobus pyramidalis',
            'node' => 'thyroid-gland__pyramidal-lobe',
            'description' => 'A thin, finger-like extra lobe rising from the isthmus. About half of people have one.',
            'function' => 'A leftover of the path the thyroid followed as it moved down from the tongue before birth. '
                .'It makes hormone like the rest of the gland.',
            'location' => 'Rises from the upper edge of the isthmus, usually just left of the midline, towards the hyoid bone.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'superior-thyroid-arteries',
            'name' => 'Superior thyroid arteries',
            'taTerm' => 'Arteria thyroidea superior',
            'node' => 'thyroid-gland__superior-thyroid-arteries',
            'description' => 'A pair of arteries, usually the first branch of each external carotid artery.',
            'function' => 'Bring oxygen-rich blood to the upper tip of each lobe. A small nerve that tightens the '
                .'vocal cords runs beside them, so surgeons tie them with care.',
            'location' => 'Run down from the external carotid artery on each side to the upper pole of each lobe.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'inferior-thyroid-arteries',
            'name' => 'Inferior thyroid arteries',
            'taTerm' => 'Arteria thyroidea inferior',
            'node' => 'thyroid-gland__inferior-thyroid-arteries',
            'description' => 'A pair of arteries from the thyrocervical trunk, a branch of each subclavian artery.',
            'function' => 'Supply the lower part of the lobes and the parathyroid glands. The recurrent laryngeal '
                .'nerve, which controls the voice, passes close to them.',
            'location' => 'Arch upwards and inwards from the root of the neck to reach the back of the lower part of each lobe.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'thyroid-cartilage',
            'name' => 'Thyroid cartilage',
            'taTerm' => 'Cartilago thyroidea',
            'node' => 'thyroid-gland__thyroid-cartilage',
            'description' => 'The largest cartilage of the larynx: two plates that meet at the front to form the Adam’s apple.',
            'function' => 'Shields the vocal cords and anchors them at the front. It gave the gland its name — '
                .'thyreos is Greek for a shield — although the gland itself sits lower down.',
            'location' => 'Front of the neck, above the gland, at about the level of the fourth and fifth neck vertebrae.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'cricoid-cartilage',
            'name' => 'Cricoid cartilage',
            'taTerm' => 'Cartilago cricoidea',
            'node' => 'thyroid-gland__cricoid-cartilage',
            'description' => 'A complete ring of cartilage, shaped like a signet ring, at the bottom of the larynx.',
            'function' => 'The only complete ring of cartilage in the airway, it holds the airway open. It is also '
                .'a landmark: the isthmus lies just below it.',
            'location' => 'Below the thyroid cartilage and above the first tracheal ring, at about the level of the sixth neck vertebra.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'trachea',
            'name' => 'Trachea (upper part)',
            'taTerm' => 'Trachea',
            'node' => 'thyroid-gland__trachea',
            'description' => 'The windpipe, a tube held open by C-shaped rings of cartilage.',
            'function' => 'Carries air between the larynx and the lungs. The thyroid is bound to it and to the '
                .'larynx, which is why the gland moves up when you swallow.',
            'location' => 'Midline of the neck, starting below the cricoid cartilage, with the isthmus across its front.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'The thyroid is built from millions of tiny hollow balls called follicles. The cells '
            .'lining each follicle pull iodine out of the blood and attach it to a large protein, '
            .'thyroglobulin, which is stored inside the follicle as a jelly called colloid. When the pituitary '
            .'gland sends thyroid-stimulating hormone (TSH), the cells take back some colloid, cut the '
            .'hormones free and release them into the blood: mostly thyroxine (T4), which carries four iodine '
            .'atoms, and a smaller amount of the more powerful triiodothyronine (T3), which carries three. '
            .'The liver, kidneys and other tissues later convert much of the T4 into T3. These hormones enter '
            .'nearly every cell and turn up its metabolic rate: how much oxygen it uses, how much heat it '
            .'makes, how fast the heart beats and how quickly a child grows and a young brain develops. A '
            .'negative feedback loop keeps the level steady: when thyroid hormone rises, the hypothalamus and '
            .'pituitary release less TRH and TSH. Between the follicles, C cells make calcitonin, which can '
            .'lower blood calcium.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Iodine every day', 'detail' => 'Iodised salt, sea fish, eggs and milk supply the iodine built into every molecule of thyroid hormone.'],
            ['icon' => 'heart', 'title' => 'Selenium and iron', 'detail' => 'Selenium from fish, eggs and nuts helps convert T4 into active T3, and iron is needed by the enzyme that attaches iodine.'],
            ['icon' => 'stethoscope', 'title' => 'A blood test when symptoms appear', 'detail' => 'A simple TSH test finds an under- or overactive gland early. It is routine in pregnancy and, in many countries, for newborn babies.'],
            ['icon' => 'shield', 'title' => 'Protection from radiation', 'detail' => 'A thyroid collar during dental X-rays and avoiding unnecessary neck scans protect a gland that is sensitive to radiation, especially in children.'],
            ['icon' => 'check-circle', 'title' => 'Treatment taken as prescribed', 'detail' => 'People on thyroid tablets need them every day, on an empty stomach, with regular check-ups to keep the dose right.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Iodine deficiency', 'detail' => 'Without enough iodine the gland cannot make hormone. TSH rises and drives the gland to grow into a goitre.'],
            ['icon' => 'dna', 'title' => 'Autoimmune attack', 'detail' => 'The immune system can mistakenly attack the gland — slowly destroying it in Hashimoto’s thyroiditis or overstimulating it in Graves’ disease. Both run in families.'],
            ['icon' => 'zap', 'title' => 'Radiation to the neck', 'detail' => 'Radiation in childhood, from medical treatment or radioactive fallout, raises the risk of thyroid cancer later in life.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Tobacco smoke contains thiocyanate, which blocks iodine uptake, and smoking makes the eye disease of Graves’ disease worse.'],
            ['icon' => 'x-circle', 'title' => 'Too much iodine from supplements', 'detail' => 'Large doses, far above what food provides, can tip the gland into under- or overactivity. Take iodine tablets only on medical advice.'],
        ],
        'communication' => [
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'The pituitary sends me TSH through the blood. The more TSH arrives, the more thyroxine I release.'],
            ['partner' => 'Brain (hypothalamus)', 'organ' => 'brain', 'channel' => 'hormone', 'message' => 'My hormones travel back to the hypothalamus and pituitary. When my level is high they cut TRH and TSH, and I slow down — a negative feedback loop.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'Most of what I release is T4. The liver turns much of it into the more active T3 and makes the proteins that carry my hormones in the blood.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'hormone', 'message' => 'My hormones make the heart beat faster and more strongly, so when I am overactive your pulse races.'],
            ['partner' => 'Parathyroid glands', 'organ' => 'parathyroid-glands', 'channel' => 'blood', 'message' => 'The parathyroids live on my back and share my arteries. My calcitonin nudges blood calcium down; their hormone pushes it up.'],
        ],
        'narration' => 'I am your thyroid gland, a small butterfly wrapped around the front of your windpipe, '
            .'just below your Adam’s apple. Swallow now — feel that little rise? I moved up with your larynx. '
            .'I may be small, but I set the pace of your whole body. From the iodine in your food I make '
            .'thyroxine, the hormone that tells your cells how fast to burn fuel, how much heat to make and how '
            .'quickly to grow. Too little of me and you feel cold, slow and tired; too much and your heart races '
            .'and you lose weight. The pituitary keeps me in balance with its TSH messages. Here is my tip: cook '
            .'with iodised salt every day, because without iodine I cannot do my job.',
        'daily_numbers' => [
            ['label' => 'Iodine needed', 'value' => 'About 150 micrograms a day — less than a teaspoon in a whole lifetime'],
            ['label' => 'Thyroxine (T4) released', 'value' => 'About 80–100 micrograms a day'],
            ['label' => 'Hormone kept in store', 'value' => 'Enough for about 2–3 months'],
            ['label' => 'Time T4 lasts in the blood', 'value' => 'Half is used up in about 7 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'iodine-deficiency-goitre',
            'name' => 'Goitre from iodine deficiency',
            'category' => 'lifestyle',
            'visual_preset' => 'enlargement',
            'intensity' => 0.65,
            'target_structure' => null,
            'summary' => 'An enlarged thyroid that shows as a swelling at the front of the neck. When iodine is '
                .'short, the pituitary keeps sending TSH, and the gland grows as it tries to make enough hormone.',
            'causes' => [
                'A diet low in iodine, especially where non-iodised salt is used',
                'Living in hilly or flood-prone areas where the soil and water have little iodine',
                'Greater need for iodine during puberty and pregnancy',
            ],
            'signs' => [
                'A painless swelling at the front of the neck that moves up when swallowing',
                'A feeling of tightness in the throat',
                'In large goitres, difficulty swallowing or breathing',
                'Tiredness and feeling cold if hormone levels fall',
            ],
            'prevention' => [
                'Use iodised salt for cooking every day, and store it covered, away from heat and damp',
                'Eat sea fish, eggs and milk when you can',
                'See a doctor about any swelling in the neck',
            ],
        ],
        [
            'slug' => 'hashimotos-thyroiditis',
            'name' => 'Underactive thyroid (Hashimoto’s thyroiditis)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'The immune system slowly attacks the gland, which becomes inflamed and then cannot make '
                .'enough hormone. Metabolism slows throughout the body. Daily hormone tablets restore normal levels.',
            'causes' => [
                'An autoimmune reaction against the thyroid',
                'A family history of thyroid or other autoimmune disease',
                'It is several times more common in women',
            ],
            'signs' => [
                'Tiredness, slowness and feeling cold when others are warm',
                'Weight gain, dry skin and constipation',
                'Low mood and poor concentration',
                'Heavy or irregular periods, and slow growth in children',
            ],
            'prevention' => [
                'It cannot be prevented, but it is easy to treat once found',
                'Ask a doctor for a TSH blood test if these signs last, especially with a family history',
                'Take thyroid tablets every day and keep up regular blood tests',
            ],
        ],
        [
            'slug' => 'graves-disease',
            'name' => 'Overactive thyroid (Graves’ disease)',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'The immune system makes an antibody that acts like TSH and switches the whole gland on '
                .'non-stop. The gland swells evenly and floods the body with hormone, so everything speeds up.',
            'causes' => [
                'An autoimmune antibody that stimulates the TSH receptor',
                'A family history of thyroid disease',
                'Smoking, which also worsens the eye problems',
            ],
            'signs' => [
                'A fast or pounding heartbeat and shaky hands',
                'Weight loss despite a big appetite',
                'Feeling hot, sweating and anxiety',
                'Bulging, gritty or sore eyes',
            ],
            'prevention' => [
                'It cannot be prevented, but it can be treated with tablets, radioactive iodine or surgery',
                'Do not smoke',
                'See a doctor about a racing heart with weight loss',
            ],
        ],
        [
            'slug' => 'thyroid-nodule',
            'name' => 'Thyroid nodule',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.5,
            'target_structure' => 'thyroid-gland__right-lobe',
            'summary' => 'A lump within the gland. More than 9 in 10 nodules are harmless, but a few are cancers. '
                .'Thyroid cancers usually grow slowly and are among the most treatable cancers.',
            'causes' => [
                'Often no clear cause',
                'Iodine deficiency',
                'Radiation to the neck in childhood',
                'Some inherited conditions',
            ],
            'signs' => [
                'A lump in the neck that moves when swallowing',
                'Often no symptoms at all',
                'Rarely, a hoarse voice or difficulty swallowing',
            ],
            'prevention' => [
                'Use iodised salt',
                'Avoid unnecessary radiation to the neck',
                'Have any neck lump checked with an ultrasound scan',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'thyroid-gland-butterfly-in-the-neck',
            'title' => 'The Thyroid: A Butterfly in Your Neck',
            'description' => 'Find the thyroid and its landmarks in the neck, and follow how it turns iodine into the hormones that set your body’s pace.',
            'objective' => 'Identify the parts of the thyroid and its neighbours, and explain how iodine, TSH and feedback control thyroid hormone.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The thyroid is small enough to hide under two fingers, yet it sets the speed of almost every cell you have. In this lesson you will find it, name its parts and see how it is kept in balance.',
                        'outcomes' => [
                            'Find the two lobes, the isthmus and the pyramidal lobe.',
                            'Use the thyroid cartilage, cricoid cartilage and trachea as landmarks.',
                            'Explain why a lack of iodine makes the thyroid grow.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the butterfly',
                    'payload' => [
                        'instruction' => 'Look at the model from the front. Find the right and left lobes — the butterfly’s wings — and the isthmus that joins them across the trachea. If there is a thin finger of tissue rising from the isthmus, that is the pyramidal lobe.',
                        'structures' => ['right-lobe', 'left-lobe', 'isthmus', 'pyramidal-lobe'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the landmarks',
                    'payload' => [
                        'instruction' => 'Now find the thyroid cartilage (the Adam’s apple), the ring-shaped cricoid cartilage below it, and the trachea running down the middle. Then find the superior and inferior thyroid arteries feeding the lobes.',
                        'structures' => ['thyroid-cartilage', 'cricoid-cartilage', 'trachea', 'superior-thyroid-arteries', 'inferior-thyroid-arteries'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'From iodine to hormone',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Follicles and iodine',
                                'body' => 'The lobes are made of millions of tiny follicles. Their cells trap iodine from the blood and build it into thyroglobulin, stored as colloid inside each follicle. That store lasts for weeks.',
                            ],
                            [
                                'heading' => 'T4 and T3',
                                'body' => 'When needed, the cells release thyroxine (T4) and a little triiodothyronine (T3). The tissues turn much of the T4 into T3, which enters cells and raises their metabolic rate, heat production and growth.',
                            ],
                            [
                                'heading' => 'TSH and feedback',
                                'body' => 'The pituitary’s TSH tells the thyroid to work. Rising thyroid hormone tells the hypothalamus and pituitary to send less. This negative feedback holds the level steady.',
                            ],
                            [
                                'heading' => 'Why iodine shortage makes a goitre',
                                'body' => 'With too little iodine, hormone stays low, so feedback keeps TSH high. TSH makes the gland grow as it tries harder, and the swelling in the neck is a goitre.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Top to bottom',
                    'payload' => [
                        'instruction' => 'Run a finger down the front of the neck in your mind. Select the structures in the order you would meet them, from top to bottom.',
                        'structures' => ['thyroid-cartilage', 'cricoid-cartilage', 'isthmus', 'trachea'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Why does a person whose diet lacks iodine often develop a goitre?',
                        'reference' => 'thyroid-gland-butterfly-in-the-neck.goitre',
                    ],
                    'question' => [
                        'explanation' => 'Without iodine the thyroid cannot make enough hormone, so negative feedback keeps the pituitary releasing TSH. The constant TSH signal makes the gland grow.',
                        'options' => [
                            ['value' => 'high-tsh', 'label' => 'Low hormone keeps TSH high, and TSH makes the gland grow', 'correct' => true],
                            ['value' => 'iodine-swells', 'label' => 'Extra iodine collects in the gland and swells it'],
                            ['value' => 'calcitonin', 'label' => 'The gland makes too much calcitonin'],
                            ['value' => 'infection', 'label' => 'Lack of iodine lets bacteria infect the gland'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Salt sold in Bangladesh is required to have iodine added. Explain, using the feedback loop, how this one change protects both teenagers and unborn babies.',
                        'placeholder' => 'Think about what happens to TSH, the gland and the growing brain when iodine is missing.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'thyroid-gland.spatial.isthmus',
            'type' => 'spatial',
            'question' => 'Find the narrow band of thyroid tissue that joins the two lobes across the front of the trachea.',
            'answer' => 'isthmus',
            'difficulty' => 1,
            'explanation' => 'The isthmus crosses the second to fourth tracheal rings and links the right and left lobes into one butterfly-shaped gland.',
        ],
        [
            'key' => 'thyroid-gland.spatial.cricoid',
            'type' => 'spatial',
            'question' => 'Find the complete ring of cartilage at the bottom of the larynx, just above the isthmus.',
            'answer' => 'cricoid-cartilage',
            'difficulty' => 2,
            'explanation' => 'The cricoid cartilage is the only complete cartilage ring in the airway. The isthmus of the thyroid lies just below it.',
            'metadata' => ['hint' => 'It lies between the Adam’s apple and the first tracheal ring.'],
        ],
        [
            'key' => 'thyroid-gland.spatial.pyramidal-lobe',
            'type' => 'spatial',
            'question' => 'Find the thin extra lobe that rises from the isthmus towards the hyoid bone, a leftover of the thyroid’s journey down from the tongue.',
            'answer' => 'pyramidal-lobe',
            'difficulty' => 3,
            'explanation' => 'The pyramidal lobe is present in about half of people. It marks the path the thyroid took as it moved down the neck before birth.',
        ],
        [
            'key' => 'thyroid-gland.spatial.superior-arteries',
            'type' => 'spatial',
            'question' => 'Find the arteries that branch from the external carotid arteries and supply the upper tips of the lobes.',
            'answer' => 'superior-thyroid-arteries',
            'difficulty' => 3,
            'explanation' => 'The superior thyroid arteries are usually the first branches of the external carotid arteries. A nerve to the vocal cords runs beside them.',
        ],
        [
            'key' => 'thyroid-gland.mcq.iodine',
            'type' => 'mcq',
            'question' => 'Which mineral must the thyroid get from food to make its hormones?',
            'difficulty' => 1,
            'explanation' => 'Iodine. Each molecule of thyroxine carries four iodine atoms, which is why salt is iodised.',
            'options' => [
                ['value' => 'iron', 'label' => 'Iron'],
                ['value' => 'iodine', 'label' => 'Iodine', 'correct' => true],
                ['value' => 'calcium', 'label' => 'Calcium'],
                ['value' => 'sodium', 'label' => 'Sodium'],
            ],
        ],
        [
            'key' => 'thyroid-gland.mcq.tsh',
            'type' => 'mcq',
            'question' => 'Which gland releases TSH to control the thyroid?',
            'difficulty' => 1,
            'explanation' => 'The pituitary gland releases thyroid-stimulating hormone (TSH), on instruction from the hypothalamus.',
            'options' => [
                ['value' => 'adrenal', 'label' => 'The adrenal glands'],
                ['value' => 'pancreas', 'label' => 'The pancreas'],
                ['value' => 'pituitary', 'label' => 'The pituitary gland', 'correct' => true],
                ['value' => 'pineal', 'label' => 'The pineal gland'],
            ],
        ],
        [
            'key' => 'thyroid-gland.mcq.calcitonin',
            'type' => 'mcq',
            'question' => 'Which hormone made by the C cells of the thyroid can lower blood calcium?',
            'difficulty' => 2,
            'explanation' => 'Calcitonin. It works in the opposite direction to parathyroid hormone, although in adults parathyroid hormone does most of the work.',
            'options' => [
                ['value' => 'thyroxine', 'label' => 'Thyroxine'],
                ['value' => 'calcitonin', 'label' => 'Calcitonin', 'correct' => true],
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'cortisol', 'label' => 'Cortisol'],
            ],
        ],
        [
            'key' => 'thyroid-gland.mcq.t3',
            'type' => 'mcq',
            'question' => 'Much of the thyroxine (T4) in the blood is converted in the tissues into which more active hormone?',
            'difficulty' => 3,
            'explanation' => 'Triiodothyronine (T3). Removing one iodine atom from T4 makes T3, the form that acts most strongly inside cells.',
            'options' => [
                ['value' => 't3', 'label' => 'Triiodothyronine (T3)', 'correct' => true],
                ['value' => 'tsh', 'label' => 'Thyroid-stimulating hormone (TSH)'],
                ['value' => 'thyroglobulin', 'label' => 'Thyroglobulin'],
                ['value' => 'calcitonin', 'label' => 'Calcitonin'],
            ],
        ],
        [
            'key' => 'thyroid-gland.mcq.scenario-goitre',
            'type' => 'mcq',
            'question' => 'Rahima, 14, lives in a village where her family buys cheap loose salt that is not iodised. She has a painless swelling at the front of her neck that moves up when she swallows. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'A swelling that moves with swallowing is in the thyroid. With too little iodine, TSH stays high and makes the gland enlarge into a goitre.',
            'options' => [
                ['value' => 'tonsillitis', 'label' => 'Infected tonsils'],
                ['value' => 'goitre', 'label' => 'A goitre caused by iodine deficiency', 'correct' => true],
                ['value' => 'broken-cartilage', 'label' => 'A broken thyroid cartilage'],
                ['value' => 'too-much-calcium', 'label' => 'Too much calcium in her diet'],
            ],
        ],
        [
            'key' => 'thyroid-gland.mcq.scenario-low-tsh',
            'type' => 'mcq',
            'question' => 'A 25-year-old woman is losing weight despite eating more, has a fast pulse, sweats a lot and her hands shake. Her blood test shows high thyroid hormone and very low TSH. What best explains the low TSH?',
            'difficulty' => 3,
            'explanation' => 'Her thyroid is overactive, as in Graves’ disease. The high thyroid hormone feeds back on the hypothalamus and pituitary, which respond by almost stopping TSH.',
            'options' => [
                ['value' => 'feedback', 'label' => 'High thyroid hormone is switching off the pituitary by negative feedback', 'correct' => true],
                ['value' => 'iodine-deficiency', 'label' => 'She is short of iodine'],
                ['value' => 'parathyroid', 'label' => 'Her parathyroid glands are overactive'],
                ['value' => 'no-thyroid', 'label' => 'Her thyroid has stopped making hormone'],
            ],
        ],
        [
            'key' => 'thyroid-gland.short.thyroxine',
            'type' => 'short_answer',
            'question' => 'Name the main hormone released by the thyroid gland.',
            'difficulty' => 1,
            'explanation' => 'Thyroxine (T4). The gland also releases a smaller amount of T3 and, from its C cells, calcitonin.',
            'metadata' => [
                'rubric' => ['accepted' => ['thyroxine', 'thyroxin', 't4', 'tetraiodothyronine']],
            ],
        ],
        [
            'key' => 'thyroid-gland.short.goitre',
            'type' => 'short_answer',
            'question' => 'What is the name for an enlarged thyroid gland that shows as a swelling in the neck?',
            'difficulty' => 2,
            'explanation' => 'A goitre (also spelt goiter). The most common cause worldwide is iodine deficiency.',
            'metadata' => [
                'rubric' => ['accepted' => ['goitre', 'goiter']],
                'hint' => 'It is prevented by iodised salt.',
            ],
        ],
    ],

];

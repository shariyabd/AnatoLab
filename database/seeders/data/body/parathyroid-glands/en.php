<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Parathyroid glands — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder. Structure nodes are the ones A1-MAP-VISCERA wrote
| into public/models/bp3d/organs/parathyroid-glands.glb — an illustrative,
| procedural model (register PRC-03): four glands on the back of the thyroid.
*/

return [

    'organ' => [
        'name' => 'Parathyroid glands',
        'scientific_name' => 'Glandulae parathyroideae',
        'system' => 'endocrine',
        'tagline' => 'Guardians of your calcium',
        'description' => 'Usually four tiny glands, each about the size of a grain of rice, on the back of the '
            .'thyroid gland. They check the calcium level of the blood every moment and release parathyroid hormone '
            .'(PTH) whenever it falls, drawing calcium from bone, saving it in the kidneys and absorbing more from '
            .'food with the help of vitamin D.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Back surface of the thyroid gland, two on each side'],
            ['icon' => 'layers', 'label' => 'Number', 'value' => 'Usually 4, though some people have 3 or as many as 6'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 5 millimetres long and 30 milligrams each'],
            ['icon' => 'droplet', 'label' => 'Hormone', 'value' => 'Parathyroid hormone (PTH)'],
            ['icon' => 'target', 'label' => 'Target', 'value' => 'Blood calcium kept at about 8.5–10.5 mg/dL'],
            ['icon' => 'history', 'label' => 'Discovered', 'value' => '1880, by the Swedish medical student Ivar Sandström — the last major organ found in humans'],
        ],
        'did_you_know' => 'Despite their name, the parathyroids have nothing to do with thyroid hormone. “Para” '
            .'simply means “beside”: they got their name from where they live, not from what they do.',
        'medical_importance' => 'Blood calcium must stay within a narrow range for nerves, muscles and the heart '
            .'to work. If the parathyroids are damaged or removed during thyroid surgery, calcium falls and muscles '
            .'twitch and cramp, which is why surgeons take great care to find and keep them. An overactive '
            .'parathyroid, usually from a small benign growth, pulls calcium out of the bones, weakening them and '
            .'causing kidney stones.',
    ],

    'structures' => [
        [
            'slug' => 'right-superior-parathyroid',
            'name' => 'Right superior parathyroid gland',
            'taTerm' => 'Glandula parathyroidea superior dextra',
            'node' => 'parathyroid-glands__right-superior-parathyroid',
            'description' => 'The upper gland on the right: a flat, yellowish-brown oval about the size of a grain of rice.',
            'function' => 'Its cells carry calcium sensors. When blood calcium falls, it releases PTH within seconds.',
            'location' => 'Back of the right thyroid lobe, about halfway up, near the level of the cricoid cartilage.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-inferior-parathyroid',
            'name' => 'Right inferior parathyroid gland',
            'taTerm' => 'Glandula parathyroidea inferior dextra',
            'node' => 'parathyroid-glands__right-inferior-parathyroid',
            'description' => 'The lower gland on the right. Before birth it travels down the neck with the thymus, so '
                .'its final position varies more than that of the upper gland.',
            'function' => 'Works with the other three glands, releasing PTH to keep blood calcium steady.',
            'location' => 'Back of the lower pole of the right thyroid lobe, close to the inferior thyroid artery.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-superior-parathyroid',
            'name' => 'Left superior parathyroid gland',
            'taTerm' => 'Glandula parathyroidea superior sinistra',
            'node' => 'parathyroid-glands__left-superior-parathyroid',
            'description' => 'The upper gland on the left, the mirror image of the right superior gland.',
            'function' => 'Senses blood calcium and releases PTH when it falls.',
            'location' => 'Back of the left thyroid lobe, about halfway up, near the level of the cricoid cartilage.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-inferior-parathyroid',
            'name' => 'Left inferior parathyroid gland',
            'taTerm' => 'Glandula parathyroidea inferior sinistra',
            'node' => 'parathyroid-glands__left-inferior-parathyroid',
            'description' => 'The lower gland on the left. Like the right inferior gland, it can end up lower in the '
                .'neck, or even in the chest near the thymus.',
            'function' => 'Senses blood calcium and releases PTH when it falls.',
            'location' => 'Back of the lower pole of the left thyroid lobe, near the inferior thyroid artery.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'thyroid-right-lobe',
            'name' => 'Right lobe of thyroid gland',
            'taTerm' => 'Lobus dexter glandulae thyroideae',
            'node' => 'parathyroid-glands__thyroid-right-lobe',
            'description' => 'The right half of the thyroid gland, on whose back the right parathyroids sit.',
            'function' => 'Makes thyroid hormone and calcitonin. For the parathyroids it is the landmark surgeons use to find them.',
            'location' => 'Right side of the trachea in the lower front of the neck.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thyroid-left-lobe',
            'name' => 'Left lobe of thyroid gland',
            'taTerm' => 'Lobus sinister glandulae thyroideae',
            'node' => 'parathyroid-glands__thyroid-left-lobe',
            'description' => 'The left half of the thyroid gland, carrying the two left parathyroids on its back.',
            'function' => 'Makes thyroid hormone and calcitonin, and shares its blood supply with the parathyroids.',
            'location' => 'Left side of the trachea in the lower front of the neck.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thyroid-isthmus',
            'name' => 'Isthmus of thyroid gland',
            'taTerm' => 'Isthmus glandulae thyroideae',
            'node' => 'parathyroid-glands__thyroid-isthmus',
            'description' => 'The band of thyroid tissue that joins the two lobes across the front of the trachea.',
            'function' => 'Joins the thyroid lobes. It marks the front of the gland — the parathyroids lie on the opposite, back side.',
            'location' => 'Front of the trachea, over the second to fourth tracheal rings.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'Every cell in the parathyroid glands carries calcium sensors. When the calcium level in '
            .'the blood drops even slightly, the glands release parathyroid hormone (PTH) within seconds. PTH works '
            .'in three places at once. In bone, it signals bone-dissolving cells called osteoclasts to release some '
            .'of the calcium stored in the skeleton. In the kidneys, it makes the tubules return more calcium to the '
            .'blood instead of losing it in urine, while letting more phosphate go. The kidneys also respond by '
            .'turning vitamin D into its active form, calcitriol, which makes the small intestine absorb more '
            .'calcium from food. As calcium rises back to normal, the sensors notice and PTH release falls — a '
            .'negative feedback loop. Calcitonin from the thyroid can nudge calcium the other way, but in adults PTH '
            .'does most of the work. This steady calcium lets nerves fire, muscles contract, the heart keep its '
            .'rhythm and blood clot.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'Calcium-rich food', 'detail' => 'Milk, yoghurt, small fish eaten whole with their bones such as mola, green leafy vegetables and lentils give the glands calcium to work with.'],
            ['icon' => 'sun', 'title' => 'Daylight for vitamin D', 'detail' => 'Some time outdoors in daylight lets the skin make vitamin D, which the kidneys activate when PTH asks them to.'],
            ['icon' => 'activity', 'title' => 'Weight-bearing exercise', 'detail' => 'Running, skipping and ball games load the bones, so they keep their calcium store strong.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Drinking enough helps the kidneys handle calcium and lowers the chance of kidney stones.'],
            ['icon' => 'stethoscope', 'title' => 'A calcium check after neck surgery', 'detail' => 'After thyroid surgery, blood calcium is measured so any parathyroid damage is found and treated early.'],
        ],
        'harms' => [
            ['icon' => 'moon', 'title' => 'Vitamin D deficiency', 'detail' => 'Staying indoors all day can leave vitamin D low. The glands then overwork to keep calcium up, and the bones soften.'],
            ['icon' => 'weight', 'title' => 'A diet low in calcium', 'detail' => 'Little milk, fish or greens forces PTH to keep taking calcium from the bones.'],
            ['icon' => 'alert', 'title' => 'Damage during neck surgery', 'detail' => 'The glands are tiny and easily bruised, cut or starved of blood during thyroid operations.'],
            ['icon' => 'zap', 'title' => 'Radiation to the neck', 'detail' => 'Radiation to the head and neck in childhood raises the chance of a parathyroid growth years later.'],
            ['icon' => 'x-circle', 'title' => 'Long-term kidney disease', 'detail' => 'Failing kidneys cannot activate vitamin D or clear phosphate, so the parathyroids enlarge and overwork.'],
        ],
        'communication' => [
            ['partner' => 'Bones', 'organ' => null, 'channel' => 'hormone', 'message' => 'When calcium falls, my PTH reaches your bones through the blood and tells osteoclasts to release a little of the calcium stored there.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'My PTH tells the kidneys to keep calcium, let phosphate go and turn vitamin D into its active form.'],
            ['partner' => 'Small intestine', 'organ' => 'intestine', 'channel' => 'hormone', 'message' => 'Through active vitamin D, my message reaches the small intestine, which then absorbs more calcium from your food.'],
            ['partner' => 'Thyroid gland', 'organ' => 'thyroid-gland', 'channel' => 'blood', 'message' => 'I live on the thyroid’s back and share its arteries. Its calcitonin nudges calcium down while my PTH pushes it up.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The calcium I keep steady in the blood lets every heartbeat fire properly; too little or too much upsets the rhythm.'],
        ],
        'narration' => 'We are your parathyroid glands — four tiny glands, each about the size of a grain of rice, '
            .'hiding on the back of your thyroid. Few people have heard of us, yet you could not live without us. '
            .'Every moment we test your blood for calcium. Your nerves need it to send signals, your muscles need it '
            .'to contract and your heart needs it to beat in rhythm. If the level falls, we release parathyroid '
            .'hormone, and soon your bones hand over a little calcium, your kidneys stop wasting it and your gut '
            .'absorbs more. When the level is right, we rest. Please help us keep your bones well stocked: drink milk '
            .'or eat small fish and green leaves, and spend some time in daylight every day.',
        'daily_numbers' => [
            ['label' => 'Calcium in the blood', 'value' => 'Kept between about 8.5 and 10.5 mg/dL'],
            ['label' => 'Calcium teenagers need', 'value' => 'About 1,300 milligrams a day'],
            ['label' => 'PTH lifetime in the blood', 'value' => 'Half is cleared in about 2–4 minutes, so it can change fast'],
            ['label' => 'Calcium stored in the skeleton', 'value' => 'About 99% of the body’s calcium'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'primary-hyperparathyroidism',
            'name' => 'Primary hyperparathyroidism',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'parathyroid-glands__right-inferior-parathyroid',
            'summary' => 'One gland, usually because of a small benign growth called an adenoma, releases too much PTH '
                .'even when calcium is already high. Calcium is pulled out of the bones and builds up in the blood and urine.',
            'causes' => [
                'A benign adenoma in one gland, the cause in most cases',
                'Enlargement of all four glands, sometimes inherited',
                'Radiation to the neck in childhood',
            ],
            'signs' => [
                'Kidney stones',
                'Aching, weakened bones',
                'Tiredness, low mood and poor concentration',
                'Thirst, constipation and passing more urine',
            ],
            'prevention' => [
                'It cannot always be prevented',
                'Ask for a calcium test if kidney stones keep coming back',
                'Surgery to remove the adenoma usually cures it',
            ],
        ],
        [
            'slug' => 'hypoparathyroidism',
            'name' => 'Hypoparathyroidism',
            'category' => 'injury',
            'visual_preset' => 'atrophy',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'The glands make too little PTH, most often because they were damaged or removed during '
                .'thyroid surgery. Blood calcium falls and nerves become over-excitable.',
            'causes' => [
                'Damage to the glands or their blood supply during neck surgery',
                'An autoimmune attack on the glands',
                'Very low magnesium, which stops PTH being released',
                'Rare conditions present from birth',
            ],
            'signs' => [
                'Tingling around the mouth and in the fingers',
                'Painful cramps and spasms in the hands and feet (tetany)',
                'In severe cases, seizures or an irregular heartbeat',
            ],
            'prevention' => [
                'Thyroid operations should be done by experienced surgeons',
                'Have blood calcium checked after neck surgery',
                'Take calcium and vitamin D treatment exactly as prescribed',
            ],
        ],
        [
            'slug' => 'vitamin-d-deficiency-overwork',
            'name' => 'Overworked glands from vitamin D deficiency',
            'category' => 'lifestyle',
            'visual_preset' => 'enlargement',
            'intensity' => 0.45,
            'target_structure' => null,
            'summary' => 'When vitamin D or calcium is lacking, all four glands work overtime to hold blood calcium up '
                .'and slowly enlarge. The calcium comes from the bones, which soften — rickets in children and '
                .'osteomalacia in adults.',
            'causes' => [
                'Too little time in daylight',
                'A diet low in calcium and vitamin D',
                'Long-term kidney disease',
            ],
            'signs' => [
                'Bone pain and muscle weakness',
                'Bowed legs or slow growth in children',
                'Often no symptoms until the bones are weak',
            ],
            'prevention' => [
                'Spend some time in daylight on most days',
                'Eat calcium-rich foods such as milk, small whole fish, lentils and leafy greens',
                'Ask a doctor about vitamin D supplements if you rarely go outdoors',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'parathyroid-glands-calcium-guardians',
            'title' => 'The Parathyroids: Four Grains of Rice That Guard Your Calcium',
            'description' => 'Turn the thyroid around to find the four parathyroid glands, and learn how their hormone keeps blood calcium steady.',
            'objective' => 'Locate the four parathyroid glands on the thyroid and explain how PTH acts on bone, kidneys and intestine.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Four glands no bigger than grains of rice keep the calcium in your blood almost perfectly steady, every second of your life. They hide where few people would look: behind the thyroid.',
                        'outcomes' => [
                            'Find the thyroid lobes and isthmus, then the four parathyroids behind them.',
                            'Explain how PTH raises blood calcium through bone, kidneys and intestine.',
                            'Explain why neck surgeons must protect these glands.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Start with the thyroid',
                    'payload' => [
                        'instruction' => 'Look from the front. Find the right and left lobes of the thyroid and the isthmus that joins them. The parathyroids are not visible from here.',
                        'structures' => ['thyroid-right-lobe', 'thyroid-left-lobe', 'thyroid-isthmus'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Turn it around',
                    'payload' => [
                        'instruction' => 'Rotate the model to look from behind. On the back of each lobe find an upper (superior) and a lower (inferior) parathyroid gland — four in all.',
                        'structures' => [
                            'right-superior-parathyroid',
                            'right-inferior-parathyroid',
                            'left-superior-parathyroid',
                            'left-inferior-parathyroid',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How PTH raises calcium',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Sensing',
                                'body' => 'Calcium sensors on the gland cells notice even a small fall in blood calcium and trigger PTH release within seconds.',
                            ],
                            [
                                'heading' => 'Bone',
                                'body' => 'PTH signals osteoclasts to dissolve a little bone and release its calcium. The skeleton holds about 99% of the body’s calcium, so it is a huge bank.',
                            ],
                            [
                                'heading' => 'Kidneys and intestine',
                                'body' => 'PTH makes the kidneys keep calcium and activate vitamin D. Active vitamin D makes the small intestine absorb more calcium from food.',
                            ],
                            [
                                'heading' => 'Why surgeons are careful',
                                'body' => 'The glands are tiny and sit right on the thyroid’s back, sharing its arteries. If they are removed or starved of blood, calcium falls and the hands and face tingle and cramp.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'The right-hand pair',
                    'payload' => [
                        'instruction' => 'Select the lobe the right-sided glands sit on, then the upper right gland, then the lower right gland.',
                        'structures' => ['thyroid-right-lobe', 'right-superior-parathyroid', 'right-inferior-parathyroid'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Blood calcium falls slightly. What do the parathyroid glands do?',
                        'reference' => 'parathyroid-glands-calcium-guardians.low-calcium',
                    ],
                    'question' => [
                        'explanation' => 'They release PTH, which draws calcium from bone, makes the kidneys keep calcium and, through active vitamin D, increases absorption from food.',
                        'options' => [
                            ['value' => 'release-pth', 'label' => 'Release more PTH to raise calcium', 'correct' => true],
                            ['value' => 'stop-pth', 'label' => 'Stop releasing PTH'],
                            ['value' => 'release-calcitonin', 'label' => 'Release calcitonin'],
                            ['value' => 'store-calcium', 'label' => 'Store extra calcium inside themselves'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A girl rarely goes outside and drinks almost no milk, yet her blood calcium is normal. Explain what her parathyroids are doing to keep it normal, and what this may be costing her bones.',
                        'placeholder' => 'Where does the calcium come from if not from food?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'parathyroid-glands.spatial.isthmus',
            'type' => 'spatial',
            'question' => 'Find the band of thyroid tissue across the front of the trachea that joins the two lobes.',
            'answer' => 'thyroid-isthmus',
            'difficulty' => 1,
            'explanation' => 'The isthmus marks the front of the thyroid. The parathyroids lie on the opposite, back side of the lobes.',
        ],
        [
            'key' => 'parathyroid-glands.spatial.right-superior',
            'type' => 'spatial',
            'question' => 'Find the upper parathyroid gland on the back of the right thyroid lobe.',
            'answer' => 'right-superior-parathyroid',
            'difficulty' => 2,
            'explanation' => 'The right superior parathyroid sits about halfway up the back of the right lobe, near the level of the cricoid cartilage.',
            'metadata' => ['hint' => 'Turn the model to look from behind.'],
        ],
        [
            'key' => 'parathyroid-glands.spatial.left-inferior',
            'type' => 'spatial',
            'question' => 'Find the lower parathyroid gland on the back of the left thyroid lobe.',
            'answer' => 'left-inferior-parathyroid',
            'difficulty' => 2,
            'explanation' => 'The left inferior parathyroid sits near the lower pole of the left lobe, close to the inferior thyroid artery.',
        ],
        [
            'key' => 'parathyroid-glands.spatial.left-superior',
            'type' => 'spatial',
            'question' => 'Find the upper parathyroid gland on the back of the left thyroid lobe — one of the two glands whose position varies least.',
            'answer' => 'left-superior-parathyroid',
            'difficulty' => 3,
            'explanation' => 'The superior glands move less before birth than the inferior ones, which travel down with the thymus, so their position is more predictable.',
        ],
        [
            'key' => 'parathyroid-glands.mcq.mineral',
            'type' => 'mcq',
            'question' => 'Which mineral in the blood do the parathyroid glands control?',
            'difficulty' => 1,
            'explanation' => 'Calcium. Parathyroid hormone raises blood calcium whenever it starts to fall.',
            'options' => [
                ['value' => 'iron', 'label' => 'Iron'],
                ['value' => 'iodine', 'label' => 'Iodine'],
                ['value' => 'calcium', 'label' => 'Calcium', 'correct' => true],
                ['value' => 'sodium', 'label' => 'Sodium'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.mcq.number',
            'type' => 'mcq',
            'question' => 'How many parathyroid glands do most people have?',
            'difficulty' => 1,
            'explanation' => 'Four: an upper and a lower gland on the back of each thyroid lobe. A few people have three or more than four.',
            'options' => [
                ['value' => 'one', 'label' => 'One'],
                ['value' => 'two', 'label' => 'Two'],
                ['value' => 'four', 'label' => 'Four', 'correct' => true],
                ['value' => 'eight', 'label' => 'Eight'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.mcq.vitamin-d',
            'type' => 'mcq',
            'question' => 'PTH makes the kidneys activate which vitamin, so that the intestine absorbs more calcium?',
            'difficulty' => 2,
            'explanation' => 'Vitamin D. The kidneys convert it into calcitriol, its active form, which increases calcium absorption from food.',
            'options' => [
                ['value' => 'vitamin-a', 'label' => 'Vitamin A'],
                ['value' => 'vitamin-c', 'label' => 'Vitamin C'],
                ['value' => 'vitamin-d', 'label' => 'Vitamin D', 'correct' => true],
                ['value' => 'vitamin-b12', 'label' => 'Vitamin B12'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.mcq.bone-cells',
            'type' => 'mcq',
            'question' => 'Which bone cells does PTH stimulate to dissolve bone and release calcium?',
            'difficulty' => 3,
            'explanation' => 'Osteoclasts. PTH acts on bone-building osteoblasts, which then signal osteoclasts to break down bone and free its calcium.',
            'options' => [
                ['value' => 'osteoclasts', 'label' => 'Osteoclasts', 'correct' => true],
                ['value' => 'osteoblasts', 'label' => 'Osteoblasts'],
                ['value' => 'red-cells', 'label' => 'Red blood cells'],
                ['value' => 'chondrocytes', 'label' => 'Cartilage cells (chondrocytes)'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.mcq.scenario-surgery',
            'type' => 'mcq',
            'question' => 'Two days after an operation to remove her thyroid, a woman feels tingling around her lips and her fingers cramp. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'Her parathyroids, on the back of the thyroid, were probably injured or lost their blood supply. Without PTH, blood calcium falls and nerves fire too easily.',
            'options' => [
                ['value' => 'low-calcium', 'label' => 'Her parathyroids were injured, so blood calcium has fallen', 'correct' => true],
                ['value' => 'too-much-thyroxine', 'label' => 'She has too much thyroid hormone'],
                ['value' => 'high-sugar', 'label' => 'Her blood sugar is too high'],
                ['value' => 'adrenaline', 'label' => 'Her adrenal glands are releasing adrenaline'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.mcq.scenario-stones',
            'type' => 'mcq',
            'question' => 'A 50-year-old woman has had three kidney stones in two years. Tests show high blood calcium and high PTH. What is the most likely explanation?',
            'difficulty' => 3,
            'explanation' => 'High PTH together with high calcium means a gland is ignoring feedback — usually a benign parathyroid adenoma. The extra calcium passes into the urine and forms stones.',
            'options' => [
                ['value' => 'adenoma', 'label' => 'A parathyroid adenoma is releasing PTH even though calcium is high', 'correct' => true],
                ['value' => 'water', 'label' => 'She drinks too much water'],
                ['value' => 'glands-removed', 'label' => 'Her parathyroid glands have been removed'],
                ['value' => 'low-vitamin-d', 'label' => 'She is short of vitamin D'],
            ],
        ],
        [
            'key' => 'parathyroid-glands.short.hormone',
            'type' => 'short_answer',
            'question' => 'Name the hormone released by the parathyroid glands.',
            'difficulty' => 1,
            'explanation' => 'Parathyroid hormone (PTH), also called parathormone.',
            'metadata' => [
                'rubric' => ['accepted' => ['parathyroid hormone', 'parathormone', 'pth']],
            ],
        ],
        [
            'key' => 'parathyroid-glands.short.kidney',
            'type' => 'short_answer',
            'question' => 'Which organ turns vitamin D into its active form when PTH tells it to?',
            'difficulty' => 2,
            'explanation' => 'The kidneys. Active vitamin D (calcitriol) then helps the small intestine absorb calcium.',
            'metadata' => [
                'rubric' => ['accepted' => ['kidney', 'renal']],
                'hint' => 'It is the same organ that makes urine.',
            ],
        ],
    ],

];

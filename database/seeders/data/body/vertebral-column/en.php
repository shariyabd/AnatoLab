<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Vertebral column — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/vertebral-column.glb (BodyParts3D).
| The coccyx is not in the model, so it has no structure here.
*/

return [

    'organ' => [
        'name' => 'Vertebral Column',
        'scientific_name' => 'Columna vertebralis',
        'system' => 'musculoskeletal',
        'tagline' => 'A flexible pillar that guards a nerve highway',
        'description' => 'A stack of 33 vertebrae in five regions — cervical, thoracic, lumbar, sacral and '
            .'coccygeal — with cushioning discs between the movable ones. It holds up the head and trunk, lets '
            .'the body bend and twist, and encloses the spinal cord in a bony tunnel.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Vertebrae', 'value' => '33 at birth: 7 cervical, 12 thoracic, 5 lumbar, 5 sacral and about 4 coccygeal'],
            ['icon' => 'activity', 'label' => 'Curves', 'value' => 'Four: neck and lower back curve forward, chest and sacrum curve backward'],
            ['icon' => 'ruler', 'label' => 'Discs', 'value' => '23 intervertebral discs, about a quarter of the column’s length above the sacrum'],
            ['icon' => 'shield', 'label' => 'Protects', 'value' => 'The spinal cord and the roots of the spinal nerves'],
            ['icon' => 'clock', 'label' => 'Daily height change', 'value' => 'You are about 1–2 cm shorter in the evening than in the morning'],
        ],
        'did_you_know' => 'A giraffe and a human both have seven neck vertebrae. The giraffe’s are simply much '
            .'longer — almost every mammal, from a mouse to a whale, has exactly seven.',
        'medical_importance' => 'Back pain is one of the most common reasons for missing school and work worldwide, '
            .'and most of it comes from strained muscles and joints rather than serious disease. The anatomy '
            .'matters when it is serious: a bulging lumbar disc can press on a nerve root and send pain down the '
            .'leg, and an injury to the neck can damage the spinal cord and cause paralysis. That is why an '
            .'injured person’s neck is kept still until it has been checked.',
    ],

    'structures' => [
        [
            'slug' => 'atlas',
            'name' => 'Atlas (C1)',
            'taTerm' => 'Atlas',
            'node' => 'vertebral-column__atlas',
            'description' => 'The first cervical vertebra, a ring of bone with no body, named after the Greek giant who held up the sky.',
            'function' => 'Carries the skull. The occipital condyles rock on its upper surfaces when you nod "yes".',
            'location' => 'Top of the neck, directly under the skull.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'axis',
            'name' => 'Axis (C2)',
            'taTerm' => 'Axis',
            'node' => 'vertebral-column__axis',
            'description' => 'The second cervical vertebra, with a tooth-like peg, the dens, pointing up into the ring of the atlas.',
            'function' => 'Acts as a pivot: the atlas and the skull turn around the dens when you shake your head "no".',
            'location' => 'Just below the atlas, at the upper neck.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cervical-vertebrae',
            'name' => 'Cervical vertebrae (C3–C7)',
            'taTerm' => 'Vertebrae cervicales',
            'node' => 'vertebral-column__cervical-vertebrae',
            'description' => 'The small, light vertebrae of the neck, each with a hole in each side for an artery to the brain.',
            'function' => 'Support the head and give the neck its wide range of movement. The long spine of C7 is the '
                .'bump you can feel at the base of the neck.',
            'location' => 'The neck, between the axis and the first thoracic vertebra.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thoracic-vertebrae',
            'name' => 'Thoracic vertebrae (T1–T12)',
            'taTerm' => 'Vertebrae thoracicae',
            'node' => 'vertebral-column__thoracic-vertebrae',
            'description' => 'Twelve medium-sized vertebrae with joint surfaces for the ribs and long spines that point downward.',
            'function' => 'Anchor the ribs and form the back of the rib cage. They allow twisting but little bending, '
                .'which keeps the chest stable.',
            'location' => 'Upper and middle back, behind the chest.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'lumbar-vertebrae',
            'name' => 'Lumbar vertebrae (L1–L5)',
            'taTerm' => 'Vertebrae lumbales',
            'node' => 'vertebral-column__lumbar-vertebrae',
            'description' => 'The five largest movable vertebrae, with thick, kidney-shaped bodies.',
            'function' => 'Carry the weight of the whole upper body and allow the lower back to bend forward and backward.',
            'location' => 'Lower back, between the rib cage and the pelvis.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'sacrum',
            'name' => 'Sacrum',
            'taTerm' => 'Os sacrum',
            'node' => 'vertebral-column__sacrum',
            'description' => 'A triangular bone formed by five vertebrae that fuse together between about 16 and 30 years of age.',
            'function' => 'Wedges between the two hip bones at the sacroiliac joints, passing the weight of the trunk '
                .'to the pelvis and legs. Nerves to the pelvis and legs leave through its holes.',
            'location' => 'Base of the spine, at the back of the pelvis, above the coccyx.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cervical-discs',
            'name' => 'Cervical intervertebral discs',
            'taTerm' => 'Discus intervertebralis',
            'node' => 'vertebral-column__cervical-discs',
            'description' => 'Discs of fibrocartilage between the neck vertebrae, from C2–C3 downward. There is no disc between the skull, atlas and axis.',
            'function' => 'Cushion the neck vertebrae and allow them to tilt and turn smoothly.',
            'location' => 'Between the bodies of the neck vertebrae, from C2 to T1.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'thoracic-discs',
            'name' => 'Thoracic intervertebral discs',
            'taTerm' => 'Discus intervertebralis',
            'node' => 'vertebral-column__thoracic-discs',
            'description' => 'The thinnest discs of the column, between the thoracic vertebrae.',
            'function' => 'Absorb small shocks while the ribs keep this region fairly stiff.',
            'location' => 'Between the bodies of the thoracic vertebrae, behind the chest.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'lumbar-discs',
            'name' => 'Lumbar intervertebral discs',
            'taTerm' => 'Discus intervertebralis',
            'node' => 'vertebral-column__lumbar-discs',
            'description' => 'The thickest discs, each a tough outer ring (annulus fibrosus) around a soft, jelly-like core (nucleus pulposus).',
            'function' => 'Take the greatest loads in the body when you sit, bend and lift, spreading pressure evenly '
                .'over the vertebrae.',
            'location' => 'Between the lumbar vertebrae and between L5 and the sacrum.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The vertebral column is a pillar made of many small pieces, so it can be strong and '
            .'flexible at the same time. Each vertebra has a solid body at the front that carries weight, and a '
            .'bony arch at the back. Stacked together, the arches form the vertebral canal, a protected tunnel '
            .'for the spinal cord. Between the bodies sit the discs: a tough outer ring wrapped around a soft, '
            .'watery core that spreads pressure like a small water cushion. Each joint moves only a little, but '
            .'added together they let you touch your toes or look over your shoulder. The four gentle curves turn '
            .'the column into a spring that soaks up the jolt of every step. Muscles and ligaments running along '
            .'its length hold it upright, like the ropes that keep a tent pole steady.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Good posture', 'detail' => 'Keep the natural curves: sit back in your chair with your screen at eye level instead of hunching over.'],
            ['icon' => 'weight', 'title' => 'Lifting with your legs', 'detail' => 'Bend your knees, keep the load close and your back straight; let the strong leg muscles do the work.'],
            ['icon' => 'heart', 'title' => 'Strong core and back muscles', 'detail' => 'Swimming, walking, yoga and games strengthen the muscles that hold the column steady.'],
            ['icon' => 'droplet', 'title' => 'Water, calcium and vitamin D', 'detail' => 'Discs are mostly water, and vertebrae need calcium and vitamin D to stay dense.'],
            ['icon' => 'moon', 'title' => 'Sleep on a supportive surface', 'detail' => 'At night the discs soak up water again; a firm mattress keeps the spine in line while they do.'],
            ['icon' => 'weight', 'title' => 'A school bag on both shoulders', 'detail' => 'Carry a bag with both straps and keep it under about a tenth of your body weight.'],
        ],
        'harms' => [
            ['icon' => 'hourglass', 'title' => 'Long hours of slouching', 'detail' => 'Bending the head down over a phone for hours puts several times the normal load on the neck.'],
            ['icon' => 'alert', 'title' => 'Lifting with a bent back', 'detail' => 'Bending and twisting while lifting squeezes the lumbar discs and can make one bulge.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking narrows the tiny vessels that feed the discs, so they dry out and wear earlier.'],
            ['icon' => 'x-circle', 'title' => 'Inactivity and excess weight', 'detail' => 'Weak back muscles and extra body weight put the load on the discs and joints instead.'],
            ['icon' => 'zap', 'title' => 'Diving into shallow water and road accidents', 'detail' => 'A sudden force on the head can break the neck vertebrae and injure the spinal cord.'],
        ],
        'communication' => [
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'mechanical', 'message' => 'The spinal cord runs through my vertebral canal; I keep it in a bony tunnel and let its 31 pairs of nerves out between my vertebrae.'],
            ['partner' => 'Skull', 'organ' => 'skull', 'channel' => 'mechanical', 'message' => 'My atlas carries the skull, and my axis lets it turn, so every nod and shake of the head happens on my top two vertebrae.'],
            ['partner' => 'Pelvis', 'organ' => 'pelvis', 'channel' => 'mechanical', 'message' => 'My sacrum wedges into the pelvis and hands the weight of the whole upper body to the hip bones and legs.'],
            ['partner' => 'Rib cage', 'organ' => 'rib-cage', 'channel' => 'mechanical', 'message' => 'Each rib hinges on one of my thoracic vertebrae, so I move a little every time you breathe.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Stretch receptors in my joints and muscles report my position through the spinal nerves, so the brain can keep you balanced and upright.'],
        ],
        'narration' => 'I am your vertebral column, a tower of thirty-three bones that holds you upright. I am '
            .'strong enough to carry your whole upper body, yet flexible enough to let you bend, twist and dance. '
            .'Between my bones sit soft discs, like little water cushions, and my four gentle curves act as a '
            .'spring that absorbs every step you take. Most importantly, I guard your spinal cord, the highway that '
            .'carries every message between your brain and your body. You are a little taller in the morning '
            .'than at night, because my discs soak up water while you sleep. Help me by sitting tall, lifting '
            .'with your knees bent, and taking a break from your phone every half hour.',
        'daily_numbers' => [
            ['label' => 'Height lost by evening as the discs flatten', 'value' => 'About 1–2 cm, regained overnight'],
            ['label' => 'Load on the neck when looking down at a phone', 'value' => 'Up to about 27 kg instead of about 5 kg'],
            ['label' => 'Pairs of spinal nerves leaving between the vertebrae', 'value' => '31'],
            ['label' => 'Water in a young, healthy disc core', 'value' => 'About 80%'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'herniated-disc',
            'name' => 'Herniated (slipped) disc',
            'category' => 'injury',
            'visual_preset' => 'swelling',
            'intensity' => 0.6,
            'target_structure' => 'vertebral-column__lumbar-discs',
            'summary' => 'The soft core of a disc pushes through a tear in its outer ring and bulges backward, where '
                .'it can press on a spinal nerve. It happens most often in the lower back, at the discs above and below L5.',
            'causes' => [
                'Lifting heavy loads with a bent, twisted back',
                'Wear of the disc with age',
                'Excess body weight and weak back muscles',
                'Smoking, which starves the disc of nutrients',
            ],
            'signs' => [
                'Low back pain',
                'Sharp pain shooting down the back of one leg (sciatica)',
                'Numbness, tingling or weakness in the leg or foot',
                'Rarely, loss of bladder or bowel control, which needs emergency care',
            ],
            'prevention' => [
                'Lift with bent knees and a straight back, keeping the load close',
                'Keep the back and core muscles strong',
                'Keep a healthy weight and do not smoke',
            ],
        ],
        [
            'slug' => 'vertebral-osteoporosis',
            'name' => 'Osteoporosis of the vertebrae',
            'category' => 'ageing',
            'visual_preset' => 'demineralisation',
            'intensity' => 0.6,
            'target_structure' => 'vertebral-column__thoracic-vertebrae',
            'summary' => 'With age the vertebrae lose mineral and become porous. A weakened vertebral body can '
                .'collapse under ordinary loads — a compression fracture — so the person gets shorter and the '
                .'upper back rounds forward.',
            'causes' => [
                'Ageing, especially in women after menopause',
                'Too little calcium, vitamin D and exercise during life',
                'Smoking, heavy drinking and long-term steroid medicines',
            ],
            'signs' => [
                'Loss of height over the years',
                'A rounded, stooped upper back',
                'Sudden back pain after a small strain or cough',
            ],
            'prevention' => [
                'Build peak bone strength in your teens and twenties with exercise and a calcium-rich diet',
                'Get enough vitamin D from sunlight and food',
                'Avoid smoking and heavy drinking',
            ],
        ],
        [
            'slug' => 'cervical-spondylosis',
            'name' => 'Cervical spondylosis',
            'category' => 'ageing',
            'visual_preset' => 'thinning',
            'intensity' => 0.5,
            'target_structure' => 'vertebral-column__cervical-discs',
            'summary' => 'Age-related wear of the neck: the cervical discs dry out and become thinner, and small '
                .'bony spurs grow on the vertebrae. It is very common after 40, and many people have no symptoms.',
            'causes' => [
                'Normal ageing of the discs',
                'Years of poor posture, such as bending the head down for long periods',
                'Previous neck injuries and heavy overhead work',
            ],
            'signs' => [
                'A stiff, aching neck',
                'Headaches starting at the back of the head',
                'Pain, tingling or weakness in the arms if a nerve is pressed',
            ],
            'prevention' => [
                'Keep screens at eye level and take regular breaks',
                'Do gentle neck-strengthening and stretching exercises',
                'See a doctor if arm weakness or numbness develops',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'vertebral-column-regions-and-curves',
            'title' => 'The Vertebral Column: Regions, Discs and Curves',
            'description' => 'Travel down the spine from the atlas to the sacrum, meet the discs between the vertebrae, and see why a curved column is stronger than a straight one.',
            'objective' => 'Identify the regions of the vertebral column and explain how its discs and curves protect it.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The vertebral column has to do two opposite things: be strong enough to carry your weight and flexible enough to let you move. Its regions, discs and curves are how it manages both.',
                        'outcomes' => [
                            'Name the regions of the column and how many vertebrae each has.',
                            'Explain what the atlas and the axis do.',
                            'Describe how the discs and curves protect the column.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The top two',
                    'payload' => [
                        'instruction' => 'Find the atlas, the ring-shaped first vertebra that carries the skull, and the axis just below it, with its upward-pointing peg.',
                        'structures' => ['atlas', 'axis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Five regions',
                    'payload' => [
                        'instruction' => 'Move down the column. Find the rest of the cervical vertebrae in the neck, the thoracic vertebrae behind the chest, the large lumbar vertebrae of the lower back, and the triangular sacrum at the base.',
                        'structures' => ['cervical-vertebrae', 'thoracic-vertebrae', 'lumbar-vertebrae', 'sacrum'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Discs and curves',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Bigger towards the bottom',
                                'body' => 'Each vertebra down the column carries more weight than the one above, so the bodies grow larger from the neck to the lower back. The sacrum then passes all that weight to the pelvis.',
                            ],
                            [
                                'heading' => 'A water cushion between bones',
                                'body' => 'Each disc has a tough ring of fibrocartilage, the annulus fibrosus, around a soft, jelly-like core, the nucleus pulposus. When you press on the column, the core spreads the pressure evenly over the ring.',
                            ],
                            [
                                'heading' => 'Four curves make a spring',
                                'body' => 'Seen from the side, the neck and lower back curve forward and the chest and sacral regions curve backward. A curved column bends slightly and springs back with each step, so it absorbs shocks far better than a straight rod.',
                            ],
                            [
                                'heading' => 'A tunnel for the cord',
                                'body' => 'The arches of the vertebrae line up to form the vertebral canal, which protects the spinal cord. Spinal nerves leave through gaps between neighbouring vertebrae.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the discs down',
                    'payload' => [
                        'instruction' => 'Select the groups of discs from the neck to the lower back, and notice how they get thicker as the load increases.',
                        'structures' => ['cervical-discs', 'thoracic-discs', 'lumbar-discs'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which region of the vertebral column has the largest movable vertebrae?',
                        'reference' => 'vertebral-column-regions-and-curves.lumbar',
                    ],
                    'question' => [
                        'explanation' => 'The five lumbar vertebrae have the biggest bodies of all the movable vertebrae, because they carry the weight of the whole upper body.',
                        'options' => [
                            ['value' => 'cervical', 'label' => 'Cervical'],
                            ['value' => 'thoracic', 'label' => 'Thoracic'],
                            ['value' => 'lumbar', 'label' => 'Lumbar', 'correct' => true],
                            ['value' => 'atlas', 'label' => 'The atlas and axis'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Astronauts come back from months in space up to 5 cm taller, and lose the extra height within days of landing. Using what you know about discs, explain why.',
                        'placeholder' => 'What squeezes water out of the discs on Earth, and what is missing in space?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'vertebral-column.spatial.atlas',
            'type' => 'spatial',
            'question' => 'Find the first vertebra, the ring of bone that carries the skull.',
            'answer' => 'atlas',
            'difficulty' => 1,
            'explanation' => 'The atlas (C1) has no body; it is a ring on which the skull rocks when you nod.',
        ],
        [
            'key' => 'vertebral-column.spatial.lumbar-vertebrae',
            'type' => 'spatial',
            'question' => 'Find the vertebrae of the lower back, which carry the weight of the whole upper body.',
            'answer' => 'lumbar-vertebrae',
            'difficulty' => 1,
            'explanation' => 'The five lumbar vertebrae (L1–L5) are the largest movable vertebrae.',
        ],
        [
            'key' => 'vertebral-column.spatial.axis',
            'type' => 'spatial',
            'question' => 'Find the vertebra with a peg, the dens, around which the head turns when you shake it "no".',
            'answer' => 'axis',
            'difficulty' => 2,
            'explanation' => 'The axis (C2) has the dens, which points up into the ring of the atlas and acts as a pivot.',
            'metadata' => ['hint' => 'It is the second vertebra from the top.'],
        ],
        [
            'key' => 'vertebral-column.spatial.lumbar-discs',
            'type' => 'spatial',
            'question' => 'Find the discs that most often bulge and press on the nerves to the legs.',
            'answer' => 'lumbar-discs',
            'difficulty' => 2,
            'explanation' => 'The lumbar discs carry the heaviest loads. Most slipped discs happen at L4–L5 or L5–S1.',
        ],
        [
            'key' => 'vertebral-column.mcq.cervical-count',
            'type' => 'mcq',
            'question' => 'How many cervical (neck) vertebrae do humans have?',
            'difficulty' => 1,
            'explanation' => 'Seven, the same number as nearly every mammal, including the giraffe.',
            'options' => [
                ['value' => '5', 'label' => '5'],
                ['value' => '7', 'label' => '7', 'correct' => true],
                ['value' => '12', 'label' => '12'],
                ['value' => '33', 'label' => '33'],
            ],
        ],
        [
            'key' => 'vertebral-column.mcq.nucleus',
            'type' => 'mcq',
            'question' => 'What is the soft, jelly-like centre of an intervertebral disc called?',
            'difficulty' => 2,
            'explanation' => 'The nucleus pulposus. It is surrounded by the tough fibrous ring, the annulus fibrosus.',
            'options' => [
                ['value' => 'nucleus-pulposus', 'label' => 'Nucleus pulposus', 'correct' => true],
                ['value' => 'annulus-fibrosus', 'label' => 'Annulus fibrosus'],
                ['value' => 'bone-marrow', 'label' => 'Bone marrow'],
                ['value' => 'spinal-cord', 'label' => 'Spinal cord'],
            ],
        ],
        [
            'key' => 'vertebral-column.mcq.canal',
            'type' => 'mcq',
            'question' => 'What runs through the vertebral canal?',
            'difficulty' => 1,
            'explanation' => 'The spinal cord, protected by the bony arches of the vertebrae.',
            'options' => [
                ['value' => 'aorta', 'label' => 'The aorta'],
                ['value' => 'oesophagus', 'label' => 'The oesophagus'],
                ['value' => 'spinal-cord', 'label' => 'The spinal cord', 'correct' => true],
                ['value' => 'trachea', 'label' => 'The trachea'],
            ],
        ],
        [
            'key' => 'vertebral-column.mcq.curves',
            'type' => 'mcq',
            'question' => 'Why does the vertebral column have curves instead of being straight?',
            'difficulty' => 2,
            'explanation' => 'The curves let the column act like a spring, absorbing shocks and keeping the head balanced over the pelvis.',
            'options' => [
                ['value' => 'spring', 'label' => 'They act like a spring to absorb shocks', 'correct' => true],
                ['value' => 'room', 'label' => 'They make room for the stomach'],
                ['value' => 'age', 'label' => 'They are caused by ageing'],
                ['value' => 'lighter', 'label' => 'They make the vertebrae lighter'],
            ],
        ],
        [
            'key' => 'vertebral-column.mcq.scenario-lifting',
            'type' => 'mcq',
            'question' => 'Rafi lifts a heavy sack of rice by bending at the waist with straight legs and twisting to put it down. He feels a sharp pain in his lower back that later shoots down his left leg. What has most likely happened?',
            'difficulty' => 3,
            'explanation' => 'Bending and twisting under load squeezes the lumbar discs unevenly. The core of one disc has probably pushed through its outer ring and is pressing on a nerve root that runs to the leg (sciatica).',
            'options' => [
                ['value' => 'disc', 'label' => 'A lumbar disc has bulged and is pressing on a nerve', 'correct' => true],
                ['value' => 'rib', 'label' => 'He has broken a floating rib'],
                ['value' => 'cramp', 'label' => 'He has a cramp in his calf'],
                ['value' => 'kidney', 'label' => 'He has a kidney stone'],
            ],
        ],
        [
            'key' => 'vertebral-column.mcq.scenario-diving',
            'type' => 'mcq',
            'question' => 'A boy dives headfirst into a shallow pond and cannot move his arms or legs afterwards. Which part of his vertebral column is most likely injured?',
            'difficulty' => 3,
            'explanation' => 'Hitting the bottom head-first forces the neck to bend violently, breaking cervical vertebrae and injuring the spinal cord. Damage in the neck can affect all four limbs, which is why an injured person’s neck must be kept still.',
            'options' => [
                ['value' => 'cervical', 'label' => 'The cervical vertebrae', 'correct' => true],
                ['value' => 'lumbar', 'label' => 'The lumbar vertebrae'],
                ['value' => 'sacrum', 'label' => 'The sacrum'],
                ['value' => 'coccyx', 'label' => 'The coccyx'],
            ],
        ],
        [
            'key' => 'vertebral-column.short.cord',
            'type' => 'short_answer',
            'question' => 'What important nerve structure does the vertebral column protect?',
            'difficulty' => 1,
            'explanation' => 'The spinal cord, which carries messages between the brain and the body.',
            'metadata' => [
                'rubric' => ['accepted' => ['spinal cord', 'cord']],
            ],
        ],
        [
            'key' => 'vertebral-column.short.disc',
            'type' => 'short_answer',
            'question' => 'What is the name of the cushioning pad between two vertebrae?',
            'difficulty' => 2,
            'explanation' => 'An intervertebral disc, made of fibrocartilage with a soft core.',
            'metadata' => [
                'rubric' => ['accepted' => ['disc', 'disk']],
            ],
        ],
    ],

];

<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Lymphatic system — English source (handover 19, lane B5-LYMPH-IMMUNE).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones public/models/bp3d/manifest.json lists for
| models/bp3d/organs/lymphatic-system.glb. Lymph nodes are hundreds of
| distributed structures, so they are taught as the regional groups the model
| shows (docs/organ-taxonomy.md §3.3).
*/

return [

    'organ' => [
        'name' => 'Lymphatic System',
        'scientific_name' => 'Systema lymphoideum',
        'system' => 'lymphatic',
        'tagline' => 'The body’s drainage and defence network',
        'description' => 'A one-way network of thin vessels, lymph nodes and lymphoid organs that runs alongside '
            .'the blood vessels. It collects the fluid that leaks out of the capillaries, filters it through lymph '
            .'nodes where immune cells check it for germs, and returns it to the blood at the base of the neck.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Throughout the body, with node clusters in the neck, armpits, chest, abdomen and groin'],
            ['icon' => 'layers', 'label' => 'Lymph nodes', 'value' => 'About 600 in an adult'],
            ['icon' => 'droplet', 'label' => 'Lymph returned', 'value' => 'About 3 litres a day'],
            ['icon' => 'ruler', 'label' => 'Largest vessel', 'value' => 'The thoracic duct, about 38–45 cm long'],
            ['icon' => 'activity', 'label' => 'Its pump', 'value' => 'None — muscles, breathing and one-way valves move the lymph'],
            ['icon' => 'shield', 'label' => 'Lymphoid organs', 'value' => 'Lymph nodes, spleen, thymus, tonsils and bone marrow'],
        ],
        'did_you_know' => 'The lymphatic system has no heart of its own. Lymph moves only when you move: every step '
            .'squeezes the vessels in your legs, and every breath helps draw lymph up the thoracic duct. That is why '
            .'feet and ankles swell after a long, still bus journey.',
        'medical_importance' => 'Swollen lymph nodes are one of the first signs doctors check for, because they '
            .'show where the body is fighting an infection or where a cancer may be spreading. In Bangladesh, '
            .'tuberculosis of the neck nodes is common, and in some northern districts lymphatic filariasis, a '
            .'mosquito-borne worm infection, blocks lymph vessels and causes severe swelling of the legs. '
            .'Lymphomas are cancers that start in the lymphocytes of this system.',
    ],

    'structures' => [
        [
            'slug' => 'thoracic-duct',
            'name' => 'Thoracic duct',
            'taTerm' => 'Ductus thoracicus',
            'node' => 'lymphatic-system__thoracic-duct',
            'description' => 'The largest lymph vessel in the body, a thin tube about 38–45 cm long.',
            'function' => 'Carries lymph from both legs, the pelvis, the abdomen, the left side of the chest, the '
                .'left arm and the left side of the head — about three quarters of the body — into the blood.',
            'location' => 'Starts at the cisterna chyli in the upper abdomen, passes through the diaphragm beside the aorta, climbs '
                .'in front of the spine and empties where the left internal jugular and left subclavian veins meet.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-lymphatic-duct',
            'name' => 'Right lymphatic duct',
            'taTerm' => 'Ductus lymphaticus dexter',
            'node' => 'lymphatic-system__right-lymphatic-duct',
            'description' => 'A very short lymph vessel, only about 1–2 cm long, at the root of the neck on the right.',
            'function' => 'Returns lymph from the right side of the head and neck, the right arm and the right side '
                .'of the chest — about one quarter of the body — into the blood.',
            'location' => 'Right side of the root of the neck, emptying where the right internal jugular and right subclavian veins meet.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cisterna-chyli',
            'name' => 'Cisterna chyli',
            'taTerm' => 'Cisterna chyli',
            'node' => 'lymphatic-system__cisterna-chyli',
            'description' => 'A small, sac-like widening at the start of the thoracic duct.',
            'function' => 'Collects lymph from the legs and pelvis, and milky, fat-rich lymph called chyle from the '
                .'intestine, before it flows up the thoracic duct.',
            'location' => 'Upper abdomen, in front of the first and second lumbar vertebrae, just to the right of the aorta.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'lymphatic-trunks',
            'name' => 'Jugular and lumbar lymphatic trunks',
            'taTerm' => 'Trunci jugulares et lumbales',
            'node' => 'lymphatic-system__lymphatic-trunks',
            'description' => 'Large collecting vessels formed where many smaller lymph vessels join.',
            'function' => 'The jugular trunks carry lymph down from the head and neck; the lumbar trunks carry lymph '
                .'up from the legs, pelvis and kidneys into the cisterna chyli.',
            'location' => 'Jugular trunks run beside the internal jugular veins in the neck; lumbar trunks lie beside the aorta on the back wall of the abdomen.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'cervical-lymph-nodes',
            'name' => 'Cervical and submandibular lymph nodes',
            'taTerm' => 'Nodi lymphoidei cervicales et submandibulares',
            'node' => 'lymphatic-system__cervical-lymph-nodes',
            'description' => 'Chains of bean-shaped lymph nodes along the sides of the neck and under the jaw.',
            'function' => 'Filter lymph from the scalp, face, mouth, nose, throat and tonsils. They swell and become '
                .'tender during a sore throat or a tooth infection.',
            'location' => 'Under the lower jaw and down both sides of the neck, along the large veins.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'axillary-lymph-nodes',
            'name' => 'Axillary and cubital lymph nodes',
            'taTerm' => 'Nodi lymphoidei axillares et cubitales',
            'node' => 'lymphatic-system__axillary-lymph-nodes',
            'description' => 'About 20–40 lymph nodes in each armpit, with a small group at the inner side of the elbow.',
            'function' => 'Filter lymph from the arm, the hand, the chest wall and most of the breast. Breast cancer '
                .'often spreads to these nodes first.',
            'location' => 'Deep in the fat of each armpit; the cubital nodes lie just above the elbow on the inner side of the arm.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'mediastinal-lymph-nodes',
            'name' => 'Mediastinal lymph nodes',
            'taTerm' => 'Nodi lymphoidei mediastinales',
            'node' => 'lymphatic-system__mediastinal-lymph-nodes',
            'description' => 'Lymph nodes in the middle of the chest, around the windpipe, the bronchi and the heart.',
            'function' => 'Filter lymph from the lungs, the heart and the oesophagus. They enlarge in tuberculosis, '
                .'in lung cancer and in some lymphomas.',
            'location' => 'Centre of the chest between the two lungs, clustered around the trachea and the main bronchi.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'abdominal-lymph-nodes',
            'name' => 'Abdominal and pelvic lymph nodes (para-aortic, mesenteric, iliac)',
            'taTerm' => 'Nodi lymphoidei abdominis et pelvis',
            'node' => 'lymphatic-system__abdominal-lymph-nodes',
            'description' => 'Hundreds of lymph nodes in the abdomen and pelvis: along the aorta, in the mesentery of the gut and along the iliac vessels.',
            'function' => 'Filter lymph from the intestine, kidneys and pelvic organs, including the bladder, uterus, '
                .'ovaries and testes. The mesenteric nodes also handle fat-rich chyle from the gut.',
            'location' => 'Back wall of the abdomen beside the aorta, in the fan-shaped mesentery holding the intestine, and along the vessels of the pelvis.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'inguinal-lymph-nodes',
            'name' => 'Inguinal lymph nodes',
            'taTerm' => 'Nodi lymphoidei inguinales',
            'node' => 'lymphatic-system__inguinal-lymph-nodes',
            'description' => 'A group of lymph nodes in the groin, just below the crease between the thigh and the abdomen.',
            'function' => 'Filter lymph from the leg and foot, the buttock, the lower abdominal wall and the external '
                .'genitals. A cut or infection on the foot can make them swell.',
            'location' => 'Top of the front of each thigh, just below the inguinal ligament in the groin.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'popliteal-lymph-nodes',
            'name' => 'Popliteal lymph nodes',
            'taTerm' => 'Nodi lymphoidei poplitei',
            'node' => 'lymphatic-system__popliteal-lymph-nodes',
            'description' => 'A small group of lymph nodes in the fat behind the knee.',
            'function' => 'Filter lymph from the outer side of the foot and the deep tissues of the lower leg before it '
                .'travels on to the inguinal nodes.',
            'location' => 'Deep in the hollow at the back of each knee (the popliteal fossa).',
            'difficulty' => 2,
        ],
        [
            'slug' => 'upper-limb-lymphatic-vessels',
            'name' => 'Upper-limb lymphatic vessels',
            'taTerm' => 'Vasa lymphatica membri superioris',
            'node' => 'lymphatic-system__upper-limb-lymphatic-vessels',
            'description' => 'Thin, valved lymph vessels that run up the arm from the fingers.',
            'function' => 'Collect fluid from the hand and arm and carry it to the axillary nodes. Their one-way valves '
                .'stop lymph from flowing back down.',
            'location' => 'Just under the skin and alongside the deep veins of the arm, from the fingertips to the armpit.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lower-limb-lymphatic-vessels',
            'name' => 'Lower-limb lymphatic vessels',
            'taTerm' => 'Vasa lymphatica membri inferioris',
            'node' => 'lymphatic-system__lower-limb-lymphatic-vessels',
            'description' => 'Thin, valved lymph vessels that run up the leg from the toes.',
            'function' => 'Collect fluid from the foot and leg and carry it upwards against gravity to the popliteal and '
                .'inguinal nodes, helped by the squeeze of the calf muscles as you walk.',
            'location' => 'Just under the skin and alongside the deep veins of the leg, from the toes to the groin.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'spleen',
            'name' => 'Spleen',
            'taTerm' => 'Splen',
            'node' => 'lymphatic-system__spleen',
            'description' => 'The largest lymphoid organ, about the size of a fist.',
            'function' => 'Filters blood rather than lymph: it removes worn-out red cells and its lymphocytes catch '
                .'germs travelling in the bloodstream.',
            'location' => 'Upper left abdomen, behind the stomach, against the 9th–11th ribs.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thymus',
            'name' => 'Thymus',
            'taTerm' => 'Thymus',
            'node' => 'lymphatic-system__thymus',
            'description' => 'A two-lobed gland in the upper chest where T lymphocytes are trained.',
            'function' => 'Teaches young T cells to recognise germs without attacking the body’s own tissues. It is '
                .'largest around puberty and is later replaced by fat.',
            'location' => 'Upper chest, behind the sternum and in front of the heart.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'Blood pushes fluid out of the thin capillary walls to bathe every cell — around 20 '
            .'litres a day. Most of it seeps back into the blood, but about 3 litres stay behind in the tissues. '
            .'Tiny, dead-end lymph capillaries soak up this extra fluid, and once it is inside them it is called '
            .'lymph. The lymph flows into larger vessels with one-way valves. There is no pump: the squeeze of '
            .'working muscles, the pull of each breath and the gentle beating of the vessel walls push it '
            .'onwards. On the way it passes through lymph nodes, bean-shaped filters packed with lymphocytes and '
            .'macrophages that trap germs, cancer cells and debris. Lymph from the gut also carries absorbed fat, '
            .'which turns it milky. Finally, the thoracic duct and the right lymphatic duct pour the cleaned lymph '
            .'back into large veins at the base of the neck, so the blood never runs short of fluid.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular movement', 'detail' => 'Walking, cycling and play squeeze the lymph vessels in your limbs; after long sitting, stand up and stretch.'],
            ['icon' => 'lungs', 'title' => 'Deep breathing', 'detail' => 'Each deep breath changes the pressure in the chest and draws lymph up the thoracic duct.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Lymph is mostly water; staying hydrated keeps it flowing freely.'],
            ['icon' => 'shield', 'title' => 'Clean skin and quick care of cuts', 'detail' => 'Washing and covering cuts, and keeping feet clean and dry, stops germs from entering the lymph vessels.'],
            ['icon' => 'moon', 'title' => 'Mosquito protection', 'detail' => 'Sleeping under a net and joining mass drug campaigns protects against filarial worms that block lymph vessels.'],
            ['icon' => 'weight', 'title' => 'A healthy weight', 'detail' => 'Excess body fat presses on lymph vessels and slows drainage, especially from the legs.'],
        ],
        'harms' => [
            ['icon' => 'clock', 'title' => 'Sitting still for hours', 'detail' => 'Without muscle movement, lymph pools in the legs, and the feet and ankles swell.'],
            ['icon' => 'dna', 'title' => 'Filarial worms', 'detail' => 'Spread by mosquito bites, these worms live in lymph vessels and block them, causing lymphoedema and elephantiasis.'],
            ['icon' => 'alert', 'title' => 'Tuberculosis', 'detail' => 'TB bacteria often settle in the neck nodes, which swell into firm, painless lumps that can burst through the skin.'],
            ['icon' => 'x-circle', 'title' => 'Untreated skin infections', 'detail' => 'Infected cuts and cracked, fungal feet let bacteria into lymph vessels, causing red streaks and damage that makes swelling worse.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking damages the lymphatic vessels of the lungs and weakens the immune cells in lymph nodes.'],
        ],
        'communication' => [
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The thoracic duct and right lymphatic duct return about 3 litres of fluid a day into the veins, which carry it straight to the heart and keep the blood volume steady.'],
            ['partner' => 'Small intestine', 'organ' => 'intestine', 'channel' => 'lymph', 'message' => 'Lacteals in the intestinal villi absorb digested fat as milky chyle and send it through the lymph to the cisterna chyli.'],
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'mechanical', 'message' => 'Each time the diaphragm contracts, pressure falls in the chest and rises in the abdomen, pushing lymph from the cisterna chyli up the thoracic duct.'],
            ['partner' => 'Thymus', 'organ' => 'thymus', 'channel' => 'blood', 'message' => 'The thymus sends newly trained T cells through the blood to settle in the lymph nodes, where they wait for germs.'],
            ['partner' => 'Skeletal muscles', 'organ' => null, 'channel' => 'mechanical', 'message' => 'Every time a leg or arm muscle contracts, it squeezes the lymph vessels beside it, and the valves make sure the lymph can only move upwards.'],
        ],
        'narration' => 'I am your lymphatic system, a quiet network of thin vessels and small bean-shaped nodes '
            .'running all through your body. Every day, about three litres of fluid leaks out of your blood into '
            .'your tissues, and I collect every drop. Along the way I filter it through my lymph nodes, where '
            .'immune cells catch germs and even cancer cells. When your neck feels lumpy during a sore throat, that '
            .'is my nodes at work. I have no heart to pump me, so I rely on you: every step you take and every deep '
            .'breath pushes my lymph along. So please, do not sit still for hours — get up and move.',
        'daily_numbers' => [
            ['label' => 'Lymph returned to the blood', 'value' => 'About 3 litres a day'],
            ['label' => 'Fluid leaving the capillaries', 'value' => 'About 20 litres a day'],
            ['label' => 'Lymph nodes', 'value' => 'About 600'],
            ['label' => 'Share of the body drained by the thoracic duct', 'value' => 'About three quarters'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'swollen-lymph-nodes',
            'name' => 'Swollen lymph nodes (lymphadenopathy)',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.55,
            'target_structure' => 'lymphatic-system__cervical-lymph-nodes',
            'summary' => 'Lymph nodes grow larger than about 1 cm. Usually this is a healthy sign that they are fighting a '
                .'nearby infection, but nodes that stay large, hard or painless for weeks need to be checked.',
            'causes' => [
                'Throat, ear, tooth and skin infections',
                'Viral infections such as glandular fever',
                'Tuberculosis',
                'Cancers such as lymphoma, or cancer spreading from nearby organs',
            ],
            'signs' => [
                'Soft, tender lumps under the jaw, in the neck, armpit or groin during an infection',
                'Fever, sore throat or another sign of infection nearby',
                'Warning signs: nodes that are hard, fixed or painless and last more than 2–3 weeks',
            ],
            'prevention' => [
                'Treat infections of the teeth, throat and skin promptly',
                'Wash hands and keep cuts clean',
                'See a doctor about any lump that lasts more than 2–3 weeks or keeps growing',
            ],
        ],
        [
            'slug' => 'lymphoedema',
            'name' => 'Lymphoedema',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.65,
            'target_structure' => 'lymphatic-system__lower-limb-lymphatic-vessels',
            'summary' => 'Long-lasting swelling of an arm or leg because lymph cannot drain away. Over time the skin '
                .'thickens and hardens; in severe filariasis the leg becomes hugely enlarged (elephantiasis).',
            'causes' => [
                'Lymphatic filariasis, a mosquito-borne worm infection',
                'Surgery or radiotherapy that removes or damages lymph nodes, for example for breast cancer',
                'Repeated skin infections of the leg',
                'Being born with too few lymph vessels',
            ],
            'signs' => [
                'Swelling of an arm or leg that does not go down overnight',
                'A heavy, tight feeling in the limb',
                'Thickened, hardened skin',
            ],
            'prevention' => [
                'Sleep under a mosquito net and take part in filaria drug campaigns',
                'Keep the skin of the limbs clean, moisturised and free of cuts',
                'Move and raise the affected limb, as a health worker advises',
            ],
        ],
        [
            'slug' => 'lymphoma',
            'name' => 'Lymphoma',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'lymphatic-system__mediastinal-lymph-nodes',
            'summary' => 'A cancer of the lymphocytes that usually starts in lymph nodes. The two main groups are '
                .'Hodgkin and non-Hodgkin lymphoma. Hodgkin lymphoma is one of the more common cancers in teenagers and '
                .'young adults, and most people with it are cured.',
            'causes' => [
                'Usually no single cause is found',
                'Some viral infections, such as the Epstein–Barr virus, increase the risk',
                'A weakened immune system, for example from HIV',
            ],
            'signs' => [
                'A painless, growing lump in the neck, armpit or groin',
                'Night sweats, unexplained fever and weight loss',
                'Cough or breathlessness when chest nodes are enlarged',
            ],
            'prevention' => [
                'There is no sure way to prevent it',
                'See a doctor early about a painless lump that keeps growing, especially with night sweats or weight loss',
            ],
        ],
        [
            'slug' => 'tuberculous-lymphadenitis',
            'name' => 'Tuberculosis of the lymph nodes',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.55,
            'target_structure' => 'lymphatic-system__cervical-lymph-nodes',
            'summary' => 'The most common form of tuberculosis outside the lungs. TB bacteria infect the lymph nodes, '
                .'most often in the neck, which become firm, matted lumps and may break through the skin. It is fully '
                .'curable with a complete course of TB medicines.',
            'causes' => [
                'Mycobacterium tuberculosis, breathed in from a person with lung TB',
                'Crowded, poorly ventilated homes',
                'Malnutrition or HIV, which weaken the immune system',
            ],
            'signs' => [
                'Slowly growing, usually painless lumps in the neck',
                'Evening fever, night sweats and weight loss',
                'A lump that softens and leaks through the skin',
            ],
            'prevention' => [
                'BCG vaccination at birth',
                'Good ventilation and covering coughs',
                'Complete the full TB treatment, which is free at government TB centres in Bangladesh',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'lymphatic-system-journey-of-lymph',
            'title' => 'The Lymphatic System: The Journey of Lymph',
            'description' => 'Follow a drop of fluid from a leg, through lymph nodes and the thoracic duct, back into the blood.',
            'objective' => 'Identify the main vessels and node groups of the lymphatic system and explain how lymph is formed, filtered and returned to the blood.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your blood leaks a little fluid everywhere it goes. The lymphatic system gathers that fluid, cleans it and gives it back. Without it, you would swell up within a day.',
                        'outcomes' => [
                            'Explain how lymph is formed from tissue fluid.',
                            'Find the main lymph node groups and the vessels that carry lymph.',
                            'Trace lymph from the leg to the thoracic duct and back into the blood.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Nodes on guard',
                    'payload' => [
                        'instruction' => 'Find the lymph node groups doctors check most often: the cervical nodes in the neck, the axillary nodes in the armpits and the inguinal nodes in the groin.',
                        'structures' => ['cervical-lymph-nodes', 'axillary-lymph-nodes', 'inguinal-lymph-nodes'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The main channels',
                    'payload' => [
                        'instruction' => 'Find the cisterna chyli in the upper abdomen, then follow the thoracic duct up through the chest. Finally find the short right lymphatic duct at the root of the neck.',
                        'structures' => ['cisterna-chyli', 'thoracic-duct', 'right-lymphatic-duct'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'From tissue fluid to blood',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Fluid leaks out',
                                'body' => 'Blood pressure pushes about 20 litres of fluid a day through the capillary walls to bathe the cells. Most seeps back, but about 3 litres are left in the tissues.',
                            ],
                            [
                                'heading' => 'It becomes lymph',
                                'body' => 'Dead-end lymph capillaries have overlapping cells that act like one-way flaps. Fluid slips in but cannot get out. Inside, it is called lymph.',
                            ],
                            [
                                'heading' => 'Moved without a pump',
                                'body' => 'Lymph vessels have valves like veins. Muscles squeeze them when you move, breathing changes the pressure in the chest, and the vessel walls contract gently, so lymph can only move towards the heart.',
                            ],
                            [
                                'heading' => 'Filtered in nodes',
                                'body' => 'Lymph passes through several lymph nodes on its way. Macrophages in each node eat germs and debris, and lymphocytes that recognise a germ multiply, which is why nodes swell during an infection.',
                            ],
                            [
                                'heading' => 'Back into the blood',
                                'body' => 'Lymph from the legs and gut collects in the cisterna chyli, climbs the thoracic duct and enters the veins where the left internal jugular and subclavian veins meet. The right lymphatic duct drains the upper right quarter of the body.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a drop from the foot',
                    'payload' => [
                        'instruction' => 'Select the structures in the order lymph from the foot passes them: the leg vessels, the node group behind the knee, the node group in the groin, the collecting sac in the abdomen, and the duct that returns it to the blood.',
                        'structures' => ['lower-limb-lymphatic-vessels', 'popliteal-lymph-nodes', 'inguinal-lymph-nodes', 'cisterna-chyli', 'thoracic-duct'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What moves lymph through the lymphatic vessels?',
                        'reference' => 'lymphatic-system-journey-of-lymph.lymph-flow',
                    ],
                    'question' => [
                        'explanation' => 'The lymphatic system has no pump. Contracting skeletal muscles squeeze the vessels, breathing changes the pressure in the chest, and one-way valves keep lymph moving towards the neck.',
                        'options' => [
                            ['value' => 'heart', 'label' => 'The heart pumps it directly'],
                            ['value' => 'muscles-valves', 'label' => 'Muscle movement, breathing and one-way valves', 'correct' => true],
                            ['value' => 'gravity', 'label' => 'Gravity alone'],
                            ['value' => 'spleen', 'label' => 'The spleen pumps it'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'After a 10-hour bus journey, a traveller’s ankles are swollen, but the swelling goes down after a morning of walking. Explain what happened to the lymph in her legs.',
                        'placeholder' => 'What normally pushes lymph up the leg, and what was missing on the bus?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'lymphatic-system.spatial.thoracic-duct',
            'type' => 'spatial',
            'question' => 'Find the largest lymph vessel in the body, which climbs through the chest in front of the spine.',
            'answer' => 'thoracic-duct',
            'difficulty' => 1,
            'explanation' => 'The thoracic duct runs from the cisterna chyli up through the chest and empties into the veins at the base of the neck on the left. It drains about three quarters of the body.',
        ],
        [
            'key' => 'lymphatic-system.spatial.cisterna-chyli',
            'type' => 'spatial',
            'question' => 'Find the sac-like widening in the upper abdomen where lymph from the legs and gut collects before climbing the thoracic duct.',
            'answer' => 'cisterna-chyli',
            'difficulty' => 3,
            'explanation' => 'The cisterna chyli lies in front of the first and second lumbar vertebrae. It receives the lumbar and intestinal lymph, including fat-rich chyle.',
            'metadata' => ['hint' => 'Follow the thoracic duct down to where it begins.'],
        ],
        [
            'key' => 'lymphatic-system.spatial.inguinal',
            'type' => 'spatial',
            'question' => 'Find the lymph nodes in the groin that swell when there is an infected cut on the foot.',
            'answer' => 'inguinal-lymph-nodes',
            'difficulty' => 1,
            'explanation' => 'The inguinal nodes, just below the groin crease, filter lymph from the whole leg and foot, so a foot infection makes them swell.',
        ],
        [
            'key' => 'lymphatic-system.spatial.axillary',
            'type' => 'spatial',
            'question' => 'Find the lymph nodes that filter lymph from the arm and breast, which doctors examine when checking for breast cancer.',
            'answer' => 'axillary-lymph-nodes',
            'difficulty' => 2,
            'explanation' => 'The axillary nodes in the armpit receive most of the lymph from the breast, so breast cancer often spreads to them first.',
            'metadata' => ['hint' => 'Look in the armpits.'],
        ],
        [
            'key' => 'lymphatic-system.mcq.thoracic-duct-ends',
            'type' => 'mcq',
            'question' => 'Where does the thoracic duct empty its lymph?',
            'difficulty' => 3,
            'explanation' => 'Into the veins at the base of the neck, where the left internal jugular vein meets the left subclavian vein. The lymph then flows with the blood to the heart.',
            'options' => [
                ['value' => 'left-venous-angle', 'label' => 'Where the left internal jugular and left subclavian veins meet', 'correct' => true],
                ['value' => 'right-atrium', 'label' => 'Directly into the right atrium of the heart'],
                ['value' => 'aorta', 'label' => 'Into the aorta'],
                ['value' => 'bladder', 'label' => 'Into the urinary bladder'],
            ],
        ],
        [
            'key' => 'lymphatic-system.mcq.chyle',
            'type' => 'mcq',
            'question' => 'What is the milky, fat-rich lymph that comes from the small intestine called?',
            'difficulty' => 2,
            'explanation' => 'Chyle. Lacteals in the intestinal villi absorb digested fat, which turns the lymph milky white.',
            'options' => [
                ['value' => 'chyme', 'label' => 'Chyme'],
                ['value' => 'bile', 'label' => 'Bile'],
                ['value' => 'chyle', 'label' => 'Chyle', 'correct' => true],
                ['value' => 'plasma', 'label' => 'Plasma'],
            ],
        ],
        [
            'key' => 'lymphatic-system.mcq.filariasis',
            'type' => 'mcq',
            'question' => 'Lymphatic filariasis, which can cause elephantiasis of the legs, is spread by what?',
            'difficulty' => 2,
            'explanation' => 'Mosquito bites. The mosquitoes carry tiny filarial worms, which settle in lymph vessels and block them. Bed nets and mass drug campaigns prevent it.',
            'options' => [
                ['value' => 'water', 'label' => 'Drinking dirty water'],
                ['value' => 'mosquitoes', 'label' => 'Mosquito bites', 'correct' => true],
                ['value' => 'handshake', 'label' => 'Shaking hands'],
                ['value' => 'food', 'label' => 'Eating undercooked meat'],
            ],
        ],
        [
            'key' => 'lymphatic-system.mcq.daily-lymph',
            'type' => 'mcq',
            'question' => 'About how much lymph does the lymphatic system return to the blood each day?',
            'difficulty' => 1,
            'explanation' => 'About 3 litres. Around 20 litres of fluid leave the capillaries each day; most seeps back, and the lymphatic system returns the rest.',
            'options' => [
                ['value' => '30-ml', 'label' => 'About 30 millilitres'],
                ['value' => '3-litres', 'label' => 'About 3 litres', 'correct' => true],
                ['value' => '50-litres', 'label' => 'About 50 litres'],
                ['value' => 'none', 'label' => 'None; lymph never returns to the blood'],
            ],
        ],
        [
            'key' => 'lymphatic-system.mcq.scenario-sore-throat',
            'type' => 'mcq',
            'question' => 'A student has a sore throat and a fever. She notices tender, pea-sized lumps under her jaw. What are these most likely to be?',
            'difficulty' => 1,
            'explanation' => 'Swollen cervical and submandibular lymph nodes. The lymphocytes inside are multiplying to fight the throat infection, so the nodes grow and become tender. They usually shrink again within a few weeks.',
            'options' => [
                ['value' => 'nodes-fighting', 'label' => 'Lymph nodes swollen while fighting the infection', 'correct' => true],
                ['value' => 'tumour', 'label' => 'A tumour in the jaw bone'],
                ['value' => 'swollen-teeth', 'label' => 'Swollen roots of the teeth'],
                ['value' => 'thymus', 'label' => 'An enlarged thymus'],
            ],
        ],
        [
            'key' => 'lymphatic-system.mcq.scenario-arm-swelling',
            'type' => 'mcq',
            'question' => 'After surgery for breast cancer that removed the lymph nodes from her right armpit, a woman’s right arm slowly becomes swollen and heavy. Why?',
            'difficulty' => 3,
            'explanation' => 'Lymphoedema. With the axillary nodes and vessels removed, lymph from the arm has nowhere to drain, so fluid builds up in the tissues. Exercise, raising the arm and compression garments help.',
            'options' => [
                ['value' => 'blood-clot', 'label' => 'The surgery caused too much blood to reach the arm'],
                ['value' => 'lymph-cannot-drain', 'label' => 'Lymph from the arm can no longer drain away', 'correct' => true],
                ['value' => 'muscle-growth', 'label' => 'Her arm muscles grew from extra use'],
                ['value' => 'fat-gain', 'label' => 'She gained fat only in that arm'],
            ],
        ],
        [
            'key' => 'lymphatic-system.short.largest-vessel',
            'type' => 'short_answer',
            'question' => 'Name the largest lymph vessel in the body.',
            'difficulty' => 1,
            'explanation' => 'The thoracic duct, which drains about three quarters of the body.',
            'metadata' => [
                'rubric' => ['accepted' => ['thoracic']],
            ],
        ],
        [
            'key' => 'lymphatic-system.short.fluid-name',
            'type' => 'short_answer',
            'question' => 'What is the fluid inside lymphatic vessels called?',
            'difficulty' => 1,
            'explanation' => 'Lymph — tissue fluid that has entered the lymph capillaries.',
            'metadata' => [
                'rubric' => ['accepted' => ['lymph']],
            ],
        ],
    ],

];

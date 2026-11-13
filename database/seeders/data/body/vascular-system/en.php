<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Vascular system — English source (handover 19, contracts C2 and C4).
|
| Lane B1-CARDIO-RESP. Format: database/seeders/data/body/README.md.
| Structure nodes are the ten BodyParts3D groups written into
| public/models/bp3d/organs/vascular-system.glb and listed for this organ in
| public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Vascular System',
        'scientific_name' => 'Vasa sanguinea',
        'system' => 'cardiovascular',
        'tagline' => 'The body’s road network for blood',
        'description' => 'A closed circuit of arteries, capillaries and veins that carries blood away from the '
            .'heart, through every living tissue, and back again. Arteries carry blood out under high pressure, '
            .'capillaries let oxygen, nutrients and wastes pass in and out, and veins bring the blood home at '
            .'low pressure.',
        'key_facts' => [
            ['icon' => 'ruler', 'label' => 'Total length', 'value' => 'About 100,000 km of vessels in an adult — enough to circle the Earth twice'],
            ['icon' => 'droplet', 'label' => 'Blood in the circuit', 'value' => 'About 5 litres in an adult'],
            ['icon' => 'heart-pulse', 'label' => 'Largest vessel', 'value' => 'The aorta, about 2.5 cm wide where it leaves the heart'],
            ['icon' => 'layers', 'label' => 'Smallest vessels', 'value' => 'Capillaries, 5–10 micrometres wide, with walls one cell thick'],
            ['icon' => 'zap', 'label' => 'Healthy blood pressure', 'value' => 'Around 120/80 mmHg at rest'],
            ['icon' => 'clock', 'label' => 'One full lap', 'value' => 'About 1 minute for blood at rest'],
        ],
        'did_you_know' => 'Capillaries are so narrow that red blood cells must pass through them in single file, '
            .'often bending and folding to squeeze through. That slow, one-by-one journey is exactly what gives '
            .'oxygen time to leave the blood.',
        'medical_importance' => 'Diseases of the heart and blood vessels, such as heart attacks and strokes, are '
            .'the leading cause of death worldwide, and most begin with fatty plaque building up inside arteries. '
            .'High blood pressure is called a silent killer because it usually causes no symptoms while it damages '
            .'vessel walls. Doctors use this anatomy every day: they feel the pulse at the wrist, neck and groin, '
            .'measure blood pressure over the artery in the upper arm, and take blood from a vein at the elbow.',
    ],

    'structures' => [
        [
            'slug' => 'aorta',
            'name' => 'Aorta',
            'taTerm' => 'Aorta',
            'node' => 'vascular-system__aorta',
            'description' => 'The largest artery in the body, a thick elastic tube that carries oxygen-rich blood out '
                .'of the left ventricle.',
            'function' => 'Receives every beat of the left ventricle and sends blood to all the body’s arteries. Its '
                .'elastic wall stretches with each beat and springs back between beats, keeping blood flowing '
                .'smoothly.',
            'location' => 'Rises from the heart, arches backwards over the left lung root, then runs down in front of '
                .'the spine through the chest and abdomen to the level of the navel.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'venae-cavae',
            'name' => 'Superior and inferior venae cavae',
            'taTerm' => 'Vena cava superior; Vena cava inferior',
            'node' => 'vascular-system__venae-cavae',
            'description' => 'The two largest veins in the body, which empty into the right atrium of the heart.',
            'function' => 'Return oxygen-poor blood to the heart: the superior vena cava from the head, neck and arms, '
                .'and the inferior vena cava from the legs, abdomen and pelvis.',
            'location' => 'The superior vena cava runs down the right side of the upper chest; the inferior vena cava '
                .'runs up the back of the abdomen to the right of the aorta and passes through the diaphragm.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'pulmonary-vessels',
            'name' => 'Pulmonary arteries and veins',
            'taTerm' => 'Arteriae et venae pulmonales',
            'node' => 'vascular-system__pulmonary-vessels',
            'description' => 'The vessels of the pulmonary circulation, which link the heart and the lungs.',
            'function' => 'The pulmonary arteries carry oxygen-poor blood from the right ventricle to the lungs; the '
                .'four pulmonary veins bring oxygen-rich blood back to the left atrium. They are the only arteries '
                .'that carry oxygen-poor blood and the only veins that carry oxygen-rich blood.',
            'location' => 'In the middle of the chest, running between the heart and the root of each lung.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'coronary-vessels',
            'name' => 'Coronary arteries and cardiac veins',
            'taTerm' => 'Arteriae coronariae; Venae cordis',
            'node' => 'vascular-system__coronary-vessels',
            'description' => 'The heart’s own blood supply: two coronary arteries and the veins that drain the heart '
                .'muscle.',
            'function' => 'The left and right coronary arteries branch from the very start of the aorta and feed the '
                .'hard-working heart muscle. The cardiac veins collect the used blood and drain it into the right '
                .'atrium.',
            'location' => 'On the surface of the heart, running in the grooves between the atria and the ventricles.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'carotid-arteries',
            'name' => 'Carotid and other head and neck arteries',
            'taTerm' => 'Arteria carotis communis',
            'node' => 'vascular-system__carotid-arteries',
            'description' => 'The arteries that carry blood up the neck to the brain, face and scalp, led by the left '
                .'and right common carotid arteries.',
            'function' => 'Each common carotid artery divides into an internal carotid, which supplies the brain and '
                .'eye, and an external carotid, which supplies the face and scalp. Pressure sensors at the split '
                .'report blood pressure to the brain.',
            'location' => 'On both sides of the neck, beside the windpipe and larynx, where you can feel the carotid '
                .'pulse.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'jugular-veins',
            'name' => 'Internal jugular and brachiocephalic veins',
            'taTerm' => 'Vena jugularis interna; Vena brachiocephalica',
            'node' => 'vascular-system__jugular-veins',
            'description' => 'The large veins that drain blood from the brain, face and neck and carry it towards the '
                .'heart.',
            'function' => 'Each internal jugular vein joins the vein from the arm to form a brachiocephalic vein; the '
                .'two brachiocephalic veins then join to form the superior vena cava.',
            'location' => 'Deep in the side of the neck, running beside the carotid artery, and behind the '
                .'collarbones at the top of the chest.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'hepatic-portal-vein',
            'name' => 'Hepatic portal vein',
            'taTerm' => 'Vena portae hepatis',
            'node' => 'vascular-system__hepatic-portal-vein',
            'description' => 'A short, wide vein that carries blood from the stomach, intestines, pancreas and spleen '
                .'to the liver instead of straight back to the heart.',
            'function' => 'Brings nutrient-rich blood from the gut to the liver, which stores, processes and cleans '
                .'it before it reaches the rest of the body. It supplies about three quarters of the liver’s blood.',
            'location' => 'In the upper abdomen, formed behind the pancreas and running up into the underside of the '
                .'liver.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'femoral-arteries',
            'name' => 'Iliac and femoral arteries (pelvis and legs)',
            'taTerm' => 'Arteria iliaca communis; Arteria femoralis',
            'node' => 'vascular-system__femoral-arteries',
            'description' => 'The arteries of the pelvis and legs, from the split at the end of the aorta down to the '
                .'feet.',
            'function' => 'The aorta divides into two common iliac arteries, which supply the pelvis and continue as '
                .'the femoral arteries, the main blood supply of the legs.',
            'location' => 'Begin at about the level of the navel, run through the pelvis, and pass into the front of '
                .'the thigh at the groin, where the femoral pulse can be felt.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'other-arteries',
            'name' => 'Arteries of the arms and trunk',
            'taTerm' => null,
            'node' => 'vascular-system__other-arteries',
            'description' => 'The remaining arteries of the chest, abdomen and arms, including the subclavian, '
                .'brachial and radial arteries and the branches to the gut and kidneys.',
            'function' => 'Carry oxygen-rich blood to the arms, chest wall, stomach, intestines, kidneys and other '
                .'organs. Blood pressure is measured over the brachial artery, and the pulse is usually taken at '
                .'the radial artery in the wrist.',
            'location' => 'Branch from the aorta and run out through the trunk and down each arm to the hand.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'other-veins',
            'name' => 'Veins of the arms, trunk and legs',
            'taTerm' => null,
            'node' => 'vascular-system__other-veins',
            'description' => 'The deep and surface veins that return blood from the limbs and trunk, including the '
                .'great saphenous vein, the longest vein in the body.',
            'function' => 'Carry oxygen-poor blood back towards the heart at low pressure. One-way valves inside the '
                .'limb veins, and the squeeze of the muscles around them, stop blood pooling in the legs.',
            'location' => 'Throughout the arms, trunk and legs, both deep beside the arteries and just under the skin, '
                .'where they show as blue lines.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'The vascular system is a closed loop of tubes with the heart as its pump. With every beat, '
            .'the left ventricle pushes oxygen-rich blood into the aorta. Its thick, elastic wall stretches and '
            .'recoils, sending a pressure wave — the pulse you feel at your wrist — out along ever-smaller '
            .'arteries. Muscular rings in the smallest arteries tighten or relax to steer blood to where it is '
            .'needed: the muscles during a run, the gut after a meal, the skin on a hot day. In the capillaries, '
            .'whose walls are just one cell thick, oxygen and nutrients slip out to the cells, and carbon dioxide '
            .'and other wastes slip in. The blood then drains into veins, which carry it back at low pressure; '
            .'valves and the squeeze of working muscles keep it moving upwards from the legs. The venae cavae '
            .'return it to the right side of the heart, which sends it through the pulmonary vessels to the lungs '
            .'to collect fresh oxygen. Then the whole loop begins again.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Brisk walking, cycling or sport keeps artery walls flexible, lowers blood pressure, and makes leg muscles pump blood back up the veins.'],
            ['icon' => 'heart', 'title' => 'A low-salt, plant-rich diet', 'detail' => 'Vegetables, fruit, pulses, fish and whole grains help keep blood pressure and blood fats in a healthy range.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Staying hydrated keeps blood volume up and blood from becoming thick and slow.'],
            ['icon' => 'timer', 'title' => 'Breaks from sitting', 'detail' => 'Standing up and moving every half hour stops blood pooling in the leg veins.'],
            ['icon' => 'moon', 'title' => 'Good sleep', 'detail' => 'Blood pressure dips at night, giving vessel walls a daily rest; short sleep keeps it high.'],
            ['icon' => 'stethoscope', 'title' => 'Blood pressure checks', 'detail' => 'High blood pressure has no symptoms, so the only way to know is to have it measured, from the teenage years on.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking and vaping', 'detail' => 'Chemicals in smoke damage the smooth inner lining of arteries, making plaque build up and blood clot more easily.'],
            ['icon' => 'alert', 'title' => 'Too much salt', 'detail' => 'Salty snacks and processed foods raise blood pressure, which strains and stiffens artery walls over the years.'],
            ['icon' => 'x-circle', 'title' => 'Fatty, sugary and fried food', 'detail' => 'A diet high in saturated fat, trans fat and sugar raises blood cholesterol, the raw material of plaque.'],
            ['icon' => 'weight', 'title' => 'Inactivity and excess weight', 'detail' => 'Sitting most of the day and carrying extra weight raise blood pressure and the risk of diabetes, both of which damage vessels.'],
            ['icon' => 'dna', 'title' => 'Uncontrolled diabetes', 'detail' => 'High blood sugar harms the lining of small and large vessels, especially in the eyes, kidneys and feet.'],
        ],
        'communication' => [
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'mechanical', 'message' => 'Every beat of the heart pushes a surge of blood into the aorta, and the arteries pass it on as the pressure wave you feel as your pulse.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Pressure sensors in the carotid arteries and the aortic arch report every beat to the brainstem, which answers through sympathetic nerves that tighten or relax the small arteries.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'When blood pressure falls, the kidneys release renin, which leads to angiotensin in the blood — a hormone that squeezes the small arteries and raises pressure again.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'In a fright or a sprint, adrenaline from the adrenal glands narrows the vessels of the skin and gut and widens those of the muscles.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'blood', 'message' => 'The pulmonary vessels carry blood through the lungs’ capillaries, where it drops off carbon dioxide and picks up oxygen.'],
            ['partner' => 'Skin', 'organ' => 'skin', 'channel' => 'nerve', 'message' => 'On a hot day, nerves let the skin’s small vessels widen so warm blood can lose heat; in the cold they narrow them to save it.'],
        ],
        'narration' => 'I am your vascular system, a network of tubes so long that, laid end to end, I would wrap '
            .'around the Earth twice. My arteries carry blood away from your heart under pressure — press two '
            .'fingers to your wrist and you can feel my pulse. My capillaries are so fine that red blood cells '
            .'squeeze through them one by one, handing oxygen to every cell you own. My veins bring the blood '
            .'home, with little valves that stop it sliding back down your legs. I can widen to cool you and '
            .'narrow to keep you warm. Keep me flexible: move your body every day, go easy on salt, and never '
            .'start smoking.',
        'daily_numbers' => [
            ['label' => 'Blood pumped through me', 'value' => 'About 7,000 litres a day'],
            ['label' => 'Pulse waves', 'value' => 'About 100,000 a day'],
            ['label' => 'Time for one full lap', 'value' => 'About 1 minute at rest'],
            ['label' => 'Blood in the capillaries at any moment', 'value' => 'Only about 5% of the total'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'atherosclerosis',
            'name' => 'Atherosclerosis',
            'category' => 'lifestyle',
            'visual_preset' => 'plaque-narrowing',
            'intensity' => 0.65,
            'target_structure' => 'vascular-system__aorta',
            'summary' => 'Fatty plaque builds up inside the walls of arteries, narrowing them and making them stiff. '
                .'When it narrows the coronary arteries, the heart muscle is starved of oxygen; if a plaque cracks, a '
                .'clot can block the artery and cause a heart attack or stroke.',
            'causes' => [
                'Smoking',
                'High blood cholesterol from a diet high in saturated and trans fats',
                'High blood pressure',
                'Diabetes, obesity and lack of exercise',
                'A family history of early heart disease',
            ],
            'signs' => [
                'Often no signs for many years',
                'Chest pain or tightness on exertion (angina) when the coronary arteries are narrowed',
                'Cramping leg pain when walking that eases with rest',
                'A heart attack or stroke may be the first sign',
            ],
            'prevention' => [
                'Do not smoke',
                'Eat plenty of vegetables, fruit, pulses and whole grains and less fried and processed food',
                'Be active for at least an hour a day as a teenager',
                'Have blood pressure, blood sugar and cholesterol checked as an adult',
            ],
        ],
        [
            'slug' => 'aortic-aneurysm',
            'name' => 'Aortic aneurysm',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.6,
            'target_structure' => 'vascular-system__aorta',
            'summary' => 'A weak section of the aorta’s wall bulges outwards like a balloon, most often in the '
                .'abdomen. It grows slowly and silently, but if it bursts it causes massive internal bleeding.',
            'causes' => [
                'Smoking, the strongest risk factor',
                'Long-standing high blood pressure',
                'Atherosclerosis weakening the artery wall',
                'Older age and a family history of aneurysm',
                'Some inherited conditions that weaken connective tissue, such as Marfan syndrome',
            ],
            'signs' => [
                'Usually no symptoms until it is large',
                'A pulsing feeling in the abdomen',
                'Sudden severe pain in the abdomen or back if it tears — a medical emergency',
            ],
            'prevention' => [
                'Do not smoke',
                'Keep blood pressure under control',
                'Older people at risk, especially men who have smoked, can be screened with an ultrasound scan',
            ],
        ],
        [
            'slug' => 'varicose-veins',
            'name' => 'Varicose veins',
            'category' => 'lifestyle',
            'visual_preset' => 'swelling',
            'intensity' => 0.55,
            'target_structure' => 'vascular-system__other-veins',
            'summary' => 'The valves in the leg veins stop closing properly, so blood pools and the veins just '
                .'under the skin become swollen, twisted and bulging.',
            'causes' => [
                'Standing or sitting still for long hours',
                'Excess body weight',
                'Pregnancy',
                'Older age and a family tendency to weak vein valves',
            ],
            'signs' => [
                'Blue or purple, twisted veins that bulge under the skin of the legs',
                'Aching, heavy or swollen legs, worse at the end of the day',
                'Itching or skin changes around the ankles',
            ],
            'prevention' => [
                'Walk and move regularly to use the calf muscle pump',
                'Avoid standing still for long periods; raise the legs when resting',
                'Keep a healthy weight',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'vascular-system-the-bodys-highways',
            'title' => 'The Vascular System: The Body’s Highways',
            'description' => 'Follow a drop of blood round the body and name the great vessels it travels through on the way.',
            'objective' => 'Identify the main arteries and veins and explain how arteries, capillaries and veins differ in structure and job.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your blood travels about 100,000 kilometres of tubes, yet every drop gets round the body in about a minute. In this lesson you will follow one drop and see why arteries, capillaries and veins are built so differently.',
                        'outcomes' => [
                            'Find the aorta, the venae cavae, the pulmonary vessels and the main arteries of the neck and legs.',
                            'Explain the difference between arteries, capillaries and veins.',
                            'Describe the two circuits of blood: to the lungs and to the body.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The great vessels',
                    'payload' => [
                        'instruction' => 'Find the aorta arching out of the heart, the venae cavae bringing blood back into it, and the pulmonary vessels running between the heart and the lungs.',
                        'structures' => ['aorta', 'venae-cavae', 'pulmonary-vessels'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Out to the head and legs',
                    'payload' => [
                        'instruction' => 'Now follow the branches. Find the carotid arteries climbing the neck, the jugular veins beside them, and the iliac and femoral arteries heading down into the legs.',
                        'structures' => ['carotid-arteries', 'jugular-veins', 'femoral-arteries'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Three kinds of vessel',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Arteries: away from the heart',
                                'body' => 'Arteries carry blood away from the heart at high pressure, so they have thick walls of muscle and elastic tissue. The aorta stretches with each beat and springs back between beats, which is why blood keeps flowing even while the heart refills.',
                            ],
                            [
                                'heading' => 'Capillaries: where the exchange happens',
                                'body' => 'Capillaries have walls just one cell thick and are so narrow that red blood cells pass in single file. Here oxygen and nutrients move out to the cells, and carbon dioxide and wastes move in. No cell in your body is far from a capillary.',
                            ],
                            [
                                'heading' => 'Veins: back to the heart',
                                'body' => 'Veins carry blood back at low pressure. Their walls are thinner, their channels wider, and the veins of the limbs have one-way valves. When your leg muscles contract they squeeze the veins, and the valves make sure the blood can only go up.',
                            ],
                            [
                                'heading' => 'Two circuits',
                                'body' => 'Blood makes two loops. The pulmonary circuit takes it from the right side of the heart through the lungs and back to the left side. The systemic circuit takes it from the left side through the aorta to the whole body and back through the venae cavae. That is why the pulmonary artery carries oxygen-poor blood: the name follows direction, not oxygen.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a drop of blood',
                    'payload' => [
                        'instruction' => 'A drop of blood is returning from your toes. Select the vessels in the order it passes through them: back to the heart, out to the lungs, back to the heart, and up to the brain.',
                        'structures' => ['venae-cavae', 'pulmonary-vessels', 'aorta', 'carotid-arteries'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'In which vessels do oxygen and nutrients actually pass from the blood into the body’s cells?',
                        'reference' => 'vascular-system-the-bodys-highways.capillaries',
                    ],
                    'question' => [
                        'explanation' => 'Only capillaries have walls thin enough — one cell thick — for oxygen, nutrients and wastes to pass through. Arteries and veins are too thick-walled; they are the delivery and return routes.',
                        'options' => [
                            ['value' => 'arteries', 'label' => 'Arteries'],
                            ['value' => 'capillaries', 'label' => 'Capillaries', 'correct' => true],
                            ['value' => 'veins', 'label' => 'Veins'],
                            ['value' => 'aorta', 'label' => 'The aorta'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'On a long bus journey, a passenger’s ankles become swollen. Using what you know about veins, valves and muscles, explain why, and suggest what they could do about it.',
                        'placeholder' => 'What normally pushes blood up the leg veins, and what stops when you sit still?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'vascular-system.spatial.aorta',
            'type' => 'spatial',
            'question' => 'Find the largest artery in the body, which arches out of the heart and runs down in front of the spine.',
            'answer' => 'aorta',
            'difficulty' => 1,
            'explanation' => 'The aorta receives blood from the left ventricle, arches over the left lung root and runs down through the chest and abdomen, giving off branches to the whole body.',
            'metadata' => ['hint' => 'Look for the thickest tube leaving the top of the heart.'],
        ],
        [
            'key' => 'vascular-system.spatial.venae-cavae',
            'type' => 'spatial',
            'question' => 'Find the two large veins that return oxygen-poor blood from the whole body to the right atrium.',
            'answer' => 'venae-cavae',
            'difficulty' => 1,
            'explanation' => 'The superior vena cava drains the head, neck and arms; the inferior vena cava drains everything below the diaphragm. Both empty into the right atrium.',
        ],
        [
            'key' => 'vascular-system.spatial.carotid',
            'type' => 'spatial',
            'question' => 'Find the arteries in the neck that supply the brain and where you can feel a pulse beside the windpipe.',
            'answer' => 'carotid-arteries',
            'difficulty' => 2,
            'explanation' => 'The common carotid arteries run up each side of the neck and split into internal carotids for the brain and external carotids for the face.',
        ],
        [
            'key' => 'vascular-system.spatial.portal-vein',
            'type' => 'spatial',
            'question' => 'Find the vein that carries nutrient-rich blood from the stomach, intestines and spleen to the liver rather than straight to the heart.',
            'answer' => 'hepatic-portal-vein',
            'difficulty' => 3,
            'explanation' => 'The hepatic portal vein takes blood from the gut to the liver, so the liver can store and process nutrients and remove harmful substances before the blood reaches the rest of the body.',
            'metadata' => ['hint' => 'It runs up into the underside of the liver.'],
        ],
        [
            'key' => 'vascular-system.mcq.arteries',
            'type' => 'mcq',
            'question' => 'Which statement about arteries is always true?',
            'difficulty' => 1,
            'explanation' => 'Arteries are defined by direction: they carry blood away from the heart. Most carry oxygen-rich blood, but the pulmonary arteries carry oxygen-poor blood to the lungs, and it is veins, not arteries, that have valves along their length.',
            'options' => [
                ['value' => 'away', 'label' => 'They carry blood away from the heart', 'correct' => true],
                ['value' => 'oxygen', 'label' => 'They always carry oxygen-rich blood'],
                ['value' => 'towards', 'label' => 'They carry blood towards the heart'],
                ['value' => 'valves', 'label' => 'They have valves along their whole length'],
            ],
        ],
        [
            'key' => 'vascular-system.mcq.exchange',
            'type' => 'mcq',
            'question' => 'Where do oxygen and nutrients pass from the blood into the tissues?',
            'difficulty' => 1,
            'explanation' => 'Capillaries have walls only one cell thick, so substances can pass through them. Arteries and veins have walls too thick for exchange.',
            'options' => [
                ['value' => 'arteries', 'label' => 'Arteries'],
                ['value' => 'veins', 'label' => 'Veins'],
                ['value' => 'capillaries', 'label' => 'Capillaries', 'correct' => true],
                ['value' => 'heart', 'label' => 'The heart chambers'],
            ],
        ],
        [
            'key' => 'vascular-system.mcq.pulmonary-artery',
            'type' => 'mcq',
            'question' => 'Which of these vessels carries oxygen-poor blood?',
            'difficulty' => 2,
            'explanation' => 'The pulmonary artery carries oxygen-poor blood from the right ventricle to the lungs. The aorta, the carotid arteries and the pulmonary veins all carry oxygen-rich blood.',
            'options' => [
                ['value' => 'aorta', 'label' => 'The aorta'],
                ['value' => 'pulmonary-artery', 'label' => 'The pulmonary artery', 'correct' => true],
                ['value' => 'pulmonary-vein', 'label' => 'A pulmonary vein'],
                ['value' => 'carotid', 'label' => 'A carotid artery'],
            ],
        ],
        [
            'key' => 'vascular-system.mcq.valves',
            'type' => 'mcq',
            'question' => 'Why do the veins of the legs contain valves?',
            'difficulty' => 2,
            'explanation' => 'Blood in the leg veins is at low pressure and has to travel upwards against gravity. The one-way valves let it move only towards the heart when muscles squeeze the veins.',
            'options' => [
                ['value' => 'backflow', 'label' => 'To stop blood flowing backwards, down towards the feet', 'correct' => true],
                ['value' => 'pressure', 'label' => 'To raise blood pressure in the legs'],
                ['value' => 'oxygen', 'label' => 'To add oxygen to the blood'],
                ['value' => 'filter', 'label' => 'To filter germs out of the blood'],
            ],
        ],
        [
            'key' => 'vascular-system.mcq.scenario-calf-pain',
            'type' => 'mcq',
            'question' => 'A 58-year-old man who has smoked for 35 years gets cramping pain in his calves after walking a few hundred metres. The pain goes away after a few minutes of rest. What is the most likely explanation?',
            'difficulty' => 3,
            'explanation' => 'This is a classic sign of atherosclerosis in the leg arteries. Narrowed arteries can supply enough blood at rest but not the extra oxygen working muscles need, so the muscles cramp until he stops. Smoking is a major cause.',
            'options' => [
                ['value' => 'plaque', 'label' => 'Plaque has narrowed his leg arteries, so working muscles run short of oxygen', 'correct' => true],
                ['value' => 'varicose', 'label' => 'He has varicose veins in his calves'],
                ['value' => 'too-much-blood', 'label' => 'Too much blood is reaching his calf muscles'],
                ['value' => 'fracture', 'label' => 'He has a small fracture in his shin bone'],
            ],
        ],
        [
            'key' => 'vascular-system.mcq.scenario-blood-pressure',
            'type' => 'mcq',
            'question' => 'A school nurse wraps an inflatable cuff around a student’s upper arm and listens with a stethoscope at the inside of the elbow to measure blood pressure. Over which artery is she listening?',
            'difficulty' => 2,
            'explanation' => 'The brachial artery runs down the inner side of the upper arm to the elbow. The cuff squeezes it shut and the nurse listens for blood returning as the pressure is released.',
            'options' => [
                ['value' => 'carotid', 'label' => 'The carotid artery'],
                ['value' => 'brachial', 'label' => 'The brachial artery', 'correct' => true],
                ['value' => 'femoral', 'label' => 'The femoral artery'],
                ['value' => 'pulmonary', 'label' => 'The pulmonary artery'],
            ],
        ],
        [
            'key' => 'vascular-system.short.capillaries',
            'type' => 'short_answer',
            'question' => 'Name the smallest blood vessels, whose walls are only one cell thick.',
            'difficulty' => 1,
            'explanation' => 'Capillaries. They connect the smallest arteries to the smallest veins, and all exchange between blood and tissues happens across their walls.',
            'metadata' => [
                'rubric' => ['accepted' => ['capillar']],
                'hint' => 'They sit between the arteries and the veins.',
            ],
        ],
        [
            'key' => 'vascular-system.short.aorta',
            'type' => 'short_answer',
            'question' => 'Which artery receives blood directly from the left ventricle?',
            'difficulty' => 2,
            'explanation' => 'The aorta, the largest artery in the body. Its first branches are the coronary arteries, which supply the heart itself.',
            'metadata' => [
                'rubric' => ['accepted' => ['aorta']],
            ],
        ],
    ],

];

<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Rib cage — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/rib-cage.glb (BodyParts3D).
*/

return [

    'organ' => [
        'name' => 'Rib Cage',
        'scientific_name' => 'Cavea thoracis',
        'system' => 'musculoskeletal',
        'tagline' => 'A cage that breathes',
        'description' => 'Twelve pairs of ribs, the sternum (breastbone) and the twelve thoracic vertebrae, '
            .'joined by flexible costal cartilages. It guards the heart and lungs, and it moves up and out '
            .'with every breath you take.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Ribs', 'value' => '12 pairs: 7 true, 3 false and 2 floating'],
            ['icon' => 'shield', 'label' => 'Protects', 'value' => 'Heart, lungs, great vessels, and the upper liver, stomach, spleen and kidneys'],
            ['icon' => 'lungs', 'label' => 'Breathing', 'value' => 'Rises and widens about 12–20 times a minute at rest'],
            ['icon' => 'map-pin', 'label' => 'Sternal angle', 'value' => 'The ridge where the 2nd rib joins the sternum, the starting point for counting ribs'],
            ['icon' => 'droplet', 'label' => 'Blood factory', 'value' => 'The sternum and ribs hold red bone marrow throughout adult life'],
        ],
        'did_you_know' => 'The rib cage is not rigid. Its costal cartilages bend like stiff rubber, which is '
            .'why a child’s chest can take a hard knock without breaking, and why chest compressions in CPR '
            .'can push the sternum down about five centimetres to squeeze the heart.',
        'medical_importance' => 'Doctors use the rib cage as a map: the sternal angle and the rib spaces tell them '
            .'where to listen to heart valves, where to insert a chest drain and where to press during CPR. '
            .'Broken ribs are common after falls and road accidents. They are painful because every breath '
            .'moves them, and a sharp broken end can puncture a lung.',
    ],

    'structures' => [
        [
            'slug' => 'manubrium',
            'name' => 'Manubrium of sternum',
            'taTerm' => 'Manubrium sterni',
            'node' => 'rib-cage__manubrium',
            'description' => 'The broad upper part of the sternum, with a notch at the top you can feel at the base of the neck.',
            'function' => 'Joins the collarbones (clavicles) and the first pair of ribs, linking the arms to the '
                .'trunk. Its lower edge meets the body of the sternum at the sternal angle.',
            'location' => 'Top of the breastbone, just below the base of the neck, level with the 3rd and 4th thoracic vertebrae.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'body-of-sternum',
            'name' => 'Body of sternum',
            'taTerm' => 'Corpus sterni',
            'node' => 'rib-cage__body-of-sternum',
            'description' => 'The long, flat middle part of the breastbone.',
            'function' => 'Anchors the costal cartilages of the 2nd to 7th ribs and shields the heart from the front. '
                .'It contains red bone marrow that makes blood cells.',
            'location' => 'Centre of the front of the chest, between the manubrium above and the xiphoid process below.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'xiphoid-process',
            'name' => 'Xiphoid process',
            'taTerm' => 'Processus xiphoideus',
            'node' => 'rib-cage__xiphoid-process',
            'description' => 'The small, pointed lower tip of the sternum, made of cartilage in children and slowly turning to bone in adults.',
            'function' => 'Gives attachment to part of the diaphragm and to the abdominal muscles. It is a landmark '
                .'for placing the hands correctly in CPR, which should press above it, not on it.',
            'location' => 'Bottom of the breastbone, at the top of the upper abdomen where the two rib margins meet.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'first-ribs',
            'name' => 'First ribs',
            'taTerm' => 'Costa prima',
            'node' => 'rib-cage__first-ribs',
            'description' => 'The shortest, broadest and most curved pair of ribs, lying almost flat at the top of the cage.',
            'function' => 'Form the rim of the upper opening of the chest, the thoracic inlet. The big artery, vein '
                .'and nerves to each arm cross over the first rib.',
            'location' => 'Top of the rib cage, hidden behind the collarbones, from the 1st thoracic vertebra to the manubrium.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'true-ribs',
            'name' => 'True ribs (2nd–7th)',
            'taTerm' => 'Costae verae',
            'node' => 'rib-cage__true-ribs',
            'description' => 'The ribs that each reach the sternum through their own costal cartilage. With the first ribs, they make seven true pairs.',
            'function' => 'Form the main protective wall around the heart and lungs, and rise with each breath to '
                .'enlarge the chest.',
            'location' => 'Upper and middle chest, curving from the thoracic vertebrae round to the sternum.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'false-ribs',
            'name' => 'False ribs (8th–10th)',
            'taTerm' => 'Costae spuriae',
            'node' => 'rib-cage__false-ribs',
            'description' => 'Ribs whose cartilages do not reach the sternum directly but join the cartilage of the rib above.',
            'function' => 'Together their cartilages form the curved lower edge of the chest, the costal margin, and '
                .'protect the liver, stomach and spleen.',
            'location' => 'Lower chest, below the true ribs, sweeping down and forward to the costal margin.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'floating-ribs',
            'name' => 'Floating ribs (11th–12th)',
            'taTerm' => 'Costae fluctuantes',
            'node' => 'rib-cage__floating-ribs',
            'description' => 'The two lowest, short pairs of ribs, which have no attachment at the front.',
            'function' => 'Their free ends sit in the muscles of the back and side wall of the abdomen, and they help '
                .'protect the kidneys.',
            'location' => 'Lowest part of the rib cage at the back, above the kidneys.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'costal-cartilages',
            'name' => 'Costal cartilages',
            'taTerm' => 'Cartilago costalis',
            'node' => 'rib-cage__costal-cartilages',
            'description' => 'Bars of flexible hyaline cartilage that continue each rib forward towards the sternum.',
            'function' => 'Make the cage springy, so it can bend during breathing and absorb blows instead of snapping.',
            'location' => 'Front of the chest, between the bony ends of the ribs and the sternum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'thoracic-vertebrae',
            'name' => 'Thoracic vertebrae',
            'taTerm' => 'Vertebrae thoracicae',
            'node' => 'rib-cage__thoracic-vertebrae',
            'description' => 'The twelve vertebrae of the upper back, each with small joint surfaces where the ribs attach.',
            'function' => 'Form the back of the cage. Each rib hinges on its vertebra, so the ribs can swing upward '
                .'when you breathe in.',
            'location' => 'Middle of the back, between the neck (cervical) and lower back (lumbar) vertebrae.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The rib cage is a moving shield. Each rib hinges on a thoracic vertebra at the back and, '
            .'through its springy costal cartilage, on the sternum at the front. When you breathe in, the dome-shaped '
            .'diaphragm below contracts and flattens, while the external intercostal muscles between the ribs pull '
            .'them upward and outward. The upper ribs push the sternum forward like a pump handle; the lower ribs '
            .'swing out sideways like the handle of a bucket. The chest gets bigger, the pressure inside falls, and '
            .'air rushes into the lungs. When you breathe out quietly, the muscles simply relax and the elastic '
            .'lungs and cartilages spring back. All the while the cage keeps its most precious contents — heart, '
            .'lungs and great vessels — safe behind a wall of curved bone.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Good posture', 'detail' => 'Sitting and standing tall lets the ribs rise freely, so each breath fills the lungs more fully.'],
            ['icon' => 'lungs', 'title' => 'Deep-breathing exercise', 'detail' => 'Running, swimming and playing sport strengthen the breathing muscles that move the ribs.'],
            ['icon' => 'heart', 'title' => 'Calcium and vitamin D', 'detail' => 'Milk, small fish, leafy greens, eggs and daily sunlight keep ribs and vertebrae dense.'],
            ['icon' => 'shield', 'title' => 'Protection in sport and travel', 'detail' => 'Seat belts and chest guards in contact sports spread the force of a blow across the chest.'],
            ['icon' => 'weight', 'title' => 'Weight-bearing activity', 'detail' => 'Walking, jumping and climbing stairs during the teenage years build the strongest bones you will ever have.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Falls and road accidents', 'detail' => 'A hard blow to the chest can crack ribs, and a broken end can pierce a lung.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking weakens bone and damages the lungs the rib cage works so hard to fill.'],
            ['icon' => 'x-circle', 'title' => 'Too little calcium and vitamin D', 'detail' => 'Poor diet and too little sun leave ribs and vertebrae thin and easy to break later in life.'],
            ['icon' => 'hourglass', 'title' => 'Slouching for hours', 'detail' => 'A hunched posture over phones and desks squeezes the lower chest and makes breathing shallower.'],
            ['icon' => 'dna', 'title' => 'A long-lasting cough', 'detail' => 'Weeks of hard coughing, from smoking or an untreated infection such as tuberculosis, strain the rib joints and cartilages and can even crack a weak rib.'],
        ],
        'communication' => [
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'mechanical', 'message' => 'The diaphragm is fixed to my lower ribs and sternum; when it contracts, it flattens and my lower ribs flare out together.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'mechanical', 'message' => 'A thin film of fluid glues the lungs to my inner wall, so when I expand they are pulled open and air rushes in.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The brainstem sends rhythmic signals down the intercostal nerves telling the muscles between my ribs when to lift me.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'mechanical', 'message' => 'My sternum sits right in front of the heart; in CPR, pressing on it squeezes the heart and keeps blood moving.'],
            ['partner' => 'Bone marrow', 'organ' => null, 'channel' => 'blood', 'message' => 'The red marrow inside my sternum and ribs sends new red cells, white cells and platelets into the blood every day.'],
        ],
        'narration' => 'I am your rib cage: twelve pairs of ribs, a breastbone and twelve vertebrae, built around '
            .'your heart and lungs. I am not a stiff box. My ribs hinge at your spine, and bendy cartilage links '
            .'them to your sternum, so every time you breathe in, I lift and widen, and your lungs follow me '
            .'open. I do this around twenty thousand times a day without you noticing. I also make blood: the '
            .'marrow inside my sternum and ribs never stops producing new cells. Help me by sitting tall instead of '
            .'slouching over your phone, and give me a good run now and then. Deep breaths keep my joints '
            .'moving and my muscles strong.',
        'daily_numbers' => [
            ['label' => 'Breaths that lift the ribs', 'value' => 'About 17,000–29,000 a day at rest'],
            ['label' => 'Air moved at rest', 'value' => 'About 500 mL with each quiet breath'],
            ['label' => 'Chest expansion on a deep breath', 'value' => 'About 5–8 cm around the chest in a healthy adult'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'rib-fracture',
            'name' => 'Rib fracture',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.65,
            'target_structure' => 'rib-cage__true-ribs',
            'summary' => 'A crack or break in one or more ribs, most often the middle ribs on the side of the chest. '
                .'It usually heals on its own in about six weeks, but a sharp broken end can injure the lung beneath it.',
            'causes' => [
                'A fall or a blow to the chest in sport',
                'Road accidents',
                'Severe coughing in someone whose bones are thin from osteoporosis',
            ],
            'signs' => [
                'Sharp chest pain that worsens with breathing, coughing or twisting',
                'Tenderness over one spot on a rib',
                'Shortness of breath, which needs urgent medical help',
            ],
            'prevention' => [
                'Wear a seat belt and use protective gear in contact sports',
                'Keep bones strong with calcium, vitamin D and weight-bearing exercise',
                'After a chest injury, keep breathing deeply despite the pain to avoid a chest infection, and see a doctor',
            ],
        ],
        [
            'slug' => 'costochondritis',
            'name' => 'Costochondritis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.5,
            'target_structure' => 'rib-cage__costal-cartilages',
            'summary' => 'Inflammation where the costal cartilages join the sternum. It causes chest-wall pain that '
                .'can be frightening but is harmless and usually settles within weeks.',
            'causes' => [
                'Straining the chest with heavy lifting or hard exercise',
                'Repeated forceful coughing, for example after a chest infection',
                'Often no clear cause is found',
            ],
            'signs' => [
                'Sharp or aching pain beside the breastbone',
                'Pain that is worse when pressing on the spot, twisting or taking a deep breath',
                'Usually on the left side and affecting more than one rib',
            ],
            'prevention' => [
                'Warm up before exercise and build up weights gradually',
                'Rest from activities that bring on the pain',
                'Always get new chest pain checked by a doctor to rule out a heart or lung cause',
            ],
        ],
        [
            'slug' => 'osteoporosis-of-the-thoracic-spine',
            'name' => 'Osteoporosis of the thoracic spine',
            'category' => 'ageing',
            'visual_preset' => 'demineralisation',
            'intensity' => 0.6,
            'target_structure' => 'rib-cage__thoracic-vertebrae',
            'summary' => 'Bones lose mineral and become porous and fragile with age. The thoracic vertebrae may '
                .'collapse at the front into wedge shapes, so the upper back curves forward and the chest becomes '
                .'shorter and more cramped.',
            'causes' => [
                'Ageing, especially in women after menopause',
                'Low calcium and vitamin D intake over many years',
                'Smoking, heavy drinking and lack of exercise',
            ],
            'signs' => [
                'Often none until a bone breaks',
                'Loss of height and a stooped, rounded upper back',
                'Sudden back pain after a minor strain',
            ],
            'prevention' => [
                'Build strong bones in your teens with exercise, calcium and vitamin D',
                'Keep active throughout life',
                'Do not smoke',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'rib-cage-a-cage-that-breathes',
            'title' => 'The Rib Cage: A Cage That Breathes',
            'description' => 'Find the parts of the sternum and the three kinds of ribs, and see how the cage moves every time you breathe.',
            'objective' => 'Identify the parts of the rib cage and explain how its movement helps you breathe.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Put a hand on your chest and breathe in deeply. You can feel it rise and widen. The rib cage is a protective shield that also moves.',
                        'outcomes' => [
                            'Find the three parts of the sternum.',
                            'Tell true, false and floating ribs apart by how they attach at the front.',
                            'Explain how the ribs move when you breathe in.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Down the breastbone',
                    'payload' => [
                        'instruction' => 'Look at the front of the cage. Find the broad manubrium at the top, the long body of the sternum below it, and the small xiphoid process at the tip.',
                        'structures' => ['manubrium', 'body-of-sternum', 'xiphoid-process'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Three kinds of rib',
                    'payload' => [
                        'instruction' => 'Find the true ribs, which reach the sternum on their own cartilage; the false ribs, whose cartilages join the rib above; and the floating ribs at the bottom, which have no front attachment. Then find the costal cartilages that connect them.',
                        'structures' => ['true-ribs', 'false-ribs', 'floating-ribs', 'costal-cartilages'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Pump handle and bucket handle',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Hinged at the back',
                                'body' => 'Every rib forms small joints with a thoracic vertebra. These joints let the rib rotate upward, like a handle lifted on its hinge.',
                            ],
                            [
                                'heading' => 'Pump handle',
                                'body' => 'The upper ribs slope downward. When they are lifted, their front ends and the sternum move forward, deepening the chest from front to back.',
                            ],
                            [
                                'heading' => 'Bucket handle',
                                'body' => 'The lower ribs swing outward as they rise, like the handle of a bucket, widening the chest from side to side.',
                            ],
                            [
                                'heading' => 'Why air flows in',
                                'body' => 'With the diaphragm flattening below, the chest gets bigger in every direction. The pressure inside the lungs drops below the air pressure outside, so air flows in. Breathing out at rest is passive: the muscles relax and the cage springs back.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Top to bottom',
                    'payload' => [
                        'instruction' => 'Select the ribs from the top of the cage to the bottom: the first ribs, then the true ribs, the false ribs and the floating ribs.',
                        'structures' => ['first-ribs', 'true-ribs', 'false-ribs', 'floating-ribs'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Why are the 11th and 12th ribs called floating ribs?',
                        'reference' => 'rib-cage-a-cage-that-breathes.floating-ribs',
                    ],
                    'question' => [
                        'explanation' => 'The 11th and 12th ribs are attached to the vertebrae at the back but have no attachment to the sternum or to other cartilages at the front; their tips end in the muscles of the abdominal wall.',
                        'options' => [
                            ['value' => 'no-front', 'label' => 'They have no attachment at the front', 'correct' => true],
                            ['value' => 'no-back', 'label' => 'They are not attached to the spine'],
                            ['value' => 'cartilage', 'label' => 'They are made only of cartilage'],
                            ['value' => 'move-most', 'label' => 'They move more than any other rib when you breathe'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A person with a broken rib takes only small, shallow breaths because deep breaths hurt. Using what you know about how the ribs move, explain why breathing hurts, and why doctors still encourage them to take some deep breaths.',
                        'placeholder' => 'What happens to the ribs with each breath, and what happens to lungs that are never fully opened?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'rib-cage.spatial.xiphoid-process',
            'type' => 'spatial',
            'question' => 'Find the small pointed tip at the bottom of the breastbone.',
            'answer' => 'xiphoid-process',
            'difficulty' => 1,
            'explanation' => 'The xiphoid process is the lowest part of the sternum. It is cartilage in children and slowly turns to bone.',
        ],
        [
            'key' => 'rib-cage.spatial.floating-ribs',
            'type' => 'spatial',
            'question' => 'Find the lowest ribs, which have no attachment at the front of the body.',
            'answer' => 'floating-ribs',
            'difficulty' => 1,
            'explanation' => 'The 11th and 12th pairs are the floating ribs. They end freely in the muscles of the abdominal wall and help protect the kidneys.',
        ],
        [
            'key' => 'rib-cage.spatial.manubrium',
            'type' => 'spatial',
            'question' => 'Find the upper part of the sternum, where the collarbones and first ribs attach.',
            'answer' => 'manubrium',
            'difficulty' => 2,
            'explanation' => 'The manubrium joins the clavicles and first ribs. Its lower edge forms the sternal angle with the body of the sternum, where the 2nd rib attaches.',
            'metadata' => ['hint' => 'Look at the very top of the breastbone.'],
        ],
        [
            'key' => 'rib-cage.spatial.costal-cartilages',
            'type' => 'spatial',
            'question' => 'Find the bars of flexible tissue that connect the ribs to the sternum and make the cage springy.',
            'answer' => 'costal-cartilages',
            'difficulty' => 2,
            'explanation' => 'The costal cartilages are made of hyaline cartilage. They let the cage bend when you breathe and absorb blows.',
        ],
        [
            'key' => 'rib-cage.mcq.true-ribs',
            'type' => 'mcq',
            'question' => 'How many pairs of true ribs does a person usually have?',
            'difficulty' => 1,
            'explanation' => 'Seven pairs (ribs 1–7) attach to the sternum through their own costal cartilages. Three pairs are false and two are floating.',
            'options' => [
                ['value' => '5', 'label' => '5'],
                ['value' => '7', 'label' => '7', 'correct' => true],
                ['value' => '10', 'label' => '10'],
                ['value' => '12', 'label' => '12'],
            ],
        ],
        [
            'key' => 'rib-cage.mcq.inhalation',
            'type' => 'mcq',
            'question' => 'What happens to the ribs when you breathe in?',
            'difficulty' => 1,
            'explanation' => 'The external intercostal muscles lift the ribs upward and outward while the diaphragm flattens, so the chest gets bigger and air flows in.',
            'options' => [
                ['value' => 'up-out', 'label' => 'They move up and out', 'correct' => true],
                ['value' => 'down-in', 'label' => 'They move down and in'],
                ['value' => 'still', 'label' => 'They do not move at all'],
                ['value' => 'back', 'label' => 'They slide backwards into the spine'],
            ],
        ],
        [
            'key' => 'rib-cage.mcq.false-ribs',
            'type' => 'mcq',
            'question' => 'What makes the 8th, 9th and 10th ribs "false" ribs?',
            'difficulty' => 2,
            'explanation' => 'Their cartilages join the cartilage of the rib above instead of reaching the sternum directly. Together they form the costal margin.',
            'options' => [
                ['value' => 'no-spine', 'label' => 'They are not joined to the vertebrae'],
                ['value' => 'indirect', 'label' => 'They reach the sternum only through the cartilage of the rib above', 'correct' => true],
                ['value' => 'cartilage-only', 'label' => 'They are made of cartilage, not bone'],
                ['value' => 'fused', 'label' => 'They are fused to each other'],
            ],
        ],
        [
            'key' => 'rib-cage.mcq.marrow',
            'type' => 'mcq',
            'question' => 'Besides protection and breathing, what important job does the sternum do throughout adult life?',
            'difficulty' => 3,
            'explanation' => 'The sternum, like the ribs, vertebrae and pelvis, keeps red bone marrow in adults. Doctors can take a marrow sample from it.',
            'options' => [
                ['value' => 'blood-cells', 'label' => 'Its red bone marrow makes blood cells', 'correct' => true],
                ['value' => 'hormones', 'label' => 'It releases the hormone that controls breathing'],
                ['value' => 'bile', 'label' => 'It stores bile'],
                ['value' => 'lymph', 'label' => 'It filters lymph'],
            ],
        ],
        [
            'key' => 'rib-cage.mcq.scenario-fracture',
            'type' => 'mcq',
            'question' => 'A footballer is kicked in the side of the chest. It hurts to breathe, and over the next hour he becomes more and more short of breath. Why is this worrying?',
            'difficulty' => 3,
            'explanation' => 'Increasing breathlessness after a rib injury suggests that a broken rib end may have punctured the lung, letting air collect around it so it collapses. He needs urgent medical care.',
            'options' => [
                ['value' => 'muscle', 'label' => 'He has only bruised a chest muscle'],
                ['value' => 'lung', 'label' => 'A broken rib may have punctured his lung', 'correct' => true],
                ['value' => 'tired', 'label' => 'He is tired from running'],
                ['value' => 'stomach', 'label' => 'He has winded his stomach'],
            ],
        ],
        [
            'key' => 'rib-cage.mcq.scenario-cpr',
            'type' => 'mcq',
            'question' => 'You are shown how to do CPR on a training dummy. Where should you place the heel of your hand to squeeze the heart most effectively?',
            'difficulty' => 2,
            'explanation' => 'On the lower half of the sternum, in the centre of the chest. The heart lies directly behind it, and pressing on the xiphoid process or the ribs could break them without pumping the heart well.',
            'options' => [
                ['value' => 'lower-sternum', 'label' => 'On the lower half of the sternum, in the centre of the chest', 'correct' => true],
                ['value' => 'xiphoid', 'label' => 'On the xiphoid process'],
                ['value' => 'left-ribs', 'label' => 'On the left ribs over the heart'],
                ['value' => 'abdomen', 'label' => 'On the upper abdomen'],
            ],
        ],
        [
            'key' => 'rib-cage.short.muscles',
            'type' => 'short_answer',
            'question' => 'Name the muscles between the ribs that lift them when you breathe in.',
            'difficulty' => 2,
            'explanation' => 'The external intercostal muscles. The diaphragm is the main muscle of breathing, but the intercostals lift the ribs.',
            'metadata' => [
                'rubric' => ['accepted' => ['intercostal']],
            ],
        ],
        [
            'key' => 'rib-cage.short.sternum',
            'type' => 'short_answer',
            'question' => 'What is the scientific name for the breastbone?',
            'difficulty' => 1,
            'explanation' => 'The sternum, made of the manubrium, the body and the xiphoid process.',
            'metadata' => [
                'rubric' => ['accepted' => ['sternum']],
            ],
        ],
    ],

];

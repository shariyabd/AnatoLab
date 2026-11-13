<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Peripheral nerves — English source (handover 19, contracts C2 and C4).
|
| Lane B2-NEURO-SENSE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones listed
| for this organ in public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Peripheral nerves',
        'scientific_name' => 'Systema nervosum periphericum',
        'system' => 'nervous',
        'tagline' => 'The body’s living wiring',
        'description' => 'The network of nerves that branches out from the brain and spinal cord to every muscle, gland '
            .'and patch of skin. Sensory fibres carry information in, motor fibres carry commands out, and autonomic '
            .'fibres run the organs without you having to think about them.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'How many', 'value' => '12 pairs of cranial nerves from the brain and 31 pairs of spinal nerves from the spinal cord'],
            ['icon' => 'ruler', 'label' => 'Largest nerve', 'value' => 'The sciatic nerve — up to about 2 cm wide where it leaves the pelvis'],
            ['icon' => 'map-pin', 'label' => 'Longest cells', 'value' => 'Single nerve fibres run from the lower back to the toes, about a metre long'],
            ['icon' => 'zap', 'label' => 'Signal speed', 'value' => 'From about 1 m/s in thin pain fibres to 120 m/s in thick myelinated fibres'],
            ['icon' => 'activity', 'label' => 'Three kinds of fibre', 'value' => 'Sensory, motor and autonomic'],
            ['icon' => 'clock', 'label' => 'Repair', 'value' => 'A cut nerve can regrow about 1 mm a day'],
        ],
        'did_you_know' => 'Hitting your “funny bone” is really hitting your ulnar nerve. Behind the elbow it runs in a groove '
            .'with only skin over it, so a knock there sends a tingling jolt all the way to your little finger.',
        'medical_importance' => 'Diabetes is the most common cause of nerve damage (neuropathy) worldwide. When the feet lose '
            .'feeling, small cuts and burns go unnoticed, turn into ulcers and can lead to amputation, so people with '
            .'diabetes are taught to check their feet every day. Pressure on a nerve causes carpal tunnel syndrome in the '
            .'wrist and sciatica in the leg. Leprosy, which still occurs in Bangladesh, damages nerves in the skin and '
            .'limbs, but it is fully curable with free multidrug treatment when caught early.',
    ],

    'structures' => [
        [
            'slug' => 'brachial-plexus',
            'name' => 'Brachial plexus',
            'taTerm' => 'Plexus brachialis',
            'node' => 'peripheral-nerves__brachial-plexus',
            'description' => 'A network formed by the nerve roots from C5 to T1, which join, split and rejoin before becoming the nerves of the arm.',
            'function' => 'Sorts the fibres so that each nerve of the arm carries fibres from several spinal segments — one '
                .'damaged root rarely paralyses a whole muscle.',
            'location' => 'From the side of the neck, behind the collarbone and into the armpit.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'median-nerve',
            'name' => 'Median nerve',
            'taTerm' => 'Nervus medianus',
            'node' => 'peripheral-nerves__median-nerve',
            'description' => 'A nerve of the arm that runs down the middle of the front of the arm and forearm and through the carpal tunnel at the wrist.',
            'function' => 'Moves most of the muscles that bend the wrist and fingers and the muscles of the thumb, and gives '
                .'feeling to the palm side of the thumb, index, middle and half of the ring finger.',
            'location' => 'Down the middle of the arm, in front of the elbow, and through the carpal tunnel into the palm.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'ulnar-nerve',
            'name' => 'Ulnar nerve',
            'taTerm' => 'Nervus ulnaris',
            'node' => 'peripheral-nerves__ulnar-nerve',
            'description' => 'A nerve of the arm that runs along the inner side, passing behind the elbow — the “funny bone”.',
            'function' => 'Controls most of the small muscles of the hand used for fine finger movements, and gives feeling '
                .'to the little finger and half of the ring finger.',
            'location' => 'Down the inner side of the arm, in a groove behind the inner bump of the elbow, then along the little-finger side of the forearm.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'radial-nerve',
            'name' => 'Radial nerve',
            'taTerm' => 'Nervus radialis',
            'node' => 'peripheral-nerves__radial-nerve',
            'description' => 'The largest branch of the brachial plexus, which spirals around the back of the upper arm bone.',
            'function' => 'Supplies the triceps and the muscles that straighten the elbow, wrist and fingers, and gives feeling to the back of the hand.',
            'location' => 'Winds around the back of the humerus in a spiral groove, then runs down the thumb side of the forearm.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'phrenic-nerve',
            'name' => 'Phrenic nerve',
            'taTerm' => 'Nervus phrenicus',
            'node' => 'peripheral-nerves__phrenic-nerve',
            'description' => 'A nerve formed from the cervical roots C3, C4 and C5, one on each side of the body.',
            'function' => 'The only motor nerve of the diaphragm — it triggers every breath you take, awake or asleep.',
            'location' => 'Runs down the neck, then through the chest beside the heart, to reach the diaphragm.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'vagus-nerve',
            'name' => 'Vagus nerve (cranial nerve X)',
            'taTerm' => 'Nervus vagus',
            'node' => 'peripheral-nerves__vagus-nerve',
            'description' => 'The tenth cranial nerve and the longest one. Its name means “wandering”, because it travels from the brainstem as far as the abdomen.',
            'function' => 'Carries the calming parasympathetic signals that slow the heart and switch on digestion, brings '
                .'information from the organs back to the brain, and moves the muscles of the throat and voice box.',
            'location' => 'Leaves the brainstem, runs down the neck beside the carotid artery, and passes through the chest into the abdomen.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'femoral-nerve',
            'name' => 'Femoral nerve',
            'taTerm' => 'Nervus femoralis',
            'node' => 'peripheral-nerves__femoral-nerve',
            'description' => 'The main nerve of the front of the thigh, formed from the lumbar roots L2 to L4.',
            'function' => 'Moves the quadriceps, which straighten the knee when you climb stairs or kick a ball, and gives feeling to the front of the thigh and the inner leg.',
            'location' => 'Passes out of the abdomen under the inguinal ligament into the front of the thigh.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'sciatic-nerve',
            'name' => 'Sciatic nerve',
            'taTerm' => 'Nervus ischiadicus',
            'node' => 'peripheral-nerves__sciatic-nerve',
            'description' => 'The largest and thickest nerve in the body, formed from the roots L4 to S3.',
            'function' => 'Moves the hamstrings and, through its branches, every muscle below the knee. It carries feeling from most of the leg and the foot.',
            'location' => 'Leaves the pelvis deep in the buttock, under the gluteus maximus, and runs down the back of the thigh to just above the knee.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'tibial-nerve',
            'name' => 'Tibial nerve',
            'taTerm' => 'Nervus tibialis',
            'node' => 'peripheral-nerves__tibial-nerve',
            'description' => 'The larger of the two branches of the sciatic nerve.',
            'function' => 'Moves the calf muscles that point the foot and lift you onto your toes, and the small muscles of the sole, and gives feeling to the sole of the foot.',
            'location' => 'Runs through the back of the knee, down the back of the leg and behind the inner ankle bone into the sole.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'common-fibular-nerve',
            'name' => 'Common fibular (peroneal) nerve',
            'taTerm' => 'Nervus fibularis communis',
            'node' => 'peripheral-nerves__common-fibular-nerve',
            'description' => 'The smaller branch of the sciatic nerve, which wraps around the outside of the leg just below the knee.',
            'function' => 'Moves the muscles that lift the foot and toes and turn the foot outwards, and gives feeling to the outer leg and the top of the foot. Damage causes “foot drop”.',
            'location' => 'Winds around the neck of the fibula on the outer side of the knee, where it lies just under the skin and is easily injured.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'A nerve looks like a white cord, but inside it is a cable of thousands of nerve fibres bundled '
            .'together with their own blood vessels. Each fibre is the long axon of one nerve cell. Many are wrapped in '
            .'myelin, a fatty insulation with small gaps, so the electrical signal jumps from gap to gap and travels up '
            .'to a hundred times faster. Sensory fibres start at receptors in the skin, muscles and organs and carry news '
            .'to the spinal cord and brain. Motor fibres carry commands the other way; at each muscle they release a '
            .'chemical messenger, acetylcholine, that makes it contract. Autonomic fibres, such as those in the vagus '
            .'nerve, adjust the heart, gut and glands on their own. Unlike the brain and spinal cord, a peripheral nerve '
            .'can slowly regrow after it is cut, about a millimetre a day.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'B vitamins', 'detail' => 'Vitamins B1, B6 and B12 from fish, eggs, milk, meat, pulses and whole grains keep nerve fibres and their myelin healthy.'],
            ['icon' => 'droplet', 'title' => 'Steady blood sugar', 'detail' => 'Nerves are fed by tiny blood vessels that high blood sugar slowly damages, so a balanced diet and diabetes control protect them.'],
            ['icon' => 'activity', 'title' => 'Regular movement', 'detail' => 'Exercise keeps blood flowing to the nerves and the muscles they control.'],
            ['icon' => 'hourglass', 'title' => 'Breaks from pressure', 'detail' => 'Change position often: leaning on your elbows, crossing your legs for long or bending your wrists while typing presses on nerves.'],
            ['icon' => 'shield', 'title' => 'Daily foot care', 'detail' => 'Check your feet for cuts and blisters and wear shoes that fit — especially important for anyone with diabetes.'],
        ],
        'harms' => [
            ['icon' => 'droplet', 'title' => 'High blood sugar', 'detail' => 'Years of poorly controlled diabetes damage nerves, starting in the feet.'],
            ['icon' => 'x-circle', 'title' => 'Too much alcohol', 'detail' => 'Alcohol is toxic to nerve fibres and drains the body of vitamin B1, causing burning and numb feet.'],
            ['icon' => 'weight', 'title' => 'Pressure and repeated strain', 'detail' => 'Long pressure or the same movement repeated for hours can squeeze a nerve, as in carpal tunnel syndrome.'],
            ['icon' => 'alert', 'title' => 'Injuries and wrongly placed injections', 'detail' => 'Deep cuts and broken bones can tear nerves, and an injection given in the wrong part of the buttock can hit the sciatic nerve.'],
            ['icon' => 'dna', 'title' => 'Infections such as leprosy and shingles', 'detail' => 'Leprosy bacteria and the shingles virus attack nerves directly; both need early treatment.'],
        ],
        'communication' => [
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'I carry touch, pain and position signals from the skin and muscles into the spinal cord, and I bring its commands back out to the muscles.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'nerve', 'message' => 'Through my vagus nerve, the brainstem keeps the resting heart slow; without it, the heart would beat at about 100 times a minute.'],
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'nerve', 'message' => 'My phrenic nerves send the signal “contract now” to the diaphragm, and it pulls air into the lungs with every breath.'],
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'nerve', 'message' => 'When you smell or taste food, my vagus nerve tells the stomach to start churning and making acid before the food arrives.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Most fibres in my vagus nerve carry news upwards, telling the brain how full the stomach is and how the heart and lungs are doing.'],
        ],
        'narration' => 'I am your peripheral nerves, the living wiring that connects your brain and spinal cord to every '
            .'finger, toe and organ. Right now my sensory fibres are telling your brain how this chair feels and where '
            .'your feet are. My motor fibres carry the commands that move your eyes across this page. My phrenic nerves '
            .'make you breathe, and my vagus nerve keeps your heart calm. I can send some signals at over 400 kilometres '
            .'an hour. If I am cut, I can slowly grow back, about a millimetre a day. Help me by eating foods rich in B '
            .'vitamins, keeping your blood sugar steady, and changing position when your arm or leg starts to tingle.',
        'daily_numbers' => [
            ['label' => 'Breaths triggered by the phrenic nerves', 'value' => 'About 20,000 a day'],
            ['label' => 'Fastest signal', 'value' => 'About 120 metres per second'],
            ['label' => 'Regrowth after an injury', 'value' => 'About 1 mm a day'],
            ['label' => 'Heartbeats kept calm by the vagus nerve', 'value' => 'About 100,000 a day'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'diabetic-neuropathy',
            'name' => 'Diabetic neuropathy',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.75,
            'target_structure' => 'peripheral-nerves__tibial-nerve',
            'summary' => 'Nerve damage caused by years of high blood sugar. The longest fibres suffer first, so numbness and '
                .'pain usually begin in the toes and soles and slowly spread upwards.',
            'causes' => [
                'Poorly controlled type 1 or type 2 diabetes',
                'Having diabetes for many years',
                'Smoking and high blood pressure, which damage the small vessels that feed nerves',
            ],
            'signs' => [
                'Numbness, tingling or burning in the feet',
                'Cuts or blisters on the feet that the person did not feel',
                'Weakness and poor balance',
            ],
            'prevention' => [
                'Keep blood sugar within the target your doctor sets',
                'Check your feet every day and wear well-fitting shoes',
                'Do not smoke, and stay active',
            ],
        ],
        [
            'slug' => 'carpal-tunnel-syndrome',
            'name' => 'Carpal tunnel syndrome',
            'category' => 'lifestyle',
            'visual_preset' => 'swelling',
            'intensity' => 0.55,
            'target_structure' => 'peripheral-nerves__median-nerve',
            'summary' => 'The median nerve is squeezed where it passes through a narrow tunnel of bone and ligament at the '
                .'wrist, causing tingling and weakness in the thumb side of the hand.',
            'causes' => [
                'Repeated bending of the wrist, as in long typing, sewing or using hand tools',
                'Swelling in the wrist from pregnancy, arthritis or an underactive thyroid',
                'Diabetes',
            ],
            'signs' => [
                'Tingling or numbness in the thumb, index and middle fingers, often at night',
                'A weak grip and dropping things',
                'Shaking the hand brings relief',
            ],
            'prevention' => [
                'Keep your wrists straight when typing and take regular breaks',
                'Stretch your hands and change tasks during long repetitive work',
                'See a doctor if tingling lasts, before the thumb muscles weaken',
            ],
        ],
        [
            'slug' => 'sciatica',
            'name' => 'Sciatica',
            'category' => 'injury',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => 'peripheral-nerves__sciatic-nerve',
            'summary' => 'Pain that shoots from the lower back through the buttock and down the leg because one of the nerve '
                .'roots that forms the sciatic nerve is pressed on and irritated, most often by a slipped disc.',
            'causes' => [
                'A slipped (herniated) disc in the lower back',
                'Lifting heavy loads with a bent back',
                'Narrowing of the spinal canal with age',
            ],
            'signs' => [
                'Sharp or burning pain running down the back of one leg',
                'Tingling or numbness in the leg or foot',
                'Pain that is worse when coughing, sneezing or sitting for long',
            ],
            'prevention' => [
                'Lift with bent knees and a straight back',
                'Keep the back and belly muscles strong',
                'Get urgent help if there is weakness in both legs or loss of bladder control',
            ],
        ],
        [
            'slug' => 'leprosy-neuritis',
            'name' => 'Leprosy nerve damage',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.5,
            'target_structure' => 'peripheral-nerves__ulnar-nerve',
            'summary' => 'Leprosy is a bacterial infection that attacks nerves close to the skin. Affected nerves, often the '
                .'ulnar nerve at the elbow, become thick and tender and stop working, leaving patches of numb skin and '
                .'weak hands or feet.',
            'causes' => [
                'The bacterium Mycobacterium leprae, spread by droplets during long close contact with an untreated person',
                'It is not spread by touch, and most people are naturally immune',
            ],
            'signs' => [
                'Pale or reddish skin patches with no feeling',
                'Thickened, tender nerves, especially at the elbow and knee',
                'Weakness of the hand or foot, and painless injuries',
            ],
            'prevention' => [
                'See a doctor early about any numb skin patch; treatment is free and cures the infection',
                'Complete the full course of multidrug therapy',
                'Treat affected people with respect: once treatment starts, they are no longer infectious',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'peripheral-nerves-the-bodys-wiring',
            'title' => 'Peripheral Nerves: The Body’s Wiring',
            'description' => 'Trace the major nerves of the arm, leg and trunk and learn what each one controls.',
            'objective' => 'Identify the major peripheral nerves and explain the difference between sensory, motor and autonomic fibres.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Every movement you make and every sensation you feel travels along a peripheral nerve. Knowing their paths explains why a knock on the elbow makes your little finger tingle.',
                        'outcomes' => [
                            'Find the brachial plexus and the median, ulnar and radial nerves of the arm.',
                            'Find the femoral, sciatic, tibial and common fibular nerves of the leg.',
                            'Explain what sensory, motor and autonomic fibres do, using the phrenic and vagus nerves as examples.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The nerves of the arm',
                    'payload' => [
                        'instruction' => 'Find the brachial plexus near the armpit. Follow it into the arm and find the median nerve down the middle, the ulnar nerve on the inner side and the radial nerve winding around the back.',
                        'structures' => ['brachial-plexus', 'median-nerve', 'ulnar-nerve', 'radial-nerve'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The nerves of the leg',
                    'payload' => [
                        'instruction' => 'Find the femoral nerve at the front of the thigh and the thick sciatic nerve at the back. Follow the sciatic nerve down to where it splits into the tibial nerve and the common fibular nerve.',
                        'structures' => ['femoral-nerve', 'sciatic-nerve', 'tibial-nerve', 'common-fibular-nerve'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Three kinds of message',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Sensory fibres: news coming in',
                                'body' => 'Sensory fibres start at receptors for touch, pain, temperature and stretch. When you knock your ulnar nerve at the elbow, these fibres fire and your brain feels it as tingling in the little finger, where the nerve normally reports from.',
                            ],
                            [
                                'heading' => 'Motor fibres: commands going out',
                                'body' => 'Motor fibres end on muscles. The radial nerve straightens the wrist, the femoral nerve straightens the knee and the phrenic nerve pulls down the diaphragm. If a motor nerve is cut, its muscles become weak and waste away.',
                            ],
                            [
                                'heading' => 'Autonomic fibres: running the organs',
                                'body' => 'The vagus nerve carries parasympathetic fibres that slow the heart and switch on digestion — the “rest and digest” system. You cannot choose to use them; they work automatically.',
                            ],
                            [
                                'heading' => 'Myelin makes it fast',
                                'body' => 'Many fibres are wrapped in myelin with small gaps along it. The signal jumps from gap to gap, reaching up to 120 metres per second, while thin unmyelinated pain fibres crawl at about 1 metre per second.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'The nerves that keep you alive',
                    'payload' => [
                        'instruction' => 'Select the two nerves that work day and night without you deciding: first the one that makes you breathe, then the one that calms your heart.',
                        'structures' => ['phrenic-nerve', 'vagus-nerve'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which nerve is hit when you bang your “funny bone” and feel tingling in your little finger?',
                        'reference' => 'peripheral-nerves-the-bodys-wiring.funny-bone',
                    ],
                    'question' => [
                        'explanation' => 'The ulnar nerve passes in a groove behind the elbow with only skin covering it. It gives feeling to the little finger, so your brain feels the knock there.',
                        'options' => [
                            ['value' => 'median', 'label' => 'The median nerve'],
                            ['value' => 'ulnar', 'label' => 'The ulnar nerve', 'correct' => true],
                            ['value' => 'radial', 'label' => 'The radial nerve'],
                            ['value' => 'phrenic', 'label' => 'The phrenic nerve'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Your leg “falls asleep” after you sit cross-legged for a long time, then tingles as you stand up. Using what you know about nerves and their blood supply, explain what happened.',
                        'placeholder' => 'What was pressing on the nerve, and what does a nerve need from its blood vessels?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'peripheral-nerves.spatial.sciatic-nerve',
            'type' => 'spatial',
            'question' => 'Find the largest and thickest nerve in the body, which runs down the back of the thigh.',
            'answer' => 'sciatic-nerve',
            'difficulty' => 1,
            'explanation' => 'The sciatic nerve leaves the pelvis deep in the buttock and runs down the back of the thigh. Above the knee it divides into the tibial and common fibular nerves.',
            'metadata' => ['hint' => 'Look at the back of the thigh.'],
        ],
        [
            'key' => 'peripheral-nerves.spatial.ulnar-nerve',
            'type' => 'spatial',
            'question' => 'Find the nerve that runs behind the elbow — the one you hit when you bang your “funny bone”.',
            'answer' => 'ulnar-nerve',
            'difficulty' => 1,
            'explanation' => 'The ulnar nerve lies in a groove behind the elbow with only skin over it. It controls the small muscles of the hand and gives feeling to the little finger.',
        ],
        [
            'key' => 'peripheral-nerves.spatial.phrenic-nerve',
            'type' => 'spatial',
            'question' => 'Find the nerve that runs from the neck through the chest to make the diaphragm contract.',
            'answer' => 'phrenic-nerve',
            'difficulty' => 2,
            'explanation' => 'The phrenic nerve comes from the cervical roots C3, C4 and C5 and is the only motor nerve of the diaphragm.',
            'metadata' => ['hint' => 'It passes beside the heart on its way down.'],
        ],
        [
            'key' => 'peripheral-nerves.spatial.common-fibular-nerve',
            'type' => 'spatial',
            'question' => 'Find the nerve that wraps around the outside of the leg just below the knee, where it is easily injured.',
            'answer' => 'common-fibular-nerve',
            'difficulty' => 3,
            'explanation' => 'The common fibular nerve winds around the neck of the fibula just under the skin. If it is injured, the person cannot lift the foot and it drags — “foot drop”.',
        ],
        [
            'key' => 'peripheral-nerves.mcq.cranial-pairs',
            'type' => 'mcq',
            'question' => 'How many pairs of cranial nerves leave the brain?',
            'difficulty' => 1,
            'explanation' => 'There are 12 pairs of cranial nerves, which leave the brain directly. The vagus nerve is the tenth. The 31 pairs of spinal nerves leave the spinal cord.',
            'options' => [
                ['value' => '10', 'label' => '10'],
                ['value' => '12', 'label' => '12', 'correct' => true],
                ['value' => '31', 'label' => '31'],
                ['value' => '43', 'label' => '43'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.mcq.carpal-tunnel',
            'type' => 'mcq',
            'question' => 'Which nerve is squeezed in carpal tunnel syndrome?',
            'difficulty' => 2,
            'explanation' => 'The median nerve passes through the carpal tunnel at the wrist. When it is squeezed, the thumb, index and middle fingers tingle and the thumb muscles weaken.',
            'options' => [
                ['value' => 'median', 'label' => 'The median nerve', 'correct' => true],
                ['value' => 'ulnar', 'label' => 'The ulnar nerve'],
                ['value' => 'radial', 'label' => 'The radial nerve'],
                ['value' => 'femoral', 'label' => 'The femoral nerve'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.mcq.myelin',
            'type' => 'mcq',
            'question' => 'What does the myelin sheath around many nerve fibres do?',
            'difficulty' => 2,
            'explanation' => 'Myelin insulates the fibre and lets the signal jump from gap to gap, so it travels much faster — up to about 120 metres per second.',
            'options' => [
                ['value' => 'faster', 'label' => 'It makes signals travel much faster', 'correct' => true],
                ['value' => 'blood', 'label' => 'It carries blood to the nerve'],
                ['value' => 'hormone', 'label' => 'It releases hormones into the blood'],
                ['value' => 'slower', 'label' => 'It slows signals down to save energy'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.mcq.vagus-heart',
            'type' => 'mcq',
            'question' => 'What do signals in the vagus nerve do to the heart?',
            'difficulty' => 2,
            'explanation' => 'The vagus nerve carries parasympathetic signals that slow the heart. Sympathetic nerves and adrenaline speed it up.',
            'options' => [
                ['value' => 'speed-up', 'label' => 'They speed it up'],
                ['value' => 'slow-down', 'label' => 'They slow it down', 'correct' => true],
                ['value' => 'stop', 'label' => 'They stop it between breaths'],
                ['value' => 'nothing', 'label' => 'They have no effect on the heart'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.mcq.scenario-diabetic-foot',
            'type' => 'mcq',
            'question' => 'A grandfather who has had diabetes for 15 years steps on a nail but feels nothing. He only notices the wound days later, when it is infected. What is the best explanation?',
            'difficulty' => 2,
            'explanation' => 'Years of high blood sugar have damaged the sensory nerves of his feet (diabetic neuropathy), so pain no longer warns him. This is why people with diabetes should check their feet every day.',
            'options' => [
                ['value' => 'thick-skin', 'label' => 'Older people have skin too thick to feel a nail'],
                ['value' => 'neuropathy', 'label' => 'High blood sugar has damaged the sensory nerves in his feet', 'correct' => true],
                ['value' => 'brain', 'label' => 'Diabetes has damaged the pain centre in his brain'],
                ['value' => 'muscle', 'label' => 'His calf muscles have become too weak'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.mcq.scenario-wrist-drop',
            'type' => 'mcq',
            'question' => 'A boy breaks the middle of his upper arm bone in a fall. Afterwards he cannot lift his wrist — his hand hangs limply downwards. Which nerve was most likely injured?',
            'difficulty' => 3,
            'explanation' => 'The radial nerve winds around the back of the humerus in a spiral groove, so a break there can injure it. It supplies the muscles that straighten the wrist, and without them the hand drops — “wrist drop”.',
            'options' => [
                ['value' => 'median', 'label' => 'The median nerve'],
                ['value' => 'ulnar', 'label' => 'The ulnar nerve'],
                ['value' => 'radial', 'label' => 'The radial nerve', 'correct' => true],
                ['value' => 'phrenic', 'label' => 'The phrenic nerve'],
            ],
        ],
        [
            'key' => 'peripheral-nerves.short.sciatic',
            'type' => 'short_answer',
            'question' => 'Name the longest and thickest nerve in the human body.',
            'difficulty' => 1,
            'explanation' => 'The sciatic nerve, which runs from the lower back through the buttock and down the back of the thigh.',
            'metadata' => [
                'rubric' => ['accepted' => ['sciatic', 'ischiadic']],
            ],
        ],
        [
            'key' => 'peripheral-nerves.short.plexus',
            'type' => 'short_answer',
            'question' => 'What is the name for a network of nerves, like the one near the armpit where spinal nerve roots join and split to form the nerves of the arm?',
            'difficulty' => 3,
            'explanation' => 'A plexus. The brachial plexus, formed from the roots C5 to T1, gives rise to the median, ulnar and radial nerves.',
            'metadata' => [
                'rubric' => ['accepted' => ['plexus', 'plexuses']],
            ],
        ],
    ],

];

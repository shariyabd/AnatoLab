<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Biceps brachii — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/biceps-brachii.glb (BodyParts3D, right
| arm): the biceps, its neighbours and antagonist, and the bones it moves.
*/

return [

    'organ' => [
        'name' => 'Biceps Brachii',
        'scientific_name' => 'Musculus biceps brachii',
        'system' => 'musculoskeletal',
        'tagline' => 'The muscle that bends and turns your arm',
        'description' => 'The two-headed muscle on the front of the upper arm. It runs from the shoulder blade to '
            .'the radius, bends the elbow and turns the palm upward, and it is the classic example of a skeletal '
            .'muscle working in a pair with its antagonist, the triceps.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Heads', 'value' => 'Two: a long head and a short head, both starting on the scapula'],
            ['icon' => 'map-pin', 'label' => 'Insertion', 'value' => 'The radial tuberosity of the radius, just below the elbow'],
            ['icon' => 'activity', 'label' => 'Actions', 'value' => 'Bends the elbow, turns the palm up (supination) and helps lift the arm forward'],
            ['icon' => 'repeat', 'label' => 'Antagonist', 'value' => 'The triceps brachii on the back of the arm straightens the elbow'],
            ['icon' => 'zap', 'label' => 'Nerve', 'value' => 'The musculocutaneous nerve, from spinal segments C5–C6'],
        ],
        'did_you_know' => 'The biceps is not the strongest elbow bender. That job belongs to the brachialis '
            .'underneath it; the biceps is at its most powerful when the palm faces up, which is why chin-ups with '
            .'palms facing you feel easier than with palms facing away.',
        'medical_importance' => 'The biceps is where doctors test the biceps reflex, which checks the C5–C6 nerve roots in '
            .'the neck. Its tendons can become inflamed with overuse or tear with heavy lifting, and loss of muscle '
            .'mass with inactivity and ageing (sarcopenia) weakens the arms and increases the risk of falls. '
            .'Resistance exercise at any age keeps muscles like the biceps strong.',
    ],

    'structures' => [
        [
            'slug' => 'long-head',
            'name' => 'Long head of biceps',
            'taTerm' => 'Caput longum musculi bicipitis brachii',
            'node' => 'biceps-brachii__long-head',
            'description' => 'The outer head of the biceps, whose long tendon starts inside the shoulder joint on the '
                .'top of the socket (the supraglenoid tubercle of the scapula).',
            'function' => 'Bends the elbow and turns the palm up. Its tendon runs over the head of the humerus in a '
                .'groove and helps keep the shoulder joint stable.',
            'location' => 'Outer part of the front of the upper arm; its tendon lies in the groove at the front of the shoulder.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'short-head',
            'name' => 'Short head of biceps',
            'taTerm' => 'Caput breve musculi bicipitis brachii',
            'node' => 'biceps-brachii__short-head',
            'description' => 'The inner head of the biceps, starting from the coracoid process, a hook-like projection of the scapula.',
            'function' => 'Joins the long head to form one muscle belly, and helps bend the elbow, turn the palm up and '
                .'bring the arm towards the body.',
            'location' => 'Inner part of the front of the upper arm, starting just below the collarbone.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'brachialis',
            'name' => 'Brachialis',
            'taTerm' => 'Musculus brachialis',
            'node' => 'biceps-brachii__brachialis',
            'description' => 'A broad, flat muscle lying underneath the biceps on the lower half of the humerus.',
            'function' => 'The main, pure flexor of the elbow — the "workhorse" that bends the elbow whichever way the '
                .'palm faces. It inserts on the ulna.',
            'location' => 'Deep to the biceps, on the front of the lower humerus, crossing the elbow.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'coracobrachialis',
            'name' => 'Coracobrachialis',
            'taTerm' => 'Musculus coracobrachialis',
            'node' => 'biceps-brachii__coracobrachialis',
            'description' => 'A small, slender muscle running from the coracoid process of the scapula to the middle of the humerus.',
            'function' => 'Lifts the arm forward and pulls it towards the body at the shoulder.',
            'location' => 'Upper inner arm, beside the short head of the biceps, near the armpit.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'triceps-brachii',
            'name' => 'Triceps brachii',
            'taTerm' => 'Musculus triceps brachii',
            'node' => 'biceps-brachii__triceps-brachii',
            'description' => 'The three-headed muscle that fills the back of the upper arm and ends on the olecranon, the point of the elbow.',
            'function' => 'Straightens the elbow. It is the antagonist of the biceps: when one contracts, the other relaxes.',
            'location' => 'Back of the upper arm, from the shoulder to the point of the elbow.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'humerus',
            'name' => 'Humerus',
            'taTerm' => 'Humerus',
            'node' => 'biceps-brachii__humerus',
            'description' => 'The long bone of the upper arm, with a rounded head at the shoulder and a hinge-shaped lower end at the elbow.',
            'function' => 'Forms the shoulder joint with the scapula and the elbow joint with the radius and ulna, and '
                .'gives attachment to the brachialis, coracobrachialis and parts of the triceps.',
            'location' => 'Upper arm, from the shoulder to the elbow.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'scapula',
            'name' => 'Scapula',
            'taTerm' => 'Scapula',
            'node' => 'biceps-brachii__scapula',
            'description' => 'The flat, triangular shoulder blade on the upper back.',
            'function' => 'Holds the shallow socket of the shoulder joint and anchors both heads of the biceps, the '
                .'coracobrachialis and the long head of the triceps.',
            'location' => 'Upper back, over the 2nd to 7th ribs, behind the shoulder.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'radius',
            'name' => 'Radius',
            'taTerm' => 'Radius',
            'node' => 'biceps-brachii__radius',
            'description' => 'The forearm bone on the thumb side, which can roll around the ulna.',
            'function' => 'Receives the biceps tendon at the radial tuberosity. When the biceps pulls, the radius rolls '
                .'and the palm turns up.',
            'location' => 'Thumb side of the forearm, from the elbow to the wrist.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'ulna',
            'name' => 'Ulna',
            'taTerm' => 'Ulna',
            'node' => 'biceps-brachii__ulna',
            'description' => 'The forearm bone on the little-finger side, whose upper end hooks around the humerus to form the elbow hinge.',
            'function' => 'Forms the main hinge of the elbow. The brachialis pulls on its front and the triceps on its '
                .'olecranon at the back.',
            'location' => 'Little-finger side of the forearm; the olecranon is the bony point of the elbow.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'A skeletal muscle can only pull, never push, so muscles work in pairs. When you decide to '
            .'bend your elbow, nerve impulses travel down the musculocutaneous nerve to the biceps. Inside each '
            .'muscle fibre, protein filaments called actin and myosin slide over each other, using energy from ATP, '
            .'and the whole muscle shortens and bulges. Because the biceps crosses the elbow and ends on the radius, '
            .'its pull swings the forearm up like a lever, with the elbow as the pivot. At the same time the triceps '
            .'on the back of the arm relaxes and lengthens. To straighten the arm, the roles swap: the triceps '
            .'contracts and the biceps relaxes. The brachialis beneath does much of the heavy bending, while the '
            .'biceps adds power and, by rolling the radius, turns the palm to face upward.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular resistance exercise', 'detail' => 'Push-ups, carrying loads and pulling exercises two or three times a week keep the arm muscles strong.'],
            ['icon' => 'heart', 'title' => 'Enough protein', 'detail' => 'Fish, eggs, milk, pulses and meat give the amino acids that repair and build muscle fibres.'],
            ['icon' => 'droplet', 'title' => 'Water and minerals', 'detail' => 'Muscles are about three-quarters water and need potassium, calcium and magnesium to contract smoothly.'],
            ['icon' => 'moon', 'title' => 'Sleep and rest days', 'detail' => 'Muscles repair and grow while you rest and sleep, not while you train.'],
            ['icon' => 'clock', 'title' => 'Warm-up and gradual progress', 'detail' => 'Warming up and adding weight slowly protects the tendons, which strengthen more slowly than muscle.'],
        ],
        'harms' => [
            ['icon' => 'hourglass', 'title' => 'Long periods of inactivity', 'detail' => 'Unused muscles shrink quickly; a few weeks in a plaster cast can visibly thin the arm.'],
            ['icon' => 'alert', 'title' => 'Lifting too much too soon', 'detail' => 'Heavy, jerky lifts can strain the muscle or tear its tendon.'],
            ['icon' => 'x-circle', 'title' => 'Anabolic steroids', 'detail' => 'Steroids taken to build muscle damage the liver, heart and hormones and make tendons more likely to rupture.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking reduces the oxygen reaching muscles and slows the healing of tendons.'],
            ['icon' => 'weight', 'title' => 'Poor diet', 'detail' => 'Too little protein and energy forces the body to break down muscle for fuel.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The motor cortex decides to bend the arm and sends the command down the spinal cord to my motor neurons.'],
            ['partner' => 'Peripheral nerves', 'organ' => 'peripheral-nerves', 'channel' => 'nerve', 'message' => 'The musculocutaneous nerve delivers each impulse to my fibres; without it, I cannot contract at all.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'When I work hard, my blood vessels widen and the heart pumps faster to bring me oxygen and glucose and take away carbon dioxide.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Stretch sensors in me report to the spinal cord, which can make me contract by reflex — the biceps jerk a doctor tests.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'In an emergency, adrenaline from the adrenal glands tells me to release glucose from my glycogen stores for extra power.'],
        ],
        'narration' => 'I am your biceps, the muscle that bulges on the front of your upper arm when you lift '
            .'something. I have two heads, both starting on your shoulder blade, and one tendon that grips your '
            .'forearm just below the elbow. I can only pull, never push, so I work with a partner: when I '
            .'contract, your triceps behind me relaxes, and when it contracts, I relax. Together we bend and '
            .'straighten your arm thousands of times a day. I also turn your palm up to face the sky. I grow '
            .'stronger when you use me and shrink when you do not. So carry your own bag, try some push-ups, eat '
            .'enough protein, and let me rest and sleep to rebuild.',
        'daily_numbers' => [
            ['label' => 'Times your elbow bends and straightens', 'value' => 'Thousands of times a day'],
            ['label' => 'Muscle that is water', 'value' => 'About 75%'],
            ['label' => 'Muscle lost per decade after about 30 without exercise', 'value' => 'Roughly 3–8%'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'biceps-tendinitis',
            'name' => 'Biceps tendinitis',
            'category' => 'lifestyle',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'biceps-brachii__long-head',
            'summary' => 'Irritation and inflammation of the tendon of the long head where it runs in its groove at the '
                .'front of the shoulder, usually from repeated overhead movements.',
            'causes' => [
                'Repeated throwing, swimming, badminton or overhead lifting',
                'Sudden increases in training load',
                'Age-related wear of the tendon',
            ],
            'signs' => [
                'Aching pain at the front of the shoulder',
                'Pain that is worse when lifting the arm overhead or carrying a load with the palm up',
                'Tenderness over the groove at the front of the shoulder',
            ],
            'prevention' => [
                'Increase training gradually and warm up before overhead sports',
                'Learn good throwing and lifting technique',
                'Rest and see a doctor or physiotherapist if pain lasts',
            ],
        ],
        [
            'slug' => 'muscle-atrophy',
            'name' => 'Muscle wasting (sarcopenia)',
            'category' => 'ageing',
            'visual_preset' => 'atrophy',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'Loss of muscle size and strength. It happens quickly when a limb is not used — in a plaster '
                .'cast or during long bed rest — and slowly with ageing if muscles are not exercised.',
            'causes' => [
                'Inactivity, bed rest or a limb held still in a cast',
                'Ageing without regular exercise',
                'Too little protein in the diet',
                'Nerve injuries that stop signals reaching the muscle',
            ],
            'signs' => [
                'A thinner arm compared with the other side',
                'Weakness when lifting or carrying',
                'Getting tired quickly',
            ],
            'prevention' => [
                'Stay active and do resistance exercise regularly, at every age',
                'Eat enough protein every day',
                'Follow a physiotherapy programme after an injury or illness',
            ],
        ],
        [
            'slug' => 'humerus-fracture',
            'name' => 'Humerus fracture',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.65,
            'target_structure' => 'biceps-brachii__humerus',
            'summary' => 'A break in the upper-arm bone. In children it often happens just above the elbow after a fall '
                .'on an outstretched hand; a break in the middle of the shaft can injure the radial nerve that spirals '
                .'around the bone.',
            'causes' => [
                'Falling on an outstretched hand or directly on the elbow',
                'Road accidents and sports collisions',
                'Falls in older people with osteoporosis, often near the shoulder',
            ],
            'signs' => [
                'Severe pain, swelling and bruising in the upper arm or elbow',
                'Being unable to move the arm, or an arm that looks bent',
                'Being unable to lift the wrist, which suggests radial nerve injury',
            ],
            'prevention' => [
                'Use safe play equipment and avoid climbing without supervision',
                'Wear protective gear for skating and cycling',
                'Keep bones strong with calcium, vitamin D and exercise',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'biceps-brachii-a-muscle-pair',
            'title' => 'The Biceps: How a Muscle Pair Moves the Arm',
            'description' => 'Find the heads of the biceps and its partners, and see how muscles that can only pull move a lever of bone.',
            'objective' => 'Identify the parts of the biceps and its antagonist, and explain how antagonistic muscles move the elbow.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Bend your arm and feel the biceps harden; straighten it and feel the triceps take over. Muscles can only pull, so every joint needs a team.',
                        'outcomes' => [
                            'Find the two heads of the biceps and the bones they attach to.',
                            'Explain what an antagonistic pair of muscles is.',
                            'Describe how the biceps bends the elbow and turns the palm up.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'From shoulder blade to forearm',
                    'payload' => [
                        'instruction' => 'Find the scapula at the top. Follow the long head and the short head of the biceps down the front of the arm to where the tendon meets the radius.',
                        'structures' => ['scapula', 'long-head', 'short-head', 'radius'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The team around the biceps',
                    'payload' => [
                        'instruction' => 'Find the brachialis underneath the biceps, the small coracobrachialis near the armpit, and the triceps on the back of the arm. Then find the humerus and the ulna they move.',
                        'structures' => ['brachialis', 'coracobrachialis', 'triceps-brachii', 'humerus', 'ulna'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Pull, lever and partner',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Muscles only pull',
                                'body' => 'When a muscle fibre is stimulated, filaments of actin and myosin slide over each other and the fibre shortens. Nothing makes it actively lengthen; another muscle must pull it back.',
                            ],
                            [
                                'heading' => 'Antagonistic pairs',
                                'body' => 'The biceps and triceps pull on opposite sides of the elbow. To bend the arm, the biceps contracts and the triceps relaxes; to straighten it, the triceps contracts and the biceps relaxes.',
                            ],
                            [
                                'heading' => 'A lever of bone',
                                'body' => 'The elbow is the pivot, the forearm is the lever, and the biceps pulls just a few centimetres from the pivot. This makes the hand move fast and far, but the muscle must pull with much more force than the weight in your hand.',
                            ],
                            [
                                'heading' => 'Turning the palm',
                                'body' => 'Because the biceps tendon wraps around the radius, its pull also rolls the radius and turns the palm up. This movement is called supination.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Bend, then straighten',
                    'payload' => [
                        'instruction' => 'Select the main muscle that bends the elbow whichever way the palm faces, then the muscle that adds power and turns the palm up, then the muscle that straightens the elbow.',
                        'structures' => ['brachialis', 'long-head', 'triceps-brachii'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'When you straighten your elbow, what does the biceps do?',
                        'reference' => 'biceps-brachii-a-muscle-pair.antagonist',
                    ],
                    'question' => [
                        'explanation' => 'The triceps contracts to straighten the elbow, and the biceps relaxes and is stretched. Muscles can only pull, so they work in antagonistic pairs.',
                        'options' => [
                            ['value' => 'relaxes', 'label' => 'It relaxes while the triceps contracts', 'correct' => true],
                            ['value' => 'pushes', 'label' => 'It pushes the forearm down'],
                            ['value' => 'contracts', 'label' => 'It contracts harder'],
                            ['value' => 'detaches', 'label' => 'Its tendon lets go of the radius'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'After six weeks in a plaster cast, a student’s arm is visibly thinner and weaker. Explain why, and describe what should happen during recovery to rebuild the muscle safely.',
                        'placeholder' => 'Think about "use it or lose it", protein, and gradual progress.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'biceps-brachii.spatial.triceps-brachii',
            'type' => 'spatial',
            'question' => 'Find the muscle on the back of the upper arm that straightens the elbow.',
            'answer' => 'triceps-brachii',
            'difficulty' => 1,
            'explanation' => 'The triceps brachii is the antagonist of the biceps; it ends on the olecranon of the ulna.',
        ],
        [
            'key' => 'biceps-brachii.spatial.humerus',
            'type' => 'spatial',
            'question' => 'Find the long bone of the upper arm.',
            'answer' => 'humerus',
            'difficulty' => 1,
            'explanation' => 'The humerus runs from the shoulder to the elbow.',
        ],
        [
            'key' => 'biceps-brachii.spatial.brachialis',
            'type' => 'spatial',
            'question' => 'Find the muscle underneath the biceps that is the main pure flexor of the elbow.',
            'answer' => 'brachialis',
            'difficulty' => 2,
            'explanation' => 'The brachialis runs from the lower humerus to the ulna and bends the elbow whichever way the palm faces.',
            'metadata' => ['hint' => 'Look deep to the biceps, just above the elbow.'],
        ],
        [
            'key' => 'biceps-brachii.spatial.radius',
            'type' => 'spatial',
            'question' => 'Find the forearm bone that the biceps tendon attaches to.',
            'answer' => 'radius',
            'difficulty' => 2,
            'explanation' => 'The biceps inserts on the radial tuberosity of the radius, which is why it can roll the radius and turn the palm up.',
        ],
        [
            'key' => 'biceps-brachii.mcq.antagonist',
            'type' => 'mcq',
            'question' => 'Which muscle is the antagonist of the biceps at the elbow?',
            'difficulty' => 1,
            'explanation' => 'The triceps brachii straightens the elbow, the opposite action to the biceps.',
            'options' => [
                ['value' => 'triceps', 'label' => 'Triceps brachii', 'correct' => true],
                ['value' => 'deltoid', 'label' => 'Deltoid'],
                ['value' => 'brachialis', 'label' => 'Brachialis'],
                ['value' => 'pectoralis', 'label' => 'Pectoralis major'],
            ],
        ],
        [
            'key' => 'biceps-brachii.mcq.heads',
            'type' => 'mcq',
            'question' => 'What does the word "biceps" mean?',
            'difficulty' => 1,
            'explanation' => '"Biceps" means two-headed: the muscle has a long head and a short head, both starting on the scapula.',
            'options' => [
                ['value' => 'two-heads', 'label' => 'Two heads', 'correct' => true],
                ['value' => 'two-bones', 'label' => 'Two bones'],
                ['value' => 'strong-arm', 'label' => 'Strong arm'],
                ['value' => 'two-joints', 'label' => 'Two joints'],
            ],
        ],
        [
            'key' => 'biceps-brachii.mcq.supination',
            'type' => 'mcq',
            'question' => 'Besides bending the elbow, which movement does the biceps produce powerfully?',
            'difficulty' => 2,
            'explanation' => 'Supination — turning the palm to face up — because its tendon attaches to and rolls the radius.',
            'options' => [
                ['value' => 'supination', 'label' => 'Turning the palm up (supination)', 'correct' => true],
                ['value' => 'extension', 'label' => 'Straightening the elbow'],
                ['value' => 'finger-flexion', 'label' => 'Bending the fingers'],
                ['value' => 'shrug', 'label' => 'Shrugging the shoulders'],
            ],
        ],
        [
            'key' => 'biceps-brachii.mcq.filaments',
            'type' => 'mcq',
            'question' => 'Which two protein filaments slide over each other when a muscle fibre contracts?',
            'difficulty' => 3,
            'explanation' => 'Actin and myosin. Myosin heads pull on actin filaments using energy from ATP, shortening the fibre.',
            'options' => [
                ['value' => 'actin-myosin', 'label' => 'Actin and myosin', 'correct' => true],
                ['value' => 'keratin-collagen', 'label' => 'Keratin and collagen'],
                ['value' => 'insulin-glucagon', 'label' => 'Insulin and glucagon'],
                ['value' => 'haemoglobin-fibrin', 'label' => 'Haemoglobin and fibrin'],
            ],
        ],
        [
            'key' => 'biceps-brachii.mcq.scenario-cast',
            'type' => 'mcq',
            'question' => 'Sadia’s broken arm has been in a plaster cast for six weeks. When the cast comes off, her upper arm is noticeably thinner than the other one. Why?',
            'difficulty' => 2,
            'explanation' => 'Muscles that are not used shrink (disuse atrophy): the body breaks down protein it does not need. With gradual exercise and enough protein, the muscle regrows.',
            'options' => [
                ['value' => 'disuse', 'label' => 'Unused muscle shrinks', 'correct' => true],
                ['value' => 'plaster', 'label' => 'The plaster absorbed the muscle'],
                ['value' => 'bone-loss', 'label' => 'The humerus became shorter'],
                ['value' => 'fat', 'label' => 'The muscle turned into bone'],
            ],
        ],
        [
            'key' => 'biceps-brachii.mcq.scenario-reflex',
            'type' => 'mcq',
            'question' => 'A doctor taps the biceps tendon at the front of a patient’s elbow and the forearm jerks up. What does this test check?',
            'difficulty' => 3,
            'explanation' => 'The biceps reflex is a stretch reflex that runs through the spinal cord at the C5–C6 segments. A weak or absent reflex can point to a problem with those nerve roots in the neck.',
            'options' => [
                ['value' => 'nerve-roots', 'label' => 'The nerve pathway through the C5–C6 segments of the spinal cord', 'correct' => true],
                ['value' => 'blood-pressure', 'label' => 'The patient’s blood pressure'],
                ['value' => 'bone-density', 'label' => 'The density of the humerus'],
                ['value' => 'strength', 'label' => 'How much weight the patient can lift'],
            ],
        ],
        [
            'key' => 'biceps-brachii.short.flexion',
            'type' => 'short_answer',
            'question' => 'What is the scientific word for bending a joint, such as when the biceps bends the elbow?',
            'difficulty' => 2,
            'explanation' => 'Flexion. Straightening a joint is extension.',
            'metadata' => [
                'rubric' => ['accepted' => ['flexion', 'flex']],
            ],
        ],
        [
            'key' => 'biceps-brachii.short.antagonistic',
            'type' => 'short_answer',
            'question' => 'What do we call a pair of muscles, like the biceps and triceps, that produce opposite movements at the same joint?',
            'difficulty' => 2,
            'explanation' => 'An antagonistic pair: while one contracts, the other relaxes.',
            'metadata' => [
                'rubric' => ['accepted' => ['antagonist', 'opposing']],
            ],
        ],
    ],

];

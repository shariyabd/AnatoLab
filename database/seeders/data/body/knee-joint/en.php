<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Knee joint — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/knee-joint.glb (right knee). The bones
| are BodyParts3D; the menisci and ligaments are illustrative models (PRC-02).
*/

return [

    'organ' => [
        'name' => 'Knee Joint',
        'scientific_name' => 'Articulatio genus',
        'system' => 'musculoskeletal',
        'tagline' => 'The hinge that carries you',
        'description' => 'The largest joint in the body, where the lower end of the femur rolls and glides on the '
            .'top of the tibia, with the patella sliding in front. Two C-shaped menisci cushion the bones, and four '
            .'strong ligaments — two cruciate and two collateral — hold them together.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Type', 'value' => 'A synovial hinge joint that also allows a little rotation'],
            ['icon' => 'layers', 'label' => 'Bones', 'value' => 'Femur, tibia and patella; the fibula sits just outside the joint'],
            ['icon' => 'shield', 'label' => 'Main ligaments', 'value' => 'Anterior and posterior cruciate, medial and lateral collateral'],
            ['icon' => 'weight', 'label' => 'Load', 'value' => 'About 2–3 times body weight when walking and more on stairs or when running'],
            ['icon' => 'ruler', 'label' => 'Range', 'value' => 'Bends from straight to about 135–140°'],
            ['icon' => 'droplet', 'label' => 'Lubricant', 'value' => 'Synovial fluid feeds and oils the cartilage, which has no blood supply'],
        ],
        'did_you_know' => 'The patella is the largest sesamoid bone in the body — a bone that grows inside a tendon. '
            .'Babies are born with a kneecap made of cartilage, which only turns to bone between about three and six '
            .'years of age.',
        'medical_importance' => 'The knee is the joint most often injured in sport, especially in games with sudden '
            .'stops, jumps and changes of direction such as football, basketball and kabaddi. A torn anterior cruciate '
            .'ligament or meniscus can end a season, and without the right rehabilitation can lead to early arthritis. '
            .'Knee osteoarthritis is one of the commonest causes of pain and disability in older adults.',
    ],

    'structures' => [
        [
            'slug' => 'femur',
            'name' => 'Femur (lower end)',
            'taTerm' => 'Femur',
            'node' => 'knee-joint__femur',
            'description' => 'The lower end of the thigh bone, the longest and strongest bone in the body, shaped into two rounded condyles.',
            'function' => 'Its medial and lateral condyles roll and glide on the tibia as the knee bends. A groove '
                .'between them at the front guides the patella.',
            'location' => 'Top of the knee joint, coming down from the thigh.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'patella',
            'name' => 'Patella',
            'taTerm' => 'Patella',
            'node' => 'knee-joint__patella',
            'description' => 'The kneecap, a flat, triangular bone that develops inside the tendon of the quadriceps muscle.',
            'function' => 'Protects the front of the joint and acts like a pulley, lifting the tendon away from the '
                .'femur so the quadriceps can straighten the knee more powerfully.',
            'location' => 'Front of the knee, in the groove at the lower end of the femur.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'tibia',
            'name' => 'Tibia (upper end)',
            'taTerm' => 'Tibia',
            'node' => 'knee-joint__tibia',
            'description' => 'The upper end of the shin bone, widened into a flat tibial plateau with a bump in front, the tibial tuberosity.',
            'function' => 'Carries the body’s weight from the femur down to the ankle. The menisci sit on its plateau, '
                .'and the patellar ligament attaches to its tuberosity.',
            'location' => 'Bottom of the knee joint, on the inner (big-toe) side of the lower leg.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'fibula',
            'name' => 'Head of fibula',
            'taTerm' => 'Caput fibulae',
            'node' => 'knee-joint__fibula',
            'description' => 'The knob at the top of the slender outer bone of the lower leg.',
            'function' => 'Does not carry the knee’s weight, but anchors the lateral collateral ligament and the biceps '
                .'femoris tendon on the outer side of the knee.',
            'location' => 'Outer side of the knee, just below and behind the tibial plateau.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'medial-meniscus',
            'name' => 'Medial meniscus',
            'taTerm' => 'Meniscus medialis',
            'node' => 'knee-joint__medial-meniscus',
            'description' => 'A C-shaped pad of fibrocartilage on the inner half of the tibial plateau.',
            'function' => 'Deepens the flat tibial surface to fit the round femur, spreads the load and absorbs shock. '
                .'It is fixed to the medial collateral ligament, so it moves less and tears more often than the lateral meniscus.',
            'location' => 'Inside the joint, between the femur and tibia, on the inner (medial) side.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lateral-meniscus',
            'name' => 'Lateral meniscus',
            'taTerm' => 'Meniscus lateralis',
            'node' => 'knee-joint__lateral-meniscus',
            'description' => 'An almost circular pad of fibrocartilage on the outer half of the tibial plateau.',
            'function' => 'Cushions and stabilises the outer half of the joint. It is more mobile than the medial meniscus.',
            'location' => 'Inside the joint, between the femur and tibia, on the outer (lateral) side.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'anterior-cruciate-ligament',
            'name' => 'Anterior cruciate ligament (ACL)',
            'taTerm' => 'Ligamentum cruciatum anterius',
            'node' => 'knee-joint__anterior-cruciate-ligament',
            'description' => 'A strong band inside the joint running from the front of the tibial plateau up and back to the femur.',
            'function' => 'Stops the tibia sliding forward under the femur and controls twisting. It is the ligament '
                .'most often torn in sport.',
            'location' => 'Centre of the knee, crossing in front of the posterior cruciate ligament.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'posterior-cruciate-ligament',
            'name' => 'Posterior cruciate ligament (PCL)',
            'taTerm' => 'Ligamentum cruciatum posterius',
            'node' => 'knee-joint__posterior-cruciate-ligament',
            'description' => 'The thicker of the two cruciate ligaments, running from the back of the tibia up and forward to the femur.',
            'function' => 'Stops the tibia sliding backward under the femur, for example when the knee hits a car '
                .'dashboard in a crash.',
            'location' => 'Centre of the knee, behind the anterior cruciate ligament, forming an X with it.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'medial-collateral-ligament',
            'name' => 'Medial collateral ligament',
            'taTerm' => 'Ligamentum collaterale tibiale',
            'node' => 'knee-joint__medial-collateral-ligament',
            'description' => 'A broad, flat band on the inner side of the knee joining the femur to the tibia.',
            'function' => 'Resists forces that push the knee inward, such as a tackle from the outside of the leg.',
            'location' => 'Inner (medial) side of the knee.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lateral-collateral-ligament',
            'name' => 'Lateral collateral ligament',
            'taTerm' => 'Ligamentum collaterale fibulare',
            'node' => 'knee-joint__lateral-collateral-ligament',
            'description' => 'A strong, cord-like band on the outer side of the knee joining the femur to the head of the fibula.',
            'function' => 'Resists forces that push the knee outward.',
            'location' => 'Outer (lateral) side of the knee, standing slightly apart from the joint capsule.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'patellar-ligament',
            'name' => 'Patellar ligament',
            'taTerm' => 'Ligamentum patellae',
            'node' => 'knee-joint__patellar-ligament',
            'description' => 'The thick, strong continuation of the quadriceps tendon from the patella to the tibial tuberosity.',
            'function' => 'Carries the pull of the quadriceps to the tibia so the knee can straighten. Tapping it '
                .'produces the knee-jerk reflex.',
            'location' => 'Front of the knee, just below the kneecap.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'The knee is a hinge that is not quite a hinge. The rounded condyles of the femur roll '
            .'and glide over the almost flat top of the tibia. On their own, these bones would barely fit together, '
            .'so two C-shaped menisci deepen the tibial surface and spread the load. Four ligaments act as the '
            .'hinge pins: the cruciate ligaments cross inside the joint and stop the tibia sliding forward or backward, '
            .'while the collateral ligaments on each side stop it bending sideways. Every surface that touches is '
            .'coated with smooth cartilage and bathed in slippery synovial fluid, so bone never grinds on bone. '
            .'In front, the powerful quadriceps muscle pulls through the patella and the patellar ligament to '
            .'straighten the leg, and the hamstrings behind bend it. When you stand fully straight, the femur rotates '
            .'slightly and locks the knee so you can stand without effort.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Strong thigh muscles', 'detail' => 'Strong quadriceps and hamstrings take load off the ligaments and cartilage; squats and step-ups help.'],
            ['icon' => 'repeat', 'title' => 'Regular movement', 'detail' => 'Cartilage has no blood supply; it is fed by synovial fluid squeezed in and out as the knee bends.'],
            ['icon' => 'weight', 'title' => 'A healthy body weight', 'detail' => 'Every extra kilogram of body weight adds several kilograms of force on the knee with each step.'],
            ['icon' => 'target', 'title' => 'Good landing technique', 'detail' => 'Land from jumps on bent knees, kept in line over the toes, not collapsing inward.'],
            ['icon' => 'clock', 'title' => 'Warm-up and rest', 'detail' => 'Warm up before sport and allow rest days, especially during growth spurts.'],
        ],
        'harms' => [
            ['icon' => 'zap', 'title' => 'Sudden twists and awkward landings', 'detail' => 'Pivoting on a planted foot or landing with the knee turned inward can tear the ACL or a meniscus.'],
            ['icon' => 'alert', 'title' => 'Direct blows', 'detail' => 'Tackles and falls can tear the collateral ligaments or fracture the patella.'],
            ['icon' => 'weight', 'title' => 'Excess weight', 'detail' => 'Carrying extra weight speeds up the wear of the cartilage and menisci.'],
            ['icon' => 'hourglass', 'title' => 'Overtraining while growing', 'detail' => 'Too much running and jumping without rest strains the growth area where the patellar ligament attaches.'],
            ['icon' => 'x-circle', 'title' => 'Ignoring an injury', 'detail' => 'Playing on with a swollen, unstable knee can turn one torn structure into several.'],
        ],
        'communication' => [
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Tap my patellar ligament and the spinal cord answers on its own, sending a signal back that kicks my leg straight — the knee-jerk reflex.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Sensors in my ligaments and capsule tell the brain the exact angle of the knee, so it can adjust the muscles before I give way.'],
            ['partner' => 'Pelvis', 'organ' => 'pelvis', 'channel' => 'mechanical', 'message' => 'The weight of the body arrives from the hip through the femur; if the hip muscles are weak, my knee drifts inward and my ligaments take the strain.'],
            ['partner' => 'Bone marrow', 'organ' => null, 'channel' => 'blood', 'message' => 'The ends of my femur and tibia contain marrow and growth plates that keep making bone until the late teens.'],
        ],
        'narration' => 'I am your knee joint, the biggest joint in your body. Every step you take, I bend and '
            .'straighten while carrying two or three times your body weight. I am a hinge, but a clever one: my '
            .'thigh bone rolls and glides on my shin bone, two rubbery menisci cushion the gap, and four tough '
            .'ligaments hold everything in line. My kneecap works like a pulley, giving your thigh muscle extra '
            .'power. My cartilage has no blood supply, so it lives on the fluid that movement pumps in and out. That '
            .'is why I love to move. Keep your thigh muscles strong, land from jumps with bent knees, and I will keep '
            .'you running for decades.',
        'daily_numbers' => [
            ['label' => 'Bends of each knee on an active day', 'value' => 'Several thousand'],
            ['label' => 'Force through the knee when walking', 'value' => 'About 2–3 times body weight'],
            ['label' => 'Force through the knee on stairs', 'value' => 'About 3–4 times body weight'],
            ['label' => 'Synovial fluid in a healthy knee', 'value' => 'Only a few millilitres'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'acl-tear',
            'name' => 'Anterior cruciate ligament tear',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.7,
            'target_structure' => 'knee-joint__anterior-cruciate-ligament',
            'summary' => 'A partial or complete tear of the ACL, usually during a sudden stop, pivot or awkward landing '
                .'without any contact. The knee often swells quickly with blood and may feel as if it gives way afterwards.',
            'causes' => [
                'Changing direction suddenly with the foot planted',
                'Landing from a jump with the knee straight or collapsing inward',
                'A blow to the side of the knee in a tackle',
            ],
            'signs' => [
                'A pop heard or felt at the moment of injury',
                'Rapid swelling within a few hours',
                'The knee feeling unstable or giving way, especially when turning',
            ],
            'prevention' => [
                'Do strength and balance training for the thigh and hip muscles',
                'Practise landing softly with knees bent and in line with the toes',
                'Warm up properly before sport and stop playing after a knee injury until it is checked',
            ],
        ],
        [
            'slug' => 'knee-osteoarthritis',
            'name' => 'Knee osteoarthritis',
            'category' => 'ageing',
            'visual_preset' => 'thinning',
            'intensity' => 0.75,
            'target_structure' => 'knee-joint__medial-meniscus',
            'summary' => 'The smooth cartilage and the menisci slowly wear thin, most often on the inner side of the '
                .'knee. The bones start to rub, grow small bony spurs and become painful and stiff.',
            'causes' => [
                'Ageing and years of load on the joint',
                'Excess body weight',
                'Old injuries such as a torn meniscus or ACL',
                'Weak thigh muscles',
            ],
            'signs' => [
                'Knee pain that is worse after activity and better with rest',
                'Stiffness after sitting or in the morning, easing within half an hour',
                'A grating feeling when the knee moves, and sometimes swelling',
            ],
            'prevention' => [
                'Keep a healthy weight',
                'Stay active and keep the thigh muscles strong',
                'Have knee injuries properly treated and rehabilitated',
            ],
        ],
        [
            'slug' => 'osgood-schlatter-disease',
            'name' => 'Osgood–Schlatter disease',
            'category' => 'injury',
            'visual_preset' => 'inflammation',
            'intensity' => 0.5,
            'target_structure' => 'knee-joint__patellar-ligament',
            'summary' => 'A painful swelling just below the kneecap in growing teenagers who play a lot of sport. The '
                .'patellar ligament pulls repeatedly on the still-soft growth area of the tibial tuberosity and irritates it.',
            'causes' => [
                'Frequent running, jumping and kicking during a growth spurt',
                'Tight thigh muscles',
                'Most common between about 10 and 15 years of age',
            ],
            'signs' => [
                'Pain and a tender bump just below the kneecap',
                'Pain that is worse when running, jumping, kneeling or climbing stairs',
                'Often on one side, sometimes both',
            ],
            'prevention' => [
                'Build up training gradually and include rest days',
                'Stretch the thigh muscles regularly',
                'Reduce jumping sports while it hurts; it settles once growth finishes',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'knee-joint-bones-and-ligaments',
            'title' => 'The Knee: Bones, Cushions and Ligaments',
            'description' => 'Take the knee apart layer by layer: the three bones, the two menisci and the four ligaments that make it the body’s biggest joint.',
            'objective' => 'Identify the bones, menisci and ligaments of the knee and explain how each keeps the joint stable.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 14,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The knee has to carry your weight, bend deeply and stay steady when you twist. It manages this with three bones, two cushions and four ligaments.',
                        'outcomes' => [
                            'Find the femur, tibia, patella and head of the fibula.',
                            'Explain what the menisci do.',
                            'Explain what the cruciate and collateral ligaments each prevent.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The bones',
                    'payload' => [
                        'instruction' => 'Find the lower end of the femur, the upper end of the tibia below it, and the patella in front. Then find the head of the fibula on the outer side, just below the joint.',
                        'structures' => ['femur', 'tibia', 'patella', 'fibula'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Inside the joint',
                    'payload' => [
                        'instruction' => 'Hide or look past the femur to see the tibial plateau. Find the medial and lateral menisci, then the two cruciate ligaments crossing in the centre like an X.',
                        'structures' => ['medial-meniscus', 'lateral-meniscus', 'anterior-cruciate-ligament', 'posterior-cruciate-ligament'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'What holds a knee together',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Cushions that fit',
                                'body' => 'The femur ends in two round condyles, but the tibia is almost flat. The wedge-shaped menisci fill the gap, deepen the socket and spread the load over a wider area of cartilage.',
                            ],
                            [
                                'heading' => 'The cross inside',
                                'body' => 'The anterior cruciate ligament stops the tibia sliding forward; the posterior cruciate ligament stops it sliding backward. Together they also limit twisting.',
                            ],
                            [
                                'heading' => 'The straps on the sides',
                                'body' => 'The medial collateral ligament stops the knee bending inward; the lateral collateral ligament stops it bending outward. They are tight when the knee is straight.',
                            ],
                            [
                                'heading' => 'The pulley in front',
                                'body' => 'The quadriceps tendon wraps around the patella and continues as the patellar ligament to the tibial tuberosity. The patella lifts the tendon away from the joint, giving the muscle better leverage.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'The straps on each side',
                    'payload' => [
                        'instruction' => 'Select the ligament that stops the knee bending inward, then the one that stops it bending outward, then the one that carries the pull of the thigh muscle to the tibia.',
                        'structures' => ['medial-collateral-ligament', 'lateral-collateral-ligament', 'patellar-ligament'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which ligament stops the tibia sliding forward under the femur?',
                        'reference' => 'knee-joint-bones-and-ligaments.acl',
                    ],
                    'question' => [
                        'explanation' => 'The anterior cruciate ligament runs from the front of the tibia up and back to the femur, so it tightens if the tibia is pushed forward. This is why it tears in sudden stops and pivots.',
                        'options' => [
                            ['value' => 'acl', 'label' => 'Anterior cruciate ligament', 'correct' => true],
                            ['value' => 'pcl', 'label' => 'Posterior cruciate ligament'],
                            ['value' => 'mcl', 'label' => 'Medial collateral ligament'],
                            ['value' => 'patellar', 'label' => 'Patellar ligament'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Cartilage in the knee has no blood vessels. Explain how it gets its nutrients, and use this to argue why gentle exercise is usually better for a stiff knee than complete rest.',
                        'placeholder' => 'Think of the cartilage as a sponge and the synovial fluid as water.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'knee-joint.spatial.patella',
            'type' => 'spatial',
            'question' => 'Find the kneecap.',
            'answer' => 'patella',
            'difficulty' => 1,
            'explanation' => 'The patella sits in the quadriceps tendon at the front of the knee and acts like a pulley.',
        ],
        [
            'key' => 'knee-joint.spatial.medial-meniscus',
            'type' => 'spatial',
            'question' => 'Find the C-shaped cartilage pad on the inner side of the knee, which is torn more often than its partner.',
            'answer' => 'medial-meniscus',
            'difficulty' => 2,
            'explanation' => 'The medial meniscus is attached to the medial collateral ligament, so it cannot move out of the way as easily and is injured more often.',
            'metadata' => ['hint' => 'Look on top of the tibia, on the side nearer the other knee.'],
        ],
        [
            'key' => 'knee-joint.spatial.anterior-cruciate-ligament',
            'type' => 'spatial',
            'question' => 'Find the ligament inside the knee that stops the tibia sliding forward and is often torn in football.',
            'answer' => 'anterior-cruciate-ligament',
            'difficulty' => 2,
            'explanation' => 'The ACL crosses the centre of the joint from the front of the tibia to the back of the femur.',
        ],
        [
            'key' => 'knee-joint.spatial.patellar-ligament',
            'type' => 'spatial',
            'question' => 'Find the band the doctor taps with a hammer to test the knee-jerk reflex.',
            'answer' => 'patellar-ligament',
            'difficulty' => 1,
            'explanation' => 'Tapping the patellar ligament stretches the quadriceps, and a reflex through the spinal cord makes the leg kick.',
        ],
        [
            'key' => 'knee-joint.mcq.joint-type',
            'type' => 'mcq',
            'question' => 'What type of joint is the knee?',
            'difficulty' => 1,
            'explanation' => 'The knee is a synovial hinge joint: it mainly bends and straightens, with a little rotation.',
            'options' => [
                ['value' => 'hinge', 'label' => 'Hinge joint', 'correct' => true],
                ['value' => 'ball-socket', 'label' => 'Ball-and-socket joint'],
                ['value' => 'suture', 'label' => 'Suture'],
                ['value' => 'pivot', 'label' => 'Pivot joint'],
            ],
        ],
        [
            'key' => 'knee-joint.mcq.meniscus-tissue',
            'type' => 'mcq',
            'question' => 'What are the menisci of the knee made of?',
            'difficulty' => 2,
            'explanation' => 'Fibrocartilage, a tough, slightly springy tissue that can take both pressure and pulling forces.',
            'options' => [
                ['value' => 'bone', 'label' => 'Bone'],
                ['value' => 'fibrocartilage', 'label' => 'Fibrocartilage', 'correct' => true],
                ['value' => 'muscle', 'label' => 'Muscle'],
                ['value' => 'fat', 'label' => 'Fat'],
            ],
        ],
        [
            'key' => 'knee-joint.mcq.synovial-fluid',
            'type' => 'mcq',
            'question' => 'Why is movement important for the health of knee cartilage?',
            'difficulty' => 2,
            'explanation' => 'Joint cartilage has no blood supply. Bending and loading the knee squeezes synovial fluid in and out of the cartilage, carrying nutrients in and waste out.',
            'options' => [
                ['value' => 'fluid', 'label' => 'It pumps synovial fluid, which feeds the cartilage', 'correct' => true],
                ['value' => 'blood', 'label' => 'It opens the cartilage’s blood vessels'],
                ['value' => 'grow', 'label' => 'It makes the cartilage grow thicker every day'],
                ['value' => 'nerves', 'label' => 'It stops the nerves from working'],
            ],
        ],
        [
            'key' => 'knee-joint.mcq.pcl',
            'type' => 'mcq',
            'question' => 'In a car crash, a passenger’s bent knee hits the dashboard, pushing the tibia backward. Which ligament is most at risk?',
            'difficulty' => 3,
            'explanation' => 'The posterior cruciate ligament stops the tibia sliding backward under the femur, so a blow to the front of the upper shin can tear it.',
            'options' => [
                ['value' => 'acl', 'label' => 'Anterior cruciate ligament'],
                ['value' => 'pcl', 'label' => 'Posterior cruciate ligament', 'correct' => true],
                ['value' => 'lcl', 'label' => 'Lateral collateral ligament'],
                ['value' => 'patellar', 'label' => 'Patellar ligament'],
            ],
        ],
        [
            'key' => 'knee-joint.mcq.scenario-football',
            'type' => 'mcq',
            'question' => 'Tanvir plants his foot and turns sharply during a football match. He hears a pop, falls, and within two hours his knee is very swollen. Later it gives way when he turns. What has he most likely injured?',
            'difficulty' => 3,
            'explanation' => 'A non-contact pivot, a pop, rapid swelling from bleeding into the joint and later instability are the classic features of an anterior cruciate ligament tear.',
            'options' => [
                ['value' => 'acl', 'label' => 'His anterior cruciate ligament', 'correct' => true],
                ['value' => 'patella-bruise', 'label' => 'A bruised kneecap'],
                ['value' => 'cramp', 'label' => 'A cramp in his thigh'],
                ['value' => 'osgood', 'label' => 'Osgood–Schlatter disease'],
            ],
        ],
        [
            'key' => 'knee-joint.mcq.scenario-growth',
            'type' => 'mcq',
            'question' => 'A 13-year-old who plays cricket and football every day has a painful bump just below his kneecap that hurts when he kneels. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'Osgood–Schlatter disease: during a growth spurt, the patellar ligament pulls on the soft growth area of the tibial tuberosity. Rest from jumping sports and stretching help, and it settles when growth finishes.',
            'options' => [
                ['value' => 'osgood', 'label' => 'Irritation where the patellar ligament pulls on the growing tibia', 'correct' => true],
                ['value' => 'arthritis', 'label' => 'Osteoarthritis from ageing'],
                ['value' => 'acl', 'label' => 'A torn anterior cruciate ligament'],
                ['value' => 'gout', 'label' => 'Too much salt in the diet'],
            ],
        ],
        [
            'key' => 'knee-joint.short.patella',
            'type' => 'short_answer',
            'question' => 'What is the scientific name of the kneecap?',
            'difficulty' => 1,
            'explanation' => 'The patella, a sesamoid bone inside the quadriceps tendon.',
            'metadata' => [
                'rubric' => ['accepted' => ['patella']],
            ],
        ],
        [
            'key' => 'knee-joint.short.menisci',
            'type' => 'short_answer',
            'question' => 'What are the two C-shaped cartilage pads between the femur and the tibia called?',
            'difficulty' => 2,
            'explanation' => 'The menisci — a medial meniscus and a lateral meniscus.',
            'metadata' => [
                'rubric' => ['accepted' => ['menisc']],
            ],
        ],
    ],

];

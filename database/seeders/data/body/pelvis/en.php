<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Pelvis — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/pelvis.glb (BodyParts3D). The ilium,
| ischium and pubis are region splits of each hip bone; the model is male.
*/

return [

    'organ' => [
        'name' => 'Pelvis',
        'scientific_name' => 'Pelvis',
        'system' => 'musculoskeletal',
        'tagline' => 'The bowl that carries your weight',
        'description' => 'A strong ring of bone formed by the two hip bones and the sacrum. It passes the weight '
            .'of the upper body to the legs, anchors the powerful hip and thigh muscles, and cradles the bladder, '
            .'the lower bowel and the reproductive organs, with a sling of muscle — the pelvic floor — beneath them.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Bones', 'value' => 'Two hip bones, each made of the ilium, ischium and pubis, plus the sacrum and coccyx'],
            ['icon' => 'hourglass', 'label' => 'Fusion', 'value' => 'The three parts of each hip bone fuse at the hip socket by about 16–18 years of age'],
            ['icon' => 'map-pin', 'label' => 'Sitting bones', 'value' => 'The ischial tuberosities take your weight when you sit'],
            ['icon' => 'weight', 'label' => 'Load', 'value' => 'Carries the whole upper body; each hip joint takes several times body weight when you run'],
            ['icon' => 'users', 'label' => 'Male and female', 'value' => 'The female pelvis is wider and rounder, with a wider angle below the pubic bones, to allow childbirth'],
        ],
        'did_you_know' => 'The pelvis is one of the best bones for telling whether a skeleton was male or female. '
            .'The angle under the pubic bones is usually wider than 80° in women and narrower than about 70° in men, '
            .'and the female pelvic opening is rounder.',
        'medical_importance' => 'A broken pelvis is a serious injury, usually from a road accident or a fall from a '
            .'height, because large blood vessels run along its inner wall and can bleed heavily. In older people a '
            .'simple fall can crack a thin, osteoporotic pubic bone. Weakness of the pelvic floor muscles, common '
            .'after childbirth and with ageing, causes leaking of urine in many people, and exercises can prevent it.',
    ],

    'structures' => [
        [
            'slug' => 'sacrum',
            'name' => 'Sacrum',
            'taTerm' => 'Os sacrum',
            'node' => 'pelvis__sacrum',
            'description' => 'The triangular bone of five fused vertebrae that forms the back wall of the pelvis.',
            'function' => 'Locks between the two ilia at the sacroiliac joints like the keystone of an arch, passing '
                .'the weight of the spine into the pelvis.',
            'location' => 'Back of the pelvis, at the base of the spine, between the two hip bones.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-ilium',
            'name' => 'Right ilium',
            'taTerm' => 'Os ilium',
            'node' => 'pelvis__right-ilium',
            'description' => 'The broad, fan-shaped upper part of the right hip bone, topped by the iliac crest.',
            'function' => 'Joins the sacrum at the right sacroiliac joint, forms the upper part of the hip socket, and '
                .'gives a wide surface for the gluteal and abdominal muscles. Its crest holds red bone marrow.',
            'location' => 'Right side of the pelvis; its crest is the top of the hip, felt under your hand when you put it on your waist.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-ischium',
            'name' => 'Right ischium',
            'taTerm' => 'Os ischii',
            'node' => 'pelvis__right-ischium',
            'description' => 'The lower back part of the right hip bone, with a thick, rough ischial tuberosity.',
            'function' => 'Bears your weight when you sit and anchors the hamstring muscles at the back of the thigh.',
            'location' => 'Lower back of the right side of the pelvis, under the buttock.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-pubis',
            'name' => 'Right pubis',
            'taTerm' => 'Os pubis',
            'node' => 'pelvis__right-pubis',
            'description' => 'The front part of the right hip bone, made of two slender bars (rami) around the obturator foramen.',
            'function' => 'Meets the left pubis at the pubic symphysis, closing the front of the pelvic ring, and anchors '
                .'the inner thigh (adductor) muscles.',
            'location' => 'Lower front of the pelvis, to the right of the midline, just above the external genitals.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-ilium',
            'name' => 'Left ilium',
            'taTerm' => 'Os ilium',
            'node' => 'pelvis__left-ilium',
            'description' => 'The broad, fan-shaped upper part of the left hip bone, topped by the iliac crest.',
            'function' => 'Joins the sacrum at the left sacroiliac joint, forms the upper part of the hip socket, and '
                .'anchors the gluteal and abdominal muscles.',
            'location' => 'Left side of the pelvis; the iliac crest is level with the fourth lumbar vertebra.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-ischium',
            'name' => 'Left ischium',
            'taTerm' => 'Os ischii',
            'node' => 'pelvis__left-ischium',
            'description' => 'The lower back part of the left hip bone, ending in the left sitting bone.',
            'function' => 'Takes your weight when you sit and anchors the hamstrings.',
            'location' => 'Lower back of the left side of the pelvis, under the buttock.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-pubis',
            'name' => 'Left pubis',
            'taTerm' => 'Os pubis',
            'node' => 'pelvis__left-pubis',
            'description' => 'The front part of the left hip bone, which meets the right pubis at the pubic symphysis.',
            'function' => 'Completes the front of the pelvic ring and gives attachment to the inner thigh muscles and '
                .'the lower abdominal wall.',
            'location' => 'Lower front of the pelvis, to the left of the midline.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'pelvic-floor',
            'name' => 'Pelvic floor',
            'taTerm' => 'Diaphragma pelvis',
            'node' => 'pelvis__pelvic-floor',
            'description' => 'A bowl-shaped sheet of muscle — the levator ani and the coccygeus — stretched across the bottom of the pelvis.',
            'function' => 'Supports the bladder, the rectum and, in females, the uterus and vagina. It tightens around '
                .'the urethra and anus to keep you continent, and relaxes to let you pass urine and stool.',
            'location' => 'Floor of the pelvis, between the pubis in front, the coccyx behind and the sitting bones at the sides.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'piriformis',
            'name' => 'Piriformis muscles',
            'taTerm' => 'Musculus piriformis',
            'node' => 'pelvis__piriformis',
            'description' => 'Pear-shaped muscles that run from the front of the sacrum, through the greater sciatic notch, to the top of the thigh bone.',
            'function' => 'Turn the thigh outward (lateral rotation) and steady the hip joint. The sciatic nerve, the '
                .'largest nerve in the body, usually passes just below each piriformis.',
            'location' => 'Deep in the buttock, behind the hip joint.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'obturator-internus',
            'name' => 'Obturator internus muscles',
            'taTerm' => 'Musculus obturatorius internus',
            'node' => 'pelvis__obturator-internus',
            'description' => 'Fan-shaped muscles that cover the inner surface of the obturator foramen on each side wall of the pelvis.',
            'function' => 'Turn the thigh outward and hold the head of the femur firmly in its socket. Part of the '
                .'pelvic floor is anchored to the tough sheet covering them.',
            'location' => 'Side walls of the pelvis, leaving through the lesser sciatic notch to reach the top of the femur.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The pelvis is a bony ring built like a stone arch. At the back, the sacrum sits wedged '
            .'between the two ilia like a keystone, held by some of the strongest ligaments in the body at the '
            .'sacroiliac joints. From there the weight of your head, arms and trunk flows around each side of the '
            .'ring to the hip sockets, where the thigh bones take it down to the knees. When you sit, the load goes '
            .'instead to the ischial tuberosities, your sitting bones. At the front, the two pubic bones meet at the '
            .'pubic symphysis, a joint of tough cartilage that closes the ring. Inside the bowl, the pelvic floor '
            .'muscles form a hammock that holds up the bladder, rectum and reproductive organs and controls the '
            .'openings that pass through it. Deep muscles such as the piriformis and obturator internus hold the '
            .'hip steady as you walk.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular walking and running', 'detail' => 'Weight-bearing exercise in the teenage years builds dense hip bones that resist breaking later.'],
            ['icon' => 'heart', 'title' => 'Calcium and vitamin D', 'detail' => 'Milk, yoghurt, small fish, leafy greens and sunlight keep the pelvic bones strong.'],
            ['icon' => 'repeat', 'title' => 'Pelvic floor exercises', 'detail' => 'Squeezing and relaxing the pelvic floor a few times a day keeps it strong, for both sexes and at every age.'],
            ['icon' => 'droplet', 'title' => 'Fibre and water', 'detail' => 'Avoiding constipation spares the pelvic floor the strain of pushing hard on the toilet.'],
            ['icon' => 'clock', 'title' => 'Breaks from sitting', 'detail' => 'Standing up and moving every half hour takes pressure off the sitting bones and tight hip muscles.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Road accidents and falls from height', 'detail' => 'High-energy injuries can break the pelvic ring and tear the large blood vessels inside it.'],
            ['icon' => 'weight', 'title' => 'Excess body weight', 'detail' => 'Extra weight loads the hip joints and presses down on the pelvic floor.'],
            ['icon' => 'x-circle', 'title' => 'Constant straining', 'detail' => 'Chronic constipation, a long-lasting cough and heavy lifting with held breath stretch the pelvic floor.'],
            ['icon' => 'flame', 'title' => 'Smoking and too little calcium', 'detail' => 'Both thin the bones, so a fall later in life is more likely to fracture the pelvis or hip.'],
            ['icon' => 'hourglass', 'title' => 'Sitting still for hours', 'detail' => 'Long sitting shortens the hip muscles and can irritate the sciatic nerve beneath the piriformis.'],
        ],
        'communication' => [
            ['partner' => 'Vertebral column', 'organ' => 'vertebral-column', 'channel' => 'mechanical', 'message' => 'The spine hands me the weight of the upper body through the sacrum, and I pass it on to both hips.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'mechanical', 'message' => 'The bladder rests on my pelvic floor; when my muscles hold tight it stays closed, and when they relax you can pass urine.'],
            ['partner' => 'Uterus', 'organ' => 'uterus', 'channel' => 'mechanical', 'message' => 'In females I cradle the uterus, and during birth my joints loosen slightly and my opening becomes the birth canal.'],
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'hormone', 'message' => 'Oestrogen at puberty tells my bones in girls to widen the pelvic opening; at menopause, falling oestrogen lets my bone thin.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Sacral nerves from the lowest part of the spinal cord tell my pelvic floor when to tighten and when to relax.'],
        ],
        'narration' => 'I am your pelvis, the strong bony bowl at the base of your spine. Every time you stand, '
            .'walk or run, the weight of your whole upper body passes through me on its way to your legs. When '
            .'you sit, you are resting on two of my bones, the sitting bones. I am also a home: I cradle your '
            .'bladder and your lower bowel, and my floor of muscle holds them up and keeps them closed until you '
            .'choose to let go. My strongest years for building bone are right now, while you are growing. So walk, '
            .'run, skip and play, eat plenty of calcium, and I will carry you steadily for the rest of your life.',
        'daily_numbers' => [
            ['label' => 'Steps the pelvis carries you', 'value' => 'About 5,000–10,000 on an ordinary day'],
            ['label' => 'Load through each hip when running', 'value' => 'About 4–6 times body weight'],
            ['label' => 'Times the pelvic floor helps you pass urine', 'value' => 'About 4–7 times a day'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'pelvic-fracture',
            'name' => 'Pelvic fracture',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.7,
            'target_structure' => 'pelvis__right-pubis',
            'summary' => 'A break in the pelvic ring, most often across the slender pubic rami. In young people it '
                .'usually follows a high-energy accident and can bleed heavily; in older people with thin bones, a '
                .'simple fall can crack the pubis.',
            'causes' => [
                'Road accidents and falls from a height',
                'Crush injuries',
                'A fall from standing in someone with osteoporosis',
            ],
            'signs' => [
                'Severe pain in the groin, hip or lower back',
                'Being unable to stand or walk',
                'Bruising and swelling around the hips or genitals',
                'Signs of heavy bleeding such as pale, cold skin and a fast pulse, which is an emergency',
            ],
            'prevention' => [
                'Wear seat belts and helmets and follow road safety rules',
                'Keep bones strong with exercise, calcium and vitamin D',
                'In older relatives, reduce fall risks at home with good lighting and non-slip floors',
            ],
        ],
        [
            'slug' => 'pelvic-floor-weakness',
            'name' => 'Pelvic floor weakness',
            'category' => 'ageing',
            'visual_preset' => 'atrophy',
            'intensity' => 0.5,
            'target_structure' => 'pelvis__pelvic-floor',
            'summary' => 'The muscles of the pelvic floor become weak or stretched, so they no longer support the '
                .'pelvic organs well or close the urethra firmly. It is common after pregnancy and childbirth and with '
                .'ageing, and it also affects men.',
            'causes' => [
                'Pregnancy and vaginal childbirth',
                'Ageing and, in women, falling oestrogen after menopause',
                'Chronic constipation, long-term coughing and heavy lifting',
                'Excess body weight',
            ],
            'signs' => [
                'Leaking urine when coughing, sneezing, laughing or jumping',
                'A sudden, urgent need to pass urine',
                'A feeling of heaviness or dragging in the pelvis',
            ],
            'prevention' => [
                'Do pelvic floor exercises regularly',
                'Avoid constipation with fibre and water',
                'Keep a healthy weight',
                'See a doctor or physiotherapist rather than living with leaking — it is treatable',
            ],
        ],
        [
            'slug' => 'sacroiliitis',
            'name' => 'Sacroiliitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'pelvis__sacrum',
            'summary' => 'Inflammation of one or both sacroiliac joints, where the sacrum meets the ilia. It is a '
                .'common cause of low back and buttock pain and is often the first sign of ankylosing spondylitis, '
                .'an inflammatory arthritis that often starts in young adults.',
            'causes' => [
                'Inflammatory arthritis such as ankylosing spondylitis',
                'Injury from a fall onto the buttocks',
                'Infection of the joint, which is rare',
                'The loosening of pelvic joints during pregnancy',
            ],
            'signs' => [
                'Pain in the lower back and one or both buttocks',
                'Stiffness that is worst in the morning and eases with movement',
                'Pain that may spread to the back of the thigh',
            ],
            'prevention' => [
                'Stay active and keep the back and hips flexible',
                'See a doctor about back pain and stiffness lasting more than three months, especially if it improves with exercise',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'pelvis-ring-and-floor',
            'title' => 'The Pelvis: A Ring of Bone and a Floor of Muscle',
            'description' => 'Build the pelvic ring from its bones, follow the weight of the body through it, and meet the muscles that form its floor.',
            'objective' => 'Identify the bones of the pelvis and explain how it carries weight and supports the pelvic organs.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Put your hands on your waist: the hard ridge under them is part of your pelvis. It is a ring of bone that carries your weight and a bowl that holds some of your most important organs.',
                        'outcomes' => [
                            'Name the three parts of each hip bone and find the sacrum.',
                            'Trace the path of body weight through the pelvis when standing and sitting.',
                            'Describe what the pelvic floor does.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The bones of the ring',
                    'payload' => [
                        'instruction' => 'Find the sacrum at the back. Then, on the right side, find the three parts of the hip bone: the broad ilium on top, the ischium below and behind, and the pubis at the front.',
                        'structures' => ['sacrum', 'right-ilium', 'right-ischium', 'right-pubis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The muscles inside',
                    'payload' => [
                        'instruction' => 'Look into the bowl from above. Find the pelvic floor stretched across the bottom, the obturator internus on the side walls, and the piriformis running from the sacrum out towards the hip.',
                        'structures' => ['pelvic-floor', 'obturator-internus', 'piriformis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'An arch that carries weight',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'The keystone',
                                'body' => 'The sacrum is wider at the top than the bottom, so the weight of the spine pushes it down between the ilia like the keystone of a stone arch. Strong ligaments at the sacroiliac joints stop it from slipping.',
                            ],
                            [
                                'heading' => 'Standing',
                                'body' => 'Weight flows from the sacrum through the thick back part of each ilium to the hip sockets and down the thigh bones.',
                            ],
                            [
                                'heading' => 'Sitting',
                                'body' => 'When you sit, the weight goes instead through the ischium to the ischial tuberosities, the two sitting bones you can feel on a hard chair.',
                            ],
                            [
                                'heading' => 'A floor that holds and lets go',
                                'body' => 'The pelvic floor muscles form a sling under the bladder and bowel. They stay gently tight to keep the openings closed, tighten harder when you cough or jump, and relax when you go to the toilet.',
                            ],
                            [
                                'heading' => 'Built for birth',
                                'body' => 'From puberty, the female pelvis grows wider and rounder than the male pelvis, with a wider angle below the pubic bones, so that a baby’s head can pass through during birth.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the weight when you sit',
                    'payload' => [
                        'instruction' => 'Select the bones in the order the weight of your upper body passes through them when you sit on a chair: from the base of the spine to the sitting bone.',
                        'structures' => ['sacrum', 'left-ilium', 'left-ischium'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which part of the hip bone do you sit on?',
                        'reference' => 'pelvis-ring-and-floor.ischium',
                    ],
                    'question' => [
                        'explanation' => 'The ischial tuberosities of the ischium are the sitting bones. The ilium forms the top of the hip and the pubis the front.',
                        'options' => [
                            ['value' => 'ilium', 'label' => 'The ilium'],
                            ['value' => 'ischium', 'label' => 'The ischium', 'correct' => true],
                            ['value' => 'pubis', 'label' => 'The pubis'],
                            ['value' => 'sacrum', 'label' => 'The sacrum'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'An older woman leaks a little urine whenever she coughs. Using what you know about the pelvic floor, explain why a cough causes this, and suggest how exercise could help.',
                        'placeholder' => 'What does a cough do to the pressure inside the abdomen, and what normally holds the urethra closed?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'pelvis.spatial.sacrum',
            'type' => 'spatial',
            'question' => 'Find the triangular bone at the back of the pelvis made of fused vertebrae.',
            'answer' => 'sacrum',
            'difficulty' => 1,
            'explanation' => 'The sacrum is made of five fused vertebrae and sits between the two ilia at the sacroiliac joints.',
        ],
        [
            'key' => 'pelvis.spatial.right-ilium',
            'type' => 'spatial',
            'question' => 'Find the broad, wing-like upper part of the right hip bone, whose crest you feel when you put your hand on your waist.',
            'answer' => 'right-ilium',
            'difficulty' => 1,
            'explanation' => 'The ilium is the largest part of the hip bone. Its upper edge is the iliac crest.',
        ],
        [
            'key' => 'pelvis.spatial.left-ischium',
            'type' => 'spatial',
            'question' => 'Find the part of the left hip bone that carries your weight when you sit.',
            'answer' => 'left-ischium',
            'difficulty' => 2,
            'explanation' => 'The ischial tuberosity of the ischium is the sitting bone. The hamstring muscles also start here.',
            'metadata' => ['hint' => 'Look at the lower back part of the left hip bone.'],
        ],
        [
            'key' => 'pelvis.spatial.pelvic-floor',
            'type' => 'spatial',
            'question' => 'Find the sheet of muscle stretched across the bottom of the pelvis that supports the bladder and bowel.',
            'answer' => 'pelvic-floor',
            'difficulty' => 2,
            'explanation' => 'The pelvic floor is made mainly of the levator ani and the coccygeus. It supports the pelvic organs and helps control the passing of urine and stool.',
        ],
        [
            'key' => 'pelvis.mcq.hip-bone-parts',
            'type' => 'mcq',
            'question' => 'Which three bones fuse together to form each hip bone?',
            'difficulty' => 1,
            'explanation' => 'The ilium, ischium and pubis meet and fuse at the hip socket (acetabulum) by early adulthood.',
            'options' => [
                ['value' => 'iip', 'label' => 'Ilium, ischium and pubis', 'correct' => true],
                ['value' => 'sfc', 'label' => 'Sacrum, femur and coccyx'],
                ['value' => 'ftp', 'label' => 'Femur, tibia and patella'],
                ['value' => 'lsc', 'label' => 'Lumbar vertebrae, sacrum and coccyx'],
            ],
        ],
        [
            'key' => 'pelvis.mcq.symphysis',
            'type' => 'mcq',
            'question' => 'What is the cartilage joint where the two pubic bones meet at the front of the pelvis called?',
            'difficulty' => 2,
            'explanation' => 'The pubic symphysis. It allows only slight movement, which increases a little during pregnancy.',
            'options' => [
                ['value' => 'sacroiliac', 'label' => 'Sacroiliac joint'],
                ['value' => 'symphysis', 'label' => 'Pubic symphysis', 'correct' => true],
                ['value' => 'acetabulum', 'label' => 'Acetabulum'],
                ['value' => 'suture', 'label' => 'Suture'],
            ],
        ],
        [
            'key' => 'pelvis.mcq.female-pelvis',
            'type' => 'mcq',
            'question' => 'How does a typical female pelvis differ from a typical male pelvis?',
            'difficulty' => 2,
            'explanation' => 'The female pelvis is wider and shallower, with a rounder opening and a wider angle beneath the pubic bones. These are adaptations for childbirth.',
            'options' => [
                ['value' => 'wider', 'label' => 'It is wider, with a rounder opening', 'correct' => true],
                ['value' => 'narrower', 'label' => 'It is narrower and heart-shaped'],
                ['value' => 'more-bones', 'label' => 'It has more bones'],
                ['value' => 'no-sacrum', 'label' => 'It has no sacrum'],
            ],
        ],
        [
            'key' => 'pelvis.mcq.sciatic',
            'type' => 'mcq',
            'question' => 'Which large nerve usually passes just below the piriformis muscle in the buttock?',
            'difficulty' => 3,
            'explanation' => 'The sciatic nerve, the largest nerve in the body. A tight or swollen piriformis can irritate it and cause pain down the leg.',
            'options' => [
                ['value' => 'sciatic', 'label' => 'The sciatic nerve', 'correct' => true],
                ['value' => 'vagus', 'label' => 'The vagus nerve'],
                ['value' => 'median', 'label' => 'The median nerve'],
                ['value' => 'optic', 'label' => 'The optic nerve'],
            ],
        ],
        [
            'key' => 'pelvis.mcq.scenario-accident',
            'type' => 'mcq',
            'question' => 'After a motorbike crash, a young man has a broken pelvis. His skin turns pale and cold and his pulse is fast, even though there is no bleeding on the outside. What is the most likely reason?',
            'difficulty' => 3,
            'explanation' => 'Large arteries and veins run along the inner wall of the pelvis. A pelvic fracture can tear them, and blood collects inside the pelvis where it cannot be seen. Pale, cold skin and a fast pulse are signs of shock from blood loss.',
            'options' => [
                ['value' => 'fear', 'label' => 'He is only frightened'],
                ['value' => 'internal-bleeding', 'label' => 'He is bleeding inside the pelvis', 'correct' => true],
                ['value' => 'cold-weather', 'label' => 'The weather is cold'],
                ['value' => 'hunger', 'label' => 'He has low blood sugar from missing a meal'],
            ],
        ],
        [
            'key' => 'pelvis.mcq.scenario-sitting',
            'type' => 'mcq',
            'question' => 'After a long bus journey, Mitu has a deep ache in one buttock and tingling down the back of her thigh, which improve when she walks around. Which muscle is most likely pressing on a nerve?',
            'difficulty' => 3,
            'explanation' => 'Sitting for hours can tighten the piriformis, which lies right over the sciatic nerve in the buttock. Getting up and moving regularly usually relieves it.',
            'options' => [
                ['value' => 'piriformis', 'label' => 'Piriformis', 'correct' => true],
                ['value' => 'biceps', 'label' => 'Biceps brachii'],
                ['value' => 'diaphragm', 'label' => 'Diaphragm'],
                ['value' => 'pelvic-floor', 'label' => 'The pelvic floor'],
            ],
        ],
        [
            'key' => 'pelvis.short.ischium',
            'type' => 'short_answer',
            'question' => 'Which part of the hip bone forms the sitting bones?',
            'difficulty' => 2,
            'explanation' => 'The ischium, through its rough ischial tuberosity.',
            'metadata' => [
                'rubric' => ['accepted' => ['ischi']],
            ],
        ],
        [
            'key' => 'pelvis.short.pelvic-floor',
            'type' => 'short_answer',
            'question' => 'What is the name for the group of muscles across the bottom of the pelvis that supports the bladder and controls urine flow?',
            'difficulty' => 1,
            'explanation' => 'The pelvic floor, made mainly of the levator ani and the coccygeus.',
            'metadata' => [
                'rubric' => ['accepted' => ['pelvic floor', 'levator ani', 'pelvic diaphragm']],
            ],
        ],
    ],

];

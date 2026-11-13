<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Hand — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/hand.glb (BodyParts3D, right hand).
*/

return [

    'organ' => [
        'name' => 'Hand',
        'scientific_name' => 'Manus',
        'system' => 'musculoskeletal',
        'tagline' => 'The body’s most precise tool',
        'description' => 'Twenty-seven bones — 8 carpals in the wrist, 5 metacarpals in the palm and 14 phalanges '
            .'in the fingers — moved by small muscles inside the hand and by long tendons from muscles in the '
            .'forearm. The thumb can swing across the palm to touch every fingertip, which lets you grip both '
            .'powerfully and precisely.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Bones', 'value' => '27 in each hand: 8 carpals, 5 metacarpals and 14 phalanges'],
            ['icon' => 'activity', 'label' => 'Opposable thumb', 'value' => 'Can rotate across the palm to meet each fingertip'],
            ['icon' => 'zap', 'label' => 'Nerves', 'value' => 'Median, ulnar and radial nerves share the skin and muscles of the hand'],
            ['icon' => 'map-pin', 'label' => 'Finger muscles', 'value' => 'The strongest finger movers lie in the forearm; fingers themselves contain no muscle'],
            ['icon' => 'eye', 'label' => 'Sensitivity', 'value' => 'Fingertips have one of the highest densities of touch receptors in the body'],
        ],
        'did_you_know' => 'Your fingers have no muscles in them at all. Squeeze your fist and watch your forearm: '
            .'the muscles that bend your fingers are there, pulling on long tendons that run through the wrist '
            .'like the strings of a puppet.',
        'medical_importance' => 'Hand injuries are among the most common injuries treated in emergency departments, '
            .'from cuts and broken fingers to the scaphoid fracture caused by a fall on an outstretched hand. '
            .'Because tendons and nerves run so close to the skin, a small cut can leave a finger unable to bend or '
            .'feel. Carpal tunnel syndrome and arthritis are frequent causes of pain and weakness in adults.',
    ],

    'structures' => [
        [
            'slug' => 'carpal-bones',
            'name' => 'Carpal bones',
            'taTerm' => 'Ossa carpi',
            'node' => 'hand__carpal-bones',
            'description' => 'Eight small, knobbly bones arranged in two rows of four that form the wrist.',
            'function' => 'Link the forearm to the hand and slide on each other so the wrist can bend, straighten and '
                .'tilt. Together they form an arch whose hollow is the carpal tunnel.',
            'location' => 'The wrist, between the ends of the radius and ulna and the bases of the metacarpals.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'metacarpals',
            'name' => 'Metacarpal bones',
            'taTerm' => 'Ossa metacarpi',
            'node' => 'hand__metacarpals',
            'description' => 'Five long bones in the palm, one leading to each finger and the thumb. Their heads form the knuckles.',
            'function' => 'Form the framework of the palm and carry the fingers. The thumb’s metacarpal is short and '
                .'very mobile, which makes opposition possible.',
            'location' => 'The palm, between the wrist and the knuckles.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'proximal-phalanges',
            'name' => 'Proximal phalanges',
            'taTerm' => 'Phalanx proximalis',
            'node' => 'hand__proximal-phalanges',
            'description' => 'The first and longest bone of each finger and of the thumb, next to the knuckle.',
            'function' => 'Move at the knuckle joints to open and close the hand and spread the fingers.',
            'location' => 'The base of each finger and the thumb, just beyond the knuckles.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'middle-phalanges',
            'name' => 'Middle phalanges',
            'taTerm' => 'Phalanx media',
            'node' => 'hand__middle-phalanges',
            'description' => 'The middle bones of the four fingers. The thumb has none, so it has only two phalanges.',
            'function' => 'Let the fingers curl at two joints, so they can wrap around objects.',
            'location' => 'The middle segment of the index, middle, ring and little fingers.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'distal-phalanges',
            'name' => 'Distal phalanges',
            'taTerm' => 'Phalanx distalis',
            'node' => 'hand__distal-phalanges',
            'description' => 'The small tip bones of the fingers and thumb, each ending in a flat tuft that supports the fingertip pad and the nail.',
            'function' => 'Support the sensitive fingertip pads used for fine touch and precise pinching.',
            'location' => 'The tips of the fingers and thumb, under the nails.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thenar-muscles',
            'name' => 'Thenar muscles',
            'taTerm' => 'Eminentia thenaris',
            'node' => 'hand__thenar-muscles',
            'description' => 'Three short muscles — abductor pollicis brevis, flexor pollicis brevis and opponens pollicis — that form the ball of the thumb.',
            'function' => 'Move the thumb away from the palm and rotate it across to touch the fingertips (opposition). '
                .'Most are supplied by the median nerve.',
            'location' => 'The fleshy mound at the base of the thumb on the palm side.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'adductor-pollicis',
            'name' => 'Adductor pollicis',
            'taTerm' => 'Musculus adductor pollicis',
            'node' => 'hand__adductor-pollicis',
            'description' => 'A fan-shaped muscle in the web between the thumb and the index finger.',
            'function' => 'Pulls the thumb against the side of the palm and index finger — the grip you use to hold a '
                .'key or a sheet of paper. It is supplied by the ulnar nerve.',
            'location' => 'Deep in the palm, in the web space between the thumb and the index finger.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'hypothenar-muscles',
            'name' => 'Hypothenar muscles',
            'taTerm' => 'Eminentia hypothenaris',
            'node' => 'hand__hypothenar-muscles',
            'description' => 'Three short muscles that form the fleshy edge of the palm on the little-finger side.',
            'function' => 'Move the little finger outward, bend it and cup the palm, helping to grip round objects. '
                .'They are supplied by the ulnar nerve.',
            'location' => 'The fleshy mound on the little-finger side of the palm.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lumbricals-and-interossei',
            'name' => 'Lumbricals and interossei',
            'taTerm' => 'Musculi lumbricales et interossei',
            'node' => 'hand__lumbricals-and-interossei',
            'description' => 'Small muscles between and beside the metacarpals: four worm-like lumbricals and the dorsal and palmar interossei.',
            'function' => 'Fine-tune the fingers: they bend the knuckles while straightening the finger joints (as in '
                .'writing), and the interossei spread the fingers apart and bring them together.',
            'location' => 'Deep in the palm and between the metacarpal bones.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'flexor-retinaculum',
            'name' => 'Flexor retinaculum',
            'taTerm' => 'Retinaculum musculorum flexorum',
            'node' => 'hand__flexor-retinaculum',
            'description' => 'A strong band of fibrous tissue stretched across the front of the carpal bones.',
            'function' => 'Forms the roof of the carpal tunnel and holds the finger-bending tendons and the median '
                .'nerve in place, like a strap, when the wrist bends.',
            'location' => 'The front of the wrist, at the base of the palm.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The hand works like a set of cranes and cables controlled by a very busy brain. Strong '
            .'muscles in the forearm pull on long tendons that pass through the wrist to the finger bones: tendons '
            .'on the palm side bend the fingers, and those on the back straighten them. At the wrist, the flexor '
            .'tendons and the median nerve run through the carpal tunnel, held down by the flexor retinaculum. '
            .'Inside the hand, small intrinsic muscles do the delicate work: the thenar muscles swing the thumb across '
            .'the palm, the adductor pollicis clamps it for a pinch, and the lumbricals and interossei adjust each '
            .'finger. Thousands of touch receptors in the fingertips report pressure, texture and vibration back to '
            .'the brain, which corrects your grip in a split second so you neither crush an egg nor drop it.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Varied use and stretching', 'detail' => 'Change tasks often and stretch the wrists and fingers during long periods of writing, typing or gaming.'],
            ['icon' => 'shield', 'title' => 'Protection at work and play', 'detail' => 'Gloves and wrist guards protect against cuts, burns and falls on an outstretched hand.'],
            ['icon' => 'droplet', 'title' => 'Handwashing', 'detail' => 'Washing with soap and water removes germs and keeps small cuts from becoming infected.'],
            ['icon' => 'heart', 'title' => 'Calcium, protein and vitamin D', 'detail' => 'A balanced diet with milk, fish, eggs and pulses keeps the small hand bones strong.'],
            ['icon' => 'target', 'title' => 'A neutral wrist', 'detail' => 'Keep the wrist straight, not bent up or down, when typing or using a phone.'],
        ],
        'harms' => [
            ['icon' => 'repeat', 'title' => 'Repeating the same movement for hours', 'detail' => 'Constant typing, texting or gripping tools can inflame tendons and swell the carpal tunnel.'],
            ['icon' => 'alert', 'title' => 'Falls and punches', 'detail' => 'Falling on an outstretched hand breaks the scaphoid; punching a hard surface breaks the little-finger metacarpal.'],
            ['icon' => 'x-circle', 'title' => 'Knives, glass and machines', 'detail' => 'A small cut on the palm or finger can sever a tendon or nerve lying just beneath the skin.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking narrows the small arteries of the fingers and slows the healing of bone and tendon.'],
            ['icon' => 'zap', 'title' => 'Firecrackers and burns', 'detail' => 'Fireworks and hot surfaces cause some of the most disabling hand injuries in young people.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'A large area of the motor cortex is devoted to me; it sends precise commands down to my muscles for every finger movement.'],
            ['partner' => 'Peripheral nerves', 'organ' => 'peripheral-nerves', 'channel' => 'nerve', 'message' => 'The median, ulnar and radial nerves carry touch from my skin to the spinal cord and bring back the signals that move me.'],
            ['partner' => 'Biceps brachii', 'organ' => 'biceps-brachii', 'channel' => 'mechanical', 'message' => 'The biceps turns my palm to face upward, the powerful twist you use to tighten a screw with a screwdriver in your right hand.'],
            ['partner' => 'Skin', 'organ' => 'skin', 'channel' => 'nerve', 'message' => 'The thick, ridged skin of my palm and fingertips is packed with touch receptors that report texture, pressure and heat.'],
            ['partner' => 'Eyeball', 'organ' => 'eyeball', 'channel' => 'nerve', 'message' => 'The eyes guide me: the brain combines what you see with what I feel so you can thread a needle or catch a ball.'],
        ],
        'narration' => 'I am your hand, and I hold twenty-seven bones, more than a quarter of all the bones in your '
            .'body. I write your name, hold your food and wave to your friends. My secret is my thumb: it can swing '
            .'across my palm to touch each fingertip, so I can pinch a single grain of rice or grip a heavy bag. '
            .'Most of my strength comes from muscles in your forearm, pulling on long tendons like puppet strings, '
            .'while small muscles inside me handle the fine work. My fingertips feel the tiniest texture. Look after '
            .'me: wash me often, stretch your wrists during long hours of typing or gaming, and never point a '
            .'firecracker at me.',
        'daily_numbers' => [
            ['label' => 'Times you bend your fingers', 'value' => 'Thousands of times a day'],
            ['label' => 'Grip strength of a healthy adult', 'value' => 'About 25–50 kg of force'],
            ['label' => 'Times people touch their face with their hands', 'value' => 'About 20 times an hour'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'carpal-tunnel-syndrome',
            'name' => 'Carpal tunnel syndrome',
            'category' => 'lifestyle',
            'visual_preset' => 'swelling',
            'intensity' => 0.8,
            'target_structure' => 'hand__flexor-retinaculum',
            'summary' => 'The median nerve is squeezed inside the carpal tunnel, under the flexor retinaculum, '
                .'usually because the tendons and their linings have swollen. It causes tingling and numbness in the '
                .'thumb and first fingers.',
            'causes' => [
                'Repeated or forceful wrist bending, such as long hours of typing or using vibrating tools',
                'Fluid retention in pregnancy',
                'Diabetes, an underactive thyroid and rheumatoid arthritis',
            ],
            'signs' => [
                'Tingling or numbness in the thumb, index, middle and half of the ring finger',
                'Symptoms that are worse at night and eased by shaking the hand',
                'A weak grip and wasting of the ball of the thumb in long-standing cases',
            ],
            'prevention' => [
                'Keep the wrist straight while typing and take regular breaks',
                'Stretch the wrists and fingers during repetitive work',
                'See a doctor about tingling that keeps coming back',
            ],
        ],
        [
            'slug' => 'metacarpal-fracture',
            'name' => 'Metacarpal fracture (boxer’s fracture)',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.65,
            'target_structure' => 'hand__metacarpals',
            'summary' => 'A break in one of the palm bones, most often the neck of the fifth metacarpal behind the '
                .'little-finger knuckle, after punching a hard object. Badly healed, it can leave the finger rotated or '
                .'the knuckle sunken.',
            'causes' => [
                'Punching a wall or another hard object',
                'Falls onto a clenched fist',
                'Crush injuries from doors and machinery',
            ],
            'signs' => [
                'Pain and swelling over the back of the hand',
                'A knuckle that looks flattened or sunken',
                'A finger that crosses over its neighbour when you make a fist',
            ],
            'prevention' => [
                'Never punch walls or hard objects, even in anger',
                'Use proper gloves and technique in combat sports',
                'Get any hand swelling after a blow checked with an X-ray',
            ],
        ],
        [
            'slug' => 'rheumatoid-arthritis-of-the-hand',
            'name' => 'Rheumatoid arthritis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => 'hand__proximal-phalanges',
            'summary' => 'An autoimmune disease in which the immune system attacks the lining of the joints. In the '
                .'hand it usually starts at the knuckles and the middle finger joints of both hands, making them '
                .'swollen, warm and stiff.',
            'causes' => [
                'The immune system attacking the joint lining; the exact trigger is unknown',
                'Inherited genes and a family history',
                'Smoking, which raises the risk and makes it worse',
            ],
            'signs' => [
                'Painful, swollen, warm joints in both hands',
                'Morning stiffness that lasts more than half an hour',
                'Tiredness, and in time bent or drifting fingers',
            ],
            'prevention' => [
                'Do not smoke',
                'See a doctor early about joint swelling that lasts more than a few weeks — early treatment protects the joints',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'hand-bones-and-grip',
            'title' => 'The Hand: Bones, Muscles and a Grip',
            'description' => 'Count the bones of the hand from wrist to fingertip, then meet the small muscles that make the thumb and fingers so skilful.',
            'objective' => 'Identify the bones and main muscle groups of the hand and explain how the thumb makes a precise grip possible.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Pick up a pen. That simple movement uses dozens of joints, muscles in two places and a thumb that can do something no other finger can.',
                        'outcomes' => [
                            'Name the three groups of hand bones and how many bones each has.',
                            'Find the muscle groups of the thumb and little finger.',
                            'Explain what the carpal tunnel is and why it matters.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Wrist to fingertip',
                    'payload' => [
                        'instruction' => 'Start at the wrist with the carpal bones, then move along the palm to the metacarpals, and out along the fingers through the proximal, middle and distal phalanges.',
                        'structures' => ['carpal-bones', 'metacarpals', 'proximal-phalanges', 'middle-phalanges', 'distal-phalanges'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The muscles of the palm',
                    'payload' => [
                        'instruction' => 'Turn the hand palm up. Find the thenar muscles at the base of the thumb, the adductor pollicis in the thumb web, the hypothenar muscles on the little-finger side, and the small lumbricals and interossei between the bones. Then find the flexor retinaculum across the wrist.',
                        'structures' => ['thenar-muscles', 'adductor-pollicis', 'hypothenar-muscles', 'lumbricals-and-interossei', 'flexor-retinaculum'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Two sets of muscles, one skilful hand',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => '8 + 5 + 14 = 27',
                                'body' => 'The wrist has 8 carpal bones in two rows, the palm has 5 metacarpals, and the fingers have 14 phalanges: three in each finger and two in the thumb.',
                            ],
                            [
                                'heading' => 'Strength from the forearm',
                                'body' => 'The powerful muscles that bend and straighten the fingers sit in the forearm. Their long tendons cross the wrist, so the bulk of the muscle stays out of the hand and the fingers stay slim.',
                            ],
                            [
                                'heading' => 'Skill from inside the hand',
                                'body' => 'Small intrinsic muscles make the fine adjustments. The thenar muscles rotate the thumb so its pad can meet each fingertip — opposition — which is the basis of every precise pinch.',
                            ],
                            [
                                'heading' => 'A tight tunnel',
                                'body' => 'Nine flexor tendons and the median nerve squeeze through the carpal tunnel, a gap between the carpal bones and the flexor retinaculum. If the tendons swell, the nerve is the first thing to suffer.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Along one finger',
                    'payload' => [
                        'instruction' => 'Select the bones in order from the wrist to the tip of the middle finger.',
                        'structures' => ['carpal-bones', 'metacarpals', 'proximal-phalanges', 'middle-phalanges', 'distal-phalanges'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which muscles form the ball of the thumb and let it touch each fingertip?',
                        'reference' => 'hand-bones-and-grip.thenar',
                    ],
                    'question' => [
                        'explanation' => 'The thenar muscles — abductor pollicis brevis, flexor pollicis brevis and opponens pollicis — make up the ball of the thumb. Opponens pollicis rotates the thumb across the palm.',
                        'options' => [
                            ['value' => 'hypothenar', 'label' => 'The hypothenar muscles'],
                            ['value' => 'thenar', 'label' => 'The thenar muscles', 'correct' => true],
                            ['value' => 'interossei', 'label' => 'The interossei'],
                            ['value' => 'biceps', 'label' => 'The biceps'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Tape your thumb to the side of your hand and try to button a shirt or pick up a coin. Describe what becomes difficult and explain why, using the word opposition.',
                        'placeholder' => 'Which grips need the thumb pad to meet a fingertip?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'hand.spatial.carpal-bones',
            'type' => 'spatial',
            'question' => 'Find the eight small bones that form the wrist.',
            'answer' => 'carpal-bones',
            'difficulty' => 1,
            'explanation' => 'The carpal bones sit in two rows of four between the forearm and the metacarpals.',
        ],
        [
            'key' => 'hand.spatial.distal-phalanges',
            'type' => 'spatial',
            'question' => 'Find the bones at the very tips of the fingers and thumb.',
            'answer' => 'distal-phalanges',
            'difficulty' => 1,
            'explanation' => 'The distal phalanges support the fingertip pads and the nails.',
        ],
        [
            'key' => 'hand.spatial.thenar-muscles',
            'type' => 'spatial',
            'question' => 'Find the group of muscles that forms the fleshy ball of the thumb.',
            'answer' => 'thenar-muscles',
            'difficulty' => 2,
            'explanation' => 'The thenar muscles move and rotate the thumb. Wasting of this mound is a sign of long-standing carpal tunnel syndrome.',
            'metadata' => ['hint' => 'Look at the palm, at the base of the thumb.'],
        ],
        [
            'key' => 'hand.spatial.flexor-retinaculum',
            'type' => 'spatial',
            'question' => 'Find the band of tissue across the front of the wrist that forms the roof of the carpal tunnel.',
            'answer' => 'flexor-retinaculum',
            'difficulty' => 3,
            'explanation' => 'The flexor retinaculum holds the flexor tendons and the median nerve in place. Surgeons cut it to relieve severe carpal tunnel syndrome.',
        ],
        [
            'key' => 'hand.mcq.bone-count',
            'type' => 'mcq',
            'question' => 'How many bones are there in one human hand, including the wrist?',
            'difficulty' => 1,
            'explanation' => '27: 8 carpals, 5 metacarpals and 14 phalanges.',
            'options' => [
                ['value' => '14', 'label' => '14'],
                ['value' => '19', 'label' => '19'],
                ['value' => '27', 'label' => '27', 'correct' => true],
                ['value' => '33', 'label' => '33'],
            ],
        ],
        [
            'key' => 'hand.mcq.thumb-phalanges',
            'type' => 'mcq',
            'question' => 'How many phalanges does the thumb have?',
            'difficulty' => 1,
            'explanation' => 'Two — a proximal and a distal phalanx. Each of the other fingers has three.',
            'options' => [
                ['value' => '1', 'label' => '1'],
                ['value' => '2', 'label' => '2', 'correct' => true],
                ['value' => '3', 'label' => '3'],
                ['value' => '4', 'label' => '4'],
            ],
        ],
        [
            'key' => 'hand.mcq.finger-muscles',
            'type' => 'mcq',
            'question' => 'Where are the main muscles that bend your fingers when you make a fist?',
            'difficulty' => 2,
            'explanation' => 'In the forearm. Their long tendons run through the carpal tunnel to the finger bones, so the fingers themselves contain no muscle.',
            'options' => [
                ['value' => 'fingers', 'label' => 'Inside the fingers'],
                ['value' => 'forearm', 'label' => 'In the forearm', 'correct' => true],
                ['value' => 'upper-arm', 'label' => 'In the upper arm'],
                ['value' => 'shoulder', 'label' => 'In the shoulder'],
            ],
        ],
        [
            'key' => 'hand.mcq.carpal-tunnel-nerve',
            'type' => 'mcq',
            'question' => 'Which nerve is squeezed in carpal tunnel syndrome?',
            'difficulty' => 2,
            'explanation' => 'The median nerve, which shares the carpal tunnel with nine flexor tendons.',
            'options' => [
                ['value' => 'median', 'label' => 'Median nerve', 'correct' => true],
                ['value' => 'ulnar', 'label' => 'Ulnar nerve'],
                ['value' => 'radial', 'label' => 'Radial nerve'],
                ['value' => 'sciatic', 'label' => 'Sciatic nerve'],
            ],
        ],
        [
            'key' => 'hand.mcq.scenario-typing',
            'type' => 'mcq',
            'question' => 'Nabila types and games for hours with her wrists bent upward. She wakes at night with tingling in her thumb, index and middle fingers, but not her little finger. What is the most likely cause?',
            'difficulty' => 3,
            'explanation' => 'This is the typical pattern of carpal tunnel syndrome: the median nerve supplies the thumb, index, middle and half of the ring finger, and it is squeezed in the carpal tunnel when the tendons swell. The little finger is supplied by the ulnar nerve, which does not pass through the tunnel.',
            'options' => [
                ['value' => 'carpal-tunnel', 'label' => 'The median nerve is squeezed in the carpal tunnel', 'correct' => true],
                ['value' => 'fracture', 'label' => 'She has broken a metacarpal'],
                ['value' => 'ulnar', 'label' => 'The ulnar nerve is injured at the elbow'],
                ['value' => 'cold', 'label' => 'Her hands are simply cold'],
            ],
        ],
        [
            'key' => 'hand.mcq.scenario-fall',
            'type' => 'mcq',
            'question' => 'A girl falls on her outstretched hand while playing. Her wrist is tender in the hollow at the base of the thumb, but the first X-ray looks normal. Why might the doctor still put the wrist in a splint?',
            'difficulty' => 3,
            'explanation' => 'This is the classic sign of a scaphoid fracture, the most commonly broken carpal bone. These fractures often do not show on the first X-ray, and because the scaphoid has a poor blood supply, a missed fracture may fail to heal.',
            'options' => [
                ['value' => 'scaphoid', 'label' => 'A scaphoid fracture may not show on the first X-ray', 'correct' => true],
                ['value' => 'sprain', 'label' => 'Splints are used for every sprain'],
                ['value' => 'nail', 'label' => 'To protect the nail'],
                ['value' => 'warm', 'label' => 'To keep the hand warm'],
            ],
        ],
        [
            'key' => 'hand.short.opposition',
            'type' => 'short_answer',
            'question' => 'What is the movement called in which the thumb rotates across the palm to touch the tip of another finger?',
            'difficulty' => 2,
            'explanation' => 'Opposition. It is what makes the human thumb "opposable" and allows a precise pinch grip.',
            'metadata' => [
                'rubric' => ['accepted' => ['opposition', 'oppos']],
            ],
        ],
        [
            'key' => 'hand.short.phalanges',
            'type' => 'short_answer',
            'question' => 'What is the name for the bones of the fingers?',
            'difficulty' => 1,
            'explanation' => 'Phalanges (one bone is a phalanx). There are 14 in each hand.',
            'metadata' => [
                'rubric' => ['accepted' => ['phalan', 'phalanx']],
            ],
        ],
    ],

];

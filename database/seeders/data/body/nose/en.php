<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Nose — English source (handover 19, contracts C2 and C4).
|
| Lane B1-CARDIO-RESP. Format: database/seeders/data/body/README.md.
| Structure nodes are the six BodyParts3D parts written into
| public/models/bp3d/organs/nose.glb and listed for this organ in
| public/models/bp3d/manifest.json. BodyParts3D has no nasal cavity lining,
| skin or olfactory epithelium, so those are taught in prose only.
*/

return [

    'organ' => [
        'name' => 'Nose',
        'scientific_name' => 'Nasus',
        'system' => 'sensory',
        'tagline' => 'Air filter, air conditioner and organ of smell',
        'description' => 'The entrance to the airway and the organ of smell. A frame of bone and cartilage shapes the '
            .'outside, and inside, the nasal cavity’s moist, blood-rich lining filters, warms and moistens every breath, '
            .'while a small patch of smell receptors in its roof detects the molecules in the air.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Centre of the face; the nasal cavity behind it runs back to the throat'],
            ['icon' => 'layers', 'label' => 'Framework', 'value' => 'Bone at the top (the bridge), flexible cartilage at the tip and sides'],
            ['icon' => 'sparkles', 'label' => 'Smell receptors', 'value' => 'Millions of receptor cells of about 400 different types'],
            ['icon' => 'sun', 'label' => 'Air conditioning', 'value' => 'Warms air close to body temperature and moistens it before it reaches the lungs'],
            ['icon' => 'repeat', 'label' => 'Nasal cycle', 'value' => 'Each side swells and shrinks in turn every few hours'],
        ],
        'did_you_know' => 'Most of what you call taste is really smell. Hold your nose and close your eyes, and a slice '
            .'of apple and a slice of raw potato can be surprisingly hard to tell apart — the tongue senses only sweet, '
            .'sour, salty, bitter and umami.',
        'medical_importance' => 'Most nosebleeds come from a patch of tiny blood vessels at the front of the septum and '
            .'can be stopped by leaning forward and pinching the soft part of the nose. A broken nose is the most '
            .'common fracture of the face, and a blood clot under the septal lining after an injury needs urgent '
            .'treatment to save the cartilage. A sudden loss of smell can be an early sign of viral infections such as '
            .'COVID-19, and a slow loss can come with some diseases of the nervous system.',
    ],

    'structures' => [
        [
            'slug' => 'nasal-bones',
            'name' => 'Nasal bones',
            'taTerm' => 'Os nasale',
            'node' => 'nose__nasal-bones',
            'description' => 'Two small, oblong bones that meet in the midline to form the bony bridge of the nose.',
            'function' => 'Form the firm upper part of the nose and support the cartilages below. They are the most '
                .'often broken bones of the face.',
            'location' => 'At the top of the nose, between the eyes, joined to the frontal bone above and the upper '
                .'jaw bones at the sides.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'lateral-nasal-cartilages',
            'name' => 'Lateral nasal cartilages',
            'taTerm' => 'Cartilago nasi lateralis',
            'node' => 'nose__lateral-nasal-cartilages',
            'description' => 'A pair of triangular plates of cartilage that form the sides of the middle of the nose.',
            'function' => 'Keep the middle of the nose open. Where they meet the septum is the internal nasal valve, '
                .'the narrowest point of the whole airway, which controls how much air flows in.',
            'location' => 'Just below the nasal bones, on each side of the middle part of the nose.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'major-alar-cartilages',
            'name' => 'Major alar cartilages (nostril rims)',
            'taTerm' => 'Cartilago alaris major',
            'node' => 'nose__major-alar-cartilages',
            'description' => 'A pair of curved, U-shaped cartilages that shape the tip of the nose and the rims of the '
                .'nostrils.',
            'function' => 'Give the tip its shape and keep the nostrils open, while staying flexible enough to bend '
                .'without breaking.',
            'location' => 'In the tip of the nose, curving around each nostril.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'septal-cartilage',
            'name' => 'Septal cartilage',
            'taTerm' => 'Cartilago septi nasi',
            'node' => 'nose__septal-cartilage',
            'description' => 'A flat, roughly four-sided plate of cartilage that forms the front of the nasal septum, '
                .'the wall between the two sides of the nose.',
            'function' => 'Divides the nasal cavity into left and right passages and supports the bridge and tip. Its '
                .'lining at the front is packed with small blood vessels, where most nosebleeds start.',
            'location' => 'In the midline of the nose, from the tip back to the bony septum.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'vomer',
            'name' => 'Vomer (bony nasal septum)',
            'taTerm' => 'Vomer',
            'node' => 'nose__vomer',
            'description' => 'A thin, flat bone shaped like the blade of a plough, forming the lower back part of the '
                .'nasal septum.',
            'function' => 'Completes the septum behind the septal cartilage, keeping the two nasal passages separate '
                .'all the way back to the throat.',
            'location' => 'In the midline at the back of the nasal cavity, resting on the roof of the mouth.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'inferior-nasal-conchae',
            'name' => 'Inferior nasal conchae',
            'taTerm' => 'Concha nasalis inferior',
            'node' => 'nose__inferior-nasal-conchae',
            'description' => 'A pair of thin, curled bones that stick out from the side walls of the nasal cavity like '
                .'scrolls, covered with thick, blood-rich lining.',
            'function' => 'Make the air swirl and spread its contact with the warm, moist lining, so dust is trapped '
                .'and air is warmed and moistened. The duct that drains tears opens just below each one.',
            'location' => 'Along the lower part of the side wall of each nasal passage, the largest of the three conchae.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'Air enters through the nostrils, where stiff hairs catch the largest bits of dust. It then '
            .'flows over the nasal conchae, curled shelves of bone covered with a thick lining full of blood vessels. '
            .'They make the air swirl, so dust, pollen and germs are thrown against a layer of sticky mucus. Millions of '
            .'tiny hairs called cilia beat constantly and sweep that mucus back to the throat, where it is swallowed and '
            .'stomach acid destroys the germs. The same lining gives off heat and water, so by the time air reaches the '
            .'throat it is warm and moist enough not to harm the lungs. High in the roof of the nasal cavity, a patch of '
            .'smell receptors catches odour molecules and sends signals along the olfactory nerve straight to the brain. '
            .'If something irritating gets in, a sneeze blasts it out.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Staying hydrated keeps nasal mucus thin, so the cilia can sweep it along easily.'],
            ['icon' => 'shield', 'title' => 'Clean air', 'detail' => 'A mask on dusty, smoky or high-pollution days reduces the load of particles the nose has to trap.'],
            ['icon' => 'check-circle', 'title' => 'Gentle care', 'detail' => 'Blow one nostril at a time, gently, and use a tissue instead of fingers.'],
            ['icon' => 'dna', 'title' => 'Handwashing and vaccines', 'detail' => 'Washing hands and keeping up with vaccines, such as flu vaccine where offered, cuts down the infections that inflame the lining.'],
            ['icon' => 'stethoscope', 'title' => 'Treating allergies', 'detail' => 'Knowing and avoiding your triggers, with a doctor’s advice on medicines, stops the lining staying swollen.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoke', 'detail' => 'Cigarette smoke, including other people’s, slows the cilia, dries the lining and dulls the sense of smell.'],
            ['icon' => 'alert', 'title' => 'Dust and polluted air', 'detail' => 'Heavy traffic fumes, brick-kiln smoke and dust overload the filter and keep the lining irritated.'],
            ['icon' => 'x-circle', 'title' => 'Picking the nose', 'detail' => 'Scratches the delicate front of the septum, causing nosebleeds and spreading germs.'],
            ['icon' => 'timer', 'title' => 'Overusing decongestant sprays', 'detail' => 'Used for more than a few days, they make the lining swell back even more when they wear off.'],
            ['icon' => 'zap', 'title' => 'Injuries', 'detail' => 'A ball, a fall or a fight can break the nasal bones or bend the septum.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Smell receptors in my roof send signals along the olfactory nerve directly to the brain’s smell centre, close to the areas for memory and emotion.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'mechanical', 'message' => 'I deliver air to the lungs already filtered, warmed and moistened, so their delicate air sacs are not dried out or clogged.'],
            ['partner' => 'Tongue', 'organ' => 'tongue', 'channel' => 'nerve', 'message' => 'While you chew, food smells rise to me from the back of the mouth, and the brain blends my signals with the tongue’s to create flavour.'],
            ['partner' => 'Eyes', 'organ' => 'eyeball', 'channel' => 'mechanical', 'message' => 'Tears drain from the eyes down a small duct into me, which is why your nose runs when you cry.'],
            ['partner' => 'Tonsils', 'organ' => 'tonsils', 'channel' => 'lymph', 'message' => 'The mucus and trapped germs I sweep to the back of the throat pass the adenoids and tonsils, whose immune cells sample them and raise defences.'],
        ],
        'narration' => 'I am your nose, and I do far more than hold up your glasses. Every breath you take passes '
            .'through me first. My hairs and sticky mucus trap dust and germs, and millions of tiny cilia sweep them '
            .'away to be swallowed. My curled conchae warm and moisten the air so your lungs get it just right. High '
            .'up inside me, smell receptors let you enjoy biryani, notice smoke and remember your grandmother’s '
            .'kitchen. When something tickles me, I sneeze it out at high speed. Please treat me gently: blow me softly, '
            .'keep your fingers out, and stay away from smoke.',
        'daily_numbers' => [
            ['label' => 'Air filtered and warmed', 'value' => 'About 10,000 litres a day'],
            ['label' => 'Mucus made', 'value' => 'Roughly a litre a day, mostly swallowed without noticing'],
            ['label' => 'Cilia beats', 'value' => 'About 10–15 every second'],
            ['label' => 'Nasal cycle switches', 'value' => 'Every few hours'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'common-cold',
            'name' => 'Common cold',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'nose__inferior-nasal-conchae',
            'summary' => 'A viral infection of the nose and throat. The lining over the conchae becomes red and swollen '
                .'and makes extra mucus, so the nose runs and then blocks.',
            'causes' => [
                'Rhinoviruses and other cold viruses',
                'Spread by droplets from coughs and sneezes and by touching the face with unwashed hands',
            ],
            'signs' => [
                'A runny, then blocked nose',
                'Sneezing and a sore throat',
                'Mild tiredness and sometimes a slight fever',
                'Usually better within 7–10 days',
            ],
            'prevention' => [
                'Wash your hands often with soap and water',
                'Cover coughs and sneezes with a tissue or your elbow',
                'Rest and drink plenty of fluids; antibiotics do not work against cold viruses',
            ],
        ],
        [
            'slug' => 'allergic-rhinitis',
            'name' => 'Allergic rhinitis',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.6,
            'target_structure' => 'nose__inferior-nasal-conchae',
            'summary' => 'The immune system overreacts to harmless particles such as pollen or dust mites. The lining of '
                .'the nose, especially over the conchae, swells and pours out watery mucus.',
            'causes' => [
                'Pollen from grasses and trees',
                'House dust mites, mould and animal dander',
                'A family history of allergy, asthma or eczema',
            ],
            'signs' => [
                'Bouts of sneezing',
                'A runny or blocked nose',
                'Itchy nose, eyes and throat',
                'Watery eyes',
            ],
            'prevention' => [
                'Find out your triggers and avoid them where possible',
                'Wash bedding in hot water and keep rooms dry and well aired',
                'Saline nasal rinses can wash out allergens',
                'Ask a doctor about allergy medicines if symptoms interfere with school or sleep',
            ],
        ],
        [
            'slug' => 'broken-nose',
            'name' => 'Broken nose',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.7,
            'target_structure' => 'nose__nasal-bones',
            'summary' => 'A crack or break in the nasal bones, usually from a direct blow. It is the most common broken '
                .'bone of the face and may also bend the septum.',
            'causes' => [
                'Sports injuries, especially from balls, elbows or collisions',
                'Falls',
                'Road accidents and fights',
            ],
            'signs' => [
                'Pain, swelling and bruising around the nose and eyes',
                'A nose that looks crooked',
                'A nosebleed',
                'Difficulty breathing through one or both sides',
            ],
            'prevention' => [
                'Wear a helmet or face guard in contact sports',
                'Wear a seat belt in vehicles',
                'See a doctor promptly after a nose injury, especially if a swelling appears inside the nose',
            ],
        ],
        [
            'slug' => 'nosebleed',
            'name' => 'Nosebleed',
            'category' => 'injury',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.5,
            'target_structure' => 'nose__septal-cartilage',
            'summary' => 'Bleeding from the lining of the nose, most often from a small patch of vessels at the front of '
                .'the septum. Most nosebleeds are harmless and stop with simple first aid.',
            'causes' => [
                'Picking or blowing the nose hard',
                'Dry air and colds that crack the lining',
                'A blow to the nose',
                'Less often, high blood pressure or a bleeding disorder',
            ],
            'signs' => [
                'Blood running from one nostril, or sometimes both',
                'Blood trickling down the back of the throat',
            ],
            'prevention' => [
                'Do not pick the nose; keep nails short',
                'Keep the inside of the nose moist in dry weather',
                'First aid: sit up, lean forward and pinch the soft part of the nose for 10–15 minutes; do not tip the head back',
                'Get medical help if bleeding lasts more than 20 minutes or follows a head injury',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'nose-filter-and-smell',
            'title' => 'The Nose: Filter, Air Conditioner and Smell Detector',
            'description' => 'Take apart the framework of the nose and follow a breath through it, from the nostrils to the throat.',
            'objective' => 'Identify the bones and cartilages of the nose and explain how the nose cleans, warms and moistens air and detects smells.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your nose is the front door of your airway. Before a breath reaches your lungs, the nose has cleaned it, warmed it, moistened it and checked it for smells. In this lesson you will see how its bones and cartilages are built for the job.',
                        'outcomes' => [
                            'Find the nasal bones, the lateral and alar cartilages, the septal cartilage, the vomer and the inferior conchae.',
                            'Explain how the nose filters, warms and moistens air.',
                            'Describe how smell signals reach the brain and why a cold dulls flavour.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The outside frame',
                    'payload' => [
                        'instruction' => 'Look at the nose from the front. Find the nasal bones forming the bridge, the lateral nasal cartilages below them, and the curved major alar cartilages around the nostrils.',
                        'structures' => ['nasal-bones', 'lateral-nasal-cartilages', 'major-alar-cartilages'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The inside walls',
                    'payload' => [
                        'instruction' => 'Now look inside. Find the septal cartilage and the vomer, which together form the wall down the middle, and the scroll-shaped inferior nasal conchae on the side walls.',
                        'structures' => ['septal-cartilage', 'vomer', 'inferior-nasal-conchae'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'What happens to a breath',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Bone above, cartilage below',
                                'body' => 'The nasal bones make a firm bridge, while the lateral and alar cartilages make the lower nose flexible. That is why you can bend the tip of your nose but not the bridge — and why a blow to the bridge can break it.',
                            ],
                            [
                                'heading' => 'Two passages',
                                'body' => 'The septum, made of septal cartilage at the front and the vomer and another thin bone behind, divides the nose into left and right passages. Few people have a perfectly straight septum; a badly bent one can block one side.',
                            ],
                            [
                                'heading' => 'Filter and air conditioner',
                                'body' => 'The conchae make air swirl over a lining full of blood vessels and mucus glands. Particles stick to the mucus, and cilia sweep it to the throat to be swallowed. Heat and water from the lining warm and moisten the air before it reaches the lungs.',
                            ],
                            [
                                'heading' => 'Smell',
                                'body' => 'In the roof of each passage, the olfactory epithelium holds millions of receptor cells. Odour molecules dissolve in its mucus and bind to receptors, and signals travel along the olfactory nerve through tiny holes in the skull to the brain.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a breath',
                    'payload' => [
                        'instruction' => 'Select the structures in the order a breath of air meets them: first the rim of the nostril, then the wall that splits the air stream in two, then the scrolls that swirl and warm it.',
                        'structures' => ['major-alar-cartilages', 'septal-cartilage', 'inferior-nasal-conchae'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What is the main job of the nasal conchae?',
                        'reference' => 'nose-filter-and-smell.conchae',
                    ],
                    'question' => [
                        'explanation' => 'The conchae make inhaled air swirl over a large area of warm, moist, mucus-covered lining, so it is filtered, warmed and moistened. Smell is detected higher up, in the olfactory epithelium.',
                        'options' => [
                            ['value' => 'condition-air', 'label' => 'To make air swirl so it is filtered, warmed and moistened', 'correct' => true],
                            ['value' => 'smell', 'label' => 'To detect smells'],
                            ['value' => 'shape', 'label' => 'To give the tip of the nose its shape'],
                            ['value' => 'sound', 'label' => 'To produce the voice'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'When you have a bad cold, your favourite food tastes bland. Using what you know about the conchae, mucus and smell receptors, explain why.',
                        'placeholder' => 'What happens to the lining when it is inflamed, and can odour molecules still reach the roof of the nose?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'nose.spatial.nasal-bones',
            'type' => 'spatial',
            'question' => 'Find the small paired bones that form the bony bridge of the nose.',
            'answer' => 'nasal-bones',
            'difficulty' => 1,
            'explanation' => 'The two nasal bones meet in the midline between the eyes. They are the most commonly broken bones of the face.',
        ],
        [
            'key' => 'nose.spatial.septal-cartilage',
            'type' => 'spatial',
            'question' => 'Find the plate of cartilage in the midline that divides the front of the nose into left and right passages.',
            'answer' => 'septal-cartilage',
            'difficulty' => 1,
            'explanation' => 'The septal cartilage forms the front of the nasal septum. Its lining at the front is where most nosebleeds begin.',
            'metadata' => ['hint' => 'It runs straight down the middle.'],
        ],
        [
            'key' => 'nose.spatial.alar-cartilages',
            'type' => 'spatial',
            'question' => 'Find the curved cartilages that shape the tip of the nose and the rims of the nostrils.',
            'answer' => 'major-alar-cartilages',
            'difficulty' => 2,
            'explanation' => 'The major alar cartilages are U-shaped and flexible. They keep the nostrils open and give the tip its shape.',
        ],
        [
            'key' => 'nose.spatial.conchae',
            'type' => 'spatial',
            'question' => 'Find the scroll-shaped bones on the side walls of the nasal cavity that make inhaled air swirl.',
            'answer' => 'inferior-nasal-conchae',
            'difficulty' => 2,
            'explanation' => 'The inferior nasal conchae are the largest of the three conchae. Their blood-rich lining warms and moistens air and swells during a cold or an allergy.',
        ],
        [
            'key' => 'nose.spatial.vomer',
            'type' => 'spatial',
            'question' => 'Find the thin, plough-shaped bone that forms the lower back part of the nasal septum.',
            'answer' => 'vomer',
            'difficulty' => 3,
            'explanation' => 'The vomer completes the septum behind the septal cartilage and rests on the roof of the mouth.',
            'metadata' => ['hint' => 'Look at the back of the midline wall.'],
        ],
        [
            'key' => 'nose.mcq.smell-nerve',
            'type' => 'mcq',
            'question' => 'Which nerve carries the sense of smell from the nose to the brain?',
            'difficulty' => 2,
            'explanation' => 'The olfactory nerve, the first cranial nerve, passes through tiny holes in the roof of the nasal cavity to reach the brain.',
            'options' => [
                ['value' => 'optic', 'label' => 'The optic nerve'],
                ['value' => 'olfactory', 'label' => 'The olfactory nerve', 'correct' => true],
                ['value' => 'facial', 'label' => 'The facial nerve'],
                ['value' => 'vagus', 'label' => 'The vagus nerve'],
            ],
        ],
        [
            'key' => 'nose.mcq.septum',
            'type' => 'mcq',
            'question' => 'What divides the nasal cavity into left and right halves?',
            'difficulty' => 1,
            'explanation' => 'The nasal septum, made of the septal cartilage at the front and the vomer and another thin bone behind.',
            'options' => [
                ['value' => 'septum', 'label' => 'The nasal septum', 'correct' => true],
                ['value' => 'conchae', 'label' => 'The nasal conchae'],
                ['value' => 'palate', 'label' => 'The roof of the mouth'],
                ['value' => 'epiglottis', 'label' => 'The epiglottis'],
            ],
        ],
        [
            'key' => 'nose.mcq.cilia',
            'type' => 'mcq',
            'question' => 'What happens to dust and germs trapped in the mucus of the nose?',
            'difficulty' => 2,
            'explanation' => 'Cilia beat constantly, sweeping the mucus back to the throat, where it is swallowed and stomach acid destroys most germs.',
            'options' => [
                ['value' => 'lungs', 'label' => 'They are carried down into the lungs'],
                ['value' => 'blood', 'label' => 'They are absorbed into the blood'],
                ['value' => 'swept-swallowed', 'label' => 'Cilia sweep them to the throat, where they are swallowed', 'correct' => true],
                ['value' => 'stay', 'label' => 'They stay in the nose until you blow it'],
            ],
        ],
        [
            'key' => 'nose.mcq.why-nose-breathing',
            'type' => 'mcq',
            'question' => 'Why is breathing through the nose better for the lungs than breathing through the mouth?',
            'difficulty' => 1,
            'explanation' => 'The nose filters out particles and warms and moistens the air, which protects the delicate lining of the airways and lungs. The mouth does much less of this.',
            'options' => [
                ['value' => 'more-oxygen', 'label' => 'Air through the nose contains more oxygen'],
                ['value' => 'conditioned', 'label' => 'The nose filters, warms and moistens the air', 'correct' => true],
                ['value' => 'faster', 'label' => 'Air travels faster through the nose'],
                ['value' => 'no-germs', 'label' => 'The nose removes every single germ'],
            ],
        ],
        [
            'key' => 'nose.mcq.scenario-nosebleed',
            'type' => 'mcq',
            'question' => 'During a hot, dry afternoon, a classmate’s nose suddenly starts to bleed. What is the best first aid?',
            'difficulty' => 2,
            'explanation' => 'Sitting up, leaning forward and pinching the soft part of the nose presses on the bleeding vessels at the front of the septum. Tipping the head back or lying down lets blood run down the throat, where it can be swallowed or choked on.',
            'options' => [
                ['value' => 'tilt-back', 'label' => 'Tip their head back and look at the ceiling'],
                ['value' => 'lean-forward-pinch', 'label' => 'Sit them up, lean them forward and pinch the soft part of the nose for 10–15 minutes', 'correct' => true],
                ['value' => 'lie-flat', 'label' => 'Make them lie flat on the floor'],
                ['value' => 'blow', 'label' => 'Ask them to blow their nose hard to clear it'],
            ],
        ],
        [
            'key' => 'nose.mcq.scenario-spray',
            'type' => 'mcq',
            'question' => 'Tania has used a decongestant nasal spray every day for three weeks. Now her nose feels more blocked than before she started. What is the most likely explanation?',
            'difficulty' => 3,
            'explanation' => 'Decongestant sprays shrink the blood vessels in the lining. Used for more than a few days, the lining swells back even more each time the spray wears off, a rebound effect. A doctor can help her stop safely.',
            'options' => [
                ['value' => 'rebound', 'label' => 'Rebound swelling: the lining swells more each time the spray wears off', 'correct' => true],
                ['value' => 'broken', 'label' => 'She has broken her nasal bones'],
                ['value' => 'too-little', 'label' => 'She is not using enough of the spray'],
                ['value' => 'cold', 'label' => 'She has caught a new cold every week'],
            ],
        ],
        [
            'key' => 'nose.short.cilia',
            'type' => 'short_answer',
            'question' => 'Name the tiny hair-like structures in the lining of the nose that sweep mucus towards the throat.',
            'difficulty' => 2,
            'explanation' => 'Cilia. They beat about 10–15 times a second, moving the mucus layer steadily towards the throat.',
            'metadata' => [
                'rubric' => ['accepted' => ['cilia', 'cilium', 'ciliary']],
            ],
        ],
        [
            'key' => 'nose.short.sense',
            'type' => 'short_answer',
            'question' => 'Apart from breathing, which sense does the nose provide?',
            'difficulty' => 1,
            'explanation' => 'Smell (olfaction). Smell receptors in the roof of the nasal cavity detect odour molecules in the air.',
            'metadata' => [
                'rubric' => ['accepted' => ['smell', 'olfact', 'odour', 'odor']],
            ],
        ],
    ],

];

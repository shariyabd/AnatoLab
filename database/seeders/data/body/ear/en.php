<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Ear — English source (handover 19, contracts C2 and C4).
|
| Lane B2-NEURO-SENSE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones listed
| for this organ in public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Ear',
        'scientific_name' => 'Auris',
        'system' => 'sensory',
        'tagline' => 'Hearing and balance in one organ',
        'description' => 'Three regions in one organ. The outer ear gathers sound, the middle ear’s three tiny bones '
            .'amplify it, and the inner ear turns vibration into nerve signals in the cochlea while the semicircular '
            .'canals keep track of the position and movement of your head.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Sides of the head; the middle and inner ear lie deep inside the temporal bone'],
            ['icon' => 'ruler', 'label' => 'Smallest bone', 'value' => 'The stapes, about 3 mm long — the smallest bone in the body'],
            ['icon' => 'activity', 'label' => 'Hearing range', 'value' => 'About 20 to 20,000 vibrations per second (hertz) in young people'],
            ['icon' => 'layers', 'label' => 'Hair cells', 'value' => 'About 15,000 in each cochlea, never replaced once lost'],
            ['icon' => 'zap', 'label' => 'Amplification', 'value' => 'The middle ear boosts sound pressure about 20 times'],
            ['icon' => 'alert', 'label' => 'Safe loudness', 'value' => 'Sounds above 85 decibels damage hearing if heard for long'],
        ],
        'did_you_know' => 'Your inner ear reached its full adult size before you were born. The hair cells in your cochlea '
            .'are never replaced, so the ones you are hearing with today are the same ones you had as a newborn — which '
            .'is why protecting them matters so much.',
        'medical_importance' => 'Middle ear infection is one of the most common illnesses of childhood; left untreated it '
            .'can burst the eardrum, leave the ear discharging pus for years and cause lasting hearing loss. Noise is the '
            .'other big threat: the World Health Organization warns that over a billion young people risk hearing loss '
            .'from loud music through earphones and at venues. Hearing loss in a child delays speech and learning, so '
            .'early hearing checks matter, and problems of the inner ear are a common cause of dizziness (vertigo).',
    ],

    'structures' => [
        [
            'slug' => 'auricle',
            'name' => 'Auricle (pinna)',
            'taTerm' => 'Auricula',
            'node' => 'ear__auricle',
            'description' => 'The visible, outer part of the ear: a folded plate of elastic cartilage covered with skin, with a soft lobule at the bottom.',
            'function' => 'Collects sound waves and funnels them into the ear canal. Its folds change sounds slightly depending on direction, helping you tell whether a sound is in front, behind or above you.',
            'location' => 'On each side of the head, around the opening of the ear canal.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'ear-canal',
            'name' => 'External acoustic meatus (ear canal)',
            'taTerm' => 'Meatus acusticus externus',
            'node' => 'ear__ear-canal',
            'description' => 'A slightly S-shaped tube about 2.5 cm long. Its outer third has cartilage walls, its inner two-thirds bone, and its skin has glands that make earwax.',
            'function' => 'Carries sound to the eardrum and boosts the pitches of human speech. Earwax and hairs trap dust and germs, and the skin slowly moves wax outwards so the canal cleans itself.',
            'location' => 'From the opening in the auricle inwards to the eardrum.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'eardrum',
            'name' => 'Tympanic membrane (eardrum)',
            'taTerm' => 'Membrana tympanica',
            'node' => 'ear__eardrum',
            'description' => 'A thin, pearly-grey membrane about 1 cm across, shaped like a shallow cone.',
            'function' => 'Vibrates when sound waves hit it and passes those vibrations to the malleus. It also seals the middle ear off from the outside.',
            'location' => 'At the inner end of the ear canal, between the outer and the middle ear.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'malleus',
            'name' => 'Malleus (hammer)',
            'taTerm' => 'Malleus',
            'node' => 'ear__malleus',
            'description' => 'The first and largest of the three ear bones (ossicles), shaped like a small hammer.',
            'function' => 'Its handle is attached to the eardrum, so it picks up every vibration and passes it on to the incus.',
            'location' => 'In the middle ear, fixed to the inner surface of the eardrum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'incus',
            'name' => 'Incus (anvil)',
            'taTerm' => 'Incus',
            'node' => 'ear__incus',
            'description' => 'The middle ossicle, shaped like an anvil, joined to the malleus on one side and the stapes on the other.',
            'function' => 'Passes vibrations from the malleus to the stapes. Together the ossicles work as a lever that makes the push on the inner ear stronger.',
            'location' => 'In the middle ear, between the malleus and the stapes.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'stapes',
            'name' => 'Stapes (stirrup)',
            'taTerm' => 'Stapes',
            'node' => 'ear__stapes',
            'description' => 'The smallest bone in the human body, about 3 mm long and shaped like a stirrup.',
            'function' => 'Its footplate rocks in the oval window of the inner ear like a piston, turning vibrations into pressure waves in the fluid of the cochlea.',
            'location' => 'In the middle ear, with its footplate sitting in the oval window.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'semicircular-canals',
            'name' => 'Vestibule and semicircular canals',
            'taTerm' => 'Vestibulum et canales semicirculares',
            'node' => 'ear__semicircular-canals',
            'description' => 'Three fluid-filled loops set at right angles to one another, joined to a central chamber, the vestibule.',
            'function' => 'The organs of balance. The canals sense the head turning in any direction, and the vestibule senses gravity, tilting and speeding up or slowing down.',
            'location' => 'In the inner ear, deep in the temporal bone, behind the cochlea.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cochlea',
            'name' => 'Cochlea',
            'taTerm' => 'Cochlea',
            'node' => 'ear__cochlea',
            'description' => 'A snail-shaped tube coiled two and a half times and filled with fluid. Inside it lies the organ of Corti with its rows of hair cells.',
            'function' => 'Turns vibrations into nerve signals. Each place along it answers a different pitch: high sounds near its base, low sounds near its tip.',
            'location' => 'In the inner ear, in front of the vestibule, deep in the temporal bone.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'vestibulocochlear-nerve',
            'name' => 'Vestibulocochlear nerve (cranial nerve VIII)',
            'taTerm' => 'Nervus vestibulocochlearis',
            'node' => 'ear__vestibulocochlear-nerve',
            'description' => 'The eighth cranial nerve, made of two parts: the cochlear nerve for hearing and the vestibular nerve for balance.',
            'function' => 'Carries sound and balance signals from the inner ear to the brainstem.',
            'location' => 'Runs from the inner ear through a canal in the temporal bone to the brainstem, where the pons meets the medulla.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'auditory-tube',
            'name' => 'Auditory (Eustachian) tube',
            'taTerm' => 'Tuba auditiva',
            'node' => 'ear__auditory-tube',
            'description' => 'A narrow tube about 3.5 cm long, part bone and part cartilage, that connects the middle ear to the throat.',
            'function' => 'Opens briefly when you swallow or yawn to balance the air pressure on both sides of the eardrum, and drains mucus from the middle ear.',
            'location' => 'Runs forwards, downwards and inwards from the middle ear to the upper throat behind the nose (nasopharynx).',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'Sound is a wave of tiny pressure changes in the air. The auricle catches it and funnels it '
            .'down the ear canal to the eardrum, which vibrates in step. The malleus, incus and stapes pass the vibration '
            .'across the air-filled middle ear, acting as a lever that concentrates the force onto the small oval window, '
            .'so the stapes can push waves into the fluid of the cochlea. Inside the cochlea, a membrane lined with hair '
            .'cells ripples. High pitches move it near the base and low pitches near the tip. As the tiny hairs bend, the '
            .'cells release chemical signals into the cochlear nerve, and the brain’s hearing centre in the temporal lobe '
            .'turns the pattern into voices and music. Next door, fluid in the semicircular canals lags behind when you '
            .'turn your head, bending other hair cells that report your movement for balance.',
        'needs' => [
            ['icon' => 'clock', 'title' => 'Safe listening', 'detail' => 'Follow the 60/60 rule: earphones at no more than 60% volume for no more than 60 minutes at a time, then give your ears a rest.'],
            ['icon' => 'shield', 'title' => 'Leaving earwax alone', 'detail' => 'The ear canal cleans itself. Wax moves out on its own, so there is no need to dig inside.'],
            ['icon' => 'droplet', 'title' => 'Dry, clean ears', 'detail' => 'Dry the outer ear gently after bathing or swimming, and avoid swimming in dirty ponds, which can infect the canal.'],
            ['icon' => 'dna', 'title' => 'Vaccination', 'detail' => 'Vaccines against measles, rubella, mumps and meningitis protect against infections that can cause deafness.'],
            ['icon' => 'activity', 'title' => 'Hearing checks', 'detail' => 'Get your hearing tested if you need the volume higher than others or hear ringing that does not go away.'],
        ],
        'harms' => [
            ['icon' => 'zap', 'title' => 'Loud noise', 'detail' => 'Loud earphones, concerts, firecrackers and the constant roar of horns in traffic can kill hair cells for good.'],
            ['icon' => 'x-circle', 'title' => 'Poking objects into the ear', 'detail' => 'Cotton buds, hairpins and matchsticks push wax deeper, scratch the canal and can tear the eardrum.'],
            ['icon' => 'alert', 'title' => 'Ignoring ear infections', 'detail' => 'Pain, fever or pus from the ear need treatment; an untreated infection can burst the eardrum and damage hearing.'],
            ['icon' => 'flame', 'title' => 'Tobacco smoke', 'detail' => 'Children who breathe other people’s smoke get more middle ear infections, and smoking reduces blood flow to the inner ear.'],
            ['icon' => 'hourglass', 'title' => 'Medicines taken without advice', 'detail' => 'A few antibiotics and other drugs can harm the inner ear, so use medicines only as a doctor prescribes.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Through my vestibulocochlear nerve I send the brain patterns of sound, and its hearing centre in the temporal lobe turns them into words and music.'],
            ['partner' => 'Eyeball', 'organ' => 'eyeball', 'channel' => 'nerve', 'message' => 'When you turn your head, my semicircular canals signal the brainstem, which moves your eyes the opposite way so your view stays steady.'],
            ['partner' => 'Nose and throat', 'organ' => 'nose', 'channel' => 'mechanical', 'message' => 'When you swallow or yawn, my auditory tube opens into the throat behind the nose and lets air in or out — the “pop” you feel on a plane or in a lift.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The heart sends blood through one tiny artery to my inner ear, and my hair cells need that steady supply of oxygen to keep working.'],
            ['partner' => 'Larynx', 'organ' => 'larynx', 'channel' => 'nerve', 'message' => 'I hear your own voice as you speak, and the brain uses what I tell it to adjust how loud and how high the larynx makes it.'],
        ],
        'narration' => 'I am your ear, and I work day and night — even while you sleep, I am listening. My outer part '
            .'catches sound and sends it down a short tunnel to my eardrum. Behind it, three of the smallest bones in your '
            .'body pass the vibrations to my cochlea, a tiny snail-shaped spiral where fifteen thousand hair cells turn '
            .'them into signals your brain understands as a friend’s laugh or a favourite song. Deeper still, my '
            .'semicircular canals keep you balanced when you run or spin. My hair cells can never be replaced, so please '
            .'keep your earphones below sixty percent volume and never poke anything inside me.',
        'daily_numbers' => [
            ['label' => 'Safe time at 85 decibels (heavy traffic)', 'value' => 'Up to 8 hours a day'],
            ['label' => 'Safe time at 100 decibels (a loud concert)', 'value' => 'About 15 minutes a day'],
            ['label' => 'Times the auditory tube opens', 'value' => 'Every time you swallow — several hundred times a day'],
            ['label' => 'New hair cells made', 'value' => 'None — they must last a lifetime'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'otitis-media',
            'name' => 'Middle ear infection (otitis media)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => 'ear__auditory-tube',
            'summary' => 'An infection of the air-filled space behind the eardrum, usually after a cold. Pus builds up, the '
                .'eardrum turns red and bulges, and if pressure keeps rising it can burst.',
            'causes' => [
                'Germs from a cold or sore throat travelling up the auditory tube',
                'A short, level auditory tube in young children, which lets germs in easily',
                'Breathing other people’s tobacco smoke',
                'Bottle-feeding a baby while it lies flat',
            ],
            'signs' => [
                'Earache, often worse at night',
                'Fever, and in babies pulling at the ear and crying',
                'Muffled hearing',
                'Pus draining from the ear if the eardrum bursts',
            ],
            'prevention' => [
                'Keep children away from tobacco smoke',
                'Keep up to date with childhood vaccines',
                'Breastfeed babies and feed them sitting up',
                'See a doctor about earache with fever or any discharge from the ear',
            ],
        ],
        [
            'slug' => 'otitis-externa',
            'name' => 'Outer ear infection (swimmer’s ear)',
            'category' => 'lifestyle',
            'visual_preset' => 'swelling',
            'intensity' => 0.55,
            'target_structure' => 'ear__ear-canal',
            'summary' => 'An infection of the skin lining the ear canal. The canal swells, becomes painful and may leak fluid.',
            'causes' => [
                'Water trapped in the ear after swimming or bathing, especially in dirty water',
                'Scratching the canal with cotton buds, fingers or pins',
                'Skin conditions such as eczema',
            ],
            'signs' => [
                'Pain that gets worse when the ear is pulled or pressed',
                'Itching and a swollen, red ear canal',
                'Discharge and muffled hearing',
            ],
            'prevention' => [
                'Dry your outer ear gently after swimming, tilting your head to let water out',
                'Do not put cotton buds or other objects into the canal',
                'Avoid swimming in dirty water',
            ],
        ],
        [
            'slug' => 'noise-induced-hearing-loss',
            'name' => 'Noise-induced hearing loss',
            'category' => 'lifestyle',
            'visual_preset' => 'atrophy',
            'intensity' => 0.7,
            'target_structure' => 'ear__cochlea',
            'summary' => 'Permanent hearing loss caused by loud sound killing the hair cells of the cochlea. It happens '
                .'slowly and without pain, so many people notice it only when it is too late.',
            'causes' => [
                'Listening to loud music through earphones for long periods',
                'Loud concerts, clubs and firecrackers',
                'Working with loud machines without ear protection',
                'Constant heavy traffic noise and horns',
            ],
            'signs' => [
                'Ringing or buzzing in the ears (tinnitus) after loud sound',
                'Difficulty following conversation in a noisy place',
                'Needing the television or phone louder than others',
            ],
            'prevention' => [
                'Keep earphones at 60% volume or less and take breaks',
                'Use earplugs or ear muffs around loud machines and at loud events',
                'Move away from speakers, and give your ears quiet time after noise',
            ],
        ],
        [
            'slug' => 'otosclerosis',
            'name' => 'Otosclerosis',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.5,
            'target_structure' => 'ear__stapes',
            'summary' => 'Abnormal bone grows around the footplate of the stapes and fixes it in place, so it can no longer '
                .'pass vibrations into the cochlea. Hearing slowly fades, usually starting in young adulthood.',
            'causes' => [
                'Genes: it often runs in families',
                'Hormonal changes, such as pregnancy, can make it progress faster',
            ],
            'signs' => [
                'Hearing that slowly gets worse, often in both ears',
                'Hearing speech better in noisy places than in quiet ones',
                'Ringing in the ears',
            ],
            'prevention' => [
                'It cannot be prevented, but early hearing tests find it',
                'Hearing aids or a small operation to replace the stapes can restore hearing',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'ear-journey-of-a-sound',
            'title' => 'The Ear: The Journey of a Sound',
            'description' => 'Follow a sound from the air outside to a nerve signal in the brain, and meet the ear’s organs of balance on the way.',
            'objective' => 'Identify the parts of the outer, middle and inner ear and explain how each one helps you hear or balance.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Hearing is a relay race. Air, skin, bone, fluid and nerve each carry the sound for a short stretch before handing it on. By the end you will be able to name every runner.',
                        'outcomes' => [
                            'Find the parts of the outer ear, the middle ear and the inner ear.',
                            'Explain how the ossicles and the cochlea turn sound into nerve signals.',
                            'Describe how the semicircular canals help you keep your balance.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The outer and middle ear',
                    'payload' => [
                        'instruction' => 'Find the auricle and follow the ear canal inwards to the eardrum. Behind the eardrum, find the three ossicles — the malleus, the incus and the stapes — and the auditory tube that runs down to the throat.',
                        'structures' => ['auricle', 'ear-canal', 'eardrum', 'malleus', 'incus', 'stapes', 'auditory-tube'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The inner ear',
                    'payload' => [
                        'instruction' => 'Find the snail-shaped cochlea, the loops of the semicircular canals and the vestibulocochlear nerve that carries their signals to the brain.',
                        'structures' => ['cochlea', 'semicircular-canals', 'vestibulocochlear-nerve'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'From air to nerve',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Collecting sound',
                                'body' => 'The auricle funnels sound waves into the ear canal. At its end the eardrum vibrates in step with the sound — faster for high pitches, harder for loud ones.',
                            ],
                            [
                                'heading' => 'Amplifying it',
                                'body' => 'The malleus, incus and stapes form a lever. Because the eardrum is about 17 times larger than the oval window, the force collected over the eardrum is concentrated onto a tiny area, so the push on the inner ear fluid is about 20 times stronger.',
                            ],
                            [
                                'heading' => 'Turning it into signals',
                                'body' => 'Waves in the cochlear fluid ripple a membrane lined with hair cells. Each place along the cochlea responds to one pitch. When the hairs bend, the cells fire the cochlear nerve, and the brain hears the sound.',
                            ],
                            [
                                'heading' => 'Keeping balance',
                                'body' => 'The three semicircular canals lie at right angles, one for each direction of turning. When you spin, the fluid inside lags behind and bends hair cells. Spin and stop suddenly, and the fluid keeps moving — which is why you feel dizzy.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the sound',
                    'payload' => [
                        'instruction' => 'Select the parts in the order a sound passes through them, from the air outside to the nerve that carries it to the brain.',
                        'structures' => ['auricle', 'ear-canal', 'eardrum', 'malleus', 'incus', 'stapes', 'cochlea', 'vestibulocochlear-nerve'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which part of the ear turns vibrations into nerve signals for hearing?',
                        'reference' => 'ear-journey-of-a-sound.cochlea',
                    ],
                    'question' => [
                        'explanation' => 'The cochlea contains the hair cells that turn fluid waves into nerve signals. The eardrum and the ossicles only pass the vibrations on, and the semicircular canals are for balance.',
                        'options' => [
                            ['value' => 'eardrum', 'label' => 'The eardrum'],
                            ['value' => 'stapes', 'label' => 'The stapes'],
                            ['value' => 'cochlea', 'label' => 'The cochlea', 'correct' => true],
                            ['value' => 'semicircular-canals', 'label' => 'The semicircular canals'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'When a plane comes down to land, your ears often feel blocked and hurt until they suddenly “pop”. Explain what is happening to the eardrum and why swallowing or yawning helps.',
                        'placeholder' => 'Think about the air pressure on each side of the eardrum, and the tube that connects the middle ear to the throat.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'ear.spatial.stapes',
            'type' => 'spatial',
            'question' => 'Find the smallest bone in the human body, which pushes on the inner ear like a piston.',
            'answer' => 'stapes',
            'difficulty' => 2,
            'explanation' => 'The stapes is about 3 mm long. Its footplate sits in the oval window and pushes waves into the fluid of the cochlea.',
            'metadata' => ['hint' => 'It is the last of the three ear bones, closest to the inner ear.'],
        ],
        [
            'key' => 'ear.spatial.cochlea',
            'type' => 'spatial',
            'question' => 'Find the snail-shaped part of the inner ear where sound is turned into nerve signals.',
            'answer' => 'cochlea',
            'difficulty' => 1,
            'explanation' => 'The cochlea is a fluid-filled spiral lined with hair cells. High pitches are detected near its base and low pitches near its tip.',
        ],
        [
            'key' => 'ear.spatial.semicircular-canals',
            'type' => 'spatial',
            'question' => 'Find the three fluid-filled loops that sense the turning of your head.',
            'answer' => 'semicircular-canals',
            'difficulty' => 2,
            'explanation' => 'The semicircular canals are set at right angles to each other, so together they detect turning in any direction. With the vestibule they are the organs of balance.',
        ],
        [
            'key' => 'ear.spatial.auditory-tube',
            'type' => 'spatial',
            'question' => 'Find the tube that links the middle ear to the throat and balances the air pressure on the eardrum.',
            'answer' => 'auditory-tube',
            'difficulty' => 3,
            'explanation' => 'The auditory (Eustachian) tube opens when you swallow or yawn. In young children it is short and level, so germs from the throat reach the middle ear easily.',
            'metadata' => ['hint' => 'Follow it forwards and downwards from the middle ear.'],
        ],
        [
            'key' => 'ear.mcq.malleus',
            'type' => 'mcq',
            'question' => 'Which of the three ear bones is attached to the eardrum?',
            'difficulty' => 1,
            'explanation' => 'The handle of the malleus (hammer) is fixed to the eardrum. The vibration then passes to the incus and on to the stapes.',
            'options' => [
                ['value' => 'malleus', 'label' => 'Malleus (hammer)', 'correct' => true],
                ['value' => 'incus', 'label' => 'Incus (anvil)'],
                ['value' => 'stapes', 'label' => 'Stapes (stirrup)'],
                ['value' => 'hyoid', 'label' => 'Hyoid bone'],
            ],
        ],
        [
            'key' => 'ear.mcq.semicircular-function',
            'type' => 'mcq',
            'question' => 'What is the main job of the semicircular canals?',
            'difficulty' => 1,
            'explanation' => 'They sense rotation of the head and help you keep your balance. Hearing is the job of the cochlea.',
            'options' => [
                ['value' => 'hearing', 'label' => 'Detecting the pitch of sounds'],
                ['value' => 'balance', 'label' => 'Sensing head turning to keep balance', 'correct' => true],
                ['value' => 'pressure', 'label' => 'Balancing air pressure on the eardrum'],
                ['value' => 'wax', 'label' => 'Making earwax'],
            ],
        ],
        [
            'key' => 'ear.mcq.hair-cells',
            'type' => 'mcq',
            'question' => 'Which cells in the cochlea turn vibrations into nerve signals?',
            'difficulty' => 2,
            'explanation' => 'Hair cells have tiny bundles of stiff hairs on top. When waves in the fluid bend them, they release chemical messengers onto the cochlear nerve.',
            'options' => [
                ['value' => 'hair-cells', 'label' => 'Hair cells', 'correct' => true],
                ['value' => 'rods', 'label' => 'Rod cells'],
                ['value' => 'red-cells', 'label' => 'Red blood cells'],
                ['value' => 'taste-cells', 'label' => 'Taste receptor cells'],
            ],
        ],
        [
            'key' => 'ear.mcq.ear-popping',
            'type' => 'mcq',
            'question' => 'Why do your ears “pop” when you swallow during a plane’s descent?',
            'difficulty' => 2,
            'explanation' => 'Swallowing opens the auditory tube, letting air into the middle ear so the pressure on both sides of the eardrum becomes equal again.',
            'options' => [
                ['value' => 'wax', 'label' => 'Earwax moves out of the ear canal'],
                ['value' => 'tube', 'label' => 'The auditory tube opens and equalises the pressure on the eardrum', 'correct' => true],
                ['value' => 'stapes', 'label' => 'The stapes moves out of the oval window'],
                ['value' => 'cochlea', 'label' => 'Fluid drains out of the cochlea'],
            ],
        ],
        [
            'key' => 'ear.mcq.scenario-earphones',
            'type' => 'mcq',
            'question' => 'A student listens to loud music through earphones for several hours every day. After a year she hears ringing in her ears and struggles to follow her friends in a noisy canteen. What has most likely been damaged?',
            'difficulty' => 2,
            'explanation' => 'Long exposure to loud sound kills the hair cells of the cochlea. They are never replaced, so the loss is permanent — which is why safe listening matters.',
            'options' => [
                ['value' => 'eardrum-hole', 'label' => 'A hole in her eardrum'],
                ['value' => 'hair-cells', 'label' => 'Hair cells in her cochlea', 'correct' => true],
                ['value' => 'auricle', 'label' => 'The cartilage of her auricle'],
                ['value' => 'auditory-tube', 'label' => 'Her auditory tube'],
            ],
        ],
        [
            'key' => 'ear.mcq.scenario-child-infection',
            'type' => 'mcq',
            'question' => 'A three-year-old with a cold develops a fever and a painful ear. Why do young children get middle ear infections so easily?',
            'difficulty' => 3,
            'explanation' => 'In young children the auditory tube is shorter and lies more level, so germs from the nose and throat can travel up it to the middle ear. As the skull grows the tube becomes longer and steeper.',
            'options' => [
                ['value' => 'tube', 'label' => 'Their auditory tube is short and level, so germs from the throat reach the middle ear', 'correct' => true],
                ['value' => 'no-wax', 'label' => 'They make no earwax'],
                ['value' => 'thin-cochlea', 'label' => 'Their cochlea is too small'],
                ['value' => 'loud', 'label' => 'They hear louder sounds than adults'],
            ],
        ],
        [
            'key' => 'ear.short.smallest-bone',
            'type' => 'short_answer',
            'question' => 'Name the smallest bone in the human body.',
            'difficulty' => 1,
            'explanation' => 'The stapes (stirrup), one of the three ossicles of the middle ear, about 3 mm long.',
            'metadata' => [
                'rubric' => ['accepted' => ['stapes', 'stirrup']],
            ],
        ],
        [
            'key' => 'ear.short.cranial-nerve',
            'type' => 'short_answer',
            'question' => 'Name the cranial nerve that carries hearing and balance signals from the inner ear to the brain.',
            'difficulty' => 3,
            'explanation' => 'The vestibulocochlear nerve, cranial nerve VIII, with a cochlear part for hearing and a vestibular part for balance.',
            'metadata' => [
                'rubric' => ['accepted' => ['vestibulocochlear', 'vestibulo cochlear', 'auditory nerve', 'acoustic nerve', 'eighth', '8th', 'viii']],
            ],
        ],
    ],

];

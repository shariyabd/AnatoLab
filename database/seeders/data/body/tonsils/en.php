<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Tonsils — English source (handover 19, lane B5-LYMPH-IMMUNE).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones public/models/bp3d/manifest.json lists for
| models/bp3d/organs/tonsils.glb. The tongue and uvula are included as the
| landmarks students use to find the tonsils.
*/

return [

    'organ' => [
        'name' => 'Tonsils',
        'scientific_name' => 'Tonsillae',
        'system' => 'lymphatic',
        'tagline' => 'The guards at the gateway to the throat',
        'description' => 'A ring of lymphoid tissue around the back of the nose and mouth, where the airway and '
            .'the food passage meet. The tonsils sample what you breathe in and swallow, and train immune cells '
            .'to recognise germs before they can go deeper into the body.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'A ring around the entrance to the throat (the pharynx)'],
            ['icon' => 'layers', 'label' => 'How many', 'value' => 'Six in the ring: one pharyngeal, two tubal, two palatine and one lingual'],
            ['icon' => 'ruler', 'label' => 'Palatine tonsil size', 'value' => 'About 2–2.5 cm long, roughly the size of an almond'],
            ['icon' => 'hourglass', 'label' => 'Largest', 'value' => 'In childhood, between about 3 and 7 years old'],
            ['icon' => 'shield', 'label' => 'Main job', 'value' => 'Catching and sampling germs from air and food'],
            ['icon' => 'droplet', 'label' => 'Defence they make', 'value' => 'Antibodies, especially IgA, which coats the lining of the throat'],
        ],
        'did_you_know' => 'The palatine tonsils are covered in 10–20 deep pits called crypts. They greatly increase '
            .'the surface that meets germs, but food and dead cells can also collect in them and harden into small, '
            .'smelly tonsil stones.',
        'medical_importance' => 'Sore throats are among the most common reasons children see a doctor. Most are '
            .'caused by viruses, but when the bacterium Streptococcus pyogenes infects the tonsils and is not '
            .'treated, it can trigger rheumatic fever, which damages the heart valves — still an important cause of '
            .'heart disease in South Asia. Enlarged adenoids can block the nose and the ear tubes, leading to '
            .'snoring and repeated ear infections.',
    ],

    'structures' => [
        [
            'slug' => 'pharyngeal-tonsil',
            'name' => 'Pharyngeal tonsil (adenoid)',
            'taTerm' => 'Tonsilla pharyngea',
            'node' => 'tonsils__pharyngeal-tonsil',
            'description' => 'A single pad of lymphoid tissue on the roof and back wall of the nasopharynx, usually called the adenoid.',
            'function' => 'Samples germs in the air breathed in through the nose. It is largest in young children '
                .'and usually shrinks by the teenage years.',
            'location' => 'High at the back of the throat, behind the nose, above the soft palate; it cannot be seen through the open mouth.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-tubal-tonsil',
            'name' => 'Right tubal tonsil',
            'taTerm' => 'Tonsilla tubaria dextra',
            'node' => 'tonsils__right-tubal-tonsil',
            'description' => 'A small patch of lymphoid tissue around the opening of the right auditory (Eustachian) tube.',
            'function' => 'Guards the tube that connects the throat to the right middle ear, where germs could travel up to the ear.',
            'location' => 'Side wall of the nasopharynx on the right, around the opening of the auditory tube.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-tubal-tonsil',
            'name' => 'Left tubal tonsil',
            'taTerm' => 'Tonsilla tubaria sinistra',
            'node' => 'tonsils__left-tubal-tonsil',
            'description' => 'A small patch of lymphoid tissue around the opening of the left auditory (Eustachian) tube.',
            'function' => 'Guards the tube that connects the throat to the left middle ear.',
            'location' => 'Side wall of the nasopharynx on the left, around the opening of the auditory tube.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-palatine-tonsil',
            'name' => 'Right palatine tonsil',
            'taTerm' => 'Tonsilla palatina dextra',
            'node' => 'tonsils__right-palatine-tonsil',
            'description' => 'An almond-shaped mass of lymphoid tissue with deep crypts — what most people simply call “the tonsil”.',
            'function' => 'Samples food and air as they pass, and makes antibodies against germs it catches in its crypts.',
            'location' => 'Right side of the back of the mouth, in a hollow between two folds of the soft palate (the palatoglossal and palatopharyngeal arches).',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-palatine-tonsil',
            'name' => 'Left palatine tonsil',
            'taTerm' => 'Tonsilla palatina sinistra',
            'node' => 'tonsils__left-palatine-tonsil',
            'description' => 'The almond-shaped tonsil on the left side of the throat, a mirror image of the right one.',
            'function' => 'Samples food and air and makes antibodies; it swells and reddens when fighting an infection.',
            'location' => 'Left side of the back of the mouth, between the palatoglossal and palatopharyngeal arches.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'lingual-tonsil',
            'name' => 'Lingual tonsil',
            'taTerm' => 'Tonsilla lingualis',
            'node' => 'tonsils__lingual-tonsil',
            'description' => 'Bumpy lymphoid tissue spread over the back third of the tongue.',
            'function' => 'Samples everything that is swallowed, completing the bottom of the ring of tonsils.',
            'location' => 'Root of the tongue, behind the V-shaped line of large taste buds, facing the throat.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'tongue',
            'name' => 'Tongue',
            'taTerm' => 'Lingua',
            'node' => 'tonsils__tongue',
            'description' => 'The muscular organ on the floor of the mouth, used for tasting, chewing, swallowing and speaking.',
            'function' => 'Pushes each mouthful backwards past the palatine and lingual tonsils when you swallow, '
                .'and its root carries the lingual tonsil.',
            'location' => 'Floor of the mouth, its root curving down into the front of the throat.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'uvula',
            'name' => 'Uvula',
            'taTerm' => 'Uvula palatina',
            'node' => 'tonsils__uvula',
            'description' => 'The small, fleshy flap that hangs down from the middle of the soft palate.',
            'function' => 'Helps the soft palate seal off the nose when you swallow. It is the landmark between the '
                .'two palatine tonsils, and it is pushed to one side when a tonsil abscess forms.',
            'location' => 'Middle of the back of the mouth, hanging from the free edge of the soft palate.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'Every breath and every mouthful must pass through the throat, so the body places a ring '
            .'of guards there, called Waldeyer’s ring. The adenoid sits high behind the nose, the tubal tonsils '
            .'guard the tubes to the ears, the palatine tonsils sit on either side of the back of the mouth, and '
            .'the lingual tonsil covers the back of the tongue. The surface of each tonsil is folded into deep '
            .'pits, or crypts, which trap germs from air and food. Special cells in the lining pass samples of '
            .'those germs to the B cells and T cells packed inside. When the lymphocytes recognise a germ, they '
            .'multiply and make antibodies, especially IgA, which coats the lining of the nose and throat. Some '
            .'of these trained cells then travel on to other parts of the body. The tonsils are busiest in early '
            .'childhood, when almost every germ is new, and they gradually shrink during the teenage years.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Plenty of water', 'detail' => 'A moist throat keeps its mucus flowing, washing germs past the tonsils instead of letting them settle.'],
            ['icon' => 'check-circle', 'title' => 'Good oral hygiene', 'detail' => 'Brushing twice a day, cleaning the tongue and rinsing after meals stop food from collecting in the tonsil crypts.'],
            ['icon' => 'shield-check', 'title' => 'Childhood vaccines', 'detail' => 'The routine vaccine against diphtheria protects the tonsils from a dangerous infection that coats them with a thick grey membrane.'],
            ['icon' => 'lungs', 'title' => 'Breathing through the nose', 'detail' => 'The nose warms, moistens and filters air before it reaches the tonsils.'],
            ['icon' => 'moon', 'title' => 'Rest, sleep and a balanced diet', 'detail' => 'Fruit and vegetables rich in vitamins A and C, and enough sleep, help the tonsils’ immune cells work well.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Tobacco smoke', 'detail' => 'Smoking, and breathing other people’s smoke, irritates the tonsils, makes throat infections more frequent and raises the risk of throat cancer.'],
            ['icon' => 'alert', 'title' => 'Polluted, dusty air', 'detail' => 'Dust and smoke from traffic and brick kilns irritate the throat lining and keep the tonsils inflamed.'],
            ['icon' => 'users', 'title' => 'Sharing cups and not washing hands', 'detail' => 'Strep throat and viral sore throats spread through droplets, shared cups and unwashed hands.'],
            ['icon' => 'x-circle', 'title' => 'Stopping antibiotics too early', 'detail' => 'An untreated or half-treated strep throat can lead to rheumatic fever, which damages the heart valves.'],
            ['icon' => 'dna', 'title' => 'HPV infection', 'detail' => 'Some types of human papillomavirus can cause cancer of the tonsils years later; the HPV vaccine protects against them.'],
        ],
        'communication' => [
            ['partner' => 'Lymph nodes in the neck', 'organ' => 'lymphatic-system', 'channel' => 'lymph', 'message' => 'While the tonsils fight an infection, lymph from them drains to the node just below the angle of the jaw, which swells and becomes tender.'],
            ['partner' => 'Ear', 'organ' => 'ear', 'channel' => 'mechanical', 'message' => 'When the adenoid and tubal tonsils swell, they can block the auditory tubes, so fluid builds up in the middle ear and hearing becomes muffled.'],
            ['partner' => 'Tongue', 'organ' => 'tongue', 'channel' => 'mechanical', 'message' => 'Each time you swallow, the tongue presses food back past the palatine and lingual tonsils, giving them a sample to check.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The glossopharyngeal nerve carries pain from inflamed tonsils to the brain, which may also feel it in the ear because the same nerve supplies part of the ear.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'If a strep infection of the tonsils is not treated, antibodies made against the germ can travel in the blood and attack the heart valves by mistake.'],
        ],
        'narration' => 'We are your tonsils, a ring of guards standing where your airway and food passage meet. '
            .'One of us, the adenoid, hides high behind your nose. Two of us you can see in the mirror, on either '
            .'side of the back of your mouth, and another sits on the back of your tongue. Every breath and every '
            .'mouthful passes us, and our deep pits catch germs so our immune cells can study them and make '
            .'antibodies. When we are fighting hard, we swell up and your throat feels sore. We were busiest when '
            .'you were little, and now we are slowly getting smaller. Help us out: drink plenty of water, keep '
            .'your mouth clean, and never share cups when someone has a sore throat.',
        'daily_numbers' => [
            ['label' => 'Breaths that pass the ring', 'value' => 'About 20,000 a day'],
            ['label' => 'Swallows sampled', 'value' => 'About 600 a day'],
            ['label' => 'Crypts in each palatine tonsil', 'value' => 'About 10–20'],
            ['label' => 'Age when the adenoid is largest', 'value' => 'About 3–7 years'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'tonsillitis',
            'name' => 'Tonsillitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.65,
            'target_structure' => 'tonsils__right-palatine-tonsil',
            'summary' => 'Infection and inflammation of the palatine tonsils, which become red, swollen and sometimes '
                .'coated with white or yellow spots. Most cases are caused by viruses; some by the bacterium '
                .'Streptococcus pyogenes (strep throat).',
            'causes' => [
                'Common cold and other viruses',
                'Streptococcus pyogenes bacteria (strep throat)',
                'Spread by droplets, shared cups and unwashed hands',
            ],
            'signs' => [
                'Sore throat and pain when swallowing',
                'Fever',
                'Red, swollen tonsils, sometimes with white spots',
                'Tender, swollen lymph nodes under the jaw',
            ],
            'prevention' => [
                'Wash your hands often and do not share cups or spoons',
                'Cover coughs and sneezes',
                'If a doctor prescribes antibiotics for strep throat, finish the whole course',
                'See a doctor if a sore throat with fever lasts more than a few days',
            ],
        ],
        [
            'slug' => 'enlarged-adenoids',
            'name' => 'Enlarged adenoids',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.6,
            'target_structure' => 'tonsils__pharyngeal-tonsil',
            'summary' => 'The adenoid grows large enough to block the back of the nose and the openings of the ear '
                .'tubes. It is common in young children and usually shrinks by the teenage years.',
            'causes' => [
                'Repeated colds and throat infections',
                'Allergies',
                'Normal growth of the adenoid in early childhood',
            ],
            'signs' => [
                'Breathing through the mouth and a blocked nose',
                'Loud snoring or pauses in breathing during sleep',
                'Repeated ear infections or muffled hearing',
            ],
            'prevention' => [
                'Treat allergies and infections early',
                'Keep children away from tobacco smoke',
                'See a doctor if a child snores loudly every night or often has ear infections',
            ],
        ],
        [
            'slug' => 'peritonsillar-abscess',
            'name' => 'Peritonsillar abscess (quinsy)',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.7,
            'target_structure' => 'tonsils__left-palatine-tonsil',
            'summary' => 'A pocket of pus that forms beside one palatine tonsil, usually after tonsillitis. The swelling '
                .'pushes the tonsil and the uvula towards the other side and needs urgent treatment.',
            'causes' => [
                'Bacterial tonsillitis that spreads into the tissue around the tonsil',
                'Tonsillitis that is not treated or not fully treated',
                'Smoking increases the risk',
            ],
            'signs' => [
                'Severe sore throat on one side',
                'Difficulty opening the mouth and swallowing, with drooling',
                'A muffled, “hot potato” voice',
                'The uvula pushed away from the swollen side',
            ],
            'prevention' => [
                'Get a sore throat with high fever checked by a doctor',
                'Finish any antibiotic course you are prescribed',
                'Go to hospital at once if you cannot swallow or open your mouth',
            ],
        ],
        [
            'slug' => 'tonsil-stones',
            'name' => 'Tonsil stones (tonsilloliths)',
            'category' => 'lifestyle',
            'visual_preset' => 'stones',
            'intensity' => 0.45,
            'target_structure' => 'tonsils__right-palatine-tonsil',
            'summary' => 'Small, whitish lumps that form when food, mucus, dead cells and bacteria collect in the tonsil '
                .'crypts and harden with calcium. They are harmless but can cause bad breath.',
            'causes' => [
                'Deep crypts in the palatine tonsils',
                'Poor oral hygiene',
                'Repeated tonsillitis, which makes the crypts deeper',
            ],
            'signs' => [
                'Bad breath that brushing does not fix',
                'White or yellow specks on the tonsils',
                'A feeling of something stuck in the throat',
            ],
            'prevention' => [
                'Brush your teeth and clean your tongue twice a day',
                'Rinse or gargle with water after meals',
                'Drink plenty of water',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'tonsils-ring-of-guards',
            'title' => 'The Tonsils: A Ring of Guards',
            'description' => 'Find every tonsil in Waldeyer’s ring and see how they catch germs from the air you breathe and the food you swallow.',
            'objective' => 'Identify the tonsils of Waldeyer’s ring and explain how they defend the throat.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'You have more than two tonsils. Together, six of them form a ring around the throat, guarding the point where air and food enter the body.',
                        'outcomes' => [
                            'Find the pharyngeal, tubal, palatine and lingual tonsils.',
                            'Explain how crypts help the tonsils catch germs.',
                            'Describe what happens to the tonsils and nearby lymph nodes during a throat infection.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The tonsils you can see',
                    'payload' => [
                        'instruction' => 'Find the uvula hanging in the middle of the back of the mouth. Then find the right and left palatine tonsils on either side of it, and the tongue below.',
                        'structures' => ['uvula', 'right-palatine-tonsil', 'left-palatine-tonsil', 'tongue'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The hidden tonsils',
                    'payload' => [
                        'instruction' => 'Rotate the model to look from behind. Find the pharyngeal tonsil (adenoid) high behind the nose, the two tubal tonsils beside it, and the lingual tonsil on the back of the tongue.',
                        'structures' => ['pharyngeal-tonsil', 'right-tubal-tonsil', 'left-tubal-tonsil', 'lingual-tonsil'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How the ring works',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'A ring at the crossroads',
                                'body' => 'The throat is where the airway and the food passage cross. Waldeyer’s ring places lymphoid tissue all the way around it, so nothing can enter without passing a tonsil.',
                            ],
                            [
                                'heading' => 'Crypts catch germs',
                                'body' => 'The palatine tonsils are folded into 10–20 deep crypts. These pits trap germs from air and food, and cells in their lining hand samples to the lymphocytes packed inside.',
                            ],
                            [
                                'heading' => 'Antibodies on guard',
                                'body' => 'B cells that recognise a germ multiply and make antibodies, especially IgA, which coats the lining of the nose and throat and stops germs from sticking.',
                            ],
                            [
                                'heading' => 'When the guards are overwhelmed',
                                'body' => 'In tonsillitis the tonsils become red and swollen, and lymph from them makes the nodes under the jaw swell. An enlarged adenoid can block the nose and the tubes to the ears.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Go round the ring',
                    'payload' => [
                        'instruction' => 'Select the tonsils from top to bottom: the one behind the nose, then the one beside the right ear tube, then the right palatine tonsil, and finally the one on the tongue.',
                        'structures' => ['pharyngeal-tonsil', 'right-tubal-tonsil', 'right-palatine-tonsil', 'lingual-tonsil'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which tonsil is commonly called the adenoid?',
                        'reference' => 'tonsils-ring-of-guards.adenoid',
                    ],
                    'question' => [
                        'explanation' => 'The adenoid is the pharyngeal tonsil, high on the back wall of the nasopharynx behind the nose. It cannot be seen through the open mouth.',
                        'options' => [
                            ['value' => 'palatine', 'label' => 'The palatine tonsil'],
                            ['value' => 'lingual', 'label' => 'The lingual tonsil'],
                            ['value' => 'pharyngeal', 'label' => 'The pharyngeal tonsil', 'correct' => true],
                            ['value' => 'tubal', 'label' => 'The tubal tonsil'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A 5-year-old keeps getting ear infections and always breathes through his mouth. Using what you know about where the adenoid and tubal tonsils sit, explain how the two problems could be linked.',
                        'placeholder' => 'What would a swollen adenoid block, besides the nose?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'tonsils.spatial.left-palatine',
            'type' => 'spatial',
            'question' => 'Find the almond-shaped tonsil on the left side of the back of the mouth.',
            'answer' => 'left-palatine-tonsil',
            'difficulty' => 1,
            'explanation' => 'The left palatine tonsil sits in a hollow between the palatoglossal and palatopharyngeal arches. It is one of the two tonsils you can see in a mirror.',
            'metadata' => ['hint' => 'Look beside the uvula.'],
        ],
        [
            'key' => 'tonsils.spatial.adenoid',
            'type' => 'spatial',
            'question' => 'Find the adenoid, the tonsil high at the back of the throat behind the nose.',
            'answer' => 'pharyngeal-tonsil',
            'difficulty' => 2,
            'explanation' => 'The adenoid is the pharyngeal tonsil, on the roof and back wall of the nasopharynx. When it is enlarged, it blocks breathing through the nose.',
        ],
        [
            'key' => 'tonsils.spatial.lingual',
            'type' => 'spatial',
            'question' => 'Find the tonsil that covers the back third of the tongue.',
            'answer' => 'lingual-tonsil',
            'difficulty' => 2,
            'explanation' => 'The lingual tonsil lies on the root of the tongue and forms the bottom of Waldeyer’s ring.',
        ],
        [
            'key' => 'tonsils.spatial.right-tubal',
            'type' => 'spatial',
            'question' => 'Find the tonsil that guards the opening of the right auditory (Eustachian) tube.',
            'answer' => 'right-tubal-tonsil',
            'difficulty' => 3,
            'explanation' => 'The right tubal tonsil surrounds the throat opening of the right auditory tube, which leads to the middle ear.',
            'metadata' => ['hint' => 'It is on the right side wall, level with the adenoid.'],
        ],
        [
            'key' => 'tonsils.mcq.ring',
            'type' => 'mcq',
            'question' => 'What is the ring of tonsils around the throat called?',
            'difficulty' => 2,
            'explanation' => 'Waldeyer’s ring: the pharyngeal, tubal, palatine and lingual tonsils together.',
            'options' => [
                ['value' => 'circle-of-willis', 'label' => 'Circle of Willis'],
                ['value' => 'waldeyer', 'label' => 'Waldeyer’s ring', 'correct' => true],
                ['value' => 'islets', 'label' => 'Islets of Langerhans'],
                ['value' => 'cisterna', 'label' => 'Cisterna chyli'],
            ],
        ],
        [
            'key' => 'tonsils.mcq.crypts',
            'type' => 'mcq',
            'question' => 'What are the deep pits on the surface of the palatine tonsils called?',
            'difficulty' => 2,
            'explanation' => 'Crypts. They increase the surface that meets germs, but debris can collect in them and form tonsil stones.',
            'options' => [
                ['value' => 'villi', 'label' => 'Villi'],
                ['value' => 'alveoli', 'label' => 'Alveoli'],
                ['value' => 'crypts', 'label' => 'Crypts', 'correct' => true],
                ['value' => 'rugae', 'label' => 'Rugae'],
            ],
        ],
        [
            'key' => 'tonsils.mcq.strep',
            'type' => 'mcq',
            'question' => 'An untreated strep throat can lead to rheumatic fever. Which organ does rheumatic fever damage most seriously?',
            'difficulty' => 2,
            'explanation' => 'The heart. Antibodies made against Streptococcus pyogenes can attack the heart valves by mistake, scarring them for life.',
            'options' => [
                ['value' => 'heart', 'label' => 'The heart', 'correct' => true],
                ['value' => 'liver', 'label' => 'The liver'],
                ['value' => 'stomach', 'label' => 'The stomach'],
                ['value' => 'skin', 'label' => 'The skin'],
            ],
        ],
        [
            'key' => 'tonsils.mcq.antibody',
            'type' => 'mcq',
            'question' => 'Which type of antibody do the tonsils make most, to coat the lining of the nose and throat?',
            'difficulty' => 3,
            'explanation' => 'IgA. It is released onto mucous linings, where it stops germs from sticking to the cells.',
            'options' => [
                ['value' => 'iga', 'label' => 'IgA', 'correct' => true],
                ['value' => 'ige', 'label' => 'IgE'],
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'haemoglobin', 'label' => 'Haemoglobin'],
            ],
        ],
        [
            'key' => 'tonsils.mcq.scenario-adenoids',
            'type' => 'mcq',
            'question' => 'A 6-year-old snores loudly every night, always breathes through her mouth and has had four ear infections this year. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'Enlarged adenoids. A large adenoid blocks the back of the nose, forcing mouth breathing and snoring, and it can block the auditory tubes, so fluid collects in the middle ear and becomes infected.',
            'options' => [
                ['value' => 'adenoids', 'label' => 'Enlarged adenoids', 'correct' => true],
                ['value' => 'tonsil-stones', 'label' => 'Tonsil stones'],
                ['value' => 'broken-nose', 'label' => 'A broken nose'],
                ['value' => 'tooth-decay', 'label' => 'Tooth decay'],
            ],
        ],
        [
            'key' => 'tonsils.mcq.scenario-quinsy',
            'type' => 'mcq',
            'question' => 'A 17-year-old with tonsillitis now has severe pain on one side of the throat, can hardly open his mouth, and his uvula is pushed to the opposite side. What should happen next?',
            'difficulty' => 3,
            'explanation' => 'These are signs of a peritonsillar abscess (quinsy), a collection of pus beside the tonsil. It needs urgent hospital treatment to drain the pus and give antibiotics, because the swelling can threaten swallowing and breathing.',
            'options' => [
                ['value' => 'wait', 'label' => 'Wait a week, as it will settle by itself'],
                ['value' => 'urgent-care', 'label' => 'Go to hospital urgently for a possible abscess', 'correct' => true],
                ['value' => 'cold-drinks', 'label' => 'Drink only cold drinks for a few days'],
                ['value' => 'gargle-only', 'label' => 'Gargle with salt water and go back to school'],
            ],
        ],
        [
            'key' => 'tonsils.short.tonsillitis',
            'type' => 'short_answer',
            'question' => 'What is the medical name for infection and inflammation of the tonsils?',
            'difficulty' => 1,
            'explanation' => 'Tonsillitis.',
            'metadata' => [
                'rubric' => ['accepted' => ['tonsillitis', 'tonsilitis']],
            ],
        ],
        [
            'key' => 'tonsils.short.lingual',
            'type' => 'short_answer',
            'question' => 'Which tonsil lies on the back of the tongue?',
            'difficulty' => 2,
            'explanation' => 'The lingual tonsil, on the root of the tongue.',
            'metadata' => [
                'rubric' => ['accepted' => ['lingual']],
            ],
        ],
    ],

];

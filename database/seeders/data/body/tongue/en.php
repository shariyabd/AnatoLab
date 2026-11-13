<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Tongue — English source (handover 19, contracts C2 and C4).
|
| Lane B2-NEURO-SENSE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones listed
| for this organ in public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Tongue',
        'scientific_name' => 'Lingua',
        'system' => 'sensory',
        'tagline' => 'Taste, speech and swallowing in one muscle',
        'description' => 'A muscular organ on the floor of the mouth, covered with moist lining full of tiny bumps called '
            .'papillae, many of which hold taste buds. It tastes food, moves it between the teeth, pushes it back to be '
            .'swallowed, and shapes the sounds of speech.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Floor of the mouth, anchored to the lower jaw and the hyoid bone'],
            ['icon' => 'layers', 'label' => 'Muscles', 'value' => '8 on each side: 4 inside the tongue that change its shape and 4 outside it that move it'],
            ['icon' => 'activity', 'label' => 'Taste buds', 'value' => 'Roughly 2,000–8,000, mostly in the papillae'],
            ['icon' => 'heart', 'label' => 'Basic tastes', 'value' => 'Five: sweet, sour, salty, bitter and umami (savoury)'],
            ['icon' => 'clock', 'label' => 'Taste cell lifespan', 'value' => 'About 10 days before being replaced'],
            ['icon' => 'zap', 'label' => 'Nerves', 'value' => 'The hypoglossal nerve moves it; the facial and glossopharyngeal nerves carry taste'],
        ],
        'did_you_know' => 'The famous “tongue map”, with sweet only at the tip and bitter only at the back, is a myth. Every '
            .'part of the tongue that has taste buds can detect all five basic tastes. Most of what you call flavour '
            .'actually comes from smell, which is why food tastes dull when your nose is blocked.',
        'medical_importance' => 'A doctor often asks to see your tongue, because it can signal illness elsewhere: a pale, smooth, '
            .'sore tongue may mean iron or vitamin B12 deficiency, a dry tongue suggests dehydration, and white patches '
            .'that wipe off can be thrush. Mouth cancer, which often starts on the side of the tongue, is one of the most '
            .'common cancers in Bangladesh, and chewing betel quid with zarda or tobacco leaf is its main cause. Any '
            .'mouth sore or patch that has not healed in three weeks needs to be checked.',
    ],

    'structures' => [
        [
            'slug' => 'apex',
            'name' => 'Tip (apex) of the tongue',
            'taTerm' => 'Apex linguae',
            'node' => 'tongue__apex',
            'description' => 'The pointed front end of the tongue, its most mobile and touch-sensitive part.',
            'function' => 'Touches the teeth and the roof of the mouth to make sounds such as t, d, n and l, explores food '
                .'and feels for bones or grit, and tastes what first enters the mouth.',
            'location' => 'At the front of the tongue, resting behind the lower front teeth.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'body',
            'name' => 'Body of the tongue (oral part)',
            'taTerm' => 'Corpus linguae',
            'node' => 'tongue__body',
            'description' => 'The front two-thirds of the tongue, whose upper surface is covered with papillae. A V-shaped row '
                .'of large vallate papillae marks its back edge.',
            'function' => 'Moves food between the teeth, mixes it with saliva into a soft ball (bolus), carries most of the '
                .'taste buds and changes shape to form vowels.',
            'location' => 'Inside the mouth cavity, from the tip back to the V-shaped groove in front of the root.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'root',
            'name' => 'Root of the tongue (pharyngeal part)',
            'taTerm' => 'Radix linguae',
            'node' => 'tongue__root',
            'description' => 'The back third of the tongue, which faces the throat. Its bumpy surface is the lingual tonsil, not taste papillae.',
            'function' => 'Pushes each bolus down into the throat when you swallow, helps defend against germs through the '
                .'lingual tonsil, and triggers the gag reflex if something touches it unexpectedly.',
            'location' => 'Behind the V-shaped groove, in front of the epiglottis, attached below to the hyoid bone and the lower jaw.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'genioglossus',
            'name' => 'Genioglossus muscles',
            'taTerm' => 'Musculus genioglossus',
            'node' => 'tongue__genioglossus',
            'description' => 'A pair of fan-shaped muscles that make up most of the bulk of the tongue.',
            'function' => 'Sticks the tongue out and presses its middle down. During sleep they also keep the tongue from '
                .'falling back and blocking the airway.',
            'location' => 'From the inside of the chin at the front of the lower jaw, fanning backwards into the tongue on each side of the midline.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'hyoglossus',
            'name' => 'Hyoglossus muscles',
            'taTerm' => 'Musculus hyoglossus',
            'node' => 'tongue__hyoglossus',
            'description' => 'A pair of thin, four-sided muscles on the sides of the tongue.',
            'function' => 'Pull the sides of the tongue down and draw it backwards, for example when you shape food or swallow.',
            'location' => 'From the hyoid bone upwards into the sides of the tongue.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'hyoid-bone',
            'name' => 'Hyoid bone',
            'taTerm' => 'Os hyoideum',
            'node' => 'tongue__hyoid-bone',
            'description' => 'A small U-shaped bone in the upper neck. It is the only bone in the body that does not form a joint with any other bone; muscles and ligaments hold it in place.',
            'function' => 'Anchors the tongue and the muscles of the floor of the mouth and throat. It moves up and forwards each time you swallow.',
            'location' => 'At the front of the neck, below the lower jaw and above the larynx.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The tongue is almost pure muscle. The muscles inside it change its shape, curling, flattening or '
            .'narrowing it, while the muscles that anchor it to the chin, the hyoid bone and the skull move it forwards, '
            .'backwards, up and down. Its upper surface is covered with papillae, and in many of them sit taste buds, each '
            .'a cluster of about 50 to 100 receptor cells. Food chemicals dissolve in saliva, enter a pore in the bud and '
            .'switch the cells on. The facial nerve carries taste from the front two-thirds and the glossopharyngeal nerve '
            .'from the back third, to the brainstem and then to the taste area of the brain, which blends it with smell into '
            .'flavour. While you chew, the tongue keeps food between the teeth, mixes it with saliva into a bolus and presses '
            .'it up against the palate and back into the throat. When you speak, it shapes the air from the larynx into '
            .'clear sounds.',
        'needs' => [
            ['icon' => 'shield', 'title' => 'A clean mouth', 'detail' => 'Brush your teeth twice a day and gently brush or scrape your tongue to remove germs and food.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Taste chemicals must dissolve in saliva; water keeps saliva flowing and the tongue moist.'],
            ['icon' => 'heart', 'title' => 'Iron and B vitamins', 'detail' => 'Green leafy vegetables, lentils, fish, eggs and meat keep the lining of the tongue smooth and healthy.'],
            ['icon' => 'hourglass', 'title' => 'Letting hot food cool', 'detail' => 'Wait for hot tea and food to cool a little; burns kill taste cells and make the tongue sore.'],
            ['icon' => 'activity', 'title' => 'Regular dental check-ups', 'detail' => 'A dentist also looks at your tongue and can spot patches or sores early.'],
        ],
        'harms' => [
            ['icon' => 'x-circle', 'title' => 'Betel quid with zarda or tobacco', 'detail' => 'Chewing paan with zarda, sadapata or gul, and areca nut, is the leading cause of mouth cancer in Bangladesh.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking dulls taste, stains and dries the tongue, and causes white patches that can turn into cancer.'],
            ['icon' => 'alert', 'title' => 'Alcohol', 'detail' => 'Alcohol irritates the lining, and together with tobacco it multiplies the risk of mouth cancer.'],
            ['icon' => 'weight', 'title' => 'Sharp teeth and badly fitting dentures', 'detail' => 'Constant rubbing on the same spot causes ulcers that may not heal.'],
            ['icon' => 'dna', 'title' => 'Poor mouth hygiene', 'detail' => 'Plaque and germs coat the tongue, cause bad breath and let fungal infections such as thrush take hold.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'I send taste signals through the facial and glossopharyngeal nerves to the brain, and it answers through the hypoglossal nerve, telling my muscles how to move.'],
            ['partner' => 'Salivary glands', 'organ' => 'salivary-glands', 'channel' => 'nerve', 'message' => 'When my taste buds sense food, a reflex through the brainstem tells the salivary glands to pour out saliva — even the thought of a sour lemon is enough.'],
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'nerve', 'message' => 'As I taste the first mouthful, the brain uses the vagus nerve to tell the stomach to start making acid before the food even arrives.'],
            ['partner' => 'Oesophagus', 'organ' => 'esophagus', 'channel' => 'mechanical', 'message' => 'I press each bolus back into the throat, and the oesophagus takes over, squeezing it down to the stomach.'],
            ['partner' => 'Larynx', 'organ' => 'larynx', 'channel' => 'mechanical', 'message' => 'The larynx makes the sound of your voice, and I shape it into words by moving against your teeth and palate.'],
        ],
        'narration' => 'I am your tongue, the strongest little shape-shifter in your body. I am made almost entirely of '
            .'muscle, so I can curl, flatten, stretch and point. Thousands of taste buds on my surface tell your brain '
            .'whether food is sweet, sour, salty, bitter or savoury, and warn you before you swallow something spoiled. I '
            .'turn every mouthful between your teeth, roll it into a soft ball and push it down your throat. And every '
            .'word you say, I help to shape. Keep me clean by brushing gently each day, drink plenty of water, and never '
            .'chew paan with zarda or tobacco.',
        'daily_numbers' => [
            ['label' => 'Times you swallow', 'value' => 'About 600 a day'],
            ['label' => 'Saliva that keeps me moist', 'value' => 'About 1–1.5 litres a day'],
            ['label' => 'Words I help to shape', 'value' => 'About 16,000 a day'],
            ['label' => 'Taste cells replaced', 'value' => 'About every 10 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'tongue-cancer',
            'name' => 'Tongue (mouth) cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'tongue__apex',
            'summary' => 'A malignant growth that usually starts in the lining on the side of the tongue. It may begin as a '
                .'white or red patch or a sore that does not heal, and it can spread to the lymph nodes of the neck.',
            'causes' => [
                'Chewing betel quid with zarda, sadapata, gul or other tobacco',
                'Smoking cigarettes or bidi',
                'Drinking alcohol, especially together with tobacco',
                'Infection with some types of human papillomavirus (HPV)',
            ],
            'signs' => [
                'A mouth ulcer or lump that has not healed in three weeks',
                'A white or red patch on the tongue',
                'Pain or difficulty chewing, swallowing or speaking',
                'A lump in the neck',
            ],
            'prevention' => [
                'Do not chew paan with tobacco, and do not smoke',
                'Avoid alcohol',
                'Show any sore that has not healed in three weeks to a doctor or dentist',
            ],
        ],
        [
            'slug' => 'leukoplakia',
            'name' => 'Leukoplakia (white patch)',
            'category' => 'lifestyle',
            'visual_preset' => 'discolouration',
            'intensity' => 0.5,
            'target_structure' => 'tongue__apex',
            'summary' => 'A thick white patch on the tongue or inside the mouth that cannot be wiped off. It is the body’s '
                .'reaction to long irritation, and a small share of patches turn into cancer.',
            'causes' => [
                'Chewing tobacco and betel quid',
                'Smoking',
                'Constant rubbing from a sharp tooth or denture',
            ],
            'signs' => [
                'A white, grey or thick patch that does not rub off',
                'Usually painless, so it is easy to miss',
            ],
            'prevention' => [
                'Stop all tobacco use — many patches then fade',
                'Have a dentist check any patch that does not go away',
            ],
        ],
        [
            'slug' => 'glossitis',
            'name' => 'Glossitis (sore, smooth tongue)',
            'category' => 'lifestyle',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'Inflammation of the tongue. The papillae flatten, so the tongue looks smooth, red and swollen and feels sore.',
            'causes' => [
                'Iron-deficiency anaemia',
                'Lack of vitamin B12, folate or other B vitamins',
                'Infections and allergic reactions',
            ],
            'signs' => [
                'A smooth, red or pale tongue',
                'Soreness or burning, especially with spicy food',
                'Tiredness and pale skin when it is caused by anaemia',
            ],
            'prevention' => [
                'Eat foods rich in iron and B vitamins, such as green leafy vegetables, lentils, fish, eggs and meat',
                'See a doctor if the tongue stays sore, to check for anaemia',
            ],
        ],
        [
            'slug' => 'mouth-ulcers',
            'name' => 'Mouth ulcers',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.7,
            'target_structure' => 'tongue__apex',
            'summary' => 'Small, round, painful sores with a white or yellow centre and a red rim. Common ones heal on their own in one to two weeks.',
            'causes' => [
                'Biting the tongue or rubbing from a sharp tooth',
                'Stress and lack of sleep',
                'Lack of iron, vitamin B12 or folate',
            ],
            'signs' => [
                'A painful sore that stings with salty or spicy food',
                'Difficulty eating or talking while it heals',
            ],
            'prevention' => [
                'Use a soft toothbrush and have sharp teeth smoothed by a dentist',
                'Eat a balanced diet and get enough sleep',
                'See a doctor if an ulcer lasts more than three weeks',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'tongue-taste-and-movement',
            'title' => 'The Tongue: Taste, Movement and Swallowing',
            'description' => 'Explore the parts and muscles of the tongue and discover how it tastes, moves food and starts a swallow.',
            'objective' => 'Identify the parts, muscles and anchor bone of the tongue and explain how taste and swallowing work.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your tongue works every time you eat, drink, swallow or speak. It is a sense organ and a muscle at the same time.',
                        'outcomes' => [
                            'Find the tip, body and root of the tongue.',
                            'Find the genioglossus and hyoglossus muscles and the hyoid bone they are anchored to.',
                            'Explain how taste buds detect the five basic tastes and how the tongue starts a swallow.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The surface of the tongue',
                    'payload' => [
                        'instruction' => 'Find the tip of the tongue at the front, the large body behind it where most taste buds sit, and the root at the back that faces the throat.',
                        'structures' => ['apex', 'body', 'root'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Muscles and anchor',
                    'payload' => [
                        'instruction' => 'Find the fan-shaped genioglossus muscles, the hyoglossus muscles on the sides, and the U-shaped hyoid bone below that anchors them.',
                        'structures' => ['genioglossus', 'hyoglossus', 'hyoid-bone'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How the tongue works',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Papillae and taste buds',
                                'body' => 'The bumps on your tongue are papillae. Taste buds sit in many of them, each a cluster of receptor cells with a tiny pore. Food chemicals dissolve in saliva, enter the pore and switch the cells on.',
                            ],
                            [
                                'heading' => 'Five tastes, one flavour',
                                'body' => 'Taste buds detect sweet, sour, salty, bitter and umami, all over the tongue. The brain combines these with smell, texture and temperature into flavour. “Hot” spicy food is not a taste at all: chilli triggers pain and heat receptors.',
                            ],
                            [
                                'heading' => 'Muscles inside and outside',
                                'body' => 'Muscles inside the tongue change its shape. Muscles outside it move it: the genioglossus sticks it out, and the hyoglossus pulls it down and back. All of them except one are controlled by the hypoglossal nerve.',
                            ],
                            [
                                'heading' => 'Starting a swallow',
                                'body' => 'The tongue gathers chewed food into a bolus, presses it up against the hard palate and squeezes it backwards. When the bolus touches the throat, the swallowing reflex takes over and the hyoid bone and larynx rise to close the airway.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a mouthful',
                    'payload' => [
                        'instruction' => 'Select the parts of the tongue in the order a mouthful meets them, from the front of the mouth to the throat.',
                        'structures' => ['apex', 'body', 'root'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which muscle sticks your tongue out of your mouth?',
                        'reference' => 'tongue-taste-and-movement.genioglossus',
                    ],
                    'question' => [
                        'explanation' => 'The genioglossus runs from the inside of the chin into the tongue, so when it contracts it pulls the tongue forwards and out. The hyoglossus pulls it down and back.',
                        'options' => [
                            ['value' => 'genioglossus', 'label' => 'Genioglossus', 'correct' => true],
                            ['value' => 'hyoglossus', 'label' => 'Hyoglossus'],
                            ['value' => 'masseter', 'label' => 'Masseter'],
                            ['value' => 'diaphragm', 'label' => 'Diaphragm'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'When you have a bad cold, your favourite food can taste of almost nothing, even though your tongue is healthy. Explain why.',
                        'placeholder' => 'What else, apart from the taste buds, does the brain use to build flavour?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'tongue.spatial.apex',
            'type' => 'spatial',
            'question' => 'Find the most mobile, touch-sensitive part of the tongue, which rests behind the lower front teeth.',
            'answer' => 'apex',
            'difficulty' => 1,
            'explanation' => 'The tip (apex) of the tongue touches the teeth and palate to form sounds such as t, d and l, and explores food as it enters the mouth.',
        ],
        [
            'key' => 'tongue.spatial.root',
            'type' => 'spatial',
            'question' => 'Find the back third of the tongue, which faces the throat and pushes food down when you swallow.',
            'answer' => 'root',
            'difficulty' => 2,
            'explanation' => 'The root of the tongue lies behind the V-shaped groove. It carries the lingual tonsil and pushes each bolus into the throat.',
            'metadata' => ['hint' => 'Look at the part of the tongue furthest from the teeth.'],
        ],
        [
            'key' => 'tongue.spatial.hyoid-bone',
            'type' => 'spatial',
            'question' => 'Find the U-shaped bone in the neck that anchors the tongue and does not form a joint with any other bone.',
            'answer' => 'hyoid-bone',
            'difficulty' => 2,
            'explanation' => 'The hyoid bone sits below the lower jaw and above the larynx. It is held only by muscles and ligaments and rises each time you swallow.',
        ],
        [
            'key' => 'tongue.spatial.hyoglossus',
            'type' => 'spatial',
            'question' => 'Find the thin muscle that runs from the hyoid bone into the side of the tongue and pulls it down.',
            'answer' => 'hyoglossus',
            'difficulty' => 3,
            'explanation' => 'The hyoglossus is a four-sided muscle on each side of the tongue. It depresses and retracts the tongue.',
            'metadata' => ['hint' => 'Start at the hyoid bone and look upwards along the sides of the tongue.'],
        ],
        [
            'key' => 'tongue.mcq.basic-taste',
            'type' => 'mcq',
            'question' => 'Which of these is one of the five basic tastes?',
            'difficulty' => 1,
            'explanation' => 'Umami is the savoury taste of foods such as meat broth, fish and tomatoes. “Spicy” is not a taste: chilli triggers pain and heat receptors.',
            'options' => [
                ['value' => 'spicy', 'label' => 'Spicy'],
                ['value' => 'umami', 'label' => 'Umami (savoury)', 'correct' => true],
                ['value' => 'minty', 'label' => 'Minty'],
                ['value' => 'creamy', 'label' => 'Creamy'],
            ],
        ],
        [
            'key' => 'tongue.mcq.taste-buds',
            'type' => 'mcq',
            'question' => 'Where on the tongue are most taste buds found?',
            'difficulty' => 1,
            'explanation' => 'Most taste buds sit in the papillae, the small bumps on the upper surface of the tongue. The thread-like papillae that give the tongue its rough feel have none.',
            'options' => [
                ['value' => 'papillae', 'label' => 'In the papillae on the upper surface', 'correct' => true],
                ['value' => 'underside', 'label' => 'On the smooth underside'],
                ['value' => 'hyoid', 'label' => 'On the hyoid bone'],
                ['value' => 'muscle', 'label' => 'Deep inside the muscles'],
            ],
        ],
        [
            'key' => 'tongue.mcq.hypoglossal',
            'type' => 'mcq',
            'question' => 'Which cranial nerve controls the movement of the tongue?',
            'difficulty' => 3,
            'explanation' => 'The hypoglossal nerve (cranial nerve XII) controls almost all the tongue’s muscles. Taste travels in other nerves: the facial and the glossopharyngeal.',
            'options' => [
                ['value' => 'hypoglossal', 'label' => 'The hypoglossal nerve (XII)', 'correct' => true],
                ['value' => 'optic', 'label' => 'The optic nerve (II)'],
                ['value' => 'vestibulocochlear', 'label' => 'The vestibulocochlear nerve (VIII)'],
                ['value' => 'phrenic', 'label' => 'The phrenic nerve'],
            ],
        ],
        [
            'key' => 'tongue.mcq.blocked-nose',
            'type' => 'mcq',
            'question' => 'Why does food taste dull when your nose is blocked by a cold?',
            'difficulty' => 2,
            'explanation' => 'Flavour is taste plus smell. The taste buds still work, but without smell the brain receives far less information about the food.',
            'options' => [
                ['value' => 'buds-die', 'label' => 'The cold kills all the taste buds'],
                ['value' => 'smell', 'label' => 'Most of flavour comes from smell, which is blocked', 'correct' => true],
                ['value' => 'saliva', 'label' => 'The body stops making saliva'],
                ['value' => 'nerve', 'label' => 'The hypoglossal nerve stops working'],
            ],
        ],
        [
            'key' => 'tongue.mcq.scenario-paan',
            'type' => 'mcq',
            'question' => 'A 50-year-old man who has chewed paan with zarda for 30 years notices a white patch and a sore on the side of his tongue that has not healed for four weeks. It does not hurt. What should he do?',
            'difficulty' => 2,
            'explanation' => 'A sore or patch that lasts more than three weeks, especially in someone who chews tobacco, may be an early sign of mouth cancer. It must be examined quickly — cancer found early is much easier to treat. He should also stop using tobacco.',
            'options' => [
                ['value' => 'wait', 'label' => 'Wait, because a painless sore is harmless'],
                ['value' => 'doctor', 'label' => 'See a doctor or dentist soon to have it examined', 'correct' => true],
                ['value' => 'more-paan', 'label' => 'Chew paan on the other side of the mouth'],
                ['value' => 'mouthwash', 'label' => 'Use mouthwash until it goes away'],
            ],
        ],
        [
            'key' => 'tongue.mcq.scenario-anaemia',
            'type' => 'mcq',
            'question' => 'A teenage girl who eats very few vegetables, lentils or meat has a pale, smooth, sore tongue. She also gets tired easily and looks pale. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'Iron-deficiency anaemia often causes a smooth, pale, sore tongue (glossitis), along with tiredness and pale skin. Foods rich in iron, and a doctor’s check, help.',
            'options' => [
                ['value' => 'anaemia', 'label' => 'Iron-deficiency anaemia', 'correct' => true],
                ['value' => 'too-much-water', 'label' => 'Drinking too much water'],
                ['value' => 'cold', 'label' => 'A common cold'],
                ['value' => 'strong-muscle', 'label' => 'An overworked genioglossus muscle'],
            ],
        ],
        [
            'key' => 'tongue.short.hyoid',
            'type' => 'short_answer',
            'question' => 'Name the U-shaped bone in the neck that anchors the tongue.',
            'difficulty' => 2,
            'explanation' => 'The hyoid bone. It is the only bone in the body that does not form a joint with another bone.',
            'metadata' => [
                'rubric' => ['accepted' => ['hyoid']],
            ],
        ],
        [
            'key' => 'tongue.short.saliva',
            'type' => 'short_answer',
            'question' => 'What must food chemicals dissolve in before the taste buds can detect them?',
            'difficulty' => 1,
            'explanation' => 'Saliva. Chemicals dissolved in saliva enter the taste pore and reach the receptor cells, which is why a very dry mouth tastes little.',
            'metadata' => [
                'rubric' => ['accepted' => ['saliva', 'spit']],
            ],
        ],
    ],

];

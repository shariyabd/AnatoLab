<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Salivary glands — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the eight A1-MAP-VISCERA wrote into
| public/models/bp3d/organs/salivary-glands.glb. The submandibular and
| sublingual glands are BodyParts3D geometry; the parotid glands and both
| pairs of ducts are procedural, illustrative models (register PRC-03),
| because BodyParts3D has no parotid.
*/

return [

    'organ' => [
        'name' => 'Salivary Glands',
        'scientific_name' => 'Glandulae salivariae',
        'system' => 'digestive',
        'tagline' => 'Where digestion begins',
        'description' => 'Three pairs of major glands — the parotid, submandibular and sublingual glands — plus hundreds '
            .'of tiny ones in the lining of the mouth. Together they make saliva, which moistens food so it can be '
            .'chewed and swallowed, starts the digestion of starch, and protects the teeth and gums.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Parotids in front of the ears, submandibulars under the jaw, sublinguals under the tongue'],
            ['icon' => 'droplet', 'label' => 'Saliva made', 'value' => 'About 0.5–1.5 litres a day'],
            ['icon' => 'layers', 'label' => 'Glands', 'value' => 'Three major pairs, plus 600–1,000 minor glands in the lips, cheeks and palate'],
            ['icon' => 'activity', 'label' => 'Who makes resting saliva', 'value' => 'Submandibulars about 65–70%, parotids 20–25%, sublinguals 7–8%'],
            ['icon' => 'zap', 'label' => 'Key enzyme', 'value' => 'Salivary amylase, which starts breaking starch into sugars'],
            ['icon' => 'shield', 'label' => 'Saliva pH', 'value' => 'About 6.2–7.6, close to neutral'],
        ],
        'did_you_know' => 'Your mouth waters when you smell food, or even when you just think about a sour mango. That is '
            .'a real reflex: the salivatory centres in the brainstem switch the glands on before the food arrives.',
        'medical_importance' => 'Saliva is the teeth’s first line of defence. It washes away food, neutralises the acid '
            .'made by mouth bacteria, and carries calcium and phosphate that repair the earliest stage of tooth decay. '
            .'When saliva dries up — through dehydration, many medicines, radiotherapy or autoimmune disease — decay, gum '
            .'disease and mouth infections follow quickly. The glands themselves can be swollen by mumps, blocked by '
            .'stones or develop tumours; most parotid tumours are benign, but every lump needs checking.',
        'accent_color' => '#c9a36b',
    ],

    'structures' => [
        [
            'slug' => 'right-parotid-gland',
            'name' => 'Right parotid gland',
            'taTerm' => 'Glandula parotidea',
            'node' => 'salivary-glands__right-parotid-gland',
            'description' => 'The largest salivary gland, a flattened wedge of tissue in front of and below the right ear.',
            'function' => 'Makes thin, watery saliva rich in amylase, mostly while you eat. Its nerve signals arrive through '
                .'the glossopharyngeal nerve.',
            'location' => 'On the right side of the face, in front of the ear and over the back of the lower jaw (the ramus '
                .'of the mandible). The branches of the facial nerve run through it.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-parotid-gland',
            'name' => 'Left parotid gland',
            'taTerm' => 'Glandula parotidea',
            'node' => 'salivary-glands__left-parotid-gland',
            'description' => 'The largest salivary gland, a flattened wedge of tissue in front of and below the left ear.',
            'function' => 'Makes thin, watery saliva rich in amylase, mostly while you eat. It is the gland that swells in mumps.',
            'location' => 'On the left side of the face, in front of the ear and over the ramus of the mandible, with the facial nerve passing through it.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-submandibular-gland',
            'name' => 'Right submandibular gland',
            'taTerm' => 'Glandula submandibularis',
            'node' => 'salivary-glands__right-submandibular-gland',
            'description' => 'A walnut-sized gland tucked under the right side of the lower jaw.',
            'function' => 'Makes most of your saliva between meals — a mix of watery and thicker, mucus-rich saliva. Its nerve '
                .'signals arrive through the facial nerve.',
            'location' => 'Under the body of the mandible on the right, in the upper neck; part of it curls around the back '
                .'edge of the mylohyoid muscle, the floor of the mouth.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-submandibular-gland',
            'name' => 'Left submandibular gland',
            'taTerm' => 'Glandula submandibularis',
            'node' => 'salivary-glands__left-submandibular-gland',
            'description' => 'A walnut-sized gland tucked under the left side of the lower jaw.',
            'function' => 'Makes most of your saliva between meals. Because its saliva is thick, it is the gland where stones form most often.',
            'location' => 'Under the body of the mandible on the left, in the upper neck, curling around the back edge of the mylohyoid muscle.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-sublingual-gland',
            'name' => 'Right sublingual gland',
            'taTerm' => 'Glandula sublingualis',
            'node' => 'salivary-glands__right-sublingual-gland',
            'description' => 'The smallest of the three major glands, an almond-shaped gland lying under the tongue.',
            'function' => 'Makes thick, mucus-rich saliva that coats and protects the mouth. It empties through 8–20 tiny ducts '
                .'that open along a fold in the floor of the mouth.',
            'location' => 'In the floor of the mouth on the right, beneath the tongue and above the mylohyoid muscle, against the inner surface of the mandible.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-sublingual-gland',
            'name' => 'Left sublingual gland',
            'taTerm' => 'Glandula sublingualis',
            'node' => 'salivary-glands__left-sublingual-gland',
            'description' => 'The smallest of the three major glands, an almond-shaped gland lying under the tongue.',
            'function' => 'Makes thick, mucus-rich saliva that keeps the mouth coated and moist, especially between meals.',
            'location' => 'In the floor of the mouth on the left, beneath the tongue and above the mylohyoid muscle.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'parotid-ducts',
            'name' => 'Parotid ducts',
            'taTerm' => 'Ductus parotideus',
            'node' => 'salivary-glands__parotid-ducts',
            'description' => 'The tubes, about 5 cm long, that carry saliva from each parotid gland into the mouth.',
            'function' => 'Deliver parotid saliva to the mouth. Each opens on a small bump inside the cheek, opposite the upper second molar tooth.',
            'location' => 'Run forward across the masseter, the chewing muscle of the cheek, then turn inwards through the '
                .'buccinator muscle to open inside the cheek.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'submandibular-ducts',
            'name' => 'Submandibular ducts',
            'taTerm' => 'Ductus submandibularis',
            'node' => 'salivary-glands__submandibular-ducts',
            'description' => 'The tubes, about 5 cm long, that carry saliva from each submandibular gland to the front of the mouth.',
            'function' => 'Deliver submandibular saliva. They open on a small bump on each side of the fold under the tip of '
                .'the tongue. Because they run upwards and carry thick saliva, most salivary stones form here.',
            'location' => 'Run forwards in the floor of the mouth, beside the sublingual glands, to open just behind the lower front teeth.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'Saliva is made in clusters of tiny sacs called acini, which sit at the ends of branching ducts '
            .'like grapes on a stalk. The sac cells draw water and salts from the blood and add proteins: the enzyme '
            .'amylase, which begins cutting starch into sugar, and mucins, which make saliva slippery. As the fluid flows '
            .'along the ducts, the duct cells take back some of the salt, so the saliva that reaches the mouth is watery '
            .'and less salty than blood. The glands are controlled by nerves, not hormones. When you smell, taste or even '
            .'think about food, parasympathetic nerves from the brainstem switch them on, and the flow can rise to several '
            .'times its resting rate. When you are frightened, sympathetic nerves take over and your mouth feels dry, with '
            .'only a little thick saliva. Saliva moistens food so the tongue can shape it into a bolus for swallowing. It '
            .'also rinses the teeth, neutralises acid, carries germ-fighting proteins such as lysozyme, and helps you '
            .'taste, because flavours must dissolve before the taste buds can detect them.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Plenty of water', 'detail' => 'Saliva is about 99% water. When you are short of water the glands make less and your mouth goes dry.'],
            ['icon' => 'hourglass', 'title' => 'Chewing', 'detail' => 'Chewing is one of the strongest signals for saliva, so crunchy vegetables and fruit keep the glands working well.'],
            ['icon' => 'heart', 'title' => 'Clean teeth and gums', 'detail' => 'Brushing twice a day with fluoride toothpaste keeps mouth bacteria from climbing the ducts and infecting the glands.'],
            ['icon' => 'shield', 'title' => 'Vaccination', 'detail' => 'Two doses of the MMR vaccine protect against mumps, the virus that makes the parotid glands swell.'],
            ['icon' => 'clock', 'title' => 'Regular dental check-ups', 'detail' => 'A dentist often spots dry mouth or a swollen gland early. Mention any lump in the cheek or under the jaw.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking and tobacco', 'detail' => 'Smoking is strongly linked to Warthin’s tumour of the parotid, and all tobacco dries the mouth and raises the risk of mouth cancer.'],
            ['icon' => 'alert', 'title' => 'Dehydration', 'detail' => 'Too little water, a long illness or heavy sweating slows saliva, lets bacteria climb the ducts and helps stones form.'],
            ['icon' => 'x-circle', 'title' => 'Some medicines', 'detail' => 'Many common medicines, including some antihistamines and antidepressants, reduce saliva as a side effect.'],
            ['icon' => 'zap', 'title' => 'Radiotherapy to the head and neck', 'detail' => 'Radiation treatment for cancer can permanently damage the glands, which is why doctors try to shield them.'],
            ['icon' => 'dna', 'title' => 'Mumps infection', 'detail' => 'Unvaccinated people can catch the mumps virus, which inflames the parotid glands.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The salivatory centres in the brainstem send signals along the facial and glossopharyngeal nerves the moment you smell or taste food, telling us to pour out saliva.'],
            ['partner' => 'Tongue', 'organ' => 'tongue', 'channel' => 'mechanical', 'message' => 'The tongue mixes our saliva into every mouthful and rolls it into a soft bolus; our submandibular ducts open right under its tip.'],
            ['partner' => 'Oesophagus', 'organ' => 'esophagus', 'channel' => 'mechanical', 'message' => 'Our saliva coats each bolus so it slides down the oesophagus, and the bicarbonate in it helps wash any risen acid back down.'],
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'mechanical', 'message' => 'The amylase we make keeps digesting starch inside a swallowed mouthful until stomach acid soaks through and switches it off.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'The adrenal hormone aldosterone reaches us through the blood and tells our ducts to take back more sodium, helping the body hold on to salt.'],
        ],
        'narration' => 'We are your salivary glands — three pairs of us, in front of your ears, under your jaw and beneath '
            .'your tongue, with hundreds of tiny helpers in your lips and cheeks. Together we make up to a litre and a half '
            .'of saliva every day. Smell onions frying or think about a sour mango, and we start working before you even '
            .'take a bite. Our saliva wets your food so you can chew and swallow it, starts turning starch into sugar, and '
            .'washes acid and germs off your teeth. When you feel nervous we slow down, and your mouth goes dry. Keep us '
            .'flowing: sip water through the day, brush your teeth twice, and make sure you have had your mumps vaccine.',
        'daily_numbers' => [
            ['label' => 'Saliva made', 'value' => 'About 0.5–1.5 litres a day'],
            ['label' => 'Resting flow', 'value' => 'About 0.3–0.4 mL a minute'],
            ['label' => 'Flow while you sleep', 'value' => 'Falls almost to zero'],
            ['label' => 'Water in saliva', 'value' => 'About 99%'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'mumps',
            'name' => 'Mumps',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.65,
            'target_structure' => 'salivary-glands__right-parotid-gland',
            'summary' => 'A viral infection that makes one or both parotid glands swell and ache, puffing out the face in '
                .'front of the ears. It spreads through coughs, sneezes and saliva, and is prevented by vaccination.',
            'causes' => [
                'The mumps virus, spread by droplets and by sharing cups, bottles or cutlery',
                'Not being vaccinated with MMR',
            ],
            'signs' => [
                'Painful swelling in front of and below one or both ears',
                'Fever, headache and tiredness',
                'Pain when chewing or swallowing, especially sour food',
                'In teenage boys and men, it can also cause painful swelling of the testes',
            ],
            'prevention' => [
                'Two doses of the MMR vaccine',
                'Stay at home until five days after the swelling starts',
                'Do not share cups, bottles or cutlery',
            ],
        ],
        [
            'slug' => 'salivary-stones',
            'name' => 'Salivary gland stones',
            'category' => 'disease',
            'visual_preset' => 'stones',
            'intensity' => 0.8,
            'target_structure' => 'salivary-glands__right-submandibular-gland',
            'summary' => 'Small, hard stones made of calcium salts that form in a gland or its duct and block the flow of '
                .'saliva. About 80% form in the submandibular gland, whose saliva is thick and whose duct runs upwards.',
            'causes' => [
                'Thick saliva and slow flow, often from not drinking enough',
                'Medicines that reduce saliva',
                'Injury to, or long-term inflammation of, the duct',
            ],
            'signs' => [
                'Pain and swelling under the jaw that start at mealtimes and settle afterwards',
                'A small, hard lump that can sometimes be felt under the tongue',
                'Redness, pus in the mouth and fever if the blocked gland becomes infected',
            ],
            'prevention' => [
                'Drink enough water through the day',
                'Keep your mouth clean',
                'See a doctor or dentist if swelling keeps returning at mealtimes',
            ],
        ],
        [
            'slug' => 'parotid-tumour',
            'name' => 'Parotid tumour',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.75,
            'target_structure' => 'salivary-glands__left-parotid-gland',
            'summary' => 'A lump growing inside a salivary gland, most often the parotid. About 8 in 10 parotid tumours are '
                .'benign (not cancer), but every lump needs checking, because some are malignant and the facial nerve runs '
                .'through the gland.',
            'causes' => [
                'Usually there is no clear cause',
                'Smoking, which is strongly linked with Warthin’s tumour',
                'Past radiation to the head and neck',
            ],
            'signs' => [
                'A painless lump in front of or below the ear that grows slowly',
                'Warning signs of cancer: pain, a fast-growing lump, or weakness on one side of the face',
            ],
            'prevention' => [
                'Do not smoke',
                'Have any lump in the face or neck that lasts more than three weeks checked by a doctor',
            ],
        ],
        [
            'slug' => 'dry-mouth',
            'name' => 'Dry mouth (xerostomia)',
            'category' => 'ageing',
            'visual_preset' => 'atrophy',
            'intensity' => 0.45,
            'target_structure' => null,
            'summary' => 'A lasting shortage of saliva. With age, and much faster after radiotherapy or in autoimmune '
                .'disease, the secreting tissue of the glands shrinks and is replaced by fat and scar tissue. Many medicines '
                .'add to the dryness.',
            'causes' => [
                'Side effects of many medicines, especially when several are taken together',
                'Radiotherapy to the head and neck',
                'Sjögren’s syndrome, in which the immune system attacks the glands',
                'Ageing and long-term dehydration',
            ],
            'signs' => [
                'A sticky, dry mouth and cracked lips',
                'Difficulty chewing, swallowing and speaking',
                'Tooth decay and mouth infections that appear quickly',
                'Bad breath and a changed sense of taste',
            ],
            'prevention' => [
                'Sip water often, and avoid sugary drinks',
                'Chew sugar-free gum to stimulate saliva',
                'Ask a doctor whether a medicine could be the cause',
                'Visit a dentist regularly, because dry mouth speeds up tooth decay',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'salivary-glands-where-saliva-comes-from',
            'title' => 'Salivary Glands: Where Saliva Comes From',
            'description' => 'Find the three pairs of major salivary glands and their ducts, and learn what saliva does before food ever reaches the stomach.',
            'objective' => 'Identify the parotid, submandibular and sublingual glands and their ducts, and explain the jobs of saliva.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Digestion begins before you swallow. Six major glands pour saliva into your mouth through their own ducts, and each pair makes a slightly different kind.',
                        'outcomes' => [
                            'Find the parotid, submandibular and sublingual glands on both sides.',
                            'Trace where the parotid and submandibular ducts open into the mouth.',
                            'Explain four jobs that saliva does and how nerves control it.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The biggest pair',
                    'payload' => [
                        'instruction' => 'Turn the model so you are looking at one side of the face. Find the right and left parotid glands in front of the ears, then the parotid ducts that run forward across the cheek.',
                        'structures' => ['right-parotid-gland', 'left-parotid-gland', 'parotid-ducts'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Under the jaw and the tongue',
                    'payload' => [
                        'instruction' => 'Look from below the jaw. Find both submandibular glands, then the smaller sublingual glands in the floor of the mouth, and the submandibular ducts that run forward to open under the tongue.',
                        'structures' => ['right-submandibular-gland', 'left-submandibular-gland', 'right-sublingual-gland', 'left-sublingual-gland', 'submandibular-ducts'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How saliva is made and used',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Grapes on a stalk',
                                'body' => 'Each gland is made of tiny sacs called acini at the ends of branching ducts. The sac cells draw water and salts from the blood and add proteins. As the fluid flows along the ducts, some salt is taken back, so saliva ends up watery and less salty than blood.',
                            ],
                            [
                                'heading' => 'Watery or sticky',
                                'body' => 'The parotids make thin, watery saliva full of amylase. The sublinguals make thick, mucus-rich saliva. The submandibulars make a mix of both, and between meals they produce most of the saliva in your mouth.',
                            ],
                            [
                                'heading' => 'Switched on by nerves',
                                'body' => 'Parasympathetic nerves from the brainstem turn the glands on when you smell, taste, chew or even think about food. Sympathetic nerves, which act when you are frightened or stressed, leave you with a small amount of thick saliva — that is why your mouth feels dry before an exam.',
                            ],
                            [
                                'heading' => 'Four jobs of saliva',
                                'body' => 'Saliva wets food so the tongue can shape a bolus to swallow. Its amylase starts breaking starch into sugar. It dissolves flavours so you can taste them. And it protects the teeth by rinsing them, neutralising acid and killing some bacteria with proteins such as lysozyme.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the saliva',
                    'payload' => [
                        'instruction' => 'Select a parotid gland and then the duct that carries its saliva into the cheek. Then select a submandibular gland and the duct that carries its saliva to the floor of the mouth.',
                        'structures' => ['right-parotid-gland', 'parotid-ducts', 'right-submandibular-gland', 'submandibular-ducts'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which enzyme in saliva starts the digestion of starch?',
                        'reference' => 'salivary-glands-where-saliva-comes-from.amylase',
                    ],
                    'question' => [
                        'explanation' => 'Salivary amylase (also called ptyalin) starts breaking starch into smaller sugars. It keeps working inside a swallowed mouthful until stomach acid reaches it and stops it.',
                        'options' => [
                            ['value' => 'pepsin', 'label' => 'Pepsin'],
                            ['value' => 'amylase', 'label' => 'Amylase', 'correct' => true],
                            ['value' => 'trypsin', 'label' => 'Trypsin'],
                            ['value' => 'lactase', 'label' => 'Lactase'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Before a big exam your mouth feels dry, but when you smell your favourite food your mouth waters. Explain how the nervous system causes both of these changes.',
                        'placeholder' => 'Think about the two halves of the autonomic nervous system.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'salivary-glands.spatial.parotid',
            'type' => 'spatial',
            'question' => 'Find the largest salivary gland on the right side, in front of and below the ear.',
            'answer' => 'right-parotid-gland',
            'difficulty' => 1,
            'explanation' => 'The parotid gland lies in front of the ear and over the back of the lower jaw. It is the largest salivary gland and the one that swells in mumps.',
        ],
        [
            'key' => 'salivary-glands.spatial.submandibular',
            'type' => 'spatial',
            'question' => 'Find the gland on the left that sits under the lower jaw and makes most of your saliva between meals.',
            'answer' => 'left-submandibular-gland',
            'difficulty' => 2,
            'explanation' => 'The submandibular gland lies under the body of the mandible. At rest it produces about two-thirds of your saliva.',
            'metadata' => ['hint' => 'Look below the jaw bone, not in front of the ear.'],
        ],
        [
            'key' => 'salivary-glands.spatial.sublingual',
            'type' => 'spatial',
            'question' => 'Find the smallest major salivary gland on the right, lying in the floor of the mouth under the tongue.',
            'answer' => 'right-sublingual-gland',
            'difficulty' => 2,
            'explanation' => 'The sublingual gland lies under the tongue, above the mylohyoid muscle. It makes thick, mucus-rich saliva through many tiny ducts.',
        ],
        [
            'key' => 'salivary-glands.spatial.parotid-ducts',
            'type' => 'spatial',
            'question' => 'Find the ducts that cross the cheek muscle and open inside the cheek, opposite the upper second molar teeth.',
            'answer' => 'parotid-ducts',
            'difficulty' => 3,
            'explanation' => 'Each parotid duct runs forward across the masseter muscle, then pierces the buccinator to open inside the cheek. You can feel the small bump with your tongue.',
            'metadata' => ['hint' => 'They start at the glands in front of the ears.'],
        ],
        [
            'key' => 'salivary-glands.mcq.starch',
            'type' => 'mcq',
            'question' => 'Saliva begins the chemical digestion of which nutrient?',
            'difficulty' => 1,
            'explanation' => 'Starch. Salivary amylase breaks starch into smaller sugars — which is why a piece of rice or bread slowly tastes sweeter if you keep chewing it.',
            'options' => [
                ['value' => 'protein', 'label' => 'Protein'],
                ['value' => 'starch', 'label' => 'Starch', 'correct' => true],
                ['value' => 'fat', 'label' => 'Fat'],
                ['value' => 'vitamins', 'label' => 'Vitamins'],
            ],
        ],
        [
            'key' => 'salivary-glands.mcq.mumps',
            'type' => 'mcq',
            'question' => 'Which salivary glands swell in mumps?',
            'difficulty' => 1,
            'explanation' => 'The parotid glands, in front of and below the ears. The swelling can be on one side or both, and it is prevented by the MMR vaccine.',
            'options' => [
                ['value' => 'parotid', 'label' => 'The parotid glands', 'correct' => true],
                ['value' => 'sublingual', 'label' => 'The sublingual glands'],
                ['value' => 'thyroid', 'label' => 'The thyroid gland'],
                ['value' => 'tonsils', 'label' => 'The tonsils'],
            ],
        ],
        [
            'key' => 'salivary-glands.mcq.stones',
            'type' => 'mcq',
            'question' => 'Most salivary stones form in the submandibular gland or its duct. Why?',
            'difficulty' => 2,
            'explanation' => 'Submandibular saliva is thicker and richer in calcium, and its duct runs upwards to the floor of the mouth, so saliva flows more slowly and minerals can settle out.',
            'options' => [
                ['value' => 'amylase', 'label' => 'It is the only gland that makes amylase'],
                ['value' => 'largest', 'label' => 'It is the largest salivary gland'],
                ['value' => 'thick-uphill', 'label' => 'Its saliva is thicker and its duct runs upwards, so the flow is slow', 'correct' => true],
                ['value' => 'cheek', 'label' => 'Its duct opens inside the cheek'],
            ],
        ],
        [
            'key' => 'salivary-glands.mcq.nerves',
            'type' => 'mcq',
            'question' => 'What mainly switches on saliva production when you smell food?',
            'difficulty' => 3,
            'explanation' => 'Parasympathetic nerves from the salivatory centres in the brainstem. Salivary glands are controlled by nerves, not by hormones. Adrenaline and the sympathetic nerves do the opposite and leave the mouth dry.',
            'options' => [
                ['value' => 'insulin', 'label' => 'Insulin from the pancreas'],
                ['value' => 'adrenaline', 'label' => 'Adrenaline from the adrenal glands'],
                ['value' => 'gastrin', 'label' => 'Gastrin from the stomach'],
                ['value' => 'parasympathetic', 'label' => 'Parasympathetic nerves from the brainstem', 'correct' => true],
            ],
        ],
        [
            'key' => 'salivary-glands.mcq.scenario-mealtime-swelling',
            'type' => 'mcq',
            'question' => 'Every time Karim, 35, starts eating, a painful swelling appears under the right side of his jaw and then slowly goes down over the next hour. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'A stone blocking the right submandibular duct. Eating triggers saliva, but the saliva cannot get past the stone, so the gland swells; it goes down as the saliva slowly leaks past. Mumps affects the parotid, in front of the ear, and does not come and go with meals.',
            'options' => [
                ['value' => 'stone', 'label' => 'A stone blocking the right submandibular duct', 'correct' => true],
                ['value' => 'mumps', 'label' => 'Mumps in the parotid gland'],
                ['value' => 'fracture', 'label' => 'A broken jaw'],
                ['value' => 'caries', 'label' => 'Tooth decay in the front teeth'],
            ],
        ],
        [
            'key' => 'salivary-glands.mcq.scenario-dry-mouth',
            'type' => 'mcq',
            'question' => 'After radiotherapy for a throat cancer, Mr Das’s mouth is always dry, and his dentist finds three new cavities in six months. Why are his teeth decaying so quickly?',
            'difficulty' => 3,
            'explanation' => 'With little saliva, food and bacteria are not rinsed away, the acid bacteria make is not neutralised, and the calcium and phosphate that repair early decay are missing. People with dry mouth need extra fluoride, frequent sips of water and regular dental care.',
            'options' => [
                ['value' => 'less-protection', 'label' => 'Less saliva means less rinsing, less acid neutralised and less repair of the enamel', 'correct' => true],
                ['value' => 'more-amylase', 'label' => 'A dry mouth contains more amylase, which dissolves teeth'],
                ['value' => 'sugar', 'label' => 'Saliva normally contains sugar that protects the teeth'],
                ['value' => 'growth', 'label' => 'Radiotherapy makes the teeth grow too fast'],
            ],
        ],
        [
            'key' => 'salivary-glands.short.bolus',
            'type' => 'short_answer',
            'question' => 'What is the soft ball of chewed food mixed with saliva, ready to be swallowed, called?',
            'difficulty' => 1,
            'explanation' => 'A bolus. Saliva makes chewed food soft and slippery so the tongue can press it into a bolus and push it into the throat.',
            'metadata' => [
                'rubric' => ['accepted' => ['bolus']],
            ],
        ],
        [
            'key' => 'salivary-glands.short.enzyme',
            'type' => 'short_answer',
            'question' => 'Name the enzyme in saliva that starts to digest starch.',
            'difficulty' => 2,
            'explanation' => 'Salivary amylase, also called ptyalin.',
            'metadata' => [
                'rubric' => ['accepted' => ['amylase', 'ptyalin']],
            ],
        ],
    ],

];

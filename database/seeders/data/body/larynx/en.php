<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Larynx — English source (handover 19, contracts C2 and C4).
|
| Lane B1-CARDIO-RESP. Format: database/seeders/data/body/README.md.
| Structure nodes are the ten BodyParts3D groups written into
| public/models/bp3d/organs/larynx.glb and listed for this organ in
| public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Larynx',
        'scientific_name' => 'Larynx',
        'system' => 'respiratory',
        'tagline' => 'Your voice box and airway guard',
        'description' => 'A box of cartilage, muscle and ligament at the top of the windpipe. It holds the vocal '
            .'folds, which turn breath into sound, and it seals the airway every time you swallow so that food and '
            .'drink go down the oesophagus instead of into the lungs.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Front of the neck, between the hyoid bone and the windpipe'],
            ['icon' => 'layers', 'label' => 'Cartilages', 'value' => 'Nine: three single (thyroid, cricoid, epiglottis) and three pairs'],
            ['icon' => 'ruler', 'label' => 'Vocal fold length', 'value' => 'About 17–25 mm in adult men and 12–17 mm in adult women'],
            ['icon' => 'volume', 'label' => 'Speaking pitch', 'value' => 'The folds vibrate about 100–130 times a second in men and 180–250 in women'],
            ['icon' => 'brain', 'label' => 'Nerve supply', 'value' => 'Branches of the vagus nerve: the superior and recurrent laryngeal nerves'],
        ],
        'did_you_know' => 'The left recurrent laryngeal nerve takes a detour: it runs down into the chest, loops under '
            .'the arch of the aorta and climbs back up to the larynx. That is why a problem deep in the chest, such as '
            .'a lung tumour or a swollen aorta, can make someone’s voice hoarse.',
        'medical_importance' => 'Hoarseness that lasts more than three weeks should always be checked by a doctor, '
            .'because it can be an early sign of cancer of the larynx, which is strongly linked to smoking. Choking '
            .'happens when food lodges at the entrance of the larynx, and the Heimlich manoeuvre forces it out. In an '
            .'emergency, doctors can open an airway through the cricothyroid membrane, just below the Adam’s apple, '
            .'and surgeons take great care to protect the laryngeal nerves during thyroid operations.',
    ],

    'structures' => [
        [
            'slug' => 'epiglottis',
            'name' => 'Epiglottis',
            'taTerm' => 'Epiglottis',
            'node' => 'larynx__epiglottis',
            'description' => 'A leaf-shaped flap of flexible, elastic cartilage at the entrance of the larynx.',
            'function' => 'Tips backwards over the entrance of the larynx when you swallow, helping to steer food and '
                .'drink away from the airway and into the oesophagus.',
            'location' => 'Behind the root of the tongue, sticking up above the rest of the larynx.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thyroid-cartilage',
            'name' => 'Thyroid cartilage',
            'taTerm' => 'Cartilago thyroidea',
            'node' => 'larynx__thyroid-cartilage',
            'description' => 'The largest cartilage of the larynx, made of two plates joined at the front like the '
                .'bow of a ship.',
            'function' => 'Shields the vocal folds, whose front ends attach to its inner surface. The ridge where its '
                .'plates meet is the laryngeal prominence, or Adam’s apple, which grows larger in boys at puberty.',
            'location' => 'Front of the neck, below the hyoid bone and above the cricoid cartilage.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'cricoid-cartilage',
            'name' => 'Cricoid cartilage',
            'taTerm' => 'Cartilago cricoidea',
            'node' => 'larynx__cricoid-cartilage',
            'description' => 'The only complete ring of cartilage in the airway, shaped like a signet ring — narrow at '
                .'the front and tall at the back.',
            'function' => 'Forms the foundation of the larynx. The thyroid and arytenoid cartilages move on it, and '
                .'the windpipe hangs from its lower edge.',
            'location' => 'Just below the thyroid cartilage, at the level of the sixth cervical vertebra, where the '
                .'larynx joins the windpipe.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'arytenoid-cartilages',
            'name' => 'Arytenoid cartilages',
            'taTerm' => 'Cartilago arytenoidea',
            'node' => 'larynx__arytenoid-cartilages',
            'description' => 'A pair of small, pyramid-shaped cartilages that sit on top of the back of the cricoid.',
            'function' => 'The back ends of the vocal folds attach to them. When muscles swivel and slide them, the '
                .'vocal folds swing open for breathing or close together for speaking and swallowing.',
            'location' => 'At the back of the larynx, perched on the upper edge of the cricoid cartilage.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'vocal-folds',
            'name' => 'Vocal folds (vocal ligaments and vocalis)',
            'taTerm' => 'Plica vocalis',
            'node' => 'larynx__vocal-folds',
            'description' => 'Two bands of muscle and ligament covered in soft lining, stretched from the front of the '
                .'larynx to the arytenoid cartilages. The gap between them is the glottis.',
            'function' => 'Vibrate as air from the lungs is pushed between them, producing the sound of your voice. '
                .'They also snap shut to protect the airway and to build up pressure for a cough.',
            'location' => 'Inside the larynx, behind the thyroid cartilage, running from front to back.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'cricothyroid-muscles',
            'name' => 'Cricothyroid muscles',
            'taTerm' => 'Musculus cricothyroideus',
            'node' => 'larynx__cricothyroid-muscles',
            'description' => 'A pair of small fan-shaped muscles on the outside of the larynx, between the cricoid and '
                .'thyroid cartilages.',
            'function' => 'Tilt the thyroid cartilage forwards, which stretches and tightens the vocal folds and raises '
                .'the pitch of the voice.',
            'location' => 'On the front and sides of the larynx, over the gap between the cricoid and thyroid cartilages.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'posterior-cricoarytenoid-muscles',
            'name' => 'Posterior crico-arytenoid muscles',
            'taTerm' => 'Musculus cricoarytenoideus posterior',
            'node' => 'larynx__posterior-cricoarytenoid-muscles',
            'description' => 'A pair of flat muscles on the back of the cricoid cartilage.',
            'function' => 'The only muscles that pull the vocal folds apart. By opening the glottis they keep the airway '
                .'clear for every breath, so they are essential for life.',
            'location' => 'Behind the larynx, spread over the back of the cricoid cartilage, facing the oesophagus.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'intrinsic-muscles',
            'name' => 'Other intrinsic muscles of the larynx',
            'taTerm' => 'Musculi laryngis',
            'node' => 'larynx__intrinsic-muscles',
            'description' => 'The remaining small muscles inside the larynx: the lateral crico-arytenoids, the arytenoid '
                .'muscles and the thyro-arytenoids.',
            'function' => 'Bring the vocal folds together and adjust their tension and thickness, for speaking, singing '
                .'and closing the airway during swallowing.',
            'location' => 'Within the walls of the larynx, between the thyroid, cricoid and arytenoid cartilages.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'membranes-and-ligaments',
            'name' => 'Membranes and ligaments of the larynx',
            'taTerm' => 'Membrana thyrohyoidea; Ligamentum cricothyroideum medianum',
            'node' => 'larynx__membranes-and-ligaments',
            'description' => 'Sheets and bands of tough connective tissue that link the cartilages to one another and '
                .'to the hyoid bone.',
            'function' => 'Hold the larynx together while letting its parts move. The thyrohyoid membrane hangs the '
                .'larynx from the hyoid bone, and the cricothyroid membrane is where doctors can open an emergency airway.',
            'location' => 'Between the hyoid bone and the thyroid cartilage, and between the thyroid and cricoid cartilages.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'hyoid-bone',
            'name' => 'Hyoid bone',
            'taTerm' => 'Os hyoideum',
            'node' => 'larynx__hyoid-bone',
            'description' => 'A small U-shaped bone in the upper neck — the only bone in the body that does not form a '
                .'joint with any other bone.',
            'function' => 'Anchors the tongue and the muscles of the floor of the mouth, and the larynx hangs from it. '
                .'It rises with the larynx every time you swallow.',
            'location' => 'In the front of the neck, at about the level of the third cervical vertebra, between the '
                .'lower jaw and the thyroid cartilage.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The larynx has two jobs: it guards your airway and it gives you a voice. When you breathe, '
            .'the posterior crico-arytenoid muscles swing the vocal folds wide apart so air flows freely between the '
            .'lungs and the throat. When you speak, other small muscles close the folds together. Air pushed up from '
            .'the lungs builds up beneath them until it forces them apart; they spring back, the pressure builds again, '
            .'and the folds vibrate over a hundred times a second, making a buzzing sound. Tighter, thinner folds give a '
            .'higher note; more air pressure makes it louder. Your throat, mouth, tongue, lips and nose then shape that '
            .'buzz into words. When you swallow, the whole larynx rises — you can feel your Adam’s apple jump — the '
            .'epiglottis tips over its entrance and the vocal folds shut tight, so food slides past into the oesophagus. '
            .'If anything slips in anyway, a powerful cough blasts it back out.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Plenty of water', 'detail' => 'Well-hydrated vocal folds are covered by a thin, slippery layer of mucus that lets them vibrate smoothly.'],
            ['icon' => 'volume', 'title' => 'A gentle speaking voice', 'detail' => 'Speaking at a comfortable volume and pitch, instead of shouting, stops the folds slamming together.'],
            ['icon' => 'moon', 'title' => 'Voice rest', 'detail' => 'After a long day of talking, singing or cheering, quiet time lets small swellings on the folds settle.'],
            ['icon' => 'lungs', 'title' => 'Good breathing and posture', 'detail' => 'Standing tall and breathing from the diaphragm gives the voice steady air power without straining the throat.'],
            ['icon' => 'shield', 'title' => 'Clean, moist air', 'detail' => 'Smoke, dust and very dry air dry out and irritate the lining; wear a mask in dusty places, and breathing in steam can soothe a hoarse throat.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Tobacco smoke passes straight over the vocal folds, swelling them and causing most cancers of the larynx.'],
            ['icon' => 'mic-off', 'title' => 'Shouting and screaming', 'detail' => 'Repeated forceful use makes the folds bang together, causing bruising, swelling and eventually nodules.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'Dries the lining, and together with smoking multiplies the risk of laryngeal cancer.'],
            ['icon' => 'alert', 'title' => 'Acid reflux', 'detail' => 'Stomach acid rising up the oesophagus can reach the larynx and irritate it from below, causing hoarseness and throat clearing.'],
            ['icon' => 'dna', 'title' => 'Infections', 'detail' => 'Cold and flu viruses inflame the lining and cause laryngitis; a few bacteria can swell the epiglottis dangerously.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The brainstem sends signals down the vagus nerve and its recurrent laryngeal branches, telling my muscles to open for a breath or close for a word.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'mechanical', 'message' => 'The lungs push air up the windpipe, and that stream of air is the power that makes my vocal folds vibrate.'],
            ['partner' => 'Tongue', 'organ' => 'tongue', 'channel' => 'mechanical', 'message' => 'When the tongue pushes food to the back of the mouth, I rise, close my folds and tip my epiglottis so the food goes past me.'],
            ['partner' => 'Oesophagus', 'organ' => 'esophagus', 'channel' => 'mechanical', 'message' => 'As I shut and rise during a swallow, the top of the oesophagus behind me opens to receive the food.'],
            ['partner' => 'Testes', 'organ' => 'testes', 'channel' => 'hormone', 'message' => 'At puberty, testosterone from the testes makes my vocal folds grow longer and thicker, so a boy’s voice drops by about an octave.'],
        ],
        'narration' => 'I am your larynx, your voice box, sitting at the top of your windpipe. Put your fingers on '
            .'the front of your neck and hum — that buzz is me. Inside me are two vocal folds. When you breathe, I pull '
            .'them wide open; when you speak, I bring them together and let the air from your lungs make them vibrate '
            .'more than a hundred times a second. Every time you swallow, I jump upwards and slam my doors shut so '
            .'food cannot slip into your lungs. I work hard all day, so be kind to me: drink plenty of water, speak '
            .'instead of shouting, and keep smoke far away from me.',
        'daily_numbers' => [
            ['label' => 'Swallows I guard', 'value' => 'About 500–700 a day'],
            ['label' => 'Breaths passing through me', 'value' => 'About 20,000 a day'],
            ['label' => 'Air that flows past my folds', 'value' => 'About 10,000 litres a day'],
            ['label' => 'Vocal fold vibrations while talking', 'value' => 'About 100–250 every second'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'laryngitis',
            'name' => 'Laryngitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Inflammation of the larynx. The vocal folds become red and swollen, so they cannot vibrate '
                .'normally and the voice turns hoarse or disappears.',
            'causes' => [
                'Viral infections such as colds and flu',
                'Overusing the voice by shouting, cheering or singing for long periods',
                'Acid reflux reaching the larynx',
                'Smoking and breathing in dust or fumes',
            ],
            'signs' => [
                'A hoarse, weak or lost voice',
                'A sore, scratchy or dry throat',
                'A tickly, dry cough and the urge to clear the throat',
            ],
            'prevention' => [
                'Rest your voice and avoid whispering, which also strains the folds',
                'Drink plenty of water',
                'Wash your hands to avoid catching colds',
                'See a doctor if hoarseness lasts more than three weeks',
            ],
        ],
        [
            'slug' => 'vocal-fold-nodules',
            'name' => 'Vocal fold nodules',
            'category' => 'lifestyle',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.7,
            'target_structure' => 'larynx__vocal-folds',
            'summary' => 'Small, hard, callus-like bumps that form on both vocal folds where they strike each other '
                .'hardest. The folds can no longer close fully, so the voice sounds rough and breathy.',
            'causes' => [
                'Frequent shouting or screaming',
                'Singing or speaking loudly for long periods without training or rest',
                'Talking over loud noise, as teachers, coaches and street vendors often must',
            ],
            'signs' => [
                'A hoarse, rough or breathy voice that does not clear up',
                'A voice that tires quickly or cracks',
                'Difficulty reaching high notes when singing',
            ],
            'prevention' => [
                'Use a microphone or move closer instead of raising your voice',
                'Warm up before singing and rest your voice afterwards',
                'Drink water regularly',
                'Voice therapy with a speech therapist can reverse early nodules',
            ],
        ],
        [
            'slug' => 'laryngeal-cancer',
            'name' => 'Cancer of the larynx',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.75,
            'target_structure' => 'larynx__vocal-folds',
            'summary' => 'A malignant growth, usually starting in the lining of the vocal folds. Because even a small '
                .'growth changes the voice, it is often found early, when treatment works best.',
            'causes' => [
                'Smoking or chewing tobacco — the main cause',
                'Heavy drinking, especially together with smoking',
                'Long exposure to fumes and dust at work, such as asbestos',
                'Infection with some types of human papillomavirus (HPV)',
            ],
            'signs' => [
                'Hoarseness that lasts more than three weeks',
                'Pain or difficulty when swallowing',
                'A lump in the neck',
                'Noisy breathing or a cough that will not go away',
            ],
            'prevention' => [
                'Never start using tobacco, in any form',
                'Keep alcohol low or avoid it',
                'Use protective masks where there is dust or chemical fumes',
                'See a doctor promptly about hoarseness that lasts more than three weeks',
            ],
        ],
        [
            'slug' => 'epiglottitis',
            'name' => 'Epiglottitis',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.7,
            'target_structure' => 'larynx__epiglottis',
            'summary' => 'A bacterial infection that makes the epiglottis swell rapidly. The swollen flap can block the '
                .'airway within hours, so it is a medical emergency.',
            'causes' => [
                'Infection with Haemophilus influenzae type b (Hib) bacteria, mostly in unvaccinated children',
                'Other bacteria such as streptococci',
                'Rarely, burns from very hot drinks',
            ],
            'signs' => [
                'A very sore throat and high fever that come on quickly',
                'Drooling and difficulty swallowing',
                'A muffled voice and harsh, noisy breathing',
                'Sitting upright and leaning forward to breathe',
            ],
            'prevention' => [
                'Make sure children receive the Hib vaccine in their routine immunisations',
                'Seek emergency help at once; do not try to look down the throat or make the person lie down',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'larynx-voice-and-airway-guard',
            'title' => 'The Larynx: Voice Box and Airway Guard',
            'description' => 'Find the cartilages and muscles of the larynx and discover how the same small organ lets you speak and stops you choking.',
            'objective' => 'Identify the main parts of the larynx and explain how it produces sound and protects the airway during swallowing.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Every word you say and every mouthful you swallow depends on a small box of cartilage in your neck. In this lesson you will take the larynx apart and see how it switches between breathing, speaking and swallowing.',
                        'outcomes' => [
                            'Find the epiglottis, the thyroid, cricoid and arytenoid cartilages, the vocal folds and the hyoid bone.',
                            'Explain how the vocal folds make sound and how pitch is changed.',
                            'Describe how the larynx closes the airway when you swallow.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The framework',
                    'payload' => [
                        'instruction' => 'Find the hyoid bone at the top, the large thyroid cartilage with its Adam’s apple, the ring-shaped cricoid cartilage below it, and the leaf-like epiglottis sticking up at the back.',
                        'structures' => ['hyoid-bone', 'thyroid-cartilage', 'cricoid-cartilage', 'epiglottis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The moving parts',
                    'payload' => [
                        'instruction' => 'Now look inside and behind. Find the vocal folds, the small arytenoid cartilages they attach to, the posterior crico-arytenoid muscles that open them, and the cricothyroid muscles that tighten them.',
                        'structures' => ['vocal-folds', 'arytenoid-cartilages', 'posterior-cricoarytenoid-muscles', 'cricothyroid-muscles'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Breathe, speak, swallow',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'A frame of cartilage',
                                'body' => 'The larynx hangs from the hyoid bone. The thyroid cartilage forms a shield at the front, the cricoid forms a complete ring underneath, and the two arytenoids sit on the back of the cricoid. Membranes and ligaments hold them together while letting them move.',
                            ],
                            [
                                'heading' => 'Breathing: doors open',
                                'body' => 'The posterior crico-arytenoid muscles swivel the arytenoids outwards, swinging the vocal folds apart into a V-shape. They are the only muscles that do this, so the airway depends on them with every breath.',
                            ],
                            [
                                'heading' => 'Speaking: doors buzzing',
                                'body' => 'Other muscles bring the folds together. Air from the lungs builds up underneath until it forces a gap, the folds spring back, and the cycle repeats over a hundred times a second. The cricothyroid muscles tilt the thyroid cartilage to stretch the folds: tighter folds give a higher pitch.',
                            ],
                            [
                                'heading' => 'Swallowing: doors shut',
                                'body' => 'When you swallow, the larynx is pulled up and forwards, the epiglottis tips back over the entrance, and the vocal folds close tightly. Food slides past into the oesophagus. This is why you cannot breathe and swallow at the same moment.',
                            ],
                            [
                                'heading' => 'Growing up',
                                'body' => 'At puberty the larynx grows, much more in boys, because testosterone lengthens and thickens the vocal folds. Longer, heavier folds vibrate more slowly, so the voice deepens — and while the muscles adjust, it may crack.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a swallow',
                    'payload' => [
                        'instruction' => 'Select the structures in the order they act when you swallow: first the bone that is pulled upwards, then the flap that tips over the entrance, then the folds that shut inside.',
                        'structures' => ['hyoid-bone', 'epiglottis', 'vocal-folds'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which muscles are the only ones that pull the vocal folds apart to open the airway?',
                        'reference' => 'larynx-voice-and-airway-guard.opening-muscles',
                    ],
                    'question' => [
                        'explanation' => 'The posterior crico-arytenoid muscles swivel the arytenoid cartilages outwards and open the glottis. Every other intrinsic muscle closes or tightens the folds, which is why damage to the nerve supplying these muscles can threaten breathing.',
                        'options' => [
                            ['value' => 'cricothyroid', 'label' => 'The cricothyroid muscles'],
                            ['value' => 'posterior-cricoarytenoid', 'label' => 'The posterior crico-arytenoid muscles', 'correct' => true],
                            ['value' => 'thyroarytenoid', 'label' => 'The thyro-arytenoid muscles'],
                            ['value' => 'tongue', 'label' => 'The muscles of the tongue'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'After cheering at a cricket match all afternoon, a student wakes up with almost no voice. Using what you have learned about the vocal folds, explain what has happened and what would help them recover.',
                        'placeholder' => 'What happens to folds that have been slammed together thousands of times?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'larynx.spatial.epiglottis',
            'type' => 'spatial',
            'question' => 'Find the leaf-shaped flap of cartilage that tips over the entrance of the larynx when you swallow.',
            'answer' => 'epiglottis',
            'difficulty' => 1,
            'explanation' => 'The epiglottis stands up behind the root of the tongue and folds back over the laryngeal entrance during swallowing, helping to keep food out of the airway.',
            'metadata' => ['hint' => 'Look at the top of the larynx, towards the back.'],
        ],
        [
            'key' => 'larynx.spatial.thyroid-cartilage',
            'type' => 'spatial',
            'question' => 'Find the large shield-shaped cartilage that forms the Adam’s apple.',
            'answer' => 'thyroid-cartilage',
            'difficulty' => 1,
            'explanation' => 'The thyroid cartilage is the largest cartilage of the larynx. Its two plates meet at the front to form the laryngeal prominence, the Adam’s apple.',
        ],
        [
            'key' => 'larynx.spatial.cricoid-cartilage',
            'type' => 'spatial',
            'question' => 'Find the only complete ring of cartilage in the airway, on which the rest of the larynx sits.',
            'answer' => 'cricoid-cartilage',
            'difficulty' => 2,
            'explanation' => 'The cricoid cartilage is shaped like a signet ring. It lies below the thyroid cartilage and joins the larynx to the windpipe.',
        ],
        [
            'key' => 'larynx.spatial.hyoid-bone',
            'type' => 'spatial',
            'question' => 'Find the U-shaped bone that the larynx hangs from and which forms no joint with any other bone.',
            'answer' => 'hyoid-bone',
            'difficulty' => 2,
            'explanation' => 'The hyoid bone is held in place only by muscles and ligaments. The larynx hangs from it by the thyrohyoid membrane.',
        ],
        [
            'key' => 'larynx.spatial.posterior-cricoarytenoid',
            'type' => 'spatial',
            'question' => 'Find the muscles on the back of the larynx that pull the vocal folds apart for breathing.',
            'answer' => 'posterior-cricoarytenoid-muscles',
            'difficulty' => 3,
            'explanation' => 'The posterior crico-arytenoid muscles lie on the back of the cricoid cartilage. They are the only muscles that open the glottis.',
            'metadata' => ['hint' => 'Turn the larynx round to look at its back surface.'],
        ],
        [
            'key' => 'larynx.mcq.voice-source',
            'type' => 'mcq',
            'question' => 'Which structure vibrates to produce the sound of your voice?',
            'difficulty' => 1,
            'explanation' => 'The vocal folds vibrate as air from the lungs passes between them. The tongue, lips and mouth then shape the sound into words.',
            'options' => [
                ['value' => 'epiglottis', 'label' => 'The epiglottis'],
                ['value' => 'vocal-folds', 'label' => 'The vocal folds', 'correct' => true],
                ['value' => 'hyoid', 'label' => 'The hyoid bone'],
                ['value' => 'cricoid', 'label' => 'The cricoid cartilage'],
            ],
        ],
        [
            'key' => 'larynx.mcq.epiglottis-job',
            'type' => 'mcq',
            'question' => 'What is the main job of the epiglottis?',
            'difficulty' => 1,
            'explanation' => 'The epiglottis tips back over the entrance of the larynx during swallowing, helping to direct food and drink into the oesophagus instead of the airway.',
            'options' => [
                ['value' => 'cover', 'label' => 'To cover the entrance of the larynx when you swallow', 'correct' => true],
                ['value' => 'sound', 'label' => 'To produce the sound of the voice'],
                ['value' => 'taste', 'label' => 'To taste food'],
                ['value' => 'warm', 'label' => 'To warm the air you breathe'],
            ],
        ],
        [
            'key' => 'larynx.mcq.pitch',
            'type' => 'mcq',
            'question' => 'How does the larynx produce a higher-pitched note?',
            'difficulty' => 2,
            'explanation' => 'The cricothyroid muscles tilt the thyroid cartilage forwards, stretching the vocal folds. Tighter, thinner folds vibrate faster and give a higher pitch; more air pressure makes the sound louder, not higher.',
            'options' => [
                ['value' => 'more-air', 'label' => 'By pushing more air through the same folds'],
                ['value' => 'stretch', 'label' => 'By stretching the vocal folds so they are tighter', 'correct' => true],
                ['value' => 'epiglottis', 'label' => 'By closing the epiglottis'],
                ['value' => 'lower', 'label' => 'By lowering the larynx in the neck'],
            ],
        ],
        [
            'key' => 'larynx.mcq.nerve',
            'type' => 'mcq',
            'question' => 'Most of the muscles inside the larynx are supplied by which nerve?',
            'difficulty' => 3,
            'explanation' => 'The recurrent laryngeal nerve, a branch of the vagus nerve, supplies every intrinsic muscle except the cricothyroid. Damage to it, for example during thyroid surgery, can cause a hoarse voice.',
            'options' => [
                ['value' => 'phrenic', 'label' => 'The phrenic nerve'],
                ['value' => 'facial', 'label' => 'The facial nerve'],
                ['value' => 'recurrent-laryngeal', 'label' => 'The recurrent laryngeal branch of the vagus nerve', 'correct' => true],
                ['value' => 'olfactory', 'label' => 'The olfactory nerve'],
            ],
        ],
        [
            'key' => 'larynx.mcq.scenario-cheering',
            'type' => 'mcq',
            'question' => 'A 16-year-old shouted and sang at a football match all afternoon. The next morning her voice is hoarse and weak, but she feels otherwise well. What is the most likely cause, and the best advice?',
            'difficulty' => 2,
            'explanation' => 'Hours of forceful voice use bruise and swell the vocal folds, a short-lived laryngitis. Resting the voice and drinking water usually lets it recover in a few days. Whispering strains the folds too, so it does not help.',
            'options' => [
                ['value' => 'overuse', 'label' => 'Swollen vocal folds from overuse; rest her voice and drink water', 'correct' => true],
                ['value' => 'cancer', 'label' => 'Cancer of the larynx; she needs an operation today'],
                ['value' => 'whisper', 'label' => 'A blocked nose; she should whisper for a week'],
                ['value' => 'broken', 'label' => 'A broken hyoid bone; she needs a neck brace'],
            ],
        ],
        [
            'key' => 'larynx.mcq.scenario-hoarse-smoker',
            'type' => 'mcq',
            'question' => 'A 60-year-old man who has smoked for 40 years has had a hoarse voice for five weeks. He has no cold. What should he do?',
            'difficulty' => 3,
            'explanation' => 'Hoarseness lasting more than three weeks, especially in a smoker, must be checked by a doctor, who can look at the vocal folds with a small camera. Cancer of the larynx found at this stage is often curable.',
            'options' => [
                ['value' => 'wait', 'label' => 'Wait another few months; hoarseness is always harmless'],
                ['value' => 'doctor', 'label' => 'See a doctor soon to have his larynx examined', 'correct' => true],
                ['value' => 'shout', 'label' => 'Exercise his voice by shouting to strengthen it'],
                ['value' => 'sweets', 'label' => 'Suck throat sweets and smoke fewer cigarettes'],
            ],
        ],
        [
            'key' => 'larynx.short.adams-apple',
            'type' => 'short_answer',
            'question' => 'What is the everyday name for the laryngeal prominence, the ridge at the front of the thyroid cartilage?',
            'difficulty' => 1,
            'explanation' => 'The Adam’s apple. It becomes more prominent in boys at puberty, as the larynx grows.',
            'metadata' => [
                'rubric' => ['accepted' => ['adam']],
            ],
        ],
        [
            'key' => 'larynx.short.epiglottis',
            'type' => 'short_answer',
            'question' => 'Name the flap of cartilage that folds over the entrance of the larynx during swallowing.',
            'difficulty' => 2,
            'explanation' => 'The epiglottis, a leaf-shaped flap of elastic cartilage behind the root of the tongue.',
            'metadata' => [
                'rubric' => ['accepted' => ['epiglott']],
                'hint' => 'Its name means “upon the glottis”.',
            ],
        ],
    ],

];

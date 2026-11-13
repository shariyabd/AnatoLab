<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Oesophagus — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the six A1-MAP-VISCERA wrote into
| public/models/bp3d/organs/esophagus.glb (scripts/bp3d/map/viscera.json).
| The sphincter and part boundaries are illustrative planar cuts of the single
| BodyParts3D oesophagus element, set at landmark heights (cricoid, T1, hiatus).
*/

return [

    'organ' => [
        'name' => 'Oesophagus',
        'scientific_name' => 'Oesophagus',
        'system' => 'digestive',
        'tagline' => 'The one-way food pipe',
        'description' => 'A muscular tube about 25 cm long that carries food and drink from the throat to the '
            .'stomach. It runs down behind the windpipe and the heart, passes through the diaphragm, and moves '
            .'every swallow along with waves of muscle called peristalsis.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'From the neck (level of C6) through the chest to the stomach (level of T11)'],
            ['icon' => 'ruler', 'label' => 'Length', 'value' => 'About 25 cm in an adult, and about 2 cm wide when a mouthful stretches it'],
            ['icon' => 'clock', 'label' => 'Journey time', 'value' => 'About 8 seconds for a mouthful of food; liquids are faster'],
            ['icon' => 'activity', 'label' => 'Swallows', 'value' => 'Around 500–700 a day, including while you sleep'],
            ['icon' => 'layers', 'label' => 'Muscle', 'value' => 'Skeletal muscle in the upper third, smooth muscle in the lower third, a mix in between'],
            ['icon' => 'shield', 'label' => 'Lining', 'value' => 'Tough, many-layered squamous epithelium, like the inside of the cheek'],
        ],
        'did_you_know' => 'Swallowing does not rely on gravity. Peristalsis is strong enough to push food "uphill", '
            .'which is why astronauts can eat in orbit and you could swallow a drink while standing on your head.',
        'medical_importance' => 'Heartburn from acid reflux is one of the most common digestive complaints. When it '
            .'happens often it inflames the lining, and after years it can change the cells (Barrett’s oesophagus), '
            .'which raises the risk of cancer. Oesophageal cancer is common in Bangladesh and much of Asia, where it '
            .'is linked to smoking, chewing tobacco and betel quid, alcohol and very hot drinks. Food that sticks on '
            .'the way down is always a reason to see a doctor.',
        'accent_color' => '#c07a62',
    ],

    'structures' => [
        [
            'slug' => 'upper-sphincter',
            'name' => 'Upper oesophageal sphincter',
            'taTerm' => null,
            'node' => 'esophagus__upper-sphincter',
            'description' => 'A ring of muscle at the very top of the oesophagus, formed mainly by the cricopharyngeus muscle.',
            'function' => 'Stays closed between swallows so that air does not enter the oesophagus each time you breathe, '
                .'and relaxes for less than a second to let each swallow through.',
            'location' => 'At the top of the oesophagus, behind the cricoid cartilage of the larynx, at about the level of the sixth cervical vertebra.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cervical-part',
            'name' => 'Cervical part',
            'taTerm' => 'Pars cervicalis oesophagi',
            'node' => 'esophagus__cervical-part',
            'description' => 'The short first section of the oesophagus, in the lower neck.',
            'function' => 'Carries each swallow from the throat into the chest. Its wall is mostly skeletal muscle, '
                .'worked automatically by the swallowing reflex.',
            'location' => 'In the lower neck, behind the trachea and in front of the vertebral column, from C6 down to the top of the chest at T1.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'thoracic-part',
            'name' => 'Thoracic part',
            'taTerm' => 'Pars thoracica oesophagi',
            'node' => 'esophagus__thoracic-part',
            'description' => 'The longest section of the oesophagus, running down through the chest.',
            'function' => 'Moves food down with waves of peristalsis, even against gravity. Along its length the wall '
                .'changes from skeletal muscle to smooth muscle.',
            'location' => 'In the back of the chest (the posterior mediastinum), behind the trachea, the left main bronchus '
                .'and the left atrium of the heart, and in front of the thoracic vertebrae.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'abdominal-part',
            'name' => 'Abdominal part',
            'taTerm' => 'Pars abdominalis oesophagi',
            'node' => 'esophagus__abdominal-part',
            'description' => 'The last short stretch of the oesophagus, only 1–2.5 cm long, below the diaphragm.',
            'function' => 'Leads into the stomach. Pressure inside the abdomen squeezes this short segment, which helps '
                .'keep stomach acid from flowing back up.',
            'location' => 'Just below the oesophageal opening (hiatus) of the diaphragm, joining the cardia of the stomach at about the level of T11.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lower-sphincter',
            'name' => 'Lower oesophageal sphincter',
            'taTerm' => null,
            'node' => 'esophagus__lower-sphincter',
            'description' => 'A zone of thickened smooth muscle at the lower end of the oesophagus, where it meets the stomach.',
            'function' => 'Stays closed to keep stomach acid out of the oesophagus and relaxes when a swallow arrives. '
                .'When it is weak or relaxes too often, acid rises and you feel heartburn.',
            'location' => 'At the junction with the stomach, at the level of the diaphragm, whose muscle wraps around it like an outer clip.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'oesophageal-arteries',
            'name' => 'Oesophageal arteries',
            'taTerm' => 'Rami oesophageales',
            'node' => 'esophagus__oesophageal-arteries',
            'description' => 'Small arteries that bring blood to the wall of the oesophagus along its length.',
            'function' => 'Supply oxygen-rich blood. The neck part is fed by the inferior thyroid arteries, the chest part '
                .'by short branches straight from the aorta, and the abdominal part by the left gastric artery.',
            'location' => 'Along the thoracic part, where short branches leave the front of the descending thoracic aorta to reach the oesophagus.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'When you swallow, your tongue pushes the chewed food, now a soft ball called a bolus, back into '
            .'the throat. A reflex run by the brainstem then takes over: the soft palate seals off the nose, the '
            .'epiglottis folds over the windpipe, and the upper oesophageal sphincter relaxes for a moment to let the '
            .'bolus in. Next, a wave of muscle contraction called peristalsis sweeps down the tube. The circular muscle '
            .'squeezes behind the bolus while the muscle just ahead relaxes, so the food is pushed along like toothpaste '
            .'squeezed from a tube. The trip takes about eight seconds and works even upside down. Mucus from small glands '
            .'in the wall keeps the passage slippery. At the bottom, the lower oesophageal sphincter relaxes just before '
            .'the wave arrives, lets the bolus into the stomach and then closes firmly again. The diaphragm wraps around '
            .'this point like an extra clip, so stomach acid stays where it belongs. The oesophagus digests and absorbs '
            .'nothing: its job is safe, one-way delivery.',
        'needs' => [
            ['icon' => 'hourglass', 'title' => 'Slow, careful eating', 'detail' => 'Small mouthfuls, chewed well, slide down easily and are far less likely to stick or make you choke.'],
            ['icon' => 'droplet', 'title' => 'Water with meals', 'detail' => 'Sips of water help dry food move down and wash any acid that has risen back into the stomach.'],
            ['icon' => 'clock', 'title' => 'Time before lying down', 'detail' => 'Waiting two to three hours after a meal before bed lets the stomach empty, so acid is less likely to rise.'],
            ['icon' => 'weight', 'title' => 'A healthy body weight', 'detail' => 'Extra fat around the waist presses on the stomach and pushes acid up past the lower sphincter.'],
            ['icon' => 'heart', 'title' => 'Plenty of fruit and vegetables', 'detail' => 'A diet rich in fresh fruit and vegetables is linked with a lower risk of oesophageal cancer.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking and chewing tobacco', 'detail' => 'Cigarettes, bidis, zarda, gul and betel quid with tobacco damage the lining and are major causes of oesophageal cancer.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'Irritates the lining, loosens the lower sphincter, and together with tobacco multiplies the risk of cancer.'],
            ['icon' => 'alert', 'title' => 'Very hot drinks', 'detail' => 'Tea or other drinks taken scalding hot, above about 65 °C, injure the lining again and again and raise the risk of cancer.'],
            ['icon' => 'weight', 'title' => 'Large, fatty late-night meals', 'detail' => 'A very full stomach, followed by lying down, forces acid up into the oesophagus.'],
            ['icon' => 'zap', 'title' => 'Tablets swallowed dry', 'detail' => 'Some tablets, including certain antibiotics and painkillers, can stick and burn the lining if taken without water or just before lying down.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The swallowing centre in the brainstem sends signals down the vagus nerve, telling my muscle when to start each wave of peristalsis.'],
            ['partner' => 'Tongue', 'organ' => 'tongue', 'channel' => 'mechanical', 'message' => 'The tongue pushes each chewed bolus to the back of the throat, and that push sets off my swallowing reflex.'],
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'mechanical', 'message' => 'My lower sphincter opens to let each swallow into the stomach, then closes tight so its acid cannot splash back up into me.'],
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'mechanical', 'message' => 'Where I pass through the diaphragm, its muscle pinches around me like a clip and squeezes harder each time you breathe in, helping to hold acid down.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'Some veins from my lower end drain into the portal vein on its way to the liver. If liver scarring blocks that route, my veins swell into fragile varices.'],
        ],
        'narration' => 'I am your oesophagus, a muscular tube about twenty-five centimetres long that runs from your '
            .'throat to your stomach, tucked behind your windpipe and your heart. You hardly ever notice me, yet I work '
            .'hundreds of times a day. Each time you swallow, I tighten behind the mouthful and relax in front of it, '
            .'sending a wave down my whole length in about eight seconds. I can even do it while you hang upside down. '
            .'At my lower end, a ring of muscle opens to let food into your stomach and then shuts to keep its acid out. '
            .'Scalding tea, tobacco, alcohol and heavy late meals are hard on me. So here is my tip: let hot drinks cool '
            .'for a few minutes, and wait two hours after eating before you lie down.',
        'daily_numbers' => [
            ['label' => 'Swallows', 'value' => 'About 500–700 a day'],
            ['label' => 'Time for a mouthful to reach the stomach', 'value' => 'About 8 seconds'],
            ['label' => 'Speed of the peristaltic wave', 'value' => 'About 2–4 cm per second'],
            ['label' => 'Pause of the upper sphincter per swallow', 'value' => 'Less than 1 second'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'reflux-oesophagitis',
            'name' => 'Acid reflux and oesophagitis',
            'category' => 'lifestyle',
            'visual_preset' => 'inflammation',
            'intensity' => 0.8,
            'target_structure' => 'esophagus__lower-sphincter',
            'summary' => 'When the lower oesophageal sphincter lets stomach acid flow back up again and again, the lining of '
                .'the lower oesophagus becomes red, swollen and sore. Frequent reflux is called gastro-oesophageal '
                .'reflux disease (GORD).',
            'causes' => [
                'A weak lower oesophageal sphincter, or one that relaxes too often',
                'Large or fatty meals, especially late at night',
                'Being overweight, which presses on the stomach',
                'Smoking and alcohol',
                'A hiatus hernia, where part of the stomach slides up through the diaphragm',
            ],
            'signs' => [
                'Heartburn: a burning feeling behind the breastbone after eating or when lying down',
                'A sour or bitter taste as acid comes up into the mouth',
                'Pain or difficulty when swallowing',
                'A long-lasting cough or a hoarse voice',
            ],
            'prevention' => [
                'Eat smaller meals and finish eating two to three hours before bed',
                'Keep to a healthy weight',
                'Do not smoke, and avoid alcohol',
                'Raise the head of the bed if symptoms come at night',
                'See a doctor if heartburn happens more than twice a week',
            ],
        ],
        [
            'slug' => 'barretts-oesophagus',
            'name' => 'Barrett’s oesophagus',
            'category' => 'disease',
            'visual_preset' => 'discolouration',
            'intensity' => 0.7,
            'target_structure' => 'esophagus__abdominal-part',
            'summary' => 'After years of acid reflux, the flat cells lining the lower oesophagus are replaced by a different, '
                .'more acid-resistant type that looks salmon-pink. The change itself does not hurt, but it raises the '
                .'risk of oesophageal cancer, so it is watched with regular check-ups.',
            'causes' => [
                'Long-term acid reflux that is not treated',
                'Smoking',
                'Obesity, especially fat around the waist',
            ],
            'signs' => [
                'Often no symptoms of its own',
                'Heartburn and acid coming up into the mouth for many years',
                'It is usually found during a camera test (endoscopy) done for reflux',
            ],
            'prevention' => [
                'Get frequent heartburn checked and treated early instead of putting up with it',
                'Stop smoking and keep a healthy weight',
                'Follow the check-up plan a doctor recommends',
            ],
        ],
        [
            'slug' => 'oesophageal-cancer',
            'name' => 'Oesophageal cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.8,
            'target_structure' => 'esophagus__thoracic-part',
            'summary' => 'A malignant growth in the wall of the oesophagus. In Bangladesh and much of Asia it usually starts '
                .'in the flat lining cells of the middle part of the tube; in some other countries it more often starts '
                .'at the lower end after years of reflux. As it grows it narrows the tube, so food begins to stick.',
            'causes' => [
                'Smoking and chewing tobacco, including betel quid with zarda and gul',
                'Drinking alcohol',
                'Very hot drinks taken regularly',
                'A diet low in fresh fruit and vegetables',
                'Long-term acid reflux and Barrett’s oesophagus',
            ],
            'signs' => [
                'Food sticking on the way down, first solids and later even liquids',
                'Losing weight without trying',
                'Pain or discomfort behind the breastbone',
                'A hoarse voice or a cough that does not go away',
            ],
            'prevention' => [
                'Never start smoking or chewing tobacco, betel quid or gul, and get help to quit',
                'Avoid alcohol',
                'Let hot tea and other drinks cool for a few minutes before sipping',
                'Eat plenty of fresh fruit and vegetables',
                'See a doctor promptly about any difficulty swallowing',
            ],
        ],
        [
            'slug' => 'oesophageal-varices',
            'name' => 'Oesophageal varices',
            'category' => 'disease',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.75,
            'target_structure' => 'esophagus__abdominal-part',
            'summary' => 'Swollen, thin-walled veins in the lower oesophagus. They form when scarring of the liver '
                .'(cirrhosis) blocks blood flowing through the portal vein, so blood takes a detour through the small '
                .'veins of the oesophagus. They can burst and bleed heavily.',
            'causes' => [
                'Cirrhosis of the liver, from long-term hepatitis B or C, heavy drinking or fatty liver disease',
                'Anything else that blocks the portal vein',
            ],
            'signs' => [
                'No symptoms until they bleed',
                'Vomiting a large amount of blood, which is a medical emergency',
                'Black, tarry stools',
                'Signs of liver disease, such as yellow eyes (jaundice) and a swollen abdomen',
            ],
            'prevention' => [
                'Get vaccinated against hepatitis B',
                'Protect the liver by avoiding alcohol and keeping a healthy weight',
                'People with cirrhosis need regular check-ups so varices can be found and treated before they bleed',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'oesophagus-one-swallow-top-to-bottom',
            'title' => 'The Oesophagus: One Swallow, Top to Bottom',
            'description' => 'Follow a mouthful from the throat to the stomach and find out how two sphincters and a wave of muscle keep food moving one way.',
            'objective' => 'Identify the parts of the oesophagus and explain how peristalsis and the two sphincters move food safely into the stomach.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The oesophagus looks like a plain tube, but it is a carefully controlled delivery system. It has a gate at each end and a wall that squeezes food along in a single direction.',
                        'outcomes' => [
                            'Find the upper sphincter, the cervical, thoracic and abdominal parts, and the lower sphincter.',
                            'Explain how peristalsis moves a bolus, even against gravity.',
                            'Describe what the lower sphincter does and what happens when it fails.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the top of the tube',
                    'payload' => [
                        'instruction' => 'Rotate the model so you are looking from the front. Find the upper oesophageal sphincter at the very top, then the short cervical part below it in the neck.',
                        'structures' => ['upper-sphincter', 'cervical-part'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Follow it through the chest',
                    'payload' => [
                        'instruction' => 'Follow the tube down. Find the long thoracic part and the small oesophageal arteries beside it, then the short abdominal part and the lower oesophageal sphincter where the tube meets the stomach.',
                        'structures' => ['thoracic-part', 'oesophageal-arteries', 'abdominal-part', 'lower-sphincter'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Gate, wave, gate',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'The swallowing reflex',
                                'body' => 'You choose when to swallow, but once the tongue pushes a bolus into the throat, a reflex in the brainstem takes over. The soft palate closes the nose, the epiglottis covers the windpipe, and the upper sphincter opens for less than a second.',
                            ],
                            [
                                'heading' => 'Peristalsis',
                                'body' => 'A ring of contraction forms just above the bolus while the muscle below it relaxes. The ring travels down at about 2–4 cm per second, pushing the bolus ahead of it. Because the muscle does the work, you can swallow lying down or even upside down.',
                            ],
                            [
                                'heading' => 'The lower gate',
                                'body' => 'The lower oesophageal sphincter stays closed most of the time. It relaxes just before a wave arrives, lets the bolus into the stomach, and closes again. The diaphragm, which the oesophagus passes through, squeezes around it and adds to the seal.',
                            ],
                            [
                                'heading' => 'When the gate leaks',
                                'body' => 'If the lower sphincter is weak or relaxes too often, acid from the stomach rises into the oesophagus. Its lining is not built for acid, so it burns: this is heartburn. Big late meals, lying down soon after eating, extra weight, smoking and alcohol all make it more likely.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Trace a swallow',
                    'payload' => [
                        'instruction' => 'Select the parts in the order a swallowed mouthful passes through them, from the throat to the stomach.',
                        'structures' => ['upper-sphincter', 'cervical-part', 'thoracic-part', 'abdominal-part', 'lower-sphincter'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What does the lower oesophageal sphincter do between swallows?',
                        'reference' => 'oesophagus-one-swallow-top-to-bottom.lower-sphincter',
                    ],
                    'question' => [
                        'explanation' => 'Between swallows the lower oesophageal sphincter stays closed, helped by the diaphragm around it, so acid from the stomach cannot rise into the oesophagus. It relaxes only when a wave of peristalsis brings food down.',
                        'options' => [
                            ['value' => 'stays-closed', 'label' => 'It stays closed to keep stomach acid out', 'correct' => true],
                            ['value' => 'stays-open', 'label' => 'It stays open so food can fall into the stomach'],
                            ['value' => 'digests', 'label' => 'It releases enzymes to digest food'],
                            ['value' => 'absorbs', 'label' => 'It absorbs water from the food'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Rahim eats a large dinner late at night and lies down straight away. He often wakes with a burning pain behind his breastbone. Using what you know about the lower oesophageal sphincter and the diaphragm, explain what is happening and suggest two changes that could help.',
                        'placeholder' => 'Think about which way acid can move when he lies flat with a full stomach.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'esophagus.spatial.upper-sphincter',
            'type' => 'spatial',
            'question' => 'Find the ring of muscle at the top of the oesophagus that stays closed between swallows so you do not swallow air with every breath.',
            'answer' => 'upper-sphincter',
            'difficulty' => 2,
            'explanation' => 'The upper oesophageal sphincter, formed mainly by the cricopharyngeus muscle, sits behind the cricoid cartilage at about C6. It opens for less than a second with each swallow.',
            'metadata' => ['hint' => 'Look at the very top of the tube, in the neck.'],
        ],
        [
            'key' => 'esophagus.spatial.thoracic-part',
            'type' => 'spatial',
            'question' => 'Find the longest part of the oesophagus, which runs through the chest behind the windpipe and the heart.',
            'answer' => 'thoracic-part',
            'difficulty' => 1,
            'explanation' => 'The thoracic part runs through the back of the chest, behind the trachea, the left main bronchus and the left atrium, down to the diaphragm.',
        ],
        [
            'key' => 'esophagus.spatial.lower-sphincter',
            'type' => 'spatial',
            'question' => 'Find the zone of muscle at the lower end of the oesophagus that keeps stomach acid from rising — the part that fails in heartburn.',
            'answer' => 'lower-sphincter',
            'difficulty' => 1,
            'explanation' => 'The lower oesophageal sphincter sits where the oesophagus meets the stomach, at the level of the diaphragm. When it lets acid through, the lining above it burns.',
        ],
        [
            'key' => 'esophagus.spatial.arteries',
            'type' => 'spatial',
            'question' => 'Find the small vessels that bring blood to the wall of the oesophagus, most of them branching straight from the aorta in the chest.',
            'answer' => 'oesophageal-arteries',
            'difficulty' => 3,
            'explanation' => 'The oesophageal arteries are short branches of the descending thoracic aorta. The neck part also gets blood from the inferior thyroid arteries, and the abdominal part from the left gastric artery.',
            'metadata' => ['hint' => 'Look for thin vessels beside the part of the tube that lies in the chest.'],
        ],
        [
            'key' => 'esophagus.mcq.peristalsis',
            'type' => 'mcq',
            'question' => 'What is the name of the wave of muscle contraction that pushes food along the oesophagus?',
            'difficulty' => 1,
            'explanation' => 'Peristalsis: a ring of contraction behind the bolus and relaxation in front of it, travelling down the tube. The same kind of wave moves food through the rest of the gut.',
            'options' => [
                ['value' => 'peristalsis', 'label' => 'Peristalsis', 'correct' => true],
                ['value' => 'diffusion', 'label' => 'Diffusion'],
                ['value' => 'osmosis', 'label' => 'Osmosis'],
                ['value' => 'chewing', 'label' => 'Chewing'],
            ],
        ],
        [
            'key' => 'esophagus.mcq.job',
            'type' => 'mcq',
            'question' => 'Which statement about the oesophagus is true?',
            'difficulty' => 2,
            'explanation' => 'The oesophagus only carries food. Its glands make mucus to keep the passage slippery, but it makes no digestive enzymes and absorbs nothing. Salivary amylase swallowed with the food keeps working on the way down.',
            'options' => [
                ['value' => 'makes-acid', 'label' => 'It makes hydrochloric acid'],
                ['value' => 'absorbs-water', 'label' => 'It absorbs most of the water we drink'],
                ['value' => 'carries-only', 'label' => 'It carries food to the stomach but neither digests nor absorbs it', 'correct' => true],
                ['value' => 'makes-bile', 'label' => 'It makes bile to digest fat'],
            ],
        ],
        [
            'key' => 'esophagus.mcq.muscle',
            'type' => 'mcq',
            'question' => 'The wall of the upper third of the oesophagus is made mostly of which kind of muscle?',
            'difficulty' => 3,
            'explanation' => 'Skeletal muscle, continuous with the muscles of the throat. The middle third is a mix, and the lower third is smooth muscle. Even so, swallowing is run by a reflex once it has started.',
            'options' => [
                ['value' => 'skeletal', 'label' => 'Skeletal muscle', 'correct' => true],
                ['value' => 'smooth', 'label' => 'Smooth muscle'],
                ['value' => 'cardiac', 'label' => 'Cardiac muscle'],
                ['value' => 'none', 'label' => 'It has no muscle, only cartilage rings'],
            ],
        ],
        [
            'key' => 'esophagus.mcq.hiatus',
            'type' => 'mcq',
            'question' => 'Through which structure does the oesophagus pass to go from the chest into the abdomen?',
            'difficulty' => 2,
            'explanation' => 'It passes through the oesophageal hiatus, an opening in the diaphragm at about the level of T10. The muscle around the opening helps the lower sphincter keep acid down.',
            'options' => [
                ['value' => 'larynx', 'label' => 'The larynx'],
                ['value' => 'diaphragm', 'label' => 'The diaphragm', 'correct' => true],
                ['value' => 'liver', 'label' => 'The liver'],
                ['value' => 'sternum', 'label' => 'The sternum'],
            ],
        ],
        [
            'key' => 'esophagus.mcq.scenario-heartburn',
            'type' => 'mcq',
            'question' => 'Nadia, 16, gets a burning pain behind her breastbone on most nights when she goes to bed soon after a large, oily dinner. Which explanation fits best?',
            'difficulty' => 2,
            'explanation' => 'This is heartburn from acid reflux. A full stomach and lying flat let acid pass the lower oesophageal sphincter. Smaller, earlier meals usually help. Chest pain that comes with exercise, sweating or breathlessness is different and needs urgent medical care.',
            'options' => [
                ['value' => 'reflux', 'label' => 'Stomach acid is rising back up past the lower oesophageal sphincter', 'correct' => true],
                ['value' => 'heart', 'label' => 'Her heart muscle is not getting enough blood'],
                ['value' => 'windpipe', 'label' => 'Food is stuck in her windpipe'],
                ['value' => 'saliva', 'label' => 'Her salivary glands are infected'],
            ],
        ],
        [
            'key' => 'esophagus.mcq.scenario-dysphagia',
            'type' => 'mcq',
            'question' => 'A 60-year-old man who has smoked and chewed betel quid with zarda for 40 years says that solid food has started to stick in his chest, and he has lost weight without trying. What should happen next?',
            'difficulty' => 3,
            'explanation' => 'Food sticking that gets worse, together with weight loss, are warning signs of oesophageal cancer, especially with a long history of tobacco use. He needs to see a doctor soon for a camera test (endoscopy). Found early, the cancer is easier to treat.',
            'options' => [
                ['value' => 'endoscopy', 'label' => 'He should see a doctor soon for a camera test (endoscopy)', 'correct' => true],
                ['value' => 'more-water', 'label' => 'He only needs to drink more water with meals'],
                ['value' => 'hot-soup', 'label' => 'He should eat only very hot soup'],
                ['value' => 'normal', 'label' => 'Nothing — this is a normal part of ageing'],
            ],
        ],
        [
            'key' => 'esophagus.short.diaphragm',
            'type' => 'short_answer',
            'question' => 'Name the sheet of muscle that the oesophagus passes through just before it joins the stomach.',
            'difficulty' => 1,
            'explanation' => 'The diaphragm, the main breathing muscle, which separates the chest from the abdomen.',
            'metadata' => [
                'rubric' => ['accepted' => ['diaphragm']],
            ],
        ],
        [
            'key' => 'esophagus.short.sphincter',
            'type' => 'short_answer',
            'question' => 'Which sphincter must fail for stomach acid to reach the oesophagus and cause heartburn?',
            'difficulty' => 2,
            'explanation' => 'The lower oesophageal sphincter (sometimes called the cardiac sphincter), at the junction of the oesophagus and the stomach.',
            'metadata' => [
                'rubric' => ['accepted' => [
                    'lower oesophageal',
                    'lower esophageal',
                    'lower sphincter',
                    'gastro oesophageal',
                    'gastroesophageal',
                    'cardiac sphincter',
                ]],
            ],
        ],
    ],

];

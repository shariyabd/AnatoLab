<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Stomach — English source (handover 19, contracts C2 and C4).
|
| The reference directory for database/seeders/data/body/README.md. Read by
| BodyContentSeeder. Structure nodes are the eight in
| public/models/bp3d/organs/stomach.glb (scripts/bp3d/map/viscera.json, which
| replaced the pilot map with an identical definition).
*/

return [

    'organ' => [
        'name' => 'Stomach',
        'scientific_name' => 'Gaster',
        'system' => 'digestive',
        'tagline' => 'The body’s mixing bowl',
        'description' => 'A J-shaped, muscular bag between the oesophagus and the duodenum. It stores a '
            .'meal, kills most of the germs that come with it, and churns it with acid and pepsin until '
            .'it becomes a creamy liquid called chyme, which the pylorus releases into the small '
            .'intestine a little at a time.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Upper left abdomen, under the left ribs and diaphragm'],
            ['icon' => 'ruler', 'label' => 'Capacity', 'value' => 'About 1–1.5 litres after a meal, and it can stretch further'],
            ['icon' => 'droplet', 'label' => 'Gastric juice', 'value' => 'About 2 litres a day'],
            ['icon' => 'zap', 'label' => 'Acidity', 'value' => 'pH 1.5–3.5 — acidic enough to kill most swallowed germs'],
            ['icon' => 'clock', 'label' => 'Emptying time', 'value' => '2–4 hours for a typical meal'],
            ['icon' => 'layers', 'label' => 'Muscle layers', 'value' => 'Three: longitudinal, circular and oblique'],
        ],
        'did_you_know' => 'The stomach absorbs almost none of your food. The exceptions are water, alcohol '
            .'and a few drugs such as aspirin — which is why alcohol reaches the blood so quickly on an '
            .'empty stomach.',
        'medical_importance' => 'Indigestion, gastritis and peptic ulcers are among the most common reasons '
            .'people see a doctor, and most ulcers are caused by Helicobacter pylori infection or by '
            .'painkillers such as aspirin and ibuprofen. Stomach cancer is still one of the leading causes '
            .'of cancer death worldwide. The anatomy explains the danger signs: an ulcer on the lesser '
            .'curvature can erode the gastric arteries that run along it and bleed heavily.',
    ],

    'structures' => [
        [
            'slug' => 'cardia',
            'name' => 'Cardia',
            'taTerm' => 'Pars cardiaca',
            'node' => 'stomach__cardia',
            'description' => 'The small region around the opening where the oesophagus joins the stomach.',
            'function' => 'Receives each swallow. The lower oesophageal sphincter here relaxes to let food '
                .'in and tightens to keep acid from rising back into the oesophagus.',
            'location' => 'Top of the stomach, just left of the midline, behind the seventh left costal cartilage.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'fundus',
            'name' => 'Fundus',
            'taTerm' => 'Fundus gastricus',
            'node' => 'stomach__fundus',
            'description' => 'The rounded dome of the stomach that rises above the level of the cardia.',
            'function' => 'Relaxes to store food and collects swallowed air — the gas bubble seen on an '
                .'X-ray. Its lining also makes ghrelin, the hormone that signals hunger.',
            'location' => 'Uppermost part of the stomach, tucked under the left dome of the diaphragm.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'body',
            'name' => 'Body',
            'taTerm' => 'Corpus gastricum',
            'node' => 'stomach__body',
            'description' => 'The large central part of the stomach, lined with folds called rugae.',
            'function' => 'Holds most of a meal. Its glands are packed with parietal cells, which make '
                .'hydrochloric acid, and chief cells, which make pepsinogen.',
            'location' => 'Between the fundus above and the pyloric antrum below, curving to the right.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'pyloric-antrum',
            'name' => 'Pyloric antrum',
            'taTerm' => 'Antrum pyloricum',
            'node' => 'stomach__pyloric-antrum',
            'description' => 'The wide, funnel-shaped lower part of the stomach with a thick muscular wall.',
            'function' => 'Grinds and mixes food into chyme with strong waves of contraction, and releases '
                .'the hormone gastrin from its G cells to switch on acid production.',
            'location' => 'Lower part of the stomach, crossing towards the midline above the pancreas.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'pyloric-canal',
            'name' => 'Pyloric canal',
            'taTerm' => 'Canalis pyloricus',
            'node' => 'stomach__pyloric-canal',
            'description' => 'The short, narrow channel that leads from the antrum to the pylorus.',
            'function' => 'Funnels chyme towards the pylorus and helps hold back pieces that are still too large.',
            'location' => 'Between the pyloric antrum and the pylorus, just right of the midline.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'pylorus',
            'name' => 'Pylorus',
            'taTerm' => 'Pylorus',
            'node' => 'stomach__pylorus',
            'description' => 'The outlet of the stomach, surrounded by a thick ring of circular muscle, the pyloric sphincter.',
            'function' => 'Controls emptying: it opens slightly with each wave, letting a few millilitres of '
                .'chyme into the duodenum at a time.',
            'location' => 'End of the stomach, where it joins the duodenum, at about the level of the first lumbar vertebra.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-gastric-artery',
            'name' => 'Left gastric artery',
            'taTerm' => 'Arteria gastrica sinistra',
            'node' => 'stomach__left-gastric-artery',
            'description' => 'The smallest branch of the coeliac trunk and the main artery of the lesser curvature.',
            'function' => 'Supplies oxygen-rich blood to the upper lesser curvature and to the lower oesophagus.',
            'location' => 'Rises from the coeliac trunk, then runs along the lesser curvature from the cardia downwards.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-gastric-artery',
            'name' => 'Right gastric artery',
            'taTerm' => 'Arteria gastrica dextra',
            'node' => 'stomach__right-gastric-artery',
            'description' => 'A small artery, usually a branch of the hepatic artery, that runs along the lower lesser curvature.',
            'function' => 'Supplies the pyloric end of the lesser curvature and joins the left gastric artery '
                .'to form one continuous arterial arc.',
            'location' => 'Runs from the region of the pylorus up along the lesser curvature to meet the left gastric artery.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'Food arrives through the cardia, and the fundus and body relax to make room, so even a '
            .'large meal fits without the pressure rising. Three layers of muscle — longitudinal, circular and oblique '
            .'— then churn it, while millions of glands in the lining add gastric juice. Parietal cells pour in '
            .'hydrochloric acid, which kills most swallowed germs and unfolds proteins; chief cells release pepsinogen, '
            .'which the acid turns into pepsin to start cutting protein into smaller pieces. A thick layer of '
            .'bicarbonate-rich mucus keeps that acid off the stomach wall. About three times a minute a wave of '
            .'contraction sweeps towards the pyloric antrum, where the thickest muscle grinds the food into chyme, a '
            .'creamy semi-liquid. The pylorus opens only a crack with each wave, letting a small squirt into the '
            .'duodenum and pushing larger pieces back for more grinding. The stomach absorbs almost nothing except '
            .'water, alcohol and a few medicines, and after two to four hours it is empty again, ready for the next meal.',
        'needs' => [
            ['icon' => 'clock', 'title' => 'Regular meals', 'detail' => 'Eating at steady times lets acid rise when food arrives instead of on an empty stomach.'],
            ['icon' => 'hourglass', 'title' => 'Time to chew', 'detail' => 'Small, well-chewed mouthfuls mix with gastric juice faster and leave on time.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Water helps make the protective mucus and keeps the contents moving.'],
            ['icon' => 'heart', 'title' => 'A varied, plant-rich diet', 'detail' => 'Vegetables, fruit, pulses and whole grains are gentle on the lining and keep the whole gut moving.'],
            ['icon' => 'moon', 'title' => 'Rest and calm', 'detail' => 'Stress and poor sleep change how much acid is made and how fast the stomach empties.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Painkillers such as aspirin and ibuprofen', 'detail' => 'Taken often, or on an empty stomach, they thin the protective mucus and can cause ulcers.'],
            ['icon' => 'dna', 'title' => 'Helicobacter pylori infection', 'detail' => 'A bacterium spread by unclean food and water that lives in the mucus and causes most ulcers.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Slows healing of the lining and makes ulcers and stomach cancer more likely.'],
            ['icon' => 'x-circle', 'title' => 'Too much alcohol', 'detail' => 'Irritates and inflames the lining and can make it bleed.'],
            ['icon' => 'weight', 'title' => 'Very large or late-night meals', 'detail' => 'An overfull stomach pushes acid up into the oesophagus, especially when you lie down soon after.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Through the vagus nerve, the brain tells me to start making acid before you even eat — the smell, or just the thought, of food is enough.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'hormone', 'message' => 'After hours without food I release ghrelin into the blood, and the brain feels it as hunger.'],
            ['partner' => 'Small intestine', 'organ' => 'intestine', 'channel' => 'hormone', 'message' => 'When acidic or fatty chyme reaches the duodenum, it releases secretin and cholecystokinin, which tell me to slow down and empty more gently.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'The little I absorb — water, alcohol, some medicines — drains through the portal vein to the liver first.'],
            ['partner' => 'Oesophagus', 'organ' => 'esophagus', 'channel' => 'mechanical', 'message' => 'The sphincter at my cardia opens for each swallow and closes again to keep my acid out of the oesophagus.'],
        ],
        'narration' => 'I am your stomach, a stretchy muscular bag tucked under your left ribs. When you '
            .'swallow, I relax to make room, and after a big meal I can hold well over a litre. Then I get '
            .'to work. My three layers of muscle squeeze and churn, and my lining pours out acid strong '
            .'enough to kill most germs, along with pepsin to start breaking down protein. A thick coat of '
            .'mucus stops me digesting myself. Every few seconds my pylorus lets a small squirt of creamy '
            .'chyme into your small intestine. Give me regular meals, chew well, and go easy on alcohol, '
            .'smoking and painkillers like ibuprofen, and I will keep you fuelled for life.',
        'daily_numbers' => [
            ['label' => 'Gastric juice made', 'value' => 'About 2 litres a day'],
            ['label' => 'Mixing waves', 'value' => 'About 3 a minute while digesting'],
            ['label' => 'Time a meal stays', 'value' => '2–4 hours'],
            ['label' => 'Surface lining renewed', 'value' => 'Every 3–5 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'gastritis',
            'name' => 'Gastritis',
            'category' => 'lifestyle',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Inflammation of the stomach lining. The lining turns red and swollen and its '
                .'protective mucus layer thins, so acid irritates the wall.',
            'causes' => [
                'Helicobacter pylori infection',
                'Regular use of painkillers such as aspirin and ibuprofen',
                'Heavy drinking',
                'Severe physical stress, such as a major illness or burns',
            ],
            'signs' => [
                'Burning or gnawing pain in the upper abdomen',
                'Feeling sick, or full after only a little food',
                'Bloating and loss of appetite',
            ],
            'prevention' => [
                'Take painkillers with food, and only as long as you need them',
                'Keep alcohol within safe limits',
                'Drink clean water and wash your hands before eating',
                'See a doctor if pain lasts more than a few days',
            ],
        ],
        [
            'slug' => 'peptic-ulcer',
            'name' => 'Peptic ulcer',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.7,
            'target_structure' => 'stomach__body',
            'summary' => 'An open sore where acid has eaten through the mucus and into the stomach wall, most '
                .'often along the lesser curvature. If it reaches an artery it can bleed heavily.',
            'causes' => [
                'Helicobacter pylori infection',
                'Aspirin, ibuprofen and similar painkillers',
                'Smoking, which slows healing',
            ],
            'signs' => [
                'Burning pain in the upper abdomen, often between meals or at night',
                'Vomiting blood or material that looks like coffee grounds',
                'Black, tarry stools',
            ],
            'prevention' => [
                'Get tested and treated for Helicobacter pylori if you have ongoing indigestion',
                'Avoid long courses of painkillers unless a doctor advises them',
                'Do not smoke',
            ],
        ],
        [
            'slug' => 'stomach-cancer',
            'name' => 'Stomach cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'stomach__pyloric-antrum',
            'summary' => 'A malignant growth that usually starts in the lining, most often in the lower '
                .'stomach. It grows slowly and silently, so it is often found late.',
            'causes' => [
                'Long-term Helicobacter pylori infection',
                'A diet high in salted, smoked or pickled food',
                'Smoking',
                'A family history of stomach cancer',
            ],
            'signs' => [
                'Indigestion that does not go away',
                'Losing weight without trying',
                'Feeling full very quickly',
                'Difficulty swallowing or persistent vomiting',
            ],
            'prevention' => [
                'Treat Helicobacter pylori infection',
                'Eat plenty of fresh fruit and vegetables and less salted or smoked food',
                'Do not smoke',
                'See a doctor early about indigestion that lasts, especially after the age of 55',
            ],
        ],
        [
            'slug' => 'atrophic-gastritis',
            'name' => 'Atrophic gastritis',
            'category' => 'ageing',
            'visual_preset' => 'thinning',
            'intensity' => 0.5,
            'target_structure' => 'stomach__body',
            'summary' => 'Long-lasting inflammation that thins the lining of the body and fundus and destroys '
                .'the glands that make acid and intrinsic factor. It becomes more common with age.',
            'causes' => [
                'Years of untreated Helicobacter pylori infection',
                'An autoimmune reaction against the parietal cells',
                'Ageing',
            ],
            'signs' => [
                'Often no symptoms at first',
                'Tiredness and pale skin from vitamin B12 deficiency anaemia',
                'Tingling or numbness in the hands and feet',
            ],
            'prevention' => [
                'Treat Helicobacter pylori infection early',
                'Have vitamin B12 levels checked if you are older and often tired',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'stomach-regions-and-a-meal',
            'title' => 'The Stomach: Where a Meal Goes',
            'description' => 'Follow a mouthful from the oesophagus to the duodenum and name each region of the stomach it passes through.',
            'objective' => 'Identify the regions of the stomach and explain what each one does to a meal.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The stomach is not just a bag. Each region has a job: one lets food in, one stores it, one grinds it, and one decides when it may leave.',
                        'outcomes' => [
                            'Find the cardia, fundus, body, pyloric antrum, pyloric canal and pylorus.',
                            'Describe how food moves through the stomach and how long it stays.',
                            'Explain why the pylorus lets chyme out only a little at a time.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the upper stomach',
                    'payload' => [
                        'instruction' => 'Rotate the stomach so you are looking at it from the front. Find the cardia where the oesophagus enters, the dome of the fundus above it, and the large body below.',
                        'structures' => ['cardia', 'fundus', 'body'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the way out',
                    'payload' => [
                        'instruction' => 'Follow the stomach round to the right, towards the midline. Find the wide pyloric antrum, the narrower pyloric canal, and the pylorus at the very end.',
                        'structures' => ['pyloric-antrum', 'pyloric-canal', 'pylorus'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Store, churn, release',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'In through the cardia',
                                'body' => 'Each swallow arrives at the cardia. A ring of muscle at the bottom of the oesophagus relaxes to let it in and tightens again to keep acid from splashing back up. When it does not close properly, you feel heartburn.',
                            ],
                            [
                                'heading' => 'Stored in the fundus and body',
                                'body' => 'The fundus and body relax as food arrives, so a large meal fits without the pressure rising. The lining of the body is folded into ridges called rugae, which flatten as the stomach fills, and it is here that most of the acid and pepsin are made.',
                            ],
                            [
                                'heading' => 'Ground in the antrum',
                                'body' => 'Waves of contraction sweep towards the antrum about three times a minute. Its thick muscle grinds food and mixes it with gastric juice until it becomes chyme, a creamy semi-liquid.',
                            ],
                            [
                                'heading' => 'Released by the pylorus',
                                'body' => 'The pylorus opens only slightly with each wave, letting a few millilitres of chyme into the duodenum and pushing larger pieces back to be ground again. A typical meal takes two to four hours to leave; a fatty one takes longer.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a mouthful',
                    'payload' => [
                        'instruction' => 'Select the regions in the order a swallowed mouthful passes through them, from the way in to the way out.',
                        'structures' => ['cardia', 'body', 'pyloric-antrum', 'pyloric-canal', 'pylorus'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which part of the stomach controls how fast chyme passes into the duodenum?',
                        'reference' => 'stomach-regions-and-a-meal.pylorus',
                    ],
                    'question' => [
                        'explanation' => 'The pylorus is a thick ring of circular muscle. It opens only slightly with each wave of contraction, releasing small squirts of chyme and holding back larger pieces for more grinding.',
                        'options' => [
                            ['value' => 'fundus', 'label' => 'The fundus'],
                            ['value' => 'cardia', 'label' => 'The cardia'],
                            ['value' => 'pylorus', 'label' => 'The pylorus', 'correct' => true],
                            ['value' => 'body', 'label' => 'The body'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A baby vomits forcefully after every feed because the muscle of the pylorus has grown too thick. Using what you know about the pylorus, explain why milk cannot leave the stomach.',
                        'placeholder' => 'What would a thickened ring of muscle do to the opening it controls?',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'stomach-acid-and-its-defences',
            'title' => 'Acid, Enzymes and a Stomach That Does Not Digest Itself',
            'description' => 'How the stomach makes acid strong enough to kill germs, and the defences that stop that acid eating through its own wall.',
            'objective' => 'Explain how the stomach lining makes acid and pepsin and how it protects itself.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Every day your stomach makes around two litres of juice acidic enough to start dissolving a piece of meat. So why does it not dissolve itself? The answer is a set of specialised cells, a layer of mucus and a generous blood supply.',
                        'outcomes' => [
                            'Name the cells that make acid, pepsinogen and gastrin.',
                            'Explain how mucus and bicarbonate protect the lining.',
                            'Describe how Helicobacter pylori and painkillers break that protection.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Where the juice is made',
                    'payload' => [
                        'instruction' => 'Find the body and the fundus, where the acid-making glands are most crowded, and then the pyloric antrum, where the hormone gastrin is released.',
                        'structures' => ['body', 'fundus', 'pyloric-antrum'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The blood supply',
                    'payload' => [
                        'instruction' => 'Find the left gastric artery and the right gastric artery. Together they run along the lesser curvature, the short inner edge of the stomach.',
                        'structures' => ['left-gastric-artery', 'right-gastric-artery'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'The juice and the shield',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Parietal cells: acid',
                                'body' => 'Parietal cells pump hydrogen ions into the stomach to make hydrochloric acid, bringing the pH down to about 1.5–3.5. The acid kills most swallowed germs and unfolds proteins. Parietal cells also make intrinsic factor, which you need to absorb vitamin B12.',
                            ],
                            [
                                'heading' => 'Chief cells: pepsin',
                                'body' => 'Chief cells release pepsinogen, an inactive enzyme. Acid turns it into pepsin, which starts cutting proteins into smaller pieces. Making it in an inactive form protects the cells that produce it.',
                            ],
                            [
                                'heading' => 'G cells: gastrin',
                                'body' => 'When food arrives, G cells in the antrum release the hormone gastrin into the blood. Gastrin travels back to the parietal cells and tells them to make more acid.',
                            ],
                            [
                                'heading' => 'The mucus barrier',
                                'body' => 'Surface cells coat the lining with thick mucus rich in bicarbonate, so the layer touching the cells stays almost neutral while the space above it is strongly acidic. A rich blood supply and rapid renewal of the surface cells repair small injuries within days.',
                            ],
                            [
                                'heading' => 'When the shield fails',
                                'body' => 'Helicobacter pylori bacteria live in the mucus and weaken it, and painkillers such as aspirin and ibuprofen block the prostaglandins that keep it thick. Acid then reaches the wall and can erode it into an ulcer. An ulcer that reaches one of the arteries on the lesser curvature can bleed heavily.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'From meal to acid',
                    'payload' => [
                        'instruction' => 'Select the regions in the order the signal travels: first the region that senses food and releases gastrin, then the region whose parietal cells answer by making acid.',
                        'structures' => ['pyloric-antrum', 'body'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What stops the stomach from digesting its own lining?',
                        'reference' => 'stomach-acid-and-its-defences.mucus-barrier',
                    ],
                    'question' => [
                        'explanation' => 'A thick layer of bicarbonate-rich mucus keeps the surface of the lining almost neutral. Pepsin is also made in an inactive form, and the surface cells are renewed every few days.',
                        'options' => [
                            ['value' => 'mucus', 'label' => 'A layer of mucus rich in bicarbonate', 'correct' => true],
                            ['value' => 'no-acid', 'label' => 'The stomach makes no acid until food has left'],
                            ['value' => 'fat-only', 'label' => 'Pepsin can only digest fat'],
                            ['value' => 'bile', 'label' => 'Bile flows into the stomach to neutralise the acid'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A patient takes ibuprofen every day for back pain and develops a stomach ulcer. Explain how the drug made the ulcer more likely, and suggest why a doctor might prescribe a medicine that reduces acid alongside it.',
                        'placeholder' => 'Think about what keeps the mucus layer thick.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'stomach.spatial.fundus',
            'type' => 'spatial',
            'question' => 'Find the dome-shaped part of the stomach that rises above the entry of the oesophagus and usually holds a bubble of swallowed air.',
            'answer' => 'fundus',
            'difficulty' => 1,
            'explanation' => 'The fundus sits under the left dome of the diaphragm, above the level of the cardia. Swallowed air collects there, which is why it shows as a dark bubble on an X-ray.',
            'metadata' => ['hint' => 'Look at the very top of the stomach.'],
        ],
        [
            'key' => 'stomach.spatial.body',
            'type' => 'spatial',
            'question' => 'Find the largest part of the stomach, between the fundus and the pyloric antrum.',
            'answer' => 'body',
            'difficulty' => 1,
            'explanation' => 'The body holds most of a meal, and its glands make most of the stomach’s acid and pepsin.',
        ],
        [
            'key' => 'stomach.spatial.pylorus',
            'type' => 'spatial',
            'question' => 'Find the ring of muscle that controls how fast food leaves the stomach for the duodenum.',
            'answer' => 'pylorus',
            'difficulty' => 1,
            'explanation' => 'The pylorus is the stomach’s outlet. Its sphincter lets chyme into the duodenum a few millilitres at a time.',
        ],
        [
            'key' => 'stomach.spatial.cardia',
            'type' => 'spatial',
            'question' => 'Find the region where the oesophagus opens into the stomach.',
            'answer' => 'cardia',
            'difficulty' => 2,
            'explanation' => 'The cardia surrounds the opening of the oesophagus. The sphincter here keeps acid out of the oesophagus; when it fails, the result is heartburn.',
        ],
        [
            'key' => 'stomach.spatial.antrum',
            'type' => 'spatial',
            'question' => 'Find the wide, funnel-shaped region that grinds food into chyme and releases the hormone gastrin.',
            'answer' => 'pyloric-antrum',
            'difficulty' => 2,
            'explanation' => 'The pyloric antrum has the thickest muscle for grinding, and its G cells release gastrin to switch on acid production.',
            'metadata' => ['hint' => 'It is in the lower stomach, before the narrow canal.'],
        ],
        [
            'key' => 'stomach.spatial.left-gastric-artery',
            'type' => 'spatial',
            'question' => 'Find the artery that branches from the coeliac trunk and runs along the lesser curvature from the cardia downwards.',
            'answer' => 'left-gastric-artery',
            'difficulty' => 3,
            'explanation' => 'The left gastric artery is the smallest branch of the coeliac trunk. An ulcer on the lesser curvature can erode into it and cause serious bleeding.',
        ],
        [
            'key' => 'stomach.mcq.acid-cells',
            'type' => 'mcq',
            'question' => 'Which cells in the stomach lining secrete hydrochloric acid?',
            'difficulty' => 2,
            'explanation' => 'Parietal cells pump hydrogen ions into the stomach to make hydrochloric acid. They also make intrinsic factor.',
            'options' => [
                ['value' => 'parietal', 'label' => 'Parietal cells', 'correct' => true],
                ['value' => 'chief', 'label' => 'Chief cells'],
                ['value' => 'g-cells', 'label' => 'G cells'],
                ['value' => 'mucous', 'label' => 'Mucous cells'],
            ],
        ],
        [
            'key' => 'stomach.mcq.pepsin',
            'type' => 'mcq',
            'question' => 'Pepsin, made in the stomach, begins the digestion of which nutrient?',
            'difficulty' => 1,
            'explanation' => 'Pepsin breaks proteins into smaller chains. It is released as inactive pepsinogen and switched on by acid.',
            'options' => [
                ['value' => 'starch', 'label' => 'Starch'],
                ['value' => 'protein', 'label' => 'Protein', 'correct' => true],
                ['value' => 'fat', 'label' => 'Fat'],
                ['value' => 'fibre', 'label' => 'Fibre'],
            ],
        ],
        [
            'key' => 'stomach.mcq.ulcer-cause',
            'type' => 'mcq',
            'question' => 'What is the most common cause of peptic ulcers worldwide?',
            'difficulty' => 2,
            'explanation' => 'Infection with the bacterium Helicobacter pylori. Painkillers such as aspirin and ibuprofen are the next most common cause. Spicy food and stress alone do not cause ulcers.',
            'options' => [
                ['value' => 'spicy-food', 'label' => 'Spicy food'],
                ['value' => 'h-pylori', 'label' => 'Helicobacter pylori infection', 'correct' => true],
                ['value' => 'stress', 'label' => 'Stress on its own'],
                ['value' => 'water', 'label' => 'Drinking too much water'],
            ],
        ],
        [
            'key' => 'stomach.mcq.b12',
            'type' => 'mcq',
            'question' => 'Which substance made by the stomach is needed to absorb vitamin B12?',
            'difficulty' => 3,
            'explanation' => 'Intrinsic factor, made by the parietal cells, binds vitamin B12 so it can be absorbed at the end of the small intestine. Without it, a person develops pernicious anaemia.',
            'options' => [
                ['value' => 'gastrin', 'label' => 'Gastrin'],
                ['value' => 'bile', 'label' => 'Bile'],
                ['value' => 'intrinsic-factor', 'label' => 'Intrinsic factor', 'correct' => true],
                ['value' => 'insulin', 'label' => 'Insulin'],
            ],
        ],
        [
            'key' => 'stomach.mcq.chyme',
            'type' => 'mcq',
            'question' => 'What is the creamy mixture of food and gastric juice that leaves the stomach called?',
            'difficulty' => 1,
            'explanation' => 'Chyme. A bolus is the ball of chewed food that is swallowed; it becomes chyme in the stomach.',
            'options' => [
                ['value' => 'bolus', 'label' => 'Bolus'],
                ['value' => 'chyme', 'label' => 'Chyme', 'correct' => true],
                ['value' => 'bile', 'label' => 'Bile'],
                ['value' => 'lymph', 'label' => 'Lymph'],
            ],
        ],
        [
            'key' => 'stomach.mcq.scenario-painkillers',
            'type' => 'mcq',
            'question' => 'Rafiq, 45, has taken ibuprofen on an empty stomach every day for a month for back pain. Now he has a burning pain in his upper abdomen between meals, and his stools have turned black. What is the most likely explanation?',
            'difficulty' => 2,
            'explanation' => 'Daily painkillers such as ibuprofen block the prostaglandins that keep the stomach’s mucus thick, so acid can eat into the wall and form an ulcer. Black, tarry stools mean the ulcer is bleeding, and he needs to see a doctor urgently.',
            'options' => [
                ['value' => 'bleeding-ulcer', 'label' => 'A bleeding stomach ulcer caused by the painkiller', 'correct' => true],
                ['value' => 'spicy-food', 'label' => 'He has been eating too much spicy food'],
                ['value' => 'back-pain', 'label' => 'It is a normal effect of back pain'],
                ['value' => 'too-much-mucus', 'label' => 'His stomach is making too much mucus'],
            ],
        ],
        [
            'key' => 'stomach.mcq.scenario-warning-signs',
            'type' => 'mcq',
            'question' => 'A 60-year-old woman has had indigestion for two months that medicine from the pharmacy has not helped. She feels full after a few mouthfuls and has lost 5 kg without trying. What is the right next step?',
            'difficulty' => 3,
            'explanation' => 'Indigestion that does not go away, feeling full very early and unexplained weight loss in an older adult are warning signs. She needs to see a doctor soon for a camera test (endoscopy) to look for an ulcer or stomach cancer, which is easier to treat when found early.',
            'options' => [
                ['value' => 'stronger-antacid', 'label' => 'Keep buying stronger antacids'],
                ['value' => 'eat-more', 'label' => 'Eat bigger meals to regain the weight'],
                ['value' => 'endoscopy', 'label' => 'See a doctor soon for a camera test (endoscopy)', 'correct' => true],
                ['value' => 'normal', 'label' => 'Nothing — losing weight at her age is healthy'],
            ],
        ],
        [
            'key' => 'stomach.short.acid',
            'type' => 'short_answer',
            'question' => 'Name the acid produced by the stomach.',
            'difficulty' => 1,
            'explanation' => 'Hydrochloric acid (HCl), made by the parietal cells.',
            'metadata' => [
                'rubric' => ['accepted' => ['hydrochloric', 'hcl']],
            ],
        ],
        [
            'key' => 'stomach.short.sphincter',
            'type' => 'short_answer',
            'question' => 'Which sphincter controls when food leaves the stomach?',
            'difficulty' => 2,
            'explanation' => 'The pyloric sphincter, the thick ring of muscle at the pylorus.',
            'metadata' => [
                'rubric' => ['accepted' => ['pylor']],
            ],
        ],
        [
            'key' => 'stomach.short.mucus',
            'type' => 'short_answer',
            'question' => 'What does the stomach lining produce to protect itself from its own acid?',
            'difficulty' => 2,
            'explanation' => 'Mucus rich in bicarbonate, which keeps the surface of the lining almost neutral.',
            'metadata' => [
                'rubric' => ['accepted' => ['mucus', 'mucous', 'bicarbonate']],
            ],
        ],
    ],

];

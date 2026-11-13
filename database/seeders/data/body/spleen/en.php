<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Spleen — English source (handover 19, lane B5-LYMPH-IMMUNE).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones public/models/bp3d/manifest.json lists for
| models/bp3d/organs/spleen.glb.
*/

return [

    'organ' => [
        'name' => 'Spleen',
        'scientific_name' => 'Splen',
        'system' => 'lymphatic',
        'tagline' => 'The blood’s filter and recycling plant',
        'description' => 'A soft, fist-sized organ tucked under the left ribs, behind the stomach. It is the '
            .'largest lymphoid organ in the body. Its red pulp removes worn-out red blood cells from the blood, '
            .'and its white pulp is packed with lymphocytes that catch germs travelling in the bloodstream.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Upper left abdomen, behind the stomach, against the 9th–11th ribs'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 12 cm long, 7 cm wide and 3 cm thick — roughly a clenched fist'],
            ['icon' => 'weight', 'label' => 'Weight', 'value' => 'About 150 g in an adult'],
            ['icon' => 'droplet', 'label' => 'Blood flow', 'value' => 'About 200 mL every minute passes through it'],
            ['icon' => 'layers', 'label' => 'Two kinds of tissue', 'value' => 'Red pulp filters blood; white pulp fights infection'],
            ['icon' => 'shield', 'label' => 'Can you live without it?', 'value' => 'Yes, but with a higher risk of some serious infections'],
        ],
        'did_you_know' => 'About a third of all your platelets are resting in the spleen at any moment. If you '
            .'bleed or exercise hard, it can release them into the circulation within minutes.',
        'medical_importance' => 'The spleen is the organ most often injured in a blow to the abdomen, for example '
            .'in a road accident, and because so much blood flows through it a tear can bleed dangerously. It '
            .'swells in malaria, kala-azar, thalassaemia and glandular fever, all of which doctors see often in '
            .'Bangladesh. A person without a spleen needs extra vaccines, because it is the organ that clears '
            .'certain bacteria from the blood.',
    ],

    'structures' => [
        [
            'slug' => 'superior-pole',
            'name' => 'Superior (posterior) pole',
            'taTerm' => 'Extremitas posterior',
            'node' => 'spleen__superior-pole',
            'description' => 'The rounded upper end of the spleen, which points upwards and backwards towards the spine.',
            'function' => 'Anchors the back of the spleen near the diaphragm and the top of the left kidney, so '
                .'the organ stays tucked under the ribs.',
            'location' => 'Upper and back part of the spleen, about 4–5 cm from the midline at the level of the tenth thoracic vertebra.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'inferior-pole',
            'name' => 'Inferior (anterior) pole',
            'taTerm' => 'Extremitas anterior',
            'node' => 'spleen__inferior-pole',
            'description' => 'The broader lower end of the spleen, which points forwards and downwards.',
            'function' => 'It is the part a doctor feels first below the left ribs when the spleen is enlarged; '
                .'a normal spleen cannot be felt at all.',
            'location' => 'Front and lower part of the spleen, reaching the midaxillary line, above the left bend of the colon.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'diaphragmatic-surface',
            'name' => 'Diaphragmatic surface',
            'taTerm' => 'Facies diaphragmatica',
            'node' => 'spleen__diaphragmatic-surface',
            'description' => 'The smooth, curved outer surface of the spleen, covered by a thin capsule.',
            'function' => 'Fits snugly under the dome of the diaphragm; the 9th, 10th and 11th ribs outside it '
                .'act as a shield.',
            'location' => 'Outer surface facing up, back and to the left, against the diaphragm and the lower left ribs.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'gastric-impression',
            'name' => 'Gastric impression',
            'taTerm' => 'Facies gastrica',
            'node' => 'spleen__gastric-impression',
            'description' => 'A broad, hollowed area on the inner surface of the spleen, shaped by the stomach resting against it.',
            'function' => 'Lets the spleen sit tightly against the back of the stomach. Short arteries cross from '
                .'here to supply the top of the stomach.',
            'location' => 'Front part of the inner (visceral) surface, in front of the hilum, facing the stomach.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'renal-impression',
            'name' => 'Renal impression',
            'taTerm' => 'Facies renalis',
            'node' => 'spleen__renal-impression',
            'description' => 'A flattened area on the inner surface of the spleen where it lies against the left kidney.',
            'function' => 'Marks the spleen’s contact with the left kidney and the left adrenal gland behind it.',
            'location' => 'Back part of the inner surface, behind the hilum, facing inwards and backwards towards the left kidney.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'hilum',
            'name' => 'Hilum',
            'taTerm' => 'Hilum splenicum',
            'node' => 'spleen__hilum',
            'description' => 'A long slit on the inner surface of the spleen, the doorway for its blood vessels and nerves.',
            'function' => 'Branches of the splenic artery enter here and the splenic vein leaves here. The tail '
                .'of the pancreas often touches it.',
            'location' => 'Middle of the inner surface, between the gastric and renal impressions.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'splenic-artery',
            'name' => 'Splenic artery',
            'taTerm' => 'Arteria splenica',
            'node' => 'spleen__splenic-artery',
            'description' => 'The largest branch of the coeliac trunk, a wavy artery that runs to the spleen.',
            'function' => 'Brings oxygen-rich blood to the spleen for filtering, and gives branches to the '
                .'pancreas and the top of the stomach on the way.',
            'location' => 'Runs to the left from the coeliac trunk along the upper border of the pancreas, behind the stomach, to the hilum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'splenic-vein',
            'name' => 'Splenic vein',
            'taTerm' => 'Vena splenica',
            'node' => 'spleen__splenic-vein',
            'description' => 'The large vein that drains blood out of the spleen.',
            'function' => 'Carries filtered blood — and the bilirubin made from old red cells — towards the '
                .'liver. Behind the pancreas it joins the superior mesenteric vein to form the hepatic portal vein.',
            'location' => 'Leaves the hilum and runs to the right behind the pancreas, below the splenic artery.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'Blood enters the spleen through the splenic artery at the hilum and spreads through '
            .'smaller and smaller branches. Around these branches lies the white pulp, sleeves of lymphocytes '
            .'that check the passing blood for germs. When they find one, B cells begin making antibodies within '
            .'days. The blood then flows into the red pulp, a spongy maze where it must squeeze through slits '
            .'narrower than a red blood cell. Young, flexible cells bend and slip through. Old, stiff ones, about '
            .'120 days old, get stuck, and large cells called macrophages swallow them. The macrophages keep the '
            .'iron so the bone marrow can use it again, and turn the rest of the haemoglobin into a yellow pigment, '
            .'bilirubin. The splenic vein carries it to the liver, which removes it in bile. The spleen also '
            .'keeps a store of platelets ready for an emergency.',
        'needs' => [
            ['icon' => 'shield', 'title' => 'Protection from hard knocks', 'detail' => 'Wear a seatbelt and a helmet, and use protective gear in contact sports, because a blow to the left side can tear the spleen.'],
            ['icon' => 'shield-check', 'title' => 'Vaccines on time', 'detail' => 'Routine vaccines help the spleen’s white pulp deal quickly with dangerous bacteria such as pneumococcus.'],
            ['icon' => 'moon', 'title' => 'Mosquito nets and repellent', 'detail' => 'Malaria is carried by mosquitoes and makes the spleen swell as it works to clear infected red cells.'],
            ['icon' => 'heart', 'title' => 'Iron, folate and protein in your food', 'detail' => 'Lentils, leafy greens, eggs and fish help the marrow replace the red cells the spleen retires every day.'],
            ['icon' => 'clock', 'title' => 'Check-ups for blood disorders', 'detail' => 'People with thalassaemia need regular check-ups, because their spleen works overtime removing faulty red cells.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Blows to the upper left abdomen', 'detail' => 'Road accidents, falls and sports injuries can tear the spleen’s thin capsule and cause heavy internal bleeding.'],
            ['icon' => 'dna', 'title' => 'Malaria and kala-azar', 'detail' => 'Both parasites infect the blood or the spleen itself, making it swell to many times its normal size.'],
            ['icon' => 'zap', 'title' => 'Glandular fever', 'detail' => 'This viral infection enlarges the spleen for weeks, and an enlarged spleen can burst in a tackle or a fall.'],
            ['icon' => 'x-circle', 'title' => 'Heavy drinking', 'detail' => 'Alcohol can scar the liver; blood then backs up in the splenic vein and the spleen becomes swollen and congested.'],
            ['icon' => 'droplet', 'title' => 'Untreated blood disorders', 'detail' => 'In thalassaemia and sickle cell disease, the spleen removes so many faulty cells that it enlarges or becomes damaged.'],
        ],
        'communication' => [
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'The splenic vein carries bilirubin from the red cells the spleen has broken down to the liver, which clears it out in bile.'],
            ['partner' => 'Bone marrow', 'organ' => null, 'channel' => 'blood', 'message' => 'The marrow sends new red cells out in the blood; the spleen retires them about 120 days later and returns their iron so the marrow can build new ones.'],
            ['partner' => 'Lymph nodes', 'organ' => 'lymphatic-system', 'channel' => 'blood', 'message' => 'Lymphocytes that have met a germ in the white pulp travel in the blood to lymph nodes all over the body, spreading the alarm.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'During heavy exercise or blood loss, sympathetic nerves tell the spleen to squeeze its stored platelets and some red cells into the circulation.'],
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'blood', 'message' => 'Short branches of the splenic artery cross to the top of the stomach and supply its fundus with oxygen-rich blood.'],
        ],
        'narration' => 'I am your spleen, a soft purple organ about the size of your fist, hiding under your '
            .'left ribs behind your stomach. Every minute, about a cup of your blood flows through me. In my red '
            .'pulp I test every red blood cell: the young, bendy ones squeeze through my narrow gaps, but the old, '
            .'stiff ones get caught, and I recycle their iron. In my white pulp, my lymphocytes watch for germs in '
            .'your blood and start making antibodies the moment they find one. I also keep a stock of platelets '
            .'ready in case you are hurt. My capsule is thin, so please protect me: always wear your seatbelt and '
            .'sleep under a mosquito net.',
        'daily_numbers' => [
            ['label' => 'Blood filtered', 'value' => 'About 200 mL every minute'],
            ['label' => 'Age of the red cells it retires', 'value' => 'About 120 days'],
            ['label' => 'Platelets held in store', 'value' => 'About one third of the body’s supply'],
            ['label' => 'Old red cells removed', 'value' => 'Millions every second, shared with the liver'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'splenomegaly',
            'name' => 'Enlarged spleen (splenomegaly)',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.65,
            'target_structure' => null,
            'summary' => 'The spleen grows larger than normal, usually because it is working hard against an '
                .'infection or removing too many faulty blood cells. An enlarged spleen can be felt below the left '
                .'ribs and is easier to injure.',
            'causes' => [
                'Malaria and kala-azar (visceral leishmaniasis)',
                'Glandular fever and other viral infections',
                'Thalassaemia, sickle cell disease and other blood disorders',
                'Liver cirrhosis, which makes blood back up in the splenic vein',
                'Leukaemia and lymphoma',
            ],
            'signs' => [
                'Feeling full after eating very little, because the spleen presses on the stomach',
                'Discomfort or a dragging feeling under the left ribs',
                'Tiredness, paleness or frequent infections if too many blood cells are trapped',
            ],
            'prevention' => [
                'Sleep under a mosquito net and use repellent in areas with malaria or kala-azar',
                'Get fevers that last more than a few days checked by a doctor',
                'Have a blood test before marriage if thalassaemia runs in the family',
                'Avoid contact sports until a doctor says an enlarged spleen has shrunk',
            ],
        ],
        [
            'slug' => 'ruptured-spleen',
            'name' => 'Ruptured spleen',
            'category' => 'injury',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.75,
            'target_structure' => 'spleen__diaphragmatic-surface',
            'summary' => 'A tear in the spleen’s capsule, usually after a hard blow to the upper left abdomen. '
                .'Because so much blood flows through the spleen, it can bleed heavily inside the abdomen and is a '
                .'medical emergency.',
            'causes' => [
                'Road traffic accidents',
                'Falls, fights or a kick to the left side',
                'Contact sports, especially with a spleen already enlarged by infection',
                'Broken lower left ribs',
            ],
            'signs' => [
                'Pain in the upper left abdomen after an injury',
                'Pain at the tip of the left shoulder, caused by blood irritating the diaphragm',
                'Dizziness, a fast pulse, pale sweaty skin or fainting',
            ],
            'prevention' => [
                'Always wear a seatbelt, and a helmet on a motorbike or bicycle',
                'Wear protective gear in contact sports',
                'Avoid contact sports for at least a month after glandular fever, or as a doctor advises',
                'Go to hospital at once if these signs follow an injury',
            ],
        ],
        [
            'slug' => 'splenic-infarction',
            'name' => 'Splenic infarction',
            'category' => 'disease',
            'visual_preset' => 'discolouration',
            'intensity' => 0.75,
            'target_structure' => 'spleen__inferior-pole',
            'summary' => 'Part of the spleen dies because its blood supply is blocked. The dead area is usually '
                .'wedge-shaped and pale. Repeated infarcts can shrink the spleen until it stops working.',
            'causes' => [
                'Sickle cell disease, in which stiff red cells block small vessels',
                'Blood clots carried from the heart, for example with an irregular heartbeat or infected heart valves',
                'Blood disorders that make the blood clot too easily',
            ],
            'signs' => [
                'Sudden sharp pain under the left ribs',
                'Fever and feeling unwell',
                'Sometimes no symptoms at all',
            ],
            'prevention' => [
                'Keep regular check-ups and treatment for sickle cell disease and heart rhythm problems',
                'Drink plenty of water, especially with sickle cell disease',
                'See a doctor quickly about sudden pain under the left ribs',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'spleen-the-blood-filter',
            'title' => 'The Spleen: Filtering Blood and Fighting Germs',
            'description' => 'Find the spleen’s surfaces and vessels, and follow blood through its red pulp and white pulp.',
            'objective' => 'Identify the parts of the spleen and explain how it removes old red cells and fights blood-borne infection.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The spleen does two jobs at once. It is a filter that quietly retires old red blood cells, and an immune organ that catches germs in the blood.',
                        'outcomes' => [
                            'Find the surfaces, poles and hilum of the spleen.',
                            'Trace blood in through the splenic artery and out through the splenic vein.',
                            'Explain the difference between red pulp and white pulp.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Where the spleen sits',
                    'payload' => [
                        'instruction' => 'Rotate the spleen and find its smooth diaphragmatic surface, then the superior pole pointing towards the spine and the inferior pole pointing forwards.',
                        'structures' => ['diaphragmatic-surface', 'superior-pole', 'inferior-pole'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The inner surface and its doorway',
                    'payload' => [
                        'instruction' => 'Turn the spleen to see its inner surface. Find the gastric impression where the stomach rests, the renal impression against the kidney, and the hilum between them. Then follow the splenic artery and splenic vein to the hilum.',
                        'structures' => ['gastric-impression', 'renal-impression', 'hilum', 'splenic-artery', 'splenic-vein'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Red pulp and white pulp',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'In through the hilum',
                                'body' => 'The splenic artery, the largest branch of the coeliac trunk, enters at the hilum and divides into smaller and smaller branches that spread through the spleen.',
                            ],
                            [
                                'heading' => 'White pulp: the immune guard',
                                'body' => 'Around each small artery lies a sleeve of lymphocytes, the white pulp. B cells and T cells here check the blood for germs. When they meet one, B cells multiply and start making antibodies within days.',
                            ],
                            [
                                'heading' => 'Red pulp: the filter',
                                'body' => 'Most of the blood then passes into the red pulp and must squeeze through slits narrower than a red cell. Old, stiff red cells, around 120 days old, get stuck and are eaten by macrophages. Their iron is saved for new red cells, and the rest of the haemoglobin becomes bilirubin.',
                            ],
                            [
                                'heading' => 'Out through the splenic vein',
                                'body' => 'The cleaned blood leaves through the splenic vein, which joins the superior mesenteric vein to form the hepatic portal vein. The bilirubin it carries is removed by the liver in bile.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the blood',
                    'payload' => [
                        'instruction' => 'Select the structures in the order blood passes them: the vessel that brings it, the doorway it enters, and the vessel that takes it away.',
                        'structures' => ['splenic-artery', 'hilum', 'splenic-vein'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which part of the spleen removes old, worn-out red blood cells?',
                        'reference' => 'spleen-the-blood-filter.red-pulp',
                    ],
                    'question' => [
                        'explanation' => 'The red pulp is the filter. Old red cells are too stiff to squeeze through its narrow slits, so they are trapped and eaten by macrophages. The white pulp is the immune tissue.',
                        'options' => [
                            ['value' => 'white-pulp', 'label' => 'The white pulp'],
                            ['value' => 'red-pulp', 'label' => 'The red pulp', 'correct' => true],
                            ['value' => 'capsule', 'label' => 'The capsule'],
                            ['value' => 'splenic-artery', 'label' => 'The splenic artery'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A child with malaria has a spleen so large that a doctor can feel it well below the left ribs. Using what you know about the red pulp, explain why the spleen grows during malaria.',
                        'placeholder' => 'What happens to red cells that malaria parasites have infected?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'spleen.spatial.hilum',
            'type' => 'spatial',
            'question' => 'Find the slit on the inner surface of the spleen where its artery enters and its vein leaves.',
            'answer' => 'hilum',
            'difficulty' => 1,
            'explanation' => 'The hilum is the doorway of the spleen. Branches of the splenic artery enter and the splenic vein leaves here.',
            'metadata' => ['hint' => 'Look at the middle of the inner, hollowed surface.'],
        ],
        [
            'key' => 'spleen.spatial.diaphragmatic-surface',
            'type' => 'spatial',
            'question' => 'Find the smooth, curved surface of the spleen that lies against the diaphragm and the lower left ribs.',
            'answer' => 'diaphragmatic-surface',
            'difficulty' => 1,
            'explanation' => 'The diaphragmatic surface faces outwards, up and back. The 9th, 10th and 11th ribs outside it help protect the spleen.',
        ],
        [
            'key' => 'spleen.spatial.renal-impression',
            'type' => 'spatial',
            'question' => 'Find the area of the spleen that rests against the left kidney.',
            'answer' => 'renal-impression',
            'difficulty' => 2,
            'explanation' => 'The renal impression is on the inner surface, behind the hilum, facing the left kidney.',
            'metadata' => ['hint' => 'It is on the inner surface, towards the back.'],
        ],
        [
            'key' => 'spleen.spatial.splenic-vein',
            'type' => 'spatial',
            'question' => 'Find the vessel that carries blood out of the spleen towards the hepatic portal vein.',
            'answer' => 'splenic-vein',
            'difficulty' => 3,
            'explanation' => 'The splenic vein leaves the hilum, runs behind the pancreas and joins the superior mesenteric vein to form the hepatic portal vein.',
        ],
        [
            'key' => 'spleen.mcq.white-pulp',
            'type' => 'mcq',
            'question' => 'Which part of the spleen is packed with lymphocytes that fight infection?',
            'difficulty' => 1,
            'explanation' => 'The white pulp is lymphoid tissue wrapped around small arteries. Its B cells and T cells respond to germs in the blood.',
            'options' => [
                ['value' => 'white-pulp', 'label' => 'White pulp', 'correct' => true],
                ['value' => 'red-pulp', 'label' => 'Red pulp'],
                ['value' => 'capsule', 'label' => 'Capsule'],
                ['value' => 'hilum', 'label' => 'Hilum'],
            ],
        ],
        [
            'key' => 'spleen.mcq.ribs',
            'type' => 'mcq',
            'question' => 'Which ribs lie over the spleen and help protect it?',
            'difficulty' => 2,
            'explanation' => 'The spleen lies along the 9th, 10th and 11th ribs on the left. A fracture of these ribs can tear it.',
            'options' => [
                ['value' => 'left-1-3', 'label' => 'The 1st–3rd ribs on the left'],
                ['value' => 'left-9-11', 'label' => 'The 9th–11th ribs on the left', 'correct' => true],
                ['value' => 'right-9-11', 'label' => 'The 9th–11th ribs on the right'],
                ['value' => 'right-5-7', 'label' => 'The 5th–7th ribs on the right'],
            ],
        ],
        [
            'key' => 'spleen.mcq.portal-vein',
            'type' => 'mcq',
            'question' => 'The splenic vein joins which vein to form the hepatic portal vein?',
            'difficulty' => 3,
            'explanation' => 'Behind the neck of the pancreas, the splenic vein joins the superior mesenteric vein. Together they form the hepatic portal vein, which carries blood to the liver.',
            'options' => [
                ['value' => 'superior-mesenteric', 'label' => 'Superior mesenteric vein', 'correct' => true],
                ['value' => 'inferior-vena-cava', 'label' => 'Inferior vena cava'],
                ['value' => 'renal', 'label' => 'Left renal vein'],
                ['value' => 'hepatic', 'label' => 'Hepatic vein'],
            ],
        ],
        [
            'key' => 'spleen.mcq.bilirubin',
            'type' => 'mcq',
            'question' => 'When the spleen breaks down old red blood cells, what yellow pigment is made from their haemoglobin?',
            'difficulty' => 2,
            'explanation' => 'Haemoglobin is split: the iron is kept for new red cells, and the rest becomes bilirubin, which the liver removes in bile. Too much bilirubin causes jaundice.',
            'options' => [
                ['value' => 'melanin', 'label' => 'Melanin'],
                ['value' => 'bilirubin', 'label' => 'Bilirubin', 'correct' => true],
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'keratin', 'label' => 'Keratin'],
            ],
        ],
        [
            'key' => 'spleen.mcq.scenario-glandular-fever',
            'type' => 'mcq',
            'question' => 'A 16-year-old footballer is recovering from glandular fever and wants to play in a match next week. Why does the doctor advise him to wait?',
            'difficulty' => 2,
            'explanation' => 'Glandular fever enlarges the spleen for several weeks. An enlarged spleen sticks out below the ribs, and a tackle or fall could rupture it and cause dangerous internal bleeding.',
            'options' => [
                ['value' => 'spleen-rupture', 'label' => 'His spleen is enlarged and could rupture if he is hit', 'correct' => true],
                ['value' => 'heart-weak', 'label' => 'The infection has permanently weakened his heart'],
                ['value' => 'lungs-full', 'label' => 'His lungs are still full of fluid'],
                ['value' => 'bones-soft', 'label' => 'The virus has softened his bones'],
            ],
        ],
        [
            'key' => 'spleen.mcq.scenario-splenectomy',
            'type' => 'mcq',
            'question' => 'After a road accident, a young woman has her spleen removed. Which advice is most important for her in the years that follow?',
            'difficulty' => 3,
            'explanation' => 'Without a spleen, the body is slower to clear certain bacteria, such as pneumococcus, from the blood. Extra vaccines and prompt medical care for any high fever greatly lower the risk of a severe infection.',
            'options' => [
                ['value' => 'avoid-iron', 'label' => 'Stop eating iron-rich food'],
                ['value' => 'no-exercise', 'label' => 'Never exercise again'],
                ['value' => 'vaccines-fever', 'label' => 'Get the recommended vaccines and see a doctor quickly for any high fever', 'correct' => true],
                ['value' => 'no-water', 'label' => 'Drink less water to protect her blood'],
            ],
        ],
        [
            'key' => 'spleen.short.hilum',
            'type' => 'short_answer',
            'question' => 'What is the name of the slit on the spleen through which its blood vessels enter and leave?',
            'difficulty' => 1,
            'explanation' => 'The hilum (hilum splenicum), on the inner surface of the spleen.',
            'metadata' => [
                'rubric' => ['accepted' => ['hilum', 'hilus']],
            ],
        ],
        [
            'key' => 'spleen.short.red-cells',
            'type' => 'short_answer',
            'question' => 'Which blood cells does the red pulp of the spleen remove when they grow old?',
            'difficulty' => 2,
            'explanation' => 'Red blood cells (erythrocytes), after about 120 days, when they have become too stiff to squeeze through the red pulp.',
            'metadata' => [
                'rubric' => ['accepted' => ['red blood', 'red cell', 'erythrocyte', 'rbc']],
            ],
        ],
    ],

];

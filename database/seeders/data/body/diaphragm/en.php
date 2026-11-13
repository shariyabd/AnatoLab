<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Diaphragm — English source (handover 19, contracts C2 and C4).
|
| Lane B1-CARDIO-RESP. Format: database/seeders/data/body/README.md.
| Structure nodes are the seven BodyParts3D regions written into
| public/models/bp3d/organs/diaphragm.glb and listed for this organ in
| public/models/bp3d/manifest.json. BodyParts3D has no separate aortic hiatus
| region, so the aortic opening is taught in prose only.
*/

return [

    'organ' => [
        'name' => 'Diaphragm',
        'scientific_name' => 'Diaphragma',
        'system' => 'respiratory',
        'tagline' => 'The muscle behind every breath',
        'description' => 'A thin, dome-shaped sheet of muscle and tendon that separates the chest from the abdomen. '
            .'It is the main muscle of breathing: each time it contracts it flattens and pulls downwards, enlarging '
            .'the chest so that air rushes into the lungs.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Between the chest and the abdomen, attached to the lower ribs, the sternum and the lumbar spine'],
            ['icon' => 'lungs', 'label' => 'Share of quiet breathing', 'value' => 'About three quarters of the air you breathe at rest'],
            ['icon' => 'ruler', 'label' => 'How far it moves', 'value' => 'About 1–2 cm in a quiet breath, up to 10 cm in a deep one'],
            ['icon' => 'brain', 'label' => 'Nerve supply', 'value' => 'The two phrenic nerves, from spinal cord segments C3, C4 and C5'],
            ['icon' => 'layers', 'label' => 'Main openings', 'value' => 'Three: for the inferior vena cava (T8), the oesophagus (T10) and the aorta (T12)'],
        ],
        'did_you_know' => 'A hiccup is a sudden, involuntary twitch of the diaphragm. A split second after it pulls air '
            .'in, the vocal folds snap shut and stop the air, and that is the “hic” you hear.',
        'medical_importance' => 'Because the phrenic nerves leave the spinal cord high in the neck — remember “C3, 4 '
            .'and 5 keep the diaphragm alive” — an injury to the spinal cord above that level stops breathing, and the '
            .'person needs a ventilator. A hiatus hernia, where part of the stomach slides up through the oesophageal '
            .'opening, is a common cause of heartburn. And because the phrenic nerve also carries sensation, irritation '
            .'under the diaphragm, from a gallbladder or a ruptured spleen, is often felt as pain at the tip of the shoulder.',
    ],

    'structures' => [
        [
            'slug' => 'central-tendon',
            'name' => 'Central tendon',
            'taTerm' => 'Centrum tendineum',
            'node' => 'diaphragm__central-tendon',
            'description' => 'A strong, flat sheet of tendon shaped like a three-leaf clover, forming the top of the '
                .'diaphragm.',
            'function' => 'All the muscle fibres of the diaphragm pull on it, so when they contract the whole centre '
                .'is drawn down. The heart rests on it, attached through the fibrous pericardium.',
            'location' => 'The flat top of the diaphragm, just under the heart, a little in front of the centre.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-dome',
            'name' => 'Right dome',
            'taTerm' => 'Cupula diaphragmatis dextra',
            'node' => 'diaphragm__right-dome',
            'description' => 'The right half of the diaphragm’s dome, made of muscle fibres curving up over the liver.',
            'function' => 'Contracts and flattens with each breath in, enlarging the right side of the chest for the '
                .'right lung.',
            'location' => 'Under the right lung, pushed higher than the left by the liver beneath it — up to about the '
                .'fifth rib after breathing out.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-dome',
            'name' => 'Left dome',
            'taTerm' => 'Cupula diaphragmatis sinistra',
            'node' => 'diaphragm__left-dome',
            'description' => 'The left half of the diaphragm’s dome, curving up over the stomach and spleen.',
            'function' => 'Contracts and flattens with each breath in, enlarging the left side of the chest for the '
                .'left lung and the heart.',
            'location' => 'Under the left lung and the heart, sitting a little lower than the right dome.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-crus',
            'name' => 'Right crus (lumbar part)',
            'taTerm' => 'Crus dextrum',
            'node' => 'diaphragm__right-crus',
            'description' => 'A thick, tendon-like band of muscle that anchors the back of the diaphragm to the spine. '
                .'It is longer and larger than the left crus.',
            'function' => 'Anchors the diaphragm so that the domes can pull down against it. Its fibres loop around the '
                .'oesophagus and act like an extra valve that keeps stomach acid from rising.',
            'location' => 'At the back of the abdomen, attached to the front of the first three lumbar vertebrae, right '
                .'of the midline.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-crus',
            'name' => 'Left crus (lumbar part)',
            'taTerm' => 'Crus sinistrum',
            'node' => 'diaphragm__left-crus',
            'description' => 'The smaller band of muscle that anchors the back of the diaphragm to the left side of the '
                .'spine.',
            'function' => 'Holds the back of the diaphragm steady during breathing. Together with the right crus it '
                .'forms an arch over the aorta.',
            'location' => 'At the back of the abdomen, attached to the first two lumbar vertebrae, left of the midline.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'oesophageal-hiatus',
            'name' => 'Oesophageal hiatus',
            'taTerm' => 'Hiatus oesophageus',
            'node' => 'diaphragm__oesophageal-hiatus',
            'description' => 'An oval opening in the muscular part of the diaphragm through which the oesophagus passes '
                .'from the chest into the abdomen.',
            'function' => 'Lets the oesophagus and the vagus nerves through. The muscle around it squeezes the '
                .'oesophagus, helping the lower oesophageal sphincter keep acid in the stomach.',
            'location' => 'Just left of the midline, at the level of the tenth thoracic vertebra (T10), formed by the '
                .'fibres of the right crus.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'caval-opening',
            'name' => 'Caval opening (for the inferior vena cava)',
            'taTerm' => 'Foramen venae cavae',
            'node' => 'diaphragm__caval-opening',
            'description' => 'An opening in the central tendon through which the inferior vena cava passes to reach the '
                .'heart.',
            'function' => 'Carries the inferior vena cava from the abdomen into the chest. Because it sits in tendon, '
                .'it is pulled wider, not squeezed, when you breathe in, which helps blood flow back to the heart.',
            'location' => 'In the right part of the central tendon, at the level of the eighth thoracic vertebra (T8) — '
                .'the highest of the three main openings.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The diaphragm is shaped like an upside-down bowl, with its muscle fibres fanning out from a '
            .'central tendon to the lower ribs, the sternum and the spine. About fifteen times a minute, the breathing '
            .'centre in the brainstem sends a burst of signals down the phrenic nerves. The muscle fibres contract and '
            .'pull the central tendon down, flattening the dome. The chest gets taller, the pressure inside it drops '
            .'below the air pressure outside, and air rushes into the lungs. At the same moment the abdominal organs are '
            .'pushed down, which is why your belly moves out when you breathe in. When the signals stop, the diaphragm '
            .'relaxes, the stretched lungs spring back, and air flows out — quiet breathing out needs no effort at all. '
            .'Held tight against a closed throat, the diaphragm also helps you cough, sneeze, lift heavy things and push '
            .'during childbirth.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Running, swimming and games make the diaphragm work harder, keeping it strong like any other muscle.'],
            ['icon' => 'lungs', 'title' => 'Deep, slow breaths', 'detail' => 'A few minutes of belly breathing each day uses the diaphragm’s full range and can calm you when stressed.'],
            ['icon' => 'body', 'title' => 'Upright posture', 'detail' => 'Slumping over a desk or phone squashes the abdomen and gives the diaphragm less room to move down.'],
            ['icon' => 'weight', 'title' => 'A healthy weight', 'detail' => 'Fat inside the abdomen pushes up on the diaphragm, making each breath shallower and a hiatus hernia more likely.'],
            ['icon' => 'clock', 'title' => 'Sensible meal times', 'detail' => 'Smaller meals, and not lying down for two to three hours after eating, stop the stomach pressing up against the hiatus.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Years of smoking cause emphysema, which overinflates the lungs and flattens the diaphragm so it can no longer pull well.'],
            ['icon' => 'weight', 'title' => 'Obesity', 'detail' => 'Extra fat in the abdomen raises pressure under the diaphragm, stretching the hiatus and restricting breathing.'],
            ['icon' => 'alert', 'title' => 'Straining', 'detail' => 'Heavy lifting with a held breath, a long-lasting cough or constipation push the abdomen up against the diaphragm and can widen its openings.'],
            ['icon' => 'x-circle', 'title' => 'Serious injury', 'detail' => 'A high-speed road crash, a fall from a height or a stab wound can tear the diaphragm.'],
            ['icon' => 'zap', 'title' => 'Neck spinal cord injury', 'detail' => 'Damage above the C3–C5 segments cuts the phrenic nerve signals, leaving the diaphragm unable to contract.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The breathing centre in the brainstem sets my rhythm, sending me a burst of signals for every breath — faster when carbon dioxide in the blood rises.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'My orders travel down the spinal cord and leave it at C3, C4 and C5 as the phrenic nerves, one for each half of me.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'mechanical', 'message' => 'When I pull down, the pressure around the lungs falls and they are stretched open, so air flows in; when I relax, they recoil and push it out.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'mechanical', 'message' => 'The heart sits on my central tendon, and every breath in lowers the pressure in the chest, helping blood flow back up the inferior vena cava.'],
            ['partner' => 'Oesophagus', 'organ' => 'esophagus', 'channel' => 'mechanical', 'message' => 'The fibres of my right crus pinch the oesophagus as it passes through me, helping to keep stomach acid where it belongs.'],
        ],
        'narration' => 'I am your diaphragm, a dome of muscle stretched across your body like a floor between your '
            .'chest and your belly. You hardly ever notice me, yet I have never taken a day off. Every few seconds your '
            .'brain sends me a signal and I pull down, making room for your lungs to fill with air. Then I relax and '
            .'the air flows out again. Put a hand on your stomach and breathe slowly — feel it rise? That is me at '
            .'work. I help you cough, sneeze, laugh and even hiccup. To help me, sit up straight, stay active, and '
            .'take a few slow, deep breaths every day.',
        'daily_numbers' => [
            ['label' => 'Contractions', 'value' => 'About 20,000 a day'],
            ['label' => 'Air moved at rest', 'value' => 'About half a litre per breath'],
            ['label' => 'Movement in a quiet breath', 'value' => 'About 1–2 cm'],
            ['label' => 'Movement in the deepest breath', 'value' => 'Up to about 10 cm'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'hiatus-hernia',
            'name' => 'Hiatus hernia',
            'category' => 'lifestyle',
            'visual_preset' => 'enlargement',
            'intensity' => 0.6,
            'target_structure' => 'diaphragm__oesophageal-hiatus',
            'summary' => 'The oesophageal opening in the diaphragm becomes stretched and wide, and the top of the stomach '
                .'slides up through it into the chest. Acid then escapes into the oesophagus more easily.',
            'causes' => [
                'Extra weight around the abdomen',
                'Weakening of the muscle with age',
                'Repeated straining from heavy lifting, a long-term cough or constipation',
                'Pregnancy',
            ],
            'signs' => [
                'Often no symptoms',
                'Heartburn and a sour taste, especially when lying down or bending over',
                'Frequent burping',
                'Difficulty swallowing in larger hernias',
            ],
            'prevention' => [
                'Keep a healthy weight',
                'Eat smaller meals and wait two to three hours after eating before lying down',
                'Lift heavy objects with your legs and do not hold your breath and strain',
                'Do not smoke',
            ],
        ],
        [
            'slug' => 'diaphragm-paralysis',
            'name' => 'Paralysis of the diaphragm',
            'category' => 'injury',
            'visual_preset' => 'atrophy',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'When the phrenic nerve on one or both sides stops working, that half of the diaphragm can no '
                .'longer contract. Unused, the muscle thins and the dome rides up into the chest.',
            'causes' => [
                'Injury to the spinal cord in the neck, above C3–C5',
                'Damage to a phrenic nerve during heart or chest surgery',
                'A tumour in the chest pressing on the nerve',
                'Nerve diseases such as motor neurone disease or Guillain–Barré syndrome',
            ],
            'signs' => [
                'Breathlessness, especially when lying flat',
                'Poor sleep and morning headaches if both sides are affected',
                'A raised dome on a chest X-ray, sometimes found by chance when only one side is affected',
            ],
            'prevention' => [
                'Always wear a seat belt, and a helmet on a motorbike or bicycle',
                'Never dive into shallow or unknown water',
                'See a doctor early about unexplained breathlessness',
            ],
        ],
        [
            'slug' => 'diaphragm-rupture',
            'name' => 'Traumatic rupture of the diaphragm',
            'category' => 'injury',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.6,
            'target_structure' => 'diaphragm__left-dome',
            'summary' => 'A tear in the diaphragm caused by a violent blow or a wound. It happens most often on the left, '
                .'because the liver shields the right side, and abdominal organs can slip up through the tear into the chest.',
            'causes' => [
                'A high-speed road traffic accident that crushes the abdomen',
                'A fall from a height',
                'A stab or gunshot wound to the lower chest or upper abdomen',
            ],
            'signs' => [
                'Chest or abdominal pain, sometimes felt in the shoulder tip',
                'Breathlessness',
                'Bowel sounds heard over the chest',
                'It can be missed at first and only found months later',
            ],
            'prevention' => [
                'Wear a seat belt on every journey',
                'Follow road safety rules and never ride on the roof or footboard of a bus or train',
                'Anyone badly hurt in a crash should be checked in hospital, even if they feel well',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'diaphragm-the-breathing-muscle',
            'title' => 'The Diaphragm: How a Breath Begins',
            'description' => 'Explore the dome of muscle under your lungs, find its parts and openings, and see how it pulls every breath into your chest.',
            'objective' => 'Identify the parts and openings of the diaphragm and explain how its contraction makes air flow into the lungs.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'You take about 20,000 breaths a day, and nearly every one begins with the same muscle. In this lesson you will explore the diaphragm, find the holes that let other structures pass through it, and work out why air flows in when it contracts.',
                        'outcomes' => [
                            'Find the central tendon, the right and left domes, the two crura and the openings for the oesophagus and the inferior vena cava.',
                            'Explain how contraction of the diaphragm draws air into the lungs.',
                            'Explain why a spinal cord injury in the neck can stop breathing.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The dome',
                    'payload' => [
                        'instruction' => 'Look at the diaphragm from the front. Find the central tendon at the top, the right dome, which sits higher over the liver, and the left dome.',
                        'structures' => ['central-tendon', 'right-dome', 'left-dome'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Anchors and openings',
                    'payload' => [
                        'instruction' => 'Turn the diaphragm to look from behind. Find the right and left crura anchoring it to the spine, the oesophageal hiatus, and the caval opening in the central tendon.',
                        'structures' => ['right-crus', 'left-crus', 'oesophageal-hiatus', 'caval-opening'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How a breath happens',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Breathing in',
                                'body' => 'The phrenic nerves carry a signal from the brainstem and the muscle fibres contract. They pull the central tendon down, flattening the dome. The chest becomes taller, the pressure inside it drops, and air flows in through the nose and windpipe to fill the lungs.',
                            ],
                            [
                                'heading' => 'Breathing out',
                                'body' => 'When the signal stops, the diaphragm relaxes and is pushed back up by the abdominal organs. The stretched lungs recoil and air flows out. At rest this takes no effort; when you blow hard, your abdominal muscles push the diaphragm up faster.',
                            ],
                            [
                                'heading' => 'Three main openings',
                                'body' => 'The inferior vena cava passes through the central tendon at T8, the oesophagus through the muscular hiatus at T10, and the aorta behind the crura at T12. A memory aid: “I ate (8) ten eggs at twelve” — IVC, oesophagus, aorta.',
                            ],
                            [
                                'heading' => 'C3, 4 and 5',
                                'body' => 'The phrenic nerves leave the spinal cord at the third, fourth and fifth neck segments. An injury below them may paralyse the legs and arms but spare breathing; an injury above them stops the diaphragm.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Highest to lowest',
                    'payload' => [
                        'instruction' => 'Select the two openings shown on the model in order from highest to lowest in the body: first the one at T8, then the one at T10.',
                        'structures' => ['caval-opening', 'oesophageal-hiatus'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What does the diaphragm do when you breathe in?',
                        'reference' => 'diaphragm-the-breathing-muscle.breathing-in',
                    ],
                    'question' => [
                        'explanation' => 'The diaphragm contracts and flattens, moving down. This makes the chest taller, lowers the pressure inside it, and draws air into the lungs.',
                        'options' => [
                            ['value' => 'contracts-down', 'label' => 'It contracts, flattens and moves down', 'correct' => true],
                            ['value' => 'relaxes-up', 'label' => 'It relaxes and moves up'],
                            ['value' => 'still', 'label' => 'It stays still while the ribs do all the work'],
                            ['value' => 'pushes-air', 'label' => 'It squeezes the lungs to push air in'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Lie on your back and put a book on your belly, then breathe slowly. Describe what the book does and explain it using what you know about the diaphragm and the abdominal organs.',
                        'placeholder' => 'Where do the abdominal organs go when the dome flattens?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'diaphragm.spatial.central-tendon',
            'type' => 'spatial',
            'question' => 'Find the flat, clover-shaped sheet of tendon at the top of the diaphragm on which the heart rests.',
            'answer' => 'central-tendon',
            'difficulty' => 2,
            'explanation' => 'The central tendon is where all the muscle fibres of the diaphragm insert. The heart’s fibrous covering is attached to its upper surface.',
        ],
        [
            'key' => 'diaphragm.spatial.right-dome',
            'type' => 'spatial',
            'question' => 'Find the half of the diaphragm that sits higher because the liver lies underneath it.',
            'answer' => 'right-dome',
            'difficulty' => 1,
            'explanation' => 'The right dome is pushed up by the large liver below it, so it sits higher than the left dome.',
            'metadata' => ['hint' => 'The liver is on the body’s right side.'],
        ],
        [
            'key' => 'diaphragm.spatial.oesophageal-hiatus',
            'type' => 'spatial',
            'question' => 'Find the opening through which the oesophagus passes from the chest into the abdomen.',
            'answer' => 'oesophageal-hiatus',
            'difficulty' => 2,
            'explanation' => 'The oesophageal hiatus lies at the level of T10, in the muscular part of the diaphragm formed by the right crus. If it widens, part of the stomach can slide through as a hiatus hernia.',
        ],
        [
            'key' => 'diaphragm.spatial.caval-opening',
            'type' => 'spatial',
            'question' => 'Find the opening in the central tendon that lets the inferior vena cava pass up to the heart.',
            'answer' => 'caval-opening',
            'difficulty' => 3,
            'explanation' => 'The caval opening lies in the central tendon at T8, the highest of the three main openings. Being in tendon, it widens when you breathe in.',
        ],
        [
            'key' => 'diaphragm.spatial.right-crus',
            'type' => 'spatial',
            'question' => 'Find the larger of the two muscular bands that anchor the back of the diaphragm to the lumbar spine.',
            'answer' => 'right-crus',
            'difficulty' => 3,
            'explanation' => 'The right crus attaches to the first three lumbar vertebrae and is larger than the left. Its fibres loop around the oesophageal hiatus.',
            'metadata' => ['hint' => 'Look at the back of the diaphragm, where it reaches down to the spine.'],
        ],
        [
            'key' => 'diaphragm.mcq.breathing-in',
            'type' => 'mcq',
            'question' => 'When you breathe in, what happens to the diaphragm?',
            'difficulty' => 1,
            'explanation' => 'The diaphragm contracts and flattens, moving down. The chest becomes taller, pressure inside falls, and air flows into the lungs.',
            'options' => [
                ['value' => 'contracts-down', 'label' => 'It contracts and moves down', 'correct' => true],
                ['value' => 'relaxes-up', 'label' => 'It relaxes and moves up'],
                ['value' => 'contracts-up', 'label' => 'It contracts and moves up'],
                ['value' => 'nothing', 'label' => 'It does not move'],
            ],
        ],
        [
            'key' => 'diaphragm.mcq.nerve',
            'type' => 'mcq',
            'question' => 'Which nerve makes the diaphragm contract?',
            'difficulty' => 2,
            'explanation' => 'The phrenic nerve, one on each side, arises from the C3, C4 and C5 segments of the spinal cord in the neck.',
            'options' => [
                ['value' => 'vagus', 'label' => 'The vagus nerve'],
                ['value' => 'phrenic', 'label' => 'The phrenic nerve', 'correct' => true],
                ['value' => 'intercostal', 'label' => 'The intercostal nerves'],
                ['value' => 'sciatic', 'label' => 'The sciatic nerve'],
            ],
        ],
        [
            'key' => 'diaphragm.mcq.right-dome-higher',
            'type' => 'mcq',
            'question' => 'Why does the right dome of the diaphragm sit higher than the left?',
            'difficulty' => 2,
            'explanation' => 'The liver, the largest organ in the abdomen, lies under the right dome and pushes it upwards. The heart sits over the left side and presses it down slightly.',
            'options' => [
                ['value' => 'heart', 'label' => 'Because the heart lies under it'],
                ['value' => 'liver', 'label' => 'Because the liver lies under it', 'correct' => true],
                ['value' => 'stronger', 'label' => 'Because its muscle is stronger'],
                ['value' => 'stomach', 'label' => 'Because the stomach lies under it'],
            ],
        ],
        [
            'key' => 'diaphragm.mcq.t8',
            'type' => 'mcq',
            'question' => 'Which structure passes through the diaphragm’s central tendon at the level of the eighth thoracic vertebra (T8)?',
            'difficulty' => 3,
            'explanation' => 'The inferior vena cava passes through the caval opening at T8. The oesophagus passes at T10 and the aorta at T12.',
            'options' => [
                ['value' => 'aorta', 'label' => 'The aorta'],
                ['value' => 'oesophagus', 'label' => 'The oesophagus'],
                ['value' => 'ivc', 'label' => 'The inferior vena cava', 'correct' => true],
                ['value' => 'trachea', 'label' => 'The windpipe'],
            ],
        ],
        [
            'key' => 'diaphragm.mcq.scenario-hiccups',
            'type' => 'mcq',
            'question' => 'Rafi gulps down a fizzy drink and a large lunch very quickly, and a few minutes later he starts to hiccup. What is happening in his body?',
            'difficulty' => 2,
            'explanation' => 'A stretched stomach can irritate the diaphragm and its nerves, triggering sudden involuntary contractions. Each one sucks in air, the vocal folds snap shut, and the result is the “hic” sound.',
            'options' => [
                ['value' => 'spasm', 'label' => 'His diaphragm is contracting suddenly and involuntarily, and his vocal folds snap shut each time', 'correct' => true],
                ['value' => 'heart', 'label' => 'His heart is skipping beats'],
                ['value' => 'lungs', 'label' => 'Food has gone into his lungs'],
                ['value' => 'stomach', 'label' => 'His stomach is making the sound as it digests'],
            ],
        ],
        [
            'key' => 'diaphragm.mcq.scenario-neck-injury',
            'type' => 'mcq',
            'question' => 'A young man dives into a shallow pond and breaks his neck, injuring the spinal cord at the level of C2. He cannot breathe on his own. Why?',
            'difficulty' => 3,
            'explanation' => 'The phrenic nerves leave the spinal cord at C3, C4 and C5. An injury above that level stops signals from the brainstem reaching them, so the diaphragm cannot contract. He will need a ventilator to breathe.',
            'options' => [
                ['value' => 'phrenic-cut-off', 'label' => 'Signals from the brain can no longer reach the phrenic nerves, so the diaphragm cannot contract', 'correct' => true],
                ['value' => 'lungs-damaged', 'label' => 'The fall has punctured both his lungs'],
                ['value' => 'windpipe', 'label' => 'His windpipe is blocked by water'],
                ['value' => 'ribs', 'label' => 'His ribs have broken, so his chest cannot move'],
            ],
        ],
        [
            'key' => 'diaphragm.short.nerve',
            'type' => 'short_answer',
            'question' => 'Name the nerve that supplies the diaphragm and makes it contract.',
            'difficulty' => 2,
            'explanation' => 'The phrenic nerve, from spinal cord segments C3, C4 and C5.',
            'metadata' => [
                'rubric' => ['accepted' => ['phrenic']],
                'hint' => '“C3, 4 and 5 keep the diaphragm alive.”',
            ],
        ],
        [
            'key' => 'diaphragm.short.direction',
            'type' => 'short_answer',
            'question' => 'In which direction does the diaphragm move when it contracts as you breathe in?',
            'difficulty' => 1,
            'explanation' => 'Downwards. It flattens as it contracts, making the chest taller so the lungs can fill.',
            'metadata' => [
                'rubric' => ['accepted' => ['down', 'flatten', 'lower', 'inferior']],
            ],
        ],
    ],

];

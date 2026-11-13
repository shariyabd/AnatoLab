<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Adrenal glands — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder. Structure nodes are the ones A1-MAP-VISCERA wrote
| into public/models/bp3d/organs/adrenal-glands.glb (BodyParts3D glands and
| their suprarenal vessels).
*/

return [

    'organ' => [
        'name' => 'Adrenal glands',
        'scientific_name' => 'Glandulae suprarenales',
        'system' => 'endocrine',
        'tagline' => 'Your emergency and endurance glands',
        'description' => 'Two small glands that sit like caps on top of the kidneys. Each is really two glands '
            .'in one: an outer cortex that makes the steroid hormones cortisol and aldosterone, and an inner '
            .'medulla that releases adrenaline within seconds when you are frightened or excited.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'On top of each kidney, against the back wall of the abdomen'],
            ['icon' => 'layers', 'label' => 'Two parts', 'value' => 'Outer cortex (about 90%) and inner medulla (about 10%)'],
            ['icon' => 'weight', 'label' => 'Weight', 'value' => 'About 4–5 grams each'],
            ['icon' => 'ruler', 'label' => 'Shape', 'value' => 'Right gland like a pyramid, left gland like a crescent moon'],
            ['icon' => 'droplet', 'label' => 'Main hormones', 'value' => 'Cortisol, aldosterone, adrenaline and noradrenaline'],
            ['icon' => 'heart-pulse', 'label' => 'Blood supply', 'value' => 'Three arteries to each gland — one of the richest supplies in the body'],
        ],
        'did_you_know' => 'The adrenal medulla is really a piece of the nervous system. Its cells are nerve cells '
            .'that never grew fibres. When a sympathetic nerve fires, they pour adrenaline straight into the '
            .'blood, which is why a sudden fright can set your heart pounding within seconds.',
        'medical_importance' => 'The adrenal cortex is essential for life. Without cortisol and aldosterone, blood '
            .'pressure, blood sugar and salt balance collapse, as happens in Addison’s disease. Too much cortisol — '
            .'most often from long courses of steroid medicines — causes Cushing’s syndrome. Rare tumours of the '
            .'medulla release bursts of adrenaline that cause dangerous spikes in blood pressure. The right '
            .'suprarenal vein is very short and opens straight into the inferior vena cava, which makes removing '
            .'the right gland delicate surgery.',
    ],

    'structures' => [
        [
            'slug' => 'right-adrenal-gland',
            'name' => 'Right adrenal gland',
            'taTerm' => 'Glandula suprarenalis dextra',
            'node' => 'adrenal-glands__right-adrenal-gland',
            'description' => 'The right gland, shaped roughly like a pyramid, sitting on the upper pole of the right kidney.',
            'function' => 'Its cortex makes cortisol, aldosterone and small amounts of androgens; its medulla '
                .'releases adrenaline and noradrenaline.',
            'location' => 'On top of the right kidney, behind the liver and tucked against the inferior vena cava.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-adrenal-gland',
            'name' => 'Left adrenal gland',
            'taTerm' => 'Glandula suprarenalis sinistra',
            'node' => 'adrenal-glands__left-adrenal-gland',
            'description' => 'The left gland, shaped like a crescent, curving down the inner edge of the left kidney.',
            'function' => 'Makes the same hormones as the right gland. The two glands share the work, so a person '
                .'can live normally with only one.',
            'location' => 'On the upper inner border of the left kidney, behind the stomach and pancreas, beside the aorta.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-middle-suprarenal-artery',
            'name' => 'Right middle suprarenal artery',
            'taTerm' => 'Arteria suprarenalis media dextra',
            'node' => 'adrenal-glands__right-middle-suprarenal-artery',
            'description' => 'A small artery that springs directly from the abdominal aorta.',
            'function' => 'Brings oxygen-rich blood straight from the aorta to the middle of the right gland.',
            'location' => 'From the right side of the abdominal aorta, just above the renal arteries, passing behind '
                .'the inferior vena cava to the right gland.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-middle-suprarenal-artery',
            'name' => 'Left middle suprarenal artery',
            'taTerm' => 'Arteria suprarenalis media sinistra',
            'node' => 'adrenal-glands__left-middle-suprarenal-artery',
            'description' => 'A small artery from the abdominal aorta to the left gland.',
            'function' => 'Brings oxygen-rich blood straight from the aorta to the left gland.',
            'location' => 'From the left side of the abdominal aorta, just above the renal arteries, running outwards to the left gland.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-inferior-suprarenal-artery',
            'name' => 'Right inferior suprarenal artery',
            'taTerm' => 'Arteria suprarenalis inferior dextra',
            'node' => 'adrenal-glands__right-inferior-suprarenal-artery',
            'description' => 'A small branch of the right renal artery.',
            'function' => 'Supplies the lower part of the right gland with blood from the kidney’s own artery.',
            'location' => 'Rises from the right renal artery and climbs to the base of the right gland.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-inferior-suprarenal-artery',
            'name' => 'Left inferior suprarenal artery',
            'taTerm' => 'Arteria suprarenalis inferior sinistra',
            'node' => 'adrenal-glands__left-inferior-suprarenal-artery',
            'description' => 'A small branch of the left renal artery.',
            'function' => 'Supplies the lower part of the left gland with blood from the kidney’s own artery.',
            'location' => 'Rises from the left renal artery and climbs to the lower edge of the left gland.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-suprarenal-vein',
            'name' => 'Right suprarenal vein',
            'taTerm' => 'Vena suprarenalis dextra',
            'node' => 'adrenal-glands__right-suprarenal-vein',
            'description' => 'A single, very short vein that drains the right gland.',
            'function' => 'Carries hormone-rich blood out of the gland directly into the inferior vena cava, so '
                .'adrenaline reaches the heart within moments.',
            'location' => 'Leaves the front of the right gland and opens almost at once into the back of the inferior vena cava.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-suprarenal-vein',
            'name' => 'Left suprarenal vein',
            'taTerm' => 'Vena suprarenalis sinistra',
            'node' => 'adrenal-glands__left-suprarenal-vein',
            'description' => 'A longer vein that drains the left gland.',
            'function' => 'Carries adrenaline and cortisol away from the left gland into the left renal vein.',
            'location' => 'Runs down from the front of the left gland to join the left renal vein.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'Each adrenal gland is two glands wrapped together. The outer cortex is built in three '
            .'layers. The outermost layer makes aldosterone, which tells the kidneys to hold on to salt and water '
            .'and so keeps blood pressure up. The middle layer makes cortisol, the hormone of long-lasting stress: '
            .'it raises blood glucose, helps you cope with illness and hunger, and calms inflammation. Cortisol '
            .'follows a daily rhythm and is highest soon after you wake. The inner layer makes small amounts of '
            .'androgens, which help body hair grow at puberty. In the centre, the medulla works like part of the '
            .'nervous system. When you are startled, sympathetic nerves fire and within seconds the medulla floods '
            .'the blood with adrenaline and noradrenaline. Your heart beats faster and harder, your airways widen, '
            .'your liver releases glucose and blood shifts from the gut to the muscles — the fight-or-flight '
            .'response. The pituitary controls cortisol through ACTH, and the kidneys control aldosterone through renin.',
        'needs' => [
            ['icon' => 'moon', 'title' => 'Regular, sound sleep', 'detail' => 'Cortisol follows a daily rhythm set by sleep. Regular bedtimes keep it high in the morning and low at night.'],
            ['icon' => 'heart', 'title' => 'Ways to calm down', 'detail' => 'Time with friends, prayer, hobbies or slow breathing switch off the stress response so adrenaline and cortisol can fall again.'],
            ['icon' => 'activity', 'title' => 'Regular physical activity', 'detail' => 'Exercise uses the adrenaline surge the way it was designed to be used and trains the body to recover faster after stress.'],
            ['icon' => 'clock', 'title' => 'Regular meals', 'detail' => 'Eating at steady times stops blood sugar dropping low, which would otherwise trigger an adrenaline rush.'],
            ['icon' => 'shield-check', 'title' => 'Steroid medicines only under supervision', 'detail' => 'After long use, steroid tablets must never be stopped suddenly, because the glands need time to restart.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Stress that never ends', 'detail' => 'Cortisol that stays high for weeks raises blood sugar and blood pressure, weakens immunity and disturbs sleep.'],
            ['icon' => 'x-circle', 'title' => 'Misused steroid medicines', 'detail' => 'Unprescribed steroid tablets, injections or strong skin creams — sometimes sold for weight gain or skin lightening — suppress the glands and can cause Cushing’s syndrome.'],
            ['icon' => 'zap', 'title' => 'Too much caffeine and energy drinks', 'detail' => 'Large amounts increase adrenaline release, causing a racing heart, jitters and poor sleep.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Nicotine triggers adrenaline release with every cigarette, raising heart rate and blood pressure.'],
            ['icon' => 'dna', 'title' => 'Tuberculosis and severe infections', 'detail' => 'Tuberculosis can destroy the adrenal cortex, and it is still a cause of Addison’s disease where TB is common.'],
        ],
        'communication' => [
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'The pituitary sends me ACTH through the blood, telling my cortex to make cortisol. My cortisol then tells the pituitary to ease off.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'When your brain senses danger, sympathetic nerves run down the spinal cord straight to my medulla, and I release adrenaline within seconds.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'My aldosterone tells the kidneys to keep sodium and water and let potassium go. When blood pressure falls, the kidneys release renin, which ends up telling me to make more.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'hormone', 'message' => 'My adrenaline makes your heart beat faster and more forcefully, pumping more blood to your muscles.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'hormone', 'message' => 'Adrenaline and cortisol tell the liver to release glucose, so your muscles and brain have fuel in an emergency.'],
        ],
        'narration' => 'I am your adrenal glands — two small caps sitting on top of your kidneys. Have you ever '
            .'jumped at a sudden noise and felt your heart pound? That was me. My inner medulla released adrenaline '
            .'into your blood within seconds, speeding up your heart, opening your airways and sending sugar to '
            .'your muscles. My outer cortex works more quietly all day long. Its cortisol keeps your blood sugar '
            .'steady and helps you cope with illness, and its aldosterone works with your kidneys to hold up your '
            .'blood pressure. I am built for short bursts, not endless alarm. So here is my tip: after a stressful '
            .'day, move your body and sleep well, so I can switch the alarm off.',
        'daily_numbers' => [
            ['label' => 'Cortisol made', 'value' => 'About 10–20 milligrams a day'],
            ['label' => 'Cortisol peak', 'value' => 'About 30–45 minutes after waking'],
            ['label' => 'Aldosterone made', 'value' => 'About 0.1–0.15 milligrams a day'],
            ['label' => 'Adrenaline response', 'value' => 'Within a few seconds of a fright'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'addisons-disease',
            'name' => 'Addison’s disease (adrenal insufficiency)',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'The adrenal cortex is destroyed and shrinks, so it cannot make enough cortisol and '
                .'aldosterone. Without treatment a sudden crisis with very low blood pressure can be life-threatening, '
                .'but daily hormone tablets allow a normal life.',
            'causes' => [
                'An autoimmune attack on the adrenal cortex',
                'Tuberculosis of the adrenal glands',
                'Rarely, other infections, bleeding into the glands or cancer spread',
            ],
            'signs' => [
                'Constant tiredness and muscle weakness',
                'Weight loss and poor appetite',
                'Dizziness on standing, from low blood pressure',
                'Darker skin, especially in skin creases, scars and gums',
                'Craving for salt',
            ],
            'prevention' => [
                'Treat tuberculosis early and complete the full course of medicine',
                'See a doctor about lasting tiredness with weight loss and dizziness',
                'People with Addison’s disease should carry a card saying they take steroid medicine',
            ],
        ],
        [
            'slug' => 'cushings-syndrome',
            'name' => 'Cushing’s syndrome',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'The body is exposed to too much cortisol for a long time — most often from steroid '
                .'medicines, and less often from a tumour. When a pituitary tumour makes too much ACTH, both adrenal '
                .'glands grow larger.',
            'causes' => [
                'Long-term use of steroid tablets, injections or strong steroid creams',
                'A pituitary tumour making too much ACTH',
                'A tumour in one adrenal gland',
            ],
            'signs' => [
                'Weight gain in the face, neck and belly, with thin arms and legs',
                'Wide purple stretch marks on the belly',
                'Thin skin that bruises easily',
                'High blood pressure and high blood sugar',
                'Weak muscles and bones',
            ],
            'prevention' => [
                'Use steroid medicines only on prescription and for as short a time as needed',
                'Avoid weight-gain pills and skin-lightening creams of unknown content',
                'Have blood pressure and blood sugar checked while on long-term steroids',
            ],
        ],
        [
            'slug' => 'phaeochromocytoma',
            'name' => 'Phaeochromocytoma',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'adrenal-glands__right-adrenal-gland',
            'summary' => 'A rare, usually non-cancerous tumour of the adrenal medulla. It releases bursts of '
                .'adrenaline and noradrenaline without any fright to trigger them.',
            'causes' => [
                'Often no clear cause',
                'Some inherited gene changes that run in families',
            ],
            'signs' => [
                'Attacks of pounding heartbeat, headache and heavy sweating',
                'Very high blood pressure, sometimes in sudden spikes',
                'Pale skin, shaking and anxiety during attacks',
            ],
            'prevention' => [
                'It cannot be prevented, but early diagnosis and surgery usually cure it',
                'Relatives of people with the inherited form may be offered genetic testing',
                'A young person with very high blood pressure should always be checked for a cause',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'adrenal-glands-two-glands-in-one',
            'title' => 'The Adrenal Glands: Two Glands in One',
            'description' => 'Find the adrenal glands on the kidneys, trace their blood supply, and discover why each one is really two glands with very different jobs.',
            'objective' => 'Identify the adrenal glands and their vessels, and compare the hormones and control of the cortex and medulla.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your adrenal glands help you survive a fright in seconds and a long illness over weeks. They manage both because each gland has two very different parts.',
                        'outcomes' => [
                            'Find the right and left adrenal glands and tell them apart by shape.',
                            'Trace the arteries that supply them and the veins that drain them.',
                            'Compare what the cortex and the medulla make and what controls each.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the two glands',
                    'payload' => [
                        'instruction' => 'Find the right adrenal gland, shaped like a small pyramid, and the left adrenal gland, shaped like a crescent. Each sits on the upper pole of a kidney.',
                        'structures' => ['right-adrenal-gland', 'left-adrenal-gland'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Follow the blood',
                    'payload' => [
                        'instruction' => 'Find the middle suprarenal arteries coming from the aorta and the inferior suprarenal arteries coming from the renal arteries. Then find the two suprarenal veins and compare their lengths.',
                        'structures' => [
                            'right-middle-suprarenal-artery',
                            'left-middle-suprarenal-artery',
                            'right-inferior-suprarenal-artery',
                            'left-inferior-suprarenal-artery',
                            'right-suprarenal-vein',
                            'left-suprarenal-vein',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Cortex and medulla',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'The cortex: three layers, steroid hormones',
                                'body' => 'The outer layer makes aldosterone to keep salt and water. The middle layer makes cortisol to raise blood glucose and help the body through stress. The inner layer makes small amounts of androgens.',
                            ],
                            [
                                'heading' => 'The medulla: a nerve-controlled gland',
                                'body' => 'The medulla’s cells are modified nerve cells. Sympathetic nerves switch them on directly, so adrenaline and noradrenaline reach the blood within seconds.',
                            ],
                            [
                                'heading' => 'Different bosses',
                                'body' => 'Cortisol is controlled by ACTH from the pituitary. Aldosterone is controlled mainly by the kidneys through renin. The medulla takes orders from the brain through nerves.',
                            ],
                            [
                                'heading' => 'A rich blood supply',
                                'body' => 'Each gland gets blood from three sources: superior arteries from the phrenic artery above, middle arteries from the aorta and inferior arteries from the renal artery. The short right vein empties into the inferior vena cava; the longer left vein drains into the left renal vein.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the adrenaline',
                    'payload' => [
                        'instruction' => 'Select the structures in the order blood travels through the right side: the artery from the aorta, the gland where adrenaline is added, and the vein that carries it away.',
                        'structures' => ['right-middle-suprarenal-artery', 'right-adrenal-gland', 'right-suprarenal-vein'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Why can the adrenal medulla release adrenaline within seconds of a fright?',
                        'reference' => 'adrenal-glands-two-glands-in-one.medulla-speed',
                    ],
                    'question' => [
                        'explanation' => 'The medulla is switched on directly by sympathetic nerves, not by a hormone travelling in the blood, so it responds as fast as a nerve signal.',
                        'options' => [
                            ['value' => 'nerves', 'label' => 'Sympathetic nerves switch it on directly', 'correct' => true],
                            ['value' => 'acth', 'label' => 'ACTH from the pituitary reaches it instantly'],
                            ['value' => 'renin', 'label' => 'The kidneys send it renin'],
                            ['value' => 'stored-cortisol', 'label' => 'It turns stored cortisol into adrenaline'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Before an exam your heart pounds, but hours later you still feel tense and hungry. Explain which part of the adrenal gland causes each feeling and why their timing differs.',
                        'placeholder' => 'Compare a nerve signal to the medulla with a hormone signal to the cortex.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'adrenal-glands.spatial.right-gland',
            'type' => 'spatial',
            'question' => 'Find the pyramid-shaped gland on top of the right kidney.',
            'answer' => 'right-adrenal-gland',
            'difficulty' => 1,
            'explanation' => 'The right adrenal gland is roughly pyramid-shaped and sits on the upper pole of the right kidney, behind the liver.',
        ],
        [
            'key' => 'adrenal-glands.spatial.left-gland',
            'type' => 'spatial',
            'question' => 'Find the crescent-shaped adrenal gland that curves down the inner edge of the left kidney.',
            'answer' => 'left-adrenal-gland',
            'difficulty' => 1,
            'explanation' => 'The left adrenal gland is crescent-shaped and lies beside the aorta, behind the stomach and pancreas.',
        ],
        [
            'key' => 'adrenal-glands.spatial.right-vein',
            'type' => 'spatial',
            'question' => 'Find the very short vein that drains the right gland straight into the inferior vena cava.',
            'answer' => 'right-suprarenal-vein',
            'difficulty' => 2,
            'explanation' => 'The right suprarenal vein is only a few millimetres long and opens directly into the inferior vena cava, so surgeons must work carefully here.',
        ],
        [
            'key' => 'adrenal-glands.spatial.left-inferior-artery',
            'type' => 'spatial',
            'question' => 'Find the artery that rises from the left renal artery to supply the lower part of the left gland.',
            'answer' => 'left-inferior-suprarenal-artery',
            'difficulty' => 3,
            'explanation' => 'The inferior suprarenal arteries branch from the renal arteries. Each gland also gets middle arteries from the aorta and superior arteries from above.',
            'metadata' => ['hint' => 'Look below the left gland, near the kidney’s artery.'],
        ],
        [
            'key' => 'adrenal-glands.mcq.fight-or-flight',
            'type' => 'mcq',
            'question' => 'Which hormone does the adrenal medulla release in the fight-or-flight response?',
            'difficulty' => 1,
            'explanation' => 'Adrenaline, together with some noradrenaline. It speeds the heart, widens the airways and raises blood glucose.',
            'options' => [
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'melatonin', 'label' => 'Melatonin'],
                ['value' => 'adrenaline', 'label' => 'Adrenaline', 'correct' => true],
                ['value' => 'thyroxine', 'label' => 'Thyroxine'],
            ],
        ],
        [
            'key' => 'adrenal-glands.mcq.aldosterone',
            'type' => 'mcq',
            'question' => 'Aldosterone from the adrenal cortex acts mainly on which organ to keep salt and water in the body?',
            'difficulty' => 2,
            'explanation' => 'The kidneys. Aldosterone makes them return more sodium, and with it water, to the blood, which helps keep blood pressure up.',
            'options' => [
                ['value' => 'kidneys', 'label' => 'The kidneys', 'correct' => true],
                ['value' => 'liver', 'label' => 'The liver'],
                ['value' => 'lungs', 'label' => 'The lungs'],
                ['value' => 'stomach', 'label' => 'The stomach'],
            ],
        ],
        [
            'key' => 'adrenal-glands.mcq.acth',
            'type' => 'mcq',
            'question' => 'Which pituitary hormone tells the adrenal cortex to make cortisol?',
            'difficulty' => 2,
            'explanation' => 'Adrenocorticotropic hormone (ACTH). Cortisol in turn feeds back to reduce ACTH.',
            'options' => [
                ['value' => 'tsh', 'label' => 'TSH'],
                ['value' => 'adh', 'label' => 'ADH'],
                ['value' => 'growth-hormone', 'label' => 'Growth hormone'],
                ['value' => 'acth', 'label' => 'ACTH', 'correct' => true],
            ],
        ],
        [
            'key' => 'adrenal-glands.mcq.cortisol-rhythm',
            'type' => 'mcq',
            'question' => 'At what time of day is cortisol in the blood normally highest?',
            'difficulty' => 3,
            'explanation' => 'Early morning, soon after waking. Cortisol then falls through the day and is lowest around midnight.',
            'options' => [
                ['value' => 'morning', 'label' => 'Early morning, soon after waking', 'correct' => true],
                ['value' => 'evening', 'label' => 'Late evening'],
                ['value' => 'midnight', 'label' => 'Around midnight'],
                ['value' => 'constant', 'label' => 'It stays the same all day'],
            ],
        ],
        [
            'key' => 'adrenal-glands.mcq.scenario-speech',
            'type' => 'mcq',
            'question' => 'Tanvir, 16, is about to give a speech in front of the whole school. His heart pounds, his mouth goes dry and his hands shake. What best explains this?',
            'difficulty' => 2,
            'explanation' => 'Anxiety activates sympathetic nerves, which switch on the adrenal medulla. Its adrenaline speeds the heart and causes the shaking and dry mouth.',
            'options' => [
                ['value' => 'medulla-adrenaline', 'label' => 'Sympathetic nerves made his adrenal medulla release adrenaline', 'correct' => true],
                ['value' => 'aldosterone', 'label' => 'His adrenal cortex released aldosterone'],
                ['value' => 'thyroid-stopped', 'label' => 'His thyroid gland stopped working'],
                ['value' => 'melatonin', 'label' => 'His pineal gland released melatonin'],
            ],
        ],
        [
            'key' => 'adrenal-glands.mcq.scenario-steroids',
            'type' => 'mcq',
            'question' => 'A woman has taken steroid tablets bought without a prescription for two years. She now has a round face, thin skin and purple stretch marks. Her doctor warns her not to stop the tablets suddenly. Why?',
            'difficulty' => 3,
            'explanation' => 'The tablets suppressed ACTH, so her own adrenal cortex shrank from disuse. If she stops suddenly, it cannot make enough cortisol and she could collapse. The dose must be reduced slowly.',
            'options' => [
                ['value' => 'cortex-shrunk', 'label' => 'Her own adrenal cortex has shrunk and cannot make enough cortisol at once', 'correct' => true],
                ['value' => 'kidney-failure', 'label' => 'Stopping would make her kidneys fail immediately'],
                ['value' => 'too-much-adrenaline', 'label' => 'Her adrenal medulla would release too much adrenaline'],
                ['value' => 'iodine', 'label' => 'The tablets contain iodine her thyroid depends on'],
            ],
        ],
        [
            'key' => 'adrenal-glands.short.cortisol',
            'type' => 'short_answer',
            'question' => 'Name the hormone of the adrenal cortex that raises blood glucose during long-lasting stress.',
            'difficulty' => 2,
            'explanation' => 'Cortisol, made by the middle layer of the adrenal cortex under the control of ACTH.',
            'metadata' => [
                'rubric' => ['accepted' => ['cortisol', 'hydrocortisone']],
            ],
        ],
        [
            'key' => 'adrenal-glands.short.medulla',
            'type' => 'short_answer',
            'question' => 'Which inner part of the adrenal gland releases adrenaline?',
            'difficulty' => 1,
            'explanation' => 'The adrenal medulla, the core of the gland, which is controlled by sympathetic nerves.',
            'metadata' => [
                'rubric' => ['accepted' => ['medulla']],
                'hint' => 'It is the opposite of the cortex.',
            ],
        ],
    ],

];

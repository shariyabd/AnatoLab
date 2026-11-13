<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Pineal gland — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder. Structure nodes are the ones A1-MAP-VISCERA wrote
| into public/models/bp3d/organs/pineal-gland.glb: the pineal body with the
| epithalamus, colliculi, third ventricle and thalami around it.
*/

return [

    'organ' => [
        'name' => 'Pineal gland',
        'scientific_name' => 'Glandula pinealis',
        'system' => 'endocrine',
        'tagline' => 'The body’s night-time messenger',
        'description' => 'A tiny, pine-cone-shaped gland deep in the middle of the brain, tucked between the two '
            .'thalami above the colliculi. It turns the message “it is dark now” into the hormone melatonin, which '
            .'tells the whole body that it is night and helps time the sleep–wake cycle.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Centre of the brain, at the back of the third ventricle, above the superior colliculi'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 5–8 millimetres long — smaller than a pea'],
            ['icon' => 'droplet', 'label' => 'Hormone', 'value' => 'Melatonin, made from serotonin'],
            ['icon' => 'moon', 'label' => 'Night and day', 'value' => 'Melatonin in the blood is about 10 times higher at night than by day'],
            ['icon' => 'eye', 'label' => 'Controlled by', 'value' => 'Light reaching the eyes, through the body clock in the hypothalamus'],
            ['icon' => 'layers', 'label' => 'Brain sand', 'value' => 'Calcium deposits collect in it from childhood onwards and show on X-rays and CT scans'],
        ],
        'did_you_know' => 'The pineal gland never sees light itself. The signal starts in light-sensitive cells in '
            .'the retina, travels to the body clock in the hypothalamus, runs down into the spinal cord, out to a '
            .'nerve ganglion in the neck and all the way back up into the skull — a surprisingly long route to a '
            .'gland in the middle of your head.',
        'medical_importance' => 'The pineal gland sits just above the cerebral aqueduct, the narrow channel that '
            .'drains fluid from the middle of the brain, and just above the colliculi, which control upward gaze. A '
            .'tumour here can block that fluid and raise pressure inside the skull, or make it hard to look up. '
            .'Small pineal cysts, by contrast, are common and almost always harmless. Its melatonin rhythm explains '
            .'jet lag and why late-night screen light makes it harder to fall asleep.',
    ],

    'structures' => [
        [
            'slug' => 'pineal-body',
            'name' => 'Pineal gland',
            'taTerm' => 'Glandula pinealis',
            'node' => 'pineal-gland__pineal-body',
            'description' => 'The small, cone-shaped gland itself, attached to the back of the third ventricle by a short stalk.',
            'function' => 'Its cells, pinealocytes, make melatonin in darkness and release it into the blood and the '
                .'fluid around the brain.',
            'location' => 'Midline of the brain, at the back of the third ventricle, between the two thalami and above the superior colliculi.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'habenula',
            'name' => 'Habenula',
            'taTerm' => 'Habenula',
            'node' => 'pineal-gland__habenula',
            'description' => 'A small pair of nerve-cell clusters at the base of the pineal stalk. With the pineal '
                .'gland it forms the epithalamus.',
            'function' => 'A relay between the front of the brain and the midbrain. It becomes active when an '
                .'expected reward does not come, and helps link mood with motivation.',
            'location' => 'On each side where the pineal stalk joins the brain, at the back of the third ventricle.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-stria-medullaris',
            'name' => 'Right stria medullaris',
            'taTerm' => 'Stria medullaris thalami',
            'node' => 'pineal-gland__right-stria-medullaris',
            'description' => 'A thin band of nerve fibres along the upper inner edge of the right thalamus.',
            'function' => 'Carries signals from areas at the front of the brain to the habenula.',
            'location' => 'Along the top of the right thalamus, at the edge of the roof of the third ventricle, running back to the habenula.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-stria-medullaris',
            'name' => 'Left stria medullaris',
            'taTerm' => 'Stria medullaris thalami',
            'node' => 'pineal-gland__left-stria-medullaris',
            'description' => 'A thin band of nerve fibres along the upper inner edge of the left thalamus.',
            'function' => 'Carries signals from areas at the front of the brain to the habenula on the left side.',
            'location' => 'Along the top of the left thalamus, at the edge of the roof of the third ventricle.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'superior-colliculi',
            'name' => 'Superior colliculi',
            'taTerm' => 'Colliculus superior',
            'node' => 'pineal-gland__superior-colliculi',
            'description' => 'The upper pair of the four small bumps on the back of the midbrain.',
            'function' => 'Visual reflex centres that turn your eyes and head towards something that suddenly moves or flashes.',
            'location' => 'On the back of the midbrain, directly below the pineal gland.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'inferior-colliculi',
            'name' => 'Inferior colliculi',
            'taTerm' => 'Colliculus inferior',
            'node' => 'pineal-gland__inferior-colliculi',
            'description' => 'The lower pair of the four bumps on the back of the midbrain.',
            'function' => 'Relay stations on the hearing pathway that help you turn towards a sudden sound.',
            'location' => 'On the back of the midbrain, just below the superior colliculi.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'third-ventricle',
            'name' => 'Third ventricle',
            'taTerm' => 'Ventriculus tertius',
            'node' => 'pineal-gland__third-ventricle',
            'description' => 'A narrow, slit-like space filled with cerebrospinal fluid in the midline of the brain. '
                .'The model shows it as a solid cast of the space.',
            'function' => 'Holds and passes on cerebrospinal fluid, which cushions the brain. Its fluid drains '
                .'backwards into the cerebral aqueduct beneath the pineal gland.',
            'location' => 'Midline, between the right and left thalami, with the pineal gland at its back.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-thalamus',
            'name' => 'Right thalamus',
            'taTerm' => 'Thalamus',
            'node' => 'pineal-gland__right-thalamus',
            'description' => 'A large, egg-shaped mass of grey matter forming the right wall of the third ventricle.',
            'function' => 'The relay station for almost every sense — sight, hearing, touch and taste — on its way '
                .'to the cerebral cortex, and a controller of alertness.',
            'location' => 'Right of the third ventricle, above the midbrain, with the pineal gland just behind and between the two thalami.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-thalamus',
            'name' => 'Left thalamus',
            'taTerm' => 'Thalamus',
            'node' => 'pineal-gland__left-thalamus',
            'description' => 'The matching egg-shaped mass of grey matter forming the left wall of the third ventricle.',
            'function' => 'Relays sensations from the right side of the body to the left cerebral cortex and helps keep you awake and alert.',
            'location' => 'Left of the third ventricle, above the midbrain.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'The pineal gland keeps time with the sun. During the day, light falling on special cells '
            .'in your retina sends signals to the body’s master clock, a small cluster of cells in the hypothalamus '
            .'called the suprachiasmatic nucleus. The clock uses that light to keep itself set to a rhythm of about '
            .'24 hours. As evening falls and light fades, the clock releases its brake on a nerve pathway that runs '
            .'down the spinal cord, out to a ganglion in the neck and back up to the pineal gland. Noradrenaline '
            .'from those nerve endings switches on the pineal cells, which turn serotonin into melatonin. Melatonin '
            .'starts rising about two hours before your usual bedtime, peaks in the middle of the night and falls '
            .'towards morning. It does not knock you out like a sleeping pill. Instead it tells every organ that it '
            .'is night, lowering body temperature slightly and making sleep come more easily. Bright light at '
            .'night, including screen light, quickly stops it.',
        'needs' => [
            ['icon' => 'moon', 'title' => 'Real darkness at night', 'detail' => 'Sleep in a dark room: even dim light can reduce melatonin release.'],
            ['icon' => 'clock', 'title' => 'A regular sleep schedule', 'detail' => 'Going to bed and waking at the same times, even at weekends, keeps the body clock and melatonin in step.'],
            ['icon' => 'sun', 'title' => 'Morning daylight', 'detail' => 'Bright light soon after waking sets the clock, so melatonin rises at the right time that night.'],
            ['icon' => 'hourglass', 'title' => 'Wind-down time', 'detail' => 'Put screens away about an hour before bed and choose dim, warm lighting in the evening.'],
            ['icon' => 'activity', 'title' => 'Active days', 'detail' => 'Being active during the day, especially outdoors, strengthens the difference between day and night.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Screen light late at night', 'detail' => 'Blue-rich light from phones and laptops tells the body clock it is daytime and delays melatonin.'],
            ['icon' => 'history', 'title' => 'Irregular sleep and night shifts', 'detail' => 'Changing bedtimes, all-night studying or night work confuse the clock, so melatonin comes at the wrong time.'],
            ['icon' => 'zap', 'title' => 'Caffeine late in the day', 'detail' => 'Tea, coffee and energy drinks in the afternoon or evening keep you alert just when melatonin is trying to make you sleepy.'],
            ['icon' => 'globe', 'title' => 'Crossing time zones fast', 'detail' => 'After a long flight east or west, the pineal gland keeps releasing melatonin on “home time” for several days — jet lag.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'Alcohol breaks up sleep and lowers night-time melatonin release.'],
        ],
        'communication' => [
            ['partner' => 'Eyes', 'organ' => 'eyeball', 'channel' => 'nerve', 'message' => 'Light reaching your retina sends signals along the optic nerve to the body clock, which decides whether I should work.'],
            ['partner' => 'Brain (hypothalamus)', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The master clock in the hypothalamus controls me through a long nerve route. In the dark it lets that route switch me on.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'The signal that wakes me each evening travels down through the upper spinal cord and out to a ganglion in the neck before climbing back up to me.'],
            ['partner' => 'Skin', 'organ' => 'skin', 'channel' => 'hormone', 'message' => 'My melatonin helps widen the blood vessels of your skin at night, so heat escapes and your core temperature dips before sleep.'],
        ],
        'narration' => 'I am your pineal gland, a tiny pine cone hidden in the very centre of your brain. I never see '
            .'the sky, yet I always know when night has come. Your eyes tell your body clock about the light, and '
            .'when darkness falls, a message travels a long way round to reach me. Then I release melatonin, the '
            .'hormone of darkness. It tells your whole body that it is night: your temperature dips a little and '
            .'sleep comes more easily. Light at night stops me in my tracks, and the bright glow of a phone screen '
            .'works just like the morning sun. So my tip is simple: put your screens away an hour before bed and '
            .'sleep in a dark room.',
        'daily_numbers' => [
            ['label' => 'Melatonin starts rising', 'value' => 'About 2 hours before your usual bedtime'],
            ['label' => 'Melatonin peak', 'value' => 'Around 2–4 a.m.'],
            ['label' => 'Body clock cycle', 'value' => 'About 24 hours, reset each morning by daylight'],
            ['label' => 'Sleep teenagers need', 'value' => '8–10 hours a night'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'pineal-cyst',
            'name' => 'Pineal cyst',
            'category' => 'disease',
            'visual_preset' => 'cysts',
            'intensity' => 0.5,
            'target_structure' => 'pineal-gland__pineal-body',
            'summary' => 'A small, fluid-filled sac inside the pineal gland. Pineal cysts are common, are often found '
                .'by chance on brain scans and are almost always harmless; only rare large ones cause problems.',
            'causes' => [
                'Usually no known cause; they may form as the gland develops',
                'They are found more often in young adults and in women',
            ],
            'signs' => [
                'Usually none',
                'Rarely, if large, headaches or difficulty looking upwards',
                'Very rarely, blocked fluid flow and raised pressure in the head',
            ],
            'prevention' => [
                'They cannot be prevented and usually need no treatment',
                'A doctor may repeat a scan to check that a cyst is not growing',
            ],
        ],
        [
            'slug' => 'pineal-calcification',
            'name' => 'Pineal calcification (brain sand)',
            'category' => 'ageing',
            'visual_preset' => 'stones',
            'intensity' => 0.5,
            'target_structure' => 'pineal-gland__pineal-body',
            'summary' => 'Tiny calcium deposits, called brain sand, build up in the pineal gland over the years. They '
                .'are normal, and doctors use the bright midline spot on a scan as a landmark. Heavy calcification may '
                .'be linked with lower melatonin in older people.',
            'causes' => [
                'Normal ageing — deposits often begin in childhood or adolescence',
                'Deposits increase steadily through adult life',
            ],
            'signs' => [
                'Usually none',
                'It may contribute to lighter, more broken sleep in later life',
            ],
            'prevention' => [
                'It is part of normal ageing and cannot be prevented',
                'Good sleep habits help at any age',
            ],
        ],
        [
            'slug' => 'pineal-region-tumour',
            'name' => 'Pineal region tumour',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'pineal-gland__pineal-body',
            'summary' => 'A rare growth in or near the pineal gland, more common in children and young adults. Because '
                .'the gland sits above the cerebral aqueduct and the colliculi, even a small tumour can block the flow '
                .'of fluid and affect eye movements.',
            'causes' => [
                'Usually no known cause',
                'Some types grow from cells left over from early development',
            ],
            'signs' => [
                'Headache, nausea and vomiting, often worst in the morning, from raised pressure',
                'Difficulty looking upwards, and blurred or double vision',
                'Unsteady walking or drowsiness',
            ],
            'prevention' => [
                'It cannot be prevented',
                'See a doctor promptly about morning headaches with vomiting or new problems moving the eyes',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'pineal-gland-clock-keeper',
            'title' => 'The Pineal Gland: Your Night-time Messenger',
            'description' => 'Find the pineal gland in the centre of the brain and follow the long path by which daylight and darkness control your sleep.',
            'objective' => 'Locate the pineal gland and its neighbours, and explain how light, the body clock and melatonin control the sleep–wake cycle.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Deep in the middle of your brain is a gland the size of a grain of rice that tells your body when it is night. It is why you feel sleepy in the dark — and why a phone at midnight keeps you awake.',
                        'outcomes' => [
                            'Find the pineal gland, the habenula and the stria medullaris.',
                            'Use the thalami, third ventricle and colliculi as landmarks.',
                            'Explain how light and darkness control melatonin release.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the gland',
                    'payload' => [
                        'instruction' => 'Look from behind and above. Find the small pine-cone-shaped pineal gland in the midline, the habenula at its base, and the thin right and left stria medullaris running forward from it.',
                        'structures' => ['pineal-body', 'habenula', 'right-stria-medullaris', 'left-stria-medullaris'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find its neighbours',
                    'payload' => [
                        'instruction' => 'Find the right and left thalami on either side, the third ventricle between them, and the superior and inferior colliculi on the back of the midbrain below the gland.',
                        'structures' => ['right-thalamus', 'left-thalamus', 'third-ventricle', 'superior-colliculi', 'inferior-colliculi'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'From light to melatonin',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'The eyes report the light',
                                'body' => 'Special cells in the retina respond to daylight, especially blue light, and send signals to the master clock in the hypothalamus.',
                            ],
                            [
                                'heading' => 'The long way round',
                                'body' => 'From the clock, the signal runs down into the spinal cord, out to a nerve ganglion in the neck and back up into the skull to the pineal gland. In daylight this pathway is held quiet; in darkness it switches the gland on.',
                            ],
                            [
                                'heading' => 'The hormone of darkness',
                                'body' => 'Pineal cells turn serotonin into melatonin, which rises in the evening, peaks around 2–4 a.m. and falls by morning. It tells the body it is night; it does not force sleep like a sleeping pill.',
                            ],
                            [
                                'heading' => 'When light comes at the wrong time',
                                'body' => 'Bright screens at night delay melatonin, and flying across time zones leaves it on home time. Morning daylight is the strongest signal for resetting the clock.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Down the midline',
                    'payload' => [
                        'instruction' => 'Starting at the gland, select the structures in order from top to bottom along the back of the brainstem.',
                        'structures' => ['pineal-body', 'superior-colliculi', 'inferior-colliculi'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What mainly switches melatonin release on each evening?',
                        'reference' => 'pineal-gland-clock-keeper.darkness',
                    ],
                    'question' => [
                        'explanation' => 'Darkness. When the retina stops reporting light, the body clock lets its nerve pathway switch the pineal gland on, and melatonin rises.',
                        'options' => [
                            ['value' => 'meal', 'label' => 'Eating dinner'],
                            ['value' => 'darkness', 'label' => 'Darkness detected by the eyes', 'correct' => true],
                            ['value' => 'exercise', 'label' => 'Exercise'],
                            ['value' => 'noise', 'label' => 'Silence in the room'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Many students study on their phones late at night and then struggle to wake for school. Explain what is happening to their melatonin, and suggest two changes that would help.',
                        'placeholder' => 'Think about light in the evening and light in the morning.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'pineal-gland.spatial.pineal-body',
            'type' => 'spatial',
            'question' => 'Find the small pine-cone-shaped gland in the midline of the brain that releases melatonin.',
            'answer' => 'pineal-body',
            'difficulty' => 1,
            'explanation' => 'The pineal gland sits at the back of the third ventricle, between the thalami and above the superior colliculi.',
        ],
        [
            'key' => 'pineal-gland.spatial.third-ventricle',
            'type' => 'spatial',
            'question' => 'Find the narrow fluid-filled space between the two thalami, with the pineal gland at its back.',
            'answer' => 'third-ventricle',
            'difficulty' => 2,
            'explanation' => 'The third ventricle is a slit-like cavity filled with cerebrospinal fluid. Its fluid drains backwards into the cerebral aqueduct below the pineal gland.',
        ],
        [
            'key' => 'pineal-gland.spatial.superior-colliculi',
            'type' => 'spatial',
            'question' => 'Find the pair of bumps directly below the pineal gland that turn your eyes towards a sudden flash.',
            'answer' => 'superior-colliculi',
            'difficulty' => 2,
            'explanation' => 'The superior colliculi are visual reflex centres. A pineal tumour pressing on them makes it hard to look upwards.',
            'metadata' => ['hint' => 'They are the upper pair of the four bumps on the back of the midbrain.'],
        ],
        [
            'key' => 'pineal-gland.spatial.habenula',
            'type' => 'spatial',
            'question' => 'Find the small nerve-cell clusters at the base of the pineal stalk that, with the pineal gland, form the epithalamus.',
            'answer' => 'habenula',
            'difficulty' => 3,
            'explanation' => 'The habenula lies where the pineal stalk joins the brain. It receives the stria medullaris and relays signals to the midbrain.',
        ],
        [
            'key' => 'pineal-gland.mcq.hormone',
            'type' => 'mcq',
            'question' => 'Which hormone does the pineal gland release?',
            'difficulty' => 1,
            'explanation' => 'Melatonin, the hormone that signals night to the body.',
            'options' => [
                ['value' => 'adrenaline', 'label' => 'Adrenaline'],
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'thyroxine', 'label' => 'Thyroxine'],
                ['value' => 'melatonin', 'label' => 'Melatonin', 'correct' => true],
            ],
        ],
        [
            'key' => 'pineal-gland.mcq.trigger',
            'type' => 'mcq',
            'question' => 'When is melatonin release highest?',
            'difficulty' => 1,
            'explanation' => 'At night, in darkness. Melatonin rises in the evening, peaks in the middle of the night and falls by morning.',
            'options' => [
                ['value' => 'night', 'label' => 'At night, in the dark', 'correct' => true],
                ['value' => 'after-meal', 'label' => 'Just after a meal'],
                ['value' => 'noon', 'label' => 'At midday, in bright sun'],
                ['value' => 'exercise', 'label' => 'During exercise'],
            ],
        ],
        [
            'key' => 'pineal-gland.mcq.clock',
            'type' => 'mcq',
            'question' => 'Where is the master body clock that controls the pineal gland?',
            'difficulty' => 2,
            'explanation' => 'In the hypothalamus, in a cluster of cells called the suprachiasmatic nucleus, just above the optic chiasm.',
            'options' => [
                ['value' => 'cerebellum', 'label' => 'In the cerebellum'],
                ['value' => 'pineal-itself', 'label' => 'In the pineal gland itself'],
                ['value' => 'hypothalamus', 'label' => 'In the hypothalamus', 'correct' => true],
                ['value' => 'heart', 'label' => 'In the heart'],
            ],
        ],
        [
            'key' => 'pineal-gland.mcq.brain-sand',
            'type' => 'mcq',
            'question' => 'Why does the pineal gland often show as a small bright spot on an adult’s CT scan?',
            'difficulty' => 3,
            'explanation' => 'Calcium deposits, called brain sand, collect in it with age. Bright calcium on a scan in the exact midline is a useful landmark for doctors.',
            'options' => [
                ['value' => 'calcium', 'label' => 'Calcium deposits (brain sand) collect in it', 'correct' => true],
                ['value' => 'iron', 'label' => 'It is full of iron'],
                ['value' => 'air', 'label' => 'It contains air'],
                ['value' => 'bone', 'label' => 'It is made of bone'],
            ],
        ],
        [
            'key' => 'pineal-gland.mcq.scenario-phone',
            'type' => 'mcq',
            'question' => 'Nadia, 15, scrolls on her phone in bed until 1 a.m. every night and finds it hard to fall asleep. What is the best explanation?',
            'difficulty' => 2,
            'explanation' => 'Screen light reaching her eyes tells her body clock it is still day, so her pineal gland delays releasing melatonin.',
            'options' => [
                ['value' => 'screen-light', 'label' => 'Light from the screen delays her melatonin release', 'correct' => true],
                ['value' => 'calcium', 'label' => 'Her phone lowers her blood calcium'],
                ['value' => 'broken-gland', 'label' => 'Her pineal gland has stopped working for ever'],
                ['value' => 'day-hormone', 'label' => 'Melatonin is only made during the day'],
            ],
        ],
        [
            'key' => 'pineal-gland.mcq.scenario-jet-lag',
            'type' => 'mcq',
            'question' => 'After flying from Dhaka to London, several time zones to the west, Arif feels sleepy in the afternoon and wide awake at night. Which advice would reset his body clock fastest?',
            'difficulty' => 3,
            'explanation' => 'Daylight in the local morning is the strongest signal for resetting the clock, and darkness at local night lets melatonin rise at the new bedtime.',
            'options' => [
                ['value' => 'dim-indoors', 'label' => 'Stay indoors in dim light all day'],
                ['value' => 'coffee', 'label' => 'Drink strong coffee at bedtime'],
                ['value' => 'daylight', 'label' => 'Get bright daylight in the local morning and keep his room dark at local night', 'correct' => true],
                ['value' => 'sleep-anytime', 'label' => 'Sleep whenever he feels tired, day or night'],
            ],
        ],
        [
            'key' => 'pineal-gland.short.melatonin',
            'type' => 'short_answer',
            'question' => 'Name the hormone the pineal gland releases in darkness.',
            'difficulty' => 1,
            'explanation' => 'Melatonin, made from serotonin by the pineal cells.',
            'metadata' => [
                'rubric' => ['accepted' => ['melatonin']],
            ],
        ],
        [
            'key' => 'pineal-gland.short.light-sensor',
            'type' => 'short_answer',
            'question' => 'Which part of the body detects the light that tells the body clock whether it is day or night?',
            'difficulty' => 2,
            'explanation' => 'The eyes — specifically, special light-sensitive cells in the retina.',
            'metadata' => [
                'rubric' => ['accepted' => ['eye', 'retina']],
                'hint' => 'The pineal gland cannot see light itself.',
            ],
        ],
    ],

];

<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Prostate gland — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/prostate-gland.glb
| (BodyParts3D prostate and seminal vesicles; the lobes are region splits of the surface).
*/

return [

    'organ' => [
        'name' => 'Prostate Gland',
        'scientific_name' => 'Prostata',
        'system' => 'reproductive',
        'tagline' => 'The gland around the urethra',
        'description' => 'A firm gland about the size of a walnut that sits just below the urinary bladder and '
            .'wraps around the first part of the urethra. It adds a thin, milky fluid to semen that helps '
            .'sperm move. Behind it lie the two seminal vesicles, which make most of the fluid in semen.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Below the bladder, in front of the rectum, surrounding the urethra'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 3 cm tall, 4 cm wide and 2 cm deep — like a walnut'],
            ['icon' => 'weight', 'label' => 'Mass', 'value' => 'About 20 g in a young adult'],
            ['icon' => 'droplet', 'label' => 'Share of semen', 'value' => 'Prostate about 20–30%; seminal vesicles about 60–70%'],
            ['icon' => 'hourglass', 'label' => 'Growth', 'value' => 'Grows at puberty, then often grows again after about age 40'],
        ],
        'did_you_know' => 'The prostate makes an enzyme called prostate-specific antigen (PSA), which thins '
            .'semen after ejaculation so sperm can swim free. A little PSA leaks into the blood, and doctors '
            .'measure it as one clue when checking an older man’s prostate.',
        'medical_importance' => 'By the age of 60 about half of all men have an enlarged prostate, which can '
            .'squeeze the urethra and make passing urine slow and frequent. Prostate cancer is one of the most '
            .'common cancers in older men worldwide; many grow slowly, and checks help catch the ones that '
            .'need treatment. In young men, the most common prostate problem is prostatitis, often linked to '
            .'infection.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'right-lateral-lobe',
            'name' => 'Right lateral lobe',
            'taTerm' => 'Lobus dexter prostatae',
            'node' => 'prostate-gland__right-lateral-lobe',
            'description' => 'The large right side of the prostate, forming much of its bulk.',
            'function' => 'Its glands make prostatic fluid. Together with the left lobe it grips the urethra, '
                .'so enlargement here can narrow the urine stream.',
            'location' => 'On the right of the urethra, below the bladder.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-lateral-lobe',
            'name' => 'Left lateral lobe',
            'taTerm' => 'Lobus sinister prostatae',
            'node' => 'prostate-gland__left-lateral-lobe',
            'description' => 'The large left side of the prostate, the mirror of the right lateral lobe.',
            'function' => 'Makes prostatic fluid and surrounds the left side of the urethra.',
            'location' => 'On the left of the urethra, below the bladder.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'median-lobe',
            'name' => 'Median lobe',
            'taTerm' => 'Lobus medius prostatae',
            'node' => 'prostate-gland__median-lobe',
            'description' => 'A small wedge of gland tissue at the top of the prostate, between the urethra and the ejaculatory ducts.',
            'function' => 'When it enlarges with age it can bulge up into the bladder like a valve, blocking '
                .'the outflow of urine.',
            'location' => 'Behind the urethra, just under the neck of the bladder.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'anterior-lobe',
            'name' => 'Anterior lobe (isthmus)',
            'taTerm' => 'Isthmus prostatae',
            'node' => 'prostate-gland__anterior-lobe',
            'description' => 'A thin band of mostly muscle and fibrous tissue joining the two lateral lobes in front of the urethra.',
            'function' => 'Contains very little gland tissue, so it rarely causes disease; it links the two sides of the prostate.',
            'location' => 'In front of the urethra, facing the pubic bones.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'posterior-lobe',
            'name' => 'Posterior lobe',
            'taTerm' => null,
            'node' => 'prostate-gland__posterior-lobe',
            'description' => 'The back part of the prostate, behind the ejaculatory ducts.',
            'function' => 'Lies against the rectum, so a doctor can feel it with a gloved finger. Most prostate '
                .'cancers begin in this outer, back region.',
            'location' => 'At the back of the prostate, directly in front of the rectum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-seminal-vesicle',
            'name' => 'Right seminal vesicle',
            'taTerm' => 'Glandula vesiculosa dextra',
            'node' => 'prostate-gland__right-seminal-vesicle',
            'description' => 'A coiled, pouch-like gland about 5 cm long lying behind the bladder.',
            'function' => 'Makes a thick, fructose-rich fluid that gives sperm energy; it forms most of the volume of semen.',
            'location' => 'Behind the bladder, above the prostate on the right; its duct joins the right ductus deferens.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-seminal-vesicle',
            'name' => 'Left seminal vesicle',
            'taTerm' => 'Glandula vesiculosa sinistra',
            'node' => 'prostate-gland__left-seminal-vesicle',
            'description' => 'The coiled seminal vesicle on the left side, matching the right.',
            'function' => 'Adds fructose-rich fluid to semen; its duct joins the left ductus deferens to form the ejaculatory duct.',
            'location' => 'Behind the bladder, above the prostate on the left.',
            'difficulty' => 2,
        ],
    ],

    'story' => [
        'how_it_works' => 'The prostate sits like a collar around the urethra just where it leaves the '
            .'bladder, so the same short tube carries urine at one time and semen at another. Inside it are '
            .'thousands of tiny glands set in smooth muscle. Testosterone from the testes, turned into a '
            .'stronger form called DHT inside the gland, makes the prostate grow at puberty and keeps it '
            .'working. At ejaculation, nerves make its muscle squeeze, pushing a thin, milky fluid containing '
            .'PSA and zinc into the urethra. At the same moment sperm arrive through the two ejaculatory '
            .'ducts, which pass through the prostate, and the seminal vesicles behind the bladder add their '
            .'thicker, sugary fluid. A ring of muscle at the neck of the bladder closes tightly so that semen '
            .'cannot flow backwards and urine cannot mix in. After about the age of 40, the prostate often '
            .'starts to grow again. Because it surrounds the urethra, even a small increase can squeeze the '
            .'tube and slow the stream of urine.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'A plant-rich diet', 'detail' => 'Plenty of vegetables, fruit, pulses and whole grains, and less processed and red meat, are linked to a healthier prostate.'],
            ['icon' => 'activity', 'title' => 'Regular exercise and a healthy weight', 'detail' => 'Staying active lowers the risk of an enlarged prostate and of aggressive prostate cancer.'],
            ['icon' => 'droplet', 'title' => 'Enough water, and not holding urine too long', 'detail' => 'Drinking well and passing urine when you need to helps prevent infections that can reach the prostate.'],
            ['icon' => 'shield', 'title' => 'Safe sex', 'detail' => 'Condoms protect against infections that can spread to the prostate in young men.'],
            ['icon' => 'stethoscope', 'title' => 'Check-ups later in life', 'detail' => 'From about 50, men should talk to a doctor about prostate checks, earlier if a close relative had prostate cancer.'],
        ],
        'harms' => [
            ['icon' => 'weight', 'title' => 'Obesity and inactivity', 'detail' => 'Raise the risk of an enlarged prostate and of more serious prostate cancer.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Linked to more aggressive prostate cancer and poorer results of treatment.'],
            ['icon' => 'dna', 'title' => 'Sexually transmitted and urinary infections', 'detail' => 'Bacteria can travel up the urethra and inflame the prostate.'],
            ['icon' => 'x-circle', 'title' => 'Ignoring urinary changes', 'detail' => 'A weak stream, getting up often at night or blood in urine should be checked, not put up with.'],
        ],
        'communication' => [
            ['partner' => 'Testes', 'organ' => 'testes', 'channel' => 'hormone', 'message' => 'Testosterone from the testes reaches me in the blood; I turn it into DHT, which tells my cells to grow and make fluid.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'mechanical', 'message' => 'Urine from the bladder flows through the urethra inside me; if I grow too large I squeeze that tube and the bladder must push harder.'],
            ['partner' => 'Penis', 'organ' => 'penis', 'channel' => 'mechanical', 'message' => 'At ejaculation I push my fluid, mixed with sperm and seminal vesicle fluid, into the urethra that runs on through the penis.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Sympathetic nerves from the lower spinal cord tell my smooth muscle to contract at the moment of ejaculation.'],
        ],
        'narration' => 'I am your prostate gland, about the size of a walnut, sitting just below your bladder '
            .'like a collar around the urethra. That means urine passes right through me every time you go '
            .'to the toilet. My job is to make a thin, milky fluid that joins your sperm and helps them swim, '
            .'while my neighbours, the seminal vesicles, add sugary fuel. Testosterone made me grow at '
            .'puberty, and later in life I may grow again and press on the urethra. Stay active, eat plenty '
            .'of vegetables, protect yourself from infections, and when you are older, talk to a doctor if '
            .'passing urine ever becomes slow or difficult.',
        'daily_numbers' => [
            ['label' => 'Size', 'value' => 'About the size of a walnut, about 20 g'],
            ['label' => 'Semen volume from the prostate', 'value' => 'About 20–30%'],
            ['label' => 'Semen volume from the seminal vesicles', 'value' => 'About 60–70%'],
            ['label' => 'Men with an enlarged prostate by age 60', 'value' => 'About half'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'benign-prostatic-enlargement',
            'name' => 'Benign prostatic enlargement (BPH)',
            'category' => 'ageing',
            'visual_preset' => 'enlargement',
            'intensity' => 0.65,
            'target_structure' => 'prostate-gland__median-lobe',
            'summary' => 'A non-cancerous growth of the prostate that becomes common after the age of 50. As the '
                .'gland around the urethra enlarges, it narrows the tube and makes emptying the bladder harder.',
            'causes' => [
                'Ageing, together with the long-term effect of male hormones',
                'A family history of prostate enlargement',
                'Obesity and lack of exercise',
            ],
            'signs' => [
                'A weak or interrupted stream of urine',
                'Needing to pass urine often, especially at night',
                'A feeling that the bladder is not fully empty',
                'Difficulty starting to pass urine',
            ],
            'prevention' => [
                'Stay active and keep a healthy weight',
                'Cut down on drinks late in the evening and on too much caffeine and alcohol',
                'See a doctor about changes in passing urine; treatment works well',
            ],
        ],
        [
            'slug' => 'prostate-cancer',
            'name' => 'Prostate cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'A malignant growth, usually starting in the outer back part of the gland. It is rare '
                .'before 50 and often grows slowly, but some types spread and need early treatment.',
            'causes' => [
                'Increasing age, especially after 50',
                'A father or brother who had prostate cancer',
                'Obesity and a diet high in processed meat and fat',
            ],
            'signs' => [
                'Often none in the early stages',
                'Changes in passing urine similar to those of an enlarged prostate',
                'Blood in the urine or semen',
                'Back or hip pain if it has spread',
            ],
            'prevention' => [
                'Keep active and eat a plant-rich diet',
                'Do not smoke',
                'From about 50, or earlier with a family history, discuss prostate checks with a doctor',
            ],
        ],
        [
            'slug' => 'prostatitis',
            'name' => 'Prostatitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Inflammation of the prostate, sometimes from a bacterial infection. It is the most '
                .'common prostate problem in men under 50 and can be sudden and severe or long-lasting.',
            'causes' => [
                'Bacteria from a urinary or sexually transmitted infection travelling up the urethra',
                'Sometimes no infection is found',
            ],
            'signs' => [
                'Pain between the scrotum and the anus, or in the lower back',
                'Pain or burning when passing urine',
                'Fever and chills in the sudden form',
                'Pain on ejaculation',
            ],
            'prevention' => [
                'Use condoms and get tested for STIs',
                'Drink enough water and do not hold urine for long periods',
                'See a doctor quickly about fever with pain on passing urine',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'prostate-and-seminal-vesicles',
            'title' => 'The Prostate and Seminal Vesicles',
            'description' => 'Find the lobes of the prostate and the seminal vesicles, and see why a gland wrapped around the urethra can affect passing urine.',
            'objective' => 'Identify the lobes of the prostate and the seminal vesicles and explain what they add to semen and why prostate enlargement causes urinary symptoms.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The prostate is small but sits in a crowded, important place: right where the urethra leaves the bladder. In this lesson you find its lobes and the seminal vesicles behind it, and see how position explains its problems.',
                        'outcomes' => [
                            'Find the lateral, median, anterior and posterior lobes and both seminal vesicles.',
                            'Describe what the prostate and seminal vesicles add to semen.',
                            'Explain why an enlarged prostate makes passing urine difficult.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The lobes',
                    'payload' => [
                        'instruction' => 'Find the two lateral lobes on either side. Then find the anterior lobe in front, the median lobe at the top behind the urethra, and the posterior lobe at the back facing the rectum.',
                        'structures' => ['right-lateral-lobe', 'left-lateral-lobe', 'anterior-lobe', 'median-lobe', 'posterior-lobe'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The seminal vesicles',
                    'payload' => [
                        'instruction' => 'Rotate the model to look from behind. Find the right and left seminal vesicles, the coiled pouches that sit above the prostate at the back of the bladder.',
                        'structures' => ['right-seminal-vesicle', 'left-seminal-vesicle'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'A collar around the urethra',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Where it sits',
                                'body' => 'The urethra passes straight through the prostate as it leaves the bladder. The two ejaculatory ducts, carrying sperm and seminal vesicle fluid, also pass through it and open into the urethra.',
                            ],
                            [
                                'heading' => 'What it adds',
                                'body' => 'The prostate adds a thin, milky fluid with PSA, which thins semen so sperm can swim, and zinc. The seminal vesicles add a thicker fluid rich in fructose, the sperm’s fuel, and make up most of the volume.',
                            ],
                            [
                                'heading' => 'Hormone control',
                                'body' => 'Testosterone, turned into DHT inside the gland, makes the prostate grow at puberty. The same signal can make it slowly enlarge again from middle age.',
                            ],
                            [
                                'heading' => 'Why size matters',
                                'body' => 'Enlargement of the lateral and median lobes squeezes the urethra, giving a weak stream and frequent urination. Most cancers start in the posterior part, which is why a doctor examines it through the wall of the rectum.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Front to back',
                    'payload' => [
                        'instruction' => 'Select the lobes in order from front to back, passing the urethra on the way: the lobe in front of the urethra, the lobe just behind it, then the lobe that faces the rectum.',
                        'structures' => ['anterior-lobe', 'median-lobe', 'posterior-lobe'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which tube passes straight through the prostate gland?',
                        'reference' => 'prostate-and-seminal-vesicles.urethra',
                    ],
                    'question' => [
                        'explanation' => 'The urethra runs through the prostate as it leaves the bladder. That is why prostate enlargement affects passing urine.',
                        'options' => [
                            ['value' => 'ureter', 'label' => 'The ureter'],
                            ['value' => 'urethra', 'label' => 'The urethra', 'correct' => true],
                            ['value' => 'rectum', 'label' => 'The rectum'],
                            ['value' => 'aorta', 'label' => 'The aorta'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Your grandfather says he has to get up four times every night to pass urine and the stream is weak. Using the position of the prostate, explain what might be happening and why he should see a doctor.',
                        'placeholder' => 'Think about which tube the prostate surrounds and what happens when a collar gets tighter.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'prostate-gland.spatial.left-lateral-lobe',
            'type' => 'spatial',
            'question' => 'Find the large lobe on the left side of the prostate.',
            'answer' => 'left-lateral-lobe',
            'difficulty' => 1,
            'explanation' => 'The left lateral lobe forms much of the bulk of the prostate on the left of the urethra.',
            'metadata' => ['hint' => 'Left means the body’s own left.'],
        ],
        [
            'key' => 'prostate-gland.spatial.median-lobe',
            'type' => 'spatial',
            'question' => 'Find the lobe behind the urethra at the top of the prostate, which can bulge into the bladder when it enlarges.',
            'answer' => 'median-lobe',
            'difficulty' => 2,
            'explanation' => 'The median lobe lies between the urethra and the ejaculatory ducts, just under the bladder neck. Its enlargement can block urine like a valve.',
        ],
        [
            'key' => 'prostate-gland.spatial.right-seminal-vesicle',
            'type' => 'spatial',
            'question' => 'Find the coiled gland on the right, behind the bladder, that makes fructose-rich fluid for semen.',
            'answer' => 'right-seminal-vesicle',
            'difficulty' => 2,
            'explanation' => 'The seminal vesicles sit behind the bladder above the prostate. Their fluid is most of the volume of semen.',
        ],
        [
            'key' => 'prostate-gland.spatial.posterior-lobe',
            'type' => 'spatial',
            'question' => 'Find the part of the prostate that lies against the rectum and where most prostate cancers begin.',
            'answer' => 'posterior-lobe',
            'difficulty' => 3,
            'explanation' => 'The posterior part faces the rectum, so a doctor can feel it with a gloved finger. Most cancers arise in this outer back region.',
            'metadata' => ['hint' => 'Look at the back of the gland.'],
        ],
        [
            'key' => 'prostate-gland.mcq.urethra',
            'type' => 'mcq',
            'question' => 'Which tube runs through the prostate gland?',
            'difficulty' => 1,
            'explanation' => 'The urethra, which carries urine from the bladder and semen at ejaculation, passes straight through the prostate.',
            'options' => [
                ['value' => 'urethra', 'label' => 'Urethra', 'correct' => true],
                ['value' => 'ureter', 'label' => 'Ureter'],
                ['value' => 'oesophagus', 'label' => 'Oesophagus'],
                ['value' => 'trachea', 'label' => 'Trachea'],
            ],
        ],
        [
            'key' => 'prostate-gland.mcq.size',
            'type' => 'mcq',
            'question' => 'A healthy adult prostate is usually compared in size to what?',
            'difficulty' => 1,
            'explanation' => 'A walnut: about 3–4 cm across and about 20 g.',
            'options' => [
                ['value' => 'pea', 'label' => 'A pea'],
                ['value' => 'walnut', 'label' => 'A walnut', 'correct' => true],
                ['value' => 'orange', 'label' => 'An orange'],
                ['value' => 'melon', 'label' => 'A melon'],
            ],
        ],
        [
            'key' => 'prostate-gland.mcq.fluid',
            'type' => 'mcq',
            'question' => 'What is the main job of the fluid the prostate adds to semen?',
            'difficulty' => 2,
            'explanation' => 'Prostatic fluid contains PSA, which thins semen after ejaculation so sperm can swim, along with zinc and other substances that protect sperm.',
            'options' => [
                ['value' => 'help-sperm', 'label' => 'It thins semen and helps sperm move', 'correct' => true],
                ['value' => 'make-sperm', 'label' => 'It makes new sperm'],
                ['value' => 'make-urine', 'label' => 'It makes urine'],
                ['value' => 'digest-food', 'label' => 'It helps digest food'],
            ],
        ],
        [
            'key' => 'prostate-gland.mcq.fructose',
            'type' => 'mcq',
            'question' => 'Which glands add a fructose-rich fluid that gives sperm energy and forms most of the volume of semen?',
            'difficulty' => 3,
            'explanation' => 'The seminal vesicles provide about 60–70% of semen, rich in fructose, the sugar sperm use for energy.',
            'options' => [
                ['value' => 'seminal-vesicles', 'label' => 'The seminal vesicles', 'correct' => true],
                ['value' => 'testes', 'label' => 'The testes'],
                ['value' => 'kidneys', 'label' => 'The kidneys'],
                ['value' => 'salivary', 'label' => 'The salivary glands'],
            ],
        ],
        [
            'key' => 'prostate-gland.mcq.scenario-bph',
            'type' => 'mcq',
            'question' => 'Mr Karim, 68, has a weak urine stream, feels his bladder never fully empties and gets up three times a night to pass urine. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'These are typical signs of benign prostatic enlargement: the growing gland narrows the urethra. He should see a doctor, who can check for other causes and offer treatment.',
            'options' => [
                ['value' => 'bph', 'label' => 'An enlarged prostate squeezing the urethra', 'correct' => true],
                ['value' => 'kidney-stone', 'label' => 'A stone in the kidney'],
                ['value' => 'drinks-too-little', 'label' => 'Drinking too little water'],
                ['value' => 'testis', 'label' => 'A twisted testis'],
            ],
        ],
        [
            'key' => 'prostate-gland.mcq.scenario-exam',
            'type' => 'mcq',
            'question' => 'During a check-up, a doctor examines a 70-year-old man’s prostate with a gloved finger through the wall of the rectum and feels a hard, uneven area. Which part is being felt, and which condition should be tested for?',
            'difficulty' => 3,
            'explanation' => 'The posterior part of the prostate lies against the rectum, and most prostate cancers begin there. A hard, uneven area needs further tests such as a PSA blood test and scans.',
            'options' => [
                ['value' => 'posterior-cancer', 'label' => 'The posterior part; prostate cancer', 'correct' => true],
                ['value' => 'anterior-infection', 'label' => 'The anterior lobe; a kidney infection'],
                ['value' => 'vesicle-stone', 'label' => 'The seminal vesicle; a gallstone'],
                ['value' => 'bladder-normal', 'label' => 'The bladder; nothing to worry about'],
            ],
        ],
        [
            'key' => 'prostate-gland.short.bph',
            'type' => 'short_answer',
            'question' => 'What is the common, non-cancerous enlargement of the prostate in older men called?',
            'difficulty' => 2,
            'explanation' => 'Benign prostatic enlargement, also called benign prostatic hyperplasia (BPH).',
            'metadata' => [
                'rubric' => ['accepted' => ['benign prostatic', 'bph', 'prostatic hyperplasia', 'prostatic enlargement', 'enlarged prostate']],
            ],
        ],
        [
            'key' => 'prostate-gland.short.seminal-vesicles',
            'type' => 'short_answer',
            'question' => 'Name the pair of glands behind the bladder that make most of the fluid in semen.',
            'difficulty' => 2,
            'explanation' => 'The seminal vesicles. Their fluid is rich in fructose.',
            'metadata' => [
                'rubric' => ['accepted' => ['seminal vesicle']],
            ],
        ],
    ],

];
